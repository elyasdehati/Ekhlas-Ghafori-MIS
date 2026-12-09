<?php

namespace App\Support;

use Illuminate\Http\Request;

final class TablePagination
{
    public static function perPage(Request $request): int
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'in:25,50,100'],
        ]);

        return (int) ($validated['per_page'] ?? 25);
    }
}
