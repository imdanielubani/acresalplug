@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Overview')

@section('content')
@php
    $badge = [
        'draft' => 'bg-slate-100 text-slate-600',
        'pending_review' => 'bg-amber-50 text-amber-700',
        'declined' => 'bg-red-50 text-red-600',
        'awaiting_upload' => 'bg-sky-50 text-sky-700',
        'approved' => 'bg-brand-50 text-brand-700',
    ];
    $dot = [
        'green' => 'bg-brand-500',
        'gold' => 'bg-gold-500',
        'red' => 'bg-crest-500',
        'slate' => 'bg-slate-400',
    ];
    $isUser = auth()->user()->isUser();
@endphp

<div class="grid gap-4 xl:grid-cols-3">
    {{-- Hero --}}
    <section data-anim class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-50 via-brand-100 to-brand-300 p-6 sm:p-8 xl:col-span-2">
        <div class="pointer-events-none absolute -bottom-40 -right-28 h-[26rem] w-[26rem] rounded-full border-[44px] border-white/40" data-float></div>
        <div class="pointer-events-none absolute -bottom-16 -right-6 h-64 w-64 rounded-full border-[28px] border-white/40"></div>

        <div class="relative flex min-h-[15rem] flex-col justify-between">
            <div>
                <p class="text-sm font-medium text-brand-900/70">{{ $hero['label'] }}</p>
                <p class="mt-2 text-6xl font-extrabold tracking-tight text-brand-900 sm:text-7xl" data-count="{{ $hero['value'] }}">{{ $hero['value'] }}</p>
                <p class="mt-3 max-w-sm text-sm text-brand-900/70">{{ $hero['hint'] }}</p>
            </div>
            <div class="mt-8">
                <a href="{{ $hero['href'] }}" class="btn">{{ $hero['cta'] }}</a>
            </div>
        </div>
    </section>

    {{-- Applications by phase --}}
    <section data-anim class="card">
        <h2 class="text-base font-semibold text-slate-900">Applications by phase</h2>
        <div class="mt-5 space-y-5">
            @foreach ($pipeline as $phase)
                <div>
                    <div class="mb-2 flex items-center justify-between text-sm">
                        <span class="text-slate-600">{{ $phase['label'] }}</span>
                        <span class="font-semibold text-slate-900">{{ $phase['count'] }}</span>
                    </div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <div data-bar class="h-full rounded-full bg-gradient-to-r from-brand-500 to-brand-300" style="width: {{ round($phase['count'] / $pipelineMax * 100) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>

{{-- Stats --}}
<div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ($stats as $stat)
        <div data-anim class="card">
            <div class="flex items-center gap-2 text-sm text-slate-500">
                <span class="h-2.5 w-2.5 rounded-full {{ $dot[$stat['tone']] }}"></span>
                {{ $stat['label'] }}
            </div>
            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900" data-count="{{ $stat['value'] }}">{{ $stat['value'] }}</p>
        </div>
    @endforeach
</div>

<div class="mt-4 grid gap-4 xl:grid-cols-3">
    {{-- Applications --}}
    <section data-anim class="card xl:col-span-2">
        <h2 class="text-base font-semibold text-slate-900">{{ $rowsTitle }}</h2>

        <div class="mt-4 hidden grid-cols-12 gap-4 rounded-2xl bg-slate-50 px-4 py-2.5 text-xs font-medium text-slate-500 md:grid">
            <span class="col-span-5">Project</span>
            <span class="col-span-3">Phase</span>
            <span class="col-span-2">Status</span>
            <span class="col-span-2 text-right">Date</span>
        </div>

        <div class="md:px-4">
            @forelse ($rows as $app)
                <div class="grid gap-2 border-t border-slate-100 py-4 first:border-t-0 md:grid-cols-12 md:items-center md:gap-4">
                    <a href="{{ route('applications.show', $app) }}" class="group min-w-0 md:col-span-5">
                        <p class="truncate font-semibold text-slate-900 group-hover:text-brand-700">{{ $app->title }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $app->reference_no ?? 'No reference yet' }}</p>
                    </a>
                    <div class="min-w-0 md:col-span-3">
                        <p class="truncate text-sm text-slate-700">{{ $app->current_phase->label() }}</p>
                        @unless ($isUser)
                            <p class="truncate text-xs text-slate-500">{{ $app->user->name }}</p>
                        @endunless
                    </div>
                    <div class="md:col-span-2">
                        <span class="badge {{ $badge[$app->status->value] }}">{{ $app->status->label() }}</span>
                    </div>
                    <p class="text-xs text-slate-500 md:col-span-2 md:text-right">{{ ($app->submitted_at ?? $app->created_at)->format('M j, Y') }}</p>
                </div>
            @empty
                <p class="py-10 text-center text-sm text-slate-500">{{ $emptyText }}</p>
            @endforelse
        </div>
    </section>

    {{-- Notifications --}}
    <section data-anim class="card">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900">Notifications</h2>
            <a href="{{ route('notifications.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>
        </div>
        <div class="mt-4 space-y-4">
            @forelse ($notifications as $note)
                <a href="{{ route('notifications.open', $note->id) }}" class="flex gap-3">
                    <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $note->read_at ? 'bg-slate-200' : 'bg-gold-500' }}"></span>
                    <div class="min-w-0">
                        <p class="text-sm {{ $note->read_at ? 'text-slate-700' : 'font-semibold text-slate-900' }}">{{ $note->data['message'] ?? 'You have a new update.' }}</p>
                        <p class="mt-0.5 text-xs text-slate-400">{{ $note->created_at->diffForHumans() }}</p>
                    </div>
                </a>
            @empty
                <p class="py-6 text-center text-sm text-slate-500">No notifications yet. Updates on your applications will show here and arrive by email.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection