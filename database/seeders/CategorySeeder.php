<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Pemrograman',  'slug' => 'pemrograman',  'icon' => '💻'],
            ['name' => 'Desain',       'slug' => 'desain',       'icon' => '🎨'],
            ['name' => 'Bisnis',       'slug' => 'bisnis',       'icon' => '💼'],
            ['name' => 'Data Science', 'slug' => 'data-science', 'icon' => '📊'],
            ['name' => 'Marketing',    'slug' => 'marketing',    'icon' => '📣'],
            ['name' => 'Fotografi',    'slug' => 'fotografi',    'icon' => '📷'],
            ['name' => 'Musik',        'slug' => 'musik',        'icon' => '🎵'],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(['slug' => $cat['slug']], $cat);
        }

        $this->command->info('✅ Categories seeded: ' . Category::count() . ' categories');
    }
}