<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Workshop5SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_searches_only_owned_courses(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);

        $owner->courses()->create([
            'name' => 'Laravel Basics',
            'description' => null,
            'duration' => 4,
            'fee' => 100,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);
        $other->courses()->create([
            'name' => 'Laravel Advanced',
            'description' => null,
            'duration' => 8,
            'fee' => 200,
            'difficulty' => 'Hard',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Laravel Basics');
    }

    public function test_admin_searches_all_courses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'user']);

        $owner->courses()->create([
            'name' => 'Laravel One',
            'description' => null,
            'duration' => 4,
            'fee' => 100,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);
        $admin->courses()->create([
            'name' => 'React One',
            'description' => null,
            'duration' => 4,
            'fee' => 100,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Laravel One');
    }

    public function test_student_data_supports_search_and_pagination(): void
    {
        $user = User::factory()->create();

        for ($index = 1; $index <= 12; $index++) {
            Student::create([
                'name' => "Student {$index}",
                'email' => "student{$index}@example.com",
                'phone' => "98000000{$index}",
            ]);
        }

        $this->actingAs($user)
            ->getJson(route('students.data', ['search' => 'Student', 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(2, 'students');
    }

    public function test_student_data_clamps_a_page_beyond_the_last_page(): void
    {
        $user = User::factory()->create();
        Student::create([
            'name' => 'One Student',
            'email' => 'one@example.com',
            'phone' => '9800000001',
        ]);

        $this->actingAs($user)
            ->getJson(route('students.data', ['page' => 99]))
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(1, 'students');
    }

    public function test_student_index_only_renders_the_listing_view(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('students.index'))
            ->assertOk()
            ->assertViewIs('student.list')
            ->assertViewMissing('students');
    }
}
