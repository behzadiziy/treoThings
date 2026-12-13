<?php

namespace App\Services\AI;

use App\Models\AiRun;
use App\Models\AiSetting;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

class AiClient
{
    public function chatJson(
        string $systemPrompt,
        string $userPrompt,
        ?User $actor = null,
        string $feature = 'general',
        ?int $boardId = null
    ): array {
        $setting = AiSetting::current();
        $this->guardEnabledAndRateLimit($setting, $actor);

        $started = microtime(true);

        if ($setting->provider === 'mock') {
            $decoded = $this->mockJsonResponse($feature, $userPrompt);
            $this->logRun($actor, $boardId, $feature, $setting, $setting->chat_model, 'success', $userPrompt, $decoded, null, $started);

            return $decoded;
        }

        $apiKey = $setting->decryptedApiKey();
        $preset = config("ai.presets.{$setting->provider}", []);
        if (($preset['requires_key'] ?? true) && blank($apiKey)) {
            throw new RuntimeException(__('AI API key is not configured. Open AI Settings to add your GapGPT key.'));
        }

        $baseUrl = rtrim($setting->base_url ?: config('ai.default_base_url', 'https://api.gapgpt.app/v1'), '/');
        $payload = [
            'model' => $setting->chat_model ?: config('ai.chat_model', 'gpt-4o-mini'),
            'temperature' => (float) $setting->temperature,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
            'response_format' => ['type' => 'json_object'],
        ];

        try {
            $response = $this->buildRequest($apiKey)->post("{$baseUrl}/chat/completions", $payload);

            // Retry once without response_format if the chosen model rejects json_object
            if ($response->status() === 400 && Str::contains(mb_strtolower($response->body()), 'response_format')) {
                unset($payload['response_format']);
                $response = $this->buildRequest($apiKey)->post("{$baseUrl}/chat/completions", $payload);
            }

            if ($response->failed()) {
                $err = $response->json('error.message') ?? $response->body() ?: "HTTP {$response->status()}";
                throw new RuntimeException(__('AI provider error: :error', ['error' => Str::limit((string) $err, 220)]));
            }

            $body = $response->json();
            $rawContent = (string) ($body['choices'][0]['message']['content'] ?? '');
            $decoded = $this->decodeJsonContent($rawContent);

            $promptTokens = isset($body['usage']['prompt_tokens']) ? (int) $body['usage']['prompt_tokens'] : null;
            $completionTokens = isset($body['usage']['completion_tokens']) ? (int) $body['usage']['completion_tokens'] : null;

            $this->logRun(
                $actor,
                $boardId,
                $feature,
                $setting,
                $payload['model'],
                'success',
                $userPrompt,
                $decoded,
                null,
                $started,
                $promptTokens,
                $completionTokens,
            );

            return $decoded;
        } catch (\Throwable $e) {
            $this->logRun($actor, $boardId, $feature, $setting, $payload['model'], 'error', $userPrompt, null, $e->getMessage(), $started);
            throw $e instanceof RuntimeException ? $e : new RuntimeException($e->getMessage(), 0, $e);
        }
    }

    public function transcribeAudio(
        string $absolutePath,
        string $originalName,
        ?string $language = null,
        ?User $actor = null
    ): string {
        $setting = AiSetting::current();
        $this->guardEnabledAndRateLimit($setting, $actor);

        $started = microtime(true);
        $model = $setting->audio_model ?: config('ai.audio_model', 'whisper-1');

        if ($setting->provider === 'mock') {
            $sample = $language === 'en'
                ? 'Create a Mobile App board with Backlog, Doing, and Done columns, add high priority UI polish task due tomorrow assigned to Sara.'
                : 'برای پروژه اپلیکیشن موبایل ستون‌های در صف و در حال انجام بساز، تسک طراحی صفحه ورود با اولویت بالا را به سارا محول کن.';
            $this->logRun($actor, null, 'voice_transcribe', $setting, $model, 'success', $originalName, ['text' => $sample], null, $started);

            return $sample;
        }

        $apiKey = $setting->decryptedApiKey();
        $preset = config("ai.presets.{$setting->provider}", []);
        if (($preset['requires_key'] ?? true) && blank($apiKey)) {
            throw new RuntimeException(__('AI API key is not configured. Open AI Settings to add your GapGPT key.'));
        }

        $baseUrl = rtrim($setting->base_url ?: config('ai.default_base_url', 'https://api.gapgpt.app/v1'), '/');
        $handle = @fopen($absolutePath, 'r');
        if ($handle === false) {
            throw new RuntimeException(__('Unable to read recorded audio file.'));
        }

        try {
            $form = ['model' => $model];
            if (filled($language)) {
                $form['language'] = $language;
            }

            $response = $this->buildRequest($apiKey)
                ->attach('file', $handle, $originalName ?: 'voice.webm')
                ->post("{$baseUrl}/audio/transcriptions", $form);

            if ($response->failed()) {
                $err = $response->json('error.message') ?? $response->body() ?: "HTTP {$response->status()}";
                throw new RuntimeException(__('Audio transcription failed: :error', ['error' => Str::limit((string) $err, 220)]));
            }

            $json = $response->json();
            $text = is_array($json)
                ? trim((string) ($json['text'] ?? ''))
                : trim($response->body());

            if ($text === '') {
                throw new RuntimeException(__('No speech could be transcribed from the audio recording.'));
            }

            $this->logRun($actor, null, 'voice_transcribe', $setting, $model, 'success', $originalName, ['text' => $text], null, $started);

            return $text;
        } catch (\Throwable $e) {
            $this->logRun($actor, null, 'voice_transcribe', $setting, $model, 'error', $originalName, null, $e->getMessage(), $started);
            throw $e instanceof RuntimeException ? $e : new RuntimeException($e->getMessage(), 0, $e);
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }
    }

    public function testConnection(?User $actor = null): array
    {
        $started = microtime(true);

        try {
            $result = $this->chatJson(
                'You are a health check responder. Output strict JSON: {"ok": true, "status": "ready"}.',
                'Ping',
                $actor,
                'connection_test',
            );

            $latency = (int) round((microtime(true) - $started) * 1000);

            return [
                'ok' => true,
                'latency_ms' => $latency,
                'message' => __('Connected successfully in :ms ms.', ['ms' => $latency]),
                'payload' => $result,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'latency_ms' => (int) round((microtime(true) - $started) * 1000),
                'message' => $e->getMessage(),
                'payload' => null,
            ];
        }
    }

    private function buildRequest(?string $apiKey): PendingRequest
    {
        $req = Http::timeout((int) config('ai.timeout', 90))
            ->acceptJson();

        if (filled($apiKey)) {
            $req = $req->withToken($apiKey);
        }

        return $req;
    }

    private function guardEnabledAndRateLimit(AiSetting $setting, ?User $actor): void
    {
        if (! $setting->is_enabled) {
            throw new RuntimeException(__('AI features are currently disabled by an administrator.'));
        }

        if ($actor !== null) {
            if (! $actor->hasPermission('ai.use')) {
                abort(403);
            }

            $key = 'ai-user:' . $actor->id;
            $limit = (int) config('ai.rate_limit_per_minute', 30);
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                throw new RuntimeException(__('Too many AI requests. Please wait a minute and try again.'));
            }
            RateLimiter::hit($key, 60);
        }
    }

    private function decodeJsonContent(string $raw): array
    {
        $cleaned = trim($raw);
        if (str_starts_with($cleaned, '```')) {
            $cleaned = (string) preg_replace('/^```(?:json)?\s*/i', '', $cleaned);
            $cleaned = (string) preg_replace('/\s*```$/', '', $cleaned);
            $cleaned = trim($cleaned);
        }

        $decoded = json_decode($cleaned, true);
        if (! is_array($decoded)) {
            if (preg_match('/\{[\s\S]*\}/', $cleaned, $matches)) {
                $decoded = json_decode($matches[0], true);
            }
        }

        if (! is_array($decoded)) {
            throw new RuntimeException(__('AI returned invalid JSON structure. Please try again.'));
        }

        return $decoded;
    }

    private function logRun(
        ?User $actor,
        ?int $boardId,
        string $feature,
        AiSetting $setting,
        string $model,
        string $status,
        ?string $inputSummary,
        ?array $outputJson,
        ?string $errorMessage,
        float $started,
        ?int $promptTokens = null,
        ?int $completionTokens = null
    ): void {
        if (! $actor) {
            return;
        }

        try {
            AiRun::create([
                'user_id' => $actor->id,
                'board_id' => $boardId,
                'feature' => $feature,
                'provider' => $setting->provider,
                'model' => $model,
                'status' => $status,
                'input_summary' => Str::limit((string) $inputSummary, 400),
                'output_json' => $outputJson,
                'error_message' => $errorMessage ? Str::limit($errorMessage, 500) : null,
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
            ]);
        } catch (\Throwable) {
            // Never fail a user request just because audit logging encountered an issue
        }
    }

    private function mockJsonResponse(string $feature, string $userPrompt): array
    {
        return match ($feature) {
            'connection_test' => ['ok' => true, 'status' => 'mock-ready'],
            'voice_architect' => [
                'summary' => 'Offline demo plan generated from instruction',
                'board' => [
                    'action' => 'create',
                    'existing_board_id' => null,
                    'title' => 'AI Demo Project',
                    'description' => Str::limit($userPrompt, 120),
                    'theme' => 'indigo',
                ],
                'columns' => ['To Do', 'In Progress', 'Done'],
                'new_users' => [],
                'cards' => [
                    [
                        'title' => 'Initial planning & architecture',
                        'column' => 'To Do',
                        'notes' => "- Generated in Demo/Mock AI mode\n- Edit fields before applying",
                        'priority' => 'high',
                        'start_date' => now()->toDateString(),
                        'due_date' => now()->addDays(2)->toDateString(),
                        'labels' => [['name' => 'Planning', 'color' => 'indigo']],
                        'checklists' => [['title' => 'Steps', 'items' => ['Review scope', 'Assign team']]],
                        'assignee_ids' => [],
                        'spoken_assignees' => [],
                    ],
                ],
            ],
            'card_expand' => [
                'notes' => "### Acceptance Criteria\n- Core implementation completed\n- Reviewed with team",
                'checklist_title' => 'Implementation Steps',
                'checklist_items' => ['Analyze requirements', 'Implement changes', 'Verify tests'],
            ],
            'card_improve_notes' => [
                'notes' => trim($userPrompt) . "\n\n- Formatted cleanly by AI",
            ],
            'card_summarize_comments' => [
                'summary' => 'Team discussed priorities and agreed on next verification steps.',
                'decisions' => ['Proceed with current implementation'],
                'next_steps' => ['Finalize review and mark task done'],
            ],
            'card_suggest_metadata' => [
                'priority' => 'high',
                'due_date' => now()->addDays(3)->toDateString(),
                'assignee_id' => null,
                'label_ids' => [],
                'reason' => 'High priority recommended based on card scope.',
            ],
            'inbox_triage' => [
                'suggestions' => [],
            ],
            'board_analyze' => [
                'summary' => 'Board progress looks steady with clear visibility across open lists.',
                'highlights' => ['Active tasks are well organized'],
                'risks' => ['Watch overdue due dates closely'],
                'recommendations' => ['Balance high-priority items across assignees'],
            ],
            'automation_generate' => [
                'name' => 'AI Generated Rule',
                'is_card_button' => false,
                'trigger_type' => 'card_moved_to_column',
                'trigger_column_id' => null,
                'trigger_label_id' => null,
                'action_type' => 'mark_done',
                'action_column_id' => null,
                'action_priority' => 'high',
                'action_label_id' => null,
                'action_user_id' => null,
                'action_comment' => '',
            ],
            'workspace_ask' => [
                'answer' => 'Showing relevant items matching your question across accessible boards.',
                'card_ids' => [],
            ],
            default => ['ok' => true],
        };
    }
}
