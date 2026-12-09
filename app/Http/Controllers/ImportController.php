<?php

namespace App\Http\Controllers;

use App\Services\Import\ImportService;
use App\Services\Import\InvalidJiraFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    public function preview(Request $request, ImportService $import): JsonResponse
    {
        $maxKb = (int) config('demandas.import.max_kb', 5120);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', "max:$maxKb"],
        ], [
            'file.required' => 'Selecione um arquivo CSV.',
            'file.mimes' => 'Envie um arquivo .csv exportado do Jira.',
            'file.max' => "O arquivo é grande demais (máximo de {$maxKb} KB).",
            'file.uploaded' => 'Não foi possível enviar o arquivo. Verifique o tamanho e tente novamente.',
        ]);

        $file = $request->file('file');
        if ($file->getSize() === 0) {
            return response()->json(['message' => 'O arquivo está vazio.', 'errors' => ['file' => ['O arquivo está vazio.']]], 422);
        }

        try {
            return response()->json($import->preview($file));
        } catch (InvalidJiraFile $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => ['file' => [$e->getMessage()]]], 422);
        }
    }

    public function commit(Request $request, ImportService $import): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'duplicate_mode' => ['required', 'in:first,all'],
            'overrides' => ['nullable', 'array'],
            'overrides.*' => ['boolean'],
        ]);

        try {
            $result = $import->commit($data['token'], $data['duplicate_mode'], $data['overrides'] ?? [], $request->user());
        } catch (InvalidJiraFile $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'imported' => $result['imported'],
            'skipped' => $result['skipped'],
            'batch' => ['id' => $result['batch']->id, 'file_name' => $result['batch']->file_name],
        ], 201);
    }
}
