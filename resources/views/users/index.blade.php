@extends('layouts.app')

@section('title', 'Users')
@section('heading', 'Users')

@section('content')
@php
    $filters = ['' => 'All', 'super_admin' => 'Super Admins', 'admin' => 'Admins', 'user' => 'Applicants'];
    $current = (string) request('role', '');

    $roleBadge = [
        'super_admin' => 'bg-amber-50 text-amber-700',
        'admin' => 'bg-brand-50 text-brand-700',
        'user' => 'bg-slate-100 text-slate-600',
    ];
@endphp

<div class="space-y-4">
    <section data-anim class="card">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="flex flex-1 flex-col gap-3 lg:flex-row lg:items-center">
                <form method="GET" action="{{ route('users.index') }}" class="w-full lg:max-w-xs">
                    @if ($current !== '')
                        <input type="hidden" name="role" value="{{ $current }}">
                    @endif
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or email" autocomplete="off" class="field py-2.5">
                </form>

                <nav class="flex gap-1 self-start overflow-x-auto rounded-2xl bg-slate-100 p-1 text-sm" aria-label="Filter by role">
                    @foreach ($filters as $key => $label)
                        <a href="{{ route('users.index', array_filter(['q' => request('q'), 'role' => $key])) }}" class="whitespace-nowrap rounded-xl px-3.5 py-2 font-medium transition {{ $current === $key ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                            {{ $label }}
                            <span class="ml-1 text-xs text-slate-400">{{ $counts[$key === '' ? 'all' : $key] }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <a href="{{ route('users.create') }}" class="btn">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                Add user
            </a>
        </div>
    </section>

    <section data-anim class="card">
        <div class="hidden grid-cols-12 gap-4 rounded-2xl bg-slate-50 px-4 py-2.5 text-xs font-medium text-slate-500 md:grid">
            <span class="col-span-4">User</span>
            <span class="col-span-2">Role</span>
            <span class="col-span-2">Status</span>
            <span class="col-span-1">Apps</span>
            <span class="col-span-3 text-right">Actions</span>
        </div>

        <div class="md:px-4">
            @forelse ($users as $row)
                <div class="grid gap-3 border-t border-slate-100 py-4 first:border-t-0 md:grid-cols-12 md:items-center md:gap-4">
                    <a href="{{ route('users.show', $row) }}" class="group flex min-w-0 items-center gap-3 md:col-span-4">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($row->name, 0, 1)) }}</span>
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-slate-900 group-hover:text-brand-700">{{ $row->name }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $row->email }}</span>
                        </span>
                    </a>

                    <div class="md:col-span-2">
                        <span class="badge {{ $roleBadge[$row->role->value] }}">{{ $row->role->label() }}</span>
                    </div>

                    <div class="md:col-span-2">
                        <span class="badge {{ $row->is_active ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-500' }}">{{ $row->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>

                    <p class="text-sm text-slate-600 md:col-span-1">
                        <span class="text-slate-400 md:hidden">Applications: </span>{{ $row->isUser() ? $row->applications_count : '-' }}
                    </p>

                    <div class="flex items-center gap-1 md:col-span-3 md:justify-end">
                        <a href="{{ route('users.show', $row) }}" class="rounded-xl px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">View</a>
                        <a href="{{ route('users.edit', $row) }}" class="rounded-xl px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Edit</a>
                        @if (! $row->isSuperAdmin() && $row->id !== auth()->id())
                            <button type="button" data-delete data-url="{{ route('users.destroy', $row) }}" data-name="{{ $row->name }}" class="rounded-xl px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-600">Delete</button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-12 text-center">
                    <p class="text-sm text-slate-500">
                        {{ request()->hasAny(['q', 'role']) ? 'No users match your search.' : 'No users yet.' }}
                    </p>
                </div>
            @endforelse
        </div>

        @if ($users->hasPages())
            <div class="mt-4 border-t border-slate-100 pt-4">{{ $users->links() }}</div>
        @endif
    </section>
</div>

<dialog id="delete-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl bg-white p-0 shadow-2xl backdrop:bg-slate-900/50">
    <form id="delete-form" method="POST" class="p-6">
        @csrf
        @method('DELETE')
        <h2 class="text-lg font-semibold text-slate-900">Delete user?</h2>
        <p class="mt-2 text-sm text-slate-600">
            <span id="delete-name" class="font-semibold text-slate-900"></span>'s account will be removed and this cannot be undone.
            An account with applications or review history cannot be deleted. Deactivate it instead.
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