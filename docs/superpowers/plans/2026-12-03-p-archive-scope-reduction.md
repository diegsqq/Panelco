# P-ARCHIVE Scope Reduction Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Cut P-ARCHIVE down to a centralized PDF/DOCX library with keyword search, read-only AI chat (per file and library-wide) and Word-based editing through new versions.

**Architecture:** Mostly deletion. Each task removes one feature end to end (routes, controller methods, services, views, nav links, tests) and ships its own migration that drops that feature's tables and columns. Document visibility, now spread over five copies of department logic, collapses onto the existing `Document::scopeVisibleTo` and a matching `DocumentPolicy::canAccess`.

**Tech Stack:** Laravel 12, PHP 8.2, SQLite, Blade + Vite, PHPUnit 11, PhpWord, dompdf, Tesseract OCR, Groq through `OpenAiCompatibleProvider`.

**Spec:** `docs/superpowers/specs/2026-12-03-p-archive-scope-design.md`

## Global Constraints

- Allowed upload types: extensions `pdf`, `docx`; MIME types `application/pdf`, `application/vnd.openxmlformats-officedocument.wordprocessingml.document`.
- Roles after this plan: `admin` and `employee` only (`User::ROLES`). The UI label for `employee` stays "Employee".
- The AI is called only from chat (`ChatController`). `ProcessDocument` must not call `AiProvider`.
- Chat never writes to a document, its file or its versions.
- Never cut: audit logging, 2FA, password reset requests, backups, health alerts, `SecurityAlert` emails, login alert emails.
- Removal migrations go in `database/migrations/2026_12_03_00000N_*.php`. Each `down()` re-adds the dropped columns and tables as nullable with no data. Use `Schema::hasColumn` / `Schema::hasTable` guards so the migration is safe on a database that never had a column.
- After every task: `php artisan test --compact` passes. The baseline before Task 1 is 320 passed, 2 skipped.
- Code comments, commits and docs in normal English. Commit messages end with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

1. A folder upload where every file is unsupported. Expected: no document created, a warning that lists each skipped file, redirect to the library, no 500 error. Test in Task 1.
2. A member opens a document shared to them through `authorizedUsers`. Today the policy denies employees before checking `authorizedUsers`, while the library scope shows the document. Expected: library, preview, download and chat retrieval all agree. Test in Task 8.
3. A new version of a different type: a PDF uploaded over a DOCX document, or the reverse. Expected: accepted, preview switches type, and the old version is still downloadable. Test in Task 5.
4. A chat prompt that asks for an edit ("replace X with Y in this document"). Expected: a text answer, and the document's `file_hash`, `version_number` and stored file are unchanged. Test in Task 4.
5. A database with existing `document_manager` users. Expected: after migration they are `employee`, can still log in, and the last-active-admin protection still works. Test in Task 9.

---

### Task 0: Branch and backup

**Files:** none.

- [ ] **Step 1: Create the work branch**

Run: `git checkout -b scope-reduction`
Expected: `Switched to a new branch 'scope-reduction'`

- [ ] **Step 2: Take an encrypted backup of the current database and files**

Run: `php artisan smartdocs:backup`, then `php artisan smartdocs:verify-backup`
Expected: the backup is created and verification reports success. Note the backup filename in the PR description.

---

### Task 1: Upload accepts PDF and DOCX only, skipping unsupported files

**Files:**
- Modify: `config/smartdocs.php` (`upload.allowed_mimes`, `upload.allowed_extensions`)
- Modify: `app/Http/Controllers/DocumentController.php` (`ALLOWED_MIMES` constant near line 35, `store()` lines 729-841)
- Modify: `app/Jobs/ProcessDocument.php` (`guessType()`)
- Modify: `resources/views/documents/create.blade.php:63-64` (`accept=".pdf,.docx"`), plus any upload copy that lists TXT, PNG or JPEG
- Test: `tests/Feature/Phase3UploadTest.php`

**Interfaces:**
- Produces: the `store()` flash keys `status` (count uploaded) and `warning`. `warning` now joins two sentences when both apply: `Skipped unsupported file(s): a.txt, b.png.` and the existing `Skipped identical file(s): ….`

- [ ] **Step 1: Write the failing tests**

```php
public function test_folder_upload_skips_unsupported_files_and_keeps_valid_ones(): void
{
    $this->seed(); Storage::fake('private'); Queue::fake();
    $emp = User::where('email', 'employee@panelco3.local')->firstOrFail();

    $this->actingAs($emp)->post(route('documents.store'), ['file' => [
        UploadedFile::fake()->create('memo.pdf', 10, 'application/pdf'),
        UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
        UploadedFile::fake()->create('photo.png', 1, 'image/png'),
    ]])->assertRedirect(route('documents.library'))
      ->assertSessionHas('warning', 'Skipped unsupported file(s): notes.txt, photo.png.');

    $this->assertSame(['memo.pdf'], Document::pluck('original_filename')->all());
}

public function test_upload_with_only_unsupported_files_creates_nothing(): void
{
    // same setup; post only notes.txt
    // assertRedirect(route('documents.library'));
    // assertSessionHas('warning', 'No new documents were uploaded. Skipped unsupported file(s): notes.txt.');
    // assertSame(0, Document::count());
}
```

Update every existing test in the suite that uploads `.txt`, `.png` or `.jpg` to use a `.pdf` or `.docx` fake. Find them with `grep -rln "\.txt'\|\.png'\|\.jpg'" tests`. Avatar and content-image tests are out of scope; leave them.

- [ ] **Step 2: Run the tests and confirm they fail**

Run: `php artisan test --filter=Phase3UploadTest`
Expected: the two new tests FAIL. Today `store()` returns back with an `Unsupported file type` error.

- [ ] **Step 3: Implement**

- In `config/smartdocs.php` and `DocumentController::ALLOWED_MIMES`, keep only the two Global Constraints MIME types and extensions.
- In `store()`, an unsupported MIME type does `$unsupported[] = $originalName; continue;` instead of returning. Build `warning` from `$unsupported` and `$duplicates`; `No new documents were uploaded. ` prefixes it only when `$count === 0`.
- The size-limit error keeps returning early: it is a validation failure, not a skip.
- `guessType()` keeps only the `pdf` and `docx` arms.

- [ ] **Step 4: Run the tests and confirm they pass**

Run: `php artisan test --compact`
Expected: all pass.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "feat: limit uploads to PDF and DOCX and skip unsupported files"
```

---

### Task 2: Convert in-app edited content into DOCX versions

Must run before Task 5 deletes the editor, so no edit is lost.

**Files:**
- Create: `app/Console/Commands/BakeEditedContent.php` (signature `smartdocs:bake-edited-content`)
- Test: `tests/Feature/BakeEditedContentTest.php`

**Interfaces:**
- Consumes: `DocumentDocxExporter::export(Document $document): string` (DOCX binary).
- Produces: for each document with non-empty `content`, `content_header` or `content_footer`, a new current version is stored. The old file is preserved as a `DocumentVersion`, the document points at the exported `.docx`, and `content`, `content_header`, `content_footer` are set to `null`. Task 5's migration relies on those columns being empty.

- [ ] **Step 1: Write the failing test**

`test_bake_turns_edited_content_into_a_new_docx_version`: create a document with `content = '<p>Edited body</p>'` and `version_number = 1` on a faked `private` disk. Run `$this->artisan('smartdocs:bake-edited-content')->assertSuccessful()`. Assert:
- `version_number === 2`;
- `content === null`;
- `mime_type` is the DOCX MIME type;
- one `DocumentVersion` row with `version_number = 1` and the old `storage_path`;
- the new file exists on the disk;
- an `AuditLog` row with `action = 'document.content_baked'`.

`test_bake_is_a_no_op_when_no_document_has_edited_content`: the command succeeds and creates no versions.

- [ ] **Step 2: Run the test and confirm it fails**

Run: `php artisan test --filter=BakeEditedContentTest`
Expected: FAIL. The command is not defined.

- [ ] **Step 3: Implement**

Follow the version-creation block in `DocumentController::update()` (lines 362-417): the same `DocumentVersion::create` fields, the same transaction, and delete the new file if the transaction throws. Store the file under `documents/Y/m/<uuid>.docx` on the `private` disk. Set `original_filename` to the old name with a `.docx` extension, and set `processing_status = 'pending'`. Dispatch `ProcessDocument` for each converted document. Print one line per document and a total.

- [ ] **Step 4: Run the tests and confirm they pass, then run the command on the local database**

Run: `php artisan test --filter=BakeEditedContentTest`, then `php artisan smartdocs:bake-edited-content`
Expected: tests PASS. The command prints how many documents were converted.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "feat: add command converting in-app edits into DOCX versions"
```

---

### Task 3: Upload processing without AI, departments or status emails

**Files:**
- Modify: `app/Jobs/ProcessDocument.php`
- Modify: `app/Console/Commands/BackfillSuggestions.php` (only if it uses `DepartmentRecommender`; remove that part)
- Test: `tests/Feature/Phase5AiTest.php`, `tests/Feature/Phase4ExtractionTest.php`

**Interfaces:**
- Produces: `ProcessDocument::handle(DocumentExtractionService $extractor, DocumentChunker $chunker, UploadSuggester $suggester): void`. Keywords always come from `fallbackKeywords()`. `summary` stays `null`. Category suggestions come from `UploadSuggester::suggestFromText()` only.

- [ ] **Step 1: Write the failing test**

`test_processing_never_calls_the_ai_provider`: bind a Mockery `AiProvider` mock with `shouldNotReceive('analyze', 'classify')` and `available()` returning `true`. Run `ProcessDocument` on a seeded DOCX. Assert `processing_status === 'completed'` and `keywords` is not empty.

Delete the tests that assert the AI summary or AI classification on upload. Find them with `grep -n "summary\|classify\|analyze" tests/Feature/Phase5AiTest.php tests/Feature/Phase4ExtractionTest.php`. Delete the tests that assert `DocumentStatusNotification` is sent.

- [ ] **Step 2: Run the test and confirm it fails**

Run: `php artisan test --filter=test_processing_never_calls_the_ai_provider`
Expected: FAIL. `analyze` was called.

- [ ] **Step 3: Implement**

In `handle()`:
- remove the `AiProvider` and `DepartmentRecommender` parameters;
- remove the `if ($ai->available())` block;
- remove the `suggested_department_*` and `department_classification_confidence` keys, and the uploader-department fallback block;
- remove `notifyUploader()` and both of its calls.

Delete `app/Services/DepartmentRecommender.php` once nothing references it.

- [ ] **Step 4: Run the full suite**

Run: `php artisan test --compact`
Expected: all pass.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "refactor: stop calling AI and department rules during upload processing"
```

---

### Task 4: Read-only chat

**Files:**
- Modify: `app/Http/Controllers/ChatController.php` (remove the `applyEditPlan` call at line 183, `generateAnswer()`'s `DocumentEditService` branch near line 289, `applyEditPlanPublic()`, `applyEditPlan()`, `patchDocxFile()`)
- Delete: `app/Services/DocumentEditService.php`, `app/Services/DocxPatcher.php`
- Modify: `resources/views/chat/show.blade.php` (any "edited" or "applied" UI)
- Test: `tests/Feature/Phase7ChatTest.php`

**Interfaces:**
- Produces: `generateAnswer(...)` returns an array with no `edit` key.

- [ ] **Step 1: Write the failing test**

`test_edit_request_in_chat_does_not_change_the_document`: fake the AI provider and have it return a reply that includes an edit plan, in the shape `DocumentEditService` handled. POST to `documents.ask` with `question = 'Replace "budget" with "allocation" in this document'`. Assert:
- the response is 200 with an `answer`;
- the document's `file_hash`, `version_number` and the bytes at `storage_path` are unchanged;
- `DocumentVersion::count()` is unchanged.

Delete the chat tests that assert edits are applied (`grep -n "edit" tests/Feature/Phase7ChatTest.php`).

- [ ] **Step 2: Run the test and confirm it fails**

Run: `php artisan test --filter=test_edit_request_in_chat_does_not_change_the_document`
Expected: FAIL. A version was created or the hash changed.

- [ ] **Step 3: Implement the deletions listed under Files**

- [ ] **Step 4: Run the full suite**

Run: `php artisan test --compact`
Expected: all pass.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "refactor: make chat read-only and remove AI document editing"
```

---

### Task 5: Remove OnlyOffice and the in-browser editor; edit by download and new version

**Files:**
- Delete:
  - `app/Http/Controllers/OnlyOfficeController.php`
  - `app/Services/OnlyOffice/Jwt.php`
  - `config/onlyoffice.php`
  - `docker-compose.onlyoffice.yml`
  - `docs/ONLYOFFICE.md`
  - `app/Services/DocumentDocxExporter.php`
  - `app/Services/DocumentContentSanitizer.php`
  - `app/Services/DocumentPdfRenderer.php`
  - `app/Console/Commands/BakeEditedContent.php` and its test
  - views `documents/onlyoffice.blade.php`, `documents/edit-content.blade.php`, `documents/print.blade.php`
  - tests `OnlyOfficeIntegrationTest.php`, `DocumentContentEditingTest.php`, `tests/Unit/DocumentContentSanitizerTest.php`
- Modify:
  - `routes/web.php`: drop routes 33-41 (`edit-content`, `onlyoffice`, `update-content`, `content-images`, `content-image`, `content-docx`, `content-pdf`, `content-pdf-selection`, `print`) and lines 141-152.
  - `DocumentController`: delete `editContent`, `editWord`, `updateContent`, `exportContentDocx`, `printPage`, `exportContentPdf`, `exportContentSelectionPdf`, `storeContentImage`, `contentImage`, `onlyOfficeReachable`.
  - `DocumentController::update()` now redirects to `documents.preview`.
  - `DocumentController::preview()` DOCX branch: always `$previewType = 'html'`, `$previewSource = route('documents.preview-html', $document)`.
  - `DocumentController::previewHtml()`: render the original DOCX from private storage with PhpWord's HTML writer, reusing the temp-file block from `toPdf()` lines 1052-1064. Respond with headers `Content-Security-Policy: sandbox; default-src 'none'; img-src data:; style-src 'unsafe-inline'` and `X-Frame-Options: SAMEORIGIN`.
  - `app/Services/DocumentRetrievalService.php` near line 161: drop the "edited content wins" branch and use chunks only.
  - `resources/views/documents/preview.blade.php`: drop the `onlyoffice` branch. Add buttons "Download to edit" (`documents.download`) and "Upload new version" (`documents.edit`).
  - `resources/views/documents/edit.blade.php`: the file input accepts `.pdf,.docx`. Its help text is "Edit the file in Word, then upload it here to save a new version."
  - `.env.example`: remove the `ONLYOFFICE_*` lines.
- Create: `database/migrations/2026_12_03_000001_drop_document_content_editor_columns.php`
- Test: `tests/Feature/DocumentPreviewTest.php`, `tests/Feature/DocumentVersionHistoryTest.php`

**Interfaces:**
- Consumes: Task 2 left `content`, `content_header` and `content_footer` empty.
- Produces: the dropped `documents` columns `content`, `content_header`, `content_footer`, `content_updated_at`, `content_updated_by`, `page_paper`, `page_orientation`, `page_margins`. Remove them from `Document::$fillable`, `casts()` and `contentEditor()`.

- [ ] **Step 1: Write the failing tests**

- `test_docx_preview_renders_original_file_as_sandboxed_html`: upload a real DOCX built with PhpWord containing "Network inventory" to the faked disk. GET `documents.preview-html`. Assert status 200, the body contains `Network inventory`, and the `Content-Security-Policy` header contains `sandbox`.
- `test_new_version_of_a_different_type_is_accepted_and_old_version_downloadable`: DOCX document v1. PUT `documents.update` with a PDF file. Assert `version_number === 2`, `mime_type === 'application/pdf'`, a redirect to `documents.preview`, and that `documents.versions.download` for v1 returns 200.
- `test_migration_refuses_to_drop_unsaved_edited_content`: `RefreshDatabase` has already dropped the column, so re-add `documents.content` with `Schema::table` in the test. Insert a document row with `content = '<p>x</p>'`. Run the migration's `up()`. Assert it throws `RuntimeException` with the message `Documents still hold in-app edited content. Run smartdocs:bake-edited-content from a build before this migration.` The command itself is deleted in this task. On a fresh deployment there is no edited content, so the guard never fires.

- [ ] **Step 2: Run the tests and confirm they fail**

Run: `php artisan test --filter="DocumentPreviewTest|DocumentVersionHistoryTest"`
Expected: FAIL. The preview uses the content or OnlyOffice path, and the update redirect goes to `edit-content`.

- [ ] **Step 3: Implement the changes listed under Files**

The migration's `up()` first throws the `RuntimeException` above if any row has non-empty `content`, `content_header` or `content_footer`. Only then does it drop the columns.

- [ ] **Step 4: Run the full suite and `npm run build`**

Run: `php artisan test --compact && npm run build`
Expected: all tests pass and the build has no missing-file errors. Remove any page CSS files under `resources/css/pages/` that belonged only to deleted views, along with their `vite.config.js` inputs.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "refactor: replace OnlyOffice and in-app editor with download and new-version editing"
```

---

### Task 6: Remove the approval workflow

**Files:**
- Modify: `routes/web.php`: drop the `approve-document`, `reject-document` and `workflow/submit|review|approve|reject|archive|assign` routes (lines 59-66). Keep `workflow/comments` (`documents.workflow-comment`); comments stay. Keep `approve` and `reject-classification`; they are category review.
- Modify: `DocumentController`: delete `approvals`, `approveDocument`, `rejectDocument`, `submitDocument`, `startDocumentReview`, `approveWorkflow`, `rejectWorkflow`, `archiveDocument`, `assignDocument`, `notifyWorkflowParticipants`, `notifyUploaderOfApproval`. In `update()`, remove the `approval_*` keys.
- Modify: `HomeController` lines 54-82: remove `pendingApprovals`, `pendingApprovalCount` and their view usage in `home.blade.php`.
- Modify: `resources/views/layouts/partials/nav.blade.php`: remove the approvals link.
- Delete: `app/Mail/DocumentApprovalNotification.php`, `resources/views/emails/document-approval.blade.php`, `tests/Feature/DocumentApprovalWorkflowTest.php`
- Create: `database/migrations/2026_12_03_000002_drop_document_approval_workflow_columns.php`. It drops these `documents` columns: `approval_status`, `approval_reviewed_at`, `approval_reviewed_by`, `approval_review_note`, `workflow_status`, `assigned_to`, `submitted_at`, `reviewed_at`, `reviewed_by`, `review_decision_note`. Drop foreign keys first where they exist.
- Modify: `Document`: remove those columns from `$fillable` and `casts()`; remove `approvalReviewer()`, `assignedTo()` and `reviewedBy()`.
- Test: `tests/Feature/DashboardVisibilityTest.php`

- [ ] **Step 1: Write the failing test**

`test_dashboard_has_no_pending_approvals_section`: an admin GETs `home` and sees status 200, `assertDontSee('Pending approval')`. Use the exact heading found in `home.blade.php`.

`test_workflow_routes_are_gone`: `$this->assertFalse(Route::has('documents.workflow-approve'))`.

- [ ] **Step 2: Run and confirm failure**

Run: `php artisan test --filter=DashboardVisibilityTest`
Expected: FAIL.

- [ ] **Step 3: Implement the changes listed under Files**

- [ ] **Step 4: Run the full suite**

Run: `php artisan migrate && php artisan test --compact`
Expected: the migration runs and all tests pass.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "refactor: remove document approval workflow"
```

---

### Task 7: Remove retention review and expiration dates

**Files:**
- Delete: `app/Http/Controllers/Admin/DocumentRetentionController.php`, `resources/views/admin/documents/retention-review.blade.php`, `tests/Feature/DocumentExpirationTest.php`
- Modify:
  - `routes/web.php:126`: drop the `documents.retention-review` route.
  - `DocumentController::update()`: drop the `expiration_date` rule and the payload key.
  - `resources/views/documents/edit.blade.php`: drop the expiration field.
  - `HomeController`: drop any expiring-soon query or widget.
  - `nav.blade.php`: drop the retention link.
  - `Document`: remove `expiration_date` from `$fillable` and `casts()`.
  - `docs/data-policy.md` §1: replace it with one paragraph saying expiration was removed on 2026-12-03 and nothing is archived or deleted automatically.
- Keep: `SettingsController` `audit_retention_days` and the backup retention in `LocalBackupService`. They are not document expiration.
- Create: `database/migrations/2026_12_03_000003_drop_document_expiration_date.php`
- Test: `tests/Feature/NavigationTest.php`

- [ ] **Step 1: Write the failing test**

`test_retention_review_route_is_gone`: `assertFalse(Route::has('admin.documents.retention-review'))`.

- [ ] **Step 2: Run and confirm failure**

- [ ] **Step 3: Implement the changes listed under Files**

- [ ] **Step 4: Run the full suite**

Run: `php artisan migrate && php artisan test --compact`
Expected: all pass.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "refactor: remove retention review and document expiration"
```

---

### Task 8: Remove departments; one visibility rule

**Files:**
- Delete:
  - `app/Http/Controllers/Admin/DepartmentController.php`
  - `resources/views/admin/departments/`
  - `app/Models/Department.php`
  - `app/Console/Commands/MergeDepartments.php`
  - `database/database.before-dept-merge-2026-12-02.sqlite`, after confirming with the user that it is not needed (it is an untracked local file)
- Modify:
  - `routes/web.php:134`: drop the `departments` resource.
  - `Document`: remove `department_id`, `suggested_department_id`, `suggested_department_reason` and `department_classification_confidence` from `$fillable` and `casts()`; remove `department()` and `suggestedDepartment()`.
  - `User`: remove `department_id` from `$fillable`; remove `department()`, `departments()` and `canAccessDepartment()`.
  - `DocumentPolicy::canAccess`: becomes exactly: admin → true; uploader → true; `access_level` in `['all_employees', 'link']` → true; `authorizedUsers` contains the user → true; else false.
  - `DocumentRetrievalService` (lines 52, 200-240, 317), `ChatController::hasPendingTitleMatch` (lines 615-630), `HomeController` (lines 60-77, 142-165, 247, 293): replace each department visibility block with `Document::visibleTo($user)`, or `whereHas('document', fn ($q) => $q->visibleTo($user))` for chunk queries. Remove the department distribution chart and the `suggested_department_id` filters.
  - `DocumentController`: remove `Department` from `edit()`, `store()` (`department_id`) and `update()`; remove the department filter in `filteredLibraryQuery()` and `export()`.
  - `Admin/UserController` and `admin/users/*` views: remove the department fields.
  - Views listed by `grep -rln department resources/views`: remove department columns, filters and labels.
  - `nav.blade.php`: remove the departments link.
  - `database/seeders/DatabaseSeeder.php`: remove `Department` creation and `department_id` assignment.
  - `app/Console/Commands/BenchmarkDocumentQueries.php`: remove department queries.
- Create: `database/migrations/2026_12_03_000004_drop_departments.php`. It drops the `documents` columns named under Interfaces, `users.department_id`, the `department_user` pivot and the `departments` table, in that order, dropping foreign keys first.
- Test: `tests/Feature/Phase8SecurityTest.php`

**Interfaces:**
- Produces: `Document::scopeVisibleTo(Builder $query, User $user): Builder` (unchanged) is the only list-visibility rule. `DocumentPolicy::canAccess` matches it, plus `link` documents opened directly.

- [ ] **Step 1: Write the failing tests**

- `test_document_shared_to_a_member_is_visible_everywhere`: member A uploads a private document and shares it with member B through `authorizedUsers`. As B: `documents.library` shows the title; `documents.preview` returns 200; `documents.download` returns 200; `DocumentRetrievalService` search for a word in the document returns its chunk.
- `test_private_document_of_another_member_is_hidden_everywhere`: the same four checks return missing, 403, 403 and no chunk.

Delete department tests: `grep -rln -i department tests`. Remove department assertions from shared tests; delete tests whose only subject is departments.

- [ ] **Step 2: Run and confirm failure**

Run: `php artisan test --filter=test_document_shared_to_a_member_is_visible_everywhere`
Expected: FAIL. The policy returns 403 for employees.

- [ ] **Step 3: Implement the changes listed under Files**

- [ ] **Step 4: Run the full suite and build**

Run: `php artisan migrate && php artisan test --compact && npm run build`
Expected: all pass.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "refactor: remove departments and unify document visibility"
```

---

### Task 9: Two roles; no per-category access

**Files:**
- Modify `User`: `ROLES = [self::ROLE_ADMIN, self::ROLE_EMPLOYEE]`. Delete `ROLE_MANAGER`, `isManager()`, its `roleLabel` arm and `authorizedCategories()`.
- Modify `DocumentPolicy`:
  - `update` → `canAccess` (any member who can view can upload a new version);
  - `delete` and `restore` → `isAdmin()`;
  - `approve` (category review) → `isAdmin()`.
- Modify `DocumentCategory`: remove `isVisibleTo()` / `scopeVisibleTo()` and the access columns from `$fillable`. Replace every caller (`grep -rn "isVisibleTo\|DocumentCategory::visibleTo" app`) with the plain query, or drop the `abort_unless` check.
- Modify `Admin/DocumentCategoryController` and `admin/categories/*` views: remove the access-level fields and user pickers.
- Modify every `isManager()` / `ROLE_MANAGER` caller (17 sites, `grep -rn "ROLE_MANAGER\|isManager()\|document_manager" app resources/views`). Manager-only branches become admin-only, except document update, which follows the new policy.
- Delete: `tests/Feature/CategoryAccessLevelTest.php`
- Create: `database/migrations/2026_12_03_000005_collapse_roles_and_category_access.php`. `up()` runs `UPDATE users SET role = 'employee' WHERE role = 'document_manager'`, then drops `category_user` and the category access columns added in `2026_11_27_000000_add_access_controls_to_document_categories.php`; read that file for the exact names. `down()` does not restore roles.
- Test: `tests/Feature/Phase9AdminTest.php`, `tests/Feature/Phase8SecurityTest.php`

- [ ] **Step 1: Write the failing tests**

- `test_migration_turns_document_managers_into_employees`: insert a user with `role = 'document_manager'`, run the migration `up()` again (its `hasTable`/`hasColumn` guards make the drops no-ops), assert `role === 'employee'`, then `actingAs` that user GETs `home` with 200.
- `test_last_active_admin_still_cannot_be_demoted`: the existing rule in `UserController` line 166, now with role `employee`.
- `test_member_cannot_delete_but_can_upload_new_version_of_visible_document`: a member gets 403 on `documents.destroy` for an `all_employees` document, and a redirect on `documents.update` with a file.
- `test_role_select_offers_only_admin_and_employee`: the admin user-create page does not contain `document_manager`.

- [ ] **Step 2: Run and confirm failure**

- [ ] **Step 3: Implement the changes listed under Files**

- [ ] **Step 4: Run the full suite**

Run: `php artisan migrate && php artisan test --compact`
Expected: all pass.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "refactor: collapse to admin and employee roles and drop category access rules"
```

---

### Task 10: Remove notifications; keep security email

**Files:**
- Delete:
  - `app/Http/Controllers/NotificationController.php`
  - `app/Models/Notification.php`
  - `resources/views/notifications/`
  - `app/Mail/DocumentStatusNotification.php`
  - `resources/views/emails/document-status.blade.php`
  - notification tests (`grep -rln "notifications\.\|Notification::" tests`)
- Modify:
  - `routes/web.php` lines 105-109: drop the `notifications.*` group and `settings.notifications`, but keep a login-alert toggle (see below).
  - `resources/views/layouts/app.blade.php`: remove the bell dropdown (around line 102).
  - `User`: remove `notifications()` and `unreadNotifications()`; remove `notify_doc_done`, `notify_doc_failed` and `notify_doc_approval` from `$fillable` and `casts()`. In `notifyAdminsOfPasswordChange`, remove the in-app `create`; keep the `SecurityAlert` mail.
  - `PasswordResetRequestController` lines 82, 142, 182 and `Admin/UserController:199`: replace each in-app `notifications()->create([... 'title' => T, 'message' => M ...])` with `Mail::to(<that user>->email)->send(new SecurityAlert(T, M))` in a `try { } catch (\Throwable $e) { report($e); }`, unless a `SecurityAlert` to the same recipient is already sent right there. In that case, delete the in-app create.
  - `SettingsController:368`: the same replacement, sent to `$user->email`.
  - `SettingsController::updateNotifications` and `settings/preferences.blade.php`: keep only `notify_login_alert`.
  - `Admin/UserController::index` and `admin/users/index.blade.php`: add a "Pending password reset requests" list, with `PasswordResetRequest::with('user')->where('status', 'pending')->latest()->get()`, each row linking to `admin.password-reset-requests.show`. Hide the list when it is empty.
- Create: `database/migrations/2026_12_03_000006_drop_notifications.php`. It drops the `notifications` table and the three `users.notify_doc_*` columns.
- Test: `tests/Feature/Phase9AdminTest.php`, `tests/Feature/SettingsFeaturesTest.php`

- [ ] **Step 1: Write the failing tests**

- `test_admin_users_page_lists_pending_password_reset_requests`: create a pending request; the admin GETs `admin.users.index`, sees the user's name and the `admin.password-reset-requests.show` URL.
- `test_password_change_sends_security_email_to_the_user`: `Mail::fake()`; the user PUTs `settings.password` with a valid change; `Mail::assertSent(SecurityAlert::class, fn ($m) => $m->hasTo($user->email))`.
- `test_admin_password_reset_sends_security_email_to_the_user`: the same through the `admin.users.update` reset path.

- [ ] **Step 2: Run and confirm failure**

- [ ] **Step 3: Implement the changes listed under Files**

- [ ] **Step 4: Run the full suite and build**

Run: `php artisan migrate && php artisan test --compact && npm run build`
Expected: all pass.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "refactor: remove notifications and send security notices by email"
```

---

### Task 11: Groq configuration, docs and final check

**Files:**
- Modify `config/smartdocs.php` `ai`: add `'api_key' => env('AI_API_KEY', '')` and `'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1')`.
- Modify `app/Providers/AppServiceProvider.php:72,77`: read `config('smartdocs.ai.api_key')` and `config('smartdocs.ai.base_url')`. `env()` returns null after `php artisan config:cache`, which turns AI off silently in production.
- Modify `.env.example`: a Groq block with `AI_PROVIDER=openai-compatible`, `AI_BASE_URL=https://api.groq.com/openai/v1`, `AI_MODEL=` and the comment `# pick a current Groq chat model ID`, and `# AI_API_KEY=`. Add a comment that document text sent in chat leaves the LAN.
- Modify `README.md`: replace the Laravel boilerplate (lines 1-66) with a short P-ARCHIVE section covering purpose, scope, how to run (`composer install`, `npm ci && npm run build`, `php artisan migrate`, `php artisan serve`), Tesseract/Poppler for OCR, and Groq setup. Keep the existing operations sections.
- Modify `DEPLOYMENT.md`: remove the OnlyOffice steps. Add the hand-over line: ITS staff own operations from deployment day, including the `APP_KEY` escrow, the Groq key and the restore drill.
- Test: `tests/Feature/OperationalConfigurationTest.php`

- [ ] **Step 1: Write the failing test**

`test_ai_provider_uses_config_values`: `config(['smartdocs.ai.provider' => 'openai-compatible', 'smartdocs.ai.model' => 'm', 'smartdocs.ai.api_key' => 'k', 'smartdocs.ai.base_url' => 'https://api.groq.com/openai/v1'])`. Assert `app(AiProvider::class)` is an `OpenAiCompatibleProvider`. Call `app()->forgetInstance(AiProvider::class)` first.

- [ ] **Step 2: Run and confirm failure**

Run: `php artisan test --filter=test_ai_provider_uses_config_values`
Expected: FAIL. It returns `NullAiProvider` because `env()` is empty.

- [ ] **Step 3: Implement the changes listed under Files**

- [ ] **Step 4: Final verification**

Run: `php artisan migrate:fresh --seed && php artisan test --compact && npm run build && php artisan route:list --except-vendor | grep -ci "onlyoffice\|department\|workflow\|retention\|notifications"`
Expected: migrate and seed succeed, all tests pass, the build succeeds, and the final count is `0`.

Then `php artisan serve --port=8001`. Log in as the seeded admin and check by hand:
1. Upload a folder holding a PDF, a DOCX and a TXT. The TXT is listed as skipped.
2. Preview the DOCX. The HTML render shows.
3. Ask a question in the file chat. Without a key, the excerpt fallback is shown.
4. Upload a new version. The version history shows v1 and v2.

- [ ] **Step 5: Commit**

```bash
git add -A && git commit -m "docs: document P-ARCHIVE scope and Groq setup; read AI settings from config"
```
