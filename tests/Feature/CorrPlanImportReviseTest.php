<?php

namespace Tests\Feature;

use App\Http\Controllers\CorrugatedController;
use App\Models\CorrDetail;
use App\Models\CorrMaster;
use App\Models\Opi_M;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CorrPlanImportReviseTest extends TestCase
{
    private $master;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.revise_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'database.default' => 'revise_test',
        ]);
        DB::setDefaultConnection('revise_test');

        Schema::create('opi_m', function (Blueprint $table) {
            $table->id();
            $table->string('NoOPI');
            $table->integer('mc_id')->nullable();
            $table->integer('os_corr')->nullable();
            $table->boolean('plan_corr')->nullable();
            $table->timestamps();
        });
        Schema::create('corr_masters', function (Blueprint $table) {
            $table->id();
            $table->string('kode_corr');
            $table->date('tanggal_produksi');
            $table->string('shift');
            $table->integer('revisi')->default(0);
            $table->text('notes')->nullable();
            $table->decimal('total_rm', 14, 2)->default(0);
            $table->decimal('total_kg', 14, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('corr_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('corr_master_id');
            $table->unsignedBigInteger('opi_id')->nullable();
            $table->unsignedBigInteger('mc_id')->nullable();
            $table->integer('urutan')->default(0);
            foreach (['sheet_p', 'sheet_l', 'order_qty', 'out_flx', 'plan_plus', 'plan_min', 'out_corr', 'lebar_roll', 'trim_waste', 'cop_plus', 'cop_min', 'rm_total', 'kg_total'] as $c) {
                $table->integer($c)->default(0);
            }
            foreach ([1, 2, 3, 4, 5] as $n) {
                $table->string("jenis_kertas{$n}")->nullable();
                $table->integer("gram_kertas{$n}")->default(0);
                $table->integer("kebutuhan_kertas{$n}")->default(0);
            }
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
        Schema::create('corr_material_requirements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('corr_detail_id');
            $table->unsignedInteger('layer_no')->nullable();
            $table->string('jenis');
            $table->unsignedInteger('gsm')->default(0);
            $table->unsignedInteger('lebar_roll')->default(0);
            $table->decimal('qty_required', 14, 3)->default(0);
            $table->decimal('qty_booked', 14, 3)->default(0);
            $table->string('status', 20)->default('PENDING');
            $table->timestamps();
        });
        Schema::create('corr_material_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('corr_material_requirement_id');
            $table->unsignedBigInteger('inventory_id')->nullable();
            $table->decimal('qty_booked', 14, 3);
            $table->string('status', 20)->default('BOOKED');
            $table->timestamps();
        });

        foreach (['1' => 100, '2' => 100, '3' => 100] as $no => $os) {
            Opi_M::create(['NoOPI' => "OPI{$no}", 'os_corr' => $os, 'plan_corr' => false]);
        }
        $this->master = CorrMaster::create([
            'kode_corr' => 'CORR20261202A001', 'tanggal_produksi' => '2026-12-02', 'shift' => 'A', 'revisi' => 0,
        ]);
        // sqlite menyimpan kolom date sebagai datetime; samakan dengan kolom date di MySQL
        DB::table('corr_masters')->update(['tanggal_produksi' => '2026-12-02']);
        foreach ([1, 2] as $opiId) {
            $this->detail($opiId);
        }
        // detail milik OPI 2 sudah dibooking, berarti sudah berjalan
        $locked = CorrDetail::where('opi_id', 2)->first();
        $reqId = DB::table('corr_material_requirements')->insertGetId([
            'corr_detail_id' => $locked->id, 'jenis' => 'KRAFT', 'gsm' => 125,
        ]);
        DB::table('corr_material_bookings')->insert([
            'corr_material_requirement_id' => $reqId, 'qty_booked' => 10, 'status' => 'BOOKED',
        ]);
    }

    private function detail(int $opiId): CorrDetail
    {
        return CorrDetail::create(['corr_master_id' => $this->master->id] + $this->row($opiId, 1000));
    }

    private function row(int $opiId, int $order): array
    {
        return [
            'opi_id' => $opiId, 'no' => $opiId, 'urutan' => $opiId, 'order_qty' => $order, 'out_corr' => 2,
            'berat_per_pcs' => 1, 'keterangan' => '',
            'layers' => [
                'atas' => ['jenis' => 'KRAFT', 'gram' => 125, 'kebutuhan' => 0],
                'flute1' => [], 'tengah' => [], 'flute2' => [], 'bawah' => [],
            ],
        ];
    }

    public function test_revise_only_changes_unlocked_rows_and_adds_new_ones(): void
    {
        $unlockedId = CorrDetail::where('opi_id', 1)->value('id');
        $lockedId = CorrDetail::where('opi_id', 2)->value('id');

        $rows = [
            ['detail_id' => $unlockedId] + $this->row(1, 1500),
            ['detail_id' => $lockedId] + $this->row(2, 9999),
            ['detail_id' => null] + $this->row(3, 700),
        ];
        $request = Request::create('/x', 'POST', ['rows' => $rows]);

        $response = app(CorrugatedController::class)->importRevise($request, $this->master->id);
        $data = $response->getData(true)['data'];

        $this->assertSame(['created' => 1, 'updated' => 1, 'removed' => 0, 'skipped_locked' => 1], array_intersect_key($data, array_flip(['created', 'updated', 'removed', 'skipped_locked'])));
        $this->assertSame(1500, CorrDetail::find($unlockedId)->order_qty);
        $this->assertSame(1000, CorrDetail::find($lockedId)->order_qty);
        $this->assertSame(700, CorrDetail::where('opi_id', 3)->first()->order_qty);
        $this->assertSame(1, $this->master->fresh()->revisi);
        $this->assertSame(0, (int) Opi_M::find(3)->os_corr);
        $this->assertTrue((bool) Opi_M::find(3)->plan_corr);
        $this->assertSame(100, (int) Opi_M::find(2)->os_corr);
    }

    public function test_matching_marks_locked_changed_same_and_missing(): void
    {
        $parsed = [
            'tanggal' => '2026-12-02',
            'rows' => [
                ['opi_id' => 1] + $this->row(1, 1000),
                ['opi_id' => 2] + $this->row(2, 5000),
                ['opi_id' => 3] + $this->row(3, 700),
            ],
        ];
        $parsed['rows'][0]['order_qty'] = 1200;
        $parsed['rows'][0]['no'] = 1;

        $method = new \ReflectionMethod(CorrugatedController::class, 'matchExistingPlans');
        $method->setAccessible(true);
        $plans = $method->invokeArgs(app(CorrugatedController::class), [&$parsed]);

        $id = $this->master->id;
        $this->assertSame('changed', $parsed['rows'][0]['matches'][$id]['state']);
        $this->assertSame('locked', $parsed['rows'][1]['matches'][$id]['state']);
        $this->assertSame('new', $parsed['rows'][2]['matches'][$id]['state']);
        $this->assertSame([], $plans[0]['missing']);

        array_shift($parsed['rows']);
        $plans = $method->invokeArgs(app(CorrugatedController::class), [&$parsed]);
        $this->assertCount(1, $plans[0]['missing']);
        $this->assertFalse($plans[0]['missing'][0]['locked']);
    }
}
