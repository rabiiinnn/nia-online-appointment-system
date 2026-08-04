<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemAuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()->isAdmin() && $request->user()->can('view audit logs'), 403);

        $query = SystemAuditLog::with('actor')->latest('created_at')->latest('id');

        if ($request->filled('event')) {
            $query->where('event', $request->string('event'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($query) use ($search) {
                $query->where('description', 'like', "%{$search}%")
                    ->orWhere('actor_name', 'like', "%{$search}%")
                    ->orWhere('actor_email', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(30)->withQueryString();
        $events = SystemAuditLog::query()->distinct()->orderBy('event')->pluck('event');

        return view('admin.audit-logs.index', compact('logs', 'events'));
    }
}
