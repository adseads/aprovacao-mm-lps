/* Feed do Instagram para o site da Menndel & Melo (Cloudflare Worker).
   - GET /instagram.json  -> últimos posts do @menndel.melo, em cache por 1 hora
   - Tarefa agendada (cron) -> renova o token de acesso antes de ele vencer (60 dias)
   Variáveis: IG_KV (namespace KV com a chave "token"), ALLOWED_ORIGIN (ex.: https://menndel.com) */
const FIELDS = 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp';
export default {
  async fetch(req, env, ctx) {
    const cache = caches.default, key = new Request(new URL('/instagram.json', req.url));
    let res = await cache.match(key);
    if (!res) {
      const token = await env.IG_KV.get('token');
      const r = await fetch(`https://graph.instagram.com/me/media?fields=${FIELDS}&limit=12&access_token=${token}`);
      if (!r.ok) return new Response(JSON.stringify({ data: [] }), { status: 502, headers: hdr(env) });
      const j = await r.json();
      res = new Response(JSON.stringify({ data: j.data || [] }), { headers: { ...hdr(env), 'Cache-Control': 'public, max-age=3600' } });
      ctx.waitUntil(cache.put(key, res.clone()));
    }
    return res;
  },
  async scheduled(evt, env) {
    const token = await env.IG_KV.get('token');
    const r = await fetch(`https://graph.instagram.com/refresh_access_token?grant_type=ig_refresh_token&access_token=${token}`);
    if (r.ok) { const j = await r.json(); if (j.access_token) await env.IG_KV.put('token', j.access_token); }
  }
};
function hdr(env) { return { 'Content-Type': 'application/json; charset=utf-8', 'Access-Control-Allow-Origin': env.ALLOWED_ORIGIN || '*' }; }
