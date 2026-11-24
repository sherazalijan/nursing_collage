# Nexus Nursing College Management System — Product Requirements Document

## 1. Product summary
Nexus is a multi-tenant SaaS platform for nursing colleges. Each college operates independently through its own branded website and authenticated portal, with separate users, policies, and operational data. Nexus is the platform provider; it is not the college's public identity.

## 2. Goals
- Digitize core nursing-college administration and academic operations.
- Provide role-specific experiences for administrators, faculty, students, parents, finance, library, and HR.
- Support institution-specific academic rules and grading policies.
- Protect each college's data from every other tenant.
- Deliver a functional online demo using fictional data.
- Provide a path to production deployment, backup, and tenant-specific recovery.

## 3. Non-goals for the first demo
- Full national regulatory or accreditation certification.
- Autonomous AI decisions affecting admissions, grades, progression, discipline, or employment.
- Handling identifiable patient records.
- Full payroll compliance for every jurisdiction.
- Production-scale high availability before customer demand and infrastructure are established.

## 4. Tenancy and branding
Each college has its own:
- Verified domain/subdomain and public CMS.
- Authenticated portal.
- Logo, colors, favicon, contact details, and settings.
- User accounts, permissions, academic policies, and records.
- Operational database and restricted database role.

Central Nexus stores tenant registry, subscriptions, verified domains, platform settings, support grants, and platform audit metadata. Each college has a separate database. Public CMS content is separated from private portal data and access rules.

## 5. Roles and permissions
- **Nexus Super Admin:** tenant provisioning, subscriptions, verified domains, platform health, platform configuration, and authorized support grants. No default access to college academic/personal data.
- **College Admin:** manages its institution, users, academic configuration, modules, reports, website, and backup/restore requests.
- **Examination Controller:** reviews marks and coordinates approved result workflows.
- **Teacher:** assigned classes/subjects, attendance, assessments, marks, feedback, and learning resources.
- **Student:** own profile, timetable, attendance, assignments, published results, fees, notices, and permitted documents.
- **Parent:** separate account linked to verified student(s), with limited permitted academic and fee information.
- **Accountant:** invoices, fees, payments, receipts, discounts, and financial reports.
- **Librarian:** catalogue, issue/return, overdue records, and library reports.
- **HR/Staff Manager:** employee records, staff attendance, leave, contracts, payroll, and staff reports.
- **Delegated roles:** Admissions Officer, Department Head, Class Coordinator, and other college-defined roles.

Permissions must be configurable and enforced on the server. Every user has an individual profile and appropriate dashboard. Access is scoped to assigned or owned records.

## 6. College administration
College Admin can manage:
- College identity, branding, domains, CMS pages, and portal settings.
- Students, parents, teachers, employees, accounts, roles, and permissions.
- Programs, departments, academic years, semesters, classes, sections, subjects, credit hours, and calendars.
- Teacher/class/subject assignments.
- Admissions, attendance, assessments, examinations, results, fees, timetables, notices, files, library, and basic LMS.
- Reports, exports, audit history, backup requests, and restore requests.

Dashboard indicators: enrolled students, staff, today's attendance, pending admissions, outstanding dues, upcoming examinations, result approvals, notices, and backup health. Metrics should link to their underlying modules.

## 7. Admissions and student records
Online admissions:
- Application forms and applicant accounts/tracking.
- Document upload and verification.
- Merit lists and admission decisions.
- Offer letters and admission fee challans.
- Conversion of accepted applicants into student records.

Student registration:
- Manual creation and validated Excel import.
- Personal/contact and guardian details.
- Admission/program/year/semester/enrollment information.
- Roll number and admission/file number.
- Document records and enrollment status.

Student login may use roll number or admission/file number, unique within the college. Preserve an immutable internal student ID. Use secure account activation/password setup. Parent accounts are independent and verified.

## 8. Academic management
Support academic years, programs, departments, courses/subjects, classes, sections, semesters, credit hours, teacher assignments, calendars, timetables, promotions, and enrollment history. Different colleges may configure different academic structures.

## 9. Attendance
- Daily, subject-wise, practical, clinical, teacher, and staff attendance.
- Present/absent/late states and controlled corrections.
- Attendance reports and shortage alerts.
- Parent notifications.
- Smart QR attendance with session-specific, time-limited codes and teacher verification. QR alone is not proof of identity.

## 10. Faculty Workspace
Each teacher receives an individual workspace showing assigned classes/subjects, student lists, timetable, attendance tasks, assessments, pending submissions, returned work, review feedback, and academic summaries.

Teachers must only access assigned teaching scope unless explicitly granted broader permission.

## 11. Assessment and marks workflow
Teachers can create named assessments such as Quiz 1, Assignment 3, Midterm, Practical, and Final Exam. Each assessment includes subject/course, class/section, category, maximum marks, date, weight/contribution, instructions, teacher, and status.

Marks entry:
- Individual entry or spreadsheet import.
- Draft saving and editing.
- Validation against maximum marks.
- Missing/duplicate detection.
- Import preview and row-level errors.
- Explicit confirmation.
- Submission for review.

Workflow:
1. Teacher creates assessment and enters marks.
2. Teacher saves draft.
3. Teacher submits marks.
4. Examination Controller/authorized reviewer reviews.
5. Reviewer approves, rejects, or returns with comments.
6. Approved inputs become eligible for calculation.
7. Authorized staff validate and publish results.
8. Students and verified parents see results only after publication and according to permissions.

All transitions and changes are auditable.

## 12. Grading and result calculation
Support:
- Raw-total calculation.
- Weighted assessment calculation.
- Selection of calculation mode per subject/course.
- College-wide grading defaults.
- Configurable grade bands, letter grades, grade points, GPA scale, credit hours, rounding, pass thresholds, theory/practical components, resits, supplementary exams, and approved exceptions.
- Optional program/semester/subject overrides.

A common GPA formula is `sum(grade_points × credit_hours) / sum(credit_hours)`, but the institution's configured policy is authoritative.

Persist the grading-policy version, component setup, source marks, and calculation rules with every published result. Policy edits must not silently recalculate historical published results. Published results are immutable; correction requires authorization, reason, a new version, and audit history.

## 13. Result documents
Generate individual and bulk PDF result sheets, semester marksheets, transcripts, class result reports, GPA/CGPA summaries, and QR-verifiable documents. College branding and configured signatures should be supported. Public QR verification reveals only minimal information (institution, document type/reference, issue date, validity), not full profile or marks by default.

## 14. Academic regulations
Configurable rules include attendance eligibility, minimum marks, pass rules, resits, carry-over, grace marks, promotion, semester completion, GPA requirements, financial holds, and approved exceptions. Academic eligibility and financial holds are separate. Rule versions and exceptions are audited.

## 15. Finance
Fee structures, admission/semester/tuition/examination fees, invoices, challans, payments, receipts, dues, scholarships, discounts, payment history, reminders, and reports. Payment gateway integrations are later additions subject to provider availability and charges.

## 16. Timetable
Manual timetable management plus smart suggestions based on teacher availability, rooms/labs, theory/practical requirements, clinical sessions, and student-group conflicts. Detect conflicts, allow manual adjustment, and require approval before publication.

## 17. Analytics
Subject and semester performance, attendance trends, assessment comparisons, class/teacher reports, academic progress, and at-risk indicators. Analytics support human review; they do not make high-stakes decisions.

## 18. HR and staff
Employee profiles, contracts, employment documents, staff attendance, leave requests/approvals, payroll records, salary slips, employment history, and reports. Restrict salary and contract data to authorized roles. Validate local payroll and legal requirements before production.

## 19. Website CMS, LMS, and library
College CMS: homepage, about, programs, departments, faculty, admissions, notices, events, gallery, contact, and documents.

Basic LMS: study materials, lecture notes, assignments, submissions, and announcements.

Library: catalogue, books, issue/return, due dates, overdue tracking, borrowing history.

File visibility: Private (default), Class, Students, Students and Parents, Public. Authorize every view/download; public publication requires approval. Store files privately and scope metadata and paths by tenant.

## 20. Nursing-specific future modules
Clinical rotation/hospital placement scheduling, clinical attendance/hours, digital clinical logbook, competency checklists, instructor sign-off, clinical evaluations, and accreditation evidence. Do not store identifiable patient data unless strictly necessary and governed. Demo uses fictional data.

## 21. Notifications and messaging
In-app/email notifications for attendance, exams, results, fees, admissions, and notices. Optional per-college prepaid SMS/WhatsApp credits with ledger, per-message costs, caps, low-balance alerts, and enable/disable controls. Messaging can be simulated in demo; external providers may charge fees.

## 22. Import, export, and verification
Excel imports for students, teachers, staff, fees, marks, and permitted attendance use cases. Require templates, validation, preview, duplicate detection, row errors, confirmation, and audit. Authorized exports for academic, attendance, finance, and staff reports.

## 23. Security and privacy
Tenant isolation, role-based authorization, secure authentication, password hashing, HTTPS, CSRF protection, secure cookies, rate limiting, privileged-user MFA, session management, audit logs, private file storage, controlled exports, secure backups, and retention/deletion policy. Never expose sensitive records publicly by default.

## 24. AI roadmap
Potential AI assistant grounded in approved policies/notices, report summaries, admission document checking, timetable suggestions, and authorized document search. AI must not autonomously decide admissions, marks, grades, progression, discipline, or employment.

## 25. Demo acceptance journeys
1. Admin registers/imports a fictional student and activates the account.
2. Admin configures program, semester, subject, and teacher assignment.
3. Teacher logs in, sees only assigned classes, creates an assessment, enters marks, and submits.
4. Examination Controller reviews and approves/returns the submission.
5. Authorized staff calculate and publish a result.
6. Student and parent independently log in and see only permitted published information.
7. Accountant creates an invoice, records a payment, and generates a receipt.
8. Admin manages notices, users, timetable, and reports.
9. Two fictional colleges demonstrate separate branding, accounts, databases, files, and records.
10. Backup and restore process is demonstrated in a safe test environment.

## 26. Demo constraints
Use fictional data only. Provide seeded role accounts, clear demo instructions, reset capability, and safe test workflows. Do not use real student, employee, financial, or patient records.
