<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PersediaanBj;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinishGoodController extends Controller
{
    public function get_finish_goods(Request $request)
    {
        try{

        $search = $request->input('search');

        $query = DB::connection('firebird2')
            ->table('TBarangConv as B')
            ->leftJoinSub(
                DB::connection('firebird2')
                    ->table('PERSEDIAAN as P')
                    ->select([
                        'P.KodeBrg',
                        'P.NoUrut',
                        'P.Periode',
                        'P.SaldoAwalCrt',
                        'P.SaldoAkhirCrt',
                        'P.SaldoAkhirKg'
                    ])
                    ->selectRaw("
                        ROW_NUMBER() OVER (
                            PARTITION BY P.KodeBrg
                            ORDER BY
                                CAST(SUBSTRING(P.PERIODE FROM 4 FOR 4) AS INTEGER) DESC,
                                CAST(SUBSTRING(P.PERIODE FROM 1 FOR 2) AS INTEGER) DESC,
                                P.NOURUT DESC
                        ) AS RN
                    "),
                'P',
                function ($join) {
                    $join->on('B.KodeBrg', '=', 'P.KodeBrg')
                         ->where('P.RN', '=', 1);
                }
            )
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
