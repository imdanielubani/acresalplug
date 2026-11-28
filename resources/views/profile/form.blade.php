@extends('layouts.app')

@section('title', $isSetup ? 'Complete your profile' : 'My profile')
@section('heading', $isSetup ? 'Complete your profile' : 'My profile')

@section('content')
<div class="mx-auto max-w-3xl">
    @if ($errors->any())
        <div class="mb-5 rounded-2xl bg-red-50 px-5 py-4 text-sm text-red-700" role="alert" data-anim>
            <p class="font-semibold">Check these fields before saving</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $isSetup ? route('profile.setup.store') : route('profile.update') }}" class="space-y-5">
        @csrf
        @unless ($isSetup)
            @method('PUT')
        @endunless

        <section data-anim class="card">
            <header>
                <h2 class="text-base font-semibold text-slate-900">Applicant &amp; organisation details</h2>
                <p class="mt-0.5 text-sm text-slate-500">
                    {{ $isSetup
                        ? 'Fill in your organisation and EIA consultant details once. They will prefill your future applications.'
                        : 'Update your organisation and EIA consultant details. Changes apply to new applications.' }}
                </p>
            </header>

            <div class="mt-6 grid gap-x-5 gap-y-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="organisation_name" class="mb-1.5 block text-sm font-medium text-slate-700">Organisation name</label>
                    <input id="organisation_name" name="organisation_name" type="text" maxlength="255"
                        value="{{ old('organisation_name', $profile?->organisation_name) }}"
                        placeholder="GreenGrid Energy Nigeria Ltd" required
                        class="field @error('organisation_name') border-red-300 @enderror">
                    @error('organisation_name')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="designation" class="mb-1.5 block text-sm font-medium text-slate-700">Designation</label>
                    <input id="designation" name="designation" type="text" maxlength="255"
                        value="{{ old('designation', $profile?->designation) }}"
                        placeholder="Managing Director" required
                        class="field @error('designation') border-red-300 @enderror">
                    @error('designation')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-medium text-slate-700">Phone number</label>
                    <input id="phone" name="phone" type="tel" inputmode="tel" maxlength="40"
                        value="{{ old('phone', $profile?->phone ?? $user->phone) }}"
                        placeholder="+234 800 000 0000" required
                        class="field @error('phone') border-red-300 @enderror">
                    @error('phone')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="address" class="mb-1.5 block text-sm font-medium text-slate-700">Organisation address</label>
                    <textarea id="address" name="address" rows="3" maxlength="1000" required
                        class="field resize-y @error('address') border-red-300 @enderror">{{ old('address', $profile?->address) }}</textarea>
                    @error('address')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-2 flex flex-col gap-3 border-t border-slate-100 pt-5 sm:col-span-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">EIA consultant</h3>
                        <p class="mt-0.5 text-xs text-slate-500">These consultant details are locked into your EIA applications when you submit.</p>
                    </div>

                    <button type="button" id="reuse-org-toggle" role="switch" aria-checked="false"
                        class="inline-flex shrink-0 items-center gap-2.5 self-start rounded-full border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50/50 sm:self-auto"
                        data-active-classes="border-brand-600 bg-brand-50 text-brand-800"
                        data-inactive-classes="border-slate-200 bg-slate-50 text-slate-700">
                        <span>Reuse organisation info</span>
                        <span id="reuse-toggle-pill" class="rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide text-slate-600 transition">
                            No
                        </span>
                    </button>
                </div>

                <div>
                    <label for="applicant_name" class="mb-1.5 block text-sm font-medium text-slate-700">applicant name</label>
                    <input id="applicant_name" name="applicant_name" type="text" maxlength="255"
                        value="{{ old('applicant_name', $profile?->applicant_name) }}"
                        placeholder="Dr. Amina Bello" required
                        class="field @error('applicant_name') border-red-300 @enderror">
                    @error('applicant_name')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="applicant_phone" class="mb-1.5 block text-sm font-medium text-slate-700">applicant phone</label>
                    <input id="applicant_phone" name="applicant_phone" type="tel" inputmode="tel" maxlength="40"
                        value="{{ old('applicant_phone', $profile?->applicant_phone) }}"
                        placeholder="+234 800 000 0000" required
                        class="field @error('applicant_phone') border-red-300 @enderror">
                    @error('applicant_phone')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="applicant_address" class="mb-1.5 block text-sm font-medium text-slate-700">applicant address</label>
                    <textarea id="applicant_address" name="applicant_address" rows="3" maxlength="1000" required
                        class="field resize-y @error('applicant_address') border-red-300 @enderror">{{ old('applicant_address', $profile?->applicant_address) }}</textarea>
                    @error('applicant_address')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                @unless ($isSetup)
                    <a href="{{ route('dashboard') }}" class="rounded-full px-5 py-3 text-sm font-medium text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">Cancel</a>
                @endunless
                <button type="submit" class="btn">
                    {{ $isSetup ? 'Save & continue' : 'Save changes' }}
                </button>
            </div>
        </section>
    </form>
</div>

<script>
(() => {
    const toggle = document.getElementById('reuse-org-toggle');
    const pill = document.getElementById('reuse-toggle-pill');
    if (!toggle || !pill) return;

    const pairs = [
        [document.getElementById('organisation_name'), document.getElementById('applicant_name')],
        [document.getElementById('phone'), document.getElementById('applicant_phone')],
        [document.getElementById('address'), document.getElementById('applicant_address')],
    ];

    const activeClasses = toggle.dataset.activeClasses.split(' ');
    const inactiveClasses = toggle.dataset.inactiveClasses.split(' ');
    let enabled = false;

    const dispatchInput = (el) => {
        el.dispatchEvent(new Event('input', { bubbles: true }));
    };

    const copyFromOrg = () => {
        pairs.forEach(([source, target]) => {
            if (!source || !target) return;
            target.value = source.value;
            dispatchInput(target);
        });
    };

    const syncToggleUi = () => {
        toggle.setAttribute('aria-checked', String(enabled));
        toggle.classList.remove(...activeClasses, ...inactiveClasses);
        toggle.classList.add(...(enabled ? activeClasses : inactiveClasses));

        pill.textContent = enabled ? 'Yes' : 'No';
        pill.className = enabled
            ? 'rounded-full bg-brand-600 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide text-white transition'
            : 'rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide text-slate-600 transition';
    };

    toggle.addEventListener('click', () => {
        enabled = !enabled;
        syncToggleUi();
        if (enabled) {
            copyFromOrg();
        }
    });

    pairs.forEach(([source, target]) => {
        source?.addEventListener('input', () => {
            if (!enabled || !target) return;
            target.value = source.value;
            dispatchInput(target);
        });

        // If the user manually edits a applicant field, switch toggle off so their custom edit isn't overwritten
        target?.addEventListener('input', (e) => {
            if (!e.isTrusted || !enabled) return;
            enabled = false;
            syncToggleUi();
        });
    });

    syncToggleUi();
})();
</script>
@endsection