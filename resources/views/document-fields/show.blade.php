@extends('layouts.app')

@section('title', $documentField->name)
@section('heading', 'Document field')

@section('content')
<div class="mx-auto max-w-4xl space-y-4">
    <a href="{{ route('document-fields.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
        Back to document fields
    </a>

    <section data-anim class="card">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $documentField->name }}</h2>
                    <span class="badge {{ $documentField->is_required ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600' }}">{{ $documentField->is_required ? 'Required' : 'Optional' }}</span>
                    <span class="badge {{ $documentField->is_active ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-500' }}">{{ $documentField->is_active ? 'Active' : 'Hidden' }}</span>
                </div>
                <p class="mt-2 max-w-prose text-sm text-slate-600">{{ $documentField->requirement_note ?: 'No note for applicants.' }}</p>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <a href="{{ route('document-fields.edit', $documentField) }}" class="btn">Edit</a>
                <button type="button" id="delete-open" class="inline-flex items-center justify-center rounded-full border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">Delete</button>
            </div>
        </div>

        <dl class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Position on the form</dt>
                <dd class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $position }} <span class="text-sm font-medium text-slate-400">of {{ $total }}</span></dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Uploads so far</dt>
                <dd class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $documentField->documents_count }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Created</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $documentField->created_at->format('M j, Y, g:i A') }}</dd>
                <dd class="text-xs text-slate-500">by {{ $documentField->creator?->name ?? 'System' }}</dd>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <dt class="text-xs text-slate-500">Last updated</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $documentField->updated_at->format('M j, Y, g:i A') }}</dd>
                <dd class="text-xs text-slate-500">by {{ $documentField->updater?->name ?? 'System' }}</dd>
            </div>
        </dl>
    </section>

    <section data-anim class="card">
        <h3 class="text-base font-semibold text-slate-900">Recent uploads</h3>

        <div class="mt-3">
            @forelse ($recent as $doc)
                @php $app = $doc->application; @endphp
                <div class="flex flex-col gap-1 border-t border-slate-100 py-3.5 first:border-t-0 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                    <div class="min-w-0">
                        @if ($app)
                            <a href="{{ route('applications.show', $app) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-brand-700">{{ $app->title }}</a>
                            <p class="truncate text-xs text-slate-500">{{ $app->user?->name }} · {{ $doc->original_name }}</p>
                        @else
                            <p class="truncate text-sm font-semibold text-slate-500">Application removed</p>
                            <p class="truncate text-xs text-slate-500">{{ $doc->original_name }}</p>
                        @endif
                    </div>
                    <p class="text-xs text-slate-400">{{ $doc->created_at->format('M j, Y') }}</p>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">No application has uploaded this document yet.</p>
            @endforelse
        </div>
    </section>
</div>

<dialog id="delete-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-3xl bg-white p-0 shadow-2xl backdrop:bg-slate-900/50">
    <form method="POST" action="{{ route('document-fields.destroy', $documentField) }}" class="p-6">
        @csrf
        @method('DELETE')
        <h2 class="text-lg font-semibold text-slate-900">Remove this field?</h2>
        <p class="mt-2 text-sm text-slate-600">
            <span class="font-semibold text-slate-900">{{ $documentField->name }}</span> will no longer appear on the application form.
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
    document.getElementById('delete-open').addEventListener('click', () => dialog.showModal());
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
})();
</script>
@endsection