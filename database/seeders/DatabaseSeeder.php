<?php

namespace Database\Seeders;

use App\Actions\Invoices\IssueInvoice;
use App\Actions\Invoices\RecordInvoicePayment;
use App\Actions\Invoices\VoidInvoice;
use App\Actions\Orders\CreateOrder;
use App\Actions\Orders\PlaceOrder;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Builds a small, realistic book of business through the real actions, so the
 * seeded data always satisfies the same rules the API enforces.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        fake()->seed(20260101);

        $customers = collect([
            ['Rana Khoury', 'rana.khoury@cedarandco.com', '+961 1 336 220', 'Cedar & Co'],
            ['Omar Haddad', 'omar@northwindtrading.ae', '+971 4 553 8891', 'Northwind Trading'],
            ['Layla Nasser', 'layla.nasser@levantlogistics.com', '+961 1 448 902', 'Levant Logistics'],
            ['Tarek Mansour', 'tarek@blueharbor.io', '+971 4 220 7715', 'Blue Harbor'],
            ['Nadia Fares', 'nadia.fares@atlasretail.com', '+961 1 902 331', 'Atlas Retail Group'],
            ['Joseph Aoun', 'joseph@meridianapps.com', '+961 1 611 480', 'Meridian Apps'],
            ['Sara Idrissi', 'sara@olivebranchstudio.com', '+212 5 22 41 08', 'Olive Branch Studio'],
            ['Karim Salameh', 'karim@sunspire.dev', '+961 1 755 019', 'Sunspire Digital'],
        ])->map(fn (array $row) => Customer::create([
            'name' => $row[0],
            'email' => $row[1],
            'phone' => $row[2],
            'company' => $row[3],
        ]));

        $products = collect([
            ['API-INT-01', 'API integration package', 250_000],
            ['SUP-RET-01', 'Monthly support retainer', 120_000],
            ['DATA-MIG-01', 'Data migration (per source)', 90_000],
            ['REP-CUS-01', 'Custom reporting module', 175_000],
            ['SLA-PRI-01', 'Priority SLA upgrade', 45_000],
            ['TRN-WRK-01', 'Developer training workshop (per seat)', 30_000],
        ])->map(fn (array $row) => Product::create([
            'sku' => $row[0],
            'name' => $row[1],
            'unit_price_cents' => $row[2],
            'currency' => 'USD',
            'is_active' => true,
        ]));

        $createOrder = app(CreateOrder::class);
        $placeOrder = app(PlaceOrder::class);
        $issueInvoice = app(IssueInvoice::class);
        $recordPayment = app(RecordInvoicePayment::class);
        $voidInvoice = app(VoidInvoice::class);

        for ($i = 0; $i < 24; $i++) {
            $lines = $products->random(random_int(1, 3))
                ->map(fn (Product $product) => [
                    'product_id' => $product->id,
                    'quantity' => random_int(1, 3),
                ])
                ->values()
                ->all();

            $order = $createOrder->handle(
                customer: $customers[$i % $customers->count()],
                items: $lines,
                taxRateBasisPoints: $i % 3 === 0 ? 1100 : 0,
                notes: $i % 5 === 0 ? 'Net 30 terms agreed by email.' : null,
            );

            if ($i < 3) {
                continue; // left as drafts
            }

            $placeOrder->handle($order);

            if ($i < 11) {
                continue; // pending, not invoiced yet
            }

            $invoice = $issueInvoice->handle($order);

            if ($i >= 18 && $i < 22) {
                $recordPayment->handle($invoice);
            }

            if ($i >= 22) {
                $voidInvoice->handle($invoice);
            }
        }

        $this->command?->info(sprintf(
            'Seeded %d customers, %d products and 24 orders (3 draft, 8 pending, 7 invoiced, 4 paid, 2 voided).',
            $customers->count(),
            $products->count(),
        ));
    }
}
