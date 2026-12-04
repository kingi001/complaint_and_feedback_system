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
        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 40)->unique(); // e.g. BMA-FBK-2026-0001

            // Submitter & Privacy
            $table->boolean('is_anonymous')->default(false);
            $table->string('role_type', 100)->nullable(); // student, staff, parent_guardian, visitor_partner, alumni, other
            $table->string('submitter_name', 150)->nullable();
            $table->string('submitter_email', 150)->nullable();

            // Feedback Classification & Ratings
            $table->string('feedback_type', 60); // suggestion, compliment, general_comment, service_experience
            $table->string('department', 120)->nullable();
            $table->unsignedTinyInteger('rating')->nullable(); // 1 to 5 stars
            $table->string('subject', 200)->nullable();
            $table->text('message');

            // Admin Review State
            $table->string('status', 40)->default('new'); // new, reviewed, archived
            $table->text('admin_notes')->nullable();

            $table->timestamps();
            $table->index('feedback_type');
            $table->index('rating');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
