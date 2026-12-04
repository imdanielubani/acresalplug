<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technical_reviews', function (Blueprint $table) {
            $table->string('technical_review_letter')->nullable()->change();
            $table->string('pre_approval_document')->nullable()->after('technical_review_letter');
            $table->timestamp('pre_approval_sent_at')->nullable()->after('pre_approval_document');
            $table->string('payment_receipt')->nullable()->after('pre_approval_sent_at');
            $table->string('technical_report')->nullable()->after('payment_receipt');
        });
    }

    public function down(): void
    {
        Schema::table('technical_reviews', function (Blueprint $table) {
            $table->dropColumn([
                'pre_approval_document',
                'pre_approval_sent_at',
                'payment_receipt',
                'technical_report',
            ]);
            $table->string('technical_review_letter')->nullable(false)->change();
        });
    }
};