<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $primaryKey = 'employee_id';
    protected $guarded = [];

    protected $casts = [
        'salary_amount' => 'decimal:2',
        'salary_schedule_date' => 'date',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id', 'branch_id');
    }

    public function salaries(): HasMany
    {
        return $this->hasMany(EmployeeSalary::class, 'employee_id', 'employee_id');
    }

    public function isSalaryDueOn(Carbon|string $date): bool
    {
        if (! $this->salary_schedule_date || ! $this->salary_type || (float) $this->salary_amount <= 0) return false;
        $date = Carbon::parse($date)->startOfDay();
        $start = Carbon::parse($this->salary_schedule_date)->startOfDay();
        if ($date->lt($start)) return false;

        return match ($this->salary_type) {
            'daily' => true,
            'weekly' => $start->diffInDays($date) % 7 === 0,
            'monthly' => $date->day === min($start->day, $date->daysInMonth),
            default => false,
        };
    }
}
