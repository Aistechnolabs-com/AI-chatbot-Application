<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        $optionGroups = DropdownOptionsController::optionGroups();

        return view('crm.hubspot.settings.index', compact('optionGroups'));
    }
}
