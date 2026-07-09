const appHtml = `<!doctype html>
<html lang="en" class="h-full bg-slate-950">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Craft Agents Dashboard</title>
    <meta name="description" content="A modern local workspace dashboard for Craft Agents OSS development." />
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              brand: {
                50: '#eef4ff',
                100: '#dce8ff',
                500: '#5b7cff',
                600: '#4466f7',
                700: '#3448ce'
              },
              accent: '#36d7c4'
            },
            boxShadow: {
              glow: '0 0 0 1px rgba(91,124,255,0.16), 0 20px 60px rgba(8,15,39,0.38)'
            }
          }
        }
      };
    </script>
    <style>
      :root { color-scheme: dark; }
      body { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
    </style>
  </head>
  <body class="min-h-full bg-[radial-gradient(circle_at_top_left,_rgba(91,124,255,0.18),_transparent_30%),linear-gradient(135deg,_#030712_0%,_#0f172a_100%)] text-slate-100">
    <div class="mx-auto flex min-h-screen max-w-7xl flex-col px-4 py-6 sm:px-6 lg:px-8">
      <header class="mb-6 rounded-3xl border border-white/10 bg-slate-900/70 px-6 py-5 shadow-glow backdrop-blur-xl">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="mb-2 text-sm font-medium uppercase tracking-[0.3em] text-brand-100/80">Craft Agents OSS</p>
            <h1 class="text-2xl font-semibold sm:text-3xl">A polished local workspace hub for your agent dev loop</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-400 sm:text-base">Track your build, review the current sprint, and jump straight into the design playground or local preview.</p>
          </div>
          <div class="flex items-center gap-3 rounded-2xl border border-emerald-400/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
            <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
            Local environment ready
          </div>
        </div>
      </header>

      <main class="grid flex-1 gap-6 lg:grid-cols-[1.1fr_0.9fr]">
        <section class="space-y-6">
          <div class="rounded-3xl border border-white/10 bg-slate-900/70 p-6 shadow-glow backdrop-blur-xl">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Today</p>
                <h2 class="mt-2 text-xl font-semibold">Focus snapshot</h2>
              </div>
              <span class="rounded-full border border-brand-500/30 bg-brand-500/10 px-3 py-1 text-sm text-brand-100">Live build</span>
            </div>
            <div class="mt-6 grid gap-4 md:grid-cols-3">
              <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-sm text-slate-400">Agent loop</p>
                <p class="mt-2 text-2xl font-semibold">98%</p>
              </div>
              <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-sm text-slate-400">Open tasks</p>
                <p class="mt-2 text-2xl font-semibold">5</p>
              </div>
              <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="text-sm text-slate-400">Last sync</p>
                <p class="mt-2 text-2xl font-semibold">2m ago</p>
              </div>
            </div>
          </div>

          <div class="rounded-3xl border border-white/10 bg-slate-900/70 p-6 shadow-glow backdrop-blur-xl">
            <div class="flex flex-wrap items-center justify-between gap-4">
              <div>
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Quick actions</p>
                <h2 class="mt-2 text-xl font-semibold">Jump straight into the work</h2>
              </div>
              <a href="/" class="rounded-full border border-white/10 bg-white/5 px-4 py-2 text-sm font-medium text-slate-100 transition hover:bg-white/10">Open local preview</a>
            </div>
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
              <a href="/design-playground.html" class="rounded-2xl border border-white/10 bg-gradient-to-br from-brand-600/30 to-slate-800 p-4 transition hover:border-brand-400/50">
                <p class="text-sm font-semibold text-brand-100">Design playground</p>
                <p class="mt-2 text-sm text-slate-400">Explore the visual surface and iterate on UI ideas.</p>
              </a>
              <a href="/craft-agents-workspace.html" class="rounded-2xl border border-white/10 bg-gradient-to-br from-accent/20 to-slate-800 p-4 transition hover:border-accent/40">
                <p class="text-sm font-semibold text-emerald-200">Workspace dashboard</p>
                <p class="mt-2 text-sm text-slate-400">Keep the project brief, status, and notes all in one place.</p>
              </a>
            </div>
          </div>

          <div class="rounded-3xl border border-white/10 bg-slate-900/70 p-6 shadow-glow backdrop-blur-xl">
            <div class="flex flex-wrap items-center justify-between gap-4">
              <div>
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Notion hub</p>
                <h2 class="mt-2 text-xl font-semibold">Link your planning docs and preview them inline</h2>
              </div>
              <a href="https://www.notion.so/" target="_blank" rel="noreferrer" class="rounded-full border border-brand-500/30 bg-brand-500/10 px-4 py-2 text-sm font-medium text-brand-100 transition hover:bg-brand-500/20">Open Notion</a>
            </div>
            <div class="mt-5 grid gap-4 lg:grid-cols-[0.8fr_1.2fr]">
              <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <p class="font-medium">Project notes</p>
                <p class="mt-2 text-sm text-slate-400">Drop your product brief, sprint recap, or meeting notes in Notion and open them from this dashboard.</p>
                <p class="mt-3 text-sm text-slate-400">Replace the default link with your public Notion page URL to make the preview live.</p>
              </div>
              <div class="overflow-hidden rounded-2xl border border-white/10 bg-slate-950/70">
                <iframe title="Notion embed" src="https://www.notion.so/" loading="lazy" class="h-72 w-full border-0 bg-white/5"></iframe>
              </div>
            </div>
          </div>
        </section>

        <section class="space-y-6">
          <div class="rounded-3xl border border-white/10 bg-slate-900/70 p-6 shadow-glow backdrop-blur-xl">
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Current focus</p>
            <div class="mt-5 space-y-3">
              <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <div class="flex items-center justify-between gap-3">
                  <div>
                    <p class="font-medium">MCP sidebar polish</p>
                    <p class="mt-1 text-sm text-slate-400">Refine panels, spacing, and transitions.</p>
                  </div>
                  <span class="rounded-full bg-brand-500/10 px-3 py-1 text-xs font-medium text-brand-100">In progress</span>
                </div>
              </div>
              <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                <div class="flex items-center justify-between gap-3">
                  <div>
                    <p class="font-medium">Prompt flow testing</p>
                    <p class="mt-1 text-sm text-slate-400">Validate the latest agent responses locally.</p>
                  </div>
                  <span class="rounded-full bg-amber-500/10 px-3 py-1 text-xs font-medium text-amber-300">Review</span>
                </div>
              </div>
            </div>
          </div>

          <div class="rounded-3xl border border-white/10 bg-slate-900/70 p-6 shadow-glow backdrop-blur-xl">
            <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-400">Build posture</p>
            <div class="mt-5 space-y-4">
              <div>
                <div class="mb-2 flex items-center justify-between text-sm text-slate-400">
                  <span>UI polish</span>
                  <span>78%</span>
                </div>
                <div class="h-2 rounded-full bg-white/10">
                  <div class="h-2 w-[78%] rounded-full bg-gradient-to-r from-brand-500 to-accent"></div>
                </div>
              </div>
              <div>
                <div class="mb-2 flex items-center justify-between text-sm text-slate-400">
                  <span>Integration readiness</span>
                  <span>84%</span>
                </div>
                <div class="h-2 rounded-full bg-white/10">
                  <div class="h-2 w-[84%] rounded-full bg-gradient-to-r from-brand-500 to-accent"></div>
                </div>
              </div>
              <div>
                <div class="mb-2 flex items-center justify-between text-sm text-slate-400">
                  <span>Docs & handoff</span>
                  <span>67%</span>
                </div>
                <div class="h-2 rounded-full bg-white/10">
                  <div class="h-2 w-[67%] rounded-full bg-gradient-to-r from-brand-500 to-accent"></div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </main>
    </div>
  </body>
</html>`;

function jsonResponse(data, init = {}) {
  return new Response(JSON.stringify(data), {
    ...init,
    headers: {
      'content-type': 'application/json; charset=utf-8',
      ...(init.headers || {}),
    },
  });
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);

    if (url.pathname === '/api/health') {
      return jsonResponse({ ok: true, app: env.APP_NAME || 'Craft Agents Dashboard' });
    }

    return new Response(appHtml, {
      headers: {
        'content-type': 'text/html; charset=utf-8',
        'cache-control': 'no-store',
      },
    });
  },
};
