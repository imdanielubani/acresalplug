<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Fields whose form limit is above 255 characters, so they must be text columns
    private array $longColumns = [
        'eia_applications' => ['raw_material_source', 'proponent_address', 'project_address', 'description', 'applicant_address', 'consultant_address'],
        'profiles' => ['address', 'applicant_address', 'consultant_address'],
    ];

    public function up(): void
    {
        foreach ($this->longColumns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach (Schema::getColumns($table) as $column) {
                if (! in_array($column['name'], $columns, true) || $column['type_name'] !== 'varchar') {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($column) {
                    $definition = $blueprint->text($column['name']);

                    if ($column['nullable']) {
                        $definition->nullable();
                    }

                    $definition->change();
                });
            }
        }
    }

    // Narrowing a column again could cut off saved text, so this does nothing
    public function down(): void
    {
        //
    }
};