<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Opi_M;

class MarketingController extends Controller
{
    public function viewPendingOpi(Request $request)
    {
        $search = $request->input('search') ? $request->input('search') : '';

        $opi = Opi_M::with(['kontrakm', 'kontrakd.kontrakm'])
            ->where('opi_m.status_opi', 'Pending');
            // ->where('opi_m.createdBy', Auth()->user()->name);

        if ($search) {
            $opi = $opi->where(function ($q) use ($search) {
                $q->where('opi_m.NoOPI', 'like', '%' . $search . '%')
                    ->orWhereHas('kontrakm', function ($query) use ($search) {
                        $query->where('customer_name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Total nominal seluruh hasil filter (bukan hanya halaman aktif)
        $totalNominal = (clone $opi)
            ->join('kontrak_d', 'kontrak_d.id', '=', 'opi_m.kontrak_d_id')
            ->sum(DB::raw('kontrak_d.harga_pcs * opi_m.jumlahOrder'));
        $totalQty = (clone $opi)->sum('opi_m.jumlahOrder');

        $opi = $opi->orderBy('opi_m.created_at', 'desc')->paginate(10)->appends($request->query());
        return view('admin.Marketing.pending_opi', compact('opi', 'totalNominal', 'totalQty'))->with('search', request()->query('search'));
    }
}
