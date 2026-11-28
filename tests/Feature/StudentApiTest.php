<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_crud_api(): void
    {
        $created = $this->postJson('/api/students', [
            'name' => 'Test Student',
            'email' => 'student@example.com',
            'phone' => '9800000000',
            'address' => 'Kathmandu',
            'date_of_birth' => '2000-01-01',
        ]);
        $created->assertCreated();
        $id = $created->json('id');

        $this->getJson("/api/students/{$id}")
            ->assertOk()
            ->assertJsonPath('email', 'student@example.com');

        $this->putJson("/api/students/{$id}", [
            'name' => 'Updated Student',
            'email' => 'student@example.com',
            'phone' => '9811111111',
            'address' => 'Pokhara',
            'date_of_birth' => '2000-01-01',
        ])->assertOk()->assertJsonPath('name', 'Updated Student');

        $this->deleteJson("/api/students/{$id}")
            ->assertNoContent();
        $this->getJson("/api/students/{$id}")
            ->assertNotFound();
    }
}
