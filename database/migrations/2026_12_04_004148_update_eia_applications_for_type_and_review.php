<?php

use App\Enums\ApplicationType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eia_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('eia_applications', 'application_type')) {
                $table->string('application_type')
                    ->default(ApplicationType::Others->value)
                    ->after('user_id')
                    ->index();
            }

            if (! Schema::hasColumn('eia_applications', 'review_type')) {
                $table->string('review_type')
                    ->nullable()
                    ->after('application_type')
                    ->index();
            }

            $table->string('raw_material_source', 1000)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('eia_applications', function (Blueprint $table) {
            if (Schema::hasColumn('eia_applications', 'application_type')) {
                $table->dropIndex(['application_type']);
                $table->dropColumn('application_type');
            }

            if (Schema::hasColumn('eia_applications', 'review_type')) {
                $table->dropIndex(['review_type']);
                $table->dropColumn('review_type');
            }

            $table->string('raw_material_source', 255)->nullable(false)->change();
        });
    }
};