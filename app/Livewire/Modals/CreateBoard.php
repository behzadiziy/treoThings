<?php

namespace App\Livewire\Modals;

use App\Enums\BoardTheme;
use App\Enums\BoardVisibility;
use App\Enums\WorkspaceRole;
use App\Livewire\Forms\CreateBoard as FormsCreateBoard;
use App\Models\Board;
use App\Models\Workspace;
use App\Services\BoardTemplateService;
use App\Services\TrelloExportImportService;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;
use LivewireUI\Modal\ModalComponent;

class CreateBoard extends ModalComponent
{
    use WithFileUploads;

    public FormsCreateBoard $createBoardForm;

    public string $mode = 'blank';

    public ?int $workspaceId = null;

    public string $selectedTemplate = 'starter:kanban-sprint';

    public $importFile = null;

    public static function modalMaxWidth(): string
    {
        return 'xl';
    }

    public function mount(?int $workspaceId = null): void
    {
        $this->workspaceId = $workspaceId;
    }

    public function createBoard(BoardTemplateService $templates, TrelloExportImportService $importer)
    {
        $user = auth()->user();

        if ($this->workspaceId !== null) {
            $workspace = Workspace::findOrFail($this->workspaceId);
            $role = $workspace->userRole($user);
            if (! in_array($role, [WorkspaceRole::ADMIN->value, WorkspaceRole::MEMBER->value], true)) {
                abort(403);
            }
        }

        if ($this->mode === 'import') {
            $this->validate([
                'importFile' => ['required', 'file', 'max:5120'],
            ]);

            $raw = file_get_contents($this->importFile->getRealPath());
            $decoded = json_decode((string) $raw, true);

            if (! is_array($decoded)) {
                $this->addError('importFile', 'Invalid JSON board export file.');

                return null;
            }

            $board = $importer->importTrelloJson($decoded, $user, $this->workspaceId);

            return redirect()->route('boards.show', $board);
        }

        if ($this->mode === 'template') {
            $this->validate([
                'createBoardForm.title' => ['nullable', 'string', 'max:255'],
                'selectedTemplate' => ['required', 'string'],
            ]);

            if (str_starts_with($this->selectedTemplate, 'board:')) {
                $templateId = (int) substr($this->selectedTemplate, 6);
                $templateBoard = Board::findOrFail($templateId);
                $this->authorize('show', $templateBoard);

                $title = trim($this->createBoardForm->title) ?: ($templateBoard->title . ' Copy');
                $board = $templates->cloneBoard($templateBoard, $user, $title, $this->workspaceId);
            } else {
                $slug = str_starts_with($this->selectedTemplate, 'starter:')
                    ? substr($this->selectedTemplate, 8)
                    : $this->selectedTemplate;

                $board = $templates->createFromStarter(
                    $slug,
                    $user,
                    trim($this->createBoardForm->title) ?: null,
                    $this->workspaceId,
                );
            }

            if ($this->workspaceId !== null) {
                $board->update(['visibility' => BoardVisibility::WORKSPACE->value]);
            }

            return redirect()->route('boards.show', $board);
        }

        $this->createBoardForm->validate();
        $this->validate([
            'createBoardForm.theme' => ['required', Rule::enum(BoardTheme::class)],
        ]);

        $board = $user->ownedBoards()->create([
            'title' => trim($this->createBoardForm->title),
            'description' => $this->createBoardForm->description ?: null,
            'theme' => $this->createBoardForm->theme,
            'workspace_id' => $this->workspaceId,
            'visibility' => $this->workspaceId !== null ? BoardVisibility::WORKSPACE->value : BoardVisibility::PRIVATE->value,
        ]);

        return redirect()->route('boards.show', $board);
    }

    public function render(BoardTemplateService $templates)
    {
        $user = auth()->user();
        $workspaces = Workspace::query()
            ->where('owner_id', $user->id)
            ->orWhereHas('users', fn ($q) => $q->where('users.id', $user->id)->whereIn('role', [WorkspaceRole::ADMIN->value, WorkspaceRole::MEMBER->value]))
            ->orderBy('name')
            ->get();

        $boardTemplates = $user->accessibleBoards()->where('is_template', true)->values();

        return view('livewire.modals.create-board', [
            'themes' => BoardTheme::cases(),
            'workspaces' => $workspaces,
            'starterTemplates' => $templates->starterTemplates(),
            'boardTemplates' => $boardTemplates,
        ]);
    }
}
