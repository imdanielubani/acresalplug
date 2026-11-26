<?php

namespace App\Http\Controllers;

use App\Models\EiaCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EiaCategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $categories = EiaCategory::query()
            ->withCount('applications')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $counts = [
            'all' => EiaCategory::count(),
            'active' => EiaCategory::where('is_active', true)->count(),
            'inactive' => EiaCategory::where('is_active', false)->count(),
        ];

        return view('categories.index', compact('categories', 'counts'));
    }

    public function create()
    {
        return view('categories.form', ['category' => new EiaCategory(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $category = EiaCategory::create($data);

        return redirect()
            ->route('categories.show', $category)
            ->with('status', 'Category created.');
    }

    public function show(EiaCategory $category)
    {
        $category->load(['creator', 'updater'])->loadCount('applications');

        $recent = $category->applications()
            ->with('user')
            ->latest('eia_applications.created_at')
            ->limit(5)
            ->get();

        return view('categories.show', compact('category', 'recent'));
    }

    public function edit(EiaCategory $category)
    {
        return view('categories.form', compact('category'));
    }

    public function update(Request $request, EiaCategory $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return redirect()
            ->route('categories.show', $category)
            ->with('status', 'Category updated.');
    }

    public function destroy(EiaCategory $category): RedirectResponse
    {
        $used = $category->applications()->count();

        if ($used > 0) {
            return back()->with(
                'error',
                "{$category->name} is used by {$used} ".($used === 1 ? 'application' : 'applications').' and cannot be deleted. Mark it inactive instead.'
            );
        }

        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('status', 'Category deleted.');
    }

    private function validated(Request $request, ?EiaCategory $category = null): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('eia_categories', 'name')->ignore($category),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'A category with this name already exists.',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}