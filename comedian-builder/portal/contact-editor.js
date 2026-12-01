'use strict';
(() => {
 const form=document.getElementById('contact-editor-form');
 if(!form)return;
 const value=(name)=>String(form.elements.namedItem(name)?.value||'').trim();
 const element=(name)=>document.querySelector('[data-contact-preview="'+name+'"]');
 function update(){
   const method=form.querySelector('input[name="method"]:checked')?.value||'website';
   const site=method==='website'||method==='both';
   const email=method==='email'||method==='both';
   document.querySelector('[data-contact-fields="website"]')?.toggleAttribute('hidden',!site);
   document.querySelector('[data-contact-fields="email"]')?.toggleAttribute('hidden',!email);
   for(const input of document.querySelectorAll('[data-contact-fields] input'))input.required=(input.closest('[data-contact-fields]').dataset.contactFields==='website'?site:email);
   const title=element('heading');if(title)title.textContent=value('heading')||'Contact & bookings';
   const intro=element('intro');if(intro)intro.textContent=value('intro')||'Your introduction will appear here.';
   const website=element('website');if(website){website.hidden=!site;website.textContent=value('button_text')||'Booking enquiries';}
   const address=element('email');if(address){address.hidden=!email;address.textContent=value('email')||'Email bookings';}
 }
 form.addEventListener('input',update);form.addEventListener('change',update);update();
})();
