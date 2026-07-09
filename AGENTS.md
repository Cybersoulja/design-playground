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

## Commit & Pull Request Guidelines
Recent history uses Conventional Commits such as `feat:` and `fix:`. Continue that format and keep scopes descriptive.

PRs should include a short summary, impacted paths, manual verification steps, and screenshots or recordings for UI changes. Link the relevant issue or plan doc when one exists.
