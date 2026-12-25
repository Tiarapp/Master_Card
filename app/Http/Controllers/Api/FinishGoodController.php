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

        $query = DB::connection('firebird2')
            ->table('TBarangConv as B')
            ->leftJoin('TPersediaanConv as P', function ($join) {
                $join->on('B.KodeBrg', '=', 'P.KodeBrg')
                    ->where('P.RDB$DB_KEY', '=', function ($query) {
                        $query->from('TPersediaanConv as P2')
                            ->selectRaw('"P2".RDB$DB_KEY')
                            ->whereColumn('P2.KodeBrg', 'B.KodeBrg')
                            ->orderByRaw('CAST(SUBSTRING("P2"."Periode" FROM 4 FOR 4) AS INTEGER) DESC')
                            ->orderByRaw('CAST(SUBSTRING("P2"."Periode" FROM 1 FOR 2) AS INTEGER) DESC')
                            ->orderByDesc('P2.NoUrut')
                            ->limit(1);
                    });
            })
            ->select([
                'B.KodeBrg',
                'B.NamaBrg',
                'B.BeratStandart',
                'P.NoUrut',
                'P.Periode',
                'P.SaldoAwalCrt',
                'P.SaldoAkhirCrt',
                'P.SaldoAkhirKg',
            ]);

        // Search barang
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('B.KodeBrg', 'CONTAINING', $search)
                  ->orWhere('B.NamaBrg', 'CONTAINING', $search);
            });
        }

        $data = $query
            ->orderBy('B.KodeBrg')
            ->paginate($request->input('per_page', 20));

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
}
