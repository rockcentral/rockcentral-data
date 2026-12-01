'use strict';
(() => {
 const list=document.getElementById('section-sort');
 if(!list)return;
 let dragging=null;
 function rows(){return [...list.querySelectorAll('.section-sort-row')];}
 function focusRow(el){el?.querySelector('.move-up')?.focus();}
 list.addEventListener('click',e=>{
  const button=e.target.closest('button.move-up,button.move-down');
  if(!button)return;
  const row=button.closest('.section-sort-row');
  if(!row)return;
  const all=rows(),i=all.indexOf(row),direction=button.classList.contains('move-up')?-1:1;
  const target=all[i+direction];
  if(!target)return;
  if(direction<0)list.insertBefore(row,target);else list.insertBefore(target,row);
  focusRow(row);
 });
 list.addEventListener('dragstart',e=>{
  const row=e.target.closest('.section-sort-row');
  if(!row)return;dragging=row;row.classList.add('dragging');
  e.dataTransfer.effectAllowed='move';e.dataTransfer.setData('text/plain',row.dataset.key||'');
 });
 list.addEventListener('dragover',e=>{
  if(!dragging)return;
  const row=e.target.closest('.section-sort-row');
  if(!row||row===dragging)return;
  e.preventDefault();
  const rect=row.getBoundingClientRect();
  list.insertBefore(dragging,e.clientY<rect.top+rect.height/2?row:row.nextSibling);
 });
 list.addEventListener('drop',e=>{if(dragging)e.preventDefault();dragging?.classList.remove('dragging');dragging=null});
 list.addEventListener('dragend',()=>{dragging?.classList.remove('dragging');dragging=null});
})();
