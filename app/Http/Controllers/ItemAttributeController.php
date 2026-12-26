<?php

namespace App\Http\Controllers;

use App\Models\ItemAttribute;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// ERPNext "Item Attribute": e.g. Size with values S, M, L
class ItemAttributeController extends Controller
{
    public function index()
    {
        return view('item-attributes.index', ['itemAttributes' => ItemAttribute::with('values')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('item-attributes.form', ['attribute' => new ItemAttribute, 'values' => []]);
    }

    public function store(Request $request)
    {
        $this->save($request, new ItemAttribute);

        return redirect()->route('item-attributes.index')->with('success', 'Attribute created.');
    }

    public function edit(ItemAttribute $itemAttribute)
    {
        $values = $itemAttribute->values->map(fn ($v) => ['value' => $v->value, 'abbr' => $v->abbr])->all();

        return view('item-attributes.form', ['attribute' => $itemAttribute, 'values' => $values]);
    }

    public function update(Request $request, ItemAttribute $itemAttribute)
    {
        $this->save($request, $itemAttribute);

        return redirect()->route('item-attributes.index')->with('success', 'Attribute updated.');
    }

    public function destroy(ItemAttribute $itemAttribute)
    {
        try {
            $itemAttribute->delete();
        } catch (QueryException) {
            return back()->withErrors(['delete' => 'Attribute is used by items and cannot be deleted.']);
        }

        return redirect()->route('item-attributes.index')->with('success', 'Attribute deleted.');
    }

    /**
     * Values table: values[0][value], values[0][abbr] ...
     * Empty rows are ignored; a missing abbreviation is made from the value ("Medium" -> "MEDIUM").
     */
    private function save(Request $request, ItemAttribute $attribute): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('item_attributes')->ignore($attribute)],
            'values' => ['required', 'array'],
            'values.*.value' => ['nullable', 'string', 'max:100', 'distinct:ignore_case'],
            'values.*.abbr' => ['nullable', 'string', 'max:20'],
        ], [
            'values.*.value.distinct' => 'The value ":input" is entered twice.',
        ]);

        $values = collect($data['values'])
            ->filter(fn ($row) => trim($row['value'] ?? '') !== '')
            ->mapWithKeys(fn ($row) => [trim($row['value']) => strtoupper(trim($row['abbr'] ?? '') ?: Str::slug($row['value'], ''))]);

        if ($values->isEmpty()) {
            throw ValidationException::withMessages(['values' => 'Add at least one value.']);
        }

        DB::transaction(function () use ($attribute, $data, $values) {
            $attribute->fill(['name' => $data['name']])->save();
            $attribute->values()->whereNotIn('value', $values->keys())->delete();
            foreach ($values as $value => $abbr) {
                $attribute->values()->updateOrCreate(['value' => $value], ['abbr' => $abbr]);
            }
        });
    }
}
