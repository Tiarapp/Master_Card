<?php

namespace App\Http\Controllers\Admin\Data;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class BarangTeknikController extends Controller
{
    public function getBarang()
    {
        DB::connection('fbteknik')->beginTransaction();

        $periode = date("m/Y");
        $persediaan = DB::connection('fbteknik')->table('TPersediaanTK')
            ->leftJoin('TBarang', 'TPersediaanTK.KodeBrg', 'TBarang.KodeBrg')
            ->select('TPersediaanTK.KodeBrg', 'TBarang.NamaBrg', 'TBarang.Merk', 'TBarang.Tipe','TBarang.Spesifikasi', 'TPersediaanTK.SaldoAkhir', 'TPersediaanTK.Periode')
            ->where('TPersediaanTK.Periode', 'LIKE', "%".$periode."%");
            // ->where('TPersediaanTK.SaldoAkhir', '>', 0);

        return DataTables::of($persediaan)->toJson();
    }

    public function listBarang()
    {
        DB::connection('fbteknik')->beginTransaction();

        $periode = date("m/Y");
        $persediaan = DB::connection('fbteknik')->table('TPersediaanTK')
            ->leftJoin('TBarang', 'TPersediaanTK.KodeBrg', 'TBarang.KodeBrg')
            ->select('TPersediaanTK.KodeBrg', 'TBarang.NamaBrg', 'TBarang.Merk', 'TBarang.Tipe','TBarang.Spesifikasi', 'TPersediaanTK.SaldoAkhir', 'TPersediaanTK.Periode')
            ->where('TPersediaanTK.Periode', 'LIKE', "%".$periode."%")
            // ->where('TPersediaanTK.SaldoAkhir', '>', 0)
            ->get();

        return view('admin.fb.listTeknik', compact('persediaan'));
    }

    public function getMutasi($kodebarang)
    {
        DB::connection('fbteknik')->beginTransaction();

        $periode = date("m/Y");
        $result = [];

        $barang = DB::connection('fbteknik')->table('TBarang')->where('KodeBrg', '=', $kodebarang)->first();
        $persediaan = DB::connection('fbteknik')->table('TPersediaanTK')->where('KodeBrg', '=', $kodebarang)
        ->where('TPersediaanTK.Periode', 'LIKE', "%".$periode."%")
        ->select('SaldoAwal', 'Periode as period', 'SaldoAkhir')
        ->first();

        $bbm = DB::connection('fbteknik')->table('TDetBBMTK')
            ->leftJoin('TBBMTK', 'TDetBBMTK.NoBukti', '=', 'TBBMTK.NoBukti')
            ->select('TDetBBMTK.*', 'TBBMTK.Periode', 'TBBMTK.TglMasuk', 'TBBMTK.NamaSupp')
            ->where('TDetBBMTK.KodeBrg', 'LIKE', "%".$kodebarang."%")
            // ->where('TBBMTK.Periode', 'LIKE', "%".$request->periode."%")
            ->get();

        $bbk = DB::connection('fbteknik')->table('TDetBBKTK')
        ->leftJoin('TBBKTK', 'TDetBBKTK.NoBukti', '=', 'TBBKTK.NoBukti')
        ->select('TDetBBKTK.*', 'TBBKTK.Periode', 'TBBKTK.TglKeluar', 'TBBKTK.Keterangan', 'TBBKTK.Peminta')
        ->where('TDetBBKTK.KodeBrg', 'LIKE', "%".$kodebarang."%")
        // ->where('TBBKTK.Periode', 'LIKE', "%".$request->periode."%")
        ->get();

        // dd($bbk);

        $returbbm = DB::connection('fbteknik')->table('TDetReturBBM')
            ->leftJoin('TReturBBM', 'TDetReturBBM.NoBukti', '=', 'TReturBBM.NoBukti')
            ->select('TDetReturBBM.*', 'TReturBBM.TglRetur', 'TReturBBM.NamaSupp', 'TReturBBM.Keterangan')
            ->where('TDetReturBBM.KodeBrg', 'LIKE', "%".$kodebarang."%")
            // ->where('TReturBBM.Periode', 'LIKE', "%".$request->periode."%")
            ->get();


        $returbbk = DB::connection('fbteknik')->table('TDetReturBBK')
        ->leftJoin('TReturBBK', 'TDetReturBBK.NoBukti', '=', 'TReturBBK.NoBukti')
        ->select('TDetReturBBK.*', 'TReturBBK.TglRetur', 'TReturBBK.Keterangan')
        ->where('TDetReturBBK.KodeBrg', 'LIKE', "%".$kodebarang."%")
        // ->where('TReturBBK.Periode', 'LIKE', "%".$request->periode."%")
        ->get();

        $adjust = DB::connection('fbteknik')->table('TDetPenyTK')
        ->leftJoin('TPenyTK', 'TDetPenyTK.NoBukti', '=', 'TPenyTK.NoSesuai')
        ->select('TDetPenyTK.*', 'TPenyTK.Periode', 'TPenyTK.TglSesuai', 'TPenyTK.Keterangan')
        ->where('TDetPenyTK.KodeBrg', 'LIKE', "%".$kodebarang."%")
        // ->where('TPenyTK.Periode', 'LIKE', "%".$request->periode."%")
        ->get();

        if ($bbm) {
            foreach ($bbm as $data) {

                $nestedData["tanggal"] = $data->TglMasuk;
                $nestedData["nobukti"] = $data->NoBukti;
                $nestedData["jenis"] = "Pembelian";
                $nestedData["masuk"] = $data->QtyS;
                $nestedData["keluar"] = 0;
                $nestedData["harga"] = $data->HargaRp;
                $nestedData["keterangan"] = "Beli di Supplier ". $data->NamaSupp;

                $result[] = $nestedData;
            }
        }

        if ($returbbm) {
            foreach ($returbbm as $data) {

                $nestedData["tanggal"] = $data->TglRetur;
                $nestedData["nobukti"] = $data->NoBukti;
                $nestedData["jenis"] = "Retur Pembelian";
                $nestedData["keluar"] = $data->QtyS;
                $nestedData["masuk"] = 0;
                $nestedData["harga"] = $data->HargaRp;
                $nestedData["keterangan"] = $data->NamaSupp ." keterangan : ". $data->Keterangan;

                $result[] = $nestedData;
            }
        }

        if ($returbbk) {
            foreach ($returbbk as $data) {

                $nestedData["tanggal"] = $data->TglRetur;
                $nestedData["nobukti"] = $data->NoBukti;
                $nestedData["jenis"] = "Retur Pemakaian";
                $nestedData["masuk"] = $data->QtyS;
                $nestedData["keluar"] = 0;
                $nestedData["harga"] = $data->HargaRp;
                $nestedData["keterangan"] = $data->Keterangan;

                $result[] = $nestedData;
            }
        }


        if ($bbk) {
            foreach ($bbk as $data) {
                $nestedData["tanggal"] = $data->TglKeluar;
                $nestedData["nobukti"] = $data->NoBukti;
                $nestedData["jenis"] = "Pemakaian";
                $nestedData["keluar"] = $data->QtyS;
                $nestedData["masuk"] = 0;
                $nestedData["harga"] = $data->HargaRp;
                $nestedData["keterangan"] = "Diambil oleh : ". $data->Peminta ."- ". $data->Keterangan;

                $result[] = $nestedData;
            }
        }

        if ($adjust) {
            foreach ($adjust as $data) {
                $kode = substr($data->NoBukti, 0, 2);

                if($kode[0] === "CRT") {
                    $nestedData["tanggal"] = $data->TglSesuai;
                    $nestedData["nobukti"] = $data->NoBukti;
                    $nestedData["masuk"] = 0;
                    $nestedData["keluar"] = $data->QtyS;
                    $nestedData["harga"] = $data->HargaRp;
                    $nestedData["keterangan"] = $data->Keterangan;


                $result[] = $nestedData;
                } else {

                    $nestedData["tanggal"] = $data->TglSesuai;
                    $nestedData["nobukti"] = $data->NoBukti;
                    $nestedData["masuk"] = $data->QtyS;
                    $nestedData["keluar"] = 0;
                    $nestedData["harga"] = $data->HargaRp;
                    $nestedData["keterangan"] = $data->Keterangan;

                $result[] = $nestedData;
                }

            }
        }

        return view('admin.fb.mutasi', compact('result', 'barang', 'persediaan'));
    }

    public function export_po(Request $request)
    {
        DB::connection('fbteknik')->beginTransaction();
        $data = DB::connection('fbteknik')->table('TOPTK as PO')
        ->join('TDetOPTK as DPO', 'DPO.NoOP', '=', 'PO.NoOP')

        ->leftJoinSub(
            DB::connection('fbteknik')->table('TDetBBMTK as DBBM')
                ->join('TBBMTK as BBM', 'BBM.NoBukti', '=', 'DBBM.NoBukti')
                ->select(
                    'DBBM.NoOP',
                    'DBBM.KodeBrg'
                )
                ->selectRaw('MIN(BBM."TglMasuk") AS TglMasukBBM')
                ->groupBy(
                    'DBBM.NoOP',
                    'DBBM.KodeBrg'
                ),
            'BBM',
            function ($join) {
                $join->on('BBM.NoOP', '=', 'DPO.NoOP')
                    ->on('BBM.KodeBrg', '=', 'DPO.KodeBrg');
            }
        )

        ->where('PO.Periode', '11/2026')

        ->select([
            'PO.NoOP',
            'PO.TglPesan',
            'PO.NamaSupp',
            'PO.Periode',
            'DPO.KodeBrg',
            'DPO.QtyS',
            'DPO.HargaRp',
            'BBM.TglMasukBBM',
        ])

        ->selectRaw('
            CASE
                WHEN BBM."TglMasukBBM" IS NULL THEN "Belum BBM"
                ELSE "Ada BBM"
            END AS STATUS_BBM
        ')

        ->orderBy('PO.TglPesan')
        ->orderBy('PO.NoOP')
        ->get();

        dd($data);

            return view('admin.fb.export_po', compact('data'));
    }
}
