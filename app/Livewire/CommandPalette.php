<?php

namespace App\Livewire;

use App\Models\AiSetting;
use App\Models\Card;
use App\Models\CardComment;
use App\Services\AI\WorkspaceAiService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Component;

class CommandPalette extends Component
{
    public bool $open = false;

    public string $query = '';

    public ?string $aiAnswer = null;

    public array $aiMatchedCardIds = [];

    public ?string $aiError = null;

    public function openPalette(): void
    {
        $this->open = true;
    }

    public function closePalette(): void
    {
        $this->open = false;
        $this->query = '';
        $this->aiAnswer = null;
        $this->aiMatchedCardIds = [];
        $this->aiError = null;
    }

    public function updatedQuery(): void
    {
        $this->aiAnswer = null;
        $this->aiMatchedCardIds = [];
        $this->aiError = null;
    }

    public function askAi(WorkspaceAiService $ai): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('ai.use'), 403);

        $question = trim($this->query);
        if ($question === '') {
            return;
        }

        $this->aiError = null;
        $this->aiAnswer = null;
        $this->aiMatchedCardIds = [];

        try {
            $result = $ai->askWorkspace($question, $user);
            $this->aiAnswer = $result['answer'];
            $this->aiMatchedCardIds = $result['matched_card_ids'];
        } catch (\RuntimeException $e) {
            $this->aiError = $e->getMessage();
        } catch (\Throwable $e) {
            Log::error('CommandPalette Ask AI failed', ['error' => $e->getMessage()]);
            $this->aiError = __('Could not get an AI answer right now.');
        }
    }

    public function render()
    {
        $boards = collect();
        $cards = collect();
        $comments = collect();

        $term = trim($this->query);
        if ($this->open && $term !== '' && auth()->check()) {
            $user = auth()->user();
            $accessibleBoards = $user->accessibleBoards();
            $accessibleBoardIds = $accessibleBoards->pluck('id')->all();
            $needle = mb_strtolower($term);

            $boards = $accessibleBoards
                ->filter(fn ($board) => Str::contains(
                    mb_strtolower($board->title . ' ' . ($board->description ?? '')),
                    $needle,
                ))
                ->take(5)
                ->values();

            if (! empty($accessibleBoardIds)) {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
                $like = '%' . $escaped . '%';

                $cards = Card::query()
                    ->whereNull('cards.archived_at')
                    ->whereHas('column', fn ($q) => $q->whereNull('columns.archived_at')->whereIn('board_id', $accessibleBoardIds))
                    ->where(fn ($q) => $q->where('title', 'ILIKE', $like)->orWhere('notes', 'ILIKE', $like))
                    ->with(['column.board'])
                    ->limit(8)
                    ->get();

                $comments = CardComment::query()
                    ->where('body', 'ILIKE', $like)
                    ->whereHas('card', fn ($cq) => $cq->whereNull('cards.archived_at')
                        ->whereHas('column', fn ($lq) => $lq->whereNull('columns.archived_at')->whereIn('board_id', $accessibleBoardIds)))
                    ->with(['card.column.board', 'user'])
                    ->limit(5)
                    ->get();
            }
        }

        $aiMatchedCards = ! empty($this->aiMatchedCardIds) && auth()->check()
            ? Card::query()->whereIn('id', $this->aiMatchedCardIds)->with('column.board')->get()
            : collect();

        return view('livewire.command-palette', [
            'boards' => $boards,
            'cards' => $cards,
            'comments' => $comments,
            'aiMatchedCards' => $aiMatchedCards,
            'canUseAi' => auth()->check() && auth()->user()->hasPermission('ai.use') && AiSetting::current()->is_enabled,
        ]);
    }
}
