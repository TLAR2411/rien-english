<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T36: the screen language (Khmer / English) is saved on the user's account. */
class LocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_student_and_teacher_save_their_language(): void
    {
        foreach (['student', 'teacher'] as $role) {
            $user = $this->userWithRole($role);
            Passport::actingAs($user);

            $this->putJson('/api/web/locale', ['locale' => 'en'])
                ->assertOk()
                ->assertJsonPath('data.locale', 'en');
            $this->assertSame('en', $user->fresh()->locale);

            $this->putJson('/api/web/locale', ['locale' => 'km'])->assertOk();
            $this->assertSame('km', $user->fresh()->locale);
        }
    }

    public function test_language_must_be_khmer_or_english_and_needs_login(): void
    {
        $this->putJson('/api/web/locale', ['locale' => 'en'])->assertUnauthorized();

        Passport::actingAs($this->userWithRole('student'));
        $this->putJson('/api/web/locale', ['locale' => 'fr'])->assertJsonValidationErrors('locale');
        $this->putJson('/api/web/locale', [])->assertJsonValidationErrors('locale');
    }
}
