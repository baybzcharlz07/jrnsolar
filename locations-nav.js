(()=>{
 const menu=document.querySelector('.locations-menu');
 document.addEventListener('click',event=>{if(menu&&!menu.contains(event.target))menu.open=false;});
 menu?.addEventListener('keydown',event=>{if(event.key==='Escape'){menu.open=false;menu.querySelector('summary').focus();}});
 // Existing pages own their main menu. Location pages use this shared handler.
 if(!location.pathname.startsWith('/locations'))return;
 const toggle=document.querySelector('.menutoggle'),nav=document.getElementById('mainmenu');
 toggle?.addEventListener('click',()=>{const open=toggle.getAttribute('aria-expanded')!=='true';toggle.setAttribute('aria-expanded',String(open));toggle.setAttribute('aria-label',open?'Close navigation menu':'Open navigation menu');nav.classList.toggle('open',open);});
 document.addEventListener('keydown',event=>{if(event.key==='Escape'&&nav.classList.contains('open')){nav.classList.remove('open');toggle.setAttribute('aria-expanded','false');toggle.focus();}});
 const year=document.getElementById('year');if(year)year.textContent=new Date().getFullYear();
})();
