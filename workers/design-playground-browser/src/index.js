import puppeteer from "@cloudflare/puppeteer";

const DEFAULT_TARGET = "https://design-playground.oneseco.com";
const DEFAULT_SELECTOR = ".card";

function respondJson(data, init = {}) {
  return new Response(JSON.stringify(data, null, 2), {
    ...init,
    headers: {
      "content-type": "application/json; charset=utf-8",
      "cache-control": "no-store",
      ...(init.headers || {}),
    },
  });
}

function renderHtml(targetUrl) {
  const escapedTarget = targetUrl.replaceAll("&", "&amp;").replaceAll("\"", "&quot;").replaceAll("<", "&lt;");
  const screenshotUrl = `/api/screenshot?mobile=1&selector=${encodeURIComponent(DEFAULT_SELECTOR)}&url=${encodeURIComponent(targetUrl)}`;

  return `<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Design Playground Browser Worker</title>
    <style>
      :root {
        --bg: #f4efe6;
        --panel: rgba(255, 252, 245, 0.9);
        --ink: #1f1a17;
        --muted: #665d56;
        --accent: #d4572f;
        --line: rgba(31, 26, 23, 0.12);
      }
      * { box-sizing: border-box; }
      body {
        margin: 0;
        font-family: Georgia, "Times New Roman", serif;
        color: var(--ink);
        background:
          radial-gradient(circle at top left, rgba(212, 87, 47, 0.18), transparent 30%),
          linear-gradient(180deg, #f9f4eb 0%, #efe5d2 100%);
      }
      main {
        min-height: 100vh;
        display: grid;
        place-items: center;
        padding: 24px;
      }
      .frame {
        width: min(960px, 100%);
        background: var(--panel);
        border: 1px solid var(--line);
        border-radius: 24px;
        box-shadow: 0 24px 60px rgba(49, 34, 20, 0.12);
        padding: 24px;
        backdrop-filter: blur(12px);
      }
      h1 {
        margin: 0 0 8px;
        font-size: clamp(2rem, 5vw, 3.5rem);
        line-height: 0.95;
      }
      p {
        margin: 0 0 20px;
        color: var(--muted);
        max-width: 52ch;
        font-size: 1rem;
      }
      form {
        display: grid;
        gap: 12px;
      }
      label {
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--muted);
      }
      .row {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
      }
      input, button {
        border-radius: 999px;
        border: 1px solid var(--line);
        padding: 14px 18px;
        font: inherit;
      }
      input {
        flex: 1 1 440px;
        background: rgba(255, 255, 255, 0.85);
      }
      button {
        background: var(--accent);
        color: white;
        cursor: pointer;
        min-width: 170px;
      }
      .meta {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 16px;
        color: var(--muted);
        font-size: 0.95rem;
      }
      .shot {
        margin-top: 24px;
        border-radius: 18px;
        overflow: hidden;
        border: 1px solid var(--line);
        background: white;
      }
      img {
        width: 100%;
        display: block;
      }
      code {
        font-family: "SF Mono", Menlo, monospace;
        font-size: 0.9em;
      }
    </style>
  </head>
  <body>
    <main>
      <section class="frame">
        <h1>Design Playground Browser Worker</h1>
        <p>
          This Worker drives Cloudflare Browser Rendering against the tunnel-exposed
          Design Playground. Use it from desktop or iPhone to snapshot the live view.
        </p>
        <form method="GET" action="/">
          <label for="url">Target URL</label>
          <div class="row">
            <input id="url" name="url" type="url" value="${escapedTarget}" />
            <button type="submit">Refresh Preview</button>
          </div>
        </form>
        <div class="meta">
          <span>Default target: <code>${DEFAULT_TARGET}</code></span>
          <span>Screenshot endpoint: <code>/api/screenshot?url=...</code></span>
          <span>Default selector: <code>${DEFAULT_SELECTOR}</code></span>
        </div>
        <div class="shot">
          <img alt="Latest rendered screenshot" src="${screenshotUrl}" />
        </div>
      </section>
    </main>
  </body>
</html>`;
}

function normalizeTarget(value) {
  const candidate = value || DEFAULT_TARGET;
  const url = new URL(candidate);

  if (!["http:", "https:"].includes(url.protocol)) {
    throw new Error("Only http and https targets are supported.");
  }

  return url.toString();
}

async function captureScreenshot(requestUrl, env) {
  const target = normalizeTarget(requestUrl.searchParams.get("url"));
  const selector = requestUrl.searchParams.get("selector") || "";
  const fullPage = requestUrl.searchParams.get("fullPage") === "1";
  const browser = await puppeteer.launch(env.BROWSER);
  let page;

  try {
    page = await browser.newPage();
    await page.setViewport({
      width: 390,
      height: 844,
      isMobile: requestUrl.searchParams.get("mobile") !== "0",
      hasTouch: requestUrl.searchParams.get("mobile") !== "0",
      deviceScaleFactor: 3,
    });
    await page.goto(target, { waitUntil: "networkidle0", timeout: 45_000 });

    let screenshot;
    if (selector) {
      await page.waitForSelector(selector, { timeout: 15_000 });
      const handle = await page.$(selector);
      if (!handle) {
        throw new Error(`Selector not found: ${selector}`);
      }
      screenshot = await handle.screenshot({ type: "png" });
    } else {
      screenshot = await page.screenshot({ type: "png", fullPage });
    }

    return new Response(screenshot, {
      headers: {
        "content-type": "image/png",
        "cache-control": "no-store",
      },
    });
  } finally {
    await browser.close();
  }
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);

    if (url.pathname === "/api/health") {
      return respondJson({
        ok: true,
        target: DEFAULT_TARGET,
        tunnelHostname: "design-playground.oneseco.com",
        worker: "design-playground-browser",
      });
    }

    if (url.pathname === "/api/screenshot") {
      try {
        return await captureScreenshot(url, env);
      } catch (error) {
        return respondJson(
          {
            ok: false,
            error: error instanceof Error ? error.message : "Unknown screenshot error",
          },
          { status: 500 },
        );
      }
    }

    const target = (() => {
      try {
        return normalizeTarget(url.searchParams.get("url"));
      } catch {
        return DEFAULT_TARGET;
      }
    })();

    return new Response(renderHtml(target), {
      headers: {
        "content-type": "text/html; charset=utf-8",
        "cache-control": "no-store",
      },
    });
  },
};
