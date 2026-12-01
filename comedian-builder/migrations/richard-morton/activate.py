#!/usr/bin/env python3
from pathlib import Path
import sqlite3,shutil,json,sys
R=Path('/home/sites/33b/7/78a0ecb40e')
stage=R/'.comedian-builder/stage/performer-richard-morton-first-client'
public=R/'public_html/performers/richard-morton'
private=R/'.comedian-builder/performer-sites/richard-morton'
backup=R/'.comedian-builder/backups/portfolio-20261201/richard-first-client-cutover'
config=R/'.comedian-builder/portfolio/config.local.php'
portfolio=R/'.comedian-builder/portfolio-data/portfolio.sqlite'
if public.exists() or private.exists() or backup.exists():
 raise SystemExit('TARGET_OR_BACKUP_EXISTS, refusing overwrite')
for path in [stage/'public-site/index.html',stage/'public-site/site-data.php',stage/'private-site/core.php',stage/'private-site/data/richard.sqlite']:
 if not path.is_file(): raise SystemExit('MISSING_STAGE_FILE: '+str(path))
db=sqlite3.connect(str(stage/'private-site/data/richard.sqlite'))
if db.execute('pragma integrity_check').fetchone()[0]!='ok':raise SystemExit('STAGE_DATABASE_INTEGRITY_FAILED')
for table,wanted in {'articles':6,'timeline':26,'archive_items':39}.items():
 if db.execute('select count(*) from '+table).fetchone()[0]!=wanted:raise SystemExit('COUNT_MISMATCH '+table)
db.close()
oldcore=str(R/'.comedian-builder/core.php')
newcore=str(private/'core.php')
contents=config.read_text()
if contents.count(oldcore)!=1:raise SystemExit('CONFIG_SOURCE_NOT_UNIQUE')
backup.mkdir(parents=True,mode=0o700)
shutil.copy2(config,backup/'config.local.php')
shutil.copy2(R/'.comedian-builder/portfolio/app.php',backup/'app.php')
shutil.copy2(R/'.comedian-builder/portfolio/richard.php',backup/'richard.php')
shutil.copy2(R/'.comedian-builder/portfolio/site-features.php',backup/'site-features.php')
with sqlite3.connect(str(portfolio)) as source,sqlite3.connect(str(backup/'portfolio.sqlite')) as target:source.backup(target)
(R/'public_html/performers').mkdir(mode=0o755,exist_ok=True)
(R/'.comedian-builder/performer-sites').mkdir(mode=0o700,exist_ok=True)
shutil.move(str(stage/'private-site'),str(private))
shutil.move(str(stage/'public-site'),str(public))
# Preserve the existing public configuration and only swap Richard's private content adapter path.
config.write_text(contents.replace(oldcore,newcore))
config.chmod(0o600)
for name in ['app.php','richard.php','site-features.php']:
 staged=R/'.comedian-builder/stage'/name
 if not staged.is_file():raise SystemExit('MISSING_DEPLOY_FILE '+name)
 shutil.copy2(staged,R/'.comedian-builder/portfolio'/name)
# Preserve all currently visible homepage sections when starting with a new portfolio layout.
oldHome={'hero':True,'video':True,'news':True,'about':True,'testimonials':True,'timeline':True,'gigs':False,'contact':True}
with sqlite3.connect(str(portfolio)) as db:
 db.execute('UPDATE site_feature_settings SET homepage_draft=?,homepage_published=?,updated_at=CURRENT_TIMESTAMP WHERE site_id=?',
 (json.dumps(oldHome),json.dumps(oldHome),'6f7b14de-1b85-495d-8092-607a2442d901'))
 db.commit()
print('PERFORMER_SITE_STAGED_TO_PUBLIC_AND_NEW_DB_ACTIVATED')
print('PUBLIC',public)
print('PRIVATE',private)
print('BACKUP',backup)
