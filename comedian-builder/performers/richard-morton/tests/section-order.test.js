const fs=require('fs');
const vm=require('vm');
const code=fs.readFileSync('C:\\Users\\ant\\LearningStudioDev\\comedian-portal-staging\\richard-new-widgets.js','utf8');
const start=code.indexOf('  // Move whole sections together');
const end=code.indexOf('  // Designer-only section style overrides.',start);
if(start<0||end<start)throw Error('Missing reorder source');
const block=code.slice(start,end);
function verify(requested,expected){
 const ids=['top','watch','latest-news','about','in-conversation','reviews','radio','archive-preview','career-timeline','dates','contact'];
 const children=ids.map(id=>({id,tagName:'SECTION'}));
 const main={children,appendChild(node){const index=this.children.indexOf(node);if(index<0)throw Error('Unexpected child '+node.id);this.children.splice(index,1);this.children.push(node);}};
 const byId=id=>id==='main'?main:children.find(n=>n.id===id);
 vm.runInNewContext(block,{byId,data:{layoutOrder:requested}});
 const result=main.children.map(n=>n.id);
 if(JSON.stringify(result)!==JSON.stringify(expected))throw Error('Order mismatch '+result.join(','));
 console.log('PASS',result.join(' > '));
}
verify(['hero','gigs','video','news','about','testimonials','timeline','contact'],
['top','dates','watch','latest-news','about','in-conversation','reviews','radio','archive-preview','career-timeline','contact']);
verify(['hero','video','news','about','testimonials','timeline','gigs','contact'],
['top','watch','latest-news','about','in-conversation','reviews','radio','archive-preview','career-timeline','dates','contact']);
