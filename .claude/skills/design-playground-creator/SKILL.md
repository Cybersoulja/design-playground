# design-playground-creator

**Purpose:** Scaffold and deploy a new Cloudflare Pages project with Design Playground (static UI + KV-backed API).

**Triggers:**
- "Create a design playground"
- "Create a Cloudflare page with design playground"
- "Set up a new design playground project"
- "Deploy design playground to Cloudflare"
- "Auto-create design playground"

## What This Skill Does

Automates the full workflow to create and deploy a Design Playground Cloudflare Pages project:

1. **Create project structure** — static HTML files, Pages Functions directory, wrangler config
2. **Configure KV binding** — create or reference a KV namespace for config storage
3. **Initialize API routes** — scaffold Pages Functions for `/api/configs` and `/api/configs/:id`
4. **Set up wrangler.toml** — bind KV namespace with correct preview/production IDs
5. **Deploy to Cloudflare** — push to Cloudflare Pages with one command

## Workflow

### Quick Path: Use the Template (Recommended)

For fastest deployment, use the ready-made template:

```bash
# 1. Clone template
cp -r /Users/cybersoulja/design-playground/template-design-playground my-project
cd my-project

# 2. Auto-setup (creates KV, updates config)
./setup.sh

# 3. Deploy
wrangler pages deploy .
```

**Done in ~2 minutes.** Template includes:
- Pre-built UI (`index.html`)
- API routes (`functions/api/configs.js`, `configs/[id].js`)
- Auto-setup script (`setup.sh`)
- GitHub Actions workflow (`.github/workflows/deploy.yml`)
- Full documentation (`README.md`)

See: [template-design-playground/TEMPLATE.md](/Users/cybersoulja/design-playground/template-design-playground/TEMPLATE.md)

### Step 1: Gather Project Details

Ask the user for:
- **Project name** (e.g., `my-design-playground`): Used for wrangler project name and directory name
- **Cloudflare account** (Oneseco Media Network or other): Determines which account to deploy to
- **Use template?** (recommended: yes) — Clone and auto-setup with `setup.sh`
- **Custom features** (optional):
  - Include Browser Worker for screenshots? (yes/no)
  - Next.js app? (yes/no)
  - Just static + API? (default)

### Step 2: Create Project Structure

```bash
mkdir -p <project-name>
cd <project-name>
cat > wrangler.toml << EOF
name = "<project-name>"
pages_build_output_dir = "."
compatibility_date = "2024-01-01"

[[kv_namespaces]]
binding = "CONFIGS"
id = "<production-kv-id>"
preview_id = "<preview-kv-id>"
EOF
```

Create these files from templates:
- `index.html` — Main UI (use existing design-playground/index.html as reference)
- `design-playground.html` — Alternate entry point
- `functions/api/configs.js` — GET/POST routes for configs
- `functions/api/configs/[id].js` — GET route for single config

### Step 3: Create or Reference KV Namespace

**Option A: Create new KV namespace**
```bash
wrangler kv:namespace create CONFIGS
wrangler kv:namespace create CONFIGS --preview
```
Extract IDs from output and update wrangler.toml.

**Option B: Reuse existing KV namespace**
If user provides existing KV IDs, add them directly to wrangler.toml.

### Step 4: Initialize Pages Functions

Copy or scaffold:
- `functions/api/configs.js` with POST/GET logic
- `functions/api/configs/[id].js` with single-config GET logic

Reference: [design-playground/functions/api/configs.js](/Users/cybersoulja/design-playground/functions/api/configs.js)

**Key functions to include:**
- `nanoid6()` — Generate 6-char config IDs
- `json()` — Response helper with CORS headers
- `CORS` headers — Allow cross-origin requests
- Index management — Keep last 20 configs in KV key `index`

### Step 5: Deploy to Cloudflare

```bash
# Authenticate if needed
wrangler login

# Deploy
wrangler pages deploy .
```

Output will include live URL (e.g., `https://<project-name>.<account>.pages.dev`).

### Step 6: Verify Deployment

Test API routes:
```bash
curl https://<project-url>/api/configs
curl -X POST https://<project-url>/api/configs \
  -d '{"name":"test","state":{}}' \
  -H 'Content-Type: application/json'
```

Check KV namespace:
- Go to Cloudflare dashboard → Storage → KV
- Verify `CONFIGS` namespace exists and contains entries

## API Endpoints Reference

| Method | Path | Input | Output |
|---|---|---|---|
| GET | `/api/configs` | — | `[{id, name, timestamp}]` (last 20) |
| POST | `/api/configs` | `{name, state}` | `{id}` |
| GET | `/api/configs/:id` | — | `{id, name, state, timestamp}` |

**Notes:**
- IDs are 6-char nanoids
- Index stored in KV key `index` (max 20 entries)
- Configs stored as `config:<id>`
- Full state object returned in GET requests

## Common Variations

### Add Browser Worker for Screenshots

If user wants screenshot capability:
1. Create `workers/design-playground-browser/`
2. Copy in Puppeteer-based screenshot handler
3. Add Browser binding to root wrangler.toml
4. Deploy separately: `cd workers/design-playground-browser && npm run deploy`

See: [design-playground/workers/design-playground-browser/](/Users/cybersoulja/design-playground/workers/design-playground-browser/)

### Add Next.js/OpenNext App

If user wants full React app:
1. Create nested Next.js project in `…/<project-name>/`
2. Configure OpenNext for Cloudflare
3. Set up wrangler.jsonc with bindings
4. Deploy via `npm run deploy` from nested dir

See: [design-playground/.../design-playground/](/Users/cybersoulja/design-playground/…/design-playground/)

### Custom Styling & Theming

Modify `index.html` CSS variables:
- `--bg`, `--surface`, `--surface2` — background layers
- `--text`, `--text-muted` — text colors
- `--accent`, `--accent-hover` — primary color
- `--radius` — border radius

See: [design-playground/index.html#L12](/Users/cybersoulja/design-playground/index.html#L12)

## Error Handling

| Error | Cause | Fix |
|---|---|---|
| `KV namespace not found` | Binding mismatch in wrangler.toml | Verify KV IDs with `wrangler kv:namespace list` |
| `403 Forbidden on POST` | Missing CORS headers | Ensure CORS object is spread in response headers |
| `Page not found (404)` | wrangler.toml missing KV binding | Add `[[kv_namespaces]]` section |
| `Deployment fails` | Not authenticated with Cloudflare | Run `wrangler login` first |

## Post-Deployment Steps

1. **Add custom domain** (optional):
   ```bash
   wrangler pages project create --production-branch main
   wrangler pages publish . --project=<project-name>
   ```
   Then go to Cloudflare dashboard → Pages → Custom Domain

2. **Set up GitHub deployment** (optional):
   - Connect GitHub repo to Pages project
   - Configure automatic deployments on push

3. **Monitor KV storage**:
   - Use Cloudflare dashboard to inspect configs
   - Set up alerts for quota usage

## Testing Checklist

- [ ] `wrangler pages dev .` runs locally on http://localhost:8787
- [ ] `GET /api/configs` returns empty array `[]` initially
- [ ] `POST /api/configs` with valid `{name, state}` returns `{id: "abc123"}` (6-char ID)
- [ ] `GET /api/configs/:id` retrieves saved config
- [ ] `curl -X OPTIONS /api/configs` returns 204 with CORS headers
- [ ] Deployed URL serves `index.html` at root
- [ ] KV namespace exists in Cloudflare dashboard
- [ ] Preview and production KV namespaces are different

## References

- [Template — Ready to Clone](/Users/cybersoulja/design-playground/template-design-playground) — Fastest way to create a new playground
- [Template Documentation](/Users/cybersoulja/design-playground/template-design-playground/TEMPLATE.md)
- [Existing design-playground project](/Users/cybersoulja/design-playground)
- [AGENTS.md - Multi-surface development guide](/Users/cybersoulja/design-playground/AGENTS.md)
- [Cloudflare Pages Functions docs](https://developers.cloudflare.com/pages/functions/)
- [Wrangler CLI reference](https://developers.cloudflare.com/workers/wrangler/)
