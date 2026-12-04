@extends('layouts.app')

@section('title', $user->exists ? 'Edit user' : 'New user')
@section('heading', $user->exists ? 'Edit user' : 'New user')

@section('content')
@php
    $editing = $user->exists;
    $isSelf = $user->is(auth()->user());
    $lockAccess = $editing && ($isSelf || $user->isSuperAdmin());
    $currentRole = old('role', $user->role->value);

    $passwordFields = [
        ['id' => 'password', 'label' => $editing ? 'New password' : 'Password'],
        ['id' => 'password_confirmation', 'label' => 'Confirm password'],
    ];
@endphp

<div class="mx-auto max-w-2xl">
    <a href="{{ $editing ? route('users.show', $user) : route('users.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
        {{ $editing ? 'Back to user' : 'Back to users' }}
    </a>

    <form id="user-form" method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" class="space-y-4">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        {{-- Account --}}
        <section data-anim class="card space-y-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Account details</h2>
                <p class="mt-0.5 text-sm text-slate-500">Name and contact details for this user.</p>
            </div>

            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="off" class="field text-base sm:text-sm @error('name') border-red-300 @enderror">
                @error('name')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" inputmode="email" autocomplete="off" class="field text-base sm:text-sm @error('email') border-red-300 @enderror">
                    @error('email')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="phone" class="mb-1.5 block text-sm font-medium text-slate-700">Phone <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" maxlength="30" inputmode="tel" autocomplete="off" class="field text-base sm:text-sm @error('phone') border-red-300 @enderror">
                    @error('phone')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        {{-- Access --}}
        <section data-anim class="card space-y-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Access</h2>
                <p class="mt-0.5 text-sm text-slate-500">What this user can do and whether they can sign in.</p>
            </div>

            @if ($lockAccess)
                <p class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-600">
                    Role: <span class="font-semibold text-slate-900">{{ $user->role->label() }}</span>.
                    {{ $isSelf ? 'You cannot change your own role or status.' : 'Super Admin accounts keep their role and status.' }}
                </p>
            @else
                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-slate-700">Role</legend>
                    <div class="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1 sm:max-w-md">
                        @foreach (['admin' => 'Admin', 'user' => 'Applicant'] as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="role" value="{{ $value }}" required @checked($currentRole === $value) class="peer sr-only">
                                <span class="block rounded-xl px-4 py-2.5 text-center text-sm font-medium text-slate-500 transition peer-checked:bg-white peer-checked:text-brand-700 peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Admins review applications. Applicants submit them.</p>
                    @error('role')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <label class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl bg-slate-50 p-4">
                    <span>
                        <span class="block text-sm font-medium text-slate-800">Account is active</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Turn off to stop this user signing in. Their sessions end immediately.</span>
                    </span>
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="peer sr-only">
                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"></span>
                </label>
            @endif
        </section>

        {{-- Password --}}
        <section data-anim class="card space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $editing ? 'Reset password' : 'Password' }}</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        {{ $editing ? 'Leave both fields empty to keep the current password.' : 'At least 8 characters. Share it with the user securely.' }}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="generate" class="rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">Generate</button>
                    <button type="button" id="copy" hidden class="rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-brand-700 transition hover:bg-brand-50">Copy</button>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ($passwordFields as $pf)
                    <div>
                        <label for="{{ $pf['id'] }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $pf['label'] }}</label>
                        <div class="relative">
                            <input id="{{ $pf['id'] }}" name="{{ $pf['id'] }}" type="password" autocomplete="new-password" autocapitalize="none" spellcheck="false" @required(! $editing) minlength="8" data-password class="field pr-14 text-base sm:text-sm @error($pf['id']) border-red-300 @enderror">
                            <button type="button" data-toggle="{{ $pf['id'] }}" aria-label="Show password" class="absolute right-1.5 top-1/2 grid h-11 w-11 -translate-y-1/2 place-items-center rounded-xl text-slate-400 transition hover:text-slate-700">
                                <svg data-eye class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg data-eye-off class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24M1 1l22 22"/></svg>
                            </button>
                        </div>
                        @error($pf['id'])<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
        </section>

        <div data-anim class="flex items-center justify-end gap-2">
            <a href="{{ $editing ? route('users.show', $user) : route('users.index') }}" class="rounded-full px-5 py-3 text-sm font-medium text-slate-500 transition hover:bg-white hover:text-slate-800">Cancel</a>
            <button type="submit" class="btn">{{ $editing ? 'Save changes' : 'Create user' }}</button>
        </div>
    </form>
</div>

<script>
(() => {
    const form = document.getElementById('user-form');
    const pw = document.getElementById('password');
    const confirm = document.getElementById('password_confirmation');
    const copyBtn = document.getElementById('copy');

    const setVisible = (input, visible) => {
        input.type = visible ? 'text' : 'password';
        const btn = form.querySelector(`[data-toggle="${input.id}"]`);
        btn.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        btn.querySelector('[data-eye]').classList.toggle('hidden', visible);
        btn.querySelector('[data-eye-off]').classList.toggle('hidden', !visible);
    };

    form.querySelectorAll('[data-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.toggle);
            setVisible(input, input.type === 'password');
        });
    });

    // A random password the Super Admin can hand to the user
    document.getElementById('generate').addEventListener('click', () => {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!#$%*';
        const values = crypto.getRandomValues(new Uint32Array(14));
        const password = Array.from(values, (v) => chars[v % chars.length]).join('');

        pw.value = password;
        confirm.value = password;
        setVisible(pw, true);
        setVisible(confirm, true);
        copyBtn.hidden = false;
        copyBtn.textContent = 'Copy';
    });

    copyBtn.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(pw.value);
            copyBtn.textContent = 'Copied';
        } catch {
            pw.select();
        }
    });

    form.addEventListener('submit', () => {
        setTimeout(() => {
            const submit = form.querySelector('button[type="submit"]');
            submit.disabled = true;
            submit.textContent = 'Saving...';
        }, 0);
    });
})();
</script>
@endsection