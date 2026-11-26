<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eia_application_id')->constrained('eia_applications')->cascadeOnDelete();
            $table->morphs('reviewable'); // eia_application, disclosure or technical_review
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision'); // App\Enums\ReviewDecision
            $table->text('comment');
            $table->string('file_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};