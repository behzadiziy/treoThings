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
        Schema::table('boards', function (Blueprint $table) {
            $table->string('theme', 32)->default('slate')->after('title');
            $table->boolean('is_starred')->default(false)->after('theme');
            $table->text('description')->nullable()->after('is_starred');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->string('priority', 16)->nullable()->after('is_done');
            $table->date('due_date')->nullable()->after('priority');
        });

        Schema::table('columns', function (Blueprint $table) {
            $table->dropForeign(['board_id']);
            $table->foreign('board_id')->references('id')->on('boards')->cascadeOnDelete();
            $table->index(['board_id', 'archived_at', 'order'], 'columns_board_archive_order_idx');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->dropForeign(['column_id']);
            $table->foreign('column_id')->references('id')->on('columns')->cascadeOnDelete();
            $table->index(['column_id', 'archived_at', 'order'], 'cards_column_archive_order_idx');
            $table->index(['column_id', 'is_done'], 'cards_column_done_idx');
            $table->index(['due_date'], 'cards_due_date_idx');
        });

        Schema::table('board_user', function (Blueprint $table) {
            $table->unique(['board_id', 'user_id'], 'board_user_board_id_user_id_unique');
        });

        Schema::table('friends', function (Blueprint $table) {
            $table->unique(['user_id', 'friend_id'], 'friends_user_id_friend_id_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('friends', function (Blueprint $table) {
            $table->dropUnique('friends_user_id_friend_id_unique');
        });

        Schema::table('board_user', function (Blueprint $table) {
            $table->dropUnique('board_user_board_id_user_id_unique');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->dropIndex('cards_due_date_idx');
            $table->dropIndex('cards_column_done_idx');
            $table->dropIndex('cards_column_archive_order_idx');
            $table->dropForeign(['column_id']);
            $table->foreign('column_id')->references('id')->on('columns');
            $table->dropColumn(['priority', 'due_date']);
        });

        Schema::table('columns', function (Blueprint $table) {
            $table->dropIndex('columns_board_archive_order_idx');
            $table->dropForeign(['board_id']);
            $table->foreign('board_id')->references('id')->on('boards');
        });

        Schema::table('boards', function (Blueprint $table) {
            $table->dropColumn(['theme', 'is_starred', 'description']);
        });
    }
};
