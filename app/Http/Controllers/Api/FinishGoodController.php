<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinishGoodController extends Controller
{
    public function get_finish_goods(Request $request)
    {
        try{
            DB::connection('firebird2')->beginTransaction();
        $search = $request->input('search');

        $latestStock = DB::connection('firebird2')
            ->table('TPersediaan as P')
            ->whereColumn('P.KodeBrg', 'B.KodeBrg')
            ->orderByRaw('CAST(SUBSTRING("P"."Periode" FROM 4 FOR 4) AS INTEGER) DESC')
            ->orderByRaw('CAST(SUBSTRING("P"."Periode" FROM 1 FOR 2) AS INTEGER) DESC')
            ->orderByDesc('P.NoUrut')
            ->orderByDesc('P.SaldoAwalCrt')
            ->orderByDesc('P.SaldoAkhirCrt')
            ->orderByDesc('P.SaldoAkhirKg')
            ->limit(1);

        $query = DB::connection('firebird2')
            ->table('TBarangConv as B')
            ->select(['B.KodeBrg', 'B.NamaBrg', 'B.BeratStandart']);

        // Use the same tie-breakers for every column so they come from the same stock row.
        foreach (['NoUrut', 'Periode', 'SaldoAwalCrt', 'SaldoAkhirCrt', 'SaldoAkhirKg'] as $column) {
            $query->selectSub((clone $latestStock)->select('P.' . $column), $column);
        }

        // Search barang
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('B.KodeBrg', 'CONTAINING', $search)
                  ->orWhere('B.NamaBrg', 'CONTAINING', $search);
            });
        }

        $data = $query
            ->orderBy('B.KodeBrg');
            // ->paginate($request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'message' => 'Data persediaan berhasil diambil',
            'data' => $data
        ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
        // return response()->json($finishGoods);
    }

    public function get_finish_good_detail($kodeBrg)
    {
        try {
            $detail = DB::connection('firebird2')
                ->table('TBarangConv as B')
                ->where('B.KodeBrg', $kodeBrg)
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'Detail barang berhasil diambil',
                'data' => $detail
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
