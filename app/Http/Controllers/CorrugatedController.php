<?php

namespace App\Http\Controllers;

use App\Models\CorrMaster;
use App\Models\CorrDetail;
use App\Models\Opi_M;
use App\Services\CorrMaterialBookingService;
use App\Services\CorrPlanPdfParser;
use App\Models\HasilCorrPalet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\FacadesLog;

class CorrugatedController extends Controller
{
    public function index(Request $request)
    {
        $query = CorrMaster::query()->with(['user_create', 'user_update']);

        // Apply search filter
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('kode_corr', 'like', '%' . $request->search . '%')
                  ->orWhere('notes', 'like', '%' . $request->search . '%');
            });
        }

        // Apply date filter
        if($request->tanggal){
            $query->whereDate('tanggal_produksi', $request->tanggal);
        }

        // Apply shift filter
        if($request->shift){
            $query->where('shift', $request->shift);
        }

        $plans = $query->orderBy('tanggal_produksi', 'desc')
                      ->orderBy('created_at', 'desc')
                      ->paginate(20)
                      ->appends($request->all());

        return view('admin.plan.corr.index', compact('plans', 'request'));
    }

    public function create()
    {
        return view('admin.plan.corr.create');

    }

    public function importForm()
    {
        return view('admin.plan.corr.import');
    }

    private function mcLabel($mc): string
    {
        $kode = trim((string) $mc->kode);
        $rev = strtoupper(trim((string) $mc->revisi));
        $rev = preg_replace('/^R/', '', $rev);

        return ($rev === '' || (int) $rev === 0 && ctype_digit($rev))
            ? $kode
            : $kode . '-R' . $rev;
    }

    public function importPreview(Request $request, CorrPlanPdfParser $parser)
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:10240',
        ], [
            'file.required' => 'File PDF harus dipilih',
            'file.mimes' => 'File harus berformat PDF',
        ]);

        try {
            $parsed = $parser->parseFile($request->file('file')->getRealPath());
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $opis = Opi_M::with('mc')
            ->whereIn('NoOPI', array_unique(array_column($parsed['rows'], 'opi_no')))
            ->get()
            ->keyBy('NoOPI');

        foreach ($parsed['rows'] as &$row) {
            $opi = $opis->get($row['opi_no']);
            $row['opi_id'] = $opi->id ?? null;
            $row['mc_id'] = $opi->mc_id ?? null;
            $row['status'] = 'ok';
            $row['status_text'] = 'Siap diimport';

            if (! $opi) {
                $row['status'] = 'error';
                $row['status_text'] = 'OPI tidak ditemukan';
            } elseif ($opi->plan_corr) {
                $row['status'] = 'warning';
                $row['status_text'] = 'OPI sudah pernah di-plan';
            } elseif ($opi->mc && strcasecmp($this->mcLabel($opi->mc), $row['mc_kode']) !== 0) {
                $row['status'] = 'warning';
                $row['status_text'] = 'No. MC di sistem: ' . $this->mcLabel($opi->mc);
            }
        }
        unset($row);

        $parsed['plans'] = $this->matchExistingPlans($parsed);

        return response()->json(['success' => true, 'data' => $parsed]);
    }

    private const REVISE_FIELDS = [
        'urutan' => 'Urutan',
        'sheet_p' => 'Sheet P',
        'sheet_l' => 'Sheet L',
        'order_qty' => 'Order',
        'out_flx' => 'Out Flexo',
        'plan_plus' => 'Plan (+)',
        'out_corr' => 'Out Corr',
        'lebar_roll' => 'Lebar Roll',
        'trim_waste' => 'Trim',
        'cop_plus' => 'COP',
        'keterangan' => 'Keterangan',
    ];

    private const REVISE_LAYERS = ['atas' => 1, 'flute1' => 2, 'tengah' => 3, 'flute2' => 4, 'bawah' => 5];

    /**
     * Atribut CorrDetail dari satu baris hasil parse PDF.
     */
    private function detailAttributes(array $r): array
    {
        $attrs = [
            'opi_id' => $r['opi_id'],
            'mc_id' => $r['mc_id'] ?? null,
            'urutan' => (int) ($r['no'] ?? 0),
            'sheet_p' => (int) ($r['sheet_p'] ?? 0),
            'sheet_l' => (int) ($r['sheet_l'] ?? 0),
            'order_qty' => (int) ($r['order_qty'] ?? 0),
            'out_corr' => (int) ($r['out_corr'] ?? 0),
            'out_flx' => (int) ($r['out_flx'] ?? 0),
            'plan_plus' => (int) ($r['plan_plus'] ?? 0),
            'plan_min' => (int) ($r['order_qty'] ?? 0),
            'lebar_roll' => (int) ($r['lebar_roll'] ?? 0),
            'trim_waste' => (int) ($r['trim_waste'] ?? 0),
            'cop_plus' => (int) ($r['cop_plus'] ?? 0),
            'keterangan' => (string) ($r['keterangan'] ?? ''),
        ];

        $rm = 0;
        foreach (self::REVISE_LAYERS as $key => $n) {
            $layer = $r['layers'][$key] ?? [];
            $attrs["jenis_kertas{$n}"] = (string) ($layer['jenis'] ?? '');
            $attrs["gram_kertas{$n}"] = (int) ($layer['gram'] ?? 0);
            $attrs["kebutuhan_kertas{$n}"] = (int) ($layer['kebutuhan'] ?? 0);
            $rm += floatval($layer['kebutuhan'] ?? 0);
        }

        $attrs['rm_total'] = $rm;
        $attrs['kg_total'] = floatval($r['order_qty'] ?? 0) * floatval($r['berat_per_pcs'] ?? 0);

        return $attrs;
    }

    private function detailChanges(CorrDetail $detail, array $attrs): array
    {
        $labels = self::REVISE_FIELDS;
        foreach (self::REVISE_LAYERS as $n) {
            $labels["jenis_kertas{$n}"] = "Kertas {$n}";
            $labels["gram_kertas{$n}"] = "Gram {$n}";
            $labels["kebutuhan_kertas{$n}"] = "Kebutuhan {$n}";
        }

        $changes = [];
        foreach ($labels as $field => $label) {
            $old = $detail->{$field};
            $new = $attrs[$field];
            $same = is_int($new) ? (int) $old === $new : trim((string) $old) === trim((string) $new);
            if (! $same) {
                $changes[] = ['field' => $label, 'old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }

    /**
     * Detail yang sudah punya booking roll aktif dianggap sudah berjalan.
     */
    private function lockedDetailIds(array $detailIds): array
    {
        if (! $detailIds) {
            return [];
        }

        return DB::table('corr_material_bookings as b')
            ->join('corr_material_requirements as r', 'r.id', '=', 'b.corr_material_requirement_id')
            ->whereIn('r.corr_detail_id', $detailIds)
            ->where('b.status', 'BOOKED')
            ->distinct()
            ->pluck('r.corr_detail_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->all();
    }

    private function matchExistingPlans(array &$parsed): array
    {
        if (empty($parsed['tanggal'])) {
            return [];
        }

        $masters = CorrMaster::with('details.opi')
            ->where('tanggal_produksi', $parsed['tanggal'])
            ->orderBy('shift')
            ->orderBy('id')
            ->get();

        $locked = $this->lockedDetailIds($masters->flatMap->details->pluck('id')->all());
        $plans = [];

        foreach ($masters as $master) {
            $details = $master->details->groupBy('opi_id');
            $matchedIds = [];

            foreach ($parsed['rows'] as $i => $row) {
                if (empty($row['opi_id'])) {
                    continue;
                }
                $detail = optional($details->get($row['opi_id']))->first(function ($d) use ($matchedIds) {
                    return ! in_array($d->id, $matchedIds, true);
                });
                if (! $detail) {
                    $parsed['rows'][$i]['matches'][$master->id] = ['state' => 'new'];
                    continue;
                }

                $matchedIds[] = $detail->id;
                $changes = $this->detailChanges($detail, $this->detailAttributes($row));
                $isLocked = in_array($detail->id, $locked, true);
                $parsed['rows'][$i]['matches'][$master->id] = [
                    'state' => $isLocked ? 'locked' : ($changes ? 'changed' : 'same'),
                    'detail_id' => $detail->id,
                    'changes' => $changes,
                ];
            }

            $plans[] = [
                'id' => $master->id,
                'kode_corr' => $master->kode_corr,
                'shift' => $master->shift,
                'revisi' => $master->revisi,
                'missing' => $master->details->reject(function ($d) use ($matchedIds) {
                    return in_array($d->id, $matchedIds, true);
                })->map(function ($d) use ($locked) {
                    return [
                        'detail_id' => $d->id,
                        'opi_no' => optional($d->opi)->NoOPI,
                        'order_qty' => $d->order_qty,
                        'locked' => in_array($d->id, $locked, true),
                    ];
                })->values()->all(),
            ];
        }

        return $plans;
    }

    public function importRevise(Request $request, $id)
    {
        $request->validate([
            'rows' => 'present|array',
            'rows.*.opi_id' => 'required|integer',
            'rows.*.detail_id' => 'nullable|integer',
            'remove_detail_ids' => 'nullable|array',
            'remove_detail_ids.*' => 'integer',
        ]);

        try {
            DB::beginTransaction();

            $master = CorrMaster::lockForUpdate()->findOrFail($id);
            $details = $master->details()->get()->keyBy('id');
            $locked = $this->lockedDetailIds($details->keys()->all());
            $service = app(CorrMaterialBookingService::class);
            $result = ['created' => 0, 'updated' => 0, 'removed' => 0, 'skipped_locked' => 0];

            foreach ($request->input('remove_detail_ids', []) as $detailId) {
                $detail = $details->get($detailId);
                if (! $detail) {
                    continue;
                }
                if (in_array($detail->id, $locked, true)) {
                    $result['skipped_locked']++;
                    continue;
                }
                $this->adjustOpiOs($detail->opi_id, -$detail->order_qty);
                $detail->delete();
                $details->forget($detailId);
                $result['removed']++;
            }

            foreach ($request->input('rows') as $row) {
                $attrs = $this->detailAttributes($row);
                $detail = ! empty($row['detail_id']) ? $details->get($row['detail_id']) : null;

                if ($detail) {
                    if (in_array($detail->id, $locked, true)) {
                        $result['skipped_locked']++;
                        continue;
                    }
                    $delta = $attrs['order_qty'] - (int) $detail->order_qty;
                    $detail->update($attrs);
                    $service->syncRequirements($detail->fresh());
                    $this->adjustOpiOs($detail->opi_id, $delta);
                    $result['updated']++;
                } else {
                    $detail = CorrDetail::create($attrs + ['corr_master_id' => $master->id]);
                    $service->syncRequirements($detail);
                    $this->adjustOpiOs($detail->opi_id, $attrs['order_qty']);
                    $result['created']++;
                }
            }

            $all = $master->details()->get();
            $master->update([
                'revisi' => $master->revisi + 1,
                'total_rm' => $all->sum('rm_total'),
                'total_kg' => $all->sum('kg_total'),
                'updated_by' => Auth::id(),
            ]);

            DB::commit();

            return response()->json(['success' => true, 'data' => $result + [
                'kode_corr' => $master->kode_corr,
                'revisi' => $master->revisi,
            ]]);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json(['success' => false, 'message' => 'Gagal merevisi planning: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Positif = qty ter-plan bertambah (os_corr berkurang), negatif = dikembalikan.
     */
    private function adjustOpiOs($opiId, int $plannedDelta): void
    {
        $opi = Opi_M::find($opiId);
        if (! $opi || $plannedDelta === 0) {
            return;
        }

        $opi->os_corr = max(0, (int) ($opi->os_corr ?? 0) - $plannedDelta);
        $opi->plan_corr = $opi->os_corr <= 0;
        $opi->save();
    }

    public function store(Request $request)
    {
        // Debug: Log incoming request data
        Log::info('Corrugated store request data:', [
            'opi_id' => $request->opi_id,
            'order' => $request->order,
            'outCorr' => $request->outCorr,
            'total_items' => count($request->opi_id ?? [])
        ]);

        $request->validate([
            'tgl' => 'required|date',
            'shift' => 'required|in:A,B,C',
            'notes' => 'nullable|string|max:500',
            'opi_id' => 'required|array|min:1',
            'order' => 'required|array',
            'outCorr' => 'required|array',
            'outFlexo' => 'required|array',
            'sheetp' => 'nullable|array',
            'sheetl' => 'nullable|array',
            'tipebox' => 'nullable|array',
            'flute' => 'nullable|array',
            'toleransi' => 'nullable|array',
            'beratSheet' => 'nullable|array',
            'roll' => 'nullable|array',
            'trim' => 'nullable|array',
            'cop' => 'nullable|array',
            'jenisAtas' => 'nullable|array',
            'gramAtas' => 'nullable|array',
            'kebutuhanAtas' => 'nullable|array',
            'jenisFlute1' => 'nullable|array',
            'gramFlute1' => 'nullable|array',
            'kebutuhanFlute1' => 'nullable|array',
            'jenisTengah' => 'nullable|array',
            'gramTengah' => 'nullable|array',
            'kebutuhanTengah' => 'nullable|array',
            'jenisFlute2' => 'nullable|array',
            'gramFlute2' => 'nullable|array',
            'kebutuhanFlute2' => 'nullable|array',
            'jenisBawah' => 'nullable|array',
            'gramBawah' => 'nullable|array',
            'kebutuhanBawah' => 'nullable|array',
            'keterangan' => 'nullable|array',
            'urutan' => 'nullable|array',
            'plan' => 'nullable|array',
            'mc_id' => 'nullable|array',
        ], [
            'tgl.required' => 'Tanggal produksi harus diisi',
            'shift.required' => 'Shift harus dipilih',
            'opi_id.required' => 'Minimal harus ada 1 item OPI',
            'opi_id.min' => 'Minimal harus ada 1 item OPI',
        ]);

        try {
            DB::beginTransaction();

            // Generate kode planning
            $tanggal = date('Ymd', strtotime($request->tgl));
            $shift = $request->shift;
            $lastPlan = CorrMaster::where('tanggal_produksi', $request->tgl)
                                  ->where('shift', $shift)
                                  ->orderBy('kode_corr', 'desc')
                                  ->first();

            if ($lastPlan) {
                $lastNumber = intval(substr($lastPlan->kode_corr, -3));
                $newNumber = $lastNumber + 1;
            } else {
                $newNumber = 1;
            }

            $kodeCorr = "CORR{$tanggal}{$shift}" . str_pad($newNumber, 3, '0', STR_PAD_LEFT);

            // Calculate totals - use same filtering logic
            $totalRm = 0;
            $totalKg = 0;
            $opiIds = array_filter($request->opi_id ?? []);

            foreach ($opiIds as $index => $opiId) {
                // Skip incomplete records
                if (empty($opiId) || empty($request->outCorr[$index] ?? null)) {
                    continue;
                }

                // Calculate RM total for this item
                $rmTotalItem = floatval($request->kebutuhanAtas[$index] ?? 0) +
                              floatval($request->kebutuhanFlute1[$index] ?? 0) +
                              floatval($request->kebutuhanTengah[$index] ?? 0) +
                              floatval($request->kebutuhanFlute2[$index] ?? 0) +
                              floatval($request->kebutuhanBawah[$index] ?? 0);

                // Calculate KG total for this item (order qty * berat sheet / 1000)
                $kgTotalItem = floatval($request->order[$index] ?? 0) * floatval($request->beratSheet[$index] ?? 0);

                $totalRm += $rmTotalItem;
                $totalKg += $kgTotalItem;
            }

            // Create master record
            $corrMaster = CorrMaster::create([
                'kode_corr' => $kodeCorr,
                'tanggal_produksi' => $request->tgl,
                'shift' => $request->shift,
                'revisi' => 0,
                'notes' => $request->notes,
                'total_rm' => $totalRm,
                'total_kg' => $totalKg,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id()
            ]);

            // Create detail records - filter out empty OPI IDs and ensure data consistency
            $opiIds = array_filter($request->opi_id ?? []);
            Log::info('Creating detail records', ['filtered_opi_ids' => $opiIds, 'count' => count($opiIds)]);

            $detailsCreated = 0;
            foreach ($opiIds as $index => $opiId) {
                // Validate that we have the minimum required data for this index
                if (empty($opiId) || empty($request->outCorr[$index] ?? null)) {
                    Log::info('Skipping incomplete record', ['index' => $index, 'opi_id' => $opiId]);
                    continue; // Skip incomplete records
                }

                Log::info('Creating detail record', ['index' => $index, 'opi_id' => $opiId]);
                // Get mc_id from form data
                $mcId = $request->mc_id[$index] ?? null;

                // Calculate totals for this item
                $rmTotalItem = floatval($request->kebutuhanAtas[$index] ?? 0) +
                              floatval($request->kebutuhanFlute1[$index] ?? 0) +
                              floatval($request->kebutuhanTengah[$index] ?? 0) +
                              floatval($request->kebutuhanFlute2[$index] ?? 0) +
                              floatval($request->kebutuhanBawah[$index] ?? 0);

                $kgTotalItem = floatval($request->order[$index] ?? 0) * floatval($request->beratSheet[$index] ?? 0);

                // Plan calculations
                $planPlus = floatval($request->plan[$index] ?? 0);
                $planMin = floatval($request->order[$index] ?? 0); // Same as plan_plus for now, can be adjusted

                $detail = CorrDetail::create([
                    'corr_master_id' => $corrMaster->id,
                    'opi_id' => $opiId,
                    'mc_id' => $mcId,
                    'urutan' => intval($request->urutan[$index] ?? ($index + 1)),
                    'sheet_p' => intval($request->sheetp[$index] ?? 0),
                    'sheet_l' => intval($request->sheetl[$index] ?? 0),
                    'order_qty' => intval($request->order[$index] ?? 0),
                    'out_corr' => intval($request->outCorr[$index] ?? 0),
                    'out_flx' => intval($request->outFlexo[$index] ?? 0),
                    'plan_plus' => intval($planPlus),
                    'plan_min' => intval($planMin),
                    'lebar_roll' => intval($request->roll[$index] ?? 0),
                    'trim_waste' => intval($request->trim[$index] ?? 0),
                    'cop_plus' => intval($request->cop[$index] ?? 0),
                    'jenis_kertas1' => $request->jenisAtas[$index] ?? '',
                    'gram_kertas1' => intval($request->gramAtas[$index] ?? 0),
                    'kebutuhan_kertas1' => intval($request->kebutuhanAtas[$index] ?? 0),
                    'jenis_kertas2' => $request->jenisFlute1[$index] ?? '',
                    'gram_kertas2' => intval($request->gramFlute1[$index] ?? 0),
                    'kebutuhan_kertas2' => intval($request->kebutuhanFlute1[$index] ?? 0),
                    'jenis_kertas3' => $request->jenisTengah[$index] ?? '',
                    'gram_kertas3' => intval($request->gramTengah[$index] ?? 0),
                    'kebutuhan_kertas3' => intval($request->kebutuhanTengah[$index] ?? 0),
                    'jenis_kertas4' => $request->jenisFlute2[$index] ?? '',
                    'gram_kertas4' => intval($request->gramFlute2[$index] ?? 0),
                    'kebutuhan_kertas4' => intval($request->kebutuhanFlute2[$index] ?? 0),
                    'jenis_kertas5' => $request->jenisBawah[$index] ?? '',
                    'gram_kertas5' => intval($request->gramBawah[$index] ?? 0),
                    'kebutuhan_kertas5' => intval($request->kebutuhanBawah[$index] ?? 0),
                    'rm_total' => $rmTotalItem,
                    'kg_total' => $kgTotalItem,
                    'keterangan' => $request->keterangan[$index] ?? ''
                ]);
                app(CorrMaterialBookingService::class)->syncRequirements($detail);
                $detailsCreated++;

                // Update OPI status and os_corr
                $orderQty = intval($request->order[$index] ?? 0);
                if ($orderQty > 0) {
                    try {
                        $opi = Opi_M::find($opiId);
                        if ($opi) {
                            // Reduce os_corr by order quantity
                            $currentOsCorr = $opi->os_corr ?? 0;
                            $newOsCorr = max(0, $currentOsCorr - $orderQty); // Ensure not negative
                            $opi->os_corr = $newOsCorr;
                            if ($opi->os_corr <= 0) {
                                $opi->plan_corr = true;
                            }

                            $opi->save();

                            Log::info('Updated OPI status', [
                                'opi_id' => $opiId,
                                'plan_corr' => true,
                                'old_os_corr' => $currentOsCorr,
                                'order_qty' => $orderQty,
                                'new_os_corr' => $newOsCorr
                            ]);
                        } else {
                            Log::warning('OPI not found for update', ['opi_id' => $opiId]);
                        }
                    } catch (\Exception $updateException) {
                        Log::error('Failed to update OPI', [
                            'opi_id' => $opiId,
                            'error' => $updateException->getMessage()
                        ]);
                        // Don't throw, just log the error and continue
                    }
                }
            }

            Log::info('Detail records creation completed', ['total_created' => $detailsCreated]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Planning corrugating berhasil disimpan',
                'data' => [
                    'kode_corr' => $kodeCorr,
                    'id' => $corrMaster->id
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Validation failed: ' . implode(', ', $e->validator->errors()->all()),
                'errors' => $e->validator->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan planning corrugating: ' . $e->getMessage()
            ], 500);
        }
    }

    public function edit($id)
    {
        $corrMaster = CorrMaster::with(['details.opi.mc.substanceproduksi.lineratas',
                                       'details.opi.mc.substanceproduksi.flute1',
                                       'details.opi.mc.substanceproduksi.linertengah',
                                       'details.opi.mc.substanceproduksi.flute2',
                                       'details.opi.mc.substanceproduksi.linerbawah',
                                       'details.opi.kontrakm',
                                       'details.opi.dt'])
                                ->findOrFail($id);

        return view('admin.plan.corr.edit', compact('corrMaster'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'tgl' => 'required|date',
            'shift' => 'required|in:A,B,C',
            'notes' => 'nullable|string|max:500',
            'opi_id' => 'required|array|min:1',
            'order' => 'required|array',
            'outCorr' => 'required|array',
            'outFlexo' => 'required|array',
            'sheetp' => 'nullable|array',
            'sheetl' => 'nullable|array',
            'tipebox' => 'nullable|array',
            'flute' => 'nullable|array',
            'toleransi' => 'nullable|array',
            'beratSheet' => 'nullable|array',
            'roll' => 'nullable|array',
            'trim' => 'nullable|array',
            'cop' => 'nullable|array',
            'jenisAtas' => 'nullable|array',
            'gramAtas' => 'nullable|array',
            'kebutuhanAtas' => 'nullable|array',
            'jenisFlute1' => 'nullable|array',
            'gramFlute1' => 'nullable|array',
            'kebutuhanFlute1' => 'nullable|array',
            'jenisTengah' => 'nullable|array',
            'gramTengah' => 'nullable|array',
            'kebutuhanTengah' => 'nullable|array',
            'jenisFlute2' => 'nullable|array',
            'gramFlute2' => 'nullable|array',
            'kebutuhanFlute2' => 'nullable|array',
            'jenisBawah' => 'nullable|array',
            'gramBawah' => 'nullable|array',
            'kebutuhanBawah' => 'nullable|array',
            'keterangan' => 'nullable|array',
            'urutan' => 'nullable|array',
            'plan' => 'nullable|array',
            'mc_id' => 'nullable|array',
        ], [
            'tgl.required' => 'Tanggal produksi harus diisi',
            'shift.required' => 'Shift harus dipilih',
            'opi_id.required' => 'Minimal harus ada 1 item OPI',
            'opi_id.min' => 'Minimal harus ada 1 item OPI',
        ]);

        try {
            DB::beginTransaction();

            $corrMaster = CorrMaster::findOrFail($id);

            // Calculate totals - use same filtering logic
            $totalRm = 0;
            $totalKg = 0;
            $opiIds = array_filter($request->opi_id ?? []);

            foreach ($opiIds as $index => $opiId) {
                // Skip incomplete records
                if (empty($opiId) || empty($request->outCorr[$index] ?? null)) {
                    continue;
                }

                // Calculate RM total for this item
                $rmTotalItem = floatval($request->kebutuhanAtas[$index] ?? 0) +
                              floatval($request->kebutuhanFlute1[$index] ?? 0) +
                              floatval($request->kebutuhanTengah[$index] ?? 0) +
                              floatval($request->kebutuhanFlute2[$index] ?? 0) +
                              floatval($request->kebutuhanBawah[$index] ?? 0);

                // Calculate KG total for this item (order qty * berat sheet / 1000)
                $kgTotalItem = floatval($request->order[$index] ?? 0) * floatval($request->beratSheet[$index] ?? 0) / 1000;

                $totalRm += $rmTotalItem;
                $totalKg += $kgTotalItem;
            }

            // Update master record
            $corrMaster->update([
                'tanggal_produksi' => $request->tgl,
                'shift' => $request->shift,
                'revisi' => $corrMaster->revisi + 1, // Increment revision
                'notes' => $request->notes,
                'total_rm' => $totalRm,
                'total_kg' => $totalKg,
                'updated_by' => Auth::id()
            ]);

            // Delete old details and revert OPI updates
            $oldDetails = CorrDetail::where('corr_master_id', $corrMaster->id)->get();
            $hasActiveBookings = $oldDetails->flatMap->materialRequirements->flatMap->bookings->contains(function ($booking) {
                return $booking->status === 'BOOKED';
            });
            $existingDetailIds = $oldDetails->pluck('id')->map(function ($detailId) {
                return (string) $detailId;
            })->all();
            $submittedDetailIds = collect($request->detail_id ?? [])->filter()->map(function ($detailId) {
                return (string) $detailId;
            })->all();

            if ($hasActiveBookings) {
                $missingDetailIds = array_diff($existingDetailIds, $submittedDetailIds);
                if ($missingDetailIds) {
                    throw new \RuntimeException('Planning memiliki booking roll aktif. Detail yang sudah dibooking tidak boleh dihapus.');
                }
            } else {
                foreach ($oldDetails as $detail) {
                    // Revert OPI changes
                    $opi = Opi_M::find($detail->opi_id);
                    if ($opi) {
                        $opi->plan_corr = false;
                        $opi->os_corr = ($opi->os_corr ?? 0) + $detail->order_qty;
                        $opi->save();
                    }
                }
                CorrDetail::where('corr_master_id', $corrMaster->id)->delete();
            }

            // Create new detail records
            $detailsCreated = 0;
            foreach ($opiIds as $index => $opiId) {
                if ($hasActiveBookings && !empty($request->detail_id[$index] ?? null)) {
                    continue;
                }
                // Validate that we have the minimum required data for this index
                if (empty($opiId) || empty($request->outCorr[$index] ?? null)) {
                    continue; // Skip incomplete records
                }

                // Get mc_id from form data
                $mcId = $request->mc_id[$index] ?? null;

                // Calculate totals for this item
                $rmTotalItem = floatval($request->kebutuhanAtas[$index] ?? 0) +
                              floatval($request->kebutuhanFlute1[$index] ?? 0) +
                              floatval($request->kebutuhanTengah[$index] ?? 0) +
                              floatval($request->kebutuhanFlute2[$index] ?? 0) +
                              floatval($request->kebutuhanBawah[$index] ?? 0);

                $kgTotalItem = floatval($request->order[$index] ?? 0) * floatval($request->beratSheet[$index] ?? 0) / 1000;

                // Plan calculations
                $planPlus = floatval($request->plan[$index] ?? 0);
                $planMin = $planPlus; // Same as plan_plus for now, can be adjusted

                $detail = CorrDetail::create([
                    'corr_master_id' => $corrMaster->id,
                    'opi_id' => $opiId,
                    'mc_id' => $mcId,
                    'urutan' => intval($request->urutan[$index] ?? ($index + 1)),
                    'sheet_p' => intval($request->sheetp[$index] ?? 0),
                    'sheet_l' => intval($request->sheetl[$index] ?? 0),
                    'order_qty' => intval($request->order[$index] ?? 0),
                    'out_corr' => intval($request->outCorr[$index] ?? 0),
                    'out_flx' => intval($request->outFlexo[$index] ?? 0),
                    'plan_plus' => intval($planPlus),
                    'plan_min' => intval($planMin),
                    'lebar_roll' => intval($request->roll[$index] ?? 0),
                    'trim_waste' => intval($request->trim[$index] ?? 0),
                    'cop_plus' => intval($request->cop[$index] ?? 0),
                    'jenis_kertas1' => $request->jenisAtas[$index] ?? '',
                    'gram_kertas1' => intval($request->gramAtas[$index] ?? 0),
                    'kebutuhan_kertas1' => intval($request->kebutuhanAtas[$index] ?? 0),
                    'jenis_kertas2' => $request->jenisFlute1[$index] ?? '',
                    'gram_kertas2' => intval($request->gramFlute1[$index] ?? 0),
                    'kebutuhan_kertas2' => intval($request->kebutuhanFlute1[$index] ?? 0),
                    'jenis_kertas3' => $request->jenisTengah[$index] ?? '',
                    'gram_kertas3' => intval($request->gramTengah[$index] ?? 0),
                    'kebutuhan_kertas3' => intval($request->kebutuhanTengah[$index] ?? 0),
                    'jenis_kertas4' => $request->jenisFlute2[$index] ?? '',
                    'gram_kertas4' => intval($request->gramFlute2[$index] ?? 0),
                    'kebutuhan_kertas4' => intval($request->kebutuhanFlute2[$index] ?? 0),
                    'jenis_kertas5' => $request->jenisBawah[$index] ?? '',
                    'gram_kertas5' => intval($request->gramBawah[$index] ?? 0),
                    'kebutuhan_kertas5' => intval($request->kebutuhanBawah[$index] ?? 0),
                    'rm_total' => $rmTotalItem,
                    'kg_total' => $kgTotalItem,
                    'keterangan' => $request->keterangan[$index] ?? ''
                ]);
                app(CorrMaterialBookingService::class)->syncRequirements($detail);
                $detailsCreated++;

                // Update OPI status and os_corr
                $orderQty = intval($request->order[$index] ?? 0);
                if ($orderQty > 0) {
                    try {
                        $opi = Opi_M::find($opiId);
                        if ($opi) {
                            // Set plan_corr to true
                            $opi->plan_corr = true;

                            // Reduce os_corr by order quantity
                            $currentOsCorr = $opi->os_corr ?? 0;
                            $newOsCorr = max(0, $currentOsCorr - $orderQty); // Ensure not negative
                            $opi->os_corr = $newOsCorr;

                            $opi->save();
                        }
                    } catch (\Exception $updateException) {
                        // Don't throw, just continue
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Planning corrugating berhasil diupdate',
                'data' => [
                    'kode_corr' => $corrMaster->kode_corr,
                    'id' => $corrMaster->id
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Validation failed: ' . implode(', ', $e->validator->errors()->all()),
                'errors' => $e->validator->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate planning corrugating: ' . $e->getMessage()
            ], 500);
        }
    }

    public function produksiAktifView()
    {
        return view('admin.plan.corr.produksi-aktif');
    }

    public function startOpi(Request $request, $detailId)
    {
        try {
            $detail = CorrDetail::findOrFail($detailId);
            
            if ($detail->status === 'Proses') {
                return response()->json([
                    'success' => false,
                    'message' => 'OPI sudah dimulai sebelumnya'
                ]);
            }

            $detail->update([
                'status' => 'Proses',
                'waktu_mulai' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'OPI berhasil dimulai',
                'data' => [
                    'status' => $detail->status,
                    'waktu_mulai' => $detail->waktu_mulai->format('d/m/Y H:i:s'),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memulai OPI: ' . $e->getMessage()
            ], 500);
        }
    }

    public function finishOpi(Request $request, $detailId)
    {
        try {
            $detail = CorrDetail::findOrFail($detailId);
            
            if ($detail->status === 'Selesai') {
                return response()->json([
                    'success' => false,
                    'message' => 'OPI sudah selesai'
                ]);
            }

            $detail->update([
                'status' => 'Selesai',
                'waktu_selesai' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'OPI berhasil diselesaikan',
                'data' => [
                    'status' => $detail->status,
                    'waktu_selesai' => $detail->waktu_selesai->format('d/m/Y H:i:s'),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyelesaikan OPI: ' . $e->getMessage()
            ], 500);
        }
    }

    public function produksiAktif(Request $request)
    {
        $today = $request->input('tanggal', now()->format('Y-m-d'));
        $shift = $request->input('shift', 'A');

        $masters = CorrMaster::with(['details.opi', 'details.hasilPalet'])
            ->where('tanggal_produksi', $today)
            ->where('shift', $shift)
            ->orderBy('kode_corr')
            ->get();

        $data = $masters->map(function ($master) {
            return [
                'id' => $master->id,
                'kode_corr' => $master->kode_corr,
                'tanggal' => $master->tanggal_produksi->format('d/m/Y'),
                'shift' => $master->shift,
                'revisi' => $master->revisi,
                'details' => $master->details->map(function ($detail) {
                    $hasilCount = $detail->hasilPalet->count();
                    return [
                        'id' => $detail->id,
                        'opi_no' => optional($detail->opi)->NoOPI,
                        'order' => $detail->order_qty,
                        'paletCount' => $hasilCount,
                        'detail_status' => $detail->status,
                        'waktu_mulai' => $detail->waktu_mulai ? $detail->waktu_mulai->format('d/m/Y H:i:s') : null,
                        'status' => $hasilCount === 0 && $detail->status === 'Pending' ? 'Belum dimulai' : ($detail->hasilPalet->where('status', 'Selesai')->count() === $hasilCount ? 'Selesai' : 'Proses'),
                    ];
                })->all(),
                'totalDetail' => $master->details->count(),
            ];
        })->all();

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function inputHasilForm($detailId)
    {
        $detail = CorrDetail::with('opi', 'corrMaster', 'hasilPalet')
            ->findOrFail($detailId);

        return view('admin.plan.corr.hasil-input', compact('detail'));
    }

    public function simpanHasilPalet(Request $request, $detailId)
    {
        $request->validate([
            'palets' => 'required|array|min:1',
            'palets.*.nomor' => 'required|integer|min:1',
            'palets.*.tonase' => 'nullable|integer|min:0',
            'palets.*.tinggi' => 'nullable|integer',
            'palets.*.pcs_20cm' => 'nullable|numeric|min:0',
            'palets.*.lembar' => 'nullable|numeric|min:0',
            'palets.*.status' => 'required|in:Proses,Selesai',
            'palets.*.keterangan' => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $detail = CorrDetail::lockForUpdate()->findOrFail($detailId);
            $existing = $detail->hasilPalet->keyBy('nomor_palet');

            foreach ($request->input('palets') as $palet) {
                $nomor = $palet['nomor'];
                $hasilPalet = $existing->get($nomor);

                if ($hasilPalet) {
                    $hasilPalet->update([
                        'tonase' => $palet['tonase'],
                        'tinggi' => $palet['tinggi'] ?? null,
                        'pcs_20cm' => $palet['pcs_20cm'] ?? null,
                        'lembar' => $palet['lembar'] ?? null,
                        'status' => $palet['status'],
                        'keterangan' => $palet['keterangan'] ?? '',
                        'updated_by' => Auth::id(),
                    ]);
                } else {
                    HasilCorrPalet::create([
                        'corr_detail_id' => $detailId,
                        'nomor_palet' => $nomor,
                        'tonase' => $palet['tonase'],
                        'tinggi' => $palet['tinggi'] ?? null,
                        'pcs_20cm' => $palet['pcs_20cm'] ?? null,
                        'lembar' => $palet['lembar'] ?? null,
                        'status' => $palet['status'],
                        'keterangan' => $palet['keterangan'] ?? '',
                        'created_by' => Auth::id(),
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Hasil produksi palet berhasil disimpan',
                'data' => [
                    'detail_id' => $detailId,
                    'opi_no' => optional($detail->opi)->NoOPI,
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan hasil produksi: ' . $e->getMessage()
            ], 500);
        }
    }
}
