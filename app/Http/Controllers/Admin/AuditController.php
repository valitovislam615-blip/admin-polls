<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-audit');

        $query = AuditLog::query()->with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        if ($request->filled('auditable_type')) {
            $query->where('auditable_type', $request->input('auditable_type'));
        }

        $tz = config('app.display_timezone', 'Asia/Almaty');
        if ($request->filled('date_from')) {
            $fromUtc = Carbon::parse($request->input('date_from'), $tz)->startOfDay()->utc();
            $query->where('created_at', '>=', $fromUtc);
        }
        if ($request->filled('date_to')) {
            $toUtc = Carbon::parse($request->input('date_to'), $tz)->endOfDay()->utc();
            $query->where('created_at', '<=', $toUtc);
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $users = User::orderBy('login')->get();
        $entityTypes = ['Category', 'Poll', 'Question', 'QuestionOption', 'ShortLink', 'PollResponse', 'ApiToken'];

        return view('admin.audit.index', compact('logs', 'users', 'entityTypes'));
    }
}
