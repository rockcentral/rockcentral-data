/* Richard Morton pilot: public reader for Comedian Site Builder v0.1.
 * Existing homepage stays presentation-only; content lives in the protected CMS.
 */
(async function(){
 const byId=id=>document.getElementById(id);
 function el(tag,text,cls){const x=document.createElement(tag);if(text!=null)x.textContent=text;if(cls)x.className=cls;return x;}
 function visible(node,yes){if(node)node.hidden=!yes;}
 function sameSiteUrl(url){try{const u=new URL(url,location.origin);return ['http:','https:'].includes(u.protocol)?u.href:null}catch{return null}}
 try{
  const response=await fetch('/performers/richard-morton/site-data.php',{credentials:'same-origin',cache:'no-store'});
  if(!response.ok)throw Error('Site content unavailable');
  const data=await response.json(),s=data.sections||{};
  for(const [id,key] of [['top','hero'],['about','about'],['contact','contact']])visible(byId(id),s[key]!==false);
  // Standard section content, shown only after a deliberate backstage publish.
  // Bespoke interviews, radio features and archive blocks are not overwritten.
  const managed=data.standardContent||{};
  const about=managed.about;
  if(about){
   const heading=byId('about-title');if(heading)heading.textContent=about.title;
   const container=document.querySelector('#about .about-text');
   if(container){
    // The API sanitises the rich text. Parse again and keep only approved elements.
    const parsed=new DOMParser().parseFromString(about.body||'','text/html');
    const safe=document.createDocumentFragment();
    const allowed=new Set(['P','B','STRONG','I','EM','BR','UL','OL','LI','A']);
    function clone(src,target){
     if(src.nodeType===Node.TEXT_NODE){target.append(document.createTextNode(src.textContent||''));return;}
     if(src.nodeType!==Node.ELEMENT_NODE || ['SCRIPT','STYLE','IFRAME','OBJECT','SVG','IMG'].includes(src.tagName))return;
     const item=allowed.has(src.tagName)?document.createElement(src.tagName.toLowerCase()):document.createDocumentFragment();
     if(item instanceof HTMLAnchorElement){
      try{const targetUrl=new URL(src.getAttribute('href')||'');if(targetUrl.protocol==='https:'){item.href=targetUrl.href;item.rel='noopener noreferrer';item.target='_blank';}}catch{}
     }
     [...src.childNodes].forEach(child=>clone(child,item));target.append(item);
    }
    [...parsed.body.childNodes].forEach(child=>clone(child,safe));
    const existing=[...container.children].filter(element=>!element.classList.contains('ticket-shell'));
    const first=existing[0]||container.querySelector('.ticket-shell');
    if(first)container.insertBefore(safe,first);else container.append(safe);
    existing.forEach(element=>element.remove());
   }
  }
  const video=managed.video;
  if(video){
   const heading=byId('watch-title');if(heading)heading.textContent=video.title;
   const frame=document.querySelector('#watch .video-frame iframe');
   if(frame && /^[A-Za-z0-9_-]{11}$/.test(video.video_id||'')){
    frame.src='https://www.youtube-nocookie.com/embed/'+video.video_id;
   }
   const link=document.querySelector('#watch a[href*="youtube.com/@"]');
   if(link){
    if(video.channel_url){link.href=video.channel_url;link.textContent=video.channel_label||'Watch more videos';link.hidden=false;}
    else link.hidden=true;
   }
  }
  const testimonials=managed.testimonials;
  if(testimonials){
   const heading=byId('reviews-title');if(heading)heading.textContent=testimonials.title;
   const grid=document.querySelector('#reviews .review-grid');
   if(grid){
    const limit=Math.min(10,Math.max(1,Number(data.quotesVisible)||3));
    const cards=(testimonials.quotes||[]).slice(0,limit).map(entry=>{
      const card=el('div',null,'review');
      card.append(el('blockquote','“'+entry.quote+'”'),el('cite',entry.source));
      return card;
    });
    grid.replaceChildren(...cards);
   }
  }
  // Keep Richard's bespoke contact layout; only replace its structured, published details.
  const contact=byId('contact'),booking=data.contact||{};
  if(contact){
    const heading=byId('contact-title');
    if(heading&&booking.heading)heading.textContent=booking.heading;
    const introduction=contact.querySelector('.contact-grid > div:first-child > p');
    if(introduction)introduction.textContent=booking.intro||'';
    const action=contact.querySelector('.contact-action');
    const bookingButton=action?.querySelector('.ticket-shell a');
    const method=booking.method||'website';
    const hasWeb=['website','both'].includes(method)&&/^https:\/\//i.test(booking.booking_url||'');
    const hasEmail=['email','both'].includes(method)&&/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(booking.email||'');
    if(bookingButton){
      if(hasWeb){
        bookingButton.href=booking.booking_url;
        bookingButton.textContent=booking.button_text||'Booking enquiries';
        bookingButton.target='_blank';bookingButton.rel='noopener noreferrer';
      }else if(hasEmail){
        bookingButton.href='mailto:'+booking.email;bookingButton.textContent='Email bookings';
        bookingButton.removeAttribute('target');bookingButton.removeAttribute('rel');
      }
    }
    action?.querySelector('.contact-secondary-email')?.remove();
    if(hasWeb&&hasEmail&&action){
      const extra=document.createElement('a');
      extra.className='contact-secondary-email';extra.href='mailto:'+booking.email;
      extra.textContent='Or email bookings';extra.style.display='inline-block';
      extra.style.marginTop='15px';action.append(extra);
    }
  }

  for(const section of ['reviews','watch']){
   visible(byId(section),s[section]!==false);
   visible(document.querySelector('[data-nav-section="'+section+'"]'),s[section]!==false);
  }
  visible(byId("radio"),s.music!==false);
  visible(document.querySelector('[data-nav-section="music"]'),s.music!==false);
  const showGigs=!!s.gigs;
  visible(byId('dates'),showGigs);
  visible(document.querySelector('[data-nav-section="gigs"]'),showGigs);
  if(showGigs){
   const list=byId('builder-gigs');
   const gigs=Array.isArray(data.gigs)?data.gigs:[];
   const requestedLimit=data.gigLimit==='all'?gigs.length:Number(data.gigLimit);
   const initialLimit=Number.isFinite(requestedLimit)&&requestedLimit>0?requestedLimit:5;
   if(list){
    list.replaceChildren();
    if(!gigs.length){list.append(el('p','No confirmed dates currently listed. Please check back.','builder-empty'));}
    let gigNumber=0;
    for(const gig of gigs){
     const box=el('article',null,'builder-gig');
     const dt=el('div',null,'builder-gig-date');
     const date=new Date(gig.date+'T12:00:00');
     if(Number.isNaN(date.getTime()))dt.textContent=gig.date;
     else {
      const format=(options)=>new Intl.DateTimeFormat('en-GB',options).format(date);
      dt.setAttribute('aria-label',format({weekday:'long',day:'numeric',month:'long',year:'numeric'}));
      dt.append(el('span',format({weekday:'short'}).slice(0,3).toUpperCase(),'gig-date-weekday'));
      dt.append(el('span',format({day:'numeric'}),'gig-date-day'));
      dt.append(el('span',format({month:'short'}).toUpperCase(),'gig-date-month'));
     }
     const place=el('div',null,'builder-gig-place');
     place.append(el('strong',gig.venue||'Venue to be confirmed'));
     if(gig.town)place.append(el('span',gig.town));
     const action=el('div',null,'builder-gig-action');
     if(gig.time)action.append(el('span',gig.time+' · '));
     const href=gig.ticket_url?sameSiteUrl(gig.ticket_url):null;
     if(href){const a=el('a','Book tickets');a.href=href;a.rel='noopener noreferrer';a.target='_blank';action.append(a);}
     else action.append(el('span','Ticket information to follow'));
     box.append(dt,place,action);
     if(++gigNumber>initialLimit)box.style.display='none';
     list.append(box);
    }
   }
   if(list && data.moreGigs && gigs.length>initialLimit){
    const more=document.createElement('button');
    more.type='button';more.className='btn btn--dark';more.textContent='Show more gigs';
    let visibleCount=initialLimit;
    more.addEventListener('click',()=>{
     visibleCount+=initialLimit;
     [...list.querySelectorAll('.builder-gig')].forEach((gig,index)=>{gig.style.display=index<visibleCount?'':'none'});
     if(visibleCount>=gigs.length)more.remove();
    });
    more.style.justifySelf='start';more.style.maxWidth='max-content';
    list.append(more);
   }
   if(list && data.showAllGigsLink){
    const all=el('a','See all gigs','btn btn--dark');
    all.href='/performers/richard-morton/gigs/';
    all.style.marginTop='18px';
    all.style.justifySelf='start';all.style.maxWidth='max-content';
    list.append(all);
   }
  }

  // Published, curated career milestones, oldest first.
  const events=Array.isArray(data.timeline)?data.timeline:[];
  const timeline=byId('career-timeline'),track=byId('builder-timeline');
  const showTimeline=!!s.timeline && events.length>0;
  visible(timeline,showTimeline);
  visible(document.querySelector('[data-nav-section="timeline"]'),showTimeline);
  if(showTimeline && track){
   track.replaceChildren();
   // Six highlights for the homepage; full history has its own page.
   const shortlist=[[1986,/panic brothers/i],[1990,/cutting edge/i],[1992,/time out/i],[1994,/headline tour/i],[1998,/radio 2/i],[2002,/comedy on tap/i]];
   const featured=shortlist.map(pair=>events.find(e=>Number(e.year)===pair[0]&&pair[1].test(e.title||""))).filter(Boolean);
   const homeEvents=featured.length===6?featured:events.filter((event,index)=>index===0||index===events.length-1||index%3===0).slice(0,6);
   let priorDecade=null;
   for(const m of (track.dataset.featuredOnly==="true"?homeEvents:events)){
    const year=Number(m.year);
    if(!Number.isInteger(year)||year<1950||year>2100)continue;
    if(!/^\/performers\/richard-morton\/media\/[a-f0-9]{32}\.(?:jpg|png|webp)$/.test(m.image||''))continue;
    const decade=Math.floor(year/10)*10;
    if(priorDecade!==decade){
     const decadeWrap=el('div',null,'timeline-decade');
     const title=el('h3');title.append(el('span',decade+'s'));decadeWrap.append(title);
     track.append(decadeWrap);priorDecade=decade;
    }
    const item=el('article',null,'timeline-milestone'),card=el('div',null,'timeline-card');
    const image=el('img');image.src=m.image;image.alt=m.image_alt||m.title||'Archive image';
    image.loading='lazy';image.decoding='async';
    const media=el('a',null,'timeline-card-media');
    media.href=m.image;media.target='_blank';media.rel='noopener noreferrer';
    media.setAttribute('aria-label','View full image: '+(m.title||'Career milestone'));
    media.append(image,el('span','View photo','timeline-image-action'));
    const inside=el('div',null,'timeline-card-content');
    const importedLabel=String(m.date_label||'').trim();
    const displayLabel=importedLabel.replace(/\s*[·–-]\s*archive label\b/gi,'').trim()||String(year);
    const badge=el('time',displayLabel,'timeline-card-time');
    badge.dateTime=String(year);
    inside.append(badge,el('h3',m.title||'Career milestone'));
    if(m.caption)inside.append(el('p',m.caption));
    card.append(media,inside);item.append(card);track.append(item);
   }
   // In-page dialog keeps the user's position in the timeline.
   const viewer=byId('timeline-lightbox'),photo=byId('timeline-lightbox-image');
   const gallery=[...track.querySelectorAll('.timeline-card-media')];
   if(viewer && photo && typeof viewer.showModal==='function' && gallery.length){
     const heading=byId('timeline-lightbox-title'),caption=byId('timeline-lightbox-caption');
     const counter=byId('timeline-lightbox-count'),close=viewer.querySelector('.lightbox-close');
     const previous=viewer.querySelector('.lightbox-previous'),next=viewer.querySelector('.lightbox-next');
     let current=0,lastFocus=null;
     const show=index=>{
       current=(index+gallery.length)%gallery.length;
       const entry=gallery[current],img=entry.querySelector('img'),card=entry.closest('.timeline-card');
       photo.src=entry.href;photo.alt=img?.alt||'Original archive image';
       heading.textContent=card?.querySelector('h3')?.textContent||'Archive photograph';
       caption.textContent=card?.querySelector('.timeline-card-time')?.textContent||'';
       counter.textContent=(current+1)+' of '+gallery.length;
     };
     gallery.forEach((link,index)=>link.addEventListener('click',ev=>{
       if(ev.ctrlKey||ev.metaKey||ev.shiftKey||ev.altKey)return;
       ev.preventDefault();lastFocus=link;show(index);viewer.showModal();close.focus();
     }));
     close.addEventListener('click',()=>viewer.close());
     previous.addEventListener('click',()=>show(current-1));
     next.addEventListener('click',()=>show(current+1));
     viewer.addEventListener('click',ev=>{if(ev.target===viewer)viewer.close()});
     viewer.addEventListener('keydown',ev=>{
       if(ev.key==='ArrowLeft'){ev.preventDefault();show(current-1)}
       if(ev.key==='ArrowRight'){ev.preventDefault();show(current+1)}
     });
     viewer.addEventListener('close',()=>{photo.removeAttribute('src');if(lastFocus?.isConnected)lastFocus.focus({preventScroll:true})});
   }
  }
  const news=byId('latest-news'),items=byId('builder-news');
  visible(news,!!s.news);
  visible(document.querySelector('[data-nav-section="news"]'),!!s.news);
  if(s.news && items){
   items.replaceChildren();
   const articles=Array.isArray(data.articles)?data.articles:[];
   if(!articles.length){items.append(el('p','Richard has not published an update yet.'));}
   for(const a of articles){
    const card=el('article',null,'builder-news-card');
    const anchor=el('a',null,'builder-news-link');
    anchor.href=a.slug?'/performers/richard-morton/news/#story-'+encodeURIComponent(a.slug):'/performers/richard-morton/news/';
    if(a.image&&/^\/performers\/richard-morton\/media\/[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/.test(a.image)){
     const img=el('img');img.src=a.image;img.alt='';img.loading='lazy';anchor.append(img);
    }
    anchor.append(el('h3',a.title));
    const read=el('a','Read story','builder-news-read');read.href=anchor.href;read.setAttribute('aria-label','Read '+a.title);
    const readShell=el('span',null,'ticket-shell ticket-shell--news-card');readShell.append(read);card.append(anchor,el('p',a.excerpt||''),readShell);items.append(card);
   }
  }
  // Move whole sections together in the exact order saved in backstage.
  // Richard-only bespoke sections follow their associated managed section,
  // and do not become individually editable or disappear when rearranged.
  const ids={hero:'top',video:'watch',news:'latest-news',about:'about',
   testimonials:'reviews',timeline:'career-timeline',gigs:'dates',contact:'contact'};
  const main=byId('main');
  if(main){
   const original=[...main.children].filter(node=>node.tagName==='SECTION');
   const keys=Object.keys(ids);
   const chosen=Array.isArray(data.layoutOrder)?data.layoutOrder.filter(key=>keys.includes(key)):[];
   const desired=[...new Set([...chosen,...keys])];
   const managedById=Object.fromEntries(keys.map(key=>[ids[key],key]));
   const bespokeAnchors={'in-conversation':'about','radio':'testimonials','archive-preview':'testimonials'};
   const groups=Object.fromEntries(keys.map(key=>[key,[]]));
   let lastManaged='hero';
   for(const section of original){
    const known=managedById[section.id];
    if(known){lastManaged=known;groups[known].push(section);}
    else {
     const owner=bespokeAnchors[section.id]||lastManaged;
     groups[owner]?.push(section);
    }
   }
   // DOM nodes are moved, not cloned. Existing media, links and listeners stay intact.
   const arranged=desired.flatMap(key=>groups[key]||[]);
   for(const section of arranged)main.appendChild(section);
  }
  // Designer-only section style overrides. Server validates these as hex colours.
  for(const [key,style] of Object.entries(data.sectionStyles||{})){
   const section=byId(ids[key]);if(!section||!style)continue;
   if(/^#[0-9a-f]{6}$/i.test(style.background||''))section.style.backgroundColor=style.background;
   if(/^#[0-9a-f]{6}$/i.test(style.text_colour||''))section.style.color=style.text_colour;
   if(/^#[0-9a-f]{6}$/i.test(style.accent||''))section.style.setProperty('--orange',style.accent);
  }
 }catch(error){
  console.warn('Richard content engine could not be loaded:',error);
  // Optional content stays hidden if the feed is unavailable.
 }
})();
