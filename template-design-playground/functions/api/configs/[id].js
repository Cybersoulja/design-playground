// Cloudflare Pages Function — handles GET /api/configs/:id
// Returns a single config by ID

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
  // Handle CORS preflight
  if (request.method === 'OPTIONS') {
    return new Response(null, { status: 204, headers: CORS });
  }

  // GET /api/configs/:id
  if (request.method === 'GET') {
    const id = params.id;
    if (!id) return json({ error: 'ID is required' }, 400);

    const raw = await env.CONFIGS.get(`config:${id}`);
    if (!raw) return json({ error: 'Config not found' }, 404);

    const config = JSON.parse(raw);
    return json(config);
  }

  return json({ error: 'Method not allowed' }, 405);
}
