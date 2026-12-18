<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'department_id')) {
            return;
        }

        // Prevent FK creation failure from stale/orphaned IDs
        DB::table('users')
            ->whereNotNull('department_id')
            ->whereNotIn('department_id', function ($query): void {
                $query->select('id')->from('departments');
            })
            ->update(['department_id' => null]);

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('department_id')->nullable()->change();
            $table->foreign('department_id')
                ->references('id')
                ->on('departments')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'department_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['department_id']);
        });
    }
};