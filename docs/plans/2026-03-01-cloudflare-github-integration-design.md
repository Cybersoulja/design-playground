# Design: Cloudflare + GitHub Integration for Design Playground

**Date:** 2026-03-01
**Status:** Approved
**Approach:** Option C — Cloudflare Pages (static hosting) + Pages Functions (KV API)

---

## Problem

The design playground is a local single-file HTML tool. There is no way to share a specific configuration, host it publicly, or persist named presets across sessions.

## Goals

- Host the playground publicly via Cloudflare Pages, auto-deploying from GitHub
- Allow users to save and load named design configurations via shareable URLs
- Keep the tool zero-dependency and single-file for the static layer
- No auth required for MVP

---

## Architecture

### Repository Structure

```
design-playground/
├── index.html                  ← renamed from design-playground.html
├── functions/
│   └── api/
│       └── configs.js          ← Pages Function (KV API)
├── wrangler.toml               ← local dev + KV namespace binding
└── docs/
    └── plans/
        └── 2026-03-01-cloudflare-github-integration-design.md
```

### Deployment Pipeline

```
git push → GitHub (main) → Cloudflare Pages auto-deploy
                                ├── index.html  (CDN-cached static asset)
                                └── functions/api/configs.js  (Worker at /api/configs)
```

No GitHub Actions needed. Pages detects the `functions/` directory automatically.

---

## KV API — `functions/api/configs.js`

### KV Namespace

- Name: `CONFIGS`
- Key pattern: `config:<nanoid6>` (e.g. `config:xK9mP2`)
- Value: JSON string of `{ name, state, createdAt }`
- Index key: `index` → JSON array of `{ id, name, createdAt }` (last 20, LIFO)

### Routes

| Method | Path | Description |
|--------|------|-------------|
| `POST` | `/api/configs` | Save config, return `{ id }` |
| `GET` | `/api/configs/:id` | Load config by ID |
| `GET` | `/api/configs` | List last 20 saved configs |

### POST `/api/configs`

Request body:
```json
{ "name": "My Dark Card", "state": { ...all control values... } }
```

Response:
```json
{ "id": "xK9mP2" }
```

Logic:
1. Generate 6-char nanoid
2. `KV.put("config:xK9mP2", JSON.stringify({ name, state, createdAt }))`
3. Read `index`, prepend new entry, trim to 20, write back
4. Return `{ id }`

### GET `/api/configs/:id`

Response:
```json
{ "name": "My Dark Card", "state": { ... }, "createdAt": "..." }
```

### GET `/api/configs`

Response:
```json
[{ "id": "xK9mP2", "name": "My Dark Card", "createdAt": "..." }, ...]
```

---

## In-Tool UI Changes

### Header Bar

Two new buttons added right of the preset bar:

```
[Minimal] [Elevated] [Bold] [Soft] [Sharp]    [Save ↑]  [Load ↓]
```

### Save Flow

1. Click **Save** → inline popover appears below button
2. Popover contains: name `<input>` (placeholder "Name this config…") + "Save & copy link" button
3. On submit: POST `/api/configs` → receive `id` → build URL `https://<pages-domain>/?c=<id>` → copy to clipboard
4. Toast: "Link copied!" for 2s, popover closes

### Load Flow

1. Click **Load** → inline popover appears
2. Two tabs: **By URL/ID** (text input) and **Recent** (list of last 20 from `GET /api/configs`)
3. On load: GET `/api/configs/<id>` → call `applyPreset()`-style function with returned state

### URL Param Auto-Load

On `DOMContentLoaded`: if `?c=<id>` present in URL, silently fetch and apply config. No UI interruption.

---

## `wrangler.toml`

```toml
name = "design-playground"
compatibility_date = "2024-01-01"

[[kv_namespaces]]
binding = "CONFIGS"
id = "<production-kv-id>"
preview_id = "<preview-kv-id>"
```

### Local Dev

```bash
npx wrangler pages dev . --kv CONFIGS
```

---

## What's Out of Scope (MVP)

- Authentication / private configs
- Config editing or deletion
- Rate limiting (rely on Cloudflare WAF if needed)
- GitHub Gist integration
- Config expiry / TTL

---

## Success Criteria

- `git push` to `main` deploys to Cloudflare Pages within ~60s
- Save generates a shareable URL that fully restores config on open
- Load popover lists recent saves and accepts a pasted URL/ID
- Works locally via `wrangler pages dev`
