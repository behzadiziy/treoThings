<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('type', 24);
            $table->jsonb('options')->nullable();
            $table->boolean('show_on_card')->default(true);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index(['board_id', 'order']);
        });

        Schema::create('card_custom_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('custom_field_id')->constrained()->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['card_id', 'custom_field_id']);
        });

        Schema::create('board_automations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('trigger_type', 48);
            $table->jsonb('trigger_config')->nullable();
            $table->string('action_type', 48);
            $table->jsonb('action_config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_card_button')->default(false);
            $table->unsignedInteger('runs_count')->default(0);
            $table->timestamps();

            $table->index(['board_id', 'is_active', 'trigger_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('board_automations');
        Schema::dropIfExists('card_custom_field_values');
        Schema::dropIfExists('custom_fields');
    }
};
