<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * One table for everything (like ERPNext):
 *  - template: has_variants = true  -> no stock, no price
 *  - variant:  variant_of = template id
 *  - normal item: neither (an item without variants, e.g. "Water bottle")
 */
class Item extends Model
{
    protected $fillable = ['item_code', 'item_name', 'image', 'has_variants', 'variant_of', 'disabled'];

    protected function casts(): array
    {
        return ['has_variants' => 'boolean', 'disabled' => 'boolean'];
    }

    /**
     * Search code or name word by word: "arsenal retro xl" matches items whose
     * code or name contains every word. Pass $table when the query joins items.
     */
    public static function whereMatchesWords(Builder $query, ?string $search, string $table = 'items'): Builder
    {
        foreach (preg_split('/\s+/', trim((string) $search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where(fn ($q) => $q->where("$table.item_code", 'like', "%$word%")->orWhere("$table.item_name", 'like', "%$word%"));
        }

        return $query;
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'variant_of');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(Item::class, 'variant_of');
    }

    public function variantAttributes(): HasMany
    {
        return $this->hasMany(ItemVariantAttribute::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ItemPrice::class);
    }

    public function bin(): HasOne
    {
        return $this->hasOne(Bin::class);
    }

    /** Items that can be bought, sold and stocked (everything except templates). */
    public function scopeStockItems(Builder $query): Builder
    {
        return $query->where('has_variants', false)->where('disabled', false);
    }

    public function isTemplate(): bool
    {
        return $this->has_variants;
    }

    public function rateFor(string $type): ?string
    {
        return $this->prices->first(fn ($p) => $p->priceList->{$type})?->rate;
    }

    /** Image to show: own image, else the template's (variants inherit it). */
    public function getImageUrlAttribute(): ?string
    {
        $image = $this->image ?: $this->template?->image;

        if (! $image) {
            return null;
        }

        return str_starts_with($image, 'http') ? $image : Storage::url($image);
    }

    /**
     * Create variants for this template: every combination of the given values.
     * $values = [item_attribute_id => ['S', 'M', ...], ...]
     * Item code: TEMPLATE-ABBR-ABBR, name: "Template - Value - Value".
     * Returns how many were created (existing ones are skipped).
     */
    public function makeVariants(array $values, $sellingRate = null, $buyingRate = null): int
    {
        $this->load('variantAttributes.attribute.values');

        $combos = [[]];
        foreach ($this->variantAttributes as $row) {
            $chosen = $row->attribute->values->whereIn('value', $values[$row->item_attribute_id] ?? []);
            if ($chosen->isEmpty()) {
                throw ValidationException::withMessages(['values' => "Pick at least one {$row->attribute->name}."]);
            }
            $next = [];
            foreach ($combos as $combo) {
                foreach ($chosen as $value) {
                    $next[] = $combo + [$row->item_attribute_id => $value];
                }
            }
            $combos = $next;
        }

        return DB::transaction(function () use ($combos, $sellingRate, $buyingRate) {
            $selling = PriceList::where('selling', true)->first();
            $buying = PriceList::where('buying', true)->first();
            $created = 0;

            foreach ($combos as $combo) {
                $code = $this->item_code.'-'.collect($combo)->pluck('abbr')->implode('-');
                if (Item::where('item_code', $code)->exists()) {
                    continue;
                }

                $variant = Item::create([
                    'item_code' => $code,
                    'item_name' => $this->item_name.' - '.collect($combo)->pluck('value')->implode(' - '),
                    'variant_of' => $this->id,
                ]);
                foreach ($combo as $attributeId => $value) {
                    $variant->variantAttributes()->create(['item_attribute_id' => $attributeId, 'value' => $value->value]);
                }
                if (filled($sellingRate) && $selling) {
                    $variant->prices()->create(['price_list_id' => $selling->id, 'rate' => $sellingRate]);
                }
                if (filled($buyingRate) && $buying) {
                    $variant->prices()->create(['price_list_id' => $buying->id, 'rate' => $buyingRate]);
                }
                $created++;
            }

            return $created;
        });
    }
}
