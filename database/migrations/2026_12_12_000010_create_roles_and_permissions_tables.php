<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('group', 60);
            $table->string('name', 120);
            $table->timestamps();
        });

        Schema::create('role_permission', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->unique(['role_id', 'permission_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('locale')->constrained('roles')->nullOnDelete();
            $table->string('job_title', 120)->nullable()->after('role_id');
            $table->jsonb('aliases')->nullable()->after('job_title');
            $table->boolean('is_active')->default(true)->after('aliases');
            $table->foreignId('created_by')->nullable()->after('is_active')->constrained('users')->nullOnDelete();
        });

        $now = now();
        $permissionDefs = [
            ['slug' => 'users.view', 'group' => 'users', 'name' => 'View team directory'],
            ['slug' => 'users.create', 'group' => 'users', 'name' => 'Create team users'],
            ['slug' => 'users.update', 'group' => 'users', 'name' => 'Edit team users & status'],
            ['slug' => 'users.delete', 'group' => 'users', 'name' => 'Delete team users'],
            ['slug' => 'roles.manage', 'group' => 'roles', 'name' => 'Manage roles & permissions'],
            ['slug' => 'workspaces.create', 'group' => 'workspaces', 'name' => 'Create workspaces'],
            ['slug' => 'workspaces.manage_any', 'group' => 'workspaces', 'name' => 'Manage any workspace'],
            ['slug' => 'boards.create', 'group' => 'boards', 'name' => 'Create boards'],
            ['slug' => 'boards.manage_any', 'group' => 'boards', 'name' => 'Manage any board'],
            ['slug' => 'ai.use', 'group' => 'ai', 'name' => 'Use AI assistants'],
            ['slug' => 'ai.voice_architect', 'group' => 'ai', 'name' => 'Use Voice-to-Kanban Architect'],
            ['slug' => 'ai.settings', 'group' => 'ai', 'name' => 'Configure AI provider & audit logs'],
        ];

        $permissionIds = [];
        foreach ($permissionDefs as $perm) {
            $permissionIds[$perm['slug']] = DB::table('permissions')->insertGetId([
                ...$perm,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $roleDefs = [
            [
                'slug' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Full system control including users, roles, and AI configuration.',
                'is_system' => true,
                'permissions' => array_keys($permissionIds),
            ],
            [
                'slug' => 'manager',
                'name' => 'Manager',
                'description' => 'Create projects and users, assign tasks, and run Voice-to-Kanban.',
                'is_system' => true,
                'permissions' => [
                    'users.view', 'users.create', 'users.update',
                    'workspaces.create', 'boards.create',
                    'ai.use', 'ai.voice_architect',
                ],
            ],
            [
                'slug' => 'member',
                'name' => 'Member',
                'description' => 'Collaborate on shared workspaces and boards and use AI tools.',
                'is_system' => true,
                'permissions' => [
                    'users.view', 'workspaces.create', 'boards.create',
                    'ai.use', 'ai.voice_architect',
                ],
            ],
            [
                'slug' => 'viewer',
                'name' => 'Viewer',
                'description' => 'Read-only access to shared boards and summaries.',
                'is_system' => true,
                'permissions' => [
                    'users.view', 'ai.use',
                ],
            ],
        ];

        $roleIds = [];
        foreach ($roleDefs as $role) {
            $perms = $role['permissions'];
            unset($role['permissions']);
            $roleId = DB::table('roles')->insertGetId([
                ...$role,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $roleIds[$role['slug']] = $roleId;

            foreach ($perms as $slug) {
                DB::table('role_permission')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permissionIds[$slug],
                ]);
            }
        }

        $firstUserId = DB::table('users')->min('id');
        if ($firstUserId !== null) {
            DB::table('users')
                ->where('id', $firstUserId)
                ->update(['role_id' => $roleIds['super_admin']]);

            DB::table('users')
                ->where('id', '!=', $firstUserId)
                ->whereNull('role_id')
                ->update(['role_id' => $roleIds['member']]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn(['job_title', 'aliases', 'is_active']);
        });

        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
