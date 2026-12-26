<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Services\StockLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * ERPNext Sales Invoice with "Update Stock":
 * Draft (editable) -> Submit (stock goes OUT) -> Cancel (stock comes back).
 */
class SalesInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = SalesInvoice::with('customer')
            ->withSum('items as total_qty', 'qty')
            ->withCount(['items as free_items_count' => fn ($q) => $q->where('is_free_item', true)])
            ->filterList($request->only('name', 'status', 'posting_date'))
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->latest('posting_date')->latest('id')->paginate(20)->withQueryString();

        return view('sales-invoices.index', [
            'invoices' => $invoices,
            'parties' => [['id' => '', 'label' => 'All customers'], ...Customer::orderBy('customer_name')->get()->map(fn ($p) => ['id' => $p->id, 'label' => $p->customer_name])],
        ]);
    }

    public function create()
    {
        return view('sales-invoices.form', ['invoice' => new SalesInvoice(['posting_date' => today(), 'customer_id' => Customer::defaultId()]), ...$this->formData()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $invoice = DB::transaction(function () use ($data, $request) {
            $invoice = SalesInvoice::create([...$data, 'owner_id' => $request->user()->id]);
            $this->saveItems($invoice, $data['items']);

            return $invoice;
        });

        return $this->afterSave($request, $invoice);
    }

    public function show(SalesInvoice $salesInvoice)
    {
        return view('sales-invoices.show', ['invoice' => $salesInvoice->load('customer', 'items.item.template', 'owner')]);
    }

    public function edit(SalesInvoice $salesInvoice)
    {
        abort_unless($salesInvoice->isDraft(), 403, 'Only drafts can be edited.');

        return view('sales-invoices.form', ['invoice' => $salesInvoice->load('items'), ...$this->formData()]);
    }

    public function update(Request $request, SalesInvoice $salesInvoice)
    {
        abort_unless($salesInvoice->isDraft(), 403, 'Only drafts can be edited.');
        $data = $this->validated($request);

        DB::transaction(function () use ($salesInvoice, $data) {
            $salesInvoice->update($data);
            $this->saveItems($salesInvoice, $data['items']);
        });

        return $this->afterSave($request, $salesInvoice);
    }

    public function destroy(SalesInvoice $salesInvoice)
    {
        abort_unless($salesInvoice->isDraft(), 403, 'Only drafts can be deleted.');
        $salesInvoice->delete();

        return redirect()->route('sales-invoices.index')->with('success', 'Draft deleted.');
    }

    public function submit(SalesInvoice $salesInvoice)
    {
        abort_unless($salesInvoice->isDraft(), 403);

        DB::transaction(function () use ($salesInvoice) {
            StockLedger::post($salesInvoice, StockLedger::qtyByItem($salesInvoice->items, -1)); // stock OUT
            $salesInvoice->forceFill(['docstatus' => SalesInvoice::SUBMITTED])->save();
        });

        return redirect()->route('sales-invoices.show', $salesInvoice)->with('success', "$salesInvoice->name submitted.");
    }

    public function cancel(SalesInvoice $salesInvoice)
    {
        abort_unless($salesInvoice->isSubmitted(), 403);

        DB::transaction(function () use ($salesInvoice) {
            StockLedger::cancel($salesInvoice);
            $salesInvoice->forceFill(['docstatus' => SalesInvoice::CANCELLED])->save();
        });

        return redirect()->route('sales-invoices.show', $salesInvoice)->with('success', "$salesInvoice->name cancelled.");
    }

    // -------------------------------------------------------------------------

    /** "Save" keeps it as draft; "Save & Submit" also submits. */
    private function afterSave(Request $request, SalesInvoice $invoice)
    {
        if ($request->boolean('submit')) {
            try {
                return $this->submit($invoice->fresh());
            } catch (ValidationException $e) {
                // Saved as draft, but could not submit (e.g. not enough stock)
                return redirect()->route('sales-invoices.show', $invoice)->withErrors($e->errors());
            }
        }

        return redirect()->route('sales-invoices.show', $invoice)->with('success', "$invoice->name saved as draft.");
    }

    private function formData(): array
    {
        return [
            'parties' => Customer::orderBy('customer_name')->get()->map(fn ($p) => ['id' => $p->id, 'label' => $p->customer_name]),
            'catalog' => Item::stockItems()->with('prices.priceList', 'bin')->orderBy('item_code')->get()
                ->map(fn ($i) => [
                    'id' => $i->id,
                    'label' => "$i->item_code · $i->item_name",
                    'rate' => (float) ($i->rateFor('selling') ?? 0),
                    'stock' => $i->bin?->actual_qty ?? 0,
                ]),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'posting_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', Rule::exists('items', 'id')->where('has_variants', false)],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.is_free_item' => ['boolean'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ], ['items.required' => 'Add at least one item.']);

        return [...$data, 'discount_amount' => (float) ($data['discount_amount'] ?? 0)];
    }

    /**
     * Row amount = qty × rate − row discount % (0 for free items).
     * Grand total = sum of rows − invoice discount.
     */
    private function saveItems(SalesInvoice $invoice, array $rows): void
    {
        $invoice->items()->delete();
        $total = 0;
        foreach ($rows as $row) {
            $row['discount_percentage'] = (float) ($row['discount_percentage'] ?? 0);
            $row['is_free_item'] = (bool) ($row['is_free_item'] ?? false);
            $row['amount'] = SalesInvoiceItem::amountFor($row['qty'], $row['rate'], $row['discount_percentage'], $row['is_free_item']);
            $invoice->items()->create($row);
            $total += $row['amount'];
        }

        $discount = (float) $invoice->discount_amount;
        if ($discount > $total) {
            throw ValidationException::withMessages(['discount_amount' => 'Discount cannot be more than the total ('.money($total).').']);
        }

        $invoice->update(['total' => $total, 'grand_total' => $total - $discount]);
    }
}
