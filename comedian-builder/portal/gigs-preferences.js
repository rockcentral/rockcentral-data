'use strict';
(() => {
 for(const area of ['home','page']){
  const limit=document.querySelector('select[name="'+area+'[limit]"]');
  const more=document.querySelector('input[name="'+area+'[show_more]"]');
  if(!limit||!more)continue;
  function adjust(){
   const all=limit.value==='all';
   if(all)more.checked=false;
   more.disabled=all;
   more.closest('label')?.classList.toggle('unavailable',all);
  }
  limit.addEventListener('change',adjust);adjust();
 }
})();
