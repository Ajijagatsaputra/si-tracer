<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('student_risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alumni_id')->constrained('alumni')->cascadeOnDelete();
            $table->string('period_key');
            $table->json('period_inputs');
            $table->string('risk_level');
            $table->json('rule_results');
            $table->string('review_status')->default('PENDING');
            $table->text('reviewer_notes')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['alumni_id', 'period_key']);
            $table->index(['period_key', 'risk_level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_risk_assessments');
    }
};
