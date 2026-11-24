# Nexus — System Architecture

## 1. Architecture goals
- Strong tenant isolation.
- College-specific branding and domains.
- Role-scoped workflows.
- Configurable academic and grading rules.
- Safe result publication and correction.
- Tenant-specific backups and restores.
- A simple demo deployment that can evolve into production.

## 2. Logical architecture

```text
Browser
  ├── College public website / CMS
  └── College authenticated portal
          |
       HTTPS / Nginx
          |
     Laravel application
       ├── Tenant resolver
       ├── Authentication and authorization
       ├── College modules
       ├── Queue/job dispatcher
       └── Audit services
          |
    Tenant connection manager
       ├── nexus_central
       ├── college_a_db
       ├── college_b_db
       └── college_n_db
          |
    Redis / Queue workers
    Private object storage
    Backup and monitoring services
```

## 3. Tenant model
Nexus is the platform provider. Each college is a tenant with an independent operational database, branding, domain mapping, users, policies, and records.

Central database `nexus_central` stores only platform-level information:
- Tenant UUID and status.
- College code and display name.
- Database connection reference/secret identifier.
- Verified domain mappings.
- Subscription and plan metadata.
- Platform configuration.
- Support grants and platform audit metadata.

Each college has a separate database and restricted PostgreSQL role. Initially, multiple tenant databases may reside on one PostgreSQL cluster. Separate database servers can be introduced later for larger tenants or contractual requirements.

Every tenant database contains `tenant_meta` with immutable tenant UUID, college code, database identity, schema version, and restore generation.

## 4. Tenant resolution and connection safety
1. Receive request on a verified domain or trusted college-selection flow.
2. Resolve domain to a tenant record in the central registry.
3. Confirm tenant status and domain verification.
4. Retrieve database credentials securely.
5. Establish tenant connection.
6. Verify `tenant_meta` matches central registry.
7. Attach tenant context to the request and authorization layer.
8. Clear tenant context and connection state after request/job completion.

Never trust a browser-supplied tenant ID by itself. Never allow a pooled connection to retain the previous tenant's search path, role, transaction, or session variables. Queue jobs must carry a trusted tenant UUID and re-resolve/verify it when executed.

## 5. Domain and application boundaries
Example:
- `www.college-a.edu.pk`: public CMS.
- `portal.college-a.edu.pk`: authenticated portal.
- `www.college-b.edu.pk`: public CMS.
- `portal.college-b.edu.pk`: authenticated portal.

The CMS may be served by the same application with public routes and tenant branding, but private portal authorization remains separate. Do not assume cookies can be shared across unrelated registrable domains. Use secure, tenant-scoped sessions and trusted-origin/CSRF configuration.

## 6. Roles and authorization
Roles are tenant-scoped except Nexus Super Admin. Initial tenant roles: College Admin, Examination Controller, Teacher, Student, Parent, Accountant, Librarian, HR/Staff Manager. Add delegated roles through permissions.

Authorization combines:
- Tenant identity.
- Role/permission.
- Record ownership.
- Assignment scope (teacher/class/subject).
- Relationship scope (parent/student).
- Workflow state (draft/submitted/approved/published).

A teacher's permission to enter marks does not automatically grant permission to approve or publish them. Parent access is limited to verified linked students. Salary, contracts, and finance records have narrower permissions.

## 7. Support access
Nexus support does not have default tenant data access. A support grant records:
- College consent.
- Requester and support identity.
- Purpose/reason.
- Allowed actions and data scope.
- Start and expiry.
- Revocation.
- Audit events.

Emergency break-glass access, if implemented, is separate, tightly controlled, justified, time-limited, and reviewed.

## 8. Assessment and result architecture
Assessment lifecycle:
`draft → submitted → under_review → approved | returned | rejected`

Result lifecycle:
`calculated_draft → validated → approved_for_publication → published`

Store source assessment marks separately from calculated subject/semester results. Each assessment mark is unique for a student and assessment. Mark imports are staged and validated before commit.

A result snapshot stores:
- Student and academic period.
- Subject and assessment component breakdown.
- Source marks and maximum marks.
- Raw or weighted calculation mode.
- Grading policy/version.
- Credit hours and grade mapping.
- Calculation output and timestamp.
- Approver/publication metadata.

Published result versions are immutable. A correction creates a new version with reason and authorization; do not overwrite history.

## 9. File storage
Use private S3-compatible object storage or an equivalent private storage service. Keys should be tenant-scoped and non-guessable. Metadata records tenant, uploader, visibility, related class/subject/assessment, approval status, and access audit. Authorize every read/download. Public files require explicit publication approval. Avoid public bucket ACLs for private files.

## 10. Cache, queue, and scheduled jobs
- Include tenant UUID in cache keys.
- Include tenant identity in every tenant job payload.
- Re-resolve and verify tenant before job execution.
- Avoid global queries in tenant workers.
- Scope notification recipients and exports to tenant.
- Clear tenant context after each job.
- Make retryable jobs idempotent where practical.

## 11. Security controls
- TLS everywhere.
- Secure password hashing and account activation.
- CSRF protection and secure HttpOnly/SameSite cookies.
- Rate limits and login abuse detection.
- Privileged-user MFA.
- Server-side authorization on every request.
- Restricted DB roles and secret management.
- Audit trails for sensitive actions.
- Private file storage and export controls.
- Dependency and configuration updates.
- No sensitive data in logs.

## 12. Backup and tenant restore
Daily tenant-specific logical backups are signed and encrypted. A manifest includes tenant UUID, college code, backup ID/time, database identity, schema version, format, checksum, signature, encryption key ID, and application version. Signing keys are stored separately from backup storage.

Restore process:
1. Verify signature and checksum.
2. Verify tenant and database identity.
3. Check format and schema compatibility.
4. Restore to a new database, never blindly overwrite the active one.
5. Verify `tenant_meta`.
6. Run schema, relationship, row-count, and application integrity checks.
7. Put tenant into maintenance/read-only mode and drain writes.
8. Perform final consistency step.
9. Switch tenant mapping safely.
10. Retain old database for rollback.
11. Record requester, approver, executor, backup, destination, validation, and cutover.

WAL/PITR can complement logical backups but does not replace tenant-specific restore. Define RPO/RTO only after implementation and testing. Test every tenant's recovery process at least monthly through a rotating/automated restore-drill program; run quarterly DR exercises.

## 13. Suggested technology
Proposed, subject to repository inspection:
- Laravel backend.
- React + TypeScript.
- Inertia.js.
- Tailwind CSS.
- PostgreSQL.
- Redis and Laravel Queues.
- S3-compatible private object storage.
- Docker and Nginx.
- Cloudflare for DNS/edge protections where appropriate.

## 14. Deployment evolution
Demo: one commercially permitted Docker VPS may run app, PostgreSQL, Redis, worker, and Nginx, with offsite backups. Avoid relying on ephemeral or sleeping free databases for a client-facing active demo.

Production: separate app/worker capacity, managed PostgreSQL or hardened database infrastructure, standby/HA as justified, offsite immutable backups, monitoring, alerting, tested restore, and deployment automation.

## 15. Key architecture risks
- Cross-tenant leakage through pooled DB connections, cache, jobs, files, or exports.
- Inadequate domain verification.
- Overpowered Super Admin/support accounts.
- Unversioned grading policies changing historical results.
- Spreadsheet imports bypassing review.
- Public file exposure.
- Untested backups.
- Treating QR attendance as identity proof.
- AI automation of high-stakes decisions.
