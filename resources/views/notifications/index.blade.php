@extends('layouts.app')

@section('title', 'Notifications')
@section('heading', 'Notifications')

@section('content')
<div class="mx-auto max-w-3xl space-y-4">

    <section data-anim class="card">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <nav class="flex gap-1 self-start rounded-2xl bg-slate-100 p-1 text-sm" aria-label="Filter notifications">
                @foreach (['all' => 'All', 'unread' => 'Unread'] as $key => $label)
                    <a href="{{ route('notifications.index', $key === 'all' ? [] : ['filter' => $key]) }}" class="rounded-xl px-3.5 py-2 font-medium transition {{ $filter === $key ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                        {{ $label }}
                        <span class="ml-1 text-xs text-slate-400">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>

            @if ($counts['unread'] > 0)
                <form method="POST" action="{{ route('notifications.readAll') }}">
                    @csrf
                    <button type="submit" class="rounded-full border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">Mark all as read</button>
                </form>
            @endif
        </div>
    </section>

    <section data-anim class="card">
        @forelse ($notifications as $note)
            @php $unread = is_null($note->read_at); @endphp

            <div class="flex items-start gap-1 border-t border-slate-100 py-1 first:border-t-0">
                <a href="{{ route('notifications.show', $note->id) }}" class="flex min-w-0 flex-1 gap-3 rounded-2xl p-3 transition hover:bg-slate-50">
                    <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $unread ? 'bg-gold-500' : 'bg-slate-200' }}"></span>
                    <span class="min-w-0">
                        <span class="block text-sm {{ $unread ? 'font-semibold text-slate-900' : 'text-slate-700' }}">{{ $note->data['message'] ?? 'You have a new update.' }}</span>

                        @if (! empty($note->data['comment']))
                            <span class="mt-2 block whitespace-pre-line rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                Reviewer comment: {{ \Illuminate\Support\Str::limit($note->data['comment'], 160) }}
                            </span>
                        @endif

                        <span class="mt-1.5 block text-xs text-slate-400" title="{{ $note->created_at->format('M j, Y, g:i A') }}">{{ $note->created_at->diffForHumans() }}</span>
                    </span>
                </a>

                <form method="POST" action="{{ route('notifications.destroy', $note->id) }}" class="shrink-0 pt-2">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl p-2.5 text-slate-400 transition hover:bg-red-50 hover:text-red-600" aria-label="Delete notification">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                    </button>
                </form>
            </div>
        @empty
            <p class="py-12 text-center text-sm text-slate-500">
                {{ $filter === 'unread' ? 'You are all caught up. Nothing unread.' : 'No notifications yet. Updates on your applications will show here and arrive by email.' }}
            </p>
        @endforelse

        @if ($notifications->hasPages())
            <div class="mt-4 border-t border-slate-100 pt-4">{{ $notifications->links() }}</div>
        @endif
    </section>
</div>
@endsection