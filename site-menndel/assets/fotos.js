/* Revela as fotos ao rolar e controla a galeria da sede */
(function(){
  var els=document.querySelectorAll('[data-reveal]');
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target);}});},{rootMargin:'0px 0px -8% 0px'});
    els.forEach(function(el){io.observe(el);});
  } else els.forEach(function(el){el.classList.add('in');});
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
