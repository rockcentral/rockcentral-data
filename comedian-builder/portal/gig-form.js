'use strict';
(() => {
 const input=document.getElementById('gig-venue-input');
 const list=document.getElementById('gig-venue-options');
 const town=document.querySelector('input[name="town"]');
 if(!input||!list||!town)return;
 input.addEventListener('change',()=>{
  if(town.value.trim())return;
  const option=[...list.options].find(o=>o.value.toLocaleLowerCase()===input.value.trim().toLocaleLowerCase());
  if(option&&option.dataset.town)town.value=option.dataset.town;
 });
})();
