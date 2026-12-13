<?php

namespace App\Livewire\Modals;

use App\Enums\CardPriority;
use App\Enums\CustomFieldType;
use App\Enums\LabelColor;
use App\Livewire\Forms\EditCard as FormsEditCard;
use App\Models\BoardActivity;
use App\Models\BoardAutomation;
use App\Models\Card;
use App\Models\Column;
use App\Models\CommentReaction;
use App\Models\User;
use App\Notifications\CardAssignedNotification;
use App\Notifications\CardCommentedNotification;
use App\Models\AiSetting;
use App\Services\AI\WorkspaceAiService;
use App\Services\AutomationEngine;
use App\Services\CardActionService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;
use LivewireUI\Modal\ModalComponent;

class EditCard extends ModalComponent
{
    use WithFileUploads;

    public Card $card;

    public FormsEditCard $editCardForm;

    public ?string $start_date = '';

    public string $cover_type = 'none';

    public ?string $cover_value = null;

    public string $cover_size = 'header';

    public bool $is_template = false;

    public bool $previewNotes = false;

    public string $newSubtaskTitle = '';

    public string $newChecklistTitle = '';

    public array $newChecklistItemTitles = [];

    public bool $hideCompleted = false;

    public string $newLabelName = '';

    public string $newLabelColor = 'indigo';

    public string $newCommentBody = '';

    public $uploadFile = null;

    public string $linkUrl = '';

    public string $linkName = '';

    public array $customFieldValues = [];

    public string $targetBoardId = '';

    public string $targetColumnId = '';

    public bool $copyKeepChecklists = true;

    public bool $copyKeepLabels = true;

    public bool $copyKeepAssignees = false;

    public string $activeTab = 'details';

    public bool $confirmingDelete = false;

    public ?array $aiCommentSummary = null;

    public ?string $aiSuggestionReason = null;

    public static function modalMaxWidth(): string
    {
        return '2xl';
    }

    public function mount(): void
    {
        $board = $this->card->column->board;
        $this->authorize('show', $board);

        $this->editCardForm->fill([
            'title' => $this->card->title,
            'notes' => $this->card->notes ?? '',
            'priority' => $this->card->priority ?? '',
            'due_date' => $this->card->due_date?->format('Y-m-d') ?? '',
            'is_done' => (bool) $this->card->is_done,
        ]);

        $this->start_date = $this->card->start_date?->format('Y-m-d') ?? '';
        $this->cover_type = $this->card->cover_type ?? 'none';
        $this->cover_value = $this->card->cover_value;
        $this->cover_size = $this->card->cover_size ?? 'header';
        $this->is_template = (bool) $this->card->is_template;

        foreach ($this->card->customFieldValues as $cfVal) {
            $this->customFieldValues[$cfVal->custom_field_id] = $cfVal->value;
        }

        $this->targetBoardId = (string) $board->id;
        $this->targetColumnId = (string) $this->card->column_id;
    }

    public function updatedTargetBoardId(): void
    {
        $targetBoard = auth()->user()->accessibleBoards()->firstWhere('id', (int) $this->targetBoardId);
        $firstCol = $targetBoard?->columns()->ordered()->notArchive()->first();
        $this->targetColumnId = $firstCol ? (string) $firstCol->id : '';
    }

    public function archiveCard(CardActionService $actions): void
    {
        $this->authorize('archiveCard', $this->card);

        $this->card->update(['archived_at' => now()]);

        BoardActivity::record(
            $this->card->column->board,
            $this->card,
            auth()->user(),
            'card_archived',
            auth()->user()->name . " archived card \"{$this->card->title}\"",
        );

        $actions->notifyWatchers(
            $this->card,
            auth()->user(),
            auth()->user()->name . " archived watched card \"{$this->card->title}\".",
        );

        $this->dispatch('column-' . $this->card->column->id . '-archived');
        $this->dispatch('card-updated');
        $this->dispatch('toast', message: __('Card archived.'), type: 'info');
        $this->dispatch('closeModal');
    }

    public function deleteCard(): void
    {
        $this->authorize('archiveCard', $this->card);

        $board = $this->card->column->board;
        $columnId = $this->card->column_id;
        $title = $this->card->title;

        foreach ($this->card->attachments as $att) {
            if ($att->type === 'file' && filled($att->path)) {
                Storage::disk('local')->delete($att->path);
            }
        }

        $this->card->delete();

        BoardActivity::record(
            $board,
            null,
            auth()->user(),
            'card_deleted',
            auth()->user()->name . " deleted card \"{$title}\"",
        );

        $this->dispatch('column-' . $columnId . '-archived');
        $this->dispatch('card-updated');
        $this->dispatch('toast', message: __('Card deleted.'), type: 'info');
        $this->dispatch('closeModal');
    }

    public function updateCard(AutomationEngine $automations, CardActionService $actions): void
    {
        $this->authorize('updateCard', $this->card);

        $this->editCardForm->priority = $this->editCardForm->priority ?: null;
        $this->editCardForm->due_date = $this->editCardForm->due_date ?: null;
        $this->start_date = $this->start_date ?: null;

        $this->editCardForm->validate();
        $this->validate([
            'editCardForm.priority' => ['nullable', Rule::enum(CardPriority::class)],
            'start_date' => ['nullable', 'date'],
        ]);

        $wasDone = (bool) $this->card->is_done;

        $this->card->update([
            'title' => trim($this->editCardForm->title),
            'notes' => $this->editCardForm->notes,
            'priority' => $this->editCardForm->priority,
            'start_date' => $this->start_date,
            'due_date' => $this->editCardForm->due_date,
            'is_done' => $this->editCardForm->is_done,
        ]);

        $board = $this->card->column->board;
        BoardActivity::record(
            $board,
            $this->card,
            auth()->user(),
            'card_updated',
            auth()->user()->name . " updated card \"{$this->card->title}\"",
        );

        $actions->notifyWatchers(
            $this->card,
            auth()->user(),
            auth()->user()->name . " updated watched card \"{$this->card->title}\".",
        );

        if (! $wasDone && $this->card->is_done) {
            $automations->handle('card_marked_done', $board, $this->card, auth()->user());
        }

        $this->dispatch('card-' . $this->card->id . '-updated');
        $this->dispatch('card-updated');
        $this->dispatch('toast', message: __('Card updated.'));
        $this->dispatch('closeModal');
    }

    public function toggleWatch(): void
    {
        $board = $this->card->column->board;
        $this->authorize('show', $board);

        $result = $this->card->watchers()->toggle(auth()->id());
        $watching = ! empty($result['attached']);
        $this->dispatch('card-updated');
        $this->dispatch('toast', message: $watching ? __('Watching this card.') : __('Stopped watching card.'), type: 'info');
    }

    public function toggleTemplate(): void
    {
        $this->authorize('updateCard', $this->card);

        $this->is_template = ! $this->is_template;
        $this->card->update(['is_template' => $this->is_template]);
        $this->dispatch('card-updated');
        $this->dispatch('toast', message: $this->is_template ? __('Saved as card template.') : __('Removed template flag.'), type: 'info');
    }

    public function setCover(string $type, ?string $value = null, ?string $size = null): void
    {
        $this->authorize('updateCard', $this->card);

        $allowedTypes = ['none', 'color', 'image'];
        if (! in_array($type, $allowedTypes, true)) {
            return;
        }

        $nextSize = in_array($size, ['header', 'full'], true) ? $size : $this->cover_size;
        $nextValue = $type === 'none' ? null : $value;

        if ($type === 'color' && LabelColor::tryFrom((string) $nextValue) === null) {
            return;
        }

        $this->cover_type = $type;
        $this->cover_value = $nextValue;
        $this->cover_size = $nextSize;

        $this->card->update([
            'cover_type' => $type,
            'cover_value' => $nextValue,
            'cover_size' => $nextSize,
        ]);

        BoardActivity::record(
            $this->card->column->board,
            $this->card,
            auth()->user(),
            'card_cover_updated',
            auth()->user()->name . " updated cover on \"{$this->card->title}\"",
        );

        $this->dispatch('card-updated');
    }

    public function addChecklist(): void
    {
        $this->authorize('updateCard', $this->card);

        $this->validate([
            'newChecklistTitle' => ['required', 'string', 'max:120'],
        ]);

        $checklist = $this->card->checklists()->create([
            'title' => trim($this->newChecklistTitle),
        ]);

        $this->reset(['newChecklistTitle']);

        BoardActivity::record(
            $this->card->column->board,
            $this->card,
            auth()->user(),
            'checklist_added',
            auth()->user()->name . " added checklist \"{$checklist->title}\" on \"{$this->card->title}\"",
        );

        $this->dispatch('card-updated');
    }

    public function deleteChecklist(int $checklistId): void
    {
        $this->authorize('updateCard', $this->card);

        $checklist = $this->card->checklists()->findOrFail($checklistId);
        $title = $checklist->title;
        $checklist->delete();

        BoardActivity::record(
            $this->card->column->board,
            $this->card,
            auth()->user(),
            'checklist_deleted',
            auth()->user()->name . " deleted checklist \"{$title}\"",
        );

        $this->dispatch('card-updated');
    }

    public function addSubtask(?int $checklistId = null): void
    {
        $this->authorize('updateCard', $this->card);

        if ($checklistId === null) {
            $this->validate([
                'newSubtaskTitle' => ['required', 'string', 'max:255'],
            ]);
            $title = trim($this->newSubtaskTitle);
            $checklist = $this->card->checklists()->first()
                ?? $this->card->checklists()->create(['title' => 'Checklist']);
            $this->reset(['newSubtaskTitle']);
        } else {
            $checklist = $this->card->checklists()->findOrFail($checklistId);
            $this->validate([
                "newChecklistItemTitles.{$checklistId}" => ['required', 'string', 'max:255'],
            ]);
            $title = trim($this->newChecklistItemTitles[$checklistId]);
            $this->newChecklistItemTitles[$checklistId] = '';
        }

        $subtask = $this->card->subtasks()->create([
            'checklist_id' => $checklist->id,
            'title' => $title,
        ]);

        BoardActivity::record(
            $this->card->column->board,
            $this->card,
            auth()->user(),
            'subtask_added',
            auth()->user()->name . " added checklist item \"{$subtask->title}\" to \"{$this->card->title}\"",
        );

        $this->dispatch('card-updated');
    }

    public function toggleSubtask(int $subtaskId, AutomationEngine $automations): void
    {
        $this->authorize('updateCard', $this->card);

        $subtask = $this->card->subtasks()->findOrFail($subtaskId);
        $subtask->update([
            'is_completed' => ! $subtask->is_completed,
        ]);

        $board = $this->card->column->board;

        BoardActivity::record(
            $board,
            $this->card,
            auth()->user(),
            'subtask_toggled',
            auth()->user()->name . ($subtask->is_completed ? ' completed' : ' reopened') . " item \"{$subtask->title}\"",
        );

        if ($subtask->is_completed) {
            $automations->handle('all_checklists_completed', $board, $this->card, auth()->user());
        }

        $this->dispatch('card-updated');
    }

    public function deleteSubtask(int $subtaskId): void
    {
        $this->authorize('updateCard', $this->card);

        $this->card->subtasks()->whereKey($subtaskId)->delete();

        BoardActivity::record(
            $this->card->column->board,
            $this->card,
            auth()->user(),
            'subtask_deleted',
            auth()->user()->name . " removed a checklist item on \"{$this->card->title}\"",
        );

        $this->dispatch('card-updated');
    }

    public function convertSubtaskToCard(int $subtaskId, CardActionService $actions): void
    {
        $this->authorize('updateCard', $this->card);

        $subtask = $this->card->subtasks()->findOrFail($subtaskId);
        $actions->convertSubtaskToCard($subtask, auth()->user());

        $this->dispatch('card-updated');
        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Checklist item converted to card.'));
    }

    public function uploadAttachment(): void
    {
        $this->authorize('updateCard', $this->card);

        $this->validate([
            'uploadFile' => ['required', 'file', 'max:10240'],
        ]);

        $board = $this->card->column->board;
        $storedPath = $this->uploadFile->store("attachments/board-{$board->id}", 'local');

        $attachment = $this->card->attachments()->create([
            'user_id' => auth()->id(),
            'type' => 'file',
            'name' => $this->uploadFile->getClientOriginalName(),
            'path' => $storedPath,
            'mime_type' => $this->uploadFile->getMimeType(),
            'size' => $this->uploadFile->getSize(),
        ]);

        $this->reset(['uploadFile']);

        BoardActivity::record(
            $board,
            $this->card,
            auth()->user(),
            'attachment_added',
            auth()->user()->name . " attached \"{$attachment->name}\" to \"{$this->card->title}\"",
        );

        $this->dispatch('card-updated');
        $this->dispatch('toast', message: __('File attached.'));
    }

    public function addLinkAttachment(): void
    {
        $this->authorize('updateCard', $this->card);

        $this->validate([
            'linkUrl' => ['required', 'url', 'max:1000'],
            'linkName' => ['nullable', 'string', 'max:255'],
        ]);

        $name = trim($this->linkName) !== ''
            ? trim($this->linkName)
            : (parse_url($this->linkUrl, PHP_URL_HOST) ?: $this->linkUrl);

        $attachment = $this->card->attachments()->create([
            'user_id' => auth()->id(),
            'type' => 'link',
            'name' => $name,
            'url' => $this->linkUrl,
        ]);

        $this->reset(['linkUrl', 'linkName']);

        BoardActivity::record(
            $this->card->column->board,
            $this->card,
            auth()->user(),
            'attachment_added',
            auth()->user()->name . " linked \"{$attachment->name}\" to \"{$this->card->title}\"",
        );

        $this->dispatch('card-updated');
        $this->dispatch('toast', message: __('Link attached.'));
    }

    public function deleteAttachment(int $attachmentId): void
    {
        $this->authorize('updateCard', $this->card);

        $attachment = $this->card->attachments()->findOrFail($attachmentId);

        if ($attachment->type === 'file' && filled($attachment->path)) {
            Storage::disk('local')->delete($attachment->path);
        }

        if ($this->card->cover_type === 'image' && (int) $this->card->cover_value === $attachment->id) {
            $this->cover_type = 'none';
            $this->cover_value = null;
            $this->card->update(['cover_type' => 'none', 'cover_value' => null]);
        }

        $name = $attachment->name;
        $attachment->delete();

        BoardActivity::record(
            $this->card->column->board,
            $this->card,
            auth()->user(),
            'attachment_deleted',
            auth()->user()->name . " removed attachment \"{$name}\"",
        );

        $this->dispatch('card-updated');
        $this->dispatch('toast', message: __('Attachment removed.'), type: 'info');
    }

    public function makeAttachmentCover(int $attachmentId): void
    {
        $this->authorize('updateCard', $this->card);

        $attachment = $this->card->attachments()->findOrFail($attachmentId);
        if (! $attachment->isImage()) {
            return;
        }

        $this->setCover('image', (string) $attachment->id, $this->cover_size);
    }

    public function toggleAssignee(int $userId): void
    {
        $this->authorize('updateCard', $this->card);

        $board = $this->card->column->board;
        $member = $board->members()->firstWhere('id', $userId);
        if (! $member) {
            abort(403);
        }

        $result = $this->card->assignees()->toggle($member->id);
        $attached = ! empty($result['attached']);
        $actor = auth()->user();

        if ($attached && $member->id !== $actor->id) {
            $member->notify(new CardAssignedNotification($board, $this->card, $actor));
        }

        BoardActivity::record(
            $board,
            $this->card,
            $actor,
            $attached ? 'card_assigned' : 'card_unassigned',
            $actor->name . ($attached ? " assigned {$member->name} to" : " unassigned {$member->name} from") . " \"{$this->card->title}\"",
        );

        $this->dispatch('card-updated');
    }

    public function addComment(CardActionService $actions): void
    {
        $board = $this->card->column->board;
        $this->authorize('show', $board);

        $this->validate([
            'newCommentBody' => ['required', 'string', 'max:2000'],
        ]);

        $actor = auth()->user();
        $comment = $this->card->comments()->create([
            'user_id' => $actor->id,
            'body' => trim($this->newCommentBody),
        ]);

        BoardActivity::record(
            $board,
            $this->card,
            $actor,
            'comment_added',
            "{$actor->name} commented on \"{$this->card->title}\"",
        );

        $actions->notifyWatchers(
            $this->card,
            $actor,
            "{$actor->name} commented on watched card \"{$this->card->title}\".",
        );

        $bodyLower = mb_strtolower($comment->body);
        $mentionedIds = [];
        foreach ($board->members() as $member) {
            $needles = array_filter([
                '@' . mb_strtolower($member->name),
                '@' . mb_strtolower(strtok($member->name, ' ') ?: ''),
                '@' . mb_strtolower($member->email),
            ], fn (string $needle) => $needle !== '@');

            if (Str::contains($bodyLower, $needles)) {
                $mentionedIds[] = $member->id;
            }
        }

        $recipientIds = collect($mentionedIds)
            ->merge($this->card->assignees()->pluck('users.id'))
            ->push($this->card->owner_id)
            ->unique()
            ->reject(fn ($id) => (int) $id === $actor->id)
            ->values();

        if ($recipientIds->isNotEmpty()) {
            foreach (User::whereIn('id', $recipientIds)->get() as $recipient) {
                $isMention = in_array($recipient->id, $mentionedIds, true);
                $recipient->notify(new CardCommentedNotification($board, $this->card, $actor, $isMention));
            }
        }

        $this->reset(['newCommentBody']);
        $this->activeTab = 'comments';
        $this->dispatch('card-updated');
        $this->dispatch('toast', message: __('Comment posted.'));
    }

    public function toggleReaction(int $commentId, string $emoji): void
    {
        $board = $this->card->column->board;
        $this->authorize('show', $board);

        $allowed = ['👍', '🎉', '❤️', '👀', '🚀'];
        if (! in_array($emoji, $allowed, true)) {
            return;
        }

        $comment = $this->card->comments()->findOrFail($commentId);
        $existing = CommentReaction::query()
            ->where('card_comment_id', $comment->id)
            ->where('user_id', auth()->id())
            ->where('emoji', $emoji)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            $comment->reactions()->create([
                'user_id' => auth()->id(),
                'emoji' => $emoji,
            ]);
        }

        $this->dispatch('card-updated');
    }

    public function deleteComment(int $commentId): void
    {
        $comment = $this->card->comments()->findOrFail($commentId);
        $board = $this->card->column->board;

        if ($comment->user_id !== auth()->id() && $board->owner_id !== auth()->id()) {
            abort(403);
        }

        $comment->delete();

        BoardActivity::record(
            $board,
            $this->card,
            auth()->user(),
            'comment_deleted',
            auth()->user()->name . " deleted a comment on \"{$this->card->title}\"",
        );

        $this->dispatch('card-updated');
        $this->dispatch('toast', message: __('Comment deleted.'), type: 'info');
    }

    public function toggleLabel(int $labelId, AutomationEngine $automations): void
    {
        $this->authorize('updateCard', $this->card);

        $board = $this->card->column->board;
        $label = $board->labels()->findOrFail($labelId);
        $result = $this->card->labels()->toggle($label->id);

        BoardActivity::record(
            $board,
            $this->card,
            auth()->user(),
            'card_label_toggled',
            auth()->user()->name . " updated labels on \"{$this->card->title}\"",
        );

        if (! empty($result['attached'])) {
            $automations->handle('label_added', $board, $this->card, auth()->user(), ['label_id' => $label->id]);
        }

        $this->dispatch('card-updated');
    }

    public function createLabel(AutomationEngine $automations): void
    {
        $board = $this->card->column->board;
        $this->authorize('manageLabels', $board);

        $this->validate([
            'newLabelName' => ['required', 'string', 'max:50'],
            'newLabelColor' => ['required', Rule::enum(LabelColor::class)],
        ]);

        $label = $board->labels()->firstOrCreate(
            ['name' => trim($this->newLabelName)],
            ['color' => $this->newLabelColor],
        );

        $this->card->labels()->syncWithoutDetaching([$label->id]);
        $this->reset(['newLabelName']);
        $this->newLabelColor = LabelColor::INDIGO->value;

        BoardActivity::record(
            $board,
            $this->card,
            auth()->user(),
            'label_created',
            auth()->user()->name . " added label \"{$label->name}\" to \"{$this->card->title}\"",
        );

        $automations->handle('label_added', $board, $this->card, auth()->user(), ['label_id' => $label->id]);

        $this->dispatch('labels-updated');
        $this->dispatch('card-updated');
        $this->dispatch('toast', message: __('Label added.'));
    }

    public function saveCustomField(int $fieldId, $value = null): void
    {
        $this->authorize('updateCard', $this->card);

        $field = $this->card->column->board->customFields()->findOrFail($fieldId);
        $rawValue = $value ?? ($this->customFieldValues[$fieldId] ?? null);

        if ($field->type === CustomFieldType::CHECKBOX->value) {
            $normalized = filter_var($rawValue, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        } else {
            $normalized = filled($rawValue) ? (string) $rawValue : null;
        }

        $this->customFieldValues[$fieldId] = $normalized;

        if ($normalized === null) {
            $this->card->customFieldValues()->where('custom_field_id', $field->id)->delete();
        } else {
            $this->card->customFieldValues()->updateOrCreate(
                ['custom_field_id' => $field->id],
                ['value' => $normalized],
            );
        }

        $this->dispatch('card-updated');
    }

    public function runCardButton(int $automationId, AutomationEngine $automations): void
    {
        $this->authorize('updateCard', $this->card);

        $rule = $this->card->column->board->automations()
            ->where('is_card_button', true)
            ->findOrFail($automationId);

        $automations->runCardButton($rule, $this->card, auth()->user());
        $this->card->refresh();

        $this->editCardForm->fill([
            'title' => $this->card->title,
            'notes' => $this->card->notes ?? '',
            'priority' => $this->card->priority ?? '',
            'due_date' => $this->card->due_date?->format('Y-m-d') ?? '',
            'is_done' => (bool) $this->card->is_done,
        ]);

        $this->dispatch('card-updated');
        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Ran button: :name', ['name' => $rule->name]));
    }

    public function copyCardToTarget(CardActionService $actions): void
    {
        $this->authorize('show', $this->card->column->board);

        $targetColumn = Column::with('board')->notArchive()->findOrFail((int) $this->targetColumnId);
        $this->authorize('createCard', $targetColumn);

        $actions->copyCard($this->card, $targetColumn, auth()->user(), [
            'checklists' => $this->copyKeepChecklists,
            'labels' => $this->copyKeepLabels,
            'assignees' => $this->copyKeepAssignees,
        ]);

        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Card copied to :board → :column', ['board' => $targetColumn->board->title, 'column' => $targetColumn->title]));
    }

    public function moveCardToTarget(CardActionService $actions): void
    {
        $this->authorize('updateCard', $this->card);

        $targetColumn = Column::with('board')->notArchive()->findOrFail((int) $this->targetColumnId);
        $this->authorize('createCard', $targetColumn);

        $actions->moveCardToColumn($this->card, $targetColumn, auth()->user());

        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Card moved to :board → :column', ['board' => $targetColumn->board->title, 'column' => $targetColumn->title]));
        $this->dispatch('closeModal');
    }

    public function aiExpandCard(WorkspaceAiService $ai): void
    {
        $this->authorize('updateCard', $this->card);
        $actor = auth()->user();
        abort_unless($actor->hasPermission('ai.use'), 403);

        try {
            $result = $ai->expandCard($this->card, $actor);

            if ($result['notes'] !== '') {
                $this->card->update(['notes' => $result['notes']]);
                $this->editCardForm->notes = $result['notes'];
            }

            foreach ($result['checklists'] as $clSpec) {
                $checklist = $this->card->checklists()->create(['title' => $clSpec['title']]);
                foreach ($clSpec['items'] as $itemTitle) {
                    $this->card->subtasks()->create([
                        'checklist_id' => $checklist->id,
                        'title' => $itemTitle,
                        'is_done' => false,
                    ]);
                }
            }

            BoardActivity::record(
                $this->card->column->board,
                $this->card,
                $actor,
                'card_ai_expanded',
                "{$actor->name} expanded \"{$this->card->title}\" with AI",
            );

            $this->dispatch('card-updated');
            $this->dispatch('board-updated');
            $this->dispatch('toast', message: __('Card notes and checklists expanded with AI.'));
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        } catch (\Throwable $e) {
            Log::error('Card AI expand failed', ['error' => $e->getMessage()]);
            $this->dispatch('toast', message: __('AI request failed. Please check AI settings.'), type: 'error');
        }
    }

    public function aiImproveNotes(WorkspaceAiService $ai): void
    {
        $this->authorize('updateCard', $this->card);
        $actor = auth()->user();
        abort_unless($actor->hasPermission('ai.use'), 403);

        try {
            $improved = $ai->improveCardNotes($this->card, $actor);
            if ($improved !== '') {
                $this->card->update(['notes' => $improved]);
                $this->editCardForm->notes = $improved;
                $this->dispatch('card-updated');
                $this->dispatch('toast', message: __('Notes rewritten with AI.'));
            }
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        } catch (\Throwable $e) {
            Log::error('Card AI improve notes failed', ['error' => $e->getMessage()]);
            $this->dispatch('toast', message: __('AI request failed. Please check AI settings.'), type: 'error');
        }
    }

    public function aiSuggestMetadata(WorkspaceAiService $ai, AutomationEngine $automations): void
    {
        $this->authorize('updateCard', $this->card);
        $actor = auth()->user();
        abort_unless($actor->hasPermission('ai.use'), 403);

        try {
            $board = $this->card->column->board;
            $suggestion = $ai->suggestCardMetadata($this->card, $actor);

            $updates = [];
            if ($suggestion['priority'] !== null) {
                $updates['priority'] = $suggestion['priority'];
                $this->editCardForm->priority = $suggestion['priority'];
            }
            if ($suggestion['due_date'] !== null) {
                $updates['due_date'] = $suggestion['due_date'];
                $this->editCardForm->due_date = $suggestion['due_date'];
            }
            if (! empty($updates)) {
                $this->card->update($updates);
            }

            if (! empty($suggestion['assignee_ids'])) {
                $res = $this->card->assignees()->syncWithoutDetaching($suggestion['assignee_ids']);
                foreach ($res['attached'] ?? [] as $uid) {
                    $member = User::find($uid);
                    if ($member && $member->id !== $actor->id) {
                        $member->notify(new CardAssignedNotification($board, $this->card, $actor));
                    }
                }
            }

            if (! empty($suggestion['label_ids'])) {
                $res = $this->card->labels()->syncWithoutDetaching($suggestion['label_ids']);
                foreach ($res['attached'] ?? [] as $lid) {
                    $automations->handle('label_added', $board, $this->card, $actor, ['label_id' => $lid]);
                }
            }

            $this->aiSuggestionReason = $suggestion['reason'] ?: null;
            $this->dispatch('card-updated');
            $this->dispatch('board-updated');
            $this->dispatch('toast', message: __('Applied AI priority, deadline, and teammate suggestions.'));
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        } catch (\Throwable $e) {
            Log::error('Card AI suggest metadata failed', ['error' => $e->getMessage()]);
            $this->dispatch('toast', message: __('AI request failed. Please check AI settings.'), type: 'error');
        }
    }

    public function aiSummarizeComments(WorkspaceAiService $ai): void
    {
        $this->authorize('show', $this->card->column->board);
        $actor = auth()->user();
        abort_unless($actor->hasPermission('ai.use'), 403);

        try {
            $this->aiCommentSummary = $ai->summarizeCardComments($this->card, $actor);
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        } catch (\Throwable $e) {
            Log::error('Card AI summarize comments failed', ['error' => $e->getMessage()]);
            $this->dispatch('toast', message: __('AI request failed. Please check AI settings.'), type: 'error');
        }
    }

    public function render()
    {
        $this->card->load([
            'labels',
            'checklists.items',
            'subtasks',
            'attachments',
            'assignees',
            'watchers',
            'comments.user',
            'comments.reactions',
            'customFieldValues',
            'column.board.labels',
            'column.board.customFields',
            'column.board.automations',
            'column.board.user',
            'column.board.users',
            'user',
        ]);

        $board = $this->card->column->board;
        $user = auth()->user();
        $canEdit = $user->can('updateCard', $this->card);
        $this->card->notes = $this->editCardForm->notes;

        $accessibleBoards = $user->accessibleBoards()
            ->filter(fn ($b) => $user->can('createColumn', $b))
            ->values();

        $selectedTargetBoard = $accessibleBoards->firstWhere('id', (int) $this->targetBoardId) ?? $board;
        $targetColumns = $selectedTargetBoard->columns()->ordered()->notArchive()->get();

        // Ensure legacy orphan subtasks show even if no checklist record existed
        $orphanItems = $this->card->subtasks->whereNull('checklist_id')->values();

        return view('livewire.modals.edit-card', [
            'canEdit' => $canEdit,
            'canUseAi' => $user->hasPermission('ai.use') && AiSetting::current()->is_enabled,
            'board' => $board,
            'boardLabels' => $board->labels,
            'boardMembers' => $board->members(),
            'customFields' => $board->customFields,
            'cardButtons' => $board->automations->where('is_card_button', true)->where('is_active', true)->values(),
            'assignedUserIds' => $this->card->assignees->pluck('id')->all(),
            'attachedLabelIds' => $this->card->labels->pluck('id')->all(),
            'isWatching' => $this->card->watchers->contains('id', $user->id),
            'checklists' => $this->card->checklists,
            'orphanItems' => $orphanItems,
            'attachments' => $this->card->attachments,
            'comments' => $this->card->comments,
            'activities' => $this->card->activities()->with('user')->limit(20)->get(),
            'priorities' => CardPriority::cases(),
            'labelColors' => LabelColor::cases(),
            'accessibleBoards' => $accessibleBoards,
            'targetColumns' => $targetColumns,
            'renderedNotes' => $this->card->renderedNotes(),
        ]);
    }
}
