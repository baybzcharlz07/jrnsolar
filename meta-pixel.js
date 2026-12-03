/* JRN advertising measurement. No form values or advanced matching are sent. */
(()=>{
 'use strict';
 const pixelId='3227070064279315', consentKey='jrn_marketing_consent_v1';
 const read=(key)=>{try{return localStorage.getItem(key);}catch{return null;}};
 const write=(key,value)=>{try{localStorage.setItem(key,value);}catch{}};
 let choice=read(consentKey),started=false,leadSent=false;
 const lead=document.getElementById('jrn-confirmed-lead');
 const sendLead=()=>{
  if(!lead||leadSent||choice!=='accepted')return;
  const id=lead.dataset.eventId,key='jrn_meta_lead_'+id;
  if(!/^[a-f0-9]{64}$/.test(id)||read(key))return;
  leadSent=true;
  window.fbq('trackSingle',pixelId,'Lead',{content_name:'Solar quote inquiry',form_name:lead.dataset.form==='packages'?'packages':'installnow'},{eventID:id});
  write(key,'sent');
 };
 const start=()=>{
  if(started){window.fbq('consent','grant');return;}
  started=true;
  !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=true;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=true;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
  window.fbq('set','autoConfig',false,pixelId);
  window.fbq('init',pixelId);
  window.fbq('trackSingle',pixelId,'PageView');
 };
 const apply=()=>{if(choice==='accepted'){start();sendLead();}else if(started){window.fbq('consent','revoke');}};
 const style=document.createElement('style');style.textContent='.jrn-cookie-box{position:fixed;z-index:10000;left:16px;bottom:90px;max-width:420px;padding:20px;background:#fff;color:#082c55;border:1px solid #b8c9d9;border-radius:12px;box-shadow:0 6px 30px #082c5530;font:14px/1.5 system-ui,sans-serif}.jrn-cookie-box[hidden]{display:none}.jrn-cookie-box p{margin:0 0 14px}.jrn-cookie-actions{display:flex;gap:10px;flex-wrap:wrap}.jrn-cookie-actions button,.jrn-cookie-settings{cursor:pointer;font:700 13px/1.4 system-ui,sans-serif;border:1px solid #b8c9d9;border-radius:6px;padding:10px 14px;background:#fff;color:#082c55}.jrn-cookie-actions button:first-child{background:#ffb800;border-color:#ffb800}.jrn-cookie-settings{position:fixed;left:12px;bottom:12px;z-index:9999;padding:6px 10px;font-size:11px}@media(max-width:500px){.jrn-cookie-box{right:16px;max-width:none;bottom:90px}.jrn-cookie-settings{bottom:75px}}';document.head.appendChild(style);
 const banner=document.createElement('section');banner.className='jrn-cookie-box';banner.setAttribute('aria-label','Advertising cookie preferences');banner.hidden=choice==='accepted'||choice==='declined';
 const copy=document.createElement('p');copy.textContent='Allow advertising cookies? JRN uses Meta Pixel to measure page visits and successful inquiries and improve Facebook and Instagram ads. Meta receives browser and cookie information. Your form answers are not included in our Pixel events. You can decline and still request a quote.';banner.appendChild(copy);
 const actions=document.createElement('div');actions.className='jrn-cookie-actions';
 for(const [value,label] of [['accepted','Allow advertising cookies'],['declined','Decline']]){const button=document.createElement('button');button.type='button';button.textContent=label;button.addEventListener('click',()=>{choice=value;write(consentKey,value);banner.hidden=true;apply();});actions.appendChild(button);}banner.appendChild(actions);document.body.appendChild(banner);
 const settings=document.createElement('button');settings.type='button';settings.className='jrn-cookie-settings';settings.textContent='Cookie settings';settings.addEventListener('click',()=>{banner.hidden=false;actions.querySelector('button').focus();});document.body.appendChild(settings);
 apply();
})();
