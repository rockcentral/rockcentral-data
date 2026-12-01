'use strict';
(() => {
 const form=document.querySelector('#gig-editor form');
 const preview=document.getElementById('gig-live-preview');
 if(form&&preview){
  const find=(name)=>form.elements.namedItem(name);
  const set=(key,text)=>{const el=preview.querySelector('[data-preview="'+key+'"]');if(el)el.textContent=text};
  function update(){
   const date=(find('gig_date')?.value||'').trim();
   let day='--',month='DATE';
   if(/^\\d{4}-\\d{2}-\\d{2}$/.test(date)){
    const dt=new Date(date+'T12:00:00');
    if(!Number.isNaN(dt.getTime())){day=new Intl.DateTimeFormat('en-GB',{day:'2-digit'}).format(dt);month=new Intl.DateTimeFormat('en-GB',{month:'short'}).format(dt).toUpperCase()}
   }
   set('gig-day',day);set('gig-month',month);
   set('gig-venue',(find('venue')?.value||'').trim()||'Venue or event');
   set('gig-location',(find('town')?.value||'').trim()||'Town or city');
   const time=preview.querySelector('[data-preview="gig-time"]');
   if(time){const val=find('start_time')?.value||'';time.hidden=!val;time.textContent=val?'Starts '+val:'';}
   const ticket=(find('ticket_url')?.value||'').trim();
   set('gig-ticket',ticket?'Tickets ↗':'Tickets unavailable');
   preview.querySelector('[data-preview="gig-ticket"]')?.classList.toggle('is-disabled',!ticket);
  }
  form.addEventListener('input',update);form.addEventListener('change',update);update();
 }
 const article=document.querySelector('#article-editor form');
 const card=document.querySelector('.news-preview-card');
 if(article&&card){
  const title=article.elements.namedItem('title');
  const body=article.elements.namedItem('body');
  const target=(key)=>document.querySelector('[data-preview="'+key+'"]');
  function copySafeRichText(raw,targetElement){
   targetElement.replaceChildren();
   const doc=new DOMParser().parseFromString(raw||'','text/html');
   const permitted=new Set(['P','BR','STRONG','B','EM','I','UL','OL','LI','A','BLOCKQUOTE']);
   function append(parent,node){
    if(node.nodeType===Node.TEXT_NODE){parent.append(document.createTextNode(node.textContent||''));return;}
    if(node.nodeType!==Node.ELEMENT_NODE)return;
    const tag=node.tagName;
    if(['SCRIPT','STYLE','IFRAME','OBJECT','SVG','FORM','IMG'].includes(tag))return;
    const element=permitted.has(tag)?document.createElement(tag.toLowerCase()):document.createDocumentFragment();
    if(tag==='A' && element instanceof HTMLAnchorElement){
      const rawHref=(node.getAttribute('href')||'').trim();
      if(/^https?:\\/\\//i.test(rawHref)){element.href=rawHref;element.rel='noopener noreferrer';element.target='_blank';}
    }
    [...node.childNodes].forEach(child=>append(element,child));
    parent.append(element);
   }
   [...doc.body.childNodes].forEach(n=>append(targetElement,n));
   if(!targetElement.textContent?.trim())targetElement.textContent='Your article text appears here.';
  }
  function updateNews(){
    const heading=(title?.value||'').trim()||'Your headline appears here';
    const raw=body?.value||'';
    target('news-title').textContent=heading;
    const doc=new DOMParser().parseFromString(raw,'text/html');
    const excerpt=(doc.body.textContent||'').replace(/\\s+/g,' ').trim();
    target('news-excerpt').textContent=excerpt?(excerpt.length>155?excerpt.slice(0,152).trimEnd()+'…':excerpt):'The opening of your article will appear here.';
    const full=target('news-body');if(full)copySafeRichText(raw,full);
    const stamp=target('news-date');
    if(stamp)stamp.textContent='News article';
  }
  article.addEventListener('input',updateNews);article.addEventListener('change',updateNews);updateNews();
 }
})();
