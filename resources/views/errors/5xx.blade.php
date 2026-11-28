<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Something went wrong · Acresal</title>
    <link rel="icon" href="{{ asset('images/fg_coat.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f6f8f7] text-slate-900">
@php
    $status = $exception?->getStatusCode() ?? 500;
    $details = match ($status) {
        502 => ['Bad gateway', 'An upstream service gave an invalid response. Please try again shortly.'],
        503 => ['Service unavailable', 'Acresal is temporarily busy or undergoing maintenance. Please try again in a moment.'],
        504 => ['Gateway timeout', 'The request took too long to complete. Please try again.'],
        default => ['Unexpected server error', 'Something went wrong while processing your request. Our team has been logged this issue.'],
    };
    [$heading, $message] = $details;
@endphp

<div class="mx-auto flex min-h-screen max-w-2xl flex-col items-center justify-center px-4 py-12">
    <div data-anim class="w-full rounded-3xl bg-white p-7 text-center shadow-sm ring-1 ring-slate-100 sm:p-10">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
            <img src="{{ asset('images/fg_coat.webp') }}" alt="Nigerian coat of arms" class="h-11 w-auto">
            <span class="text-2xl font-extrabold tracking-tight text-slate-900">acresal<span class="text-gold-500">.</span></span>
        </a>

        <p class="mt-6 text-xs font-bold uppercase tracking-widest text-brand-700">Error {{ $status }}</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $heading }}</h1>
        <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-slate-500">{{ $message }}</p>

        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <button type="button" onclick="window.location.reload()" class="rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Try again
            </button>
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn">
                {{ auth()->check() ? 'Back to dashboard' : 'Go to sign in' }}
            </a>
        </div>
    </div>
</div>
</body>
</html>