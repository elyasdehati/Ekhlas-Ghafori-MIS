<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\Supplier;

class SupplierController extends Controller
{
    public function AllSuppliers(){
        return view('user.backend.supplier.index', [
            'suppliers' => Supplier::all(),
        ]);
    }
}
