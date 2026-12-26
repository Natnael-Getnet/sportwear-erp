<?php

namespace Database\Seeders;

use App\Models\Bin;
use App\Models\Customer;
use App\Models\Item;
use App\Models\ItemAttribute;
use App\Models\ItemPrice;
use App\Models\PriceList;
use App\Models\PurchaseInvoice;
use App\Models\Role;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\StockReconciliation;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockLedger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Demo data: football jerseys for 11 clubs.
 *   php artisan migrate:fresh --seed && php artisan db:seed --class=DemoSeeder
 *
 * Like club / Nike / adidas stores, every kit (home, away, retro) is its own
 * template with its own image; the variants are the sizes.
 * Images: a real photo from storage/app/public/items/photos/{ITEM-CODE}.png|jpg
 * when you saved one there, otherwise a jersey drawing made by JerseyImage.
 *
 * Sales: mostly Walk-in, some with discounts / free gifts, a couple of promotion
 * giveaways, and a regular customer (Natnael Getnet) with every kind of sale.
 */
class DemoSeeder extends Seeder
{
    /**
     * code, name, home kit, away kit, retro kits [year => Home|Away]
     * kit: body colour, trim colour, optional pattern (stripes / sleeves) + its colour
     */
    private array $clubs = [
        ['MUN', 'Manchester United', ['body' => 'DA291C', 'trim' => 'FFFFFF'], ['body' => '111111', 'trim' => 'FBE122'], ['1999' => 'Home', '2008' => 'Home']],
        ['MCI', 'Manchester City', ['body' => '6CABDD', 'trim' => 'FFFFFF'], ['body' => '1C2C5B', 'trim' => '6CABDD'], ['2012' => 'Home', '1999' => 'Away']],
        ['ARS', 'Arsenal', ['body' => 'EF0107', 'trim' => 'FFFFFF', 'pattern' => 'sleeves', 'sleeves' => 'FFFFFF'], ['body' => '063672', 'trim' => 'FFFFFF'], ['2004' => 'Home', '1989' => 'Away']],
        ['CHE', 'Chelsea', ['body' => '034694', 'trim' => 'FFFFFF'], ['body' => 'F2F2F2', 'trim' => '034694'], ['1997' => 'Home', '2012' => 'Home']],
        ['LIV', 'Liverpool', ['body' => 'C8102E', 'trim' => 'FFFFFF'], ['body' => '00A398', 'trim' => 'FFFFFF'], ['1984' => 'Home', '2005' => 'Home']],
        ['TOT', 'Tottenham Hotspur', ['body' => 'F2F2F2', 'trim' => '132257'], ['body' => '132257', 'trim' => 'F2F2F2'], ['1991' => 'Home', '1984' => 'Home']],
        ['RMA', 'Real Madrid', ['body' => 'F2F2F2', 'trim' => 'C9A227'], ['body' => '00529F', 'trim' => 'F2F2F2'], ['2002' => 'Home', '2017' => 'Home']],
        ['BAR', 'FC Barcelona', ['body' => 'A50044', 'trim' => 'FFED02', 'pattern' => 'stripes', 'stripe' => '004D98'], ['body' => 'FFED02', 'trim' => 'A50044'], ['1992' => 'Home', '2009' => 'Home']],
        ['ACM', 'AC Milan', ['body' => 'FB090B', 'trim' => '111111', 'pattern' => 'stripes', 'stripe' => '111111'], ['body' => 'F2F2F2', 'trim' => 'FB090B'], ['1989' => 'Home', '2007' => 'Home']],
        ['INT', 'Inter Milan', ['body' => '010E80', 'trim' => 'F2F2F2', 'pattern' => 'stripes', 'stripe' => '111111'], ['body' => 'F2F2F2', 'trim' => '010E80'], ['1998' => 'Home', '2010' => 'Home']],
        ['JUV', 'Juventus', ['body' => 'F2F2F2', 'trim' => '111111', 'pattern' => 'stripes', 'stripe' => '111111'], ['body' => '1B2A4A', 'trim' => 'F2C200'], ['1996' => 'Home', '2003' => 'Home']],
    ];

    /** Neckline per season so each season's kit looks different. */
    private array $seasonStyle = [
        '2627' => ['neck' => 'v'],
        '2526' => ['neck' => 'crew'],
        '2425' => ['neck' => 'crew', 'shoulders' => true],
    ];

    /** season label => [code, selling rate, buying rate] in ETB (newest first) */
    private array $seasons = [
        '2026/27' => ['2627', 4500, 2700],
        '2025/26' => ['2526', 3800, 2250],
        '2024/25' => ['2425', 3000, 1750],
    ];

    private array $sizes = ['S', 'M', 'L', 'XL', 'XXL'];

    private $variants;

    private array $rates = [];

    public function run(): void
    {
        mt_srand(2026); // same demo data every time

        DB::transaction(function () {
            $admin = User::where('email', 'admin@example.com')->firstOrFail();
            $this->users();
            [$customers, $suppliers] = $this->parties();
            $this->jerseys();

            $variants = Item::whereNotNull('variant_of')->orderBy('id')->get();
            $rates = $this->rates();

            $this->openingStock($admin, $variants);
            $this->purchases($admin, $suppliers, $variants, $rates);

            $this->variants = $variants;
            $this->rates = $rates;
            $this->sales($admin, $customers);
        });
    }

    private function users(): void
    {
        foreach ([
            ['Sara (Sales)', 'sales@example.com', ['sales']],
            ['Bini (Purchase)', 'purchase@example.com', ['purchase']],
            ['Dawit (Store Manager)', 'manager@example.com', ['sales', 'purchase', 'stock']],
        ] as [$name, $email, $roles]) {
            $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password']);
            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }
            $user->roles()->sync(Role::whereIn('name', $roles)->pluck('id'));
        }
    }

    private function parties(): array
    {
        $customers = collect(['Walk-in Customer', 'Natnael Getnet', 'Abel Tesfaye', 'Hana Girma', 'Yonas Bekele', 'Meron Alemu', 'City Youth Football Club', 'Sunday League FC'])
            ->map(fn ($name, $i) => Customer::firstOrCreate(['customer_name' => $name], ['mobile_no' => $i ? '09'.mt_rand(10000000, 99999999) : null]));

        $suppliers = collect(['Ale Kit Distributors', 'Euro Football Supplies', 'Retro Classics Ltd'])
            ->map(fn ($name) => Supplier::firstOrCreate(['supplier_name' => $name], ['mobile_no' => '011'.mt_rand(1000000, 9999999)]));

        return [$customers, $suppliers];
    }

    private function jerseys(): void
    {
        $size = ItemAttribute::where('name', 'Size')->firstOrFail();
        Storage::disk('public')->deleteDirectory('items/demo');

        foreach ($this->clubs as [$code, $club, $home, $away, $retros]) {
            foreach ($this->seasons as $season => [$seasonCode, $sell, $buy]) {
                foreach (['Home' => $home, 'Away' => $away] as $kit => $colors) {
                    $this->template($size, "$code-$seasonCode-".strtoupper($kit), "$club $season $kit Jersey", [...$colors, ...$this->seasonStyle[$seasonCode]], $sell, $buy);
                }
            }
            foreach ($retros as $year => $kit) {
                $colors = $kit === 'Home' ? $home : $away;
                $this->template($size, "$code-RETRO-$year-".strtoupper($kit), "$club $year $kit Retro Jersey", [...$colors, 'neck' => 'polo'], 3500, 1900);
            }
        }
    }

    private function template(ItemAttribute $size, string $code, string $name, array $kit, float $sell, float $buy): void
    {
        $image = $this->photo($code);
        if (! $image) {
            $image = "items/demo/$code.svg";
            Storage::disk('public')->put($image, JerseyImage::svg($kit));
        }

        $item = Item::create(['item_code' => $code, 'item_name' => $name, 'has_variants' => true, 'image' => $image]);
        $item->variantAttributes()->create(['item_attribute_id' => $size->id]);
        $item->makeVariants([$size->id => $this->sizes], $sell, $buy);
    }

    /**
     * A real photo for this kit, if you saved one as
     * storage/app/public/items/photos/{ITEM-CODE}.jpg|jpeg|png|webp (e.g. MUN-2425-HOME.png).
     * Photos are not in git, so a fresh copy of the project uses the drawings.
     */
    private function photo(string $code): ?string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
            if (Storage::disk('public')->exists($path = "items/photos/$code.$extension")) {
                return $path;
            }
        }

        return null;
    }

    /** [item_id => ['selling' => x, 'buying' => y]] */
    private function rates(): array
    {
        $lists = PriceList::all()->keyBy('id');
        $rates = [];
        foreach (ItemPrice::all() as $p) {
            $rates[$p->item_id][$lists[$p->price_list_id]->selling ? 'selling' : 'buying'] = (float) $p->rate;
        }

        return $rates;
    }

    /** Opening stock via Stock Reconciliation (M and L stock more). */
    private function openingStock(User $admin, $variants): void
    {
        $doc = StockReconciliation::create(['posting_date' => '2026-10-01', 'remarks' => 'Opening stock', 'owner_id' => $admin->id]);
        $changes = [];
        foreach ($variants as $v) {
            $size = substr($v->item_code, strrpos($v->item_code, '-') + 1);
            $qty = match ($size) {
                'M', 'L' => mt_rand(4, 14), 'XXL' => mt_rand(0, 3), default => mt_rand(1, 8)
            };
            $doc->items()->create(['item_id' => $v->id, 'qty' => $qty, 'current_qty' => 0]);
            $changes[$v->id] = $qty;
        }
        StockLedger::post($doc, $changes);
        $doc->forceFill(['docstatus' => 1])->save();
    }

    private function purchases(User $admin, $suppliers, $variants, array $rates): void
    {
        $current = $variants->filter(fn ($v) => str_contains($v->item_code, '-2627-'))->values();
        $retro = $variants->filter(fn ($v) => str_contains($v->item_code, '-RETRO-'))->values();

        $plan = [
            ['2026-10-10', $suppliers[0], $current, 1],
            ['2026-10-24', $suppliers[1], $current, 1],
            ['2026-11-05', $suppliers[2], $retro, 1],
            ['2026-11-18', $suppliers[0], $current, 1],
            [today()->toDateString(), $suppliers[1], $current, 0], // draft
        ];

        foreach ($plan as [$date, $supplier, $pool, $submit]) {
            $invoice = PurchaseInvoice::create(['supplier_id' => $supplier->id, 'posting_date' => $date, 'owner_id' => $admin->id]);
            $this->lines($invoice, $pool->random(mt_rand(6, 12)), fn () => mt_rand(4, 10), $rates, 'buying');
            if ($submit) {
                StockLedger::post($invoice, StockLedger::qtyByItem($invoice->items, 1));
                $invoice->forceFill(['docstatus' => 1])->save();
            }
        }
    }

    /**
     * Every day since 2 Oct: 0-4 sales, mostly to Walk-in Customer.
     * Now and then a row discount, an invoice discount or a free gift.
     */
    private function sales(User $admin, $customers): void
    {
        $sellers = User::whereIn('email', ['sales@example.com', 'manager@example.com'])->get()->push($admin);
        $walkIn = $customers[0];
        $regulars = $customers->slice(2)->values(); // everyone except Walk-in and Natnael
        $natnael = $this->natnaelSales();
        $giveaways = ['2026-10-18' => 'Match-day promotion giveaway', '2026-11-14' => 'Instagram contest winners'];

        foreach (Carbon::parse('2026-10-02')->daysUntil(today()) as $day) {
            $date = $day->toDateString();

            for ($n = mt_rand(0, 4); $n > 0; $n--) {
                $rows = $this->pick(mt_rand(1, 3))->map(fn ($item) => [$item, mt_rand(1, 2), 0, false])->all();
                $remarks = null;
                $discount = 0;

                $chance = mt_rand(1, 100);
                if ($chance <= 10) {        // row discount
                    $rows[0][2] = [5, 10, 15][mt_rand(0, 2)];
                    $remarks = 'Discount on '.$rows[0][0]->item_code;
                } elseif ($chance <= 15) {  // invoice discount
                    $discount = [100, 200, 300][mt_rand(0, 2)];
                    $remarks = 'Cash discount';
                } elseif ($chance <= 20) {  // free gift with the purchase
                    $rows[] = [$this->pick(1)->first(), 1, 0, true];
                    $remarks = 'Free gift with purchase';
                }

                $customer = mt_rand(1, 100) <= 85 ? $walkIn : $regulars->random();
                $this->sell($customer, $date, $sellers->random(), $rows, $discount, $remarks);
            }

            if (isset($giveaways[$date])) {
                $rows = $this->pick(3)->map(fn ($item) => [$item, 1, 0, true])->all();
                $this->sell($walkIn, $date, $admin, $rows, 0, $giveaways[$date]);
            }

            foreach ($natnael[$date] ?? [] as [$rows, $discount, $remarks]) {
                $rows = array_map(fn ($row) => [$this->inStock($row[0], $row[1]), ...array_slice($row, 1)], $rows);
                $this->sell($customers[1], $date, $sellers->random(), $rows, $discount, $remarks);
            }
        }

        // One cancelled and one draft so every status is visible
        $cancel = SalesInvoice::where('docstatus', 1)->where('customer_id', $walkIn->id)->inRandomOrder()->first();
        StockLedger::cancel($cancel);
        $cancel->forceFill(['docstatus' => 2])->save();

        $this->sell($regulars[0], today()->toDateString(), $admin, $this->pick(2)->map(fn ($item) => [$item, 1, 0, false])->all(), submit: false);
    }

    /**
     * A regular customer with every kind of sale:
     * plain, row discount, invoice discount, mixed, and one all-gift invoice.
     *
     * Rows use item codes; if that size is sold out another size of the same kit is used.
     *
     * @return array<string, array> date => [[rows, invoice discount, remarks], ...]
     */
    private function natnaelSales(): array
    {
        return [
            '2026-10-05' => [[[['ARS-2627-HOME-L', 1, 0, false], ['ARS-2627-AWAY-L', 1, 0, false]], 0, null]],
            '2026-10-19' => [[[['BAR-2526-HOME-L', 2, 0, false]], 0, null]],
            '2026-10-28' => [[[['RMA-2627-HOME-L', 1, 10, false], ['LIV-2627-HOME-L', 1, 10, false]], 0, '10% regular customer discount']],
            '2026-11-08' => [[[['MUN-RETRO-1999-HOME-L', 1, 0, false], ['JUV-RETRO-1996-HOME-L', 1, 0, false]], 500, 'Retro bundle: 500 ETB off']],
            '2026-11-15' => [[[
                ['ACM-2627-HOME-L', 1, 15, false],
                ['INT-2627-HOME-L', 1, 0, false],
                ['CHE-2425-HOME-L', 1, 0, true],
            ], 200, 'Mixed: 15% off Milan, free Chelsea jersey and 200 ETB off']],
            '2026-11-20' => [[[['TOT-2627-HOME-L', 1, 0, true], ['MCI-2627-HOME-L', 1, 0, true]], 0, 'Birthday gift: all free']],
        ];
    }

    /** The variant with this code, or another size of the same kit, with enough stock. */
    private function inStock(string $code, int $qty): Item
    {
        $kit = substr($code, 0, strrpos($code, '-') + 1); // "ARS-2627-HOME-"
        $candidates = $this->variants->filter(fn ($v) => $v->item_code === $code)
            ->merge($this->variants->filter(fn ($v) => str_starts_with($v->item_code, $kit)));

        return $candidates->first(fn ($v) => Bin::where('item_id', $v->id)->value('actual_qty') >= $qty) ?? $this->pick(1)->first();
    }

    /** Random sellable variants that still have at least 2 in stock. */
    private function pick(int $count)
    {
        $inStock = Bin::where('actual_qty', '>=', 2)->pluck('item_id');

        return $this->variants->whereIn('id', $inStock)->random($count);
    }

    /**
     * Create (and submit) a sales invoice the same way the form does.
     *
     * @param  array<int, array{0: Item, 1: int, 2: float, 3: bool}>  $rows  [item, qty, discount %, free]
     */
    private function sell(Customer $customer, string $date, User $owner, array $rows, float $discount = 0, ?string $remarks = null, bool $submit = true): void
    {
        $invoice = SalesInvoice::create([
            'customer_id' => $customer->id, 'posting_date' => $date, 'owner_id' => $owner->id,
            'discount_amount' => $discount, 'remarks' => $remarks,
        ]);

        $total = 0;
        foreach ($rows as [$item, $qty, $discountPercentage, $isFree]) {
            $rate = $this->rates[$item->id]['selling'] ?? 0;
            $amount = SalesInvoiceItem::amountFor($qty, $rate, $discountPercentage, $isFree);
            $invoice->items()->create([
                'item_id' => $item->id, 'qty' => $qty, 'rate' => $rate,
                'discount_percentage' => $discountPercentage, 'is_free_item' => $isFree, 'amount' => $amount,
            ]);
            $total += $amount;
        }
        $invoice->update(['total' => $total, 'grand_total' => max(0, $total - $discount)]);

        if ($submit) {
            StockLedger::post($invoice, StockLedger::qtyByItem($invoice->items, -1));
            $invoice->forceFill(['docstatus' => 1])->save();
        }
    }

    private function lines($invoice, $items, callable $qty, array $rates, string $type): void
    {
        $total = 0;
        foreach ($items as $item) {
            $q = $qty();
            $rate = $rates[$item->id][$type] ?? 0;
            $invoice->items()->create(['item_id' => $item->id, 'qty' => $q, 'rate' => $rate, 'amount' => $q * $rate]);
            $total += $q * $rate;
        }
        $invoice->update(['grand_total' => $total]);
    }
}
