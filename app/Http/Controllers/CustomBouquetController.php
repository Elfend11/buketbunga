<?php

namespace App\Http\Controllers;

class CustomBouquetController extends Controller
{
    public function create()
    {
        return view('customer.custom.create');
    }
}
