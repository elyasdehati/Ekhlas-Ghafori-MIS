<?php

use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);
});

test('main store defaults are provisioned without branch ownership', function () {
    $accounts = Account::whereNull('branch_id')->where('is_system', true)->get();
    expect($accounts->pluck('account_type')->sort()->values()->all())->toBe(['bank', 'cash', 'general', 'payables', 'receivables']);
});

test('new branches automatically receive only their three defaults', function () {
    $branch = Branch::create(['name' => 'East', 'location' => 'Kabul']);
    expect($branch->accounts()->count())->toBe(3)
        ->and($branch->accounts()->pluck('account_type')->sort()->values()->all())->toBe(['expense', 'general', 'income']);
});

test('account CRUD enforces ownership types and system protection', function () {
    $user = User::factory()->create();
    $branch = Branch::create(['name' => 'North', 'location' => 'Herat']);
    $this->actingAs($user)->post(route('accounts.store'), [
        'branch_id' => $branch->branch_id, 'name' => 'Branch Cash', 'account_code' => 'NORTH-CASH',
        'account_type' => 'cash', 'opening_balance_usd' => '0', 'opening_balance_afn' => '0', 'status' => 'active',
    ])->assertSessionHasErrors('account_type');

    $this->post(route('accounts.store'), [
        'name' => 'Reserve', 'account_code' => 'MAIN-RESERVE', 'account_type' => 'general',
        'opening_balance_usd' => '25.00', 'opening_balance_afn' => '750.00', 'status' => 'active',
    ])->assertRedirect(route('accounts.index'));
    $account = Account::where('account_code', 'MAIN-RESERVE')->firstOrFail();
    $this->patch(route('accounts.update', $account->account_id), [
        'name' => 'Reserve Updated', 'account_code' => 'MAIN-RESERVE', 'account_type' => 'general',
        'opening_balance_usd' => '35.00', 'opening_balance_afn' => '900.00', 'status' => 'inactive',
    ])->assertRedirect(route('accounts.index'));
    $this->assertDatabaseHas('accounts', ['account_id' => $account->account_id, 'name' => 'Reserve Updated', 'opening_balance_usd' => '35.00', 'opening_balance_afn' => '900.00']);

    $system = Account::where('account_code', 'MAIN-CASH')->firstOrFail();
    $this->delete(route('accounts.destroy', $system->account_id))->assertRedirect()->assertSessionHas('error');
    $this->get(route('accounts.show', $account->account_id))->assertOk()->assertSee('Reserve Updated');
});

test('new main and branch accounts carry both currency opening balances', function () {
    $user = User::factory()->create();
    $branch = Branch::create(['name' => 'South', 'location' => 'Kandahar']);
    $this->actingAs($user)->get(route('accounts.index'))->assertOk()->assertSee('ماندهٔ USD')->assertSee('ماندهٔ AFN');
    expect($branch->accounts()->where('is_system', true)->count())->toBe(3);
    foreach (Account::all() as $account) {
        expect((string) $account->opening_balance_usd)->toBe('0.00')
            ->and((string) $account->opening_balance_afn)->toBe('0.00');
    }
});

test('currency exchanges create paired ledger entries and retain their historical rate', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $account = Account::where('account_code', 'MAIN-CASH')->firstOrFail();
    $account->update(['opening_balance_usd' => '100.00', 'opening_balance_afn' => '10000.00']);

    $this->patch(route('accounts.exchange-rate.update'), ['usd_to_afn_rate' => '70.000000'])->assertRedirect(route('accounts.index'));
    $this->post(route('accounts.exchange', $account->account_id), [
        'source_currency' => 'USD', 'source_amount' => '10.00', 'exchange_rate' => '70.000000',
        'exchange_date' => '2026-12-08 10:00:00', 'request_token' => (string) \Illuminate\Support\Str::uuid(),
    ])->assertRedirect(route('accounts.show', $account->account_id));
    $exchange = \App\Models\AccountExchange::firstOrFail();
    expect((string) $exchange->source_amount)->toBe('10.00')
        ->and((string) $exchange->target_amount)->toBe('700.00')
        ->and($exchange->exchange_rate)->toBe('70.000000')
        ->and(AccountTransaction::where('exchange_id', $exchange->exchange_id)->count())->toBe(2);

    $this->patch(route('accounts.exchange-rate.update'), ['usd_to_afn_rate' => '72.000000'])->assertRedirect(route('accounts.index'));
    expect((string) $exchange->fresh()->exchange_rate)->toBe('70.000000');

    $this->post(route('accounts.exchange', $account->account_id), [
        'source_currency' => 'AFN', 'source_amount' => '720.00', 'exchange_rate' => '72.000000',
        'exchange_date' => '2026-12-09 10:00:00', 'request_token' => (string) \Illuminate\Support\Str::uuid(),
    ])->assertRedirect(route('accounts.show', $account->account_id));
    $balances = $account->fresh()->balances();
    expect(\App\Support\MoneyFormatter::format($balances['USD']))->toBe('100.00')
        ->and(\App\Support\MoneyFormatter::format($balances['AFN']))->toBe('9,980.00');
});

test('currency exchange refuses insufficient funds and rate updates require an administrator', function () {
    $user = User::factory()->create();
    $account = Account::where('account_code', 'MAIN-CASH')->firstOrFail();
    $this->actingAs($user)->post(route('accounts.exchange', $account->account_id), [
        'source_currency' => 'USD', 'source_amount' => '1.00', 'exchange_rate' => '69.500000',
        'exchange_date' => now()->format('Y-m-d H:i:s'), 'request_token' => (string) \Illuminate\Support\Str::uuid(),
    ])->assertSessionHasErrors('source_amount');

    $user->forceFill(['is_admin' => false])->save();
    $this->patch(route('accounts.exchange-rate.update'), ['usd_to_afn_rate' => '71.000000'])->assertForbidden();
});
