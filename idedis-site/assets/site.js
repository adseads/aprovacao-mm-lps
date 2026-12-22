/* IDEDIS — comportamento do site (protótipo) */
(function () {
  window.dataLayer = window.dataLayer || [];
  function ev(nome, dados) { var o = {event: nome}; for (var k in (dados || {})) o[k] = dados[k]; window.dataLayer.push(o); }
  window.idedisEvento = ev;

  // Leitura de página (view_content) em páginas de conteúdo
  var corpo = document.body;
  if (corpo.dataset.conteudo) ev('view_content', {tipo_conteudo: corpo.dataset.conteudo, titulo: document.title});

  // Menu do celular
  var bm = document.querySelector('.abrir-menu'), mm = document.getElementById('menu-movel');
  if (bm && mm) {
    bm.addEventListener('click', function () {
      var aberto = mm.hasAttribute('data-aberto');
      if (aberto) { mm.removeAttribute('data-aberto'); bm.setAttribute('aria-expanded', 'false'); document.documentElement.style.overflow = ''; }
      else { mm.setAttribute('data-aberto', ''); bm.setAttribute('aria-expanded', 'true'); document.documentElement.style.overflow = 'hidden'; }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && mm.hasAttribute('data-aberto')) bm.click(); });
  }

  // Busca
  var bb = document.querySelectorAll('[data-abrir-busca]'), caixa = document.getElementById('busca'), entrada, lista, voltar;
  function norm(t) { return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
  function buscar() {
    var q = norm(entrada.value.trim()), idx = window.IDEDIS_INDICE || [], html = '';
    if (!q) { lista.innerHTML = ''; return; }
    var achou = idx.filter(function (i) { return norm(i.t + ' ' + i.d + ' ' + (i.k || '')).indexOf(q) > -1; }).slice(0, 12);
    achou.forEach(function (i) { html += '<li><a href="' + i.u + '">' + i.t + '<small>' + i.d + '</small></a></li>'; });
    lista.innerHTML = html || '<li class="vazio">Nada encontrado para "' + entrada.value.replace(/[<>&"]/g, '') + '". Tente outro termo, como "portos" ou "glossário".</li>';
  }
  function fecharBusca() { caixa.hidden = true; if (voltar) voltar.focus(); }
  if (caixa) {
    entrada = caixa.querySelector('input'); lista = caixa.querySelector('ul');
    bb.forEach(function (b) { b.addEventListener('click', function () { voltar = b; caixa.hidden = false; entrada.focus(); if (mm && mm.hasAttribute('data-aberto')) document.querySelector('.abrir-menu').click(); }); });
    entrada.addEventListener('input', buscar);
    caixa.addEventListener('click', function (e) { if (e.target === caixa) fecharBusca(); });
    caixa.querySelector('.busca-fechar').addEventListener('click', fecharBusca);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !caixa.hidden) fecharBusca(); });
  }

  // Filtros da Biblioteca
  var grupos = document.querySelectorAll('[data-filtro]');
  if (grupos.length) {
    var itens = document.querySelectorAll('[data-item]'), vazio = document.getElementById('sem-resultado'), ativo = {};
    grupos.forEach(function (g) {
      g.addEventListener('click', function (e) {
        var b = e.target.closest('.chip'); if (!b) return;
        g.querySelectorAll('.chip').forEach(function (c) { c.setAttribute('aria-pressed', c === b ? 'true' : 'false'); });
        ativo[g.dataset.filtro] = b.dataset.valor;
        var n = 0;
        itens.forEach(function (it) {
          var ok = Object.keys(ativo).every(function (k) { return !ativo[k] || (it.dataset[k] || '').split(' ').indexOf(ativo[k]) > -1; });
          it.hidden = !ok; if (ok) n++;
        });
        if (vazio) vazio.hidden = n > 0;
      });
    });
  }


  // Vídeo de apresentação: carrega só quando a pessoa clica (MP4 ou YouTube)
  document.querySelectorAll('.video').forEach(function (v) {
    var bt = v.querySelector('.capa-video'); if (!bt) return;
    bt.addEventListener('click', function () {
      var src = v.dataset.src || '';
      if (!src) { var a = v.querySelector('.capa-video span'); if (a) a.textContent = 'O vídeo de apresentação será inserido aqui.'; return; }
      var yt = src.match(/(?:youtu\.be\/|v=|embed\/)([\w-]{11})/), el;
      if (yt) { el = document.createElement('iframe'); el.src = 'https://www.youtube-nocookie.com/embed/' + yt[1] + '?autoplay=1&rel=0'; el.allow = 'autoplay; encrypted-media; picture-in-picture'; el.allowFullscreen = true; el.title = 'Vídeo de apresentação do IDEDIS'; }
      else { el = document.createElement('video'); el.src = src; el.controls = true; el.autoplay = true; el.playsInline = true; }
      v.appendChild(el); ev('video_play', {video: 'apresentacao_idedis'});
    });
  });

  // Formulários: ainda sem envio (CRM/e-mail a definir). Nunca simula envio.
  document.querySelectorAll('form[data-form]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var msg = f.querySelector('.form-msg');
      if (!f.reportValidity()) return;
      msg.hidden = false;
      msg.textContent = 'Este formulário ainda não envia mensagens: o destino (e-mail ou CRM) está sendo definido. Nada foi enviado.';
    });
  });

  // Cliques medidos
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a'); if (!a) return;
    if (a.dataset.ev) ev(a.dataset.ev, {destino: a.href, rotulo: a.textContent.trim().slice(0, 80)});
    else if (/dialogosestruturantes\.com\.br/.test(a.href)) ev('outbound_dialogos', {destino: a.href});
  });

  // Últimos conteúdos do Portal (API pública do WordPress do Portal)
  document.querySelectorAll('[data-portal-ultimas]').forEach(function (el) {
    var url = 'https://dialogosestruturantes.com.br/wp-json/wp/v2/posts?per_page=3&_fields=link,title,date';
    fetch(url, {mode: 'cors'}).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (posts) {
      if (!posts.length) throw 0;
      el.innerHTML = posts.map(function (p) {
        var d = new Date(p.date), dt = d.toLocaleDateString('pt-BR', {day: '2-digit', month: 'long', year: 'numeric'});
        var t = document.createElement('span'); t.innerHTML = p.title.rendered;
        return '<li><a href="' + p.link + '" data-ev="outbound_dialogos">' + t.textContent + '<small>Portal Diálogos Estruturantes, ' + dt + '</small></a></li>';
      }).join('');
    }).catch(function () {
      el.innerHTML = '<li><a href="https://dialogosestruturantes.com.br/" data-ev="outbound_dialogos">Leia as matérias mais recentes no Portal Diálogos Estruturantes<small>dialogosestruturantes.com.br</small></a></li>';
    });
  });
})();
