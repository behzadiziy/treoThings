<?php

namespace App\Http\Controllers;

use App\Enums\BoardVisibility;
use App\Models\Board;
use Illuminate\View\View;

class PublicBoardController extends Controller
{
    public function show(string $token): View
    {
        $board = Board::query()
            ->where('visibility', BoardVisibility::PUBLIC->value)
            ->where('public_token', $token)
            ->firstOrFail();

        $columns = $board->columns()
            ->ordered()
            ->notArchive()
            ->with([
                'cards' => fn ($q) => $q->ordered()
                    ->notArchive()
                    ->with(['labels', 'subtasks', 'customFieldValues.field']),
            ])
            ->get();

        return view('boards.public', [
            'board' => $board,
            'columns' => $columns,
        ]);
    }
}
