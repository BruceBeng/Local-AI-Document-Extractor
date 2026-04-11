<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Jobs\ProcessDocumentJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends Controller
{
    /**
     * List all documents and their status.
     */
    public function index()
    {
        $documents = Document::with('extraction')->orderBy('created_at', 'desc')->get();
        return response()->json($documents);
    }

    /**
     * Upload a document and trigger processing.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:pdf,docx,doc,xlsx,xls,csv,txt,png,jpg,jpeg|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $file = $request->file('file');
        $filename = $file->getClientOriginalName();
        $path = $file->store('documents');

        $document = Document::create([
            'filename' => $filename,
            'file_path' => $path,
            'status' => 'uploaded',
            'extraction_schema' => $request->extraction_schema,
            'extraction_rules' => $request->extraction_rules,
        ]);

        // Dispatch the background job
        ProcessDocumentJob::dispatch($document);

        return response()->json([
            'message' => 'File uploaded and processing started.',
            'document_id' => $document->id,
            'status' => $document->status
        ], Response::HTTP_CREATED);
    }

    /**
     * View document details and extraction results.
     */
    public function show($id)
    {
        $document = Document::with('extraction')->find($id);

        if (!$document) {
            return response()->json(['message' => 'Document not found'], Response::HTTP_NOT_FOUND);
        }

        return response()->json($document);
    }

    /**
     * Trigger or re-trigger document processing.
     */
    public function process($id)
    {
        $document = Document::find($id);

        if (!$document) {
            return response()->json(['message' => 'Document not found'], Response::HTTP_NOT_FOUND);
        }

        // Cleanup old extraction before redoing
        if ($document->extraction) {
            $document->extraction->delete();
        }

        $document->update(['status' => 'uploaded', 'progress' => 0, 'error_message' => null]);
        ProcessDocumentJob::dispatch($document);

        return response()->json(['message' => 'Document reprocessing triggered.']);
    }

    /**
     * Delete a document and its files.
     */
    public function destroy($id)
    {
        $document = Document::find($id);

        if (!$document) {
            return response()->json(['message' => 'Document not found'], Response::HTTP_NOT_FOUND);
        }

        // Delete the file
        if (Storage::exists($document->file_path)) {
            Storage::delete($document->file_path);
        }

        $document->delete();

        return response()->json(['message' => 'Document deleted successfully.']);
    }

    /**
     * Export extracted data as JSON.
     */
    public function export($id)
    {
        $document = Document::with('extraction')->find($id);

        if (!$document || !$document->extraction) {
            return response()->json(['message' => 'Extraction not found'], Response::HTTP_NOT_FOUND);
        }

        $content = json_encode($document->extraction->extracted_json, JSON_PRETTY_PRINT);
        $filename = pathinfo($document->filename, PATHINFO_FILENAME) . '_extraction.json';

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }
}
