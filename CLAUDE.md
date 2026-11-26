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

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/Pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>
