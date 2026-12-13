<?php

namespace App\Livewire\Modals;

use App\Enums\BoardTheme;
use App\Enums\BoardVisibility;
use App\Enums\CustomFieldType;
use App\Enums\LabelColor;
use App\Enums\WorkspaceRole;
use App\Models\AiSetting;
use App\Models\Board;
use App\Models\BoardActivity;
use App\Models\Workspace;
use App\Services\AI\WorkspaceAiService;
use App\Services\AutomationEngine;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;

class BoardSettings extends ModalComponent
{
    public Board $board;

    public string $activeTab = 'general';

    public string $title = '';

    public ?string $description = '';

    public string $theme = 'slate';

    public ?int $workspaceId = null;

    public string $visibility = 'private';

    public bool $is_template = false;

    public bool $confirmingDelete = false;

    public string $newLabelName = '';

    public string $newLabelColor = 'indigo';

    public string $newFieldName = '';

    public string $newFieldType = 'text';

    public string $newFieldOptions = '';

    public bool $newFieldShowOnCard = true;

    public string $newRuleName = '';

    public string $newRuleTriggerType = 'card_moved_to_column';

    public string $newRuleTriggerColumnId = '';

    public string $newRuleTriggerLabelId = '';

    public string $newRuleActionType = 'mark_done';

    public string $newRuleActionColumnId = '';

    public string $newRuleActionPriority = 'high';

    public string $newRuleActionLabelId = '';

    public string $newRuleActionUserId = '';

    public string $newRuleActionComment = '';

    public bool $newRuleIsCardButton = false;

    public string $aiRulePrompt = '';

    public static function modalMaxWidth(): string
    {
        return '2xl';
    }

    public function mount(Board $board): void
    {
        $this->authorize('update', $board);

        $this->board = $board;
        $this->title = $board->title;
        $this->description = $board->description ?? '';
        $this->theme = $board->theme ?? BoardTheme::SLATE->value;
        $this->workspaceId = $board->workspace_id;
        $this->visibility = $board->visibility ?? BoardVisibility::PRIVATE->value;
        $this->is_template = (bool) $board->is_template;
    }

    public function saveBoard(): void
    {
        $this->authorize('update', $this->board);

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'theme' => ['required', Rule::enum(BoardTheme::class)],
            'visibility' => ['required', Rule::enum(BoardVisibility::class)],
            'is_template' => ['boolean'],
        ]);

        if ($this->workspaceId !== null) {
            $ws = Workspace::findOrFail($this->workspaceId);
            $role = $ws->userRole(auth()->user());
            if (! in_array($role, [WorkspaceRole::ADMIN->value, WorkspaceRole::MEMBER->value], true)) {
                abort(403);
            }
        }

        $publicToken = $this->board->public_token;
        if ($this->visibility === BoardVisibility::PUBLIC->value && blank($publicToken)) {
            $publicToken = Str::random(32);
        }

        $this->board->update([
            'title' => trim($this->title),
            'description' => $this->description ?: null,
            'theme' => $this->theme,
            'workspace_id' => $this->workspaceId,
            'visibility' => $this->visibility,
            'public_token' => $publicToken,
            'is_template' => $this->is_template,
        ]);

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'board_updated',
            auth()->user()->name . ' updated board settings',
        );

        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Board settings updated.'));
        $this->dispatch('closeModal');
    }

    public function regeneratePublicToken(): void
    {
        $this->authorize('update', $this->board);

        $this->board->update([
            'visibility' => BoardVisibility::PUBLIC->value,
            'public_token' => Str::random(32),
        ]);
        $this->visibility = BoardVisibility::PUBLIC->value;
        $this->dispatch('toast', message: __('Public board link regenerated.'));
    }

    public function createLabel(): void
    {
        $this->authorize('manageLabels', $this->board);

        $this->validate([
            'newLabelName' => ['required', 'string', 'max:50'],
            'newLabelColor' => ['required', Rule::enum(LabelColor::class)],
        ]);

        $this->board->labels()->firstOrCreate(
            ['name' => trim($this->newLabelName)],
            ['color' => $this->newLabelColor],
        );

        $this->reset(['newLabelName']);
        $this->newLabelColor = LabelColor::INDIGO->value;
        $this->dispatch('labels-updated');
        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Label saved.'));
    }

    public function deleteLabel(int $labelId): void
    {
        $this->authorize('manageLabels', $this->board);

        $this->board->labels()->whereKey($labelId)->delete();

        $this->dispatch('labels-updated');
        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Label removed.'), type: 'info');
    }

    public function createCustomField(): void
    {
        $this->authorize('manageLabels', $this->board);

        $this->validate([
            'newFieldName' => ['required', 'string', 'max:80'],
            'newFieldType' => ['required', Rule::enum(CustomFieldType::class)],
            'newFieldOptions' => ['nullable', 'string', 'max:500'],
            'newFieldShowOnCard' => ['boolean'],
        ]);

        $options = null;
        if ($this->newFieldType === CustomFieldType::DROPDOWN->value) {
            $options = array_values(array_filter(array_map('trim', explode(',', $this->newFieldOptions))));
        }

        $this->board->customFields()->create([
            'name' => trim($this->newFieldName),
            'type' => $this->newFieldType,
            'options' => $options,
            'show_on_card' => $this->newFieldShowOnCard,
        ]);

        $this->reset(['newFieldName', 'newFieldOptions']);
        $this->newFieldType = CustomFieldType::TEXT->value;
        $this->newFieldShowOnCard = true;

        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Custom field added.'));
    }

    public function toggleCustomFieldCardVisibility(int $fieldId): void
    {
        $this->authorize('manageLabels', $this->board);

        $field = $this->board->customFields()->findOrFail($fieldId);
        $field->update(['show_on_card' => ! $field->show_on_card]);
        $this->dispatch('board-updated');
    }

    public function deleteCustomField(int $fieldId): void
    {
        $this->authorize('manageLabels', $this->board);

        $this->board->customFields()->whereKey($fieldId)->delete();
        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Custom field removed.'), type: 'info');
    }

    public function generateAutomationFromText(WorkspaceAiService $ai): void
    {
        $this->authorize('update', $this->board);
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('ai.use'), 403);

        $this->validate([
            'aiRulePrompt' => ['required', 'string', 'min:4', 'max:400'],
        ]);

        try {
            $rule = $ai->generateAutomationRule($this->board, trim($this->aiRulePrompt), $user);

            $this->newRuleName = $rule['name'];
            $this->newRuleIsCardButton = (bool) $rule['is_card_button'];
            $this->newRuleTriggerType = $rule['trigger_type'];
            $this->newRuleTriggerColumnId = $rule['trigger_column_id'] ? (string) $rule['trigger_column_id'] : '';
            $this->newRuleTriggerLabelId = $rule['trigger_label_id'] ? (string) $rule['trigger_label_id'] : '';
            $this->newRuleActionType = $rule['action_type'];
            $this->newRuleActionColumnId = $rule['action_column_id'] ? (string) $rule['action_column_id'] : '';
            $this->newRuleActionPriority = $rule['action_priority'] ?: 'high';
            $this->newRuleActionLabelId = $rule['action_label_id'] ? (string) $rule['action_label_id'] : '';
            $this->newRuleActionUserId = $rule['action_user_id'] ? (string) $rule['action_user_id'] : '';
            $this->newRuleActionComment = $rule['action_comment'];

            $this->dispatch('toast', message: __('AI filled the automation rule below — review and save.'));
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        } catch (\Throwable $e) {
            Log::error('Automation AI rule generation failed', ['error' => $e->getMessage()]);
            $this->dispatch('toast', message: __('Could not generate automation rule. Please check AI settings.'), type: 'error');
        }
    }

    public function createAutomation(): void
    {
        $this->authorize('update', $this->board);

        $this->validate([
            'newRuleName' => ['required', 'string', 'max:120'],
            'newRuleTriggerType' => ['required', Rule::in(array_keys(AutomationEngine::triggerLabels()))],
            'newRuleActionType' => ['required', Rule::in(array_keys(AutomationEngine::actionLabels()))],
            'newRuleIsCardButton' => ['boolean'],
        ]);

        $triggerConfig = match ($this->newRuleTriggerType) {
            'card_moved_to_column', 'card_created_in_column' => ['column_id' => (int) $this->newRuleTriggerColumnId],
            'label_added' => ['label_id' => (int) $this->newRuleTriggerLabelId],
            default => [],
        };

        $actionConfig = match ($this->newRuleActionType) {
            'move_to_column' => ['column_id' => (int) $this->newRuleActionColumnId],
            'mark_done' => ['is_done' => true],
            'set_priority' => ['priority' => $this->newRuleActionPriority],
            'add_label' => ['label_id' => (int) $this->newRuleActionLabelId],
            'assign_member' => ['user_id' => (int) $this->newRuleActionUserId],
            'add_comment' => ['body' => trim($this->newRuleActionComment)],
            default => [],
        };

        $this->board->automations()->create([
            'name' => trim($this->newRuleName),
            'trigger_type' => $this->newRuleIsCardButton ? 'card_button' : $this->newRuleTriggerType,
            'trigger_config' => $triggerConfig,
            'action_type' => $this->newRuleActionType,
            'action_config' => $actionConfig,
            'is_active' => true,
            'is_card_button' => $this->newRuleIsCardButton,
        ]);

        $this->reset(['newRuleName', 'newRuleActionComment']);
        $this->newRuleIsCardButton = false;
        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Automation rule saved.'));
    }

    public function toggleAutomation(int $ruleId): void
    {
        $this->authorize('update', $this->board);

        $rule = $this->board->automations()->findOrFail($ruleId);
        $rule->update(['is_active' => ! $rule->is_active]);
        $this->dispatch('board-updated');
    }

    public function deleteAutomation(int $ruleId): void
    {
        $this->authorize('update', $this->board);

        $this->board->automations()->whereKey($ruleId)->delete();
        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Automation deleted.'), type: 'info');
    }

    public function deleteBoard()
    {
        $this->authorize('delete', $this->board);

        $this->board->delete();

        return redirect()->route('dashboard');
    }

    public function render()
    {
        $user = auth()->user();
        $workspaces = Workspace::query()
            ->where('owner_id', $user->id)
            ->orWhereHas('users', fn ($q) => $q->where('users.id', $user->id)->whereIn('role', [WorkspaceRole::ADMIN->value, WorkspaceRole::MEMBER->value]))
            ->orderBy('name')
            ->get();

        return view('livewire.modals.board-settings', [
            'themes' => BoardTheme::cases(),
            'visibilities' => BoardVisibility::cases(),
            'workspaces' => $workspaces,
            'labelColors' => LabelColor::cases(),
            'labels' => $this->board->labels()->get(),
            'customFields' => $this->board->customFields()->get(),
            'fieldTypes' => CustomFieldType::cases(),
            'automations' => $this->board->automations()->get(),
            'triggerLabels' => AutomationEngine::triggerLabels(),
            'actionLabels' => AutomationEngine::actionLabels(),
            'boardColumns' => $this->board->columns()->ordered()->notArchive()->get(),
            'boardMembers' => $this->board->members(),
            'canUseAi' => $user->hasPermission('ai.use') && AiSetting::current()->is_enabled,
        ]);
    }
}
