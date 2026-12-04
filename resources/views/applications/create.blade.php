@use('App\Enums\ApplicationType')
@use('App\Enums\StateScope')
@extends('layouts.app')

@section('title', 'New application')
@section('heading', 'New EIA application')

@section('content')
@php
    $user = auth()->user();

    $sections = [
        [
            'type' => 'fields',
            'title' => 'Project details',
            'hint' => 'Who is applying, and what the project is called.',
            'fields' => [
                ['name' => 'title', 'label' => 'Project title', 'maxlength' => 255, 'placeholder' => 'Lekki Solar Mini-Grid & Storage Facility', 'hint' => 'The formal title, as written on your proposal.', 'full' => true],
                ['name' => 'project_name', 'label' => 'Project name', 'maxlength' => 255, 'placeholder' => 'Lekki Mini-Grid', 'hint' => 'The short name the project is known by.', 'full' => true],
                ['name' => 'proponent_email', 'label' => 'Proponent email', 'type' => 'email', 'maxlength' => 255, 'default' => $user->email],
                ['name' => 'proponent_phone', 'label' => 'Proponent phone', 'type' => 'tel', 'maxlength' => 40, 'default' => $profile?->phone ?? $user->phone],
                ['name' => 'proponent_designation', 'label' => 'Designation', 'maxlength' => 255, 'default' => $profile?->designation, 'placeholder' => 'Managing Director', 'full' => true],
                ['name' => 'proponent_address', 'label' => 'Proponent address', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 1000, 'default' => $profile?->address],
                ['name' => 'project_address', 'label' => 'Project site address', 'type' => 'textarea', 'rows' => 3, 'maxlength' => 1000],
            ],
        ],
        [
            'type' => 'location',
            'title' => 'Classification and location',
            'hint' => 'Pick every category and state that applies. Local governments follow the states you choose.',
        ],
        [
            'type' => 'fields',
            'title' => 'Project scope and consultant',
            'hint' => 'What the project does, what it uses and how long it runs.',
            'fields' => [
                ['name' => 'sector', 'label' => 'Sector or sub-sector', 'maxlength' => 255],
                ['name' => 'lifespan', 'label' => 'Expected lifespan', 'maxlength' => 255, 'placeholder' => '25 years'],
                ['name' => 'raw_material_source', 'label' => 'Source of raw materials (optional)', 'maxlength' => 1000, 'hint' => 'For example local, imported or both.', 'full' => true, 'required' => false, 'wrap_attr' => 'data-raw-material-wrap'],
                ['name' => 'description', 'label' => 'Brief project description', 'type' => 'textarea', 'rows' => 4, 'maxlength' => 5000, 'full' => true],
                ['heading' => 'EIA consultant', 'subhint' => 'Sourced from your applicant profile.'],
                ['name' => 'applicant_name', 'label' => 'applicant name', 'maxlength' => 255, 'default' => $profile?->applicant_name, 'readonly' => true],
                ['name' => 'applicant_phone', 'label' => 'applicant phone', 'type' => 'tel', 'maxlength' => 40, 'default' => $profile?->applicant_phone, 'readonly' => true],
                ['name' => 'applicant_address', 'label' => 'applicant address', 'maxlength' => 1000, 'default' => $profile?->applicant_address, 'readonly' => true, 'full' => true],
            ],
        ],
        [
            'type' => 'files',
            'title' => 'Signature, stamp and documents',
            'hint' => 'PNG for the stamp and signature, PDF for everything else.',
        ],
    ];

    $uploads = [
        ['name' => 'proponent_stamp', 'id' => 'proponent_stamp', 'label' => 'Proponent stamp', 'kind' => 'png', 'required' => true, 'error' => 'proponent_stamp'],
        ['name' => 'proponent_signature', 'id' => 'proponent_signature', 'label' => 'Proponent signature', 'kind' => 'png', 'required' => true, 'error' => 'proponent_signature'],
    ];

    if ($documentTypes->isNotEmpty()) {
        $uploads[] = ['heading' => 'Supporting documents'];
        foreach ($documentTypes as $docType) {
            $uploads[] = [
                'name' => 'documents['.$docType->id.']',
                'id' => 'doc_'.$docType->id,
                'label' => $docType->name,
                'kind' => 'pdf',
                'required' => (bool) $docType->is_required,
                'note' => $docType->requirement_note,
                'error' => 'documents.'.$docType->id,
            ];
        }
    }
@endphp

<div class="mx-auto max-w-6xl">
    <a href="{{ route('applications.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
        Back to applications
    </a>

    @if ($errors->any())
        <div class="mb-5 rounded-2xl bg-red-50 px-5 py-4 text-sm text-red-700" role="alert" data-anim>
            <p class="font-semibold">Check these fields before submitting</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="application-form" method="POST" action="{{ route('applications.store') }}" enctype="multipart/form-data" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf

        <div class="min-w-0 space-y-5">
            @foreach ($sections as $section)
                <section id="section-{{ $loop->iteration }}" data-section data-done="false" data-anim class="card group/section scroll-mt-24">
                    <header class="flex items-start gap-4">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-brand-50 text-sm font-bold text-brand-700 transition group-data-[done=true]/section:bg-brand-600 group-data-[done=true]/section:text-white">
                            <span class="group-data-[done=true]/section:hidden">{{ $loop->iteration }}</span>
                            <svg class="hidden h-4 w-4 group-data-[done=true]/section:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-slate-900">{{ $section['title'] }}</h2>
                            <p class="mt-0.5 text-sm text-slate-500">{{ $section['hint'] }}</p>
                        </div>
                    </header>

                    <div class="mt-6">
                        @if ($loop->first)
                            <div class="mb-6">
                                <fieldset>
                                    <legend class="mb-2 text-sm font-medium text-slate-700">Application type</legend>
                                    <div class="grid grid-cols-2 gap-2 rounded-2xl bg-slate-100 p-1 sm:max-w-md">
                                        @foreach (ApplicationType::cases() as $appType)
                                            <label class="cursor-pointer">
                                                <input
                                                    type="radio"
                                                    name="application_type"
                                                    value="{{ $appType->value }}"
                                                    @checked(old('application_type', ApplicationType::Others->value) === $appType->value)
                                                    required
                                                    class="peer sr-only"
                                                >
                                                <span class="block rounded-xl px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition peer-checked:bg-white peer-checked:text-brand-700 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                                    {{ $appType->label() }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('application_type')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </fieldset>
                            </div>
                        @endif

                        @switch($section['type'])

                            @case('fields')
                                <div class="grid gap-x-5 gap-y-5 sm:grid-cols-2">
                                    @foreach ($section['fields'] as $f)
                                        @if (isset($f['heading']))
                                            <div class="mt-2 flex flex-wrap items-baseline justify-between gap-2 border-t border-slate-100 pt-5 sm:col-span-2">
                                                <div>
                                                    <h3 class="text-sm font-semibold text-slate-900">{{ $f['heading'] }}</h3>
                                                    @if (! empty($f['subhint']))
                                                        <p class="mt-0.5 text-xs text-slate-500">{{ $f['subhint'] }}</p>
                                                    @endif
                                                </div>
                                                <a href="{{ route('profile.edit') }}" class="text-xs font-medium text-brand-700 hover:underline">Edit in profile</a>
                                            </div>
                                            @continue
                                        @endif

                                        @php
                                            $isReadonly = (bool) ($f['readonly'] ?? false);
                                            $fieldValue = $isReadonly
                                                ? ($f['default'] ?? '')
                                                : old($f['name'], $f['default'] ?? null);
                                        @endphp

                                        <div @if(!empty($f['wrap_attr'])) {{ $f['wrap_attr'] }} @endif class="{{ ($f['full'] ?? false) ? 'sm:col-span-2' : '' }}">
                                            <label for="{{ $f['name'] }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $f['label'] }}</label>

                                            @if (($f['type'] ?? 'text') === 'textarea')
                                                <textarea id="{{ $f['name'] }}" name="{{ $f['name'] }}" rows="{{ $f['rows'] ?? 3 }}"
                                                    @if (! empty($f['maxlength'])) maxlength="{{ $f['maxlength'] }}" @endif
                                                    @required(($f['required'] ?? true) && ! $isReadonly)
                                                    @readonly($isReadonly)
                                                    class="field resize-y {{ $isReadonly ? 'bg-slate-100 text-slate-600' : '' }} @error($f['name']) border-red-300 @enderror">{{ $fieldValue }}</textarea>
                                            @else
                                                <input id="{{ $f['name'] }}" name="{{ $f['name'] }}" type="{{ $f['type'] ?? 'text' }}"
                                                    value="{{ $fieldValue }}" placeholder="{{ $f['placeholder'] ?? '' }}"
                                                    @if (! empty($f['maxlength'])) maxlength="{{ $f['maxlength'] }}" @endif
                                                    @required(($f['required'] ?? true) && ! $isReadonly)
                                                    @readonly($isReadonly)
                                                    class="field {{ $isReadonly ? 'bg-slate-100 text-slate-600' : '' }} @error($f['name']) border-red-300 @enderror">
                                            @endif

                                            @if (! empty($f['hint']))
                                                <p class="mt-1.5 text-xs text-slate-500">{{ $f['hint'] }}</p>
                                            @endif
                                            @error($f['name'])
                                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                            @enderror
                                            <p data-field-error="{{ $f['name'] }}" hidden class="mt-1.5 text-xs font-medium text-red-600"></p>
                                        </div>
                                    @endforeach
                                </div>
                                @break

                            @case('location')
                                <div class="space-y-7">
                                    <div>
                                        <div class="mb-2.5 flex items-baseline justify-between gap-3">
                                            <span class="text-sm font-medium text-slate-700">EIA Registration Categories:</span>
                                            <span class="text-xs text-slate-500">Choose all that apply</span>
                                        </div>
                                        <div data-group class="flex flex-wrap gap-2">
                                            @forelse ($categories as $category)
                                                <label class="cursor-pointer">
                                                    <input type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array($category->id, old('category_ids', []))) class="peer sr-only">
                                                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-white px-4 py-2 text-sm text-slate-600 transition hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:font-semibold peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $category->name }}</span>
                                                </label>
                                            @empty
                                                <p class="text-sm text-slate-500">No categories are available yet. Ask a Super Admin to add them.</p>
                                            @endforelse
                                        </div>
                                        <p data-group-error hidden class="mt-2 text-xs font-medium text-red-600">Choose at least one category.</p>
                                        @error('category_ids')
                                            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <fieldset>
                                        <legend class="mb-2.5 text-sm font-medium text-slate-700">Where is the project located?</legend>
                                        <div class="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1 sm:max-w-md">
                                            @foreach (StateScope::cases() as $scope)
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="state_scope" value="{{ $scope->value }}" @checked(old('state_scope', StateScope::OneState->value) === $scope->value) required class="peer sr-only">
                                                    <span class="block rounded-xl px-4 py-2.5 text-center text-sm font-medium text-slate-500 transition peer-checked:bg-white peer-checked:text-brand-700 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $scope->label() }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('state_scope')
                                            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                        @enderror
                                    </fieldset>

                                    <div class="grid gap-6 lg:grid-cols-2">
                                        <div class="min-w-0">
                                            <div class="mb-2 flex items-baseline justify-between gap-3">
                                                <span class="text-sm font-medium text-slate-700">States</span>
                                                <span id="state-hint" class="text-right text-xs text-slate-500"></span>
                                            </div>
                                            <input id="state-search" type="search" placeholder="Search states" autocomplete="off" class="field mb-2 py-2.5">
                                            <div id="state-chips" class="mb-2 flex flex-wrap gap-1.5 empty:hidden"></div>
                                            <div data-group class="max-h-56 overflow-y-auto rounded-2xl border border-slate-200 bg-slate-50 p-1.5">
                                                @foreach ($states as $state)
                                                    <label data-state-row data-name="{{ strtolower($state->name) }}" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm text-slate-700 hover:bg-white">
                                                        <input type="checkbox" name="state_ids[]" value="{{ $state->id }}" @checked(in_array($state->id, old('state_ids', []))) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                                        {{ $state->name }}
                                                    </label>
                                                @endforeach
                                                <p id="state-no-match" hidden class="px-3 py-4 text-center text-sm text-slate-500">No state matches your search.</p>
                                            </div>
                                            <p data-group-error hidden class="mt-2 text-xs font-medium text-red-600">Choose at least one state.</p>
                                            @error('state_ids')
                                                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="min-w-0">
                                            <div class="mb-2 flex items-baseline justify-between gap-3">
                                                <span class="text-sm font-medium text-slate-700">Local government areas</span>
                                                <span id="lga-count" class="text-xs text-slate-500">0 selected</span>
                                            </div>
                                            <input id="lga-search" type="search" placeholder="Search local governments" autocomplete="off" class="field mb-2 py-2.5">
                                            <div id="lga-list" data-group class="max-h-[22rem] overflow-y-auto rounded-2xl border border-slate-200 bg-slate-50 p-1.5"></div>
                                            <p data-group-error hidden class="mt-2 text-xs font-medium text-red-600">Choose at least one local government area.</p>
                                            @error('lga_ids')
                                                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                @break

                            @case('files')
                                <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                                    @foreach ($uploads as $up)
                                        @if (isset($up['heading']))
                                            <div class="mt-2 border-t border-slate-100 pt-5 sm:col-span-2">
                                                <h3 class="text-sm font-semibold text-slate-900">{{ $up['heading'] }}</h3>
                                                <p class="mt-0.5 text-sm text-slate-500">PDF files, up to 10 MB each. Required items are marked with an asterisk.</p>
                                            </div>
                                            @continue
                                        @endif

                                        @php $isPng = $up['kind'] === 'png'; @endphp
                                        <div>
                                            <label data-tile data-kind="{{ $up['kind'] }}" data-max="{{ $isPng ? 2 : 10 }}" data-state="idle" class="group/tile relative flex cursor-pointer items-center gap-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 transition focus-within:ring-2 focus-within:ring-brand-500 hover:border-brand-500 hover:bg-brand-50/40 data-[drag=true]:border-brand-600 data-[drag=true]:bg-brand-50 data-[state=error]:border-red-400 data-[state=error]:bg-red-50/60 data-[state=filled]:border-solid data-[state=filled]:border-brand-600 data-[state=filled]:bg-brand-50/50">
                                                <input id="{{ $up['id'] }}" type="file" name="{{ $up['name'] }}" accept="{{ $isPng ? '.png,image/png' : '.pdf,application/pdf' }}" @required($up['required']) class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                                                <span data-thumb class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-white text-slate-400 ring-1 ring-slate-200">
                                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="flex items-center gap-2 text-sm font-medium text-slate-800">
                                                        <span class="truncate">{{ $up['label'] }}</span>
                                                        @if ($up['required'])
                                                            <span class="text-red-600" aria-hidden="true">*</span>
                                                        @else
                                                            <span class="badge bg-slate-100 text-slate-500">Optional</span>
                                                        @endif
                                                    </span>
                                                    <span data-meta class="mt-0.5 block truncate text-xs text-slate-500 group-data-[state=error]/tile:text-red-600">{{ $isPng ? 'PNG, up to 2 MB' : 'PDF, up to 10 MB' }}</span>
                                                </span>
                                            </label>
                                            @if (! empty($up['note']))
                                                <p class="mt-1.5 text-xs text-slate-500">{{ $up['note'] }}</p>
                                            @endif
                                            @error($up['error'])
                                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    @endforeach
                                </div>
                                @break

                        @endswitch
                    </div>
                </section>
            @endforeach
        </div>

        <aside class="sticky bottom-3 z-20 xl:bottom-auto xl:top-8 xl:self-start">
            <div class="rounded-3xl bg-white p-4 shadow-lg shadow-slate-900/10 ring-1 ring-slate-100 sm:p-5 xl:shadow-sm xl:ring-0">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-semibold text-slate-900">Application progress</p>
                    <p id="progress-text" class="text-xs text-slate-500">0 of {{ count($sections) }} sections</p>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                    <div id="progress-bar" class="h-full w-0 rounded-full bg-gradient-to-r from-brand-600 to-brand-400 transition-[width] duration-500"></div>
                </div>

                <ol class="mt-5 hidden space-y-3 xl:block">
                    @foreach ($sections as $section)
                        <li data-step data-done="false" class="flex items-center gap-3 text-sm text-slate-500 data-[done=true]:text-slate-900">
                            <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full border border-slate-300 transition group-data-[done=true]:border-brand-600">
                                <svg class="h-3 w-3 text-transparent" data-tick viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                            </span>
                            <a href="#section-{{ $loop->iteration }}" class="hover:text-brand-700">{{ $section['title'] }}</a>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-4 flex items-center gap-2 xl:flex-col-reverse xl:items-stretch">
                    <a href="{{ route('applications.index') }}" class="rounded-full px-5 py-3 text-center text-sm font-medium text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">Cancel</a>
                    <button id="submit-btn" type="submit" class="btn flex-1 xl:flex-none">Submit application</button>
                </div>
            </div>
        </aside>
    </form>
</div>

<script>
(() => {
    const form = document.getElementById('application-form');
    const stateNames = @json($states->pluck('name', 'id'));
    const allLgas = @json($lgas);
    const selectedLgas = new Set((@json(old('lga_ids', []))).map(Number));

    const appTypeInputs = [...form.querySelectorAll('input[name="application_type"]')];
    const rawMaterialWrap = form.querySelector('[data-raw-material-wrap]');
    const rawMaterialInput = document.getElementById('raw_material_source');

    const stateBoxes = [...form.querySelectorAll('input[name="state_ids[]"]')];
    const stateRows = [...form.querySelectorAll('[data-state-row]')];
    const stateSearch = document.getElementById('state-search');
    const stateChips = document.getElementById('state-chips');
    const stateHint = document.getElementById('state-hint');
    const stateNoMatch = document.getElementById('state-no-match');
    const lgaList = document.getElementById('lga-list');
    const lgaSearch = document.getElementById('lga-search');
    const lgaCount = document.getElementById('lga-count');

    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const formatSize = (bytes) => (bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB');
    const show = (el, visible) => { el.style.display = visible ? '' : 'none'; };

    function syncApplicationType() {
        const selectedType = form.querySelector('input[name="application_type"]:checked')?.value || 'others';
        const isAcresal = selectedType === 'acresal';

        if (rawMaterialWrap) {
            rawMaterialWrap.hidden = isAcresal;
        }

        if (rawMaterialInput) {
            rawMaterialInput.required = false;
            if (isAcresal) {
                rawMaterialInput.value = '';
            }
        }
    }

    appTypeInputs.forEach((radio) => {
        radio.addEventListener('change', () => {
            syncApplicationType();
            update();
        });
    });

    const isSingle = () => form.querySelector('input[name="state_scope"]:checked')?.value === 'one_state';
    const checkedStates = () => stateBoxes.filter((b) => b.checked);

    function syncStates(changed) {
        if (isSingle()) {
            const keep = changed?.checked ? changed : checkedStates()[0];
            stateBoxes.forEach((b) => { b.checked = b === keep; });
        }

        stateHint.textContent = isSingle()
            ? 'Choose the state where the project is located'
            : 'Choose every state the project covers';

        stateChips.innerHTML = checkedStates().map((b) => {
            const name = esc(stateNames[b.value]);
            return `<span class="inline-flex items-center gap-1 rounded-full bg-brand-50 py-1 pl-3 pr-1.5 text-xs font-semibold text-brand-700">${name}<button type="button" data-remove="${b.value}" class="grid h-4 w-4 place-items-center rounded-full hover:bg-brand-100" aria-label="Remove ${name}">&times;</button></span>`;
        }).join('');

        renderLgas();
    }

    stateBoxes.forEach((b) => b.addEventListener('change', () => syncStates(b)));
    form.querySelectorAll('input[name="state_scope"]').forEach((r) => r.addEventListener('change', () => syncStates()));

    stateChips.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-remove]');
        if (!btn) return;
        const box = stateBoxes.find((b) => b.value === btn.dataset.remove);
        box.checked = false;
        syncStates(box);
        update();
    });

    stateSearch.addEventListener('input', () => {
        const q = stateSearch.value.trim().toLowerCase();
        let any = false;
        stateRows.forEach((row) => {
            const match = !q || row.dataset.name.includes(q);
            show(row, match);
            if (match) any = true;
        });
        stateNoMatch.hidden = any;
    });

    function updateLgaCount() {
        lgaCount.textContent = `${selectedLgas.size} selected`;
    }

    function filterLgas() {
        const q = lgaSearch.value.trim().toLowerCase();
        lgaList.querySelectorAll('[data-lga-row]').forEach((row) => {
            show(row, !q || row.dataset.name.includes(q));
        });
        lgaList.querySelectorAll('[data-lga-group]').forEach((group) => {
            show(group, [...group.querySelectorAll('[data-lga-row]')].some((r) => r.style.display !== 'none'));
        });
    }

    function renderLgas() {
        const ids = checkedStates().map((b) => Number(b.value));

        const valid = new Set(allLgas.filter((l) => ids.includes(Number(l.state_id))).map((l) => Number(l.id)));
        [...selectedLgas].forEach((id) => { if (!valid.has(id)) selectedLgas.delete(id); });

        if (!ids.length) {
            lgaList.innerHTML = '<p class="px-3 py-10 text-center text-sm text-slate-500">Choose a state first. Its local government areas will appear here.</p>';
            updateLgaCount();
            return;
        }

        lgaList.innerHTML = ids.map((id) => {
            const rows = allLgas.filter((l) => Number(l.state_id) === id);
            const items = rows.map((l) => `<label data-lga-row data-name="${esc(l.name.toLowerCase())}" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm text-slate-700 hover:bg-white"><input type="checkbox" name="lga_ids[]" value="${l.id}" data-state="${id}" ${selectedLgas.has(Number(l.id)) ? 'checked' : ''} class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">${esc(l.name)}</label>`).join('');

            return `<div data-lga-group class="mb-1 last:mb-0">
                <div class="sticky top-0 z-10 flex items-center justify-between rounded-lg bg-slate-100 px-2.5 py-1.5">
                    <span class="text-xs font-semibold text-slate-700">${esc(stateNames[id])}</span>
                    <span class="flex gap-3 text-xs font-medium">
                        <button type="button" data-all="${id}" class="text-brand-700 hover:underline">Select all</button>
                        <button type="button" data-none="${id}" class="text-slate-500 hover:underline">Clear</button>
                    </span>
                </div>
                <div class="grid sm:grid-cols-2">${items}</div>
            </div>`;
        }).join('');

        filterLgas();
        updateLgaCount();
    }

    lgaList.addEventListener('change', (e) => {
        const box = e.target.closest('input[type="checkbox"]');
        if (!box) return;
        if (box.checked) selectedLgas.add(Number(box.value));
        else selectedLgas.delete(Number(box.value));
        updateLgaCount();
    });

    lgaList.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-all], [data-none]');
        if (!btn) return;
        const on = btn.hasAttribute('data-all');
        const stateId = on ? btn.dataset.all : btn.dataset.none;

        lgaList.querySelectorAll(`input[data-state="${stateId}"]`).forEach((box) => {
            if (box.closest('[data-lga-row]').style.display === 'none') return;
            box.checked = on;
            if (on) selectedLgas.add(Number(box.value));
            else selectedLgas.delete(Number(box.value));
        });

        updateLgaCount();
        update();
    });

    lgaSearch.addEventListener('input', filterLgas);

    [stateSearch, lgaSearch].forEach((input) => {
        input.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
    });

    document.querySelectorAll('[data-tile]').forEach((tile) => {
        const input = tile.querySelector('input[type="file"]');
        const meta = tile.querySelector('[data-meta]');
        const thumb = tile.querySelector('[data-thumb]');
        const idle = { meta: meta.textContent, thumb: thumb.innerHTML };
        const kind = tile.dataset.kind;
        const maxMb = Number(tile.dataset.max);
        let previewUrl = null;

        const reset = (message = null) => {
            if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
            thumb.innerHTML = idle.thumb;
            meta.textContent = message ?? idle.meta;
            tile.dataset.state = message ? 'error' : 'idle';
        };

        input.addEventListener('change', () => {
            const file = input.files[0];
            if (!file) return reset();

            const typeOk = kind === 'png' ? file.type === 'image/png' : file.type === 'application/pdf';
            if (!typeOk || file.size > maxMb * 1024 * 1024) {
                input.value = '';
                return reset(typeOk ? `That file is over ${maxMb} MB.` : `Choose a ${kind.toUpperCase()} file.`);
            }

            if (previewUrl) URL.revokeObjectURL(previewUrl);
            tile.dataset.state = 'filled';
            meta.textContent = `${file.name} (${formatSize(file.size)})`;

            if (kind === 'png') {
                previewUrl = URL.createObjectURL(file);
                thumb.innerHTML = `<img src="${previewUrl}" alt="" class="h-full w-full object-contain">`;
            } else {
                previewUrl = null;
                thumb.innerHTML = '<span class="text-xs font-bold text-brand-700">PDF</span>';
            }
        });

        ['dragenter', 'dragover'].forEach((ev) => tile.addEventListener(ev, () => { tile.dataset.drag = 'true'; }));
        ['dragleave', 'drop'].forEach((ev) => tile.addEventListener(ev, () => { tile.dataset.drag = 'false'; }));
    });

    const sections = [...form.querySelectorAll('[data-section]')];
    const steps = [...form.querySelectorAll('[data-step]')];
    const bar = document.getElementById('progress-bar');
    const text = document.getElementById('progress-text');

    const groupFilled = (group) => group.querySelectorAll('input:checked').length > 0;

    function sectionDone(section) {
        const fields = [...section.querySelectorAll('input[required]:not([readonly]), textarea[required]:not([readonly])')]
            .filter((el) => el.type !== 'checkbox' && el.type !== 'radio' && !el.closest('[hidden]'));
        const fieldsOk = fields.every((el) => (el.type === 'file' ? el.files.length > 0 : el.value.trim() !== ''));
        const groupsOk = [...section.querySelectorAll('[data-group]')].every(groupFilled);
        return fieldsOk && groupsOk;
    }

    function update() {
        let done = 0;

        sections.forEach((section, i) => {
            const ok = sectionDone(section);
            section.dataset.done = String(ok);
            if (steps[i]) {
                steps[i].dataset.done = String(ok);
                const tick = steps[i].querySelector('[data-tick]');
                tick.parentElement.classList.toggle('bg-brand-600', ok);
                tick.parentElement.classList.toggle('border-brand-600', ok);
                tick.classList.toggle('text-transparent', !ok);
                tick.classList.toggle('text-white', ok);
            }
            if (ok) done++;
        });

        bar.style.width = `${(done / sections.length) * 100}%`;
        text.textContent = `${done} of ${sections.length} sections`;

        form.querySelectorAll('[data-group]').forEach((group) => {
            if (groupFilled(group)) group.parentElement.querySelector('[data-group-error]').hidden = true;
        });
    }

    form.addEventListener('input', update);
    form.addEventListener('change', update);

    const descriptionField = document.getElementById('description');
    const descriptionError = form.querySelector('[data-field-error="description"]');
    const MAX_DESC_CHARS = 5000;
    const encoder = new TextEncoder();

    function checkDescription(customMessage = null) {
        if (!descriptionField || !descriptionError) return true;

        const value = descriptionField.value;
        const charCount = [...value].length;
        const byteCount = encoder.encode(value).length;

        let message = customMessage;
        if (!message && charCount > MAX_DESC_CHARS) {
            message = `Brief project description is ${charCount.toLocaleString()} characters (maximum ${MAX_DESC_CHARS.toLocaleString()}). Please shorten it before submitting.`;
        } else if (!message && byteCount > 65535) {
            message = 'Brief project description exceeds the maximum allowed text size. Please remove special formatting or shorten it.';
        }

        if (message) {
            descriptionError.textContent = message;
            descriptionError.hidden = false;
            descriptionField.classList.add('border-red-400', 'focus:border-red-500');
            return false;
        }

        descriptionError.hidden = true;
        descriptionError.textContent = '';
        descriptionField.classList.remove('border-red-400', 'focus:border-red-500');
        return true;
    }

    if (descriptionField) {
        descriptionField.addEventListener('paste', (e) => {
            const pasted = (e.clipboardData || window.clipboardData)?.getData('text') || '';
            const selectionLen = descriptionField.selectionEnd - descriptionField.selectionStart;
            const projectedLen = descriptionField.value.length - selectionLen + pasted.length;

            if (projectedLen > MAX_DESC_CHARS) {
                const overflow = projectedLen - MAX_DESC_CHARS;
                setTimeout(() => {
                    checkDescription(
                        `Your pasted text was truncated by ${overflow.toLocaleString()} character${overflow === 1 ? '' : 's'} to fit the ${MAX_DESC_CHARS.toLocaleString()}-character limit. Review the text before submitting.`
                    );
                }, 0);
            }
        });

        descriptionField.addEventListener('input', () => {
            checkDescription();
        });
    }

    form.addEventListener('submit', (e) => {
        if (!checkDescription()) {
            e.preventDefault();
            descriptionField.scrollIntoView({ behavior: 'smooth', block: 'center' });
            descriptionField.focus();
            return;
        }

        const missing = [...form.querySelectorAll('[data-group]')].find((g) => !groupFilled(g));
        if (missing) {
            e.preventDefault();
            missing.parentElement.querySelector('[data-group-error]').hidden = false;
            missing.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const btn = document.getElementById('submit-btn');
        setTimeout(() => { btn.disabled = true; btn.textContent = 'Submitting...'; }, 0);
    });

    syncApplicationType();
    syncStates();
    update();
})();
</script>
@endsection