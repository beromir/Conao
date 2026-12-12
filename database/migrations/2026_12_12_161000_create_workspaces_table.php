<?php

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array SCOPED_TABLES = ['task_lists', 'task_list_groups', 'tasks'];

    // SQLite ignores PRAGMA foreign_keys changes inside transactions; table rebuilds need FK off so ON DELETE CASCADE does not wipe child rows.
    public $withinTransaction = false;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        foreach (self::SCOPED_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignIdFor(Workspace::class)->nullable()->constrained()->cascadeOnDelete();
            });
        }

        $now = now();

        foreach (DB::table('users')->select('id')->cursor() as $user) {
            $workspaceId = DB::table('workspaces')->insertGetId([
                'title' => 'Personal',
                'user_id' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (self::SCOPED_TABLES as $tableName) {
                DB::table($tableName)
                    ->where('user_id', $user->id)
                    ->update(['workspace_id' => $workspaceId]);
            }
        }

        Schema::withoutForeignKeyConstraints(function (): void {
            foreach (self::SCOPED_TABLES as $tableName) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignIdFor(Workspace::class)->nullable(false)->change();
                });
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::withoutForeignKeyConstraints(function (): void {
            foreach (array_reverse(self::SCOPED_TABLES) as $tableName) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignIdFor(Workspace::class);
                });
            }

            Schema::dropIfExists('workspaces');
        });
    }
};
