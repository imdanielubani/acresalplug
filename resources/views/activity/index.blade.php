@extends('layouts.app')

@section('title', 'Activity log')
@section('heading', 'Activity log')

@section('content')
@php
    $actionBadge = [
        'created' => 'bg-brand-50 text-brand-700',
        'updated' => 'bg-sky-50 text-sky-700',
        'deleted' => 'bg-red-50 text-red-600',
        'login' => 'bg-slate-100 text-slate-600',
        'logout' => 'bg-slate-100 text-slate-600',
    ];
    $hasFilters = request()->hasAny(['q', 'action', 'user', 'from', 'to']);
@endphp

<div class="space-y-4">
    <section data-anim class="card">
        <form method="GET" action="{{ route('activity.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-12">
            <div class="xl:col-span-3">
                <label for="q" class="mb-1 block text-xs text-slate-500">Search</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search descriptions" autocomplete="off" class="field py-2.5 text-base sm:text-sm">
            </div>

            <div class="xl:col-span-2">
                <label for="action" class="mb-1 block text-xs text-slate-500">Action</label>
                <select id="action" name="action" class="field py-2.5 text-base sm:text-sm">
                    <option value="">All actions</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(request('action') === $action)>{{ ucfirst($action) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="xl:col-span-3">
                <label for="user" class="mb-1 block text-xs text-slate-500">Done by</label>
                <select id="user" name="user" class="field py-2.5 text-base sm:text-sm">
                    <option value="">Everyone</option>
                    @foreach ($users as $person)
                        <option value="{{ $person->id }}" @selected((string) request('user') === (string) $person->id)>{{ $person->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="xl:col-span-2">
                <label for="from" class="mb-1 block text-xs text-slate-500">From</label>
                <input id="from" name="from" type="date" value="{{ request('from') }}" class="field py-2.5 text-base sm:text-sm">
            </div>

            <div class="xl:col-span-2">
                <label for="to" class="mb-1 block text-xs text-slate-500">To</label>
                <input id="to" name="to" type="date" value="{{ request('to') }}" class="field py-2.5 text-base sm:text-sm">
            </div>

            <div class="flex items-center justify-end gap-2 sm:col-span-2 xl:col-span-12">
                @if ($hasFilters)
                    <a href="{{ route('activity.index') }}" class="rounded-full px-5 py-2.5 text-sm font-medium text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">Clear</a>
                @endif
                <button type="submit" class="btn py-2.5">Apply filters</button>
            </div>
        </form>
    </section>

    <section data-anim class="card">
        <div class="hidden grid-cols-12 gap-4 rounded-2xl bg-slate-50 px-4 py-2.5 text-xs font-medium text-slate-500 md:grid">
            <span class="col-span-2">When</span>
            <span class="col-span-3">Done by</span>
            <span class="col-span-2">Action</span>
            <span class="col-span-5">Activity</span>
        </div>

        <div class="md:px-4">
            @forelse ($logs as $log)
                <div class="grid gap-2 border-t border-slate-100 py-4 first:border-t-0 md:grid-cols-12 md:items-center md:gap-4">
                    <p class="text-xs text-slate-500 md:col-span-2" title="{{ $log->created_at->format('M j, Y, g:i:s A') }}">
                        {{ $log->created_at->format('M j, g:i A') }}
                        <span class="block text-slate-400">{{ $log->created_at->diffForHumans() }}</span>
                    </p>

                    <div class="min-w-0 md:col-span-3">
                        @if ($log->user)
                            <p class="truncate text-sm font-medium text-slate-900">{{ $log->user->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $log->user->role->label() }}</p>
                        @else
                            <p class="text-sm text-slate-500">System or guest</p>
                        @endif
                    </div>

                    <div class="md:col-span-2">
                        <span class="badge {{ $actionBadge[$log->action] ?? 'bg-amber-50 text-amber-700' }}">{{ ucfirst($log->action) }}</span>
                    </div>

                    <a href="{{ route('activity.show', $log) }}" class="group min-w-0 md:col-span-5">
                        <p class="truncate text-sm text-slate-800 group-hover:text-brand-700">{{ $log->description }}</p>
                        <p class="truncate text-xs text-slate-400">{{ $log->ip_address ?? 'No IP recorded' }} · View details</p>
                    </a>
                </div>
            @empty
                <p class="py-12 text-center text-sm text-slate-500">
                    {{ $hasFilters ? 'No activity matches these filters.' : 'No activity recorded yet. Changes made from now on will appear here.' }}
                </p>
            @endforelse
        </div>

        @if ($logs->hasPages())
            <div class="mt-4 border-t border-slate-100 pt-4">{{ $logs->links() }}</div>
        @endif
    </section>
</div>
@endsection