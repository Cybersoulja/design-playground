# Cloudflare + GitHub Integration Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Host the design playground on Cloudflare Pages with a Pages Function KV backend for saving and loading named design configurations via shareable URLs.

**Architecture:** Static `index.html` served by Cloudflare Pages CDN; a co-located Pages Function at `functions/api/configs.js` handles KV reads/writes; the HTML gains Save/Load UI that POSTs/GETs the API and reads a `?c=<id>` URL param on load.

**Tech Stack:** Cloudflare Pages, Cloudflare Pages Functions (Workers runtime), Cloudflare KV, Wrangler CLI, GitHub (source repo)

---

## Prerequisites (manual, one-time)

Before running any task below, complete these in your browser/terminal:

1. **Install Wrangler** (if not already): `npm install -g wrangler && wrangler login`
2. **Create GitHub repo**: Go to github.com → New repo → name it `design-playground` → keep it public → don't init with README
3. **Create Cloudflare KV namespace** (production):
   - Cloudflare dashboard → Workers & Pages → KV → Create namespace → name: `CONFIGS`
   - Copy the **namespace ID** — you'll need it for `wrangler.toml`
4. **Create a second KV namespace** (preview/local): same steps, name: `CONFIGS_PREVIEW` — copy its ID too

---

## Task 1: Initialize Git Repo and Restructure Files

**Files:**
- Rename: `~/design-playground.html` → `~/design-playground/index.html`
- Create: `~/design-playground/wrangler.toml`
- Create: `~/design-playground/functions/api/configs.js` (empty placeholder)
- Create: `~/design-playground/.gitignore`

**Step 1: Create repo directory and move the HTML file**

```bash
mkdir ~/design-playground
cp ~/design-playground.html ~/design-playground/index.html
mkdir -p ~/design-playground/functions/api
mkdir -p ~/design-playground/docs/plans
cp ~/docs/plans/2026-03-01-cloudflare-github-integration-design.md ~/design-playground/docs/plans/
cp ~/docs/plans/2026-03-01-cloudflare-github-integration.md ~/design-playground/docs/plans/
touch ~/design-playground/functions/api/configs.js
```

**Step 2: Create `.gitignore`**

Create `~/design-playground/.gitignore`:
```
.wrangler/
node_modules/
.dev.vars
```

**Step 3: Create `wrangler.toml`**

Create `~/design-playground/wrangler.toml` — replace `<PROD_KV_ID>` and `<PREVIEW_KV_ID>` with your actual IDs from the prerequisite step:

```toml
name = "design-playground"
compatibility_date = "2024-01-01"

[[kv_namespaces]]
binding = "CONFIGS"
id = "<PROD_KV_ID>"
preview_id = "<PREVIEW_KV_ID>"
```

**Step 4: Initialize git and make first commit**

```bash
cd ~/design-playground
git init
git add .
git commit -m "feat: init design playground repo with Pages structure"
```

Expected: `main` branch, 1 commit.

**Step 5: Push to GitHub**

Replace `<your-github-username>` with your actual username:
```bash
git remote add origin https://github.com/<your-github-username>/design-playground.git
git branch -M main
git push -u origin main
```

Expected: repo visible at `github.com/<your-github-username>/design-playground`

---

## Task 2: Implement the Pages Function KV API

**Files:**
- Modify: `functions/api/configs.js`

**Step 1: Implement the full Pages Function**

Write `~/design-playground/functions/api/configs.js`:

```javascript
// Cloudflare Pages Function — handles /api/configs routes
// env.CONFIGS is the KV namespace bound in wrangler.toml / Pages dashboard

const CORS = {
  'Access-Control-Allow-Origin': '*',
  'Access-Control-Allow-Methods': 'GET, POST, OPTIONS',
  'Access-Control-Allow-Headers': 'Content-Type',
};

function json(data, status = 200) {
  return new Response(JSON.stringify(data), {
    status,
    headers: { 'Content-Type': 'application/json', ...CORS },
  });
}

function nanoid6() {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
  let id = '';
  const bytes = crypto.getRandomValues(new Uint8Array(6));
  bytes.forEach(b => (id += chars[b % chars.length]));
  return id;
}

export async function onRequest({ request, env, params }) {
  // Handle CORS preflight
  if (request.method === 'OPTIONS') {
    return new Response(null, { status: 204, headers: CORS });
  }

  const url = new URL(request.url);
  // params.id is set when route is /api/configs/:id
  const id = params.id;

  // GET /api/configs — list recent 20
  if (request.method === 'GET' && !id) {
    const raw = await env.CONFIGS.get('index');
    const index = raw ? JSON.parse(raw) : [];
    return json(index);
  }

  // GET /api/configs/:id — load one config
  if (request.method === 'GET' && id) {
    const raw = await env.CONFIGS.get(`config:${id}`);
    if (!raw) return json({ error: 'Not found' }, 404);
    return json(JSON.parse(raw));
  }

  // POST /api/configs — save config
  if (request.method === 'POST') {
    let body;
    try {
      body = await request.json();
    } catch {
      return json({ error: 'Invalid JSON' }, 400);
    }

    const { name, state } = body;
    if (!name || !state) return json({ error: 'Missing name or state' }, 400);

    const id = nanoid6();
    const createdAt = new Date().toISOString();
    const entry = { name, state, createdAt };

    // Save config entry
    await env.CONFIGS.put(`config:${id}`, JSON.stringify(entry));

    // Update index (keep last 20)
    const rawIndex = await env.CONFIGS.get('index');
    const index = rawIndex ? JSON.parse(rawIndex) : [];
    index.unshift({ id, name, createdAt });
    if (index.length > 20) index.length = 20;
    await env.CONFIGS.put('index', JSON.stringify(index));

    return json({ id });
  }

  return json({ error: 'Method not allowed' }, 405);
}
```

**Step 2: Add a route file for the parameterized path**

Pages Functions need a separate file for parameterized routes. Create `~/design-playground/functions/api/configs/[id].js`:

```javascript
// Delegates /api/configs/:id to the parent handler
export { onRequest } from '../configs.js';
```

Wait — Pages Functions don't support re-exports like this cleanly. Instead, create `~/design-playground/functions/api/configs/[id].js` with the full handler:

```javascript
const CORS = {
  'Access-Control-Allow-Origin': '*',
  'Access-Control-Allow-Methods': 'GET, OPTIONS',
  'Access-Control-Allow-Headers': 'Content-Type',
};

function json(data, status = 200) {
  return new Response(JSON.stringify(data), {
    status,
    headers: { 'Content-Type': 'application/json', ...CORS },
  });
}

export async function onRequest({ request, env, params }) {
  if (request.method === 'OPTIONS') {
    return new Response(null, { status: 204, headers: CORS });
  }
  if (request.method !== 'GET') return json({ error: 'Method not allowed' }, 405);

  const raw = await env.CONFIGS.get(`config:${params.id}`);
  if (!raw) return json({ error: 'Not found' }, 404);
  return json(JSON.parse(raw));
}
```

**Step 3: Verify function file structure**

```bash
find ~/design-playground/functions -type f
```

Expected output:
```
~/design-playground/functions/api/configs.js
~/design-playground/functions/api/configs/[id].js
```

**Step 4: Test locally with Wrangler**

```bash
cd ~/design-playground
npx wrangler pages dev . --kv CONFIGS
```

In a second terminal, test the POST endpoint:
```bash
curl -X POST http://localhost:8788/api/configs \
  -H "Content-Type: application/json" \
  -d '{"name":"Test Config","state":{"padding":20,"width":320}}'
```

Expected response: `{"id":"<6chars>"}` — copy the id.

Test GET by id (replace `<id>` with value from above):
```bash
curl http://localhost:8788/api/configs/<id>
```

Expected: `{"name":"Test Config","state":{...},"createdAt":"..."}`

Test GET index:
```bash
curl http://localhost:8788/api/configs
```

Expected: `[{"id":"<id>","name":"Test Config","createdAt":"..."}]`

**Step 5: Commit**

```bash
cd ~/design-playground
git add functions/
git commit -m "feat: add Pages Function KV API for config save/load"
```

---

## Task 3: Add Save/Load UI to index.html

**Files:**
- Modify: `index.html`

This task modifies the HTML to add Save and Load buttons with inline popovers, plus URL param auto-load on startup.

**Step 1: Add Save/Load button styles**

Find the closing `</style>` tag in `index.html` and insert before it:

```css
  /* Save / Load buttons */
  .action-btn {
    background: var(--surface);
    border: 1px solid var(--border);
    color: var(--text-muted);
    padding: 5px 12px;
    border-radius: 6px;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.15s;
    font-family: inherit;
    position: relative;
  }
  .action-btn:hover { border-color: var(--accent); color: var(--text); }

  /* Popover */
  .popover {
    position: absolute;
    top: calc(100% + 6px);
    right: 0;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 14px;
    width: 280px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.4);
    z-index: 100;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .popover.hidden { display: none; }
  .popover input[type="text"] {
    background: var(--surface);
    border: 1px solid var(--border);
    color: var(--text);
    padding: 7px 10px;
    border-radius: 6px;
    font-size: 12px;
    width: 100%;
    font-family: inherit;
    outline: none;
  }
  .popover input[type="text"]:focus { border-color: var(--accent); }
  .popover-label {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--text-muted);
  }
  .popover-btn {
    background: var(--accent);
    border: none;
    color: #fff;
    padding: 7px 14px;
    border-radius: 6px;
    font-size: 12px;
    cursor: pointer;
    font-family: inherit;
    font-weight: 500;
    transition: background 0.15s;
    width: 100%;
  }
  .popover-btn:hover { background: var(--accent-hover); }
  .popover-btn:disabled { opacity: 0.5; cursor: default; }

  /* Recent configs list */
  .config-list { display: flex; flex-direction: column; gap: 4px; max-height: 160px; overflow-y: auto; }
  .config-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 6px 8px;
    border-radius: 5px;
    cursor: pointer;
    transition: background 0.1s;
  }
  .config-item:hover { background: var(--surface); }
  .config-item-name { font-size: 12px; color: var(--text); }
  .config-item-date { font-size: 10px; color: var(--text-muted); }

  /* Toast */
  .toast {
    position: fixed;
    bottom: 24px;
    left: 50%;
    transform: translateX(-50%) translateY(10px);
    background: var(--surface2);
    border: 1px solid var(--border);
    color: var(--text);
    padding: 8px 18px;
    border-radius: 20px;
    font-size: 12px;
    opacity: 0;
    transition: opacity 0.2s, transform 0.2s;
    pointer-events: none;
    z-index: 200;
  }
  .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
```

**Step 2: Add Save and Load buttons to the header**

Find this line in the `<body>`:
```html
  <div style="display:flex;align-items:center;gap:12px;">
```

Replace the entire `<div style="display:flex;align-items:center;gap:12px;">...</div>` wrapper (which contains the preset bar) with:

```html
  <div style="display:flex;align-items:center;gap:12px;">
    <div class="preset-bar" id="presets">
      <button class="preset-btn" data-preset="minimal">Minimal</button>
      <button class="preset-btn" data-preset="elevated">Elevated</button>
      <button class="preset-btn" data-preset="bold">Bold</button>
      <button class="preset-btn" data-preset="soft">Soft</button>
      <button class="preset-btn" data-preset="sharp">Sharp</button>
    </div>
    <div style="display:flex;gap:6px;">
      <!-- Save -->
      <div style="position:relative;">
        <button class="action-btn" id="save-btn">Save ↑</button>
        <div class="popover hidden" id="save-popover">
          <div class="popover-label">Save configuration</div>
          <input type="text" id="save-name" placeholder="Name this config…" maxlength="60">
          <button class="popover-btn" id="save-submit-btn">Save &amp; copy link</button>
        </div>
      </div>
      <!-- Load -->
      <div style="position:relative;">
        <button class="action-btn" id="load-btn">Load ↓</button>
        <div class="popover hidden" id="load-popover">
          <div class="popover-label">Load by ID or URL</div>
          <input type="text" id="load-id-input" placeholder="Paste URL or config ID…">
          <button class="popover-btn" id="load-submit-btn">Load</button>
          <div class="popover-label" style="margin-top:4px;">Recent</div>
          <div class="config-list" id="config-list"><div style="font-size:11px;color:var(--text-muted)">Loading…</div></div>
        </div>
      </div>
    </div>
  </div>
```

**Step 3: Add toast element**

Just before the closing `</body>` tag, add:
```html
<div class="toast" id="toast"></div>
```

**Step 4: Add the Save/Load JavaScript**

Find the `// ─── Init ────` comment block at the bottom of the `<script>` tag. Insert the following **before** the `updateAll();` line:

```javascript
// ─── API base ──────────────────────────────────────────────────────────────
const API = '/api/configs';

// ─── Toast ────────────────────────────────────────────────────────────────
function showToast(msg, duration = 2000) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), duration);
}

// ─── Popover toggles ──────────────────────────────────────────────────────
function closeAllPopovers() {
  document.getElementById('save-popover').classList.add('hidden');
  document.getElementById('load-popover').classList.add('hidden');
}

document.getElementById('save-btn').addEventListener('click', (e) => {
  e.stopPropagation();
  const sp = document.getElementById('save-popover');
  const lp = document.getElementById('load-popover');
  lp.classList.add('hidden');
  sp.classList.toggle('hidden');
  if (!sp.classList.contains('hidden')) {
    document.getElementById('save-name').focus();
  }
});

document.getElementById('load-btn').addEventListener('click', (e) => {
  e.stopPropagation();
  const lp = document.getElementById('load-popover');
  const sp = document.getElementById('save-popover');
  sp.classList.add('hidden');
  lp.classList.toggle('hidden');
  if (!lp.classList.contains('hidden')) {
    fetchRecentConfigs();
    document.getElementById('load-id-input').focus();
  }
});

document.addEventListener('click', (e) => {
  if (!e.target.closest('.action-btn') && !e.target.closest('.popover')) {
    closeAllPopovers();
  }
});

// ─── Save ─────────────────────────────────────────────────────────────────
document.getElementById('save-submit-btn').addEventListener('click', async () => {
  const name = document.getElementById('save-name').value.trim();
  if (!name) { showToast('Enter a name first'); return; }

  const btn = document.getElementById('save-submit-btn');
  btn.disabled = true;
  btn.textContent = 'Saving…';

  try {
    const res = await fetch(API, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ name, state }),
    });
    if (!res.ok) throw new Error('Save failed');
    const { id } = await res.json();
    const url = `${location.origin}${location.pathname}?c=${id}`;
    await navigator.clipboard.writeText(url);
    showToast('Link copied!');
    document.getElementById('save-name').value = '';
    closeAllPopovers();
  } catch (err) {
    showToast('Save failed — check console');
    console.error(err);
  } finally {
    btn.disabled = false;
    btn.textContent = 'Save & copy link';
  }
});

// ─── Load ─────────────────────────────────────────────────────────────────
async function loadConfigById(id) {
  try {
    const res = await fetch(`${API}/${id}`);
    if (!res.ok) throw new Error('Not found');
    const { state: loaded } = await res.json();
    Object.assign(state, loaded);
    // Sync all controls (reuse applyPreset sync logic)
    applyStateToControls();
    updateAll();
    closeAllPopovers();
    showToast('Config loaded');
    // Update URL without reload
    const url = new URL(location.href);
    url.searchParams.set('c', id);
    history.replaceState(null, '', url);
  } catch (err) {
    showToast('Load failed — invalid ID?');
    console.error(err);
  }
}

function extractId(input) {
  try {
    const u = new URL(input);
    return u.searchParams.get('c');
  } catch {
    return input.trim();
  }
}

document.getElementById('load-submit-btn').addEventListener('click', () => {
  const raw = document.getElementById('load-id-input').value.trim();
  if (!raw) return;
  const id = extractId(raw);
  if (!id) { showToast('Invalid URL or ID'); return; }
  loadConfigById(id);
});

document.getElementById('load-id-input').addEventListener('keydown', (e) => {
  if (e.key === 'Enter') document.getElementById('load-submit-btn').click();
});

// ─── Recent configs list ───────────────────────────────────────────────────
async function fetchRecentConfigs() {
  const list = document.getElementById('config-list');
  list.innerHTML = '<div style="font-size:11px;color:var(--text-muted)">Loading…</div>';
  try {
    const res = await fetch(API);
    const configs = await res.json();
    if (!configs.length) {
      list.innerHTML = '<div style="font-size:11px;color:var(--text-muted)">No saved configs yet</div>';
      return;
    }
    list.innerHTML = '';
    configs.forEach(({ id, name, createdAt }) => {
      const d = new Date(createdAt);
      const dateStr = d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
      const item = document.createElement('div');
      item.className = 'config-item';
      item.innerHTML = `<span class="config-item-name">${name}</span><span class="config-item-date">${dateStr}</span>`;
      item.addEventListener('click', () => loadConfigById(id));
      list.appendChild(item);
    });
  } catch {
    list.innerHTML = '<div style="font-size:11px;color:var(--text-muted)">Failed to load</div>';
  }
}

// ─── Apply state to controls (mirrors applyPreset sync) ───────────────────
function applyStateToControls() {
  const syncRange = (id, key, unit = 'px') => {
    const el = document.getElementById('ctrl-' + id);
    const val = document.getElementById('val-' + id);
    if (!el) return;
    el.value = state[key];
    if (val) val.textContent = state[key] + unit;
  };
  const syncToggle = (id, key, subId) => {
    const el = document.getElementById('ctrl-' + id);
    if (!el) return;
    el.checked = state[key];
    if (subId) document.getElementById(subId).classList.toggle('hidden', !state[key]);
  };
  const syncSelect = (id, key) => {
    const el = document.getElementById('ctrl-' + id);
    if (el) el.value = state[key];
  };

  syncRange('padding', 'padding');
  syncRange('width', 'width');
  syncRange('gap', 'gap');
  syncRange('bgHue', 'bgHue', '°');
  syncRange('bgL', 'bgL', '%');
  syncRange('bgS', 'bgS', '%');
  syncRange('accentHue', 'accentHue', '°');
  syncRange('textL', 'textL', '%');
  syncRange('fontSize', 'fontSize');
  syncRange('radius', 'radius');
  syncRange('shadowY', 'shadowY');
  syncRange('shadowBlur', 'shadowBlur');
  syncRange('shadowOpacity', 'shadowOpacity', '');
  syncRange('borderWidth', 'borderWidth');
  syncRange('borderOpacity', 'borderOpacity', '');
  syncToggle('showImage', 'showImage');
  syncToggle('shadow', 'shadow', 'shadow-sub');
  syncToggle('border', 'border', 'border-sub');
  syncToggle('hoverLift', 'hoverLift');
  syncToggle('hoverShadow', 'hoverShadow');
  syncToggle('hoverAccent', 'hoverAccent');
  syncSelect('fontWeight', 'fontWeight');
  syncSelect('fontFamily', 'fontFamily');
  document.querySelectorAll('.preset-btn').forEach(b => b.classList.remove('active'));
}

// ─── URL param auto-load ───────────────────────────────────────────────────
const urlConfigId = new URLSearchParams(location.search).get('c');
if (urlConfigId) {
  loadConfigById(urlConfigId);
}
```

**Step 5: Verify locally**

Open `index.html` in a browser (via `npx wrangler pages dev .`):
- Save button opens popover, entering a name and clicking "Save & copy link" POSTs to `/api/configs`
- Load button lists recent configs and accepts a pasted ID/URL
- Navigating to `/?c=<id>` auto-loads the config

**Step 6: Commit**

```bash
cd ~/design-playground
git add index.html
git commit -m "feat: add Save/Load UI with KV API integration and URL param auto-load"
```

---

## Task 4: Connect Cloudflare Pages to GitHub and Deploy

**Step 1: Open Cloudflare Dashboard**

Go to: Workers & Pages → Pages → Create a project → Connect to Git

**Step 2: Connect GitHub repo**

- Authorize Cloudflare to access your GitHub
- Select the `design-playground` repo
- Branch: `main`
- Build settings: leave blank (no build command, output directory is `/`)
- Click Save and Deploy

**Step 3: Bind the KV namespace to the Pages project**

- In the Pages project settings → Functions → KV namespace bindings
- Add binding: Variable name: `CONFIGS`, KV namespace: select `CONFIGS` (the one created in prerequisites)
- Save

**Step 4: Trigger a fresh deployment**

```bash
cd ~/design-playground
git commit --allow-empty -m "chore: trigger Cloudflare Pages redeploy with KV binding"
git push
```

Wait ~60 seconds, then open the Pages URL (shown in the dashboard, format: `design-playground-<hash>.pages.dev`).

**Step 5: Smoke test production**

1. Open the Pages URL
2. Adjust any control (e.g. change accent hue)
3. Click Save, enter "Production Test", click "Save & copy link"
4. Open the copied URL in a new tab — controls should auto-restore to saved values
5. Click Load → Recent — should show "Production Test"

**Step 6: Set a custom domain (optional)**

In Pages project → Custom domains → add your domain if desired.

---

## Task 5: Push Final State and Verify

**Step 1: Confirm clean git status**

```bash
cd ~/design-playground
git status
git log --oneline
```

Expected log:
```
<hash> chore: trigger Cloudflare Pages redeploy with KV binding
<hash> feat: add Save/Load UI with KV API integration and URL param auto-load
<hash> feat: add Pages Function KV API for config save/load
<hash> feat: init design playground repo with Pages structure
```

**Step 2: Push all changes**

```bash
git push
```

**Step 3: Verify Cloudflare Pages deployment succeeded**

Check the Pages dashboard — latest deployment should show green/success status.

---

## Success Criteria

- [ ] `git push` to `main` triggers automatic Cloudflare Pages deploy within ~60s
- [ ] `GET /api/configs` returns JSON array
- [ ] `POST /api/configs` with `{ name, state }` returns `{ id }`
- [ ] `GET /api/configs/:id` returns saved config
- [ ] Save button POSTs, copies shareable URL to clipboard, shows "Link copied!" toast
- [ ] Load button lists recent configs; clicking one applies all controls
- [ ] Opening `?c=<id>` URL auto-loads config on page init
- [ ] Local dev works via `npx wrangler pages dev . --kv CONFIGS`
