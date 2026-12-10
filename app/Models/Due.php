<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Due extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'loan_date' => 'date',
        'financially_posted' => 'boolean',
    ];
}
