@extends('layouts.app')

@section('title', $category->name)
@section('heading', 'Category')

@section('content')
@php
    $badge = [
        'draft' => 'bg-slate-100 text-slate-600',
        'pending_review' => 'bg-amber-50 text-amber-700',
        'declined' => 'bg-red-50 text-red-600',
        'awaiting_upload' => 'bg-sky-50 text-sky-700',
        'approved' => 'bg-brand-50 text-brand-700',
    ];
@endphp

<div class="mx-auto max-w-4xl space-y-4">
    <a href="{{ route('categories.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
        Back to categories
    </a>

    <section data-anim class="card">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $category->name }}</h2>
                    <span class="badge {{ $category->is_active ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $category->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <p class="mt-2 max-w-prose text-sm text-slate-600">{{ $category->description ?: 'No description added.' }}</p>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('categories.edit', $category) }}" class="btn">Edit</a>
                <button type="button" id="delete-open" class="inline-flex items-center justify-center rounded-full border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">Delete</button>
            </div>
        </div>

        <dl class="mt-6 grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Applications using it</dt>
                <dd class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $category->applications_count }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Created</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $category->created_at->format('M j, Y, g:i A') }}</dd>
                <dd class="text-xs text-slate-500">by {{ $category->creator?->name ?? 'System' }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Last updated</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $category->updated_at->format('M j, Y, g:i A') }}</dd>
                <dd class="text-xs text-slate-500">by {{ $category->updater?->name ?? 'System' }}</dd>
            </div>
        </dl>
    </section>

    <section data-anim class="card">
        <h2 class="text-base font-semibold text-slate-900">Recent applications</h2>

        <div class="mt-3">
            @forelse ($recent as $app)
                <div class="flex flex-col gap-1 border-t border-slate-100 py-3.5 first:border-t-0 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $app->title }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $app->user->name }} · {{ $app->created_at->format('M j, Y') }}</p>
                    </div>
                    <span class="badge self-start {{ $badge[$app->status->value] }}">{{ $app->status->label() }}</span>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">No applications use this category yet.</p>
            @endforelse
        </div>
    </section>
</div>

<dialog id="delete-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl bg-white p-0 shadow-2xl backdrop:bg-slate-900/50">
    <form method="POST" action="{{ route('categories.destroy', $category) }}" class="p-6">
        @csrf
        @method('DELETE')
        <h2 class="text-lg font-semibold text-slate-900">Delete category?</h2>
        <p class="mt-2 text-sm text-slate-600">
            <span class="font-semibold text-slate-900">{{ $category->name }}</span> will be removed and this cannot be undone.
            @if ($category->applications_count > 0)
                It is used by {{ $category->applications_count }} {{ \Illuminate\Support\Str::plural('application', $category->applications_count) }}, so it cannot be deleted. Mark it inactive instead.
            @endif
        </p>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" data-close class="rounded-full px-5 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100">Cancel</button>
            <button type="submit" class="inline-flex items-center justify-center rounded-full bg-red-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-red-700">Delete category</button>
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
@endsection