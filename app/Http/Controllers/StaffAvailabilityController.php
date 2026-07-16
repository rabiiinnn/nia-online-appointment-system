<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StaffAvailabilityController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('manage own availability'), 403);

        return view('staff-availability.index');
    }
}
