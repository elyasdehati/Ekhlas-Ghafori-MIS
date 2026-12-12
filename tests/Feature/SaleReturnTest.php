<?php

use App\Models\Account;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

function makeSaleReturnFixture(array $overrides = []): array
{
    $branchId = DB::table('branches')->insertGetId(['name' => 'Return Main', 'location' => 'Test', 'is_main' => true, 'created_at' => now(), 'updated_at' => now()], 'branch_id');
    foreach (['cash', 'bank', 'receivables', 'payables', 'general'] as $type) {
        DB::table('accounts')->insert([
            'branch_id' => $branchId, 'name' => $type, 'account_code' => 'RETURN-'.$branchId.'-'.$type,
            'account_type' => $type, 'opening_balance' => '0.00', 'opening_balance_usd' => '0.00',
            'opening_balance_afn' => '0.00', 'currency' => 'USD', 'status' => 'active', 'is_system' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    $branch = Branch::findOrFail($branchId);
    $warehouse = \App\Models\Warehouse::create(['location' => 'Return Warehouse']);
    $customer = Customer::create(['name' => 'Return Customer']);
    $product = Product::create(['name' => 'Return Product', 'status' => 'active']);
    $stock = Stock::create(['product_id' => $product->product_id, 'warehouse_id' => $warehouse->warehouse_id, 'quantity' => '8.000']);
    $sale = Sale::create(array_merge([
        'sale_type' => 'CUSTOMER', 'customer_id' => $customer->customer_id,
        'warehouse_id' => $warehouse->warehouse_id, 'currency' => 'USD', 'exchange_rate' => '1.000000',
        'total_amount' => '20.00', 'total_cost' => '10.00', 'amount_paid' => '0.00',
        'due_amount' => '20.00', 'profit_loss' => '10.00', 'financially_posted' => true,
        'sale_date' => now(), 'request_token' => (string) Str::uuid(),
    ], $overrides));
    $item = $sale->items()->create([
        'product_id' => $product->product_id, 'quantity' => '2.000', 'unit_price' => '10.0000',
        'total_price' => '20.00', 'unit_cost_usd' => '5.0000', 'cost_amount' => '10.00',
    ]);

    return compact('branch', 'warehouse', 'customer', 'product', 'stock', 'sale', 'item');
}

test('partial sale returns restore stock, recalculate the due, and are idempotent', function () {
    $fixture = makeSaleReturnFixture();
    $user = User::factory()->create();
    $token = (string) Str::uuid();
    $payload = [
        'request_token' => $token, 'return_date' => now()->toDateString(),
        'items' => [['sale_item_id' => $fixture['item']->sale_item_id, 'quantity' => '1.000']],
    ];

    $this->actingAs($user)->post(route('sales.returns.store', $fixture['sale']->sale_id), $payload)
        ->assertRedirect(route('sales.show', $fixture['sale']->sale_id));
    $this->post(route('sales.returns.store', $fixture['sale']->sale_id), $payload)
        ->assertRedirect(route('sales.show', $fixture['sale']->sale_id));

    expect(Sale::find($fixture['sale']->sale_id)->only(['total_amount', 'total_cost', 'amount_paid', 'due_amount']))
        ->toMatchArray(['total_amount' => '10.00', 'total_cost' => '5.00', 'amount_paid' => '0.00', 'due_amount' => '10.00']);
    expect((string) $fixture['stock']->fresh()->quantity)->toBe('9.000');
    $this->assertDatabaseCount('sale_returns', 1);
    $this->assertDatabaseHas('account_transactions', ['source_type' => 'sale_return_receivable', 'amount' => '10.00']);
    $this->get(route('all.sales'))->assertOk()->assertSee('برگشت‌های فروش')->assertSee('Return Customer')->assertSee('10.00 $');
});

test('returns of already paid sales refund the selected account', function () {
    $fixture = makeSaleReturnFixture(['amount_paid' => '20.00', 'due_amount' => '0.00']);
    $user = User::factory()->create();
    $cash = Account::where('branch_id', $fixture['branch']->branch_id)->where('account_type', 'cash')->firstOrFail();
    $cash->update(['opening_balance_usd' => '50.00']);

    $this->actingAs($user)->post(route('sales.returns.store', $fixture['sale']->sale_id), [
        'request_token' => (string) Str::uuid(), 'return_date' => now()->toDateString(),
        'payment_account_id' => $cash->account_id,
        'items' => [['sale_item_id' => $fixture['item']->sale_item_id, 'quantity' => '1.000']],
    ])->assertRedirect(route('sales.show', $fixture['sale']->sale_id));

    $this->assertDatabaseHas('sale_returns', ['sale_id' => $fixture['sale']->sale_id, 'return_amount' => '10.00', 'refund_amount' => '10.00']);
    $this->assertDatabaseHas('account_transactions', ['account_id' => $cash->account_id, 'source_type' => 'sale_return_cash', 'direction' => 'out', 'amount' => '10.00']);
    expect($cash->fresh()->balances()['USD'])->toBe('40.00');
    expect(Sale::find($fixture['sale']->sale_id)->amount_paid)->toBe('10.00');
});

test('a return cannot exceed the unreturned quantity', function () {
    $fixture = makeSaleReturnFixture();
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('sales.show', $fixture['sale']->sale_id))
        ->post(route('sales.returns.store', $fixture['sale']->sale_id), [
            'request_token' => (string) Str::uuid(), 'return_date' => now()->toDateString(),
            'items' => [['sale_item_id' => $fixture['item']->sale_item_id, 'quantity' => '3.000']],
        ])->assertRedirect(route('sales.show', $fixture['sale']->sale_id))->assertSessionHasErrors('items');

    $this->assertDatabaseCount('sale_returns', 0);
    expect((string) $fixture['stock']->fresh()->quantity)->toBe('8.000');
});
