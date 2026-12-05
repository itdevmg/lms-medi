<?php

declare(strict_types=1);

use App\Modules\Assignment\Models\Assignment;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    setUpClassroomFixture();
});

function assignmentPayload(array $over = []): array
{
    return array_merge([
        'class_id' => test()->class->id, 'title' => 'Tugas 1', 'description' => 'Kerjakan.', 'due_at' => '2026-12-31T23:59',
        'max_score' => 100, 'late_policy' => 'allow', 'late_penalty_percent' => '', 'allow_resubmit' => '0', 'is_published' => '1',
    ], $over);
}

it('lets a branch admin create an assignment, deriving organization and branch from the class', function (): void {
    $this->actingAs($this->adminDps)->post('/admin/assignments', assignmentPayload())->assertRedirect('/admin/assignments')->assertSessionHasNoErrors();

    $assignment = Assignment::firstOrFail();
    expect($assignment->organization_id)->toBe($this->org->id)
        ->and($assignment->branch_id)->toBe($this->dps->id)
        ->and($assignment->created_by)->toBe($this->adminDps->id)
        ->and($assignment->is_published)->toBeTrue()
        ->and($assignment->due_at->format('Y-m-d H:i'))->toBe('2026-12-31 23:59');

    $this->get('/admin/assignments')->assertOk()->assertInertia(fn ($page) => $page->component('Assignment/Assignment/Index')->where('items.total', 1)->where('items.data.0.class_label', 'HSK101 — Kelas A'));
});

it('validates the late policy', function (): void {
    $this->actingAs($this->adminDps);

    $this->post('/admin/assignments', assignmentPayload(['late_policy' => 'penalty']))->assertSessionHasErrors('late_penalty_percent');
    $this->post('/admin/assignments', assignmentPayload(['due_at' => 'besok']))->assertSessionHasErrors('due_at');
    $this->post('/admin/assignments', assignmentPayload(['late_policy' => 'penalty', 'late_penalty_percent' => 20]))->assertSessionHasNoErrors();

    expect(Assignment::count())->toBe(1)->and(Assignment::first()->late_penalty_percent)->toBe(20);
});

it('lets the teaching instructor manage, but not another instructor of the same branch', function (): void {
    $stranger = scopeTo(userAs('instructor'), $this->org, $this->dps);
    $this->actingAs($this->teacher)->post('/admin/assignments', assignmentPayload())->assertSessionHasNoErrors();
    $assignment = Assignment::firstOrFail();

    $this->put("/admin/assignments/{$assignment->id}", assignmentPayload(['title' => 'Ubah']) + [])->assertSessionHasErrors('class_id');
    $update = assignmentPayload(['title' => 'Ubah']);
    unset($update['class_id']);
    $this->put("/admin/assignments/{$assignment->id}", $update)->assertRedirect();
    expect($assignment->fresh()->title)->toBe('Ubah');

    $this->actingAs($stranger)->post('/admin/assignments', assignmentPayload())->assertForbidden();
    $this->get("/admin/assignments/{$assignment->id}/edit")->assertForbidden();
    $this->put("/admin/assignments/{$assignment->id}", $update)->assertForbidden();
    $this->delete("/admin/assignments/{$assignment->id}")->assertForbidden();
    $this->get('/admin/assignments')->assertInertia(fn ($page) => $page->where('items.total', 0));
});

it('keeps other branches and students away from assignment management', function (): void {
    $this->actingAs($this->adminDps)->post('/admin/assignments', assignmentPayload());
    $assignment = Assignment::firstOrFail();
    $adminUbd = scopeTo(userAs('admin_branch'), $this->org, $this->ubd);

    $this->actingAs($adminUbd)->get("/admin/assignments/{$assignment->id}/edit")->assertNotFound();
    $this->post('/admin/assignments', assignmentPayload())->assertNotFound();
    $this->delete("/admin/assignments/{$assignment->id}")->assertNotFound();
    $this->get('/admin/assignments')->assertInertia(fn ($page) => $page->where('items.total', 0));

    $student = enrStudent();
    enrollIn($this->class, $student);
    $this->actingAs($student)->get('/admin/assignments')->assertForbidden();
    $this->post('/admin/assignments', assignmentPayload())->assertForbidden();
});

it('soft-deletes an assignment', function (): void {
    $this->actingAs($this->adminDps)->post('/admin/assignments', assignmentPayload());
    $assignment = Assignment::firstOrFail();

    $this->delete("/admin/assignments/{$assignment->id}")->assertRedirect('/admin/assignments');

    expect(Assignment::count())->toBe(0)->and(Assignment::withTrashed()->count())->toBe(1);
});
