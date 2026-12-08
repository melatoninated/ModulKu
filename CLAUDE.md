# Frontend Context (Read-Only)

The Android client (Kotlin, Retrofit/OkHttp) that consumes this API is cloned next to this repo at `../ModulKu-Frontend` (on the main dev machine: `d:\laragon\www\ModulKu-Frontend`; source: https://github.com/ranikhairani06/Modulku).

## Never modify the frontend

- The frontend repo is reference-only. NEVER create, edit, move, or delete files there, and never run git write commands in it (`commit`, `pull`, `checkout`, `reset`, etc.), with any tool, including the shell.
- All changes happen in this backend repo only. If the frontend needs a change, put it in the handoff (below) instead of making it.
- If `../ModulKu-Frontend` is missing, tell the user; do not clone or recreate it yourself.

## Read the frontend context before every development task

Before planning or writing any backend change (new endpoint, changed validation, response shape, auth, migrations that affect API output), first read the relevant parts of the frontend:

1. `app/src/main/java/com/example/modulku/data/remote/`: the API service interface (endpoints, HTTP methods, paths, headers, multipart fields) and the Retrofit/OkHttp client setup (base URL, token handling).
2. `app/src/main/java/com/example/modulku/data/model/`: request/response models; match field names, types, nullability, and nesting exactly.
3. The Activity/screen classes that call the affected endpoints, to see how responses and error codes (401, 422, 500) are handled.

Keep the backend compatible with what the app already sends and expects. When a change would break the current app, say so before implementing it.

## Write a frontend handoff after every development task

After completing any backend change, end your final reply with a handoff for the frontend developer, written in Bahasa Indonesia, under the heading `## Handoff ke Frontend`. Include:

- **Ringkasan**: what changed in the backend and why, in one or two sentences.
- **Endpoint yang terdampak**: method + path for each new, changed, or removed endpoint.
- **Request**: headers (e.g. `Authorization: Bearer <token>`), body/query/multipart fields with type and whether required.
- **Response**: status codes and an example JSON body for success and for the relevant errors (401, 403, 422, etc.).
- **Breaking change**: yes/no; if yes, exactly what in the current app (file/class in `ModulKu-Frontend`) will break.
- **Yang perlu diubah di frontend**: concrete steps, referencing the existing files in `data/remote`, `data/model`, or the Activity that needs updating.
- **Catatan deploy**: new env vars, migrations, or seeders that must run on the server (Wasmer) before the app can use the change.

If the change has no effect on the API (e.g. internal refactor, tests only), still include the heading and write `Tidak ada perubahan API; frontend tidak perlu diubah.`

# Git & Deployment

- Deployment to Wasmer happens automatically when `main` is pushed to GitHub, so a push is a production deploy.
- NEVER run `git commit`, `git push`, or any other command that creates commits or updates a remote (`git merge`, `git rebase`, `git tag`, `git push --force`, `gh pr create`, etc.), even if the task seems finished or a skill/workflow suggests it. The user always commits and pushes manually.
- Leave all changes uncommitted in the working tree. At the end of a task, list the changed files so the user can review, commit, and push them.
- Read-only git commands (`git status`, `git diff`, `git log`) are fine.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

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

</laravel-boost-guidelines>
