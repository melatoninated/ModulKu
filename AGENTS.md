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
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
