/* Carrossel do Instagram na home.
   Lê a lista de posts de um arquivo JSON (no site publicado, um serviço no Cloudflare atualiza esse
   arquivo sozinho a partir da API do Instagram; ver producao/instagram-feed/LEIA-ME.txt). */
(function(){
  var strip=document.getElementById('ig-strip'); if(!strip) return;
  var feed=window.MM_IG_FEED||strip.dataset.feed, PERFIL='https://www.instagram.com/menndel.melo/';
  function esc(t){return String(t||'').replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
  function card(p,i){
    var img=p.media_type==='VIDEO'?(p.thumbnail_url||p.media_url):p.media_url;
    var cap=(p.caption||'').split('\n')[0].slice(0,110);
    var media=img?'<img src="'+esc(img)+'" alt="'+esc(cap||'Post do Instagram da Menndel & Melo')+'" loading="lazy" decoding="async">'
                 :'<span class="ig-ph"><svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.6" r="1.1" fill="currentColor" stroke="none"/></svg></span>';
    var tipo=p.media_type==='VIDEO'?'<span class="ig-type">Reels</span>':p.media_type==='CAROUSEL_ALBUM'?'<span class="ig-type">Carrossel</span>':'';
    return '<figure class="ig"><a href="'+esc(p.permalink||PERFIL)+'" target="_blank" rel="noopener" data-ig-post="'+(i+1)+'"><div class="fr">'+media+tipo+
      '<div class="ig-cap"><p>'+esc(cap||'Ver no Instagram')+'</p></div></div></a></figure>';
  }
  function render(list){
    strip.innerHTML=list.slice(0,12).map(card).join('');
    strip.addEventListener('click',function(e){var a=e.target.closest('[data-ig-post]');if(!a)return;
      window.dataLayer=window.dataLayer||[];window.dataLayer.push({event:'instagram_post_click',post_position:+a.dataset.igPost,link_url:a.href});});
  }
  fetch(feed,{cache:'no-cache'}).then(function(r){return r.json();}).then(function(j){render(j.data||j);})
    .catch(function(){render(Array.apply(null,{length:8}).map(function(){return{permalink:PERFIL};}));});
})();
