<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);
    Cache::flush();
});

function rateAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['is_admin' => true])->save();
    return $user;
}

test('admin can refresh only a valid USD to AFN quote from Frankfurter', function () {
    Http::fake(['api.frankfurter.dev/*' => Http::response([
        ['date' => '2026-12-08', 'base' => 'USD', 'quote' => 'AFN', 'rate' => 66.5],
    ], 200)]);

    $this->actingAs(rateAdmin())->postJson(route('accounts.exchange-rate.refresh'))
        ->assertOk()->assertJsonPath('rate', '66.500000')->assertJsonPath('source', 'frankfurter');

    $this->assertDatabaseHas('financial_settings', [
        'id' => 1, 'usd_to_afn_rate' => '66.500000', 'rate_source' => 'frankfurter', 'rate_date' => '2026-12-08',
    ]);
    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://api.frankfurter.dev/v2/rates?')
        && str_contains($request->url(), 'base=USD') && str_contains($request->url(), 'quotes=AFN'));
});

test('missing AFN or invalid API rates preserve the last saved rate', function () {
    Http::fake(['api.frankfurter.dev/*' => Http::response([
        ['date' => '2026-12-08', 'base' => 'USD', 'quote' => 'EUR', 'rate' => 0.92],
    ], 200)]);

    $this->actingAs(rateAdmin())->postJson(route('accounts.exchange-rate.refresh'))
        ->assertStatus(503)->assertJsonPath('saved.rate', '69.500000');
    $this->assertDatabaseHas('financial_settings', ['id' => 1, 'usd_to_afn_rate' => '69.500000']);
});

test('zero and unavailable API responses never replace a valid saved rate', function () {
    Http::fakeSequence()->push([
        ['date' => '2026-12-08', 'base' => 'USD', 'quote' => 'AFN', 'rate' => 0],
    ], 200)->push(['message' => 'unavailable'], 503);
    $this->actingAs(rateAdmin());

    $this->postJson(route('accounts.exchange-rate.refresh'))->assertStatus(503);
    Cache::forget('frankfurter:USD:AFN');
    $this->postJson(route('accounts.exchange-rate.refresh'))->assertStatus(503);
    $this->assertDatabaseHas('financial_settings', ['id' => 1, 'usd_to_afn_rate' => '69.500000', 'rate_source' => 'legacy']);
});

test('manual rates remain marked manual and only administrators may refresh', function () {
    $admin = rateAdmin();
    $this->actingAs($admin)->patch(route('accounts.exchange-rate.update'), ['usd_to_afn_rate' => '70.250000'])
        ->assertRedirect(route('accounts.index'));
    $this->assertDatabaseHas('financial_settings', ['id' => 1, 'usd_to_afn_rate' => '70.250000', 'rate_source' => 'manual']);

    $this->actingAs(User::factory()->create())->postJson(route('accounts.exchange-rate.refresh'))->assertForbidden();
    Http::assertNothingSent();
});

test('repeated navbar refresh requests are throttled', function () {
    Http::fake(['api.frankfurter.dev/*' => Http::response([
        ['date' => '2026-12-08', 'base' => 'USD', 'quote' => 'AFN', 'rate' => 66.5],
    ], 200)]);
    $this->actingAs(rateAdmin());

    for ($request = 0; $request < 4; $request++) {
        $this->postJson(route('accounts.exchange-rate.refresh'))->assertOk();
    }
    $this->postJson(route('accounts.exchange-rate.refresh'))->assertTooManyRequests();
    Http::assertSentCount(1);
});

test('navbar calculator starts with the saved rate rather than a hardcoded browser rate', function () {
    $user = User::factory()->create();
    DB::table('financial_settings')->where('id', 1)->update([
        'usd_to_afn_rate' => '71.250000', 'rate_source' => 'manual', 'updated_at' => now(),
    ]);

    $this->actingAs($user)->get(route('all.product'))->assertOk()
        ->assertSee('data-rate-value="71.250000"', false)
        ->assertSee('نرخ دستی', false);
});
