<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('sales, customer history, and dues show consistent item-based totals for multiple sales', function () {
    $user = User::factory()->create();
    $customer = Customer::create(['name' => 'Sales Display Customer']);
    $product = Product::create(['name' => 'Display Product', 'status' => 'active']);

    $sales = [
        [
            'currency' => 'USD', 'rate' => '1.000000', 'price' => '200.0000', 'cost_usd' => '80.0000',
            'paid' => '190.00', 'expected_total' => '200.00', 'expected_due' => '10.00', 'expected_profit' => '120.00',
        ],
        [
            'currency' => 'AFN', 'rate' => '70.000000', 'price' => '7000.0000', 'cost_usd' => '60.0000',
            'paid' => '2000.00', 'expected_total' => '7000.00', 'expected_due' => '5000.00', 'expected_profit' => '2800.00',
        ],
        [
            'currency' => 'USD', 'rate' => '1.000000', 'price' => '50.0000', 'cost_usd' => '30.0000',
            'paid' => '60.00', 'expected_total' => '50.00', 'expected_due' => '0.00', 'expected_profit' => '20.00',
        ],
    ];

    foreach ($sales as $index => $values) {
        $sale = Sale::create([
            'sale_type' => 'CUSTOMER', 'customer_id' => $customer->customer_id,
            'currency' => $values['currency'], 'exchange_rate' => $values['rate'],
            // Deliberately stale denormalized totals ensure display calculations use sale items.
            'total_amount' => '999.00', 'total_cost' => '1.00', 'amount_paid' => $values['paid'],
            'due_amount' => '1.00', 'profit_loss' => '998.00',
            'sale_date' => now()->subMinutes($index), 'request_token' => (string) Str::uuid(),
        ]);
        $sale->items()->create([
            'product_id' => $product->product_id, 'quantity' => '1.000', 'unit_price' => $values['price'],
            'total_price' => '999.00', 'unit_cost_usd' => $values['cost_usd'], 'cost_amount' => '1.00',
        ]);
        $values['sale_id'] = $sale->sale_id;
        $sales[$index] = $values;
    }

    $this->actingAs($user);

    $salesResponse = $this->get(route('all.sales'))->assertOk()
        ->assertSee('200.00 $')->assertSee('190.00 $')->assertSee('10.00 $')->assertSee('120.00 $')
        ->assertSee('7,000.00 ؋')->assertSee('2,000.00 ؋')->assertSee('5,000.00 ؋')->assertSee('2,800.00 ؋')
        ->assertDontSee('-10.00 $')
        ->assertSee('قرض باز (USD)')->assertSee('10.00 $')->assertSee('5,000.00 ؋');

    $html = $salesResponse->getContent();
    preg_match('/<table[^>]*class="[^"]*sales-table[^"]*"[^>]*>(.*?)<\/table>/s', $html, $tableMatch);
    expect($tableMatch)->not->toBeEmpty();
    preg_match_all('/<tr\b[^>]*>(.*?)<\/tr>/s', $tableMatch[1], $rows);
    expect($rows[0])->toHaveCount(4); // Header plus one row per sale.
    preg_match_all('/<th\b/', $rows[1][0], $headers);
    expect($headers[0])->toHaveCount(10);
    foreach (array_slice($rows[1], 1) as $row) {
        preg_match_all('/<td\b/', $row, $cells);
        expect($cells[0])->toHaveCount(10);
    }

    $this->get(route('customers.show', $customer->customer_id))->assertOk()
        ->assertSee('200.00 $')->assertSee('10.00 $')->assertSee('120.00 $')
        ->assertSee('7,000.00 ؋')->assertSee('5,000.00 ؋')->assertSee('2,800.00 ؋');

    $this->get(route('all.dues'))->assertOk()
        ->assertSee('10.00 $')->assertSee('5,000.00 ؋')
        ->assertSee('200.00 $')->assertSee('7,000.00 ؋')
        ->assertDontSee('-10.00 $');

    $this->get(route('sales.show', $sales[0]['sale_id']))->assertOk()
        ->assertSee('200.00')->assertSee('190.00')->assertSee('10.00')->assertSee('120.00');
});

test('recording an overpayment changes the paid and remaining values but leaves sale profit unchanged', function () {
    $user = User::factory()->create();
    $customer = Customer::create(['name' => 'Payment Display Customer']);
    $product = Product::create(['name' => 'Payment Display Product', 'status' => 'active']);
    $sale = Sale::create([
        'sale_type' => 'CUSTOMER', 'customer_id' => $customer->customer_id, 'currency' => 'USD',
        'exchange_rate' => '1.000000', 'total_amount' => '250.00', 'total_cost' => '200.00',
        // Simulate an old profit value that was incorrectly affected by the received payment.
        'amount_paid' => '100.00', 'due_amount' => '150.00', 'profit_loss' => '-90.00',
        'sale_date' => now(), 'request_token' => (string) Str::uuid(),
    ]);
    $sale->items()->create([
        'product_id' => $product->product_id, 'quantity' => '1.000', 'unit_price' => '250.0000',
        'total_price' => '250.00', 'unit_cost_usd' => '200.0000', 'cost_amount' => '200.00',
    ]);

    $this->actingAs($user)->post(route('sales.payments.store', $sale->sale_id), ['payment_amount' => '190.00'])
        ->assertRedirect(route('sales.show', $sale->sale_id));

    $this->assertDatabaseHas('sales', [
        'sale_id' => $sale->sale_id, 'amount_paid' => '290.00', 'due_amount' => '0.00', 'profit_loss' => '50.00',
    ]);
    $this->get(route('sales.show', $sale->sale_id))->assertOk()
        ->assertSee('250.00')->assertSee('290.00')->assertSee('50.00')->assertSee('پرداخت ثبت شد.')->assertSee('saleToast');
});
