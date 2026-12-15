# Conao

A free, self-hosted task manager. Simple, fast, and works on any device.

**[Website](https://conao.app/) · [Releases](https://conao.app/releases)**

[![Screenshots on conao.app](docs/screenshot.png)](https://conao.app/)

> More screenshots available on the [website](https://conao.app/#see-it-in-action).

## Features

- **Inbox** — Quickly capture tasks and sort them later
- **Upcoming View** — See what's coming up across all your lists
- **Task Lists & Groups** — Organize tasks into lists and group them however you like
- **Archive** — Done tasks stay out of sight but never lost
- **Deadlines & Planned Dates** — Set due dates and plan when to work on tasks
- **Notes** — Add details and context to any task
- **Workspaces** — Separate personal, work, or side projects cleanly
- **Optional MCP Server** — Connect AI assistants via OAuth 2.1 with per-workspace read or read/write access
- **Dark & Light Theme** — Choose the look that suits you

## Installation

Conao is distributed as a Docker image.

### 1. Create a `compose.yaml`

```yaml
services:
    conao:
        image: beromir/conao:latest
        container_name: conao
        restart: unless-stopped
        ports:
            - '8093:80'
        environment:
            - APP_URL=http://conao.localhost
            - APP_KEY="GENERATED_KEY"
        volumes:
            - ./sqlite:/app/database/sqlite
```

Set `APP_URL` to the URL where you will access Conao.

### 2. Start the container

```bash
docker compose up -d
```

### 3. Generate an application key

```bash
docker exec -it conao php artisan key:generate --show
```

### 4. Set the application key

Copy the generated key and set it as the `APP_KEY` environment variable in your `compose.yaml`.

### 5. Recreate the container

```bash
docker compose up -d --force-recreate
```

## Disabling Registration

Registration is enabled by default so you can create your account on first launch. Once you have created the accounts you need, add `CONAO_REGISTRATION_ENABLED=false` to the `environment` list in your `compose.yaml` and recreate the container to disable `/register` and hide the sign-up link.

## Optional MCP Support

Conao includes an optional [Model Context Protocol (MCP)](https://modelcontextprotocol.io/) server using OAuth 2.1. It is disabled by default.

To enable it, add `CONAO_MCP_ENABLED=true` to the `environment` list in your `compose.yaml` and recreate the container. OAuth keys are generated automatically inside your mounted `./sqlite` volume on first boot.

Connect any OAuth-capable MCP client to `<APP_URL>/mcp` and choose which workspace and permission level (read-only or read & write) to grant during authorization. Connected clients can be managed and revoked under **Settings → MCP**.

To point an assistant at something specific, use **Copy for MCP** in the ⋯ menu of a task, list or group. It copies a reference with the ID the MCP tools expect, such as `Conao task "Fix login" (task_id: 42)`, to paste into the chat.

## License

[MIT](LICENSE)
