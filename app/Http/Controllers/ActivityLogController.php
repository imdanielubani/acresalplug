<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\EiaApplication;
use App\Models\EiaCategory;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'user' => ['nullable', 'integer'],
        ]);

        $search = trim((string) $request->query('q', ''));

        $logs = ActivityLog::query()
            ->with('user')
            ->when($search !== '', fn ($query) => $query->where('description', 'like', "%{$search}%"))
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->query('action')))
            ->when($request->filled('user'), fn ($query) => $query->where('user_id', $request->query('user')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->query('to')))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        // Options for the filter dropdowns
        $actions = ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        $users = User::query()
            ->whereIn('id', ActivityLog::query()->whereNotNull('user_id')->select('user_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('activity.index', compact('logs', 'actions', 'users'));
    }

    public function show(ActivityLog $log)
    {
        $log->load('user');

        // Link to the record this entry is about, if it still exists
        $subject = $log->subject_type ? $log->subject : null;

        $subjectUrl = match (true) {
            $subject instanceof EiaApplication => route('applications.show', $subject),
            $subject instanceof User => route('users.show', $subject),
            $subject instanceof EiaCategory => route('categories.show', $subject),
            default => null,
        };

        return view('activity.show', compact('log', 'subject', 'subjectUrl'));
    }
}