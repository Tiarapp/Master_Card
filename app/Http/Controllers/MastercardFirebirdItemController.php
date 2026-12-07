<?php

namespace App\Http\Controllers;

use App\Models\Mastercard;
use App\Models\Tracking;
use App\Services\MastercardFirebirdItemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class MastercardFirebirdItemController extends Controller
{
    public function store(Request $request, $id, MastercardFirebirdItemService $service)
    {
        abort_unless(hasMenuAccess('mastercard'), 403);
        $mastercard = Mastercard::findOrFail($id);

        $weight = 'S';
        $koli = $mastercard->koli;
        $tipemc = $mastercard->tipebox;
        if ($tipemc == 'B1' || $tipemc == 'B1 Terbalik') {
            $tipemc = 'B';
        } else if ($tipemc == 'DC') {
            $tipemc = 'D';
        } else if ($tipemc == 'LAYER') {
            $tipemc = 'L';
        } else if($tipemc == 'SINGLEFACE') {
            $tipemc = 'F';
            $weight = 'W';
            $koli = '01';
        } else if ($tipemc == 'ROLL') {
            $tipemc = 'R';
            $weight = 'W';
            $koli = '01';
        } else if ($tipemc == 'SHEET') {
            $tipemc = 'S';
        } else if ($tipemc == 'REJECT') {
            $tipemc = 'X';
        } else if ($tipemc == 'RMG') {
            $tipemc = 'Z';
        } else if ($tipemc == 'PALET') {
            $tipemc = 'P';
            $weight = 'W';
            $koli = '01';
        }

        $flute = $mastercard->flute;
        if ($flute == 'BF') {
            $flute = '01';
        } else if ($flute == 'CF') {
            $flute = '02';
        } else if ($flute == 'BCF') {
            $flute = '03';
        } else if ($flute == 'EF') {
            $flute = '04';
        } else if ($flute == 'EBF') {
            $flute = '05';
        } else if ($flute == 'Roll') {
            $flute = '50';
         } else if ($flute == 'NF') {
            $flute = '06';
        }

        $number = preg_replace('/\D/', '', $mastercard->kode);
        $rev = preg_replace('/\D/', '', $mastercard->revisi);

        $input = $request->validate([
            'satuan' => ['required', Rule::in(['PCS', 'KG', 'SET', 'ROLL', 'BDL', 'CRT', 'SACK'])],
            'isi' => 'required|numeric|min:0',
            'berat' => 'required|numeric|min:0',
            'beratcrt' => 'required|numeric|min:0',
            'hargajual' => 'required|numeric|min:0',
            'hargausd' => 'required|numeric|min:0',
            'confirmed_kode' => 'required|string',
            'confirmed_nama' => 'required|string',
        ]);

        if ($input['confirmed_kode'] !== $mastercard->kodeBarang || $input['confirmed_nama'] !== $mastercard->namaBarang) {
            return back()->withInput()->withErrors(['generate' => 'Data Mastercard berubah. Muat ulang halaman dan periksa kembali sebelum generate.']);
        }

        $context = ['mastercard_id' => $mastercard->id, 'kode_barang' => $mastercard->kodeBarang, 'user_id' => $request->user()->id];
        Log::info('Percobaan generate barang Firebird dari Mastercard.', $context);

        DB::connection('firebird2')->beginTransaction();

        try {
            $alreadyGenerated = DB::connection('firebird2')->table('TBarangConv')
                ->where('KodeBrg', trim($mastercard->kodeBarang))->first();

            if ($alreadyGenerated) {
                DB::connection('firebird2')->rollBack();
                return back()->withInput()->withErrors(['generate' => 'Kode barang ini sudah tercatat di Firebird. Tidak ada data yang diubah.']);
            }

            DB::connection('firebird2')->insert(
                'INSERT INTO "TBarangConv" ("KodeBrg", "NamaBrg", "Eceran", "Tujuan", "JenisProd", "Merk", "Design", "WeightSheet", "Packing", "WeightValue", "Warna", "Satuan", "IsiPerKarton", "BeratStandart", "HargaJualRp", "HargaJualUSD", "BeratCRT", "CustNick")
                 VALUES (?, ?, ?, ?, ?, ?, ?,
                    CAST(NULLIF(CAST(? AS VARCHAR(100)), \'\') AS DOUBLE PRECISION),
                    ?, ?, ?, ?,
                    CAST(NULLIF(CAST(? AS VARCHAR(100)), \'\') AS DOUBLE PRECISION),
                    CAST(NULLIF(CAST(? AS VARCHAR(100)), \'\') AS DOUBLE PRECISION),
                    CAST(NULLIF(CAST(? AS VARCHAR(100)), \'\') AS DOUBLE PRECISION),
                    CAST(NULLIF(CAST(? AS VARCHAR(100)), \'\') AS DOUBLE PRECISION),
                    CAST(NULLIF(CAST(? AS VARCHAR(100)), \'\') AS DOUBLE PRECISION), ?)',
                [
                    trim($mastercard->kodeBarang),
                    strtoupper(trim($mastercard->namaBarang)),
                    substr($input['ecer'] ?? 'E', 0, 1),
                    substr($input['tujuan'] ?? 'L', 0, 1),
                    substr($tipemc, 0, 20),
                    substr($flute, 0, 20),
                    '01',
                    substr($weight, 0, 1),
                    substr($koli, 0, 20),
                    substr($number, 0, 20),
                    substr($rev, 0, 20),
                    $input['satuan'],
                    (float) $input['isi'],
                    (float) $input['berat'],
                    (float) $input['hargajual'],
                    (float) $input['hargausd'],
                    (float) $input['beratcrt'],
                    substr($input['golongan'] ?? '', 0, 20),
                ]
            );

            $periode = date("m/Y");
            DB::connection('firebird2')->table('TPersediaan')->insert([
                'KodeBrg' => $mastercard->kodeBarang,
                'Periode' => $periode,
                'SaldoAwalCrt' => 0,
                'SaldoAwalKg' => 0,
                'SaldoAkhirCrt' => 0,
                'SaldoAkhirKg' => 0,
            ]);

            DB::connection('firebird2')->commit();

        } catch (\PDOException $exception) {
            DB::connection('firebird2')->rollBack();
            Log::error('Generate barang Firebird gagal.', $context + ['exception' => $exception->getMessage()]);
            return back()->withInput()->withErrors(['generate' => 'Terjadi kesalahan Firebird. Periksa apakah barang sudah dibuat sebelum mencoba lagi; detail tersedia di log server.']);
        }

        Log::info('Barang Firebird berhasil dibuat dari Mastercard.', $context);

        try {
            DB::table('mastercard_firebird_generations')->insert([
                'kode_barang' => trim($mastercard->kodeBarang),
                'mastercard_id' => $mastercard->id,
                'user_id' => $request->user()->id,
                'generated_at' => now(),
            ]);
        } catch (\PDOException $exception) {
            Log::error('Barang Firebird dibuat tetapi status generate gagal disimpan.', $context + ['exception' => $exception->getMessage()]);
            return back()->with('generate_warning', 'Barang berhasil dibuat di Firebird, tetapi status generate gagal disimpan. Jangan generate ulang; hubungi administrator.');
        }

        try {
            Tracking::create([
                'user' => $request->user()->name,
                'tipe' => 'Mastercard',
                'event' => 'Generate barang Firebird ' . $mastercard->kodeBarang,
                'before' => '-',
                'after' => 'Mastercard ID: ' . $mastercard->id . ', Kode barang: ' . $mastercard->kodeBarang,
            ]);
        } catch (\PDOException $exception) {
            Log::error('Barang Firebird dibuat tetapi tracking gagal disimpan.', $context + ['exception' => $exception->getMessage()]);
            return back()->with('generate_warning', 'Barang berhasil dibuat di Firebird, tetapi pencatatan tracking gagal. Jangan generate ulang; hubungi administrator.');
        }

        return back()->with('generate_success', 'Barang ' . $mastercard->kodeBarang . ' berhasil dibuat di Firebird.');
    }
}
