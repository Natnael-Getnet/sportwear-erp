<?php

namespace App\Http\Controllers;

use App\Models\Bin;
use App\Models\Item;
use Illuminate\Http\Request;

// Stock balance: one Bin per stock item.
class BinController extends Controller
{
    public function index(Request $request)
    {
        $bins = Bin::with('item.template')
            ->join('items', 'items.id', '=', 'bins.item_id')
            ->when($request->q, fn ($q, $s) => Item::whereMatchesWords($q, $s))
            ->when($request->boolean('in_stock'), fn ($q) => $q->where('actual_qty', '>', 0))
            ->orderBy('items.item_code')->select('bins.*')->paginate(50)->withQueryString();

        return view('bins.index', ['bins' => $bins, 'totalQty' => Bin::sum('actual_qty')]);
    }
}
