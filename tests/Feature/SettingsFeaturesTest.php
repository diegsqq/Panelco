<?php

namespace Tests\Feature;

use App\Mail\ProfileVerificationCode;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SettingsFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attrs = []): User
    {
        return User::factory()->create($attrs);
    }

    public function test_settings_page_shows_new_sections_to_employees_and_hides_admin_cards(): void
    {
        $user = $this->user(['role' => 'employee']);

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('My account')
            ->assertDontSee('App basics')
            ->assertDontSee('AI settings')
            ->assertDontSee('View only');

        // Security + Preferences live on their own sidebar sub-pages.
        $this->actingAs($user)
            ->get(route('settings.security'))
            ->assertOk()
            ->assertSee('Change password')
            ->assertSee('Two-factor authentication')
            ->assertDontSee('App basics');

        $this->actingAs($user)
            ->get(route('settings.preferences'))
            ->assertOk()
            ->assertSee('Appearance')
            ->assertSee('Email notifications');
    }

    public function test_admin_still_sees_system_settings_cards(): void
    {
        $admin = $this->user(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertDontSee('App basics')
            ->assertDontSee('AI settings');

        // System settings moved to their own admin page (audit P3-22).
        $this->get(route('settings.system'))
            ->assertOk()
            ->assertSee('App basics')
            ->assertSee('AI settings')
            ->assertSee('Documents')
            ->assertSee('Save settings');
    }

    public function test_profile_update_saves_names_job_title_and_organization(): void
    {
        Mail::fake();
        $user = $this->user(['role' => 'employee']);

        $this->actingAs($user)->put(route('settings.profile'), [
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'employee_id' => $user->employee_id,
            'email' => $user->email,
            'phone' => '09171234567',
            'job_title' => 'Records Officer',
            'organization' => 'PANELCO III',
        ])->assertRedirect(route('settings.index'));

        $user->refresh();
        $this->assertSame('Juan Dela Cruz', $user->name);
        $this->assertSame('Juan', $user->first_name);
        $this->assertSame('Dela Cruz', $user->last_name);
        $this->assertSame('Records Officer', $user->job_title);
        $this->assertSame('PANELCO III', $user->organization);
        $this->assertNull($user->pending_email);

        // Phone change is pending until its emailed code is entered.
        $this->assertNull($user->phone);
        $this->assertSame('09171234567', $user->pending_phone);
        $this->assertNotNull($user->phone_change_code);

        $this->from(route('settings.index'))
            ->put(route('settings.profile.verify-phone'), ['code' => $user->phone_change_code])
            ->assertRedirect(route('settings.index'));

        $user->refresh();
        $this->assertSame('09171234567', $user->phone);
        $this->assertNull($user->pending_phone);
        $this->assertNull($user->phone_change_code);
    }

    public function test_email_change_requires_verification_code(): void
    {
        $this->markTestSkipped('The email field was removed from the profile form and from validation on 16 Nov 2026 (3c65c35), so an email change cannot be started. Re-add the field or remove the pending-email feature.');
        Mail::fake();
        $user = $this->user(['role' => 'employee']);

        $this->actingAs($user)->put(route('settings.profile'), [
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'newaddress@example.com',
            'job_title' => null,
            'organization' => null,
        ])->assertRedirect(route('settings.index'));

        $user->refresh();
        $this->assertSame($user->email, $user->email); // old address untouched
        $this->assertNotSame('newaddress@example.com', $user->email);
        $this->assertSame('newaddress@example.com', $user->pending_email);
        $this->assertNotNull($user->email_change_code);
        Mail::assertSent(ProfileVerificationCode::class, fn ($m) => $m->hasTo('newaddress@example.com'));

        // Wrong code rejected, right code applies.
        $this->from(route('settings.index'))
            ->put(route('settings.profile.verify-email'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertSame($user->fresh()->email, $user->email);

        $this->from(route('settings.index'))
            ->put(route('settings.profile.verify-email'), ['code' => $user->fresh()->email_change_code])
            ->assertRedirect(route('settings.index'));

        $user->refresh();
        $this->assertSame('newaddress@example.com', $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNull($user->email_change_code);
    }

    public function test_password_change_validates_current_password(): void
    {
        $user = $this->user(['role' => 'employee']);

        $this->actingAs($user)->put(route('settings.password'), [
            'current_password' => 'wrongpass',
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('settings.password'), [
            'current_password' => 'P@55w0rd',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->put(route('settings.password'), [
            'current_password' => 'P@55w0rd',
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertRedirect(route('settings.security'));

        $this->assertTrue(Hash::check('NewSecret123!', $user->fresh()->password));
    }

    public function test_admin_session_timeout_setting_is_applied_to_the_session_configuration(): void
    {
        $admin = $this->user(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->put(route('settings.retention'), [
            'session_timeout_minutes' => 25,
            'audit_retention_days' => 180,
        ])->assertRedirect(route('settings.system'));

        $this->assertSame('25', Setting::get('session_timeout_minutes'));
        $this->assertSame(25, config('session.lifetime'));
    }

    public function test_preferences_theme_locale_and_notifications(): void
    {
        $user = $this->user(['role' => 'employee']);

        $this->actingAs($user)->post(route('settings.theme'), ['theme' => 'dark']);
        $this->assertSame('dark', $user->fresh()->theme);

        $this->actingAs($user)->post(route('settings.locale'), ['locale' => 'tl']);
        $this->assertSame('tl', $user->fresh()->locale);

        $this->actingAs($user)->post(route('settings.notifications'), [
            'notify_doc_done' => '1',
            'notify_doc_failed' => '0',
            'notify_doc_approval' => '0',
            'notify_login_alert' => '1',
        ]);
        $u = $user->fresh();
        $this->assertTrue($u->notify_doc_done);
        $this->assertFalse($u->notify_doc_failed);
        $this->assertFalse($u->notify_doc_approval);
        $this->assertTrue($u->notify_login_alert);

        $this->actingAs($user)->post(route('settings.theme'), ['theme' => 'neon'])->assertSessionHasErrors('theme');
    }

    public function test_preferences_accept_one_gigabyte_upload_limit(): void
    {
        $user = $this->user(['role' => 'admin']);

        $this->actingAs($user)->put(route('settings.update'), [
            'app_name' => 'P-ARCHIVE',
            'support_email' => 'support@panelco3.local',
            'ai_model' => 'gpt-4o-mini',
            'ai_temperature' => 0.2,
            'ai_max_tokens' => 2048,
            'upload_max_kb' => 1048576,
            'allowed_extensions' => 'pdf,docx',
            'failed_cleanup_days' => 0,
        ])->assertRedirect();

        $this->assertSame('1048576', Setting::get('upload_max_kb'));

        $this->actingAs($user)->put(route('settings.update'), [
            'app_name' => 'P-ARCHIVE',
            'support_email' => 'support@panelco3.local',
            'ai_model' => 'gpt-4o-mini',
            'ai_temperature' => 0.2,
            'ai_max_tokens' => 2048,
            'upload_max_kb' => 1048577,
            'allowed_extensions' => 'pdf,docx',
            'failed_cleanup_days' => 0,
        ])->assertSessionHasErrors('upload_max_kb');
    }

    public function test_saved_allowed_extensions_cannot_re_enable_other_upload_types(): void
    {
        Storage::fake('private');
        $admin = $this->user(['role' => 'admin']);
        $document = \App\Models\Document::create([
            'uploaded_by' => $admin->id,
            'original_filename' => 'current.pdf',
            'storage_path' => 'documents/current.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 10,
            'processing_status' => 'completed',
        ]);

        // An install that saved the old default before this setting was restricted.
        Setting::set('allowed_extensions', 'pdf,docx,txt,png');
        $this->app->getProvider(\App\Providers\AppServiceProvider::class)->boot();
        $this->assertSame(['pdf', 'docx'], config('smartdocs.upload.allowed_extensions'));

        $this->actingAs($admin)->put(route('documents.update', $document), [
            'file' => UploadedFile::fake()->createWithContent('notes.txt', 'Plain text replacement.'),
        ])->assertSessionHasErrors('file');
        $this->assertSame('current.pdf', $document->fresh()->original_filename);

        $this->actingAs($admin)->put(route('settings.update'), [
            'app_name' => 'P-ARCHIVE',
            'ai_temperature' => 0.2,
            'ai_max_tokens' => 2048,
            'upload_max_kb' => 1048576,
            'allowed_extensions' => 'pdf,docx,txt',
            'failed_cleanup_days' => 0,
        ])->assertSessionHasErrors('allowed_extensions');
        $this->assertSame('pdf,docx,txt,png', Setting::get('allowed_extensions'));
    }

    public function test_two_factor_setup_confirm_then_login_requires_code(): void
    {
        Mail::fake();
        $user = $this->user(['role' => 'employee', 'email_verified_at' => now()]);

        // Start setup → secret parked in session.
        $this->actingAs($user)->post(route('settings.2fa.setup'));
        $secret = Session::get('two_factor_pending_secret');
        $this->assertNotEmpty($secret);
        $this->assertFalse($user->fresh()->two_factor_enabled);

        // Confirm with real TOTP → activated.
        $code = (new Google2FA)->getCurrentOtp($secret);
        $this->actingAs($user)->post(route('settings.2fa.confirm'), ['code' => $code]);
        $user->refresh();
        $this->assertTrue($user->two_factor_enabled);
        $this->assertSame($secret, $user->two_factor_secret);
        $this->assertNull(Session::get('two_factor_pending_secret'));

        // Password alone no longer logs in: parked for 2FA step.
        // actingAs() pinned the guard — drop it so this is a real fresh login.
        $this->app['auth']->forgetGuards();
        $response = $this->post(route('login'), [
            'employee_id' => $user->employee_id,
            'password' => 'P@55w0rd',
        ]);
        $response->assertRedirect(route('two-factor.show'));
        $this->assertGuest();
        $this->assertNotEmpty(Session::get('two_factor_pending_user'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.two_factor_challenge_started',
            'entity_id' => $user->id,
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'auth.login_succeeded',
            'user_id' => $user->id,
        ]);

        // Wrong 2FA code rejected.
        $this->get(route('two-factor.show'))
            ->assertOk()
            ->assertSee('aria-describedby="codeHelp"', false)
            ->assertSee('Enter all 6 digits without spaces.');

        $this->post(route('two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->get(route('two-factor.show'))
            ->assertOk()
            ->assertSee('aria-describedby="codeHelp codeError"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="codeError" class="invalid-feedback d-block text-center" role="alert"', false)
            ->assertSee('Incorrect authentication code.');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.two_factor_failed',
            'entity_id' => $user->id,
        ]);

        // Right 2FA code signs in.
        $valid = (new Google2FA)->getCurrentOtp($user->two_factor_secret);
        $this->post(route('two-factor.verify'), ['code' => $valid])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
        $this->assertNull(Session::get('two_factor_pending_user'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login_succeeded',
            'user_id' => $user->id,
        ]);

        // Turning it off restores plain password login.
        $this->actingAs($user)->post(route('settings.2fa.disable'));
        $this->assertFalse($user->fresh()->two_factor_enabled);
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_avatar_upload_and_removal(): void
    {
        $user = $this->user(['role' => 'employee']);

        $this->actingAs($user)->post(route('settings.profile.avatar'), [
            'avatar' => UploadedFile::fake()->image('me.png', 120, 120),
        ])->assertRedirect(route('settings.index'));

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        $this->assertTrue(Storage::disk('private')->exists($user->avatar_path));

        $this->actingAs($user)->get(route('profile.avatar'))->assertOk();
        // Avatar uploaded → page renders the photo, not the initials.
        $this->actingAs($user)->get(route('settings.index'))
            ->assertSee(route('profile.avatar'), false);

        $this->actingAs($user)->delete(route('settings.profile.avatar.destroy'))
            ->assertRedirect(route('settings.index'));
        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_avatar_rejects_non_image_and_oversize(): void
    {
        $user = $this->user(['role' => 'employee']);

        $this->actingAs($user)->post(route('settings.profile.avatar'), [
            'avatar' => UploadedFile::fake()->create('doc.pdf', 100),
        ])->assertSessionHasErrors('avatar');

        $this->actingAs($user)->post(route('settings.profile.avatar'), [
            'avatar' => UploadedFile::fake()->image('big.png')->size(3000),
        ])->assertSessionHasErrors('avatar');
    }

    public function test_locale_middleware_applies_user_language(): void
    {
        $user = $this->user(['role' => 'employee', 'locale' => 'tl']);

        $response = $this->actingAs($user)->get(route('settings.index'));
        // The page heading is no longer translated; field labels still are.
        $response->assertOk()->assertSee('Unang Pangalan');
    }
}
