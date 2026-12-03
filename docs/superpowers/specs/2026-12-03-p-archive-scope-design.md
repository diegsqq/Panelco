# P-ARCHIVE scope reduction — design

Date: 2026-12-03. Source: requirements interview with the project owner.

## Purpose

P-ARCHIVE (code name SmartDocs) is a simple, centralized collection of the ITS
department's documents (PDF and DOCX). Its job is to stop documents getting lost
across shared folders: staff find any document fast, by keyword search or by
asking an AI about the library or about one open file.

## Context

- Pilot: ITS department of PANELCO III only.
- Users: a few document custodians; admins manage users.
- Hosting: an office server on the co-op LAN.
- Ownership: ITS staff run and maintain the system from deployment onward.

## Success after 3 months

1. Any ITS document is found by search or AI in under 1 minute.
2. New ITS documents go into P-ARCHIVE, not shared folders.
3. AI chat answers cite the right file and staff trust them.

## In scope (keep)

- **Upload:** PDF and DOCX only. One file, many files, or a whole folder.
  Unsupported files in a multi-file or folder upload are skipped and listed;
  valid files still upload. Scanned PDFs are read with Tesseract OCR.
- **Library:** categories for browsing and filtering (no per-category access
  rules), keyword search, favorites, tags, sharing, trash, export.
- **AI (Groq API via the existing OpenAI-compatible provider):**
  - chat about one open file;
  - library-wide chat that cites source files.
  - AI runs only when a user chats. Upload processing does not call the AI.
  - Chat is read-only: it never changes a document.
- **Editing:** download the file, edit it in desktop Word, upload it as a new
  version. Both DOCX and PDF documents accept new versions. Version history and
  comments stay.
- **Roles:** admin and member (the existing `employee` role). Members upload,
  view, upload new versions, comment and chat. Admins also manage users,
  delete and restore documents, and review category suggestions.
- **Security and operations:** login, 2FA, password reset requests, audit log,
  encrypted backups, health alerts, security emails.

## Out of scope (delete code and migrate the database)

- Departments (management, merge command, department recommender, department
  visibility rules).
- The `document_manager` role (existing managers become members).
- Per-category access controls.
- Approval workflow (submit, review, approve, reject, archive, assign) and
  approval emails.
- Retention review and document expiration dates.
- Notifications: in-app bell, notification page, document status and approval
  emails, document notification preferences.
- OnlyOffice integration and the in-browser HTML content editor.
- AI editing from chat; AI summary and AI category classification on upload.

## Decisions taken while planning

- Per-user security notices that were in-app only ("your password was
  changed/reset") become `SecurityAlert` emails to that user.
- Pending password reset requests, previously reached through admin
  notifications, are listed on the admin Users page.
- DOCX preview renders the original file to HTML with PhpWord in a sandboxed
  frame (no OnlyOffice).
- Any document holding in-app edited content is converted to a new DOCX version
  before the editor code and columns are removed, so no edit is lost.

## Accepted risk

Document text is sent to Groq's cloud servers when users chat, without formal
sign-off. Scanned PDFs are not screened for personal data first.
