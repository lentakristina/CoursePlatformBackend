<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Database\Seeder;

class EnrollmentSeeder extends Seeder
{
    public function run(): void
    {
        $students = User::where('role', 'student')->get();
        $courses  = Course::where('status', 'published')->get();

        foreach ($students as $student) {
            // Setiap student enroll 2-4 kursus random
            $randomCourses = $courses->random(min(rand(2, 4), $courses->count()));

            foreach ($randomCourses as $course) {
                $enrollment = Enrollment::firstOrCreate(
                    [
                        'user_id'   => $student->id,
                        'course_id' => $course->id,
                    ],
                    [
                        'enrolled_at' => now()->subDays(rand(1, 90)),
                        'progress'    => 0,
                    ]
                );

                // Simulate progress
                $lessons      = $course->lessons;
                $totalLessons = $lessons->count();

                if ($totalLessons > 0) {
                    $completedCount = rand(0, $totalLessons);
                    $lessonsToComplete = $lessons->take($completedCount);

                    foreach ($lessonsToComplete as $lesson) {
                        LessonProgress::firstOrCreate(
                            [
                                'user_id'   => $student->id,
                                'lesson_id' => $lesson->id,
                                'course_id' => $course->id,
                            ],
                            [
                                'is_completed' => true,
                                'completed_at' => now()->subDays(rand(1, 60)),
                            ]
                        );
                    }

                    $progress = round(($completedCount / $totalLessons) * 100);
                    $enrollment->update([
                        'progress'     => $progress,
                        'completed_at' => $progress === 100 ? now() : null,
                    ]);
                }
            }
        }

        $this->command->info('✅ Enrollments seeded: ' . Enrollment::count() . ' enrollments');
        $this->command->info('✅ Lesson progress seeded: ' . LessonProgress::count() . ' records');
    }
}