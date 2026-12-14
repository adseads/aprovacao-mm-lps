/* Filtros da página de eventos (tipo e ano) + medição */
(function(){
  var f={tipo:'',ano:''},evs=[].slice.call(document.querySelectorAll('.ev')),anos=[].slice.call(document.querySelectorAll('.ev-year')),vazio=document.querySelector('.ev-empty');
  document.querySelectorAll('.ev-filters button').forEach(function(b){b.addEventListener('click',function(){
    f[b.dataset.f]=b.dataset.v;
    b.parentNode.querySelectorAll('button').forEach(function(x){x.classList.toggle('on',x===b);});
    var total=0;
    anos.forEach(function(a){var n=0;a.querySelectorAll('.ev').forEach(function(e){var ok=(!f.tipo||e.dataset.tipo===f.tipo)&&(!f.ano||e.dataset.ano===f.ano);e.hidden=!ok;if(ok)n++;});a.hidden=!n;total+=n;});
    if(vazio)vazio.hidden=!!total;
    window.dataLayer=window.dataLayer||[];window.dataLayer.push({event:'eventos_filter',filter_type:b.dataset.f,filter_value:b.dataset.v||'todos'});
  });});
  document.addEventListener('click',function(e){var a=e.target.closest('[data-ev-link]');if(!a)return;var c=a.closest('.ev');
    window.dataLayer=window.dataLayer||[];window.dataLayer.push({event:'outbound_click',link_url:a.href,content_group:'eventos',event_title:c.querySelector('h3').textContent});});
})();
