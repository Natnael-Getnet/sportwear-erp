<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Services\StockLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * ERPNext Purchase Invoice with "Update Stock":
 * Draft (editable) -> Submit (stock comes IN) -> Cancel (stock goes back out).
 */
class PurchaseInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = PurchaseInvoice::with('supplier')
            ->withSum('items as total_qty', 'qty')
            ->filterList($request->only('name', 'status', 'posting_date'))
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->latest('posting_date')->latest('id')->paginate(20)->withQueryString();

        return view('purchase-invoices.index', [
            'invoices' => $invoices,
            'parties' => [['id' => '', 'label' => 'All suppliers'], ...Supplier::orderBy('supplier_name')->get()->map(fn ($p) => ['id' => $p->id, 'label' => $p->supplier_name])],
        ]);
    }

    public function create()
    {
        return view('purchase-invoices.form', ['invoice' => new PurchaseInvoice(['posting_date' => today(), 'supplier_id' => Supplier::defaultId()]), ...$this->formData()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $invoice = DB::transaction(function () use ($data, $request) {
            $invoice = PurchaseInvoice::create([...$data, 'owner_id' => $request->user()->id]);
            $this->saveItems($invoice, $data['items']);

            return $invoice;
        });

        return $this->afterSave($request, $invoice);
    }

    public function show(PurchaseInvoice $purchaseInvoice)
    {
        return view('purchase-invoices.show', ['invoice' => $purchaseInvoice->load('supplier', 'items.item.template', 'owner')]);
    }

    public function edit(PurchaseInvoice $purchaseInvoice)
    {
        abort_unless($purchaseInvoice->isDraft(), 403, 'Only drafts can be edited.');

        return view('purchase-invoices.form', ['invoice' => $purchaseInvoice->load('items'), ...$this->formData()]);
    }

    public function update(Request $request, PurchaseInvoice $purchaseInvoice)
    {
        abort_unless($purchaseInvoice->isDraft(), 403, 'Only drafts can be edited.');
        $data = $this->validated($request);

        DB::transaction(function () use ($purchaseInvoice, $data) {
            $purchaseInvoice->update($data);
            $this->saveItems($purchaseInvoice, $data['items']);
        });

        return $this->afterSave($request, $purchaseInvoice);
    }

    public function destroy(PurchaseInvoice $purchaseInvoice)
    {
        abort_unless($purchaseInvoice->isDraft(), 403, 'Only drafts can be deleted.');
        $purchaseInvoice->delete();

        return redirect()->route('purchase-invoices.index')->with('success', 'Draft deleted.');
    }

    public function submit(PurchaseInvoice $purchaseInvoice)
    {
        abort_unless($purchaseInvoice->isDraft(), 403);

        DB::transaction(function () use ($purchaseInvoice) {
            StockLedger::post($purchaseInvoice, StockLedger::qtyByItem($purchaseInvoice->items, 1)); // stock IN
            $purchaseInvoice->forceFill(['docstatus' => PurchaseInvoice::SUBMITTED])->save();
        });

        return redirect()->route('purchase-invoices.show', $purchaseInvoice)->with('success', "$purchaseInvoice->name submitted.");
    }

    public function cancel(PurchaseInvoice $purchaseInvoice)
    {
        abort_unless($purchaseInvoice->isSubmitted(), 403);

        DB::transaction(function () use ($purchaseInvoice) {
            StockLedger::cancel($purchaseInvoice);
            $purchaseInvoice->forceFill(['docstatus' => PurchaseInvoice::CANCELLED])->save();
        });

        return redirect()->route('purchase-invoices.show', $purchaseInvoice)->with('success', "$purchaseInvoice->name cancelled.");
    }

    // -------------------------------------------------------------------------

    /** "Save" keeps it as draft; "Save & Submit" also submits. */
    private function afterSave(Request $request, PurchaseInvoice $invoice)
    {
        if ($request->boolean('submit')) {
            try {
                return $this->submit($invoice->fresh());
            } catch (ValidationException $e) {
                // Saved as draft, but could not submit (e.g. not enough stock)
                return redirect()->route('purchase-invoices.show', $invoice)->withErrors($e->errors());
            }
        }

        return redirect()->route('purchase-invoices.show', $invoice)->with('success', "$invoice->name saved as draft.");
    }

    private function formData(): array
    {
        return [
            'parties' => Supplier::orderBy('supplier_name')->get()->map(fn ($p) => ['id' => $p->id, 'label' => $p->supplier_name]),
            'catalog' => Item::stockItems()->with('prices.priceList', 'bin')->orderBy('item_code')->get()
                ->map(fn ($i) => [
                    'id' => $i->id,
                    'label' => "$i->item_code · $i->item_name",
                    'rate' => (float) ($i->rateFor('buying') ?? 0),
                    'stock' => $i->bin?->actual_qty ?? 0,
                ]),
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'posting_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', Rule::exists('items', 'id')->where('has_variants', false)],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
        ], ['items.required' => 'Add at least one item.']);
    }

    private function saveItems(PurchaseInvoice $invoice, array $rows): void
    {
        $invoice->items()->delete();
        $total = 0;
        foreach ($rows as $row) {
            $amount = $row['qty'] * $row['rate'];
            $invoice->items()->create([...$row, 'amount' => $amount]);
            $total += $amount;
        }
        $invoice->update(['grand_total' => $total]);
    }
}
