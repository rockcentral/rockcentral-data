#!/usr/bin/env python3
"""Prepare a separate candidate from the current server source. Never deploys."""
import argparse, re
from pathlib import Path

STYLE='''
/* Richard's supplied December 2026 photos. */
.hero-portrait{min-height:0;align-self:start;height:auto;aspect-ratio:1533/1385}
.hero-portrait img{width:100%;height:100%;object-fit:contain;object-position:center}
.about-live-photo{line-height:1.5;background:transparent}
.about-live-photo img{width:100%;height:auto;aspect-ratio:585/733;object-fit:contain}
.about-live-photo figcaption{padding-top:10px;font-size:14px;color:#c8c5c0}
@media(min-width:681px){
 .hero-grid{align-items:start}
 .hero-body{min-height:0;justify-content:flex-start;padding-top:clamp(36px,4vw,64px);padding-bottom:40px}
 .about-live-photo{max-width:585px}
}
@media(max-width:680px){.hero-portrait{height:auto;min-height:0;aspect-ratio:1533/1385}}
'''

def prepare(html):
    if 'id="richard-photo-refresh-20261202"' in html:
        raise ValueError('Photo refresh is already present')
    replacements={
      'hero-portrait': '<figure class="hero-portrait"><img src="assets/hero-1533.webp" srcset="assets/hero-960.webp 960w, assets/hero-1533.webp 1533w" sizes="(max-width:680px) 100vw, 48vw" alt="Richard Morton performing with his guitar in a blue suit, photographed in 2026" width="1533" height="1385" fetchpriority="high" decoding="async"></figure>',
      'about-live-photo': '<figure class="about-live-photo"><img src="assets/about-glee.webp" alt="Richard Morton performing with his guitar at The Glee" width="585" height="733" loading="lazy" decoding="async"><figcaption>Photo: Richard Wood</figcaption></figure>'
    }
    for cls,new in replacements.items():
        pattern=r'<figure\b[^>]*\bclass\s*=\s*(?:"'+cls+r'"|\x27'+cls+r'\x27|'+cls+r'(?=[\s>]))[^>]*>.*?</figure>'
        html,count=re.subn(pattern,lambda m:new,html,flags=re.S|re.I)
        if count!=1: raise ValueError(f'Expected one {cls}; found {count}. Review current source.')
    if html.count('</head>')!=1:raise ValueError('Expected one head closing tag')
    return html.replace('</head>','<style id="richard-photo-refresh-20261202">'+STYLE+'</style>\n</head>')

if __name__=='__main__':
    p=argparse.ArgumentParser(description=__doc__)
    p.add_argument('source',type=Path,help='Fresh current index.html from server, not old repository HTML')
    p.add_argument('candidate',type=Path,help='New, separate output path for review')
    a=p.parse_args()
    if a.source.resolve()==a.candidate.resolve():p.error('Source and candidate must be separate')
    result=prepare(a.source.read_text())
    with a.candidate.open('x') as out:out.write(result)
    print('Prepared',a.candidate,'for review; nothing deployed')
