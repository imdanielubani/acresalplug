@extends('layouts.app')

@section('title', 'Activity details')
@section('heading', 'Activity details')

@section('content')
@php
    $actionBadge = [
        'created' => 'bg-brand-50 text-brand-700',
        'updated' => 'bg-sky-50 text-sky-700',
        'deleted' => 'bg-red-50 text-red-600',
        'login' => 'bg-slate-100 text-slate-600',
        'logout' => 'bg-slate-100 text-slate-600',
    ];

    $props = $log->properties ?? [];

    $format = fn ($value) => match (true) {
        is_null($value) => 'empty',
        is_bool($value) => $value ? 'true' : 'false',
        is_array($value) => json_encode($value),
        default => (string) $value,
    };

    $subjectName = $log->subject_type
        ? \Illuminate\Support\Str::headline(class_basename($log->subject_type)).' #'.$log->subject_id
        : 'None';
@endphp

<div class="mx-auto max-w-4xl space-y-4">
    <a href="{{ route('activity.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
        Back to activity log
    </a>

    <section data-anim class="card">
        <span class="badge {{ $actionBadge[$log->action] ?? 'bg-amber-50 text-amber-700' }}">{{ ucfirst($log->action) }}</span>
        <h2 class="mt-3 break-words text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $log->description }}</h2>

        <dl class="mt-6 grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">When</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $log->created_at->format('M j, Y, g:i:s A') }}</dd>
                <dd class="text-xs text-slate-500">{{ $log->created_at->diffForHumans() }}</dd>
            </div>

            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Done by</dt>
                @if ($log->user)
                    <dd class="mt-1 text-sm font-semibold text-slate-900">
                        <a href="{{ route('users.show', $log->user) }}" class="hover:text-brand-700 hover:underline">{{ $log->user->name }}</a>
                    </dd>
                    <dd class="text-xs text-slate-500">{{ $log->user->role->label() }}</dd>
                @else
                    <dd class="mt-1 text-sm font-semibold text-slate-900">System or guest</dd>
                    <dd class="text-xs text-slate-500">No signed-in user, for example a new registration</dd>
                @endif
            </div>

            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">IP address</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $log->ip_address ?? 'Not recorded' }}</dd>
            </div>

            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Record</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">
                    @if ($subjectUrl)
                        <a href="{{ $subjectUrl }}" class="text-brand-700 hover:underline">{{ $subjectName }}</a>
                    @else
                        {{ $subjectName }}
                    @endif
                </dd>
                @if ($log->subject_type && ! $subject)
                    <dd class="text-xs text-slate-500">This record no longer exists or has no page.</dd>
                @endif
            </div>
        </dl>
    </section>

    <section data-anim class="card">
        <h3 class="text-base font-semibold text-slate-900">
            {{ isset($props['new']) ? 'What changed' : 'Recorded values' }}
        </h3>

        @if (isset($props['new']))
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[32rem] text-left text-sm">
                    <thead>
                        <tr class="text-xs text-slate-500">
                            <th class="rounded-l-2xl bg-slate-50 px-4 py-2.5 font-medium">Field</th>
                            <th class="bg-slate-50 px-4 py-2.5 font-medium">Before</th>
                            <th class="rounded-r-2xl bg-slate-50 px-4 py-2.5 font-medium">After</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($props['new'] as $field => $after)
                            <tr class="border-t border-slate-100 align-top">
                                <td class="px-4 py-3 font-medium text-slate-700">{{ \Illuminate\Support\Str::headline($field) }}</td>
                                <td class="break-words px-4 py-3 text-slate-500">{{ $format($props['old'][$field] ?? null) }}</td>
                                <td class="break-words px-4 py-3 font-medium text-slate-900">{{ $format($after) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif (! empty($props['attributes']))
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[24rem] text-left text-sm">
                    <thead>
                        <tr class="text-xs text-slate-500">
                            <th class="rounded-l-2xl bg-slate-50 px-4 py-2.5 font-medium">Field</th>
                            <th class="rounded-r-2xl bg-slate-50 px-4 py-2.5 font-medium">Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($props['attributes'] as $field => $value)
                            <tr class="border-t border-slate-100 align-top">
                                <td class="px-4 py-3 font-medium text-slate-700">{{ \Illuminate\Support\Str::headline($field) }}</td>
                                <td class="break-words px-4 py-3 text-slate-900">{{ $format($value) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mt-3 text-sm text-slate-500">No field details were recorded for this entry.</p>
        @endif
    </section>
</div>
@endsection