<?php

use App\Enums\SubmissionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disclosures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eia_application_id')->constrained('eia_applications')->cascadeOnDelete();
            $table->string('disclosure_letter'); // PDF path
            $table->string('status')->default(SubmissionStatus::Pending->value);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('technical_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eia_application_id')->constrained('eia_applications')->cascadeOnDelete();
            $table->string('technical_review_letter'); // PDF path
            $table->string('status')->default(SubmissionStatus::Pending->value);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('final_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eia_application_id')->unique()->constrained('eia_applications')->cascadeOnDelete();
            $table->string('final_certificate'); // file path
            $table->string('certificate_number')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('final_certificates');
        Schema::dropIfExists('technical_reviews');
        Schema::dropIfExists('disclosures');
    }
};