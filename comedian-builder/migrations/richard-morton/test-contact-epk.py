#!/usr/bin/env python3
from pathlib import Path
import sqlite3, shutil, subprocess, json
R=Path('/home/sites/33b/7/78a0ecb40e')
private=R/'.comedian-builder/performer-sites/richard-morton'
epk=R/'public_html/performers/richard-morton/epk'
workspace=R/'.comedian-builder/stage/contact-epk-isolated-test'
if workspace.exists():raise SystemExit('REFUSING_OVERWRITE')
workspace.mkdir(mode=0o700);(workspace/'data').mkdir(mode=0o700)
for name in ['core.php','epk-core.php']:shutil.copy2(private/name,workspace/name)
shutil.copy2(epk/'index-reference.html',workspace/'index-reference.html')
with sqlite3.connect(str(private/'data/richard.sqlite')) as src,sqlite3.connect(str(workspace/'data/richard.sqlite')) as dst:src.backup(dst)
original=(epk/'index.php').read_text()
original=original.replace(str(private/'core.php'),str(workspace/'core.php')).replace(str(private/'epk-core.php'),str(workspace/'epk-core.php'))
contact_include=str(R/'.comedian-builder/portfolio/contact.php')
for mode in ['website','email','both']:
    payload={'heading':'Get in touch','intro':'Send a booking enquiry','method':mode,'button_text':'Book via agency','booking_url':'https://example.com/bookings','email':'bookings@example.com'}
    value=json.dumps(payload)
    mock=workspace/('mock-'+mode+'.php')
    mock.write_text('<?php require_once '+repr(str(R/'.comedian-builder/portfolio/site-features.php'))+'; function cpContactPublic(array $site):array{return json_decode('+repr(value)+',true);}')
    php=original.replace("require_once '"+contact_include+"';","require_once '"+str(mock)+"';")
    path=workspace/('index-'+mode+'.php');path.write_text(php)
    result=subprocess.run(['php84',str(path)],capture_output=True,text=True)
    if result.returncode:raise SystemExit('EPK_RENDER_FAILED '+mode+' '+result.stderr[:300])
    body=result.stdout
    expected_link='href="mailto:bookings@example.com"' if mode=='email' else 'href="https://example.com/bookings"'
    assert expected_link in body,(mode,'wrong main booking action')
    assert 'Send a booking enquiry' in body,(mode,'intro not updated')
    if mode=='both':assert 'href="mailto:bookings@example.com"' in body,(mode,'missing secondary email')
    if mode=='website':assert 'mailto:bookings@example.com' not in body,(mode,'dormant email shown')
    if mode=='email':assert '>Email bookings</a>' in body,(mode,'wrong email button label')
    print('PASS EPK contact mode',mode,'length',len(body))
print('ALL ISOLATED EPK CONTACT TESTS PASSED')
