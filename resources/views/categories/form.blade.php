@extends('layouts.app')

@section('title', $category->exists ? 'Edit category' : 'New category')
@section('heading', $category->exists ? 'Edit category' : 'New category')

@section('content')
@php $editing = $category->exists; @endphp

<div class="mx-auto max-w-2xl">
    <a href="{{ $editing ? route('categories.show', $category) : route('categories.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
        {{ $editing ? 'Back to category' : 'Back to categories' }}
    </a>

    <form method="POST" action="{{ $editing ? route('categories.update', $category) : route('categories.store') }}" data-anim class="card space-y-6">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div>
            <h2 class="text-base font-semibold text-slate-900">{{ $editing ? 'Update category details' : 'Add a category' }}</h2>
            <p class="mt-0.5 text-sm text-slate-500">Applicants pick from these on the application form.</p>
        </div>

        <div>
            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" required maxlength="255" placeholder="e.g. Mining and quarrying" autofocus class="field @error('name') border-red-300 @enderror">
            @error('name')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Description <span class="font-normal text-slate-400">(optional)</span></label>
            <textarea id="description" name="description" rows="4" maxlength="1000" class="field resize-y @error('description') border-red-300 @enderror">{{ old('description', $category->description) }}</textarea>
            @error('description')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl bg-slate-50 p-4">
            <span>
                <span class="block text-sm font-medium text-slate-800">Available on the application form</span>
                <span class="mt-0.5 block text-xs text-slate-500">Turn off to hide this category from new applications without deleting it.</span>
            </span>
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active)) class="peer sr-only">
            <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-600 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"></span>
        </label>

        <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-5">
            <a href="{{ $editing ? route('categories.show', $category) : route('categories.index') }}" class="rounded-full px-5 py-3 text-sm font-medium text-slate-500 transition hover:bg-slate-50 hover:text-slate-800">Cancel</a>
            <button type="submit" class="btn">{{ $editing ? 'Save changes' : 'Create category' }}</button>
        </div>
    </form>
</div>
@endsection