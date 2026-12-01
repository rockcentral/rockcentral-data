#!/usr/bin/env python3
from pathlib import Path
import sqlite3,re,json,hashlib
R=Path('/home/sites/33b/7/78a0ecb40e')
public=R/'public_html/performers/richard-morton'
private=R/'.comedian-builder/performer-sites/richard-morton'
db=sqlite3.connect(str(private/'data/richard.sqlite'))
db.row_factory=sqlite3.Row
errors=[]
files=list(public.rglob('*'))
legacy=[]
for p in [x for x in files if x.is_file()]+[private/'core.php',private/'epk-core.php']:
 if p.suffix.lower() not in ['.php','.html','.js','.css','.json','.txt'] and p.name!='.htaccess':continue
 try:s=p.read_text(encoding='utf8')
 except UnicodeError:continue
 if '/Richard/' in s or '.comedian-builder/core.php' in s:legacy.append(str(p.relative_to(R)))
 for raw in re.findall(r'(?:src|href)\s*=\s*["\'](/performers/richard-morton/[^"\'?#]+)',s):
  if '<' in raw or '%3C' in raw:continue  # PHP template interpolation, not a literal URL
  target=R/'public_html'/raw.lstrip('/')
  if not target.exists():errors.append('broken internal link: '+str(p.relative_to(public))+' -> '+raw)
for table in ['articles','timeline','archive_items','epk_photos']:
 try:
  rows=db.execute('select * from '+table).fetchall()
 except sqlite3.OperationalError:continue
 for row in rows:
  for key in row.keys():
   val=row[key]
   if isinstance(val,str):
    if '/Richard/' in val:legacy.append(table+':'+key+':'+str(row['id']))
    for asset in re.findall(r'/performers/richard-morton/media/[a-f0-9]{32}\.(?:jpg|png|webp)',val):
     if not (R/'public_html'/asset.lstrip('/')).is_file():errors.append('missing db asset '+asset)
if legacy:errors+=['LEGACY_REFERENCES_FOUND']+legacy
counts={t:db.execute('select count(*) from '+t).fetchone()[0] for t in ['articles','timeline','archive_items']}
db.close()
if counts!={'articles':6,'timeline':26,'archive_items':39}:errors.append('content count mismatch')
assert (private/'core.php').is_file()
assert (public/'index.html').is_file()
report={'site':'richard-morton','source':'/Richard/','target':'/performers/richard-morton/','file_count':sum(p.is_file() for p in files),'media_count':sum(p.is_file() for p in (public/'media').rglob('*')),'db_counts':counts,'old_folder_dependency_hits':len(legacy),'issues':errors[:30],'complete':not errors}
report_path=R/'.comedian-builder/stage/richard-first-client-audit.json'
report_path.write_text(json.dumps(report,indent=2))
print(json.dumps(report,indent=2))
if errors:raise SystemExit('AUDIT_FAILED')
