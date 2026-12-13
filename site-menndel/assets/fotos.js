/* Revela as fotos ao rolar e controla a galeria da sede */
(function(){
  var els=document.querySelectorAll('[data-reveal]');
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target);}});},{rootMargin:'0px 0px -8% 0px'});
    els.forEach(function(el){io.observe(el);});
  } else els.forEach(function(el){el.classList.add('in');});
  /* carrossel que passa sozinho: avança uma foto a cada X ms, pausa com o mouse em cima ou ao tocar */
  var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('.strip[data-auto]').forEach(function(s){
    if(reduce)return;
    var ms=parseInt(s.dataset.auto,10)||4000,hold=false,vis=false;
    function step(){
      if(hold||!vis)return;
      var f=s.querySelector('figure');var w=f?f.getBoundingClientRect().width+18:400;
      if(s.scrollLeft+s.clientWidth>=s.scrollWidth-8)s.scrollTo({left:0,behavior:'smooth'});
      else s.scrollBy({left:w,behavior:'smooth'});
    }
    ['mouseenter','touchstart','focusin'].forEach(function(e){s.addEventListener(e,function(){hold=true;},{passive:true});});
    ['mouseleave','focusout'].forEach(function(e){s.addEventListener(e,function(){hold=false;});});
    s.addEventListener('touchend',function(){setTimeout(function(){hold=false;},4000);},{passive:true});
    if('IntersectionObserver' in window){new IntersectionObserver(function(es){vis=es[0].isIntersecting;}).observe(s);}else vis=true;
    setInterval(step,ms);
  });
  document.querySelectorAll('[data-strip]').forEach(function(ctl){
    var s=document.getElementById(ctl.dataset.strip);if(!s)return;
    ctl.querySelectorAll('button').forEach(function(b){b.addEventListener('click',function(){
      var f=s.querySelector('figure');var step=f?f.getBoundingClientRect().width+18:400;
      s.scrollBy({left:(b.dataset.dir==='prev'?-1:1)*step,behavior:'smooth'});});});
    var down=false,x0=0,l0=0;
    s.addEventListener('mousedown',function(e){down=true;x0=e.pageX;l0=s.scrollLeft;s.style.scrollSnapType='none';});
    window.addEventListener('mouseup',function(){if(down){down=false;s.style.scrollSnapType='';}});
    s.addEventListener('mousemove',function(e){if(down){e.preventDefault();s.scrollLeft=l0-(e.pageX-x0);}});
  });
})();
