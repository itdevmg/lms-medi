<?php

declare(strict_types=1);

use App\Modules\Organization\Models\Organization;
use App\Modules\Organization\Models\StudyProgram;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);
    $this->admin = userAs('super_admin');
});

it('requires login and the organization permission', function (): void {
    $this->get('/admin/organization/organizations')->assertRedirect('/login');

    foreach (['instructor', 'student'] as $role) {
        $this->actingAs(userAs($role))->get('/admin/organization/organizations')->assertForbidden();
        $this->actingAs(userAs($role))->post('/admin/organization/organizations', ['code' => 'X', 'name' => 'X'])->assertForbidden();
    }
});

it('manages organizations with audit trail and unique code', function (): void {
    $this->actingAs($this->admin)->post('/admin/organization/organizations', ['code' => 'UNI', 'name' => 'Universitas'])
        ->assertRedirect('/admin/organization/organizations');
    $organization = Organization::firstOrFail();

    $this->post('/admin/organization/organizations', ['code' => 'UNI', 'name' => 'Lain'])->assertSessionHasErrors('code');

    $this->put("/admin/organization/organizations/{$organization->id}", ['code' => 'UNI', 'name' => 'Universitas Baru'])->assertRedirect();
    expect($organization->fresh()->name)->toBe('Universitas Baru')
        ->and(DB::table('activity_logs')->whereIn('description', ['organization.created', 'organization.updated'])->count())->toBe(2);

    $this->get('/admin/organization/organizations?search=Baru')
        ->assertInertia(fn ($page) => $page->component('Organization/Organization/Index')->has('items.data', 1));
});

it('refuses to delete an organization that still has study programs, then soft deletes when empty', function (): void {
    $s = makeStructure();
    $this->actingAs($this->admin);

    $this->delete("/admin/organization/organizations/{$s['organization']->id}")->assertSessionHasErrors('record');

    $empty = Organization::create(['code' => 'KOSONG', 'name' => 'Kosong']);
    $this->delete("/admin/organization/organizations/{$empty->id}")->assertRedirect();
    expect(Organization::withTrashed()->find($empty->id)->trashed())->toBeTrue()
        ->and(Organization::count())->toBe(1);
});

it('validates study programs: organization, unique code, and degree', function (): void {
    $s = makeStructure();
    $this->actingAs($this->admin);
    $org = $s['organization']->id;

    $this->post('/admin/organization/study-programs', ['organization_id' => 99999, 'code' => 'XX', 'name' => 'Salah', 'degree' => 's1'])
        ->assertSessionHasErrors('organization_id');
    $this->post('/admin/organization/study-programs', ['organization_id' => $org, 'code' => 'TI', 'name' => 'Dobel', 'degree' => 's1'])
        ->assertSessionHasErrors('code');
    $this->post('/admin/organization/study-programs', ['organization_id' => $org, 'code' => 'SI', 'name' => 'Sistem Informasi', 'degree' => 'x9'])
        ->assertSessionHasErrors('degree');
    $this->post('/admin/organization/study-programs', ['organization_id' => $org, 'code' => 'SI', 'name' => 'Sistem Informasi', 'degree' => 's1'])
        ->assertRedirect();

    expect(StudyProgram::count())->toBe(2)
        ->and(StudyProgram::where('code', 'SI')->value('organization_id'))->toBe($org);
});

it('does not leak soft-deleted rows and treats their codes as taken', function (): void {
    $this->actingAs($this->admin);
    $i = Organization::create(['code' => 'OLD', 'name' => 'Lama']);
    $i->delete();

    $this->get('/admin/organization/organizations')->assertInertia(fn ($page) => $page->has('items.data', 0));
    $this->post('/admin/organization/organizations', ['code' => 'OLD', 'name' => 'Baru'])->assertSessionHasErrors('code');
    $this->get("/admin/organization/organizations/{$i->id}/edit")->assertNotFound();
});

it('filters study programs by organization and sorts only by whitelisted columns', function (): void {
    $s = makeStructure();
    $other = Organization::create(['code' => 'LAIN', 'name' => 'Lain']);
    StudyProgram::create(['organization_id' => $other->id, 'code' => 'EK', 'name' => 'Ekonomi', 'degree' => 's1']);

    $this->actingAs($this->admin)->get("/admin/organization/study-programs?organization_id={$s['organization']->id}")
        ->assertInertia(fn ($page) => $page->has('items.data', 1)->where('items.data.0.code', 'TI'));

    // kolom tidak dikenal tidak boleh menjadi ORDER BY
    $this->get('/admin/organization/study-programs?sort=password;drop')->assertOk();
});
