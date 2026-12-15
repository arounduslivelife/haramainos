<?php

namespace App\Http\Controllers;

use App\Models\DocumentType;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentTypeController extends Controller
{
    public function index(): View
    {
        $documentTypes = DocumentType::orderBy('name')->get();

        return view('master.document-types.index', compact('documentTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'is_required' => ['nullable', 'boolean'],
        ]);

        $doc = DocumentType::create([
            'name' => $validated['name'],
            'is_required' => $request->boolean('is_required', true),
            'is_active' => true,
        ]);

        ActivityLogger::log(
            action: 'create',
            module: 'document_types',
            description: "Menambah master dokumen persyaratan: {$doc->name}.",
            subject: $doc,
            newValues: $doc->toArray()
        );

        return redirect()->route('document-types.index')->with('success', "Dokumen {$doc->name} berhasil ditambahkan.");
    }

    public function update(Request $request, DocumentType $documentType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'is_required' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $documentType->toArray();

        $documentType->update([
            'name' => $validated['name'],
            'is_required' => $request->boolean('is_required', false),
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLogger::log(
            action: 'update',
            module: 'document_types',
            description: "Memperbarui master dokumen persyaratan: {$documentType->name}.",
            subject: $documentType,
            oldValues: $old,
            newValues: $documentType->toArray()
        );

        return redirect()->route('document-types.index')->with('success', "Dokumen {$documentType->name} berhasil diperbarui.");
    }
}

