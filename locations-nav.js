(()=>{
 const menus=Array.from(document.querySelectorAll('.locations-menu,.services-menu'));
 document.addEventListener('click',event=>{menus.forEach(menu=>{if(!menu.contains(event.target))menu.open=false;});});
 menus.forEach(menu=>menu.addEventListener('keydown',event=>{if(event.key==='Escape'){menu.open=false;menu.querySelector('summary').focus();event.stopPropagation();}}));
 // Existing pages own their main menu. New service and location pages use this handler.
 if(!location.pathname.startsWith('/locations')&&!location.pathname.startsWith('/services/')&&!location.pathname.startsWith('/news'))return;
 const toggle=document.querySelector('.menutoggle'),nav=document.getElementById('mainmenu');
 toggle?.addEventListener('click',()=>{const open=toggle.getAttribute('aria-expanded')!=='true';toggle.setAttribute('aria-expanded',String(open));toggle.setAttribute('aria-label',open?'Close navigation menu':'Open navigation menu');nav.classList.toggle('open',open);});
 document.addEventListener('keydown',event=>{if(event.key==='Escape'&&nav.classList.contains('open')){nav.classList.remove('open');toggle.setAttribute('aria-expanded','false');toggle.focus();}});
 const year=document.getElementById('year');if(year)year.textContent=new Date().getFullYear();
})();
