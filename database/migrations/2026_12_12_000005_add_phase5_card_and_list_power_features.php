<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('priority');
            $table->string('cover_type', 16)->default('none')->after('due_date');
            $table->string('cover_value', 255)->nullable()->after('cover_type');
            $table->string('cover_size', 16)->default('header')->after('cover_value');
            $table->boolean('is_template')->default(false)->after('cover_size');
        });

        Schema::table('columns', function (Blueprint $table) {
            $table->string('color', 24)->nullable()->after('order');
            $table->unsignedSmallInteger('wip_limit')->nullable()->after('color');
            $table->boolean('is_collapsed')->default(false)->after('wip_limit');
        });

        Schema::create('checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->index(['card_id', 'order']);
        });

        Schema::table('subtasks', function (Blueprint $table) {
            $table->foreignId('checklist_id')->nullable()->after('card_id')->constrained()->cascadeOnDelete();
        });

        $cardIds = DB::table('subtasks')->select('card_id')->distinct()->pluck('card_id');
        $now = now();
        foreach ($cardIds as $cardId) {
            $checklistId = DB::table('checklists')->insertGetId([
                'card_id' => $cardId,
                'title' => 'Checklist',
                'order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('subtasks')
                ->where('card_id', $cardId)
                ->whereNull('checklist_id')
                ->update(['checklist_id' => $checklistId]);
        }

        Schema::create('card_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 16)->default('file');
            $table->string('name');
            $table->string('path', 500)->nullable();
            $table->string('url', 1000)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamps();

            $table->index(['card_id', 'created_at']);
        });

        Schema::create('card_watchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['card_id', 'user_id']);
        });

        Schema::create('column_watchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('column_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['column_id', 'user_id']);
        });

        Schema::create('comment_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_comment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('emoji', 16);
            $table->timestamps();

            $table->unique(['card_comment_id', 'user_id', 'emoji']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comment_reactions');
        Schema::dropIfExists('column_watchers');
        Schema::dropIfExists('card_watchers');
        Schema::dropIfExists('card_attachments');

        Schema::table('subtasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('checklist_id');
        });

        Schema::dropIfExists('checklists');

        Schema::table('columns', function (Blueprint $table) {
            $table->dropColumn(['color', 'wip_limit', 'is_collapsed']);
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'cover_type', 'cover_value', 'cover_size', 'is_template']);
        });
    }
};
