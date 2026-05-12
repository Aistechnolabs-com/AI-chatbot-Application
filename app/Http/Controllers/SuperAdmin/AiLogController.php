<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AiLog;
use Illuminate\Http\Request;

class AiLogController extends Controller
{
    /**
     * Display a listing of the AI logs.
     */
    public function index()
    {
        $logs = AiLog::with(['user', 'target','client'])->latest()->paginate(20);
        return view('super-admin.ai-logs.index', compact('logs'));
    }
}
