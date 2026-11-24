# Nexus — Development Roadmap and Acceptance Criteria

## Delivery principle
The complete product vision is larger than the first demo. Build a reliable vertical slice first: tenant provisioning → college setup → teacher assignment → assessment → review → result publication → student/parent access. Add modules in phases without weakening tenant isolation.

## Phase 0 — Repository and product discovery
### Tasks
- Inspect repository, framework versions, current database, migrations, and deployment setup.
- Identify existing working features and technical debt.
- Confirm environment setup and test commands.
- Map current code to the product requirements.
- Record architecture gaps before implementation.

### Acceptance criteria
- Current architecture and dependencies documented.
- Existing tests run and baseline recorded.
- No major rewrite begins before repository assessment.

## Phase 1 — Platform and tenant foundation
### Tasks
- Central tenant registry.
- Tenant provisioning workflow.
- Separate database and restricted role per college.
- Tenant metadata and identity verification.
- Verified domain mapping and tenant resolution.
- Tenant-aware middleware, queues, cache, file storage, and audit.
- Basic college branding.

### Acceptance criteria
- Two fictional colleges can be provisioned.
- Each resolves through its own trusted tenant context.
- Tenant A cannot query, read, write, export, or download Tenant B data.
- Invalid or mismatched tenant metadata fails closed.
- Automated negative tests cover cross-tenant access and connection reuse.

## Phase 2 — Authentication, profiles, roles, and admin
### Tasks
- Secure login, activation, password reset, and session management.
- Individual user profiles.
- Roles and configurable permissions.
- College Admin dashboard.
- College profile and settings.
- Student, teacher, parent, employee, and delegated-role management.
- Student login by roll number or admission/file number.

### Acceptance criteria
- Each role has an appropriate dashboard.
- Student login identifier is unique within the college.
- Immutable student ID remains stable if roll number changes.
- Parent has a separate verified account.
- Unauthorized API and page requests are denied server-side.

## Phase 3 — Academic foundation and student lifecycle
### Tasks
- Academic years, programs, departments, semesters, subjects, classes, sections.
- Credit hours and academic calendar.
- Teacher assignments.
- Student enrollment and promotions.
- Online admission applications and document review foundation.
- Excel student import with preview and row-level errors.

### Acceptance criteria
- Admin can configure a program and semester.
- Admin can enroll a student and assign a class/section.
- Teacher assignments define the teacher's data scope.
- Import rejects invalid and duplicate rows without partial silent corruption.

## Phase 4 — Attendance, timetable, and communication basics
### Tasks
- Daily and subject attendance.
- Practical/clinical attendance foundation.
- Teacher/staff attendance.
- Corrections with reason and audit.
- Attendance reports and shortage alerts.
- Basic timetable and conflict checks.
- Notices and in-app notifications.
- Parent attendance visibility.
- QR attendance foundation with time-limited sessions.

### Acceptance criteria
- Teacher can mark attendance only for assigned scope.
- Corrections preserve old/new values and approver.
- Parent sees only linked student's permitted attendance.
- QR token expires and cannot be reused outside its session.
- Timetable conflict detection identifies teacher/room/group conflicts.

## Phase 5 — Faculty Workspace and assessment-to-result workflow
### Tasks
- Faculty dashboard and assigned class/subject views.
- Assessment categories and named assessment creation.
- Marks entry and draft saving.
- Spreadsheet marks import with preview, validation, duplicates, and row errors.
- Submission and review workflow.
- Examination Controller dashboard.
- College-wide grading policy and versioning.
- Raw-total and weighted calculation modes selectable per subject.
- Grade bands, GPA scale, credit hours, rounding, pass rules.
- Subject and semester result calculations.
- Result approval and publication.
- Immutable published versions and controlled corrections.
- Individual and bulk PDF marksheets/transcripts.
- QR document verification.

### Acceptance criteria
- Teacher creates Quiz 1, enters marks, saves draft, and submits.
- Reviewer can approve, reject, or return with comments.
- Invalid marks above maximum are rejected.
- Weighted and raw modes produce expected test results.
- Published result records the exact policy version and input snapshot.
- Published results cannot be edited in place.
- Correction creates a new version with reason and audit record.
- Student and parent cannot see unpublished results.
- PDF documents match the published result snapshot.

## Phase 6 — Finance, library, LMS, and CMS
### Tasks
- Fee structures, invoices, payments, receipts, discounts, scholarships, dues.
- Accountant dashboard and reports.
- Basic library catalogue and issue/return.
- Basic LMS materials and assignments.
- College CMS pages, programs, faculty, admissions, notices, events, and contact.
- File visibility and approval workflow.

### Acceptance criteria
- Accountant can invoice, record payment, and issue receipt.
- Financial changes are audited and transaction-safe.
- Librarian can issue and return a book.
- Teacher can publish class material with correct visibility.
- Private files require authorization for every download.
- College Admin can publish branded CMS content without exposing portal records.

## Phase 7 — Advanced modules
### Tasks
- Full online admission tracking, merit lists, offers, and conversion.
- Smart QR attendance enhancements.
- Student performance analytics and at-risk indicators.
- HR, leave, contracts, payroll, and salary slips.
- Smart timetable suggestions and manual approval.
- Messaging credits and SMS/WhatsApp provider integration.
- Advanced reporting and exports.

### Acceptance criteria
- Each module has permission tests and tenant-isolation tests.
- Analytics are explainable and advisory.
- Payroll and sensitive staff records are restricted.
- External messaging costs and delivery failures are recorded.
- Timetable suggestions identify conflicts and require human approval.

## Phase 8 — Nursing-specific modules
### Tasks
- Clinical sites and hospital placements.
- Clinical rotation scheduling.
- Clinical attendance and hours.
- Digital clinical logbook.
- Skills/competency checklist and instructor sign-off.
- Clinical instructor evaluations.
- Accreditation evidence management.

### Acceptance criteria
- Rotation assignments, attendance, and logbook are linked to the correct student and period.
- Instructor sign-off is auditable.
- Demo uses fictional clinical records and no identifiable patient data.

## Phase 9 — Backup, security, and production readiness
This work must begin early for the foundation and be completed before production.

### Tasks
- Encrypted tenant-specific backups.
- Signed manifests and checksums.
- Offsite immutable storage.
- Tenant-specific restore to a new database.
- Restore integrity checks and safe mapping cutover.
- Restore drills and monitoring.
- Security review, dependency updates, rate limits, MFA for privileged roles.
- Performance and load testing.
- Deployment automation, monitoring, alerting, documentation.
- Domain and TLS setup.

### Acceptance criteria
- Backup signature/checksum and tenant identity are verified before restore.
- Restore never blindly overwrites the active tenant database.
- Rollback path is documented and tested.
- Each tenant's recovery process is tested at least monthly.
- Missing/late/failed backup alerts work.
- Cross-tenant security tests pass.
- Production RPO/RTO are documented only after measured validation.

## Demo release checklist
- [ ] Two fictional colleges with distinct branding and independent databases.
- [ ] Seeded logins for College Admin, Examination Controller, Teacher, Student, Parent, Accountant, Librarian, and HR.
- [ ] Admin can configure academic structure and enroll/import students.
- [ ] Teacher sees only assigned classes and creates assessments.
- [ ] Marks import validates and previews errors.
- [ ] Examination Controller reviews and approves/returns submissions.
- [ ] Raw and weighted results calculate correctly under configured policy.
- [ ] Results publish as immutable versions.
- [ ] Student and parent see only permitted published information.
- [ ] Accountant can issue invoice, record payment, and generate receipt.
- [ ] Attendance and timetable workflows work.
- [ ] CMS branding and public/private file visibility work.
- [ ] Demo reset and fictional seed data are available.
- [ ] Tenant-isolation tests pass.
- [ ] Backup and restore are demonstrated in a safe test environment.

## Suggested implementation order inside each phase
1. Data model and migration.
2. Server-side authorization and tenant scope.
3. Service/business logic.
4. API/controller actions.
5. Frontend screens and role dashboards.
6. Validation and error states.
7. Automated tests.
8. Documentation and demo seed data.

## Release discipline
Do not mark a phase complete because screens exist. Complete it only when the end-to-end workflow, authorization, tenant isolation, failure handling, and automated tests meet its acceptance criteria.
