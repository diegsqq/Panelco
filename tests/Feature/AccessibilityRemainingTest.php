<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessibilityRemainingTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_index_binds_labels_to_inputs_and_labels_verification_code_input(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'pending_email' => 'verify@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('for="settingsFirstName"', false)
            ->assertSee('id="settingsFirstName"', false)
            ->assertSee('for="settingsLastName"', false)
            ->assertSee('id="settingsLastName"', false)
            // Email, contact number and job title were removed from this form on 16 Nov 2026 (3c65c35).
            ->assertSee('for="settingsEmployeeId"', false)
            ->assertSee('id="settingsEmployeeId"', false)
            ->assertSee('for="settingsOrganization"', false)
            ->assertSee('id="settingsOrganization"', false)
            ->assertSee('aria-label="6-digit verification code"', false);
    }

    public function test_saving_profile_keeps_fields_the_form_no_longer_shows(): void
    {
        $user = User::factory()->create(['job_title' => 'Records Officer', 'phone' => '09171234567']);

        $this->actingAs($user)->put(route('settings.profile'), [
            'first_name' => 'Ana',
            'last_name' => 'Cruz',
            'employee_id' => $user->employee_id ?? '12345',
            'organization' => 'PANELCO III',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Records Officer', $user->job_title);
        $this->assertSame('09171234567', $user->phone);
        $this->assertNull($user->pending_phone);
    }

    public function test_settings_preferences_labels_and_keyboard_operable_ai_pills(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('settings.preferences'))
            ->assertOk()
            ->assertSee('aria-label="Interface language"', false);

        // System settings moved to their own admin page (audit P3-22).
        $this->actingAs($admin)
            ->get(route('settings.system'))
            ->assertOk()
            ->assertSee('for="settingsAppName"', false)
            ->assertSee('id="settingsAppName"', false)
            ->assertSee('for="settingsAiModel"', false)
            ->assertSee('id="settingsAiModel"', false)
            ->assertSee('for="settingsUploadMaxKb"', false)
            ->assertSee('id="settingsUploadMaxKb"', false)
            ->assertSee('role="checkbox"', false)
            ->assertSee('tabindex="0"', false)
            ->assertSee('id="aiChatPill"', false);
    }

    public function test_admin_users_index_modal_and_labels_are_accessible(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('role="dialog" aria-modal="true" aria-labelledby="newUserModalLabel"', false)
            ->assertSee('id="newUserModalLabel"', false)
            ->assertSee('for="newUserName"', false)
            ->assertSee('id="newUserName"', false)
            ->assertSee('for="newUserIdNumber"', false)
            ->assertSee('id="newUserIdNumber"', false)
            ->assertSee('for="newUserRole"', false)
            ->assertSee('id="newUserRole"', false)
            ->assertSee('data-pw-target="newUserPw"', false)
            ->assertSee('data-pw-target="newUserPwConfirm"', false)
            ->assertSee('aria-label="Show password"', false)
            ->assertSee('for="newUserDepartment"', false)
            ->assertSee('id="newUserDepartment"', false)
            ->assertSee('<th scope="col">Name</th>', false)
            ->assertSee('<span class="visually-hidden">Actions</span>', false);
    }

    public function test_admin_users_create_binds_labels_to_inputs(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('for="userName"', false)
            ->assertSee('id="userName"', false)
            ->assertSee('for="userEmployeeId"', false)
            ->assertSee('id="userEmployeeId"', false)
            ->assertSee('for="standalonePw"', false)
            ->assertSee('id="standalonePw"', false)
            ->assertSee('data-pw-target="standalonePw"', false)
            ->assertSee('data-pw-target="standalonePwConfirm"', false)
            ->assertSee('for="userRole"', false)
            ->assertSee('id="userRole"', false)
            ->assertSee('for="userDepartment"', false)
            ->assertSee('id="userDepartment"', false);
    }

    public function test_documents_trash_uses_column_scopes(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('documents.trash'))
            ->assertOk()
            ->assertSee('<th scope="col">Document</th>', false)
            ->assertSee('<th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>', false);
    }

    public function test_document_edit_validation_errors_are_programmatically_associated_with_fields(): void
    {
        $this->seed();
        $employee = User::where('email', 'employee@panelco3.local')->firstOrFail();
        $document = Document::create([
            'uploaded_by' => $employee->id,
            'title' => 'Edit validation document',
            'original_filename' => 'edit-validation.pdf',
            'storage_path' => 'documents/edit-validation.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 64,
            'processing_status' => 'completed',
        ]);

        $this->actingAs($employee)
            ->from(route('documents.edit', $document))
            ->put(route('documents.update', $document), ['title' => str_repeat('x', 256)])
            ->assertSessionHasErrors('title');

        $this->get(route('documents.edit', $document))
            ->assertOk()
            ->assertSee('aria-describedby="titleHelp titleError"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="titleError" class="invalid-feedback d-block"', false);
    }
}
