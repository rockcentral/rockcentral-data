'use strict';
(() => {
 const forms=[...document.querySelectorAll('#standard-section-form,[data-section-content]')];
 if(!forms.length)return;
 for(const form of forms){
 const type=form.dataset.section||form.dataset.sectionContent;
 const title=form.querySelector('input[name="title"]');
 const head=form.querySelector('.standard-preview-title');
 const preview=form.querySelector('#standard-preview-body');
 const make=(tag,text)=>{const x=document.createElement(tag);if(text!==undefined)x.textContent=text;return x;};
 const safeHtml=raw=>{
  const parsed=new DOMParser().parseFromString(raw||'','text/html');
  const holder=document.createDocumentFragment();
  const allowed=new Set(['P','BR','B','STRONG','I','EM','UL','OL','LI','A']);
  function copy(source,target){
   if(source.nodeType===Node.TEXT_NODE){target.append(document.createTextNode(source.textContent||''));return;}
   if(source.nodeType!==Node.ELEMENT_NODE)return;
   if(['SCRIPT','STYLE','IFRAME','SVG','OBJECT','IMG','FORM'].includes(source.tagName))return;
   const permitted=allowed.has(source.tagName);
   const child=permitted?document.createElement(source.tagName.toLowerCase()):document.createDocumentFragment();
   if(child instanceof HTMLAnchorElement){
    const url=(source.getAttribute('href')||'').trim();
    try{const targetUrl=new URL(url);if(targetUrl.protocol==='https:'){child.href=targetUrl.href;child.rel='noopener noreferrer';child.target='_blank';}}catch{}
   }
   [...source.childNodes].forEach(n=>copy(n,child));target.append(child);
  }
  [...parsed.body.childNodes].forEach(n=>copy(n,holder));return holder;
 };
 const rich=form.querySelector('#about-rich-editor');
 const hidden=form.querySelector('#about-html-value');
 if(rich&&hidden){
  for(const button of form.querySelectorAll('[data-rich-command]')){
   button.addEventListener('click',()=>{
    rich.focus();
    if(button.dataset.richCommand==='createLink'){
     const address=prompt('HTTPS link address');
     if(!address)return;
     try{if(new URL(address).protocol!=='https:')return alert('Use an HTTPS link.')}catch{return alert('Enter a valid URL.')}
     document.execCommand('createLink',false,address);
    }else document.execCommand(button.dataset.richCommand,false,null);
    update();
   });
  }
  // Paste plain text, not copied fonts, colours or arbitrary remote HTML.
  rich.addEventListener('paste',e=>{
   e.preventDefault();document.execCommand('insertText',false,e.clipboardData.getData('text/plain'));
  });
  rich.addEventListener('input',update);
 }
 const quotes=form.querySelector('#quote-editor-rows');
 let nextQuote=100000;
 const add=form.querySelector('#add-quote');
 if(add&&quotes){
  add.addEventListener('click',()=>{
   const template=form.querySelector('#quote-row-template');
   const clone=template.content.firstElementChild.cloneNode(true);
   clone.querySelectorAll('[name]').forEach(el=>el.name=el.name.replace('[99999]','['+(nextQuote++)+']'));
   quotes.append(clone);clone.querySelector('textarea')?.focus();update();
  });
  quotes.addEventListener('click',e=>{
   const remove=e.target.closest('[data-remove-quote]');
   if(remove){remove.closest('[data-quote-row]').remove();update();}
  });
 }
 const current=(name)=>form.elements.namedItem(name)?.value?.trim()||'';
 function update(){
  head.textContent=current('title')||'Section title';
  preview.replaceChildren();
  if(type==='about'){
   if(hidden&&rich)hidden.value=rich.innerHTML;
   preview.append(safeHtml(rich?.innerHTML||''));
  }else if(type==='video'){
   const url=current('video_url');
   const display=make('div');display.className='standard-video-preview';
   let id='';
   try{
    const parsed=new URL(url);
    const host=parsed.hostname.toLowerCase(),parts=parsed.pathname.split('/').filter(Boolean);
    if(['youtube.com','www.youtube.com','m.youtube.com','www.youtube-nocookie.com','youtube-nocookie.com'].includes(host)){
     id=parsed.searchParams.get('v')||(parts[0]==='embed'||parts[0]==='shorts'?parts[1]:'')||'';
    }else if(host==='youtu.be')id=parts[0]||'';
   }catch{}
   if(/^[A-Za-z0-9_-]{11}$/.test(id)){
    const frame=document.createElement('iframe');
    frame.src='https://www.youtube-nocookie.com/embed/'+id;
    frame.title='Featured video preview';frame.loading='lazy';frame.allowFullscreen=true;frame.referrerPolicy='strict-origin-when-cross-origin';
    display.append(frame);
   }else display.textContent=url?'Enter a valid YouTube video URL':'Add a featured YouTube video';
   preview.append(display);
   const channel=current('channel_url');
   if(channel)preview.append(make('p',current('channel_label')||'Visit my channel'));
  }else if(type==='testimonials'){
   const rows=[...(quotes?.querySelectorAll('[data-quote-row]')||[])];
   const published=rows.filter(row=>row.querySelector('input[type="checkbox"]')?.checked);
   for(const row of published.slice(0,3)){
    const quote=row.querySelector('textarea')?.value?.trim()||'';
    const source=row.querySelector('input[type="text"]')?.value?.trim()||'';
    if(!quote)continue;
    const wrap=make('blockquote');wrap.append(make('p','“'+quote+'”'),make('cite',source));
    preview.append(wrap);
   }
   if(!preview.children.length)preview.append(make('p','Published quotes appear here.'));
  }
 }
 form.addEventListener('input',update);form.addEventListener('change',update);
 form.addEventListener('submit',()=>{if(hidden&&rich)hidden.value=rich.innerHTML});
 update();
 }
})();
