<?php

use App\Enums\SubmissionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disclosures', function (Blueprint $table) {
            $table->string('disclosure_letter')->nullable()->change();
            $table->string('disclosure_document')->nullable()->after('disclosure_letter');
            $table->timestamp('disclosure_sent_at')->nullable()->after('disclosure_document');
        });

        Schema::create('disclosure_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disclosure_id')->constrained('disclosures')->cascadeOnDelete();
            $table->foreignId('eia_application_id')->constrained('eia_applications')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->string('status')->default(SubmissionStatus::Pending->value);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disclosure_evidences');

        Schema::table('disclosures', function (Blueprint $table) {
            $table->dropColumn([
                'disclosure_document',
                'disclosure_sent_at',
            ]);
            $table->string('disclosure_letter')->nullable(false)->change();
        });
    }
};