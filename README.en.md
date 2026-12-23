<div align="center">

[Tiếng Việt](README.md) · **English**

<img src="public/brand/foup-ribbon-v2.webp" width="88" alt="FoUp logo">

# FoUp

**Minimal, self-hosted task management for small teams.**

Lists, drag-and-drop boards, documents and clear permissions.<br>
Works with Claude Code, Codex, Cursor and VS Code through MCP.

[![tests](https://github.com/maitrithanh/foup/actions/workflows/tests.yml/badge.svg)](https://github.com/maitrithanh/foup/actions/workflows/tests.yml)
[![MIT license](https://img.shields.io/badge/license-MIT-1a5ce0)](LICENSE)
![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777bb4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20?logo=laravel&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3-42b883?logo=vuedotjs&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-06b6d4?logo=tailwindcss&logoColor=white)

[Features](#features) · [Install](#install) · [Permissions](#permissions) · [AI connections](#ai-connections-mcp) · [ClickUp sync](#clickup-sync) · [Contributing](#contributing)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/images/en-list-dark.webp">
  <img src="docs/images/en-list-light.webp" alt="A project's task list grouped by status, with assignee, due date and priority columns">
</picture>

</div>

## Features

- **List and drag-and-drop board.** Edit assignees, due dates and priority right in the list, without opening the task.
- **Full task details.** Several assignees, subtasks, labels, attachments, change history, and rich text descriptions with Markdown support.
- **Recurring tasks.** Finish one and the next is created: daily, weekly, monthly or yearly.
- **Workspace-wide search.** Press Ctrl+K. Vietnamese accents are optional.
- **Trash.** Tasks, documents, projects and workspaces can be restored for 30 days.
- **Documents in every project.** Saved as you type. If two people edit at once, the later save is stopped with a warning instead of overwriting.
- **Inbox.** Tells you when your tasks change status, get assigned or receive comments, or when someone mentions you with `@name`.
- **Workspaces, folders, projects.** Shared or private projects, with custom icons for workspaces and folders.
- **Two-level permissions.** A role in the workspace, plus a role in each project.
- **AI connections through MCP.** AI tools read, create and edit tasks with the user's own permissions, and cannot delete anything.
- **ClickUp import.** One-way sync that can run again without creating duplicates.
- **English and Vietnamese.** Everyone picks their own language, including for emails. The server default is Vietnamese; set `APP_LOCALE=en` to change it.
- **Works on phones.** Light, dark or system appearance.

<table>
  <tr>
    <td width="50%">
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/images/en-board-dark.webp">
        <img src="docs/images/en-board-light.webp" alt="A drag-and-drop board with five status columns">
      </picture>
    </td>
    <td width="50%">
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/images/en-task-dark.webp">
        <img src="docs/images/en-task-light.webp" alt="The task dialog with description, subtasks and a comments column">
      </picture>
    </td>
  </tr>
  <tr>
    <td align="center">Board</td>
    <td align="center">Task details</td>
  </tr>
</table>

## Install

### With Docker

```sh
git clone https://github.com/maitrithanh/foup.git
cd foup
APP_LOCALE=en docker compose up -d --build
```

Open <http://localhost:8000> and create an account. MySQL and the scheduler are included, and the database is migrated on startup. Put `APP_LOCALE=en` in a `.env` file next to `compose.yaml` to keep it for later runs. The other values you can change, such as `DOCKER_APP_URL`, `DOCKER_DB_PASSWORD`, `REGISTRATION_ENABLED` and `MAIL_`, are in [compose.yaml](compose.yaml). To update, run `git pull` and then the last command again.

### Without Docker

You need PHP 8.4.1+, Composer, Node.js 20.19+ or 22.12+, and MySQL.

```sh
git clone https://github.com/maitrithanh/foup.git
cd foup
mysql -uroot -e 'create database foup character set utf8mb4'

composer setup          # installs packages, creates .env and tables, builds the interface
php artisan serve
```

Open <http://localhost:8000> and create an account. For an English default, set `APP_LOCALE=en` in `.env`. FoUp connects to MySQL as `root` with no password by default. If yours differs, run `cp .env.example .env` and edit the `DB_` lines before `composer setup`.

### Demo data

```sh
php artisan db:seed
```

Every demo account uses the password `password`, and the sample tasks are in Vietnamese. This is for trying FoUp out; don't load it on a real server.

| Email | Role |
|---|---|
| `an@foup.test` | Owner, also system admin |
| `binh@foup.test` | Admin |
| `chi@foup.test` | Member |
| `dung@foup.test` | Guest |

### Updating

```sh
git pull
composer install && npm install
php artisan migrate
php artisan storage:link
npm run build
```

### Before going live

- Set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL` to your domain, and use HTTPS.
- For internal use, set `REGISTRATION_ENABLED=false`: after the first account, only invited people can sign up.
- Behind a reverse proxy (nginx, Caddy, Traefik), set `TRUSTED_PROXIES` to the proxy's address so FoUp detects HTTPS and client IPs correctly. Use `*` only if nobody can reach FoUp without going through the proxy.
- Run `php artisan optimize` after each update. `/up` returns 200 while the app is running, for monitoring.
- Make someone a system admin: `php artisan user:admin you@example.com`.
- Fill in the `MAIL_` lines in `.env` (Gmail, Resend or any SMTP server) to send invitations, verification emails and password reset links. Links in emails use `APP_URL`. Without email, get a reset link with `php artisan user:reset-link you@example.com`.
- Keep `php artisan schedule:work` running, or add the cron entry `* * * * * php artisan schedule:run`. It empties the trash daily and syncs ClickUp every 5 minutes.
- Attachments can be up to 20 MB, but PHP accepts only 2 MB by default. Copy the first two lines of [docker/php.ini](docker/php.ini) into your `php.ini`.
- Back up both the database and `storage/app`, and keep your `APP_KEY` safe: ClickUp tokens are encrypted with it.

```sh
# Docker: these two commands produce a backup you can fully restore from
docker compose exec -T db sh -c 'mysqldump --single-transaction --no-tablespaces -ufoup -p"$MYSQL_PASSWORD" foup' > foup.sql
docker compose exec -T app tar -czf - -C /app storage/app > foup-storage.tar.gz
```

## Permissions

| Role | Shared projects | Private projects | Manage members, create projects | Delete or transfer the workspace |
|---|---|---|:---:|:---:|
| **Owner** | Full access | Full access | ✓ | ✓ |
| **Admin** | Full access | Full access | ✓ | |
| **Member** | Work on tasks | When added | | |
| **Guest** | View and comment when added | View and comment when added | | |

Within a project, a member can be made a Manager, Member or Viewer. Members can only delete tasks they created.

System admins (`/admin`) lock accounts and grant admin rights, but cannot read workspaces they don't belong to.

## AI connections (MCP)

1. An owner or admin turns on **AI connections (MCP)** in **Members and settings → General**. It is off by default.
2. Each person opens the account menu, chooses **AI connections**, creates an access token and copies the ready-made configuration.

For example, with Claude Code:

```sh
claude mcp add --scope user --transport http foup http://localhost:8000/mcp \
  --header "Authorization: Bearer ACCESS_TOKEN"
```

Tokens can be read-only and can expire. Revoking a token, locking an account or turning the setting off takes effect immediately. OAuth is not supported yet, so FoUp can't be added to claude.ai or ChatGPT on the web.

## ClickUp sync

Open **Members and settings → ClickUp**, paste your personal API token (`pk_…`), choose lists and start the sync. FoUp only reads from ClickUp and never writes back.

<details>
<summary>What is imported, and what happens when you sync again</summary>

<br>

- **Imported:** task names, descriptions, checklists, status, priority, dates, assignees, subtasks, comments, tags (as labels) and attachments up to 20 MB. Lists become projects and folders stay folders.
- **Not imported:** custom fields, tracked time and ClickUp Docs.
- **Tasks changed in ClickUp:** ClickUp wins. Unchanged tasks keep your edits in FoUp.
- **Tasks deleted in FoUp:** not imported again. Tasks deleted in ClickUp stay in FoUp.
- **Assignees:** matched by email. People without an account get their tasks on the first sync after they join the workspace.

</details>

To sync every 5 minutes, keep `php artisan schedule:work` running.

## Development

```sh
composer dev                                                      # server and Vite
mysql -uroot -e 'create database foup_test character set utf8mb4' # once, for the tests
php artisan test
vendor/bin/pint                                                   # formats PHP
```

| Path | What it holds |
|---|---|
| `app/Policies`, `Project::roleOf()` | Permission rules |
| `Project::updateTask()` | Every task change goes through here, from the web and from AI |
| `app/Mcp/Tools` | Tools for AI |
| `app/Support/RichText.php` | Cleans the HTML of descriptions and documents before saving |
| `resources/js/Pages`, `resources/js/Components` | The Vue interface |
| `lang/en.json` | English text, keyed by the Vietnamese sentence; shared by PHP and Vue |
| `resources/css/app.css` | Colors and shared styles; the main color is `--color-primary` |

## Contributing

All contributions are welcome, and issues and pull requests in English are fine. [CONTRIBUTING.md](CONTRIBUTING.md) explains how to run FoUp locally and the project's conventions (in Vietnamese). Changes between versions are in [CHANGELOG.md](CHANGELOG.md).

Found a vulnerability? Report it privately as described in [SECURITY.md](SECURITY.md); please don't open a public issue.

## License

Released under the [MIT license](LICENSE): you are free to use, modify and distribute it, commercially too, as long as you keep the copyright notice.

FoUp is built on [Laravel](https://laravel.com), [Inertia](https://inertiajs.com), [Vue](https://vuejs.org), [Tailwind CSS](https://tailwindcss.com), [Reka UI](https://reka-ui.com), [Tiptap](https://tiptap.dev), [Sonner](https://vue-sonner.vercel.app), [Lucide](https://lucide.dev) and [Iconsax](https://iconsax.io). The way work is organized is inspired by [Plane](https://plane.so) and [ClickUp](https://clickup.com); FoUp is not affiliated with either.
