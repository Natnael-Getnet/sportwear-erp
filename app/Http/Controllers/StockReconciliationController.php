<?php

namespace App\Http\Controllers;

use App\Models\Bin;
use App\Models\Item;
use App\Models\StockReconciliation;
use App\Services\StockLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * ERPNext Stock Reconciliation: enter the COUNTED qty per item.
 * On submit the difference (counted - current) is posted to the stock ledger.
 * Use it for opening stock, stock counts, damaged / lost goods.
 */
class StockReconciliationController extends Controller
{
    public function index(Request $request)
    {
        return view('stock-reconciliations.index', [
            'reconciliations' => StockReconciliation::withCount('items')
                ->filterList($request->only('name', 'status', 'posting_date'))
                ->latest('posting_date')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('stock-reconciliations.form', ['doc' => new StockReconciliation(['posting_date' => today()]), 'catalog' => $this->catalog()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $doc = DB::transaction(function () use ($data, $request) {
            $doc = StockReconciliation::create([...$data, 'owner_id' => $request->user()->id]);
            $doc->items()->createMany($data['items']);

            return $doc;
        });

        return $this->afterSave($request, $doc);
    }

    public function show(StockReconciliation $stockReconciliation)
    {
        $stockReconciliation->load('items.item.bin', 'items.item.template', 'owner');

        return view('stock-reconciliations.show', ['doc' => $stockReconciliation]);
    }

    public function edit(StockReconciliation $stockReconciliation)
    {
        abort_unless($stockReconciliation->isDraft(), 403, 'Only drafts can be edited.');

        return view('stock-reconciliations.form', ['doc' => $stockReconciliation->load('items'), 'catalog' => $this->catalog()]);
    }

    public function update(Request $request, StockReconciliation $stockReconciliation)
    {
        abort_unless($stockReconciliation->isDraft(), 403, 'Only drafts can be edited.');
        $data = $this->validated($request);

        DB::transaction(function () use ($stockReconciliation, $data) {
            $stockReconciliation->update($data);
            $stockReconciliation->items()->delete();
            $stockReconciliation->items()->createMany($data['items']);
        });

        return $this->afterSave($request, $stockReconciliation);
    }

    public function destroy(StockReconciliation $stockReconciliation)
    {
        abort_unless($stockReconciliation->isDraft(), 403, 'Only drafts can be deleted.');
        $stockReconciliation->delete();

        return redirect()->route('stock-reconciliations.index')->with('success', 'Draft deleted.');
    }

    public function submit(StockReconciliation $stockReconciliation)
    {
        abort_unless($stockReconciliation->isDraft(), 403);

        DB::transaction(function () use ($stockReconciliation) {
            $changes = [];
            foreach ($stockReconciliation->items as $row) {
                $current = Bin::where('item_id', $row->item_id)->value('actual_qty') ?? 0;
                $row->update(['current_qty' => $current]);
                $changes[$row->item_id] = $row->qty - $current;
            }
            StockLedger::post($stockReconciliation, $changes);
            $stockReconciliation->forceFill(['docstatus' => StockReconciliation::SUBMITTED])->save();
        });

        return redirect()->route('stock-reconciliations.show', $stockReconciliation)->with('success', "$stockReconciliation->name submitted.");
    }

    public function cancel(StockReconciliation $stockReconciliation)
    {
        abort_unless($stockReconciliation->isSubmitted(), 403);

        DB::transaction(function () use ($stockReconciliation) {
            StockLedger::cancel($stockReconciliation);
            $stockReconciliation->forceFill(['docstatus' => StockReconciliation::CANCELLED])->save();
        });

        return redirect()->route('stock-reconciliations.show', $stockReconciliation)->with('success', "$stockReconciliation->name cancelled.");
    }

    // -------------------------------------------------------------------------

    private function afterSave(Request $request, StockReconciliation $doc)
    {
        if ($request->boolean('submit')) {
            try {
                return $this->submit($doc->fresh());
            } catch (ValidationException $e) {
                // Saved as draft, but could not submit (e.g. not enough stock)
                return redirect()->route('stock-reconciliations.show', $doc)->withErrors($e->errors());
            }
        }

        return redirect()->route('stock-reconciliations.show', $doc)->with('success', "$doc->name saved as draft.");
    }

    private function catalog()
    {
        return Item::stockItems()->with('bin')->orderBy('item_code')->get()
            ->map(fn ($i) => ['id' => $i->id, 'label' => "$i->item_code · $i->item_name", 'stock' => $i->bin?->actual_qty ?? 0]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'posting_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'distinct', Rule::exists('items', 'id')->where('has_variants', false)],
            'items.*.qty' => ['required', 'integer', 'min:0'],
        ], ['items.required' => 'Add at least one item.', 'items.*.item_id.distinct' => 'Each item can only be listed once.']);
    }
}
