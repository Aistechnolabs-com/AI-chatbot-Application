<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view dashboard');
    }

    public function index(): View
    {
        return view('crm.hubspot.index');
    }
}

