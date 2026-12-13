<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40)->default('gapgpt');
            $table->string('base_url', 255)->default('https://api.gapgpt.app/v1');
            $table->text('api_key_encrypted')->nullable();
            $table->string('chat_model', 100)->default('gpt-4o-mini');
            $table->string('audio_model', 100)->default('whisper-1');
            $table->decimal('temperature', 3, 2)->default(0.30);
            $table->boolean('is_enabled')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('board_id')->nullable()->constrained('boards')->nullOnDelete();
            $table->string('feature', 60);
            $table->string('provider', 40);
            $table->string('model', 100);
            $table->string('status', 20);
            $table->text('input_summary')->nullable();
            $table->jsonb('output_json')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('duration_ms')->nullable();
            $table->integer('prompt_tokens')->nullable();
            $table->integer('completion_tokens')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_runs');
        Schema::dropIfExists('ai_settings');
    }
};
