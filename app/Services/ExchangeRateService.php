<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ExchangeRateService
{
    private const CACHE_KEY = 'frankfurter:USD:AFN';

    public function saved(): ?array
    {
        if (! DB::getSchemaBuilder()->hasTable('financial_settings')) return null;
        $setting = DB::table('financial_settings')->where('id', 1)->first();
        if (! $setting || ! is_numeric($setting->usd_to_afn_rate) || (float) $setting->usd_to_afn_rate <= 0) return null;

        return [
            'rate' => (string) $setting->usd_to_afn_rate,
            'source' => $setting->rate_source ?? 'legacy',
            'rate_date' => $setting->rate_date ?? null,
            'updated_at' => $setting->updated_at,
            'source_label' => $this->sourceLabel($setting->rate_source ?? 'legacy', $setting->rate_date ?? null, $setting->updated_at),
        ];
    }

    /** Fetch and verify the USD/AFN quote before updating the existing setting row. */
    public function refresh(): array
    {
        try {
            $quote = Cache::remember(self::CACHE_KEY, now()->addMinutes(15), fn () => $this->fetchFrankfurter());
        } catch (\Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages(['exchange_rate' => 'Frankfurter هم‌اکنون نرخ معتبر USD/AFN ارائه نکرد. نرخ ذخیره‌شده تغییر نکرد.']);
        }

        DB::table('financial_settings')->where('id', 1)->update([
            'usd_to_afn_rate' => $quote['rate'],
            'rate_source' => 'frankfurter',
            'rate_date' => $quote['date'],
            'updated_at' => $quote['fetched_at'],
        ]);

        return $this->saved() ?? throw new RuntimeException('Saved exchange rate could not be loaded.');
    }

    private function fetchFrankfurter(): array
    {
        $response = Http::acceptJson()->connectTimeout(3)->timeout(8)
            ->get('https://api.frankfurter.dev/v2/rates', ['base' => 'USD', 'quotes' => 'AFN']);

        if (! $response->successful() || ! is_array($response->json())) {
            throw new RuntimeException('Frankfurter returned an unsuccessful or malformed response.');
        }

        foreach ($response->json() as $row) {
            if (! is_array($row) || strtoupper((string) ($row['base'] ?? '')) !== 'USD'
                || strtoupper((string) ($row['quote'] ?? '')) !== 'AFN') continue;

            $rate = $row['rate'] ?? null;
            if ((! is_string($rate) && ! is_int($rate) && ! is_float($rate)) || ! is_numeric($rate)
                || ! is_finite((float) $rate) || (float) $rate <= 0) {
                throw new RuntimeException('Frankfurter returned an invalid USD/AFN rate.');
            }

            $normalized = number_format((float) $rate, 6, '.', '');
            if (! preg_match('/^\d{1,12}\.\d{6}$/', $normalized) || (float) $normalized <= 0) {
                throw new RuntimeException('Frankfurter returned an out-of-range USD/AFN rate.');
            }

            try {
                $date = Carbon::parse((string) ($row['date'] ?? ''))->toDateString();
            } catch (\Throwable) {
                throw new RuntimeException('Frankfurter returned a quote without a valid date.');
            }

            return ['rate' => $normalized, 'date' => $date, 'fetched_at' => now()->toDateTimeString()];
        }

        throw new RuntimeException('Frankfurter response did not contain an AFN quote.');
    }

    private function sourceLabel(string $source, mixed $rateDate, mixed $updatedAt): string
    {
        if ($source === 'manual') return 'نرخ دستی · '.($updatedAt ? Carbon::parse($updatedAt)->format('Y/m/d H:i') : '');
        if ($source === 'frankfurter') {
            $date = $rateDate ? Carbon::parse($rateDate)->format('Y/m/d') : '';
            $old = ($updatedAt && Carbon::parse($updatedAt)->lt(now()->subDay()))
                || ($rateDate && Carbon::parse($rateDate)->lt(now()->subDay()));
            return ($old ? 'نرخ ذخیره‌شدهٔ قدیمی از Frankfurter' : 'منبع: Frankfurter').($date ? ' · نرخ مرجع '.$date : '');
        }
        return 'آخرین نرخ ذخیره‌شدهٔ پیشین'.($updatedAt ? ' · '.Carbon::parse($updatedAt)->format('Y/m/d H:i') : '');
    }
}
