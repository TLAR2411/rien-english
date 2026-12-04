<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoutePermissionTest extends TestCase
{
    use RefreshDatabase;

    public static function guardedRoutes(): array
    {
        return [
            ['post', 'users-permission'],
            ['post', 'users-change-password'],
            ['post', 'users-change-username-email'],
            ['post', 'users-link-user'],
            ['get', 'users-show'],
            ['post', 'cache-clear'],
            ['post', 'log-viewer-list'],
            ['post', 'export-excel'],
            ['patch', 'branches-disable/1'],
            ['patch', 'provinces-disable/1'],
            ['patch', 'districts-disable/1'],
            ['patch', 'communes-disable/1'],
            ['patch', 'villages-disable/1'],
        ];
    }

    #[DataProvider('guardedRoutes')]
    public function test_route_needs_a_permission(string $method, string $uri): void
    {
        Passport::actingAs($this->makeUser($this->makeBranch($this->makeCompany())));

        $this->json($method, "/api/web/{$uri}")->assertForbidden();
    }

    public function test_cannot_escalate_by_setting_own_permissions(): void
    {
        $user = $this->makeUser($this->makeBranch($this->makeCompany()));
        Passport::actingAs($user);

        $this->postJson('/api/web/users-permission', ['id' => $user->id, 'permissions' => [1]])->assertForbidden();
        $this->assertSame(0, $user->permissions()->count());
    }

    public function test_only_a_super_user_can_change_a_super_users_password(): void
    {
        $branch = $this->makeBranch($this->makeCompany());
        $super = $this->makeUser($branch, ['is_super' => true]);
        $staff = $this->grant($this->makeUser($branch), 'change-password-users');
        Passport::actingAs($staff);

        $this->postJson('/api/web/users-change-password', ['id' => $super->id, 'password' => 'new-password-1'])->assertForbidden();

        $colleague = $this->makeUser($branch);
        $this->postJson('/api/web/users-change-password', ['id' => $colleague->id, 'password' => 'new-password-1'])->assertOk();
    }

    public function test_creating_a_user_cannot_set_is_super_or_wider_branch_access(): void
    {
        $branch = $this->makeBranch($this->makeCompany());
        $staff = $this->grant($this->makeUser($branch), 'add-users');
        Passport::actingAs($staff);
        $payload = [
            'name_kh' => 'New', 'name_en' => 'New Person', 'dob' => '2000-01-01', 'gender' => 'male',
            'role_id' => $staff->role_id, 'join_date' => '2026-01-01',
        ];
        $this->withHeader('X-Branch-Id', $branch->id);

        $this->postJson('/api/web/users', [...$payload, 'manage_branch' => 3])->assertForbidden();

        $this->postJson('/api/web/users', [...$payload, 'manage_branch' => 1, 'is_super' => true])->assertOk();
        $this->assertDatabaseHas('users', ['name_kh' => 'New', 'is_super' => false, 'branch_id' => $branch->id]);
    }

    public function test_public_proxy_refuses_other_hosts(): void
    {
        $this->get('/h2c-proxy?url='.urlencode('http://169.254.169.254/latest/meta-data/'))->assertForbidden();
        $this->get('/h2c-proxy?url='.urlencode('file:///etc/passwd'))->assertStatus(400);
    }

    /** QA: delete, disable and "link user" also protect a super user (like change password) */
    public function test_a_non_super_admin_cannot_delete_disable_or_link_a_super_user(): void
    {
        $branch = $this->makeBranch($this->makeCompany());
        $super = $this->makeUser($branch, ['is_super' => true]);
        $staff = $this->grant($this->makeUser($branch), 'delete-users', 'change-active-users', 'add-users');
        Passport::actingAs($staff);

        $this->deleteJson("/api/web/users/{$super->id}")->assertForbidden();
        $this->patchJson("/api/web/users-disable/{$super->id}")->assertForbidden();
        $this->postJson('/api/web/users-link-user', ['id' => $super->id, 'branch_id' => $branch->id, 'manage_branch' => 1, 'role_id' => $staff->role_id])
            ->assertForbidden();

        $this->assertModelExists($super);
        $this->assertTrue((bool) $super->refresh()->is_active);
    }

    /** QA: the profile page is open to teachers, so they can change their own password */
    public function test_a_teacher_can_change_their_own_password(): void
    {
        $branch = $this->makeBranch($this->makeCompany());
        $teacher = $this->makeUser($branch, ['password' => \Illuminate\Support\Facades\Hash::make('old-password-1')], 'teacher');
        Passport::actingAs($teacher);

        $this->postJson('/api/web/users-password', [
            'old_password' => 'old-password-1', 'new_password' => 'new-password-1', 'new_password_confirmation' => 'new-password-1',
        ])->assertOk();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('new-password-1', $teacher->refresh()->password));
    }

    /** QA: the activity log never keeps a password hash */
    public function test_the_activity_log_does_not_keep_passwords(): void
    {
        $user = $this->makeUser($this->makeBranch($this->makeCompany()));
        $user->update(['password' => 'another-password-1']);

        $logged = \Spatie\Activitylog\Models\Activity::where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)->get();
        $this->assertNotEmpty($logged);
        $this->assertStringNotContainsString('"password"', $logged->toJson());
    }

    /** QA: a student whose username is "default" (default@…) does not break "Add user" */
    public function test_adding_a_user_works_when_a_student_is_called_default(): void
    {
        $branch = $this->makeBranch($this->makeCompany());
        $this->makeUser($branch, ['username' => 'default'], 'student');
        $staff = $this->grant($this->makeUser($branch), 'add-users');
        Passport::actingAs($staff);
        $this->withHeader('X-Branch-Id', $branch->id);

        $this->postJson('/api/web/users', [
            'name_kh' => 'New', 'name_en' => 'New Person', 'dob' => '2000-01-01', 'gender' => 'male',
            'role_id' => $staff->role_id, 'join_date' => '2026-01-01', 'manage_branch' => 1,
        ])->assertOk();
        $this->assertDatabaseHas('users', ['name_kh' => 'New', 'branch_id' => $branch->id]);
    }

    /** QA: the image resize only accepts known fit / format values, so they cannot pick the saved file's folder or type */
    public function test_image_resize_ignores_unknown_fit_and_format(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $png = \Illuminate\Http\UploadedFile::fake()->image('photo.png', 40, 40);
        \Illuminate\Support\Facades\Storage::disk('public')->putFileAs('users/images', $png, 'photo.png');

        $this->get('/api/web/img?url=/storage/users/images/photo.png&w=99999&h=20&fit=../avatars/x&fmt=php')
            ->assertOk()->assertHeader('Content-Type', 'image/webp');

        $files = \Illuminate\Support\Facades\Storage::disk('public')->allFiles();
        $this->assertContains('thumbs/inside_2000x20/photo.webp', $files);
        $this->assertSame([], array_values(array_filter($files, fn ($f) => str_contains($f, 'avatars') || str_ends_with($f, '.php'))));
    }
}
