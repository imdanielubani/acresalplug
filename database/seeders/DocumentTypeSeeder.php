<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Project Proposal or FS', 'is_required' => true, 'requirement_note' => null],
            ['name' => 'Terms of Reference for EIA Study (TOR)', 'is_required' => true, 'requirement_note' => null],
            ['name' => 'Letter of Application', 'is_required' => true, 'requirement_note' => null],
            ['name' => 'Letter of Introduction of EIA Consultant', 'is_required' => true, 'requirement_note' => null],
            ['name' => 'Remita Payment Receipt for Registration (50K)', 'is_required' => true, 'requirement_note' => null],
            [
                'name' => 'Licenses',
                'is_required' => false,
                'requirement_note' => 'Compulsory for mining sectors only, upload if applicable to other sectors.',
            ],
            ['name' => 'Additional Documents', 'is_required' => false, 'requirement_note' => null],
        ];

        foreach ($types as $index => $type) {
            DocumentType::updateOrCreate(
                ['slug' => Str::slug($type['name'])],
                $type + ['sort_order' => $index + 1, 'is_active' => true]
            );
        }
    }
}