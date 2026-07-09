# Using the Design Playground Template

This template is ready to be cloned and customized for new design playground projects.

## For AI Agents

When asked to "create a design playground", use this template:

```bash
# 1. Clone the template
cp -r template-design-playground my-new-playground
cd my-new-playground

# 2. Run the setup script (auto-creates KV namespaces, updates wrangler.toml)
chmod +x setup.sh
./setup.sh

# 3. Test locally
wrangler pages dev .

# 4. Deploy to Cloudflare
wrangler pages deploy .
```

## What's Included

| File | Purpose |
|---|---|
| `index.html` | Full UI for creating, listing, and loading configs |
| `functions/api/configs.js` | GET/POST routes for config management |
| `functions/api/configs/[id].js` | GET route for single config retrieval |
| `wrangler.toml` | Cloudflare Pages config (KV binding) |
| `setup.sh` | Auto-setup script (creates KV namespaces, updates config) |
| `.github/workflows/deploy.yml` | GitHub Actions CI/CD pipeline |
| `README.md` | Full documentation and troubleshooting |

## Customization Checklist

After cloning, consider:

- [ ] **Rename project** in `wrangler.toml` (`name = "my-design-system"`)
- [ ] **Update theme** — edit CSS variables in `index.html` (colors, fonts, spacing)
- [ ] **Add branding** — update title and header in `index.html`
- [ ] **Extend API** — add custom routes in `functions/api/`
- [ ] **Connect GitHub** — push to GitHub, add `CLOUDFLARE_API_TOKEN` secret, enable auto-deploy
- [ ] **Add custom domain** — configure in Cloudflare Pages dashboard

## Typical Workflow for Agents

```
User: "Create a design playground for my component library"
  ↓
Agent: "I'll create a new design playground using the template"
  ↓
Agent: (runs setup script automatically)
  ↓
Agent: "Deployment live at https://my-design-lib.pages.dev"
  ↓
Agent: (provides link + API documentation)
```

## Troubleshooting

If `setup.sh` fails:

1. **Manually create KV namespaces:**
   ```bash
   wrangler kv:namespace create CONFIGS
   wrangler kv:namespace create CONFIGS --preview
   ```

2. **Copy IDs into `wrangler.toml`:**
   ```toml
   [[kv_namespaces]]
   binding = "CONFIGS"
   id = "abc123..."
   preview_id = "def456..."
   ```

3. **Test locally:**
   ```bash
   wrangler pages dev .
   ```

4. **Deploy:**
   ```bash
   wrangler pages deploy .
   ```

## Adding Custom Routes

Example: Add `/api/export` to export all configs as JSON

**File: `functions/api/export.js`**
```javascript
export async function onRequest({ request, env }) {
  if (request.method === 'GET') {
    const raw = await env.CONFIGS.get('index');
    const index = raw ? JSON.parse(raw) : [];
    
    const configs = await Promise.all(
      index.map(async (item) => {
        const data = await env.CONFIGS.get(`config:${item.id}`);
        return JSON.parse(data);
      })
    );
    
    return new Response(JSON.stringify(configs, null, 2), {
      headers: { 'Content-Type': 'application/json' }
    });
  }
  return new Response('Not found', { status: 404 });
}
```

Access at: `/api/export`

## Extending the UI

The `index.html` is self-contained — no build step needed. Just edit and deploy:

- Add new sections (panels, tabs, sidebars)
- Embed custom components or iframes
- Add interactive editors or visualizers
- Connect to external APIs via `/api/*` routes

## GitHub Auto-Deploy Setup

1. **Push to GitHub:**
   ```bash
   git init
   git add .
   git commit -m "Initial design playground"
   git remote add origin https://github.com/yourname/my-playground.git
   git push -u origin main
   ```

2. **Add Cloudflare API token:**
   - GitHub repo → Settings → Secrets and variables → Actions
   - Add secret: `CLOUDFLARE_API_TOKEN`
   - Value: Get from https://dash.cloudflare.com/profile/api-tokens

3. **Connect Cloudflare Pages (optional):**
   - Cloudflare dashboard → Pages → New project
   - Connect GitHub repo
   - Build command: (leave blank)
   - Output directory: `.`
   - Deploy!

Now every push to `main` auto-deploys.

## Resources

- [Cloudflare Pages Docs](https://developers.cloudflare.com/pages/)
- [Wrangler CLI](https://developers.cloudflare.com/workers/wrangler/)
- [KV Storage](https://developers.cloudflare.com/workers/runtime-apis/kv/)
- [Pages Functions](https://developers.cloudflare.com/pages/functions/)

---

**Template Location:** `/Users/cybersoulja/design-playground/template-design-playground/`  
**Use Case:** Quick-start for design systems, component libraries, configuration dashboards  
**Time to Deploy:** ~5 minutes with `setup.sh`
