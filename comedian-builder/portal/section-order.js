'use strict';
(() => {
 const list=document.getElementById('section-sort');
 if(!list)return;
 let dragging=null;
 const rows=()=>[...list.querySelectorAll(':scope > .section-sort-row')];
 list.addEventListener('click',event=>{
  const expand=event.target.closest('.homepage-expand');
  if(expand){
   const content=document.getElementById(expand.getAttribute('aria-controls'));
   if(!content)return;
   const open=expand.getAttribute('aria-expanded')!=='true';
   content.hidden=!open;
   expand.setAttribute('aria-expanded',String(open));
   expand.querySelector('span[aria-hidden]')?.replaceChildren(document.createTextNode(open?'⌃':'⌄'));
   if(open)content.querySelector('input:not([type="hidden"]),textarea')?.focus({preventScroll:true});
   return;
  }
  const button=event.target.closest('button.move-up,button.move-down');
  if(!button)return;
  const row=button.closest('.section-sort-row');
  const all=rows(),index=all.indexOf(row);
  const next=all[index+(button.classList.contains('move-up')?-1:1)];
  if(!next)return;
  if(button.classList.contains('move-up'))list.insertBefore(row,next);
  else list.insertBefore(next,row);
  button.focus();
 });
 list.addEventListener('dragstart',event=>{
  const handle=event.target.closest('.drag-handle');
  if(!handle)return;
  const row=handle.closest('.section-sort-row');
  if(!row)return;
  dragging=row;row.classList.add('dragging');
  event.dataTransfer.effectAllowed='move';
  event.dataTransfer.setData('text/plain',row.dataset.key||'');
 });
 list.addEventListener('dragover',event=>{
  if(!dragging)return;
  const row=event.target.closest('.section-sort-row');
  if(!row||row===dragging)return;
  event.preventDefault();
  const rectangle=row.getBoundingClientRect();
  list.insertBefore(dragging,event.clientY<rectangle.top+rectangle.height/2?row:row.nextSibling);
 });
 list.addEventListener('drop',event=>{if(dragging)event.preventDefault();dragging?.classList.remove('dragging');dragging=null});
 list.addEventListener('dragend',()=>{dragging?.classList.remove('dragging');dragging=null});
 const open=document.getElementById('homepage-open-section')?.dataset.open;
 if(open)list.querySelector('[aria-controls="homepage-details-'+open+'"]')?.click();
})();
