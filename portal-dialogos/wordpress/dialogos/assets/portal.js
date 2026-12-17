
/* Portal Diálogos Estruturantes: comportamento das páginas. */
(function(){
  var dl = window.dataLayer = window.dataLayer || [];
  // Envia um evento limpando os parâmetros de eventos anteriores (a camada de dados guarda o último valor de cada chave).
  function ev(nome, extra) {
    var o = {event: nome, componente: undefined, posicao: undefined, setor: undefined, mes: undefined, plataforma: undefined};
    for (var k in (extra || {})) { o[k] = extra[k]; }
    dl.push(o);
  }
  window.dtEvento = ev;
  var CFG = window.DT || {};

  // Cliques rastreados: qualquer elemento com data-componente
  document.addEventListener('click', function(e){
    var el = e.target.closest('[data-componente]');
    if (el && el.dataset.componente !== 'anuncio') {
      ev('clique_conteudo', {componente:el.dataset.componente, posicao:el.dataset.posicao||''});
    }
    // Clique em anúncio interno (imagem com link cadastrada na Redação)
    var an = e.target.closest('a[data-anuncio]');
    if (an) { ev('anuncio_clique', {posicao:an.dataset.anuncio}); }
    var cp = e.target.closest('[data-copiar]');
    if (cp) { e.preventDefault(); try { navigator.clipboard.writeText(cp.href); cp.setAttribute('aria-label','Link copiado'); } catch(x){} }
    var ck = e.target.closest('[data-preferencias-cookies]');
    if (ck) {
      e.preventDefault(); ev('abrir_preferencias_cookies');
      // Complianz: reabre o banner pelo botão "Gerenciar consentimento" que ele mesmo coloca na página
      var cm = document.querySelector('#cmplz-manage-consent button.cmplz-manage-consent') || document.querySelector('button.cmplz-manage-consent');
      if (cm) { cm.click(); }
      else if (typeof window.cmplz_set_banner_status === 'function') { window.cmplz_set_banner_status('show'); }
      else {
        // Sem o botão do Complianz na página: mostra o banner direto
        var bn = document.querySelector('.cmplz-cookiebanner');
        if (bn) { bn.classList.remove('cmplz-hidden', 'cmplz-dismissed'); bn.classList.add('cmplz-show'); bn.style.display = ''; }
      }
    }
  });

  // Newsletter: envia ao WordPress, que repassa ao Brevo
  document.querySelectorAll('form.minuta').forEach(function(f){
    f.addEventListener('submit', function(e){
      e.preventDefault();
      var out = f.querySelector('.minuta-msg');
      var dados = new FormData(f);
      dados.append('action','dp_newsletter'); dados.append('nonce', CFG.nonce||''); dados.append('posicao', f.dataset.posicao||'');
      f.querySelectorAll('button').forEach(function(b){ b.disabled = true; });
      fetch(CFG.ajax, {method:'POST', body:dados, credentials:'same-origin'}).then(function(r){ return r.json(); }).then(function(r){
        if (out) out.textContent = (r.data && r.data.msg) || 'Pronto. Confira seu e-mail para confirmar a inscrição.';
        if (r.success) { ev('minuta_inscricao', {posicao:f.dataset.posicao, setores:dados.getAll('setores[]').join(',')}); f.querySelectorAll('input').forEach(function(x){ x.disabled = true; }); }
        else f.querySelectorAll('button').forEach(function(b){ b.disabled = false; });
      }).catch(function(){ if (out) out.textContent = 'Não foi possível enviar agora. Tente de novo em instantes.'; f.querySelectorAll('button').forEach(function(b){ b.disabled = false; }); });
    });
  });

  // Vídeo leve: só carrega o YouTube no clique (sem cookies antes do play)
  document.querySelectorAll('div[data-video]').forEach(function(v){
    function abrir(){
      var id = v.dataset.video; if (!id) return;
      ev('podcast_play', {plataforma:'youtube'});
      v.classList.add('is-on');
      v.innerHTML = '<iframe src="https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0" title="Vídeo" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen style="position:absolute;inset:0;width:100%;height:100%;border:0"></iframe>';
    }
    v.addEventListener('click', abrir, {once:true});
    v.addEventListener('keydown', function(e){ if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); abrir(); } });
  });

  // Contagem de leitura para "Mais lidas"
  if (CFG.post) { setTimeout(function(){ var d = new FormData(); d.append('action','dp_leitura'); d.append('id', CFG.post); try { navigator.sendBeacon(CFG.ajax, d); } catch(x){} }, 5000); }

  // Menu no celular
  // Gaveta do menu (botão sanduíche), no computador e no celular
  var t = document.querySelector('[data-menu-toggle]'), g = document.getElementById('gaveta');
  function gaveta(abrir){
    if (!g) return;
    g.hidden = !abrir; document.body.classList.toggle('gaveta-aberta', abrir);
    if (t) t.setAttribute('aria-expanded', abrir);
    if (abrir) { var c = g.querySelector('input[type=search]'); if (c && window.innerWidth > 820) c.focus(); else g.querySelector('[data-menu-fechar].btn-icone').focus(); ev('abrir_menu'); }
    else if (t) t.focus();
  }
  if (t) t.addEventListener('click', function(){ gaveta(g && g.hidden); });
  document.querySelectorAll('[data-menu-fechar]').forEach(function(x){ x.addEventListener('click', function(){ gaveta(false); }); });
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && g && !g.hidden) gaveta(false); });

  // Prévia dos níveis de anúncio (só aparece para quem edita o portal)
  var niveis = ['leve','equilibrada','intensiva','hard'];
  window.dtNivel = function(n){
    niveis.forEach(function(k){ document.body.classList.remove('ads-' + k); });
    document.body.classList.add('ads-' + n);
    document.querySelectorAll('[data-nivel]').forEach(function(b){ b.setAttribute('aria-pressed', b.dataset.nivel === n); });
    document.dispatchEvent(new CustomEvent('dt:nivel'));
  };
  var atual = niveis.filter(function(k){ return document.body.classList.contains('ads-' + k); })[0] || 'leve';
  var q = new URLSearchParams(location.search).get('anuncios');
  document.querySelectorAll('[data-nivel]').forEach(function(b){ b.addEventListener('click', function(){ window.dtNivel(b.dataset.nivel); }); });
  if (q && niveis.indexOf(q) > -1 && document.querySelector('.nivel-bar')) window.dtNivel(q); else window.dtNivel(atual);
})();

(function(){
  if (document.body.classList.contains('sem-anuncios')) return;
  var ADS = (window.DT && window.DT.ads) || {}, cont = 0;
  function esc(s){ return String(s||'').replace(/[&<>"]/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
  // Monta o anúncio extra do Hard: a peça cadastrada para o grupo; sem peça, a caixa numerada (prévia) ou nada (anúncios no ar).
  function bloco(w, h, pos, cls){
    var g = pos.replace(/-\d+$/, ''), peca = (ADS.pecas || {})[g], rot = (ADS.rotulos || {})[g] || '';
    if (!peca && !ADS.vagas) return null;
    var d = document.createElement('div');
    d.className = 'ad nv-hard ' + (cls||'') + (peca ? ' tem-peca' : ''); d.dataset.componente = 'anuncio'; d.dataset.posicao = pos; d.dataset.hard = '1';
    var n = rot ? '<b class="ad-n">' + esc(rot.split(' · ')[0]) + '</b>' : '', nome = rot ? '<span class="ad-nome">' + esc(rot.split(' · ').slice(1).join(' · ')) + '</span>' : '';
    if (peca) {
      d.innerHTML = '<span class="ad-label">Publicidade</span>' + (ADS.numeros ? '<span class="ad-num">' + esc(rot) + '</span>' : '');
      d.appendChild(document.createRange().createContextualFragment(peca.replace(/__N__/g, String(++cont))));
    } else {
      d.innerHTML = '<span class="ad-label">Publicidade</span>' + (w >= 728
        ? '<div class="ad-box ad-wide" style="--ar:'+w+'/'+h+';--mw:'+w+'px"><span class="d">'+n+nome+'<span class="ad-tam">'+w+' × '+h+'</span></span><span class="m">'+n+'<span class="ad-tam">320 × 100</span></span></div>'
        : '<div class="ad-box" style="aspect-ratio:'+w+'/'+h+';max-width:'+w+'px">'+n+nome+'<span class="ad-tam">'+w+' × '+h+'</span></div>');
    }
    return d;
  }
  function por(ref, el){ if (el) { ref.after(el); if (window.dtGam) window.dtGam(el); } }
  // 1. texto: um anúncio a cada 2 parágrafos no computador e a cada 5 no celular (limite de 30% de densidade), sem encostar em outro anúncio
  document.querySelectorAll('.texto').forEach(function(t){
    var passo = window.innerWidth <= 820 ? 5 : 2, n = 0, k = 0;
    Array.prototype.slice.call(t.querySelectorAll(':scope > p, :scope > section > p')).forEach(function(el){
      n++;
      var prox = el.nextElementSibling;
      if (n % passo === 0 && prox && !prox.classList.contains('ad') && !(el.previousElementSibling||{classList:{contains:function(){return false}}}).classList.contains('ad'))
        por(el, bloco(300, 250, 'hard-inline-' + (++k), 'ad-inline'));
    });
  });
  // 2. lateral: mais um 300x250 depois do primeiro bloco e um 300x600 no fim
  document.querySelectorAll('.com-lateral > aside, .trio > aside').forEach(function(a, i){
    var primeiro = a.firstElementChild;
    if (primeiro) por(primeiro, bloco(300, 250, 'hard-lateral-' + (i+1)));
    var meia = bloco(300, 600, 'hard-half-' + (i+1));
    if (meia) { (a.querySelector('.gruda') || a).appendChild(meia); if (window.dtGam) window.dtGam(meia); }
  });
  // 3. listas: um anúncio a cada 2 itens
  ['.item', '.linha-ev', '.ep', '.lista-linha', '.capa'].forEach(function(sel){
    var itens = document.querySelectorAll('main ' + sel);
    itens.forEach(function(it, i){
      if ((i + 1) % 2 === 0 && i < itens.length - 1) por(it, bloco(728, 90, 'hard-lista-' + (i+1), 'ad-hard-lista'));
    });
  });
  // 4. home e páginas de vitrine: faixa entre as seções principais
  if (!document.querySelector('.texto')) {
    var secoes = document.querySelectorAll('main > section');
    secoes.forEach(function(sec, i){
      var prox = sec.nextElementSibling;
      if (i > 0 && i < secoes.length - 1 && prox && !prox.classList.contains('ad-faixa')) {
        var b = bloco(970, 90, 'hard-entre-' + i);
        if (b) { var w = document.createElement('div'); w.className = 'ad-faixa wrap nv-hard'; w.appendChild(b); sec.after(w); if (window.dtGam) window.dtGam(w); }
      }
    });
  }
  var f = document.querySelector('.fecha-ancora');
  if (f) f.addEventListener('click', function(){ f.parentNode.classList.add('fechado'); window.dtEvento('anuncio_ancora_fechado'); });
})();

(function(){
  // A coluna lateral nunca fica maior que o conteúdo: blocos do fim que não cabem são ocultados
  // (no WordPress, o espaço de anúncio oculto não é solicitado ao Ad Manager).
  var FOLGA = 130;
  function fundo(el){ var t = el.getBoundingClientRect().top, m = t;
    Array.prototype.forEach.call(el.children, function(c){ if (c.offsetParent !== null) m = Math.max(m, c.getBoundingClientRect().bottom); });
    return m - t; }
  function ajustar(){
    document.querySelectorAll('.com-lateral, .trio').forEach(function(g){
      var aside = g.querySelector(':scope > aside'); if (!aside) return;
      aside.querySelectorAll('.nao-cabe').forEach(function(e){ e.classList.remove('nao-cabe'); });
      if (window.innerWidth <= 980) return;
      var alvo = 0;
      Array.prototype.forEach.call(g.children, function(c){ if (c !== aside) alvo = Math.max(alvo, fundo(c)); });
      var itens = [];
      Array.prototype.forEach.call(aside.children, function(c){
        if (c.classList.contains('gruda')) Array.prototype.forEach.call(c.children, function(x){ itens.push(x); });
        else itens.push(c);
      });
      itens = itens.filter(function(x){ return x.offsetParent !== null; });
      for (var i = itens.length - 1; i > 0 && fundo(aside) > alvo + FOLGA; i--) itens[i].classList.add('nao-cabe');
    });
  }
  window.addEventListener('load', ajustar);
  window.addEventListener('resize', function(){ clearTimeout(window.__aj); window.__aj = setTimeout(ajustar, 150); });
  document.addEventListener('dt:nivel', function(){ setTimeout(ajustar, 30); });
  ajustar();
})();

/* Trava de densidade: retira anúncios do fim até a densidade ficar abaixo do limite do Google (com margem). */
(function(){
  if (!(window.DT && window.DT.trava)) return;
  function visivel(a){ return a.offsetParent !== null && !a.parentElement.closest('.ad'); }
  function medir(){
    var nav = document.querySelector('.nav'), fimEl = document.querySelector('.relacionadas') || document.querySelector('.rodape');
    if (!nav || !fimEl) return null;
    var topo = nav.getBoundingClientRect().bottom + scrollY, fim = fimEl.getBoundingClientRect().top + scrollY, soma = 0, lista = [];
    document.querySelectorAll('.ad').forEach(function(a){
      if (!visivel(a)) return;
      var r = a.getBoundingClientRect(), y = r.top + scrollY;
      if (y >= topo && y < fim) { soma += r.height; lista.push(a); }
    });
    return {dens: soma / Math.max(1, fim - topo), lista: lista};
  }
  function ajustar(){
    document.querySelectorAll('.dens-oculto').forEach(function(a){ a.classList.remove('dens-oculto'); });
    var limite = window.innerWidth <= 820 ? 0.28 : 0.45;
    var ordem = ['nv-hard','nv-int','nv-eq'];
    for (var g = 0; g < ordem.length; g++) {
      var m = medir(); if (!m || m.dens <= limite) return;
      var cand = m.lista.filter(function(a){ return a.classList.contains(ordem[g]) || (a.closest('.' + ordem[g]) && !a.closest('.ad-topo')); });
      for (var i = cand.length - 1; i >= 0; i--) {
        (cand[i].closest('.ad-faixa') || cand[i]).classList.add('dens-oculto');
        var m2 = medir(); if (!m2 || m2.dens <= limite) return;
      }
    }
  }
  window.dtTrava = ajustar;
  window.addEventListener('load', function(){ setTimeout(ajustar, 60); });
  document.addEventListener('dt:nivel', function(){ setTimeout(ajustar, 90); });
})();

(function(){
  // Notícias por setor: botão de 3 linhas abre a lista; a pessoa marca um ou mais setores,
  // que passam para o começo da grade. A escolha fica salva no navegador.
  var grade = document.querySelector('.grade-setores'), caixa = document.querySelector('[data-seletor-setores]');
  if (!grade || !caixa) return;
  var btn = caixa.querySelector('.seletor-btn'), lista = caixa.querySelector('.seletor-lista');
  var caixas = caixa.querySelectorAll('input[type=checkbox]');
  var rotulo = caixa.querySelector('[data-setores-rotulo]'), conta = caixa.querySelector('[data-setores-conta]');
  function marcados(){ return Array.prototype.filter.call(caixas, function(c){ return c.checked; }).map(function(c){ return c.value; }); }
  function aplicar(lista_s, salvar){
    caixas.forEach(function(c){ c.checked = lista_s.indexOf(c.value) > -1; });
    grade.querySelectorAll('.painel').forEach(function(p){ p.classList.toggle('meu', lista_s.indexOf(p.dataset.setor) > -1); });
    grade.classList.toggle('filtrado', lista_s.length > 0);
    var nomes = Array.prototype.filter.call(caixas, function(c){ return c.checked; }).map(function(c){ return c.dataset.setor; });
    rotulo.textContent = !nomes.length ? 'Escolher setores' : (nomes.length === 1 ? nomes[0] : 'Seus setores');
    conta.hidden = nomes.length < 2; conta.textContent = nomes.length;
    if (salvar){
      try { localStorage.setItem('setor_preferido', lista_s.join(',')); } catch(e){}
      window.dtEvento('setor_preferido', {setor: lista_s.join(',') || 'nenhum'});
    }
  }
  function abrir(sim){
    lista.hidden = !sim; btn.setAttribute('aria-expanded', sim ? 'true' : 'false');
    if (sim && caixas[0]) caixas[0].focus();
  }
  btn.addEventListener('click', function(){ abrir(lista.hidden); });
  caixas.forEach(function(c){ c.addEventListener('change', function(){ aplicar(marcados(), true); }); });
  caixa.querySelector('[data-setores-limpar]').addEventListener('click', function(){ aplicar([], true); });
  caixa.querySelector('[data-setores-fechar]').addEventListener('click', function(){ abrir(false); btn.focus(); });
  document.addEventListener('click', function(e){ if (!lista.hidden && !caixa.contains(e.target)) abrir(false); });
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && !lista.hidden){ abrir(false); btn.focus(); } });
  var salvo = ''; try { salvo = localStorage.getItem('setor_preferido') || ''; } catch(e){}
  if (salvo) aplicar(salvo.split(',').filter(Boolean), false);
})();

(function(){
  if (!document.getElementById('f-mes')) return;
  var btns = document.querySelectorAll('[data-filtro-setor]'), sel = document.getElementById('f-mes');
  function aplicar(){
    var s = (document.querySelector('[data-filtro-setor][aria-pressed=true]')||{}).dataset; s = s ? s.filtroSetor : 'todos';
    var m = sel.value, vis = 0;
    document.querySelectorAll('.linha-ev').forEach(function(l){
      var ok = (s === 'todos' || l.dataset.setores.split(' ').indexOf(s) > -1) && (m === 'todos' || l.dataset.mes === m);
      l.hidden = !ok; if (ok) vis++;
    });
    document.querySelectorAll('.mes').forEach(function(h){
      var n = h.nextElementSibling, tem = false;
      while (n && !n.classList.contains('mes')) { if (n.classList.contains('linha-ev') && !n.hidden) tem = true; n = n.nextElementSibling; }
      h.hidden = !tem;
    });
    vis += document.querySelectorAll('.ev-inst').length; // o evento institucional aparece sempre
    document.querySelector('.vazio').hidden = vis > 0;
    window.dtEvento('filtro_agenda', {setor:s, mes:m});
  }
  btns.forEach(function(b){ b.addEventListener('click', function(){ btns.forEach(function(x){ x.setAttribute('aria-pressed', x === b); }); aplicar(); }); });
  sel.addEventListener('change', aplicar);
})();

// Data do cabeçalho calculada no navegador (a página pode vir do cache de outro dia)
(function(){
  var el = document.querySelector('[data-data-hoje]');
  if (!el || !window.Intl) return;
  try {
    var t = new Intl.DateTimeFormat('pt-BR', {weekday:'long', day:'numeric', month:'long', year:'numeric', timeZone:'America/Sao_Paulo'}).format(new Date());
    el.textContent = t.charAt(0).toUpperCase() + t.slice(1);
  } catch (x) {}
})();

// Galeria de fotos da matéria: abre em tela cheia, com setas, teclado e deslizar no celular
(function () {
  var galerias = document.querySelectorAll('[data-galeria]');
  if (!galerias.length) return;
  var lb, img, leg, conta, fotos = [], atual = 0, voltarFoco = null, x0 = null;
  function montar() {
    lb = document.createElement('div');
    lb.className = 'galeria-lb'; lb.hidden = true;
    lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.setAttribute('aria-label', 'Galeria de fotos');
    lb.innerHTML = '<button type="button" class="lb-fechar" aria-label="Fechar galeria">×</button>'
      + '<button type="button" class="lb-seta lb-ant" aria-label="Foto anterior">‹</button>'
      + '<figure><img alt=""><figcaption><span class="lb-leg"></span><span class="lb-conta"></span></figcaption></figure>'
      + '<button type="button" class="lb-seta lb-prox" aria-label="Próxima foto">›</button>';
    document.body.appendChild(lb);
    img = lb.querySelector('img'); leg = lb.querySelector('.lb-leg'); conta = lb.querySelector('.lb-conta');
    lb.querySelector('.lb-fechar').addEventListener('click', fechar);
    lb.querySelector('.lb-ant').addEventListener('click', function () { ir(-1); });
    lb.querySelector('.lb-prox').addEventListener('click', function () { ir(1); });
    lb.addEventListener('click', function (e) { if (e.target === lb || e.target.tagName === 'FIGURE') fechar(); });
    lb.addEventListener('pointerdown', function (e) { x0 = e.clientX; });
    lb.addEventListener('pointerup', function (e) { if (x0 === null) return; var d = e.clientX - x0; x0 = null; if (Math.abs(d) > 50) ir(d < 0 ? 1 : -1); });
    document.addEventListener('keydown', function (e) {
      if (lb.hidden) return;
      if (e.key === 'Escape') fechar();
      else if (e.key === 'ArrowRight') ir(1);
      else if (e.key === 'ArrowLeft') ir(-1);
      else if (e.key === 'Tab') { var f = lb.querySelectorAll('button'); var p = f[0], u = f[f.length - 1]; if (e.shiftKey && document.activeElement === p) { e.preventDefault(); u.focus(); } else if (!e.shiftKey && document.activeElement === u) { e.preventDefault(); p.focus(); } }
    });
  }
  function mostrar() {
    var a = fotos[atual];
    img.src = a.href; img.alt = (a.querySelector('img') || {}).alt || '';
    leg.textContent = a.getAttribute('data-legenda') || '';
    conta.textContent = (atual + 1) + ' de ' + fotos.length;
    [atual - 1, atual + 1].forEach(function (i) { var v = fotos[(i + fotos.length) % fotos.length]; if (v) { var p = new Image(); p.src = v.href; } });
  }
  function ir(passo) { atual = (atual + passo + fotos.length) % fotos.length; mostrar(); }
  function abrir(lista, i) {
    if (!lb) montar();
    fotos = lista; atual = i; voltarFoco = document.activeElement;
    lb.hidden = false; document.documentElement.classList.add('lb-aberta');
    mostrar(); lb.querySelector('.lb-fechar').focus();
    if (window.dtEvento) window.dtEvento('galeria_abrir', {componente: 'galeria', posicao: String(i + 1)});
  }
  function fechar() { lb.hidden = true; img.src = ''; document.documentElement.classList.remove('lb-aberta'); if (voltarFoco) voltarFoco.focus(); }
  galerias.forEach(function (g) {
    var links = [].slice.call(g.querySelectorAll('.galeria-grade a'));
    links.forEach(function (a, i) { a.addEventListener('click', function (e) { e.preventDefault(); abrir(links, i); }); });
  });
})();
