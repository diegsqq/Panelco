# Product and data policy decisions

## 1. Document expiration

Document expiration dates and the administrator retention review screen were
removed on 2026-12-03. Documents have no expiration date, and nothing is
archived or deleted automatically: a document leaves the library only when a
user deletes it.

## 2. Data migration tools

**Decision: none needed. Do not build or adopt data migration tools.**

Assessment:
- This deployment is a fresh SmartDocs installation; there is no legacy document
  repository, no prior schema version in production, and no data to migrate into
  or out of the application.
- Pending schema changes are handled by Laravel migrations
  (`database/migrations`), which are reviewed, applied, and rollback-verified as
  part of deployment (Section 2).
- No concrete migration requirement was identified (no source system, no field
  mappings, no volume estimate, no cutover plan).

If a concrete requirement arises later (for example importing an existing file
share or migrating from SQLite to MySQL), adopt or build migration tooling
against that specific requirement, with rollback and validation steps.
