<?php

use App\Enums\ApplicationPhase;
use App\Enums\ApplicationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eia_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no')->nullable()->unique();

            // Owner of the application (one user). Categories, states and LGAs
            // are many-to-many, see the link tables below.
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();

            $table->string('title');
            $table->string('proponent_email');
            $table->string('proponent_phone');
            $table->text('proponent_address');
            $table->string('project_name');
            $table->text('project_address');
            $table->string('state_scope'); // App\Enums\StateScope
            $table->text('description');
            $table->string('raw_material_source');
            $table->string('sector');
            $table->string('lifespan');

            $table->string('consultant_name');
            $table->string('consultant_phone');
            $table->text('consultant_address');

            $table->string('proponent_designation');
            $table->string('proponent_stamp_path')->nullable();     // PNG only
            $table->string('proponent_signature_path')->nullable(); // PNG only

            $table->string('current_phase')->default(ApplicationPhase::Application->value)->index();
            $table->string('status')->default(ApplicationStatus::Draft->value)->index();
            $table->timestamp('submitted_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // One application, many categories
        Schema::create('application_categories', function (Blueprint $table) {
            $table->foreignId('eia_application_id')->constrained('eia_applications')->cascadeOnDelete();
            $table->foreignId('eia_category_id')->constrained('eia_categories')->restrictOnDelete();
            $table->primary(['eia_application_id', 'eia_category_id']);
        });

        // One application, many states
        Schema::create('application_states', function (Blueprint $table) {
            $table->foreignId('eia_application_id')->constrained('eia_applications')->cascadeOnDelete();
            $table->foreignId('state_id')->constrained('states')->restrictOnDelete();
            $table->primary(['eia_application_id', 'state_id']);
        });

        // One application, many LGAs
        Schema::create('application_lgas', function (Blueprint $table) {
            $table->foreignId('eia_application_id')->constrained('eia_applications')->cascadeOnDelete();
            $table->foreignId('lga_id')->constrained('lgas')->restrictOnDelete();
            $table->primary(['eia_application_id', 'lga_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_lgas');
        Schema::dropIfExists('application_states');
        Schema::dropIfExists('application_categories');
        Schema::dropIfExists('eia_applications');
    }
};