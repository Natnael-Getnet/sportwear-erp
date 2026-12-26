<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockLedgerEntry;
use Illuminate\Http\Request;

// Read-only stock history (entries are created automatically).
class StockLedgerController extends Controller
{
    public function index(Request $request)
    {
        $entries = StockLedgerEntry::with('item', 'voucher')
            ->when($request->item_id, fn ($q, $id) => $q->where('item_id', $id))
            ->when($request->voucher_type, fn ($q, $t) => $q->where('voucher_type', $t))
            ->when($request->voucher_id, fn ($q, $id) => $q->where('voucher_id', $id))
            ->latest('id')->paginate(50)->withQueryString();

        return view('stock-ledger.index', [
            'entries' => $entries,
            'filterItem' => $request->item_id ? Item::find($request->item_id) : null,
        ]);
    }
}
