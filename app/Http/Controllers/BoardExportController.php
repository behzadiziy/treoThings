<?php

namespace App\Http\Controllers;

use App\Models\Board;
use App\Services\TrelloExportImportService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class BoardExportController extends Controller
{
    public function json(Board $board, TrelloExportImportService $exporter)
    {
        Gate::authorize('show', $board);

        $data = $exporter->exportJson($board);
        $filename = (Str::slug($board->title) ?: 'board') . '.json';

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function csv(Board $board, TrelloExportImportService $exporter)
    {
        Gate::authorize('show', $board);

        $csv = $exporter->exportCsv($board);
        $filename = (Str::slug($board->title) ?: 'board') . '.csv';

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
