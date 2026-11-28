<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_crud_api(): void
    {
        $created = $this->postJson('/api/courses', [
            'name' => 'Laravel Workshop',
            'description' => 'Build REST APIs',
            'duration' => 12,
            'fee' => 1500,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);
        $created->assertCreated();
        $id = $created->json('id');

        $this->getJson("/api/courses/{$id}")
            ->assertOk()
            ->assertJsonPath('name', 'Laravel Workshop');

        $this->putJson("/api/courses/{$id}", [
            'name' => 'Advanced Laravel',
            'description' => 'Build REST APIs',
            'duration' => 16,
            'fee' => 2000,
            'difficulty' => 'Hard',
            'is_active' => true,
        ])->assertOk()->assertJsonPath('name', 'Advanced Laravel');

        $this->deleteJson("/api/courses/{$id}")
            ->assertNoContent();
        $this->getJson("/api/courses/{$id}")
            ->assertNotFound();
    }
}
