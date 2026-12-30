(function () {
  'use strict';
  var toggle=document.getElementById('assistant-vivora-toggle');
  var panel=document.getElementById('assistant-vivora-panel');
  var form=document.getElementById('assistant-vivora-form');
  var question=document.getElementById('assistant-vivora-question');
  var messages=document.getElementById('assistant-vivora-messages');
  if(!toggle||!panel||!form||!question||!messages)return;
  var close=panel.querySelector('.assistant-vivora-close');
  var safeLinks={accueil:'index.php',partenaires:'partenaires.php',dons:'faire-don.php',campagnes:'campagnes.php',accessibilite:'mon-profil.php',activites:'activites.php',programme:'programme-semaine.php',rendezvous:'rendez-vous.php?c=professionnel',lieux:'lieux.php',evenements:'evenements.php',communaute:'articles.php'};

  function ouvrir(oui){panel.hidden=!oui;toggle.setAttribute('aria-expanded',oui?'true':'false');if(oui)question.focus();else toggle.focus();}
  function afficher(texte,liens,classe,debut){
    var bloc=document.createElement('div');bloc.className='assistant-vivora-message '+(classe||'assistant-vivora-answer');
    var p=document.createElement('p');p.textContent=texte;bloc.appendChild(p);
    if(Array.isArray(liens)&&liens.length){var ul=document.createElement('ul');liens.forEach(function(lien){if(!lien||!safeLinks[lien.id])return;var li=document.createElement('li');var a=document.createElement('a');a.href=safeLinks[lien.id];a.textContent=String(lien.label||'Ouvrir la page');li.appendChild(a);ul.appendChild(li);});if(ul.childNodes.length)bloc.appendChild(ul);}
    messages.appendChild(bloc);
    messages.scrollTop=debut?bloc.offsetTop-messages.offsetTop:messages.scrollHeight;
  }
  toggle.addEventListener('click',function(){ouvrir(panel.hidden);});
  if(close)close.addEventListener('click',function(){ouvrir(false);});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!panel.hidden)ouvrir(false);});
  form.addEventListener('submit',function(e){
    e.preventDefault();var texte=question.value.trim();
    if(texte.length<3||texte.length>1000){afficher('Votre question doit contenir entre 3 et 1000 caractères.',[],'assistant-vivora-error');question.focus();return;}
    afficher(texte,[],'assistant-vivora-user');
    var token=form.querySelector('[name="jeton"]');var bouton=form.querySelector('button[type="submit"]');
    bouton.disabled=true;bouton.textContent='Recherche…';
    fetch('assistant-api.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:new URLSearchParams({question:texte,jeton:token?token.value:''}).toString()})
      .then(function(r){return r.json().then(function(data){return{ok:r.ok,data:data};});})
      .then(function(result){afficher(result.data.reponse||'Je ne peux pas répondre pour le moment.',result.data.liens||[],result.ok?'assistant-vivora-answer':'assistant-vivora-error',true);question.value='';})
      .catch(function(){afficher('Le service est momentanément indisponible. Consultez les pages utiles depuis le menu.',[{id:'partenaires',label:'Partenaires'},{id:'campagnes',label:'Campagnes'},{id:'communaute',label:'Communauté et articles'}],'assistant-vivora-error',true);})
      .finally(function(){bouton.disabled=false;bouton.textContent='Envoyer';question.focus();});
  });
})();