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
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 40)->unique();
            // Submitter & Privacy
            $table->boolean('is_anonymous')->default(false);
            $table->string('role_type', 100)->nullable(); // student, staff, parent_guardian, visitor_partner, other
            $table->string('submitter_name', 150)->nullable();
            $table->string('submitter_email', 150)->nullable();
            $table->string('submitter_phone', 40)->nullable();
            $table->string('student_or_staff_id', 80)->nullable();

            // Classification & Details
            $table->string('category', 100); // academics_exams, facilities_accommodation, finance_fees, customer_service_staff, ict_portal, other
            $table->foreignId('department_id')
                ->nullable()
                ->constrained('departments')
                ->nullOnDelete();
            $table->string('subject', 200);
            $table->text('description');
            $table->date('incident_date')->nullable();


            // Workflow & Admin Resolution
            $table->string('status', 40)->default('submitted'); // submitted, under_review, in_progress, resolved, closed
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('category');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
