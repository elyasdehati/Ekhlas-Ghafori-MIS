<?php

use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('authenticated user can create update and delete an unused branch', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('branches.store'), ['name' => 'North Branch', 'location' => 'Kabul', 'note' => 'Main outlet'])
        ->assertRedirect(route('all.branches'));
    $branch = Branch::where('name', 'North Branch')->firstOrFail();

    $this->patch(route('branches.update', $branch->branch_id), ['name' => 'Central Branch', 'location' => 'Herat', 'note' => null])
        ->assertRedirect(route('all.branches'));
    $this->assertDatabaseHas('branches', ['branch_id' => $branch->branch_id, 'name' => 'Central Branch', 'location' => 'Herat']);

    $this->delete(route('branches.destroy', $branch->branch_id))->assertRedirect(route('all.branches'));
    $this->assertDatabaseMissing('branches', ['branch_id' => $branch->branch_id]);
});

test('branch deletion is blocked when stock or transfer history exists', function () {
    $user = User::factory()->create();
    $branch = Branch::create(['name' => 'South Branch', 'location' => 'Kandahar']);
    $product = Product::create(['name' => 'Tea', 'sell_price' => 5, 'sell_currency' => 'AFN', 'status' => 'active']);
    Stock::create(['product_id' => $product->product_id, 'branch_id' => $branch->branch_id, 'quantity' => '2.000']);

    $this->actingAs($user)->delete(route('branches.destroy', $branch->branch_id))
        ->assertRedirect()->assertSessionHas('error');
    $this->assertDatabaseHas('branches', ['branch_id' => $branch->branch_id]);

    $stock = Stock::firstOrFail();
    $stock->delete();
    $warehouse = Warehouse::create(['location' => 'Main Warehouse']);
    StockTransfer::create([
        'product_id' => $product->product_id,
        'from_location_type' => 'warehouse', 'from_location_id' => $warehouse->warehouse_id,
        'to_location_type' => 'branch', 'to_location_id' => $branch->branch_id,
        'quantity' => '1.000', 'date' => now(), 'status' => 'cancelled',
    ]);

    $this->delete(route('branches.destroy', $branch->branch_id))->assertRedirect()->assertSessionHas('error');
    $this->assertDatabaseHas('branches', ['branch_id' => $branch->branch_id]);
});

test('branch details calculate current stock and the pipeline only shows recorded completed transfers', function () {
    $user = User::factory()->create();
    $branch = Branch::create(['name' => 'West Branch', 'location' => 'Herat']);
    $warehouse = Warehouse::create(['location' => 'Central Warehouse']);
    $product = Product::create(['name' => 'Rice', 'category' => 'Food', 'barcode' => 'R-1', 'sell_price' => 7, 'sell_currency' => 'AFN', 'status' => 'active']);
    Stock::create(['product_id' => $product->product_id, 'branch_id' => $branch->branch_id, 'quantity' => '3.250']);
    StockTransfer::create([
        'product_id' => $product->product_id,
        'from_location_type' => 'warehouse', 'from_location_id' => $warehouse->warehouse_id,
        'to_location_type' => 'branch', 'to_location_id' => $branch->branch_id,
        'quantity' => '3.250', 'date' => now(), 'status' => 'completed',
    ]);

    $this->actingAs($user)->get(route('branches.show', $branch->branch_id))
        ->assertOk()->assertSee('3.250')->assertSee('Rice')->assertSee('Central Warehouse');
    $this->get(route('all.branches'))->assertOk()->assertSee('West Branch')->assertSee('Central Warehouse')->assertSee('3.25');
});

test('branch management requires authentication and validates required fields', function () {
    $this->get(route('all.branches'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->post(route('branches.store'), ['name' => '', 'location' => ''])
        ->assertSessionHasErrors(['name', 'location']);
});
