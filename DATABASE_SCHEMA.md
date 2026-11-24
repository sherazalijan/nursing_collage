# Nexus — Conceptual Database Schema

This document describes the logical data model. Exact columns, indexes, constraints, and Laravel migration details should be finalized after repository inspection and workflow design.

## 1. Database-per-tenant model

### Central database: `nexus_central`
Platform-level tables only:
- `tenants`: immutable tenant UUID, college code, display name, status, created timestamp.
- `tenant_databases`: tenant UUID, database identity, secret reference, schema version, status.
- `tenant_domains`: tenant UUID, hostname, domain type (public/portal), verification status, TLS status.
- `subscription_plans`: plan definitions and limits.
- `tenant_subscriptions`: tenant, plan, status, billing period, renewal metadata.
- `platform_settings`: platform configuration.
- `support_grants`: consent, purpose, scope, expiry, revocation.
- `platform_audit_logs`: platform-level actions.

Do not place student, marks, parent, staff, or college financial transactions in the central database.

### Each tenant database
Each college has its own database and restricted PostgreSQL role. Include:
- `tenant_meta`: one authoritative identity record with tenant UUID, college code, database identity, schema version, restore generation.
- Tenant operational tables described below.

## 2. Identity and access
- `users`: internal user ID, name, email/phone, username, password hash, status, last login.
- `user_profiles`: user ID, profile fields, avatar/document references.
- `roles`: tenant-defined role names.
- `permissions`: permission keys and descriptions.
- `role_permissions`: role-to-permission mapping.
- `user_roles`: user-to-role assignment.
- `user_sessions` or framework session storage.
- `password_resets` / activation tokens.
- `login_audit_logs`: successful/failed login metadata.
- `user_scope_assignments`: optional scoped permissions by class, subject, department, or other resource.

A student has an immutable internal ID in addition to college-unique roll number and/or admission/file number. Enforce uniqueness within the tenant. Parent accounts are separate users.

## 3. College and academic structure
- `college_profile`: name, logo, colors, contact details, public identity.
- `college_settings`: tenant-specific settings.
- `academic_years`
- `departments`
- `programs`
- `program_versions` (optional, for historical curriculum changes)
- `semesters`
- `courses` / `subjects`
- `course_credit_hours`
- `classes`
- `sections`
- `class_subjects`
- `teacher_assignments`: teacher, class, section, subject, academic period.
- `academic_calendars`
- `academic_events`
- `student_enrollments`
- `student_promotions`

## 4. Admissions and students
- `applicants`
- `admission_applications`
- `application_documents`
- `application_reviews`
- `merit_lists`
- `admission_decisions`
- `admission_offers`
- `admission_fee_challans`
- `students`: immutable student ID, user ID, admission/file number, roll number, program, admission date, status.
- `student_guardians`
- `guardian_student_links`: verified relationship and permitted access scope.
- `student_documents`
- `student_status_history`

Student login identifiers should be unique within the college. Do not use a mutable roll number as the permanent relational primary key.

## 5. Attendance
- `attendance_sessions`: class/subject/date/session/teacher and optional QR session metadata.
- `attendance_records`: student, session, status, marked_by, timestamp.
- `attendance_corrections`: old/new value, reason, requester, approver.
- `attendance_policies`
- `attendance_alerts`
- `attendance_notifications`
- `staff_attendance_records`
- `clinical_attendance_records` (future module)

QR tokens should be unpredictable, session-bound, time-limited, and stored safely (prefer token hashes). QR is not sole proof of identity.

## 6. Assessment and examination
- `assessment_categories`: quiz, assignment, midterm, practical, final, etc.
- `assessments`: subject, class/section, teacher, category, name, date, max marks, weight, instructions, status.
- `assessment_marks`: assessment, student, marks, status, entered_by, timestamps. Unique constraint on `(assessment_id, student_id)`.
- `mark_import_batches`: uploader, file reference, status, validation summary.
- `mark_import_errors`: batch, row number, error details, source row reference.
- `result_submissions`: assessment/submission batch, submitted_by, submitted_at, workflow status.
- `result_reviews`: submission, reviewer, decision, comments, timestamp.
- `exam_schedules`: exam, subject, class, date/time, room, type.
- `exam_eligibility_records`: student, exam, eligibility status, rule version, review metadata.

## 7. Grading and results
- `grading_policies`: policy identity, scope, active status.
- `grading_policy_versions`: immutable version, effective period, calculation mode defaults, GPA scale, rounding and policy metadata.
- `grading_bands`: version, minimum/maximum range, letter grade, grade points, pass flag.
- `course_result_components`: subject/course, assessment category/component, max marks, weight, calculation mode and version.
- `calculated_subject_results`: student, subject, period, raw total, weighted score, grade, grade points, credit hours, policy version, calculation metadata.
- `semester_results`: student, academic period, GPA, CGPA, credits, status, policy version.
- `published_result_versions`: result identity, version number, immutable snapshot, published_by, published_at, correction reason, superseded version.
- `result_documents`: result version, document type, storage reference, verification token hash, issue metadata.
- `result_publication_approvals`: authorized approval actions.

Do not overwrite published result snapshots. Store enough input and policy information to reproduce an approved calculation.

## 8. Fees and finance
- `fee_categories`
- `fee_structures`
- `student_fee_assignments`
- `invoices`
- `invoice_items`
- `payment_transactions`
- `payment_allocations`
- `receipts`
- `scholarships`
- `discounts`
- `student_dues`
- `financial_adjustments`
- `financial_audit_logs`

Use transactions and idempotency keys for payment processing. Separate academic eligibility from financial holds.

## 9. Timetable
- `rooms`
- `laboratories`
- `teacher_availability`
- `timetable_periods`
- `timetable_entries`
- `timetable_generation_runs`
- `timetable_conflicts`
- `timetable_approvals`

## 10. HR and staff
- `employees`
- `employment_contracts`
- `employee_documents`
- `leave_types`
- `leave_requests`
- `leave_approvals`
- `payroll_periods`
- `payroll_records`
- `salary_slips`
- `staff_attendance_records`

Restrict payroll and contract access at the permission and query layers.

## 11. CMS, LMS, library, and files
- `cms_pages`
- `cms_navigation`
- `cms_announcements`
- `notices`
- `events`
- `courses_lms` (if distinct from academic subjects)
- `learning_materials`
- `assignments`
- `assignment_submissions`
- `library_books`
- `library_copies`
- `library_loans`
- `library_returns`
- `files`: tenant, uploader, storage key, visibility, related resource, approval status.
- `file_access_logs`

Private is the default file visibility. Never expose private object keys or rely on obscure URLs as authorization.

## 12. Notifications and messaging
- `notifications`
- `notification_preferences`
- `message_provider_configs` (store secrets separately)
- `messaging_credit_accounts`
- `messaging_credit_ledger`
- `message_delivery_logs`
- `notification_templates`

Demo mode can simulate external SMS/WhatsApp delivery.

## 13. Nursing-specific future schema
- `clinical_sites`
- `clinical_rotations`
- `clinical_rotation_assignments`
- `clinical_logbooks`
- `clinical_skills`
- `clinical_skill_assessments`
- `clinical_supervisor_signoffs`
- `accreditation_evidence`

Avoid patient-identifiable data unless a defined legal and operational need exists.

## 14. Audit and security
- `audit_logs`: actor, action, resource type/ID, before/after metadata where appropriate, reason, timestamp, IP/device metadata subject to privacy policy.
- `data_export_logs`
- `support_access_logs`
- `security_events`
- `backup_records`
- `restore_requests`
- `restore_execution_logs`

Never log passwords, access tokens, private keys, or unnecessary sensitive payloads.

## 15. Data integrity and indexing principles
- Use immutable internal primary keys.
- Add tenant-local unique constraints for roll numbers, admission/file numbers, usernames, and relevant business identifiers.
- Add foreign keys for academic and financial relationships.
- Use transactions for imports, payment allocation, result publication, and restore cutover.
- Index common filters: academic year, program, semester, class, section, student, subject, assessment, date, status.
- Keep raw marks separate from calculated and published result snapshots.
- Version policies and workflows that affect historical outcomes.
