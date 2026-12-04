<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $mode === 'login' ? 'Sign in' : 'Create account' }} · Acresal</title>
    <link rel="icon" href="{{ asset('images/fg_coat.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $isLogin = $mode === 'login';

    $passwordFields = $isLogin
        ? [
            ['id' => 'password', 'label' => 'Password', 'autocomplete' => 'current-password'],
        ]
        : [
            ['id' => 'password', 'label' => 'Password', 'autocomplete' => 'new-password'],
            ['id' => 'password_confirmation', 'label' => 'Confirm password', 'autocomplete' => 'new-password'],
        ];
@endphp

<div class="min-h-dvh lg:p-4">
    <div class="mx-auto grid min-h-dvh max-w-6xl grid-rows-[auto_1fr] bg-white lg:min-h-[calc(100dvh-2rem)] lg:grid-cols-5 lg:grid-rows-1 lg:overflow-hidden lg:rounded-[2rem] lg:shadow-xl lg:shadow-slate-900/10">

        {{-- Brand header (phones and tablets) --}}
        <header class="relative overflow-hidden bg-gradient-to-br from-brand-600 via-brand-800 to-brand-900 px-6 pb-16 pt-[max(2rem,env(safe-area-inset-top))] text-white sm:px-10 lg:hidden">
            <div class="pointer-events-none absolute -bottom-24 -right-16 h-64 w-64 rounded-full border-[32px] border-white/10"></div>
            <div class="pointer-events-none absolute -bottom-8 right-10 h-36 w-36 rounded-full border-[20px] border-white/10"></div>

            <div class="relative" data-anim>
                <div class="flex items-center gap-3">
                    <div class="grid h-12 w-12 place-items-center rounded-full bg-white p-2">
                        <img src="{{ asset('images/fg_coat.webp') }}" alt="Nigerian coat of arms" class="h-full w-auto">
                    </div>
                    <span class="text-2xl font-extrabold tracking-tight">acresal<span class="text-gold-400">.</span></span>
                </div>
                <p class="mt-5 max-w-xs text-lg font-semibold leading-snug">EIA registration and approval, in one place.</p>
            </div>
        </header>

        {{-- Brand panel (desktop only) --}}
        <section class="relative hidden overflow-hidden bg-gradient-to-br from-brand-600 via-brand-800 to-brand-900 p-10 text-white lg:col-span-2 lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute -bottom-40 -right-32 h-[26rem] w-[26rem] rounded-full border-[44px] border-white/10" data-float></div>
            <div class="pointer-events-none absolute -bottom-16 -right-8 h-64 w-64 rounded-full border-[28px] border-white/10"></div>

            <div class="relative flex items-center gap-4" data-anim>
                <div class="grid h-16 w-16 place-items-center rounded-full bg-white p-2.5">
                    <img src="{{ asset('images/fg_coat.webp') }}" alt="Nigerian coat of arms" class="h-full w-auto">
                </div>
                <span class="text-3xl font-extrabold tracking-tight">acresal<span class="text-gold-400">.</span></span>
            </div>

            <div class="relative" data-anim>
                <h2 class="max-w-xs text-3xl font-bold leading-tight tracking-tight">EIA registration and approval, in one place.</h2>
                <ol class="mt-8 space-y-4 text-sm text-white/80">
                    @foreach (['Application', 'Disclosure', 'Technical review', 'Final certificate'] as $step)
                        <li class="flex items-center gap-3">
                            <span class="grid h-7 w-7 place-items-center rounded-full bg-white/15 text-xs font-bold text-white">{{ $loop->iteration }}</span>
                            {{ $step }}
                        </li>
                    @endforeach
                </ol>
            </div>

            <p class="relative text-xs text-white/60">&copy; {{ date('Y') }} Acresal</p>
        </section>

        {{-- Form --}}
        <section class="relative -mt-8 flex items-start justify-center rounded-t-[2rem] bg-white px-5 pb-[max(2.5rem,env(safe-area-inset-bottom))] pt-8 sm:px-10 lg:col-span-3 lg:mt-0 lg:items-center lg:rounded-none lg:py-10">
            <div class="w-full max-w-md">

                {{-- Sign in / Create account --}}
                <nav class="mb-8 grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1 text-sm font-semibold" aria-label="Account" data-anim>
                    <a href="{{ route('login') }}" @if ($isLogin) aria-current="page" @endif class="rounded-xl px-4 py-3 text-center transition {{ $isLogin ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Sign in</a>
                    <a href="{{ route('register') }}" @unless ($isLogin) aria-current="page" @endunless class="rounded-xl px-4 py-3 text-center transition {{ ! $isLogin ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Create account</a>
                </nav>

                <div data-anim>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        {{ $isLogin ? 'Welcome back' : 'Create your account' }}
                    </h1>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ $isLogin ? 'Sign in to track your EIA applications and reviews.' : 'Register as an applicant to submit and track EIA applications.' }}
                    </p>
                </div>

                {{-- Sign-in failure --}}
                @if ($isLogin && $errors->any())
                    <div class="mt-6 flex items-start gap-3 rounded-2xl bg-red-50 px-4 py-3.5 text-sm text-red-700" role="alert" data-anim>
                        <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                        <p>{{ $errors->first() }}</p>
                    </div>
                @endif

                <form id="auth-form" method="POST" action="{{ url($isLogin ? '/login' : '/register') }}" class="mt-6 space-y-4">
                    @csrf

                    @unless ($isLogin)
                        <div data-anim>
                            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Full name</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" autocapitalize="words" enterkeyhint="next" @error('name') aria-invalid="true" @enderror class="field py-3.5 text-base sm:text-sm @error('name') border-red-300 @enderror">
                            @error('name')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endunless

                    <div data-anim>
                        <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required inputmode="email" autocomplete="{{ $isLogin ? 'username' : 'email' }}" autocapitalize="none" spellcheck="false" enterkeyhint="next" @if (! $isLogin) @error('email') aria-invalid="true" @enderror @endif class="field py-3.5 text-base sm:text-sm @if (! $isLogin) @error('email') border-red-300 @enderror @endif">
                        @unless ($isLogin)
                            @error('email')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        @endunless
                    </div>

                    @unless ($isLogin)
                        <div data-anim>
                            <label for="phone" class="mb-1.5 block text-sm font-medium text-slate-700">Phone <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" inputmode="tel" autocomplete="tel" enterkeyhint="next" @error('phone') aria-invalid="true" @enderror class="field py-3.5 text-base sm:text-sm @error('phone') border-red-300 @enderror">
                            @error('phone')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endunless

                    @foreach ($passwordFields as $pf)
                        <div data-anim data-field>
                            <label for="{{ $pf['id'] }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $pf['label'] }}</label>

                            <div class="relative">
                                <input id="{{ $pf['id'] }}" name="{{ $pf['id'] }}" type="password" required data-password autocomplete="{{ $pf['autocomplete'] }}" autocapitalize="none" spellcheck="false" enterkeyhint="{{ $loop->last ? 'go' : 'next' }}" @if (! $isLogin && $pf['id'] === 'password') minlength="8" @endif @if (! $isLogin) @error($pf['id']) aria-invalid="true" @enderror @endif class="field py-3.5 pr-14 text-base sm:text-sm @if (! $isLogin) @error($pf['id']) border-red-300 @enderror @endif">

                                <button type="button" data-toggle-password data-target="{{ $pf['id'] }}" aria-label="Show password" aria-pressed="false" class="absolute right-1.5 top-1/2 grid h-11 w-11 -translate-y-1/2 place-items-center rounded-xl text-slate-400 transition hover:text-slate-700">
                                    <svg data-eye class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg data-eye-off class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24M1 1l22 22"/></svg>
                                </button>
                            </div>

                            <p data-caps hidden class="mt-1.5 text-xs font-medium text-amber-700">Caps Lock is on.</p>

                            @if (! $isLogin && $pf['id'] === 'password')
                                <div data-meter hidden class="mt-2.5">
                                    <div class="flex gap-1.5">
                                        @for ($i = 0; $i < 4; $i++)
                                            <span data-seg class="h-1.5 flex-1 rounded-full bg-slate-200 transition-colors"></span>
                                        @endfor
                                    </div>
                                    <p data-meter-label class="mt-1.5 text-xs text-slate-500">Use at least 8 characters.</p>
                                </div>
                            @endif

                            @if (! $isLogin && $pf['id'] === 'password_confirmation')
                                <p data-match hidden class="mt-1.5 text-xs font-medium"></p>
                            @endif

                            @unless ($isLogin)
                                @error($pf['id'])
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            @endunless
                        </div>
                    @endforeach

                    @if ($isLogin)
                        <label class="flex cursor-pointer items-center gap-3 py-1 text-sm text-slate-600" data-anim>
                            <input type="checkbox" name="remember" class="h-5 w-5 rounded-md border-slate-300 text-brand-600 focus:ring-brand-500">
                            Keep me signed in
                        </label>
                    @endif

                    {{-- The wrapper carries the entrance animation, so it cannot fight the button's own transition --}}
                    <div data-anim class="pt-2">
                        <button type="submit" data-submit data-idle="{{ $isLogin ? 'Sign in' : 'Create account' }}" data-loading="{{ $isLogin ? 'Signing in...' : 'Creating account...' }}" class="btn flex min-h-12 w-full items-center justify-center gap-2 bg-brand-600 py-3.5 text-base font-semibold text-white shadow-lg shadow-brand-600/25 hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-70">
                            <svg data-spinner class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-opacity=".25" stroke-width="4"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
                            <span data-label>{{ $isLogin ? 'Sign in' : 'Create account' }}</span>
                        </button>
                    </div>
                </form>

                <p class="mt-6 text-center text-sm text-slate-500" data-anim>
                    @if ($isLogin)
                        Admin account? Sign in with the details your Super Admin gave you.
                    @else
                        Already registered? <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Sign in</a>
                    @endif
                </p>
            </div>
        </section>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('auth-form');

    /* Show or hide password */
    form.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const input = document.getElementById(btn.dataset.target);

        // Keep the keyboard open when the button is tapped
        btn.addEventListener('mousedown', (e) => e.preventDefault());

        btn.addEventListener('click', () => {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(reveal));
            btn.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
            btn.querySelector('[data-eye]').classList.toggle('hidden', reveal);
            btn.querySelector('[data-eye-off]').classList.toggle('hidden', !reveal);
        });
    });

    /* Caps Lock hint */
    form.querySelectorAll('[data-password]').forEach((input) => {
        const caps = input.closest('[data-field]').querySelector('[data-caps]');
        const check = (e) => {
            if (e.getModifierState) caps.hidden = !e.getModifierState('CapsLock');
        };
        input.addEventListener('keydown', check);
        input.addEventListener('keyup', check);
        input.addEventListener('blur', () => { caps.hidden = true; });
    });

    /* Password strength (register only) */
    const pw = document.getElementById('password');
    const meter = form.querySelector('[data-meter]');

    if (meter) {
        const segments = [...meter.querySelectorAll('[data-seg]')];
        const label = meter.querySelector('[data-meter-label]');
        const colors = ['bg-slate-200', 'bg-red-400', 'bg-amber-400', 'bg-brand-400', 'bg-brand-600'];
        const words = ['Use at least 8 characters.', 'Too short', 'Weak', 'Good', 'Strong'];

        const levelOf = (v) => {
            if (!v) return 0;
            if (v.length < 8) return 1;
            const points = [/[a-z]/.test(v) && /[A-Z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v), v.length >= 12]
                .filter(Boolean).length;
            return points >= 3 ? 4 : points >= 2 ? 3 : 2;
        };

        pw.addEventListener('input', () => {
            const level = levelOf(pw.value);
            meter.hidden = level === 0;
            segments.forEach((seg, i) => {
                seg.classList.remove(...colors);
                seg.classList.add(i < level ? colors[level] : colors[0]);
            });
            label.textContent = words[level];
        });
    }

    /* Confirm password match (register only) */
    const confirm = document.getElementById('password_confirmation');
    const matchEl = form.querySelector('[data-match]');

    if (confirm && matchEl) {
        const checkMatch = () => {
            if (!confirm.value) { matchEl.hidden = true; return; }
            const ok = confirm.value === pw.value;
            matchEl.hidden = false;
            matchEl.textContent = ok ? 'Passwords match.' : 'Passwords do not match yet.';
            matchEl.className = 'mt-1.5 text-xs font-medium ' + (ok ? 'text-brand-700' : 'text-red-600');
        };
        confirm.addEventListener('input', checkMatch);
        pw.addEventListener('input', checkMatch);
    }

    /* Loading state, so a slow connection cannot double submit */
    const submit = form.querySelector('[data-submit]');
    const spinner = submit.querySelector('[data-spinner]');
    const text = submit.querySelector('[data-label]');

    const resetSubmit = () => {
        submit.disabled = false;
        spinner.classList.add('hidden');
        text.textContent = submit.dataset.idle;
    };

    form.addEventListener('submit', () => {
        setTimeout(() => {
            submit.disabled = true;
            spinner.classList.remove('hidden');
            text.textContent = submit.dataset.loading;
        }, 0);
    });

    // Coming back with the browser's back button restores the page as it was
    window.addEventListener('pageshow', (e) => { if (e.persisted) resetSubmit(); });

    /* Focus the first field on desktop only, so phones do not open the keyboard unasked */
    if (window.matchMedia('(pointer: fine)').matches) {
        form.querySelector('input:not([type="hidden"]):not([type="checkbox"])')?.focus({ preventScroll: true });
    }
})();
</script>
</body>
</html>