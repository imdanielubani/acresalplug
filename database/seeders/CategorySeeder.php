<?php

namespace Database\Seeders;

use App\Models\EiaCategory;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'EIA', 'ESIA', 'ESHIA', 'EMPE', 'SMP',
            'ESHMP', 'ESMF', 'RAP', 'SEA', 'ESCP',
            'SEP', 'LMP', 'RPF', 'GRM', 'IPMP',
        ];

        foreach ($categories as $name) {
            // firstOrCreate leaves existing rows alone, so re-running never
            // re-activates a category the Super Admin has switched off.
            EiaCategory::firstOrCreate(
                ['name' => $name],
                ['is_active' => true]
            );
        }
    }
}