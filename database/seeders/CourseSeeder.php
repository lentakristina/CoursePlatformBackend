<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $admin      = User::where('role', 'admin')->first();
        $categories = Category::all();

        $courses = [
            [
                'title'          => 'Full-Stack Web Development dengan Next.js 14',
                'category'       => 'Pemrograman',
                'level'          => 'Menengah',
                'price'          => 499000,
                'original_price' => 799000,
                'is_free'        => false,
                'status'         => 'published',
                'total_students' => 3200,
                'rating'         => 4.9,
                'rating_count'   => 312,
                'color'          => 'from-[#4A5759] to-[#2D2E2E]',
            ],
            [
                'title'          => 'UI/UX Design: Dari Konsep ke Prototipe',
                'category'       => 'Desain',
                'level'          => 'Pemula',
                'price'          => 0,
                'original_price' => 0,
                'is_free'        => true,
                'status'         => 'published',
                'total_students' => 5100,
                'rating'         => 4.8,
                'rating_count'   => 489,
                'color'          => 'from-[#B0C4B1] to-[#4A5759]',
            ],
            [
                'title'          => 'Machine Learning untuk Pemula',
                'category'       => 'Data Science',
                'level'          => 'Pemula',
                'price'          => 399000,
                'original_price' => 599000,
                'is_free'        => false,
                'status'         => 'published',
                'total_students' => 2800,
                'rating'         => 4.7,
                'rating_count'   => 256,
                'color'          => 'from-[#EDAFB8] to-[#BCABAE]',
            ],
            [
                'title'          => 'Digital Marketing & Growth Hacking',
                'category'       => 'Marketing',
                'level'          => 'Semua Level',
                'price'          => 299000,
                'original_price' => 499000,
                'is_free'        => false,
                'status'         => 'published',
                'total_students' => 4600,
                'rating'         => 4.8,
                'rating_count'   => 378,
                'color'          => 'from-[#F7E1D7] to-[#EDAFB8]',
            ],
            [
                'title'          => 'Laravel 11 — API Development Masterclass',
                'category'       => 'Pemrograman',
                'level'          => 'Lanjutan',
                'price'          => 549000,
                'original_price' => 899000,
                'is_free'        => false,
                'status'         => 'published',
                'total_students' => 1900,
                'rating'         => 4.9,
                'rating_count'   => 198,
                'color'          => 'from-[#2D2E2E] to-[#4A5759]',
            ],
            [
                'title'          => 'Business Strategy & Entrepreneurship',
                'category'       => 'Bisnis',
                'level'          => 'Menengah',
                'price'          => 349000,
                'original_price' => 550000,
                'is_free'        => false,
                'status'         => 'published',
                'total_students' => 3400,
                'rating'         => 4.7,
                'rating_count'   => 312,
                'color'          => 'from-[#716969] to-[#2D2E2E]',
            ],
        ];

        foreach ($courses as $courseData) {
            $category = $categories->where('name', $courseData['category'])->first();
            if (!$category) continue;

            // Remove 'category' key before spreading
            unset($courseData['category']);

            $course = Course::firstOrCreate(
                ['slug' => Str::slug($courseData['title'])],
                [
                    ...$courseData,
                    'user_id'        => $admin->id,
                    'category_id'    => $category->id,
                    'slug'           => Str::slug($courseData['title']),
                    'description'    => 'Kursus ' . $courseData['title'] . ' yang komprehensif dan praktis untuk meningkatkan skill kamu di bidang ' . $category->name . '.',
                    'what_you_learn' => [
                        'Memahami konsep fundamental',
                        'Implementasi project nyata',
                        'Best practices industri',
                        'Deploy ke production',
                        'Optimasi performa',
                    ],
                    'requirements' => [
                        'Pemahaman dasar komputer',
                        'Koneksi internet stabil',
                        'Semangat belajar tinggi',
                    ],
                    'tags'     => [],
                    'language' => 'Bahasa Indonesia',
                ]
            );

            // Buat lessons untuk setiap kursus
            $this->createLessons($course);
        }

        $this->command->info('✅ Courses seeded: ' . Course::count() . ' courses');
        $this->command->info('✅ Lessons seeded: ' . Lesson::count() . ' lessons');
    }

    private function createLessons($course): void
    {
        $sections = [
            ['title' => 'Pengenalan & Setup',      'order' => 1, 'count' => 3],
            ['title' => 'Konsep Dasar',            'order' => 2, 'count' => 4],
            ['title' => 'Implementasi',            'order' => 3, 'count' => 5],
            ['title' => 'Advanced Topics',         'order' => 4, 'count' => 4],
            ['title' => 'Project & Deployment',    'order' => 5, 'count' => 3],
        ];

        $lessonOrder = 1;

        foreach ($sections as $section) {
            for ($i = 1; $i <= $section['count']; $i++) {
                Lesson::firstOrCreate(
                    [
                        'course_id' => $course->id,
                        'order'     => $lessonOrder,
                    ],
                    [
                        'title'           => $section['title'] . ' — Bagian ' . $i,
                        'description'     => 'Materi lesson ' . $lessonOrder . ' dari kursus ' . $course->title,
                        'video_url'       => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                        'duration'        => rand(10, 30),
                        'section_title'   => $section['title'],
                        'section_order'   => $section['order'],
                        'is_free_preview' => $lessonOrder <= 2,
                    ]
                );
                $lessonOrder++;
            }
        }
    }
}