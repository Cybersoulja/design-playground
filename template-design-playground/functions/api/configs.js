// Cloudflare Pages Function — handles /api/configs routes
// env.CONFIGS is the KV namespace bound in wrangler.toml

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

export async function onRequest({ request, env }) {
  // Handle CORS preflight
  if (request.method === 'OPTIONS') {
    return new Response(null, { status: 204, headers: CORS });
  }

  // GET /api/configs — list recent 20
  if (request.method === 'GET') {
    const raw = await env.CONFIGS.get('index');
    const index = raw ? JSON.parse(raw) : [];
    return json(index);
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
    const timestamp = new Date().toISOString();
    const config = { id, name, state, timestamp };

    // Save config
    await env.CONFIGS.put(`config:${id}`, JSON.stringify(config));

    // Update index (keep last 20)
    const raw = await env.CONFIGS.get('index');
    let index = raw ? JSON.parse(raw) : [];
    index.unshift({ id, name, timestamp });
    index = index.slice(0, 20);
    await env.CONFIGS.put('index', JSON.stringify(index));

    return json({ id });
  }

  return json({ error: 'Method not allowed' }, 405);
}
