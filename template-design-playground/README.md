# Design Playground Template

Quick-start template for deploying a Design Playground project to Cloudflare Pages.

## Quick Setup (5 minutes)

### 1. Create KV Namespaces

```bash
# Log in to Cloudflare
wrangler login

# Create production and preview namespaces
wrangler kv:namespace create CONFIGS
wrangler kv:namespace create CONFIGS --preview
```

Copy the IDs from the output (e.g., `a1b2c3d4e5f6g7h8`).

### 2. Update wrangler.toml

Open `wrangler.toml` and replace:
```toml
[[kv_namespaces]]
binding = "CONFIGS"
id = "YOUR_PRODUCTION_ID_HERE"
preview_id = "YOUR_PREVIEW_ID_HERE"
```

### 3. Test Locally

```bash
wrangler pages dev .
```

Visit `http://localhost:8787` and test:
- Create a config with name and JSON state
- See it appear in the list
- Click to load it back

### 4. Deploy to Cloudflare

```bash
wrangler pages deploy .
```

Your site is now live at `https://<project>.pages.dev/`

## File Structure

```
.
├── wrangler.toml                 # Cloudflare config (update KV IDs here)
├── index.html                    # Main UI — create and manage configs
└── functions/api/
    ├── configs.js                # GET /api/configs, POST /api/configs
    └── configs/[id].js           # GET /api/configs/:id
```

## API Reference

### GET /api/configs

List the last 20 saved configurations.

**Response:**
```json
[
  {
    "id": "abc123",
    "name": "Dark Theme v2",
    "timestamp": "2026-03-15T14:22:00.000Z"
  }
]
```

### POST /api/configs

Save a new configuration.

**Request:**
```json
{
  "name": "Dark Theme v2",
  "state": {
    "colors": { "primary": "#7c6ff7" },
    "layout": { "sidebar": true }
  }
}
```

**Response:**
```json
{
  "id": "abc123"
}
```

### GET /api/configs/:id

Fetch a single configuration by ID.

**Response:**
```json
{
  "id": "abc123",
  "name": "Dark Theme v2",
  "state": {
    "colors": { "primary": "#7c6ff7" },
    "layout": { "sidebar": true }
  },
  "timestamp": "2026-03-15T14:22:00.000Z"
}
```

## Customization

### Change Theme

Edit the CSS variables in `index.html`:

```css
:root {
  --bg: #0f0f11;              /* Background */
  --surface: #18181c;         /* Card background */
  --accent: #7c6ff7;          /* Primary color */
  --text: #e8e8f0;            /* Text color */
  --text-muted: #7878a0;      /* Muted text */
}
```

### Add Custom Routes

1. Create `functions/api/my-route.js`
2. Export `onRequest(context)`
3. Routes map to file paths: `my-route.js` → `/api/my-route`

Example:
```javascript
export async function onRequest({ request, env }) {
  if (request.method === 'GET') {
    return new Response('Hello World');
  }
  return new Response('Not found', { status: 404 });
}
```

### Connect to External Services

Use the KV namespace to store:
- Design system tokens
- Component state snapshots
- User preferences
- Theme configurations

Example: Save API tokens securely in Cloudflare Workers Secrets:

```bash
wrangler secret put API_TOKEN
```

Then access in functions:
```javascript
const token = env.API_TOKEN;
```

## Troubleshooting

### `KV namespace not found`

**Problem:** `Error: Namespace CONFIGS not found`

**Fix:** Update `wrangler.toml` with correct KV IDs from Step 1.

Verify with:
```bash
wrangler kv:namespace list
```

### `403 Forbidden on POST`

**Problem:** CORS error or authentication issue

**Fix:** Ensure `CORS` headers are included in all responses:
```javascript
const CORS = {
  'Access-Control-Allow-Origin': '*',
  'Access-Control-Allow-Methods': 'GET, POST, OPTIONS',
};
```

### `wrangler pages dev` won't start

**Problem:** Port 8787 already in use

**Fix:** Kill existing process or use different port:
```bash
wrangler pages dev . --port 9000
```

### Saved configs disappear after reload

**Problem:** KV preview namespace is separate from production

**Fix:** 
- Preview namespace (`--preview`) is for local testing
- Production namespace is live at `*.pages.dev`
- They don't share data — this is intentional

To test production KV, deploy and check dashboard at `Cloudflare → Storage → KV → CONFIGS`.

## Deployment Options

### GitHub Auto-Deploy

1. Push this repo to GitHub
2. Go to Cloudflare Pages dashboard
3. Create new project → connect GitHub repo
4. Branch: `main`
5. Build command: (leave blank)
6. Output directory: `.` (current directory)
7. Add environment variable: (none needed for basic setup)

Every push to `main` will auto-deploy.

### Custom Domain

After deployment:
1. Go to Pages project settings
2. Add custom domain (e.g., `designs.example.com`)
3. Update DNS records as prompted

### CI/CD Pipeline

Deploy from GitHub Actions:

```yaml
name: Deploy Design Playground

on:
  push:
    branches: [main]

jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - uses: cloudflare/wrangler-action@v3
        with:
          apiToken: ${{ secrets.CLOUDFLARE_API_TOKEN }}
```

## Monitoring

### View KV Storage

1. Cloudflare Dashboard → Storage → KV
2. Click `CONFIGS` namespace
3. Browse keys and values
4. Delete or edit entries manually

### Monitor Traffic

Cloudflare Pages automatically logs all requests. View in dashboard:
1. Pages → Your Project → Analytics
2. Check request count, errors, cache hit rate

### Set Alerts

Create alerts in Cloudflare:
1. Notifications → Create Alert Policy
2. Monitor: Pages deployments, KV quota usage
3. Alert when quota > 80%

## Next Steps

- **Add Next.js app:** Copy template to `…/design-playground/` for full React app
- **Add Browser Worker:** Create screenshot service using Puppeteer
- **Custom styling:** Edit CSS variables and HTML layout
- **API expansion:** Add more routes in `functions/api/`
- **Database:** Migrate KV data to Supabase or PostgreSQL

## Support

- [Cloudflare Pages Docs](https://developers.cloudflare.com/pages/)
- [Wrangler CLI Reference](https://developers.cloudflare.com/workers/wrangler/)
- [KV Storage Docs](https://developers.cloudflare.com/workers/runtime-apis/kv/)

---

**Created:** 2026-07-08  
**Template Version:** 1.0  
**Cloudflare Account:** Oneseco Media Network
