@extends('layouts.app')

@section('title', $user->name)
@section('heading', 'User')

@section('content')
@php
    $roleBadge = [
        'super_admin' => 'bg-amber-50 text-amber-700',
        'admin' => 'bg-brand-50 text-brand-700',
        'user' => 'bg-slate-100 text-slate-600',
    ];

    $statusBadge = [
        'draft' => 'bg-slate-100 text-slate-600',
        'pending_review' => 'bg-amber-50 text-amber-700',
        'declined' => 'bg-red-50 text-red-600',
        'awaiting_upload' => 'bg-sky-50 text-sky-700',
        'approved' => 'bg-brand-50 text-brand-700',
    ];

    $canDelete = ! $user->isSuperAdmin() && $user->id !== auth()->id();
@endphp

<div class="mx-auto max-w-4xl space-y-4">
    <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
        Back to users
    </a>

    <section data-anim class="card">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex min-w-0 items-center gap-4">
                <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-brand-600 text-xl font-bold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <h2 class="truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $user->name }}</h2>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                        <span class="badge {{ $roleBadge[$user->role->value] }}">{{ $user->role->label() }}</span>
                        <span class="badge {{ $user->is_active ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-500' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('users.edit', $user) }}" class="btn">Edit</a>
                @if ($canDelete)
                    <button type="button" id="delete-open" class="inline-flex items-center justify-center rounded-full border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">Delete</button>
                @endif
            </div>
        </div>

        <dl class="mt-6 grid gap-3 sm:grid-cols-2">
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Email</dt>
                <dd class="mt-1 break-all text-sm font-semibold text-slate-900">{{ $user->email }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Phone</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $user->phone ?: 'Not provided' }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Created</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $user->created_at->format('M j, Y, g:i A') }}</dd>
                <dd class="text-xs text-slate-500">{{ $user->creator ? 'by '.$user->creator->name : 'Registered by the user' }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Last updated</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $user->updated_at->format('M j, Y, g:i A') }}</dd>
                <dd class="text-xs text-slate-500">{{ $user->updater ? 'by '.$user->updater->name : 'No changes recorded' }}</dd>
            </div>
        </dl>
    </section>

    <section data-anim class="card">
        @if ($user->isUser())
            <h3 class="text-base font-semibold text-slate-900">Applications <span class="ml-1 text-sm font-normal text-slate-400">{{ $user->applications_count }}</span></h3>

            <div class="mt-3">
                @forelse ($applications as $app)
                    <a href="{{ route('applications.show', $app) }}" class="group flex flex-col gap-1 border-t border-slate-100 py-3.5 first:border-t-0 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold text-slate-900 group-hover:text-brand-700">{{ $app->title }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $app->reference_no ?? 'No reference yet' }} · {{ $app->current_phase->label() }} · {{ $app->created_at->format('M j, Y') }}</span>
                        </span>
                        <span class="badge self-start {{ $statusBadge[$app->status->value] }}">{{ $app->status->label() }}</span>
                    </a>
                @empty
                    <p class="py-8 text-center text-sm text-slate-500">This user has not submitted an application yet.</p>
                @endforelse
            </div>
        @else
            <h3 class="text-base font-semibold text-slate-900">Review activity</h3>
            <p class="mt-2 text-sm text-slate-600">
                {{ $user->name }} has recorded <span class="font-semibold text-slate-900">{{ $reviewCount }}</span> {{ \Illuminate\Support\Str::plural('decision', $reviewCount) }} on applications.
            </p>
        @endif
    </section>
</div>

@if ($canDelete)
    <dialog id="delete-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl bg-white p-0 shadow-2xl backdrop:bg-slate-900/50">
        <form method="POST" action="{{ route('users.destroy', $user) }}" class="p-6">
            @csrf
            @method('DELETE')
            <h2 class="text-lg font-semibold text-slate-900">Delete user?</h2>
            <p class="mt-2 text-sm text-slate-600">
                <span class="font-semibold text-slate-900">{{ $user->name }}</span>'s account will be removed and this cannot be undone.
                @if ($user->applications_count > 0 || $reviewCount > 0)
                    This account has applications or review history, so it cannot be deleted. Deactivate it instead.
                @endif
            </p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" data-close class="rounded-full px-5 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100">Cancel</button>
                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-red-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-red-700">Delete user</button>
            </div>
        </form>
    </dialog>

    <script>
    (() => {
        const dialog = document.getElementById('delete-dialog');
        document.getElementById('delete-open').addEventListener('click', () => dialog.showModal());
        dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    })();
    </script>
@endif
@endsection