<div align="center">

[Tiếng Việt](README.md) · **English**

<img src="public/brand/foup-liquid.webp" width="88" alt="FoUp logo">

# FoUp

**Minimal, self-hosted task management for small teams.**

Lists, boards, documents and clear permissions.<br>
Works with Claude Code, Codex, Cursor and VS Code through MCP.

[![tests](https://github.com/maitrithanh/foup/actions/workflows/tests.yml/badge.svg)](https://github.com/maitrithanh/foup/actions/workflows/tests.yml)
[![MIT license](https://img.shields.io/badge/license-MIT-1a5ce0)](LICENSE)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/images/list-dark.webp">
  <img src="docs/images/list-light.webp" alt="A project's task list grouped by status, with assignee, due date and priority columns">
</picture>

</div>

> The interface is in Vietnamese only for now. Help with translation is welcome.

## Features

- **List and drag-and-drop board.** Edit assignees, due dates and priority right in the list.
- **Full task details.** Several assignees, subtasks, labels, attachments, comments with `@mentions`, history, recurring tasks, rich text and Markdown.
- **Project documents** that save as you type and never overwrite someone else's edit.
- **Workspace search** (Ctrl+K), an inbox, and a trash that keeps items for 30 days.
- **Two-level permissions.** Workspace roles (owner, admin, member, guest) plus a role in each project, with private projects.
- **AI access through MCP.** Tools read, create and edit with the user's own permissions and cannot delete anything. Off by default.
- **One-way ClickUp import** that can run again without creating duplicates.

## Install

```sh
git clone https://github.com/maitrithanh/foup.git
cd foup
docker compose up -d --build
```

Open <http://localhost:8000> and create an account. MySQL, the scheduler and database migrations are included. To update, run `git pull` and the last command again.

Without Docker you need PHP 8.4.1+, Composer, Node.js 20.19+ or 22.12+, and MySQL:

```sh
mysql -uroot -e 'create database foup character set utf8mb4'
composer setup
php artisan serve
```

## Before going live

| Setting | Why |
|---|---|
| `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` | Correct links, no error details shown to visitors. With Docker, set `DOCKER_APP_URL`. |
| `REGISTRATION_ENABLED=false` | After the first account, only invited people can sign up. |
| `TRUSTED_PROXIES` | Your reverse proxy's address, so HTTPS and client IPs are detected. |
| `MAIL_*` | Needed for invitations, email verification and password resets. |
| `php artisan user:admin you@example.com` | Makes an account a system administrator. |
| `php artisan schedule:work` | Empties the trash daily and syncs ClickUp hourly. Docker already runs it. |

Back up the database, `storage/app` and your `APP_KEY`. `/up` returns 200 while the app is running.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md); issues and pull requests in English are fine. Report vulnerabilities privately, as described in [SECURITY.md](SECURITY.md).

## License

[MIT](LICENSE). FoUp is not affiliated with ClickUp or Plane.
