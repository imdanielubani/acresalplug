@extends('layouts.app')

@section('title', 'Document fields')
@section('heading', 'Document fields')

@section('content')
<div class="space-y-4">
    <section data-anim class="card">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="max-w-2xl">
                <h2 class="text-base font-semibold text-slate-900">Supporting documents</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Applicants see these PDF upload fields on the application form, in the order shown here.
                    The proponent stamp and signature are fixed PNG fields and are not managed on this page.
                </p>
            </div>

            <a href="{{ route('document-fields.create') }}" class="btn self-start sm:self-auto">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                Add field
            </a>
        </div>
    </section>

    <section data-anim class="card">
        <div class="hidden grid-cols-12 gap-4 rounded-2xl bg-slate-50 px-4 py-2.5 text-xs font-medium text-slate-500 md:grid">
            <span class="col-span-1">Order</span>
            <span class="col-span-4">Field</span>
            <span class="col-span-3">Status</span>
            <span class="col-span-1">Uploads</span>
            <span class="col-span-3 text-right">Actions</span>
        </div>

        <div class="md:px-4">
            @forelse ($fields as $field)
                <div class="grid gap-3 border-t border-slate-100 py-4 first:border-t-0 md:grid-cols-12 md:items-center md:gap-4">
                    <p class="hidden text-sm font-semibold text-slate-400 md:col-span-1 md:block">{{ $loop->iteration }}</p>

                    <a href="{{ route('document-fields.show', $field) }}" class="group min-w-0 md:col-span-4">
                        <p class="truncate font-semibold text-slate-900 group-hover:text-brand-700">{{ $field->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $field->requirement_note ?: 'No note' }}</p>
                    </a>

                    <div class="flex flex-wrap gap-1.5 md:col-span-3">
                        <span class="badge {{ $field->is_required ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600' }}">{{ $field->is_required ? 'Required' : 'Optional' }}</span>
                        <span class="badge {{ $field->is_active ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-500' }}">{{ $field->is_active ? 'Active' : 'Hidden' }}</span>
                    </div>

                    <p class="text-sm text-slate-600 md:col-span-1">
                        <span class="text-slate-400 md:hidden">Uploads: </span>{{ $field->documents_count }}
                    </p>

                    <div class="flex flex-wrap items-center gap-1 md:col-span-3 md:justify-end">
                        <form method="POST" action="{{ route('document-fields.move', $field) }}">
                            @csrf
                            <input type="hidden" name="direction" value="up">
                            <button type="submit" @disabled($loop->first) aria-label="Move {{ $field->name }} up" class="rounded-xl p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 15l-6-6-6 6"/></svg>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('document-fields.move', $field) }}">
                            @csrf
                            <input type="hidden" name="direction" value="down">
                            <button type="submit" @disabled($loop->last) aria-label="Move {{ $field->name }} down" class="rounded-xl p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                        </form>

                        <a href="{{ route('document-fields.show', $field) }}" class="rounded-xl px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">View</a>
                        <a href="{{ route('document-fields.edit', $field) }}" class="rounded-xl px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">Edit</a>
                        <button type="button" data-delete data-url="{{ route('document-fields.destroy', $field) }}" data-name="{{ $field->name }}" class="rounded-xl px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-600">Delete</button>
                    </div>
                </div>
            @empty
                <div class="py-12 text-center">
                    <p class="text-sm text-slate-500">No document fields yet. Applicants will only see the stamp and signature uploads.</p>
                    <a href="{{ route('document-fields.create') }}" class="btn mt-5">Add field</a>
                </div>
            @endforelse
        </div>
    </section>
</div>

<dialog id="delete-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl bg-white p-0 shadow-2xl backdrop:bg-slate-900/50">
    <form id="delete-form" method="POST" class="p-6">
        @csrf
        @method('DELETE')
        <h2 class="text-lg font-semibold text-slate-900">Remove this field?</h2>
        <p class="mt-2 text-sm text-slate-600">
            <span id="delete-name" class="font-semibold text-slate-900"></span> will no longer appear on the application form.
            Applications that already uploaded it keep their file.
        </p>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" data-close class="rounded-full px-5 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100">Cancel</button>
            <button type="submit" class="inline-flex items-center justify-center rounded-full bg-red-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-red-700">Remove field</button>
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