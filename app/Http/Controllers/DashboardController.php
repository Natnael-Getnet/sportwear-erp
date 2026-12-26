<?php

namespace App\Http\Controllers;

use App\Models\Bin;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\Setting;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Each user only sees the figures of the areas their role can open. */
    public function __invoke(): View
    {
        $month = [now()->startOfMonth(), now()->endOfMonth()];
        $canSell = Gate::allows('sales');
        $canBuy = Gate::allows('purchase');
        $threshold = Setting::lowStockThreshold();

        return view('dashboard', [
            'stats' => array_filter([
                'Sales today' => $canSell ? SalesInvoice::where('docstatus', SalesInvoice::SUBMITTED)->whereDate('posting_date', today())->sum('grand_total') : null,
                'Sales this month' => $canSell ? SalesInvoice::where('docstatus', SalesInvoice::SUBMITTED)->whereBetween('posting_date', $month)->sum('grand_total') : null,
                'Purchases this month' => $canBuy ? PurchaseInvoice::where('docstatus', PurchaseInvoice::SUBMITTED)->whereBetween('posting_date', $month)->sum('grand_total') : null,
            ], fn ($value) => $value !== null),
            'drafts' => ($canSell ? SalesInvoice::where('docstatus', 0)->count() : 0) + ($canBuy ? PurchaseInvoice::where('docstatus', 0)->count() : 0),
            'threshold' => $threshold,
            'lowStock' => Bin::with('item.template')->where('actual_qty', '<=', $threshold)->orderBy('actual_qty')->limit(10)->get(),
        ]);
    }
}
