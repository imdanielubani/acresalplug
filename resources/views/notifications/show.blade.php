@extends('layouts.app')

@section('title', 'Notification Details')
@section('heading', 'Notification Details')

@section('content')
@php
    $message = $data['message'] ?? $data['title'] ?? 'You have a new update.';
    $comment = $data['comment'] ?? null;
    $phase = $data['phase'] ?? null;
@endphp

<div class="mx-auto max-w-3xl space-y-6">
    <section class="card p-6 sm:p-7">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400">
                    <span class="h-2 w-2 rounded-full bg-brand-600"></span>
                    <span>Received {{ $notification->created_at->format('M j, Y · g:i A') }}</span>
                    <span>·</span>
                    <span>{{ $notification->created_at->diffForHumans() }}</span>
                    @if ($phase)
                        <span>·</span>
                        <span class="font-semibold text-slate-600">{{ str_replace('_', ' ', ucfirst($phase)) }}</span>
                    @endif
                </div>
                <h2 class="mt-2 text-lg font-bold tracking-tight text-slate-900 sm:text-xl">
                    {{ $message }}
                </h2>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('notifications.index') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                    Back to notifications
                </a>
                <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-red-200/80 bg-white px-3.5 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                        Delete
                    </button>
                </form>
            </div>
        </div>

        {{-- Full Reviewer Comment / Message --}}
        <div class="mt-6">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Message &amp; Reviewer Comment</h3>
            @if (! empty($comment))
                <div class="mt-2.5 rounded-xl border border-slate-200/80 bg-slate-50/60 p-4 text-sm leading-relaxed whitespace-pre-line text-slate-800">{{ $comment }}</div>
            @else
                <p class="mt-2.5 rounded-xl border border-slate-100 bg-slate-50/50 p-4 text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ $message }}</p>
            @endif
        </div>

        {{-- Attached File --}}
        <div class="mt-6 border-t border-slate-100 pt-6">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Attached File</h3>

            @if ($attachmentUrl)
                <div class="mt-3 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200/90 bg-slate-50/60 px-4 py-3.5">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <path d="M14 2v6h6"/>
                                <path d="M16 13H8"/>
                                <path d="M16 17H8"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $attachmentName }}</p>
                            <p class="text-xs text-slate-500">Attached file from workflow update</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            View
                        </a>
                        <a href="{{ $attachmentUrl }}{{ str_contains($attachmentUrl, '?') ? '&' : '?' }}download=1" class="btn rounded-xl text-xs">
                            Download
                        </a>
                    </div>
                </div>
            @else
                <p class="mt-2.5 rounded-xl border border-slate-100 bg-slate-50/50 px-4 py-3 text-xs text-slate-500">
                    No file was attached to this notification.
                </p>
            @endif
        </div>

        @if ($targetUrl)
            <div class="mt-6 flex items-center justify-end border-t border-slate-100 pt-5">
                <a href="{{ $targetUrl }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-brand-700">
                    Go to related application
                </a>
            </div>
        @endif
    </section>
</div>
@endsection