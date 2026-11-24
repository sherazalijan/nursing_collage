# Nexus — AI Development Instructions

## Product identity
Nexus is the SaaS platform provider. Each customer nursing college is an independent tenant with its own branding, public website, authenticated portal, users, policies, and operational records. Do not brand customer colleges as Nexus.

## Working rules
1. Inspect the existing repository, package versions, migrations, and conventions before changing code. Do not assume the proposed stack is already installed.
2. Preserve existing working functionality. Prefer small, testable changes over broad rewrites.
3. Treat this document, `PRD.md`, `ARCHITECTURE.md`, `DATABASE_SCHEMA.md`, and `ROADMAP.md` as the project decision record. If a new request conflicts with a recorded decision, identify the conflict and ask before changing architecture.
4. Never use real student, parent, employee, financial, or patient data in the demo. Seed fictional records only.
5. Do not claim a feature is complete unless it works end-to-end and has tests.
6. Keep secrets in environment variables or a secrets manager. Never commit credentials, private keys, real personal data, or production backups.
7. Validate all inputs on the server. Frontend hiding is not authorization.
8. Use database transactions for multi-step financial, assessment, result, tenant-provisioning, and restore operations.
9. Add automated tests for tenant isolation, role permissions, important workflows, and failure cases.
10. Document setup, migrations, seed data, deployment, backup, and recovery steps.

## Core architectural decisions
- One central PostgreSQL database (`nexus_central`) stores tenant registry, subscriptions, verified domains, platform configuration, support grants, and platform-level audit metadata.
- Each college gets a separate PostgreSQL database and restricted database role, initially hosted on the same PostgreSQL cluster if appropriate.
- Every tenant database includes immutable `tenant_meta` identity information. Verify it before serving tenant requests.
- Resolve tenant from a verified host/domain or trusted college-selection flow. Never trust a tenant ID supplied only by the client.
- Prevent connection-pool state leakage between tenants. Scope queues, scheduled jobs, exports, file paths, cache keys, and notifications by tenant.
- Nexus Super Admin has no default access to tenant academic or personal data. Support access requires explicit college consent, purpose, scope, expiry, revocation, and audit logging.
- Public college CMS and authenticated portal are distinct application areas. Do not assume cookies can be shared across unrelated registrable domains.

## Roles
Initial roles: Nexus Super Admin, College Admin, Examination Controller, Teacher, Student, Parent, Accountant, Librarian, and HR/Staff Manager. Support delegated roles such as Admissions Officer, Department Head, and Class Coordinator. Use configurable role-based permissions enforced server-side.

## Student identity and login
Student login can use a college-unique roll number or admission/file number. Keep an immutable internal student ID separately because roll numbers can change. Resolve tenant context before authentication. Use secure activation/password setup; never issue shared default passwords. Parent accounts are separate and linked to verified students.

## Assessment and results
- Teachers see only assigned classes, subjects, and students unless granted additional permission.
- Teachers create named assessments (quizzes, assignments, midterms, practicals, finals), configure maximum marks/date/category/weight, enter or import marks, save drafts, and submit for review.
- Spreadsheet imports require template validation, preview, duplicate detection, row-level errors, and confirmation. Imports never directly overwrite published results.
- Examination Controller or another explicitly authorized reviewer approves, rejects, or returns submissions with comments.
- Support both raw-total and weighted calculation modes, selectable per subject/course.
- Grading is college-wide by default, with controlled program/semester/subject overrides if configured.
- Store the grading-policy version, assessment configuration, input marks, and calculation rules with each published result.
- Published results are immutable. Corrections require authorization, reason, a new version, and an audit record.
- GPA/CGPA calculations must follow the college's configured policy; never silently impose universal grade boundaries or rounding.

## Security and privacy
- Enforce tenant isolation in application and database access.
- Use secure password hashing, HTTPS, CSRF protection, secure HttpOnly cookies, rate limiting, session controls, and privileged-user MFA where supported.
- Authorize every file view/download/export. Private storage is the default.
- Public QR verification exposes minimal document verification data only.
- Audit privileged actions, marks changes, result approvals/publications, financial adjustments, exports, support access, and restores.
- Keep academic eligibility separate from financial holds.
- AI may assist with summaries and suggestions but must not autonomously decide admissions, grades, progression, discipline, or employment.

## Proposed stack (confirm by inspecting the repo)
Laravel, React + TypeScript, Inertia, Tailwind CSS, PostgreSQL, Redis/Laravel Queues, S3-compatible private object storage, Docker, and Nginx. These are proposals, not assumptions about the current repository.

## Development workflow
For each task:
1. Inspect relevant code and tests.
2. State the intended change and affected modules.
3. Implement with tenant scope and permissions considered from the start.
4. Add/update tests, including negative authorization cases.
5. Run relevant tests, static checks, and migrations where safe.
6. Summarize changed files, behavior, tests run, known limitations, and next step.

## Demo priorities
Build a genuinely usable demo with fictional data. Prioritize tenant provisioning/isolation, college branding, roles, student and teacher workflows, attendance, assessment-to-result approval/publication, student/parent views, finance basics, and reports. Add advanced nursing clinical modules and AI after core workflows are reliable.
