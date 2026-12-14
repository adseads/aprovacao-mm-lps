/* Medição de conteúdo do blog — envia eventos para o dataLayer (GTM/GA4).
   Eventos: content_view, content_scroll, content_read, cta_click, share, related_click, outbound_click.
   Guarda na sessão os conteúdos lidos, para o formulário enviar ao RD qual artigo gerou o lead. */
(function(){
  var C=window.MM_CONTENT||{}; var dl=window.dataLayer=window.dataLayer||[];
  function push(ev,extra){var o={event:ev};for(var k in C)o[k]=C[k];for(var j in (extra||{}))o[j]=extra[j];dl.push(o);}
  push('content_view');
  // caminho de leitura na sessão (primeiro e último conteúdo)
  if(C.content_id){try{var p=JSON.parse(sessionStorage.getItem('mm_conteudos')||'[]');
    if(!p.length||p[p.length-1].id!==C.content_id)p.push({id:C.content_id,pilar:C.content_pillar,slug:C.content_slug});
    sessionStorage.setItem('mm_conteudos',JSON.stringify(p.slice(-20)));}catch(e){}}
  window.mmAtribuicaoConteudo=function(){try{var p=JSON.parse(sessionStorage.getItem('mm_conteudos')||'[]');
    return p.length?{conteudo_primeiro:p[0].id,conteudo_ultimo:p[p.length-1].id,pilar_ultimo:p[p.length-1].pilar,conteudos_lidos:p.length}:{};}catch(e){return {};}};
  // rolagem e leitura
  var art=document.querySelector('.post-body'),marks=[25,50,75,90],sent={},t0=Date.now(),read=false;
  var minMs=Math.max(30,(C.reading_time||1)*60*0.4)*1000;
  function onScroll(){
    var el=art||document.documentElement,r=el.getBoundingClientRect(),h=el.scrollHeight||r.height;
    var pct=Math.min(100,Math.round((window.innerHeight-r.top)/Math.max(h,1)*100));
    marks.forEach(function(m){if(pct>=m&&!sent[m]){sent[m]=1;push('content_scroll',{percent_scrolled:m});}});
    if(!read&&C.content_id&&pct>=75&&Date.now()-t0>=minMs){read=true;push('content_read',{seconds_on_page:Math.round((Date.now()-t0)/1000)});}
  }
  window.addEventListener('scroll',onScroll,{passive:true});setInterval(onScroll,5000);
  // cliques
  document.addEventListener('click',function(e){
    var a=e.target.closest('a,button');if(!a)return;
    if(a.dataset.cta)push('cta_click',{cta_location:a.dataset.cta,cta_text:a.textContent.trim(),link_url:a.href||''});
    if(a.dataset.share){e.preventDefault();var s=a.dataset.share,m={linkedin:'social',whatsapp:'messaging',copy:'share'}[s];
      var u=location.origin+location.pathname+'?utm_source='+s+'&utm_medium='+m+'&utm_campaign=compartilhamento-blog&utm_content='+(C.content_id||'');
      if(s==='linkedin')window.open('https://www.linkedin.com/sharing/share-offsite/?url='+encodeURIComponent(u),'_blank','noopener');
      if(s==='whatsapp')window.open('https://wa.me/?text='+encodeURIComponent(document.title+' '+u),'_blank','noopener');
      if(s==='copy'&&navigator.clipboard){navigator.clipboard.writeText(u);a.textContent='Link copiado';}
      push('share',{method:s});}
    if(a.closest('[data-related]'))push('related_click',{target_content_id:(a.closest('[data-content-id]')||{}).dataset?a.closest('[data-content-id]').dataset.contentId:''});
    if(a.hasAttribute('data-outbound'))push('outbound_click',{link_url:a.href});
  });
})();
