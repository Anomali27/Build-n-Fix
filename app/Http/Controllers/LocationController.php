<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        $locations = Branch::query()->orderBy('id')->get();

        return view('locations.index', compact('locations'));
    }
}
