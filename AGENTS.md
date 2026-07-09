# Repository Guidelines

## Project Structure & Module Organization
This repository has two active surfaces:

- Root static Cloudflare Pages prototype: [index.html](/Users/cybersoulja/design-playground/index.html), [design-playground.html](/Users/cybersoulja/design-playground/design-playground.html), and Pages Functions in [functions/api](/Users/cybersoulja/design-playground/functions/api).
- Nested Next.js/OpenNext app: [`…/design-playground/`](/Users/cybersoulja/design-playground/…/design-playground) with App Router code in [`src/app`](/Users/cybersoulja/design-playground/…/design-playground/src/app), static assets in `public/`, and Cloudflare worker config in `wrangler.jsonc`.

Planning notes live in [`docs/plans`](/Users/cybersoulja/design-playground/docs/plans).

## Build, Test, and Development Commands
Run root-level Cloudflare work from the repository root:

- `wrangler pages dev .` previews the static site and Pages Functions locally.

Run Next.js/OpenNext work from `…/design-playground/`:

- `npm install` installs dependencies.
- `npm run dev` starts the Next.js dev server on `localhost:3000`.
- `npm run build` creates a production build.
- `npm run preview` builds and runs the OpenNext Cloudflare preview.
- `npm run deploy` builds and deploys to Cloudflare.
- `npm run cf-typegen` refreshes `cloudflare-env.d.ts`.

## Coding Style & Naming Conventions
Use the existing style in each area instead of normalizing the whole repo.

- Root HTML and Pages Functions use simple, direct JavaScript with 2-space indentation.
- The Next.js app uses TypeScript, strict mode, and the `@/*` import alias for `src/*`.
- Follow the ESLint config in `…/design-playground/eslint.config.mjs` (`next/core-web-vitals` and `next/typescript`).
- Keep route files framework-standard: `page.tsx`, `layout.tsx`, and API handlers by path, for example `functions/api/configs/[id].js`.

## Testing Guidelines
There is no automated test suite yet. For now:

- Run `npm run build` and `npm run lint` in `…/design-playground/` before opening a PR.
- Manually verify save/load flows against `/api/configs` when touching KV-backed handlers.
- If you add tests, place them beside the feature or under `tests/` and use `*.test.ts` or `*.test.tsx`.

## Common Pitfalls & Gotchas

This repo has **three separate development surfaces** which can be confusing:

| Surface | Location | Purpose | Key Command |
|---|---|---|---|
| Pages + Functions | Root (`.`) | Static HTML + API | `wrangler pages dev .` |
| Next.js App | `…/design-playground/` | Full React app | `npm run dev` (from nested dir) |
| Browser Worker | `workers/design-playground-browser/` | Screenshot service | `npm run dev` (port 8787) |

**Common mistakes:**
- Running `npm install` from the root (won't find the Next.js package.json in the nested app)
- Running `npm run dev` from root instead of the nested `…/design-playground/` directory
- Forgetting to start the Browser Worker separately if you need screenshot functionality
- KV namespace binding differs between preview and production IDs — don't hardcode IDs

## Environment Context: Which Directory, Which Command?

**For root Pages + Functions work:**
```bash
cd /Users/cybersoulja/design-playground  # Stay at root
wrangler pages dev .                    # Serves index.html + /functions/api/*
curl http://localhost:8787/api/configs  # Test API
```

**For Next.js app work:**
```bash
cd …/design-playground                  # Must cd into nested dir
npm run dev                             # Starts on localhost:3000
npm run build && npm run preview        # Test full OpenNext build
```

**For Browser Worker work:**
```bash
cd workers/design-playground-browser
npm run dev          # Local preview (mock Browser binding)
npm run dev:remote   # Real Browser binding (requires live Workers account)
npm run deploy       # Deploy to Cloudflare
```

## Local Development Workflow

To develop locally **with all three surfaces running**:

1. **Terminal 1 — Pages Functions:**
   ```bash
   wrangler pages dev .
   # Serves on http://localhost:8787
   ```

2. **Terminal 2 — Next.js App:**
   ```bash
   cd …/design-playground
   npm run dev
   # Serves on http://localhost:3000
   # Dev server auto-includes Cloudflare types from wrangler.jsonc
   ```

3. **Terminal 3 — Browser Worker (if screenshot feature needed):**
   ```bash
   cd workers/design-playground-browser
   npm run dev
   # Serves on http://localhost:8787 (will conflict with Pages dev)
   # Use different port or dev:remote after initial setup
   ```

**Alternative:** If only developing the Next.js app, you only need Terminal 2. The API routes at `/api/configs/*` will be built into the OpenNext bundle.

## Debugging & Troubleshooting

### API Route Issues (Pages Functions)
- Check `functions/api/configs.js` — uses KV namespace `CONFIGS`
- CORS is pre-configured; verify in response headers
- Test via: `curl -X POST http://localhost:8787/api/configs -d '{"name":"test","state":{}}' -H 'Content-Type: application/json'`
- IDs are 6-char nanoids; verify format if issue appears

### KV Storage Patterns
- Configs stored as `config:<nanoid-6>` (e.g., `config:aBc123`)
- Index list stored as `index` key (JSON array, max 20 entries)
- Preview and production have different KV namespace IDs — verify binding
- Use Cloudflare dashboard to inspect KV contents: **Storage > KV > CONFIGS**

### Next.js OpenNext Build Issues
- If `npm run build` fails, check `…/design-playground/.open-next/` artifacts
- `cloudflare-env.d.ts` auto-generated by `npm run cf-typegen` — regenerate if bindings change
- OpenNext requires `nodejs_compat` flag (already set in `wrangler.jsonc`)

### Cross-Surface Issues
- Pages Functions use simple JS; Next.js Worker uses TS — don't mix syntax
- If Pages Functions aren't responding, check `wrangler.toml` KV binding name matches `env.CONFIGS` in code
- Screenshot Worker and Pages Worker are different targets — deploying one doesn't affect the other

## Commit & Pull Request Guidelines
Recent history uses Conventional Commits such as `feat:` and `fix:`. Continue that format and keep scopes descriptive.

PRs should include a short summary, impacted paths, manual verification steps, and screenshots or recordings for UI changes. Link the relevant issue or plan doc when one exists.

**Pre-PR Checklist:**
- [ ] Tested locally with all affected surfaces running
- [ ] Ran `npm run lint` and `npm run build` from the relevant directory
- [ ] Manually tested KV read/write flows if API was touched
- [ ] Updated planning docs in [`docs/plans`](/Users/cybersoulja/design-playground/docs/plans) if architecture changed
