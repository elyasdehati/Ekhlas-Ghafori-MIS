<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class DatePeriodFilter
{
    public static function apply(Builder $query, Request $request, string $column): array
    {
        $data = $request->validate([
            'period' => ['nullable', Rule::in(['daily', 'weekly', 'monthly', 'yearly', 'custom'])],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);
        $period = $data['period'] ?? '';
        $today = Carbon::today();
        $from = $data['from_date'] ?? null;
        $to = $data['to_date'] ?? null;
        if ($period === 'daily') $from = $to = $today->toDateString();
        elseif ($period === 'weekly') { $from = $today->copy()->startOfWeek()->toDateString(); $to = $today->toDateString(); }
        elseif ($period === 'monthly') { $from = $today->copy()->startOfMonth()->toDateString(); $to = $today->toDateString(); }
        elseif ($period === 'yearly') { $from = $today->copy()->startOfYear()->toDateString(); $to = $today->toDateString(); }
        elseif ($period !== 'custom') { $from = $to = null; }
        if ($period === 'custom' && (($from && ! $to) || (! $from && $to))) {
            throw ValidationException::withMessages(['from_date' => 'برای بازهٔ سفارشی، تاریخ آغاز و پایان را انتخاب کنید.']);
        }
        if ($from) $query->whereDate($column, '>=', $from);
        if ($to) $query->whereDate($column, '<=', $to);
        return ['period' => $period, 'from_date' => $from, 'to_date' => $to];
    }
}
