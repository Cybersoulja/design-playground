# CLAUDE.md — design-playground

Static UI playground deployed to Cloudflare Pages with a KV-backed API. Includes a second Worker for Puppeteer-based screenshot capture.

## Structure

```
design-playground/
├── index.html                          # Main playground UI
├── design-playground.html              # Alternate UI entry
├── functions/api/                      # Cloudflare Pages Functions (API routes)
│   ├── configs.js                      # GET/POST /api/configs
│   └── configs/[id].js                 # GET /api/configs/:id
└── workers/design-playground-browser/ # Separate Worker — browser rendering
    └── src/index.js
```

## Dev & Deploy (Pages)

```bash
wrangler dev      # Local dev with KV bindings
wrangler deploy   # Deploy to Cloudflare Pages
```

## Dev & Deploy (Browser Worker)

```bash
cd workers/design-playground-browser
npm run dev           # wrangler dev (port 8787, local)
npm run dev:remote    # wrangler dev --remote (uses real Browser binding)
npm run deploy        # Deploy to Cloudflare Workers
```

## Cloudflare Resources

| Resource | Binding | ID |
|---|---|---|
| KV namespace | `CONFIGS` (Pages) | `1f2e610fe5f84830a5397ab88782a802` |
| KV preview | `CONFIGS` (preview) | `922d335b1b554dd9a1e7fa50ac7c90da` |
| Browser Rendering | `BROWSER` (browser worker) | remote binding |

Account: **Oneseco Media Network** (`fc7eb6799b923097c7be14b9f2afcd80`)

## API Routes (Pages Functions)

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/configs` | List last 20 saved configs |
| POST | `/api/configs` | Save config `{ name, state }` → returns `{ id }` |
| GET | `/api/configs/:id` | Fetch a single config by ID |

IDs are 6-char nanoid. Index capped at 20 entries in KV key `index`. Configs stored as `config:<id>`.

## Browser Worker Routes

| Method | Path | Purpose |
|---|---|---|
| GET | `/` | HTML UI — renders screenshot of target URL |
| GET | `/api/screenshot` | PNG screenshot via Puppeteer |
| GET | `/api/health` | Health check |

### Screenshot params

| Param | Default | Notes |
|---|---|---|
| `url` | `https://design-playground.oneseco.com` | Target URL |
| `selector` | `.card` | CSS selector to crop screenshot to |
| `mobile` | `1` | `0` to disable mobile viewport (390×844, 3× DPR) |
| `fullPage` | — | `1` for full-page capture (no selector) |

Default target: `https://design-playground.oneseco.com`  
Worker name: `design-playground-browser`  
Uses `@cloudflare/puppeteer` with remote Browser binding.
