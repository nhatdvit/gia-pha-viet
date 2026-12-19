<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $event = $request->string('event')->toString();

        $logs = ActivityLog::query()
            ->with('user:id,name')
            ->when(array_key_exists($event, ActivityLog::EVENTS), fn ($q) => $q->where('event', $event))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('audit.index', ['logs' => $logs, 'events' => ActivityLog::EVENTS, 'selected' => $event]);
    }
}
