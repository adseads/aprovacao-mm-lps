/* Botão fixo de WhatsApp com pré-cadastro.
   1) a pessoa escolhe a área; 2) preenche nome, empresa, telefone e como prefere o contato;
   3) o lead vai para o dataLayer (GTM) e, em produção, para o RD Station; 4) se escolheu WhatsApp, abre a conversa. */
(function(){
  var AREAS={comercial:{nome:'Comercial',num:'5561947581726',desc:'Novos projetos e propostas'},
             juridico:{nome:'Jurídico',num:'5561992884739',desc:'Dúvidas jurídicas'},
             sucesso:{nome:'Sucesso do Cliente',num:'5561993357105',desc:'Clientes em atendimento'}};
  var RD_ATIVO=false; /* protótipo: não envia ao RD. Em produção, usa a mesma integração das LPs (lp.js). */
  var wa=document.getElementById('wa'); if(!wa) return;
  var box=wa.querySelector('.wa-box'), area=null;
  function dl(o){window.dataLayer=window.dataLayer||[];window.dataLayer.push(o);}
  function step1(){
    box.innerHTML='<p class="wa-h">Com quem você quer falar?</p>'+Object.keys(AREAS).map(function(k){
      return '<button type="button" class="wa-opt" data-area="'+k+'"><b>'+AREAS[k].nome+'</b><span>'+AREAS[k].desc+'</span></button>';}).join('');
  }
  function step2(){
    var a=AREAS[area];
    box.innerHTML='<p class="wa-h"><button type="button" class="wa-back" aria-label="Voltar">←</button> '+a.nome+'</p>'+
      '<form class="wa-form" novalidate>'+
      '<label>Nome<input name="nome" autocomplete="name" required></label>'+
      '<label>Empresa<input name="empresa" autocomplete="organization" required></label>'+
      '<label>Telefone<input name="telefone" type="tel" inputmode="tel" autocomplete="tel" placeholder="(61) 99999-9999" required></label>'+
      '<fieldset><legend>Como prefere receber o contato?</legend>'+
      '<label class="ck"><input type="checkbox" name="pref" value="whatsapp" checked> Mensagem no WhatsApp</label>'+
      '<label class="ck"><input type="checkbox" name="pref" value="ligacao"> Ligação</label>'+
      '<label class="ck"><input type="checkbox" name="pref" value="email"> E-mail</label></fieldset>'+
      '<label class="wa-email" hidden>E-mail<input name="email" type="email" autocomplete="email"></label>'+
      '<p class="wa-err" role="alert" hidden></p>'+
      '<button class="wa-send" type="submit">Enviar</button>'+
      '<small>Seus dados são usados apenas para este atendimento, conforme a <a href="#" class="wa-priv">Política de privacidade</a>.</small></form>';
    var priv=document.querySelector('.ftr a[href$="privacidade.html"]'); box.querySelector('.wa-priv').href=priv?priv.getAttribute('href'):'privacidade.html';
    var f=box.querySelector('form'),tel=f.telefone,em=box.querySelector('.wa-email');
    tel.addEventListener('input',function(){var d=tel.value.replace(/\D/g,'').slice(0,11);
      tel.value=d.length>6?'('+d.slice(0,2)+') '+d.slice(2,d.length-4)+'-'+d.slice(-4):d.length>2?'('+d.slice(0,2)+') '+d.slice(2):d;});
    f.addEventListener('change',function(){em.hidden=!f.querySelector('input[value=email]').checked;});
    f.addEventListener('submit',function(e){e.preventDefault();send(f);});
    dl({event:'whatsapp_form_open',contact_area:area});
    f.nome.focus();
  }
  function send(f){
    var err=box.querySelector('.wa-err'),prefs=[].slice.call(f.querySelectorAll('input[name=pref]:checked')).map(function(i){return i.value;});
    var digits=f.telefone.value.replace(/\D/g,''),msg='';
    if(!f.nome.value.trim()||!f.empresa.value.trim())msg='Preencha nome e empresa.';
    else if(digits.length<10)msg='Informe um telefone com DDD.';
    else if(!prefs.length)msg='Escolha ao menos uma forma de contato.';
    else if(prefs.indexOf('email')>-1&&!/^\S+@\S+\.\S+$/.test(f.email.value))msg='Informe um e-mail válido.';
    if(msg){err.textContent=msg;err.hidden=false;return;}
    var a=AREAS[area],attr=(window.mmAtribuicaoConteudo&&window.mmAtribuicaoConteudo())||{};
    var lead={event:'generate_lead',lead_type:'whatsapp_widget',contact_area:area,contact_preference:prefs.join(','),page_path:location.pathname};
    for(var k in attr)lead[k]=attr[k];
    dl(lead);
    if(RD_ATIVO&&window.mmSendRD)window.mmSendRD('site-whatsapp-'+area,{nome:f.nome.value,empresa:f.empresa.value,telefone:'+55'+digits,email:f.email.value,preferencia:prefs.join(', ')});
    var nomes={whatsapp:'mensagem no WhatsApp',ligacao:'ligação',email:'e-mail'};
    if(prefs.indexOf('whatsapp')>-1){
      var t='Olá! Sou '+f.nome.value.trim()+', da '+f.empresa.value.trim()+'. Vim pelo site e gostaria de falar com o '+a.nome+'.';
      box.innerHTML='<p class="wa-h">Tudo certo!</p><div class="wa-ok">Abrindo o WhatsApp do '+a.nome+'… Se não abrir, <a href="https://wa.me/'+a.num+'?text='+encodeURIComponent(t)+'" target="_blank" rel="noopener">clique aqui</a>.</div>';
      dl({event:'whatsapp_open',contact_area:area});
      setTimeout(function(){window.open('https://wa.me/'+a.num+'?text='+encodeURIComponent(t),'_blank','noopener');},300);
    } else {
      box.innerHTML='<p class="wa-h">Recebemos seus dados</p><div class="wa-ok">A equipe do '+a.nome+' vai entrar em contato por '+prefs.map(function(p){return nomes[p];}).join(' ou ')+'.</div>';
    }
  }
  box.addEventListener('click',function(e){
    var o=e.target.closest('.wa-opt'); if(o){area=o.dataset.area;step2();return;}
    if(e.target.closest('.wa-back')){step1();}
  });
  var btn=wa.querySelector('.wa-btn'); btn.removeAttribute('onclick');
  btn.addEventListener('click',function(){var open=wa.classList.toggle('open');if(open){step1();dl({event:'whatsapp_widget_open'});}});
  document.addEventListener('click',function(e){var t=e.target.closest('[data-open-wa]');if(!t)return;e.preventDefault();wa.classList.add('open');area='comercial';step2();dl({event:'whatsapp_widget_open',origin:'botao_pagina'});});
  document.addEventListener('keydown',function(e){if(e.key==='Escape')wa.classList.remove('open');});
  step1();
})();
