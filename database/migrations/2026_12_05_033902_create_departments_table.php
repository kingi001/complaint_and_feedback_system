<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->string('code', 30)->nullable()->unique();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $dbName = DB::getDatabaseName();

        foreach ([
            ['table' => 'complaints', 'fk' => 'complaints_department_id_foreign'],
            ['table' => 'users', 'fk' => 'users_department_id_foreign'],
        ] as $item) {
            if (Schema::hasTable($item['table'])) {
                $exists = DB::table('information_schema.REFERENTIAL_CONSTRAINTS')
                    ->where('CONSTRAINT_SCHEMA', $dbName)
                    ->where('TABLE_NAME', $item['table'])
                    ->where('CONSTRAINT_NAME', $item['fk'])
                    ->exists();

                if ($exists) {
                    Schema::table($item['table'], function (Blueprint $table) use ($item) {
                        $table->dropForeign($item['fk']);
                    });
                }
            }
        }

        Schema::dropIfExists('departments');
    }
};