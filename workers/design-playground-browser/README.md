# Design Playground Browser Worker

Cloudflare Worker for Browser Rendering against the Design Playground.

## What it does

- Uses a Cloudflare `browser` binding through `@cloudflare/puppeteer`
- Serves a small mobile-friendly UI at `/`
- Captures screenshots at `/api/screenshot?url=...`
- Targets `https://design-playground.oneseco.com` by default

## Local development

```bash
cd workers/design-playground-browser
npm install
npm run dev:remote
```

The Worker runs on `http://localhost:8787`.

## Tunnel

The `Kevo` tunnel is configured to expose:

```text
https://design-playground.oneseco.com -> http://localhost:8787
```

Start the tunnel on the machine running the Worker:

```bash
cloudflared tunnel run Kevo
```

Then open `https://design-playground.oneseco.com` on an iPhone to hit the local Worker through Cloudflare Tunnel.
