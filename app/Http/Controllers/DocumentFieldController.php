<?php

namespace App\Http\Controllers;

use App\Models\DocumentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DocumentFieldController extends Controller
{
    public function index()
    {
        $fields = DocumentType::query()
            ->withCount('documents')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('document-fields.index', compact('fields'));
    }

    public function create()
    {
        return view('document-fields.form', [
            'field' => new DocumentType(['is_required' => true, 'is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $field = DocumentType::create($data + [
            'slug' => $this->uniqueSlug($data['name']),
            // New fields go to the end of the form
            'sort_order' => (DocumentType::withTrashed()->max('sort_order') ?? 0) + 1,
        ]);

        return redirect()
            ->route('document-fields.show', $field)
            ->with('status', 'Document field created.');
    }

    public function show(DocumentType $documentField)
    {
        $documentField->load(['creator', 'updater'])->loadCount('documents');

        $recent = $documentField->documents()
            ->with('application.user')
            ->latest('id')
            ->limit(5)
            ->get();

        $order = DocumentType::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id);
        $position = $order->search((int) $documentField->id) + 1;
        $total = $order->count();

        return view('document-fields.show', compact('documentField', 'recent', 'position', 'total'));
    }

    public function edit(DocumentType $documentField)
    {
        return view('document-fields.form', ['field' => $documentField]);
    }

    public function update(Request $request, DocumentType $documentField): RedirectResponse
    {
        // The slug stays the same when a field is renamed
        $documentField->update($this->validated($request, $documentField));

        return redirect()
            ->route('document-fields.show', $documentField)
            ->with('status', 'Document field updated.');
    }

    /** Soft delete: applications that already uploaded this document keep their file. */
    public function destroy(DocumentType $documentField): RedirectResponse
    {
        $documentField->delete();

        return redirect()
            ->route('document-fields.index')
            ->with('status', 'Document field removed. Applications that already uploaded it keep their file.');
    }

    /** Moves a field one place up or down on the application form. */
    public function move(Request $request, DocumentType $documentField): RedirectResponse
    {
        $direction = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ])['direction'];

        $ids = DocumentType::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $index = array_search((int) $documentField->id, $ids, true);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index === false || ! isset($ids[$target])) {
            return back();
        }

        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

        // Renumber 1..n so positions never collide
        DB::transaction(function () use ($ids) {
            foreach ($ids as $position => $id) {
                DocumentType::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return back();
    }

    private function validated(Request $request, ?DocumentType $field = null): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('document_types', 'name')->whereNull('deleted_at')->ignore($field),
            ],
            'requirement_note' => ['nullable', 'string', 'max:255'],
        ], [
            'name.unique' => 'A document field with this name already exists.',
        ]);

        return [
            'name' => $data['name'],
            'requirement_note' => $data['requirement_note'] ?? null,
            'is_required' => $request->boolean('is_required'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /** Slugs are unique in the table, including removed fields. */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'document';
        $slug = $base;
        $suffix = 2;

        while (DocumentType::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}