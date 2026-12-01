#!/usr/bin/env python3
from pathlib import Path
import shutil, sqlite3, re, json, hashlib
ROOT=Path('/home/sites/33b/7/78a0ecb40e')
source=ROOT/'public_html/Richard'
stage=ROOT/'.comedian-builder/stage/performer-richard-morton-first-client'
new=stage/'public-site'
private=stage/'private-site'
if stage.exists():
    raise SystemExit('STAGE_EXISTS: refusing overwrite')
stage.mkdir(parents=True,mode=0o700)
shutil.copytree(source,new)
private.mkdir(mode=0o700)
shutil.copy2(ROOT/'.comedian-builder/core.php',private/'core.php')
shutil.copy2(ROOT/'.comedian-builder/epk-core.php',private/'epk-core.php')
(private/'data').mkdir(mode=0o700)
db=sqlite3.connect(str(ROOT/'.comedian-builder/data/richard.sqlite'))
copy=sqlite3.connect(str(private/'data/richard.sqlite'))
db.backup(copy)
db.close()
for table,columns in {'timeline':['image'],'articles':['body','featured_image'],'archive_items':['image']}.items():
    try:
        names={r[1] for r in copy.execute('PRAGMA table_info('+table+')')}
        for column in columns:
            if column in names: copy.execute('UPDATE '+table+' SET '+column+'=replace('+column+',?,?) WHERE instr('+column+',?)>0',('/Richard/','/performers/richard-morton/','/Richard/'))
    except sqlite3.OperationalError: pass
copy.commit()
integrity=copy.execute('PRAGMA integrity_check').fetchone()[0]
counts={}
for table in ['articles','gigs','timeline','archive_items','epk_photos']:
    try: counts[table]=copy.execute('SELECT count(*) FROM '+table).fetchone()[0]
    except sqlite3.OperationalError: counts[table]='not present'
copy.close()
for p in list(new.rglob('*'))+[private/'core.php',private/'epk-core.php']:
    if not p.is_file() or p.suffix.lower() not in {'.html','.php','.js','.css','.json','.txt','.htaccess'} and p.name!='.htaccess':
        continue
    try: content=p.read_text(encoding='utf-8')
    except UnicodeDecodeError: continue
    content=content.replace('/Richard/','/performers/richard-morton/')
    if p.name.endswith('.php') and p.is_relative_to(new):
        content=re.sub(r"require\s+dirname\(__DIR__,\s*\d+\)\s*\.\s*['\"]/.comedian-builder/core.php['\"];",
          "require '/home/sites/33b/7/78a0ecb40e/.comedian-builder/performer-sites/richard-morton/core.php';",content)
    if p==private/'core.php':
        content=content.replace("dirname(__DIR__) . '/public_html/performers/richard-morton/media'", "dirname(__DIR__,3) . '/public_html/performers/richard-morton/media'")
    p.write_text(content,encoding='utf-8')
# Remove the obsolete password-protected authoring UI from exported site.
shutil.rmtree(new/'studio',ignore_errors=True)
references=[]
for p in [*new.rglob('*'),private/'core.php',private/'epk-core.php']:
    if p.is_file() and p.suffix.lower() in {'.html','.php','.js','.css','.json','.txt'}:
        try: content=p.read_text()
        except (UnicodeError,OSError):continue
        if '/Richard/' in content or '.comedian-builder/core.php' in content:
            references.append(str(p.relative_to(stage)))
report={'source':str(source),'destination':'public_html/performers/richard-morton','integrity':integrity,'counts':counts,'remaining_legacy_references':references,'stage_file_count':sum(x.is_file() for x in new.rglob('*')),'stage_bytes':sum(x.stat().st_size for x in new.rglob('*') if x.is_file())}
(stage/'migration-inventory.json').write_text(json.dumps(report,indent=2))
print(json.dumps(report,indent=2))
if integrity!='ok' or references: raise SystemExit('STAGE_AUDIT_FAILED')
