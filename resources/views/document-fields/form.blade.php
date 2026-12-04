@extends('layouts.app')

@section('title', $field->exists ? 'Edit document field' : 'New document field')
@section('heading', $field->exists ? 'Edit document field' : 'New document field')

@section('content')
@php $editing = $field->exists; @endphp

<div class="mx-auto max-w-5xl">
    <a href="{{ $editing ? route('document-fields.show', $field) : route('document-fields.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
        {{ $editing ? 'Back to field' : 'Back to document fields' }}
    </a>

    <div class="grid gap-4 xl:grid-cols-5">
        <form id="field-form" method="POST" action="{{ $editing ? route('document-fields.update', $field) : route('document-fields.store') }}" data-anim class="card space-y-6 xl:col-span-3">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ $editing ? 'Update this field' : 'Add a supporting document field' }}</h2>
                <p class="mt-0.5 text-sm text-slate-500">Applicants upload a PDF, up to 10 MB, for each field that is active.</p>
            </div>

            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Field name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $field->name) }}" required maxlength="255" placeholder="e.g. Letter of Application" autofocus class="field text-base sm:text-sm @error('name') border-red-300 @enderror">
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="requirement_note" class="mb-1.5 block text-sm font-medium text-slate-700">Note for applicants <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="requirement_note" name="requirement_note" type="text" value="{{ old('requirement_note', $field->requirement_note) }}" maxlength="255" placeholder="e.g. Compulsory for mining sectors only" class="field text-base sm:text-sm @error('requirement_note') border-red-300 @enderror">
                <p class="mt-1.5 text-xs text-slate-500">Shown under the upload box on the application form.</p>
                @error('requirement_note')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl bg-slate-50 p-4">
                <span>
                    <span class="block text-sm font-medium text-slate-800">Required</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Applicants cannot submit without uploading this document.</span>
                </span>
                <input type="hidden" name="is_required" value="0">
                <input type="checkbox" name="is_required" value="1" @checked(old('is_required', $field->is_required)) class="peer sr-only">
                <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"></span>
            </label>

            <label class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl bg-slate-50 p-4">
                <span>
                    <span class="block text-sm font-medium text-slate-800">Show on the application form</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Turn off to hide this field without removing it.</span>
                </span>
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $field->is_active)) class="peer sr-only">
                <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"></span>
            </label>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-5">
                <a href="{{ $editing ? route('document-fields.show', $field) : route('document-fields.index') }}" class="rounded-full px-5 py-3 text-sm font-medium text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">Cancel</a>
                <button type="submit" class="btn">{{ $editing ? 'Save changes' : 'Create field' }}</button>
            </div>
        </form>

        {{-- Live preview of the upload box on the application form --}}
        <aside data-anim class="xl:col-span-2">
            <div class="card xl:sticky xl:top-8">
                <p class="text-sm font-semibold text-slate-900">Preview</p>
                <p class="mt-0.5 text-xs text-slate-500">How applicants will see this field.</p>

                <div class="mt-4 rounded-2xl bg-slate-50 p-4">
                    <div class="flex items-center gap-4 rounded-2xl border border-dashed border-slate-300 bg-white p-4">
                        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-slate-50 text-slate-400 ring-1 ring-slate-200">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2 text-sm font-medium text-slate-800">
                                <span id="pv-name" class="truncate"></span>
                                <span id="pv-required" class="text-red-600" aria-hidden="true">*</span>
                                <span id="pv-optional" class="badge bg-slate-100 text-slate-500">Optional</span>
                            </span>
                            <span class="mt-0.5 block truncate text-xs text-slate-500">PDF, up to 10 MB</span>
                        </span>
                    </div>
                    <p id="pv-note" class="mt-1.5 text-xs text-slate-500"></p>
                </div>
            </div>
        </aside>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('field-form');
    const name = document.getElementById('name');
    const note = document.getElementById('requirement_note');
    const required = form.querySelector('input[type="checkbox"][name="is_required"]');

    const pvName = document.getElementById('pv-name');
    const pvRequired = document.getElementById('pv-required');
    const pvOptional = document.getElementById('pv-optional');
    const pvNote = document.getElementById('pv-note');

    const show = (el, visible) => { el.style.display = visible ? '' : 'none'; };

    function update() {
        pvName.textContent = name.value.trim() || 'Field name';
        show(pvRequired, required.checked);
        show(pvOptional, !required.checked);
        pvNote.textContent = note.value.trim();
        show(pvNote, note.value.trim() !== '');
    }

    form.addEventListener('input', update);
    form.addEventListener('change', update);

    form.addEventListener('submit', () => {
        setTimeout(() => {
            const submit = form.querySelector('button[type="submit"]');
            submit.disabled = true;
            submit.textContent = 'Saving...';
        }, 0);
    });

    update();
})();
</script>
@endsection