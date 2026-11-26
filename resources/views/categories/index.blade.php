@extends('layouts.app')

@section('title', 'Categories')
@section('heading', 'Categories')

@section('content')
@php
    $filters = ['' => 'All', 'active' => 'Active', 'inactive' => 'Inactive'];
    $current = (string) request('status', '');
@endphp

<div class="space-y-4">
    {{-- Toolbar --}}
    <section data-anim class="card">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <form method="GET" action="{{ route('categories.index') }}" class="w-full sm:max-w-xs">
                    @if ($current !== '')
                        <input type="hidden" name="status" value="{{ $current }}">
                    @endif
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search categories" autocomplete="off" class="field py-2.5">
                </form>

                <nav class="flex gap-1 self-start rounded-2xl bg-slate-100 p-1 text-sm" aria-label="Filter by status">
                    @foreach ($filters as $key => $label)
                        <a href="{{ route('categories.index', array_filter(['q' => request('q'), 'status' => $key])) }}" class="rounded-xl px-3.5 py-2 font-medium transition {{ $current === $key ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                            {{ $label }}
                            <span class="ml-1 text-xs text-slate-400">{{ $counts[$key === '' ? 'all' : $key] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <a href="{{ route('categories.create') }}" class="btn">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                Add category
            </a>
        </div>
    </section>

    {{-- List --}}
    <section data-anim class="card">
        <div class="hidden grid-cols-12 gap-4 rounded-2xl bg-slate-50 px-4 py-2.5 text-xs font-medium text-slate-500 md:grid">
            <span class="col-span-5">Category</span>
            <span class="col-span-2">Status</span>
            <span class="col-span-2">Applications</span>
            <span class="col-span-3 text-right">Actions</span>
        </div>

        <div class="md:px-4">
            @forelse ($categories as $category)
                <div class="grid gap-3 border-t border-slate-100 py-4 first:border-t-0 md:grid-cols-12 md:items-center md:gap-4">
                    <a href="{{ route('categories.show', $category) }}" class="group min-w-0 md:col-span-5">
                        <p class="truncate font-semibold text-slate-900 group-hover:text-brand-700">{{ $category->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $category->description ?: 'No description' }}</p>
                    </a>

                    <div class="md:col-span-2">
                        <span class="badge {{ $category->is_active ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $category->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <p class="text-sm text-slate-600 md:col-span-2">
                        <span class="text-slate-400 md:hidden">Applications: </span>{{ $category->applications_count }}
                    </p>

                    <div class="flex items-center gap-1 md:col-span-3 md:justify-end">
                        <a href="{{ route('categories.show', $category) }}" class="rounded-xl px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">View</a>
                        <a href="{{ route('categories.edit', $category) }}" class="rounded-xl px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Edit</a>
                        <button type="button" data-delete data-url="{{ route('categories.destroy', $category) }}" data-name="{{ $category->name }}" class="rounded-xl px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-600">Delete</button>
                    </div>
                </div>
            @empty
                <div class="py-12 text-center">
                    <p class="text-sm text-slate-500">
                        @if (request()->hasAny(['q', 'status']))
                            No categories match your search.
                        @else
                            No categories yet. Add the first one to make it available on the application form.
                        @endif
                    </p>
                    @unless (request()->hasAny(['q', 'status']))
                        <a href="{{ route('categories.create') }}" class="btn mt-5">Add category</a>
                    @endunless
                </div>
            @endforelse
        </div>

        @if ($categories->hasPages())
            <div class="mt-4 border-t border-slate-100 pt-4">{{ $categories->links() }}</div>
        @endif
    </section>
</div>

<dialog id="delete-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl bg-white p-0 shadow-2xl backdrop:bg-slate-900/50">
    <form id="delete-form" method="POST" class="p-6">
        @csrf
        @method('DELETE')
        <h2 class="text-lg font-semibold text-slate-900">Delete category?</h2>
        <p class="mt-2 text-sm text-slate-600">
            <span id="delete-name" class="font-semibold text-slate-900"></span> will be removed and this cannot be undone.
            A category that applications already use cannot be deleted. Mark it inactive instead.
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
    const form = document.getElementById('delete-form');
    const name = document.getElementById('delete-name');

    document.querySelectorAll('[data-delete]').forEach((btn) => {
        btn.addEventListener('click', () => {
            form.action = btn.dataset.url;
            name.textContent = btn.dataset.name;
            dialog.showModal();
        });
    });

    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
})();
</script>
@endsection