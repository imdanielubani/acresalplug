@use('App\Enums\ApplicationStatus')
@extends('layouts.app')

@section('title', $isBackOffice ? 'All Applications' : 'My Applications')
@section('heading', $isBackOffice ? 'All Applications' : 'My Applications')

@section('content')
@php
    $badge = [
        'draft' => 'bg-slate-100 text-slate-600',
        'pending_review' => 'bg-amber-50 text-amber-700',
        'declined' => 'bg-red-50 text-red-600',
        'awaiting_upload' => 'bg-sky-50 text-sky-700',
        'approved' => 'bg-brand-50 text-brand-700',
    ];
    $indexRoute = $isBackOffice ? route('admin.applications.index') : route('applications.index');
@endphp

<section class="card p-6 sm:p-7">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-700">
                {{ $isBackOffice ? 'Administration' : 'Applicant Portal' }}
            </p>
            <h2 class="mt-0.5 text-base font-semibold text-slate-900">
                {{ $isBackOffice ? 'Registered EIA Applications' : 'Submitted EIA Applications' }}
            </h2>
            <p class="mt-1 text-xs text-slate-500">
                {{ $isBackOffice
                    ? 'Review all project submissions across application, disclosure, pre-approval & FAC, final report, and certification.'
                    : 'Track each project across its required approval phases.' }}
            </p>
        </div>

        @unless ($isBackOffice)
            <a href="{{ route('applications.create') }}" class="btn rounded-xl">New application</a>
        @endunless
    </div>

    <form method="GET" action="{{ $indexRoute }}" class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <input
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="{{ $isBackOffice ? 'Search by reference, project, or applicant...' : 'Search by reference or project title...' }}"
                class="w-full rounded-xl border border-slate-200/90 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-600/10"
            >
        </div>

        <div class="flex items-center gap-2">
            <select
                name="status"
                aria-label="Filter by status"
                class="rounded-xl border border-slate-200/90 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-700 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-4 focus:ring-brand-600/10"
            >
                <option value="">All statuses</option>
                @foreach (ApplicationStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>

            <button type="submit" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-slate-900">
                Filter
            </button>

            @if (request()->filled('search') || request()->filled('status'))
                <a href="{{ $indexRoute }}" class="rounded-xl px-3 py-2 text-xs font-medium text-slate-500 hover:text-slate-800">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <div class="mt-5 hidden grid-cols-12 gap-4 rounded-xl bg-slate-50/90 px-4 py-2.5 text-xs font-semibold uppercase tracking-wide text-slate-500 md:grid">
        <span class="col-span-5">Project</span>
        <span class="col-span-3">{{ $isBackOffice ? 'Applicant & Phase' : 'Current Phase' }}</span>
        <span class="col-span-2">Status</span>
        <span class="col-span-2 text-right">Date</span>
    </div>

    <div class="divide-y divide-slate-100 md:px-2">
        @forelse ($applications as $app)
            <div class="grid gap-2.5 py-4 transition hover:bg-slate-50/50 md:grid-cols-12 md:items-center md:gap-4 md:px-2 md:rounded-xl">
                <div class="min-w-0 md:col-span-5">
                    <a href="{{ route('applications.show', $app) }}" class="block truncate text-sm font-semibold text-slate-900 transition hover:text-brand-700">
                        {{ $app->title }}
                    </a>
                    <p class="mt-0.5 truncate text-xs text-slate-500">
                        <span class="font-medium text-slate-600">{{ $app->reference_no }}</span>
                        @if ($app->application_type)
                            · <span class="font-medium text-brand-700">{{ $app->application_type->label() }}</span>
                        @endif
                        @if ($app->states->isNotEmpty())
                            · {{ $app->states->pluck('name')->join(', ') }}
                        @endif
                    </p>
                </div>

                <div class="min-w-0 md:col-span-3">
                    @if ($isBackOffice)
                        <p class="truncate text-sm font-medium text-slate-800">{{ $app->user->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $app->current_phase->label() }}</p>
                    @else
                        <p class="truncate text-sm text-slate-700">{{ $app->current_phase->label() }}</p>
                        @if ($app->categories->isNotEmpty())
                            <p class="truncate text-xs text-slate-400">{{ $app->categories->pluck('name')->join(', ') }}</p>
                        @endif
                    @endif
                </div>

                <div class="md:col-span-2">
                    <span class="badge {{ $badge[$app->status->value] ?? 'bg-slate-100 text-slate-600' }}">
                        {{ $app->status->label() }}
                    </span>
                </div>

                <div class="flex items-center justify-between gap-3 md:col-span-2 md:justify-end">
                    <span class="text-xs text-slate-500">{{ ($app->submitted_at ?? $app->created_at)->format('M j, Y') }}</span>
                    <a href="{{ route('applications.show', $app) }}" class="rounded-lg border border-slate-200/80 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:border-brand-200 hover:text-brand-700">
                        Open
                    </a>
                </div>
            </div>
        @empty
            <div class="py-14 text-center">
                <p class="text-sm font-medium text-slate-700">
                    {{ $isBackOffice ? 'No applications match your filter' : 'No applications submitted yet' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $isBackOffice
                        ? 'Applications submitted by proponents will appear here.'
                        : 'Start a new EIA registration to begin the approval process.' }}
                </p>
                @unless ($isBackOffice)
                    <a href="{{ route('applications.create') }}" class="btn mt-5 inline-flex rounded-xl">New application</a>
                @endunless
            </div>
        @endforelse
    </div>

    @if ($applications->hasPages())
        <div class="mt-6 border-t border-slate-100 pt-4">
            {{ $applications->links() }}
        </div>
    @endif
</section>
@endsection