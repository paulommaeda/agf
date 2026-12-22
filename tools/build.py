#!/usr/bin/env python3
"""Build reproducible installable AGF plugin and managed-theme ZIPs."""
from pathlib import Path
import re, zipfile, hashlib, json, sys
root = Path(__file__).resolve().parents[1]
version = re.search(r'^ \* Version:\s*(\S+)', (root/'agf.php').read_text(), re.M).group(1)
theme_version = re.search(r'^Version:\s*(\S+)', (root/'theme/agf/style.css').read_text(), re.M).group(1)
if version != theme_version:
    sys.exit('Plugin and theme versions must match.')
runtime_version = re.search(r"define\('AGF_VERSION',\s*'([^']+)'\)", (root/'agf.php').read_text()).group(1)
stable_tag = re.search(r'^Stable tag:\s*(\S+)', (root/'readme.txt').read_text(), re.M).group(1)
if runtime_version != version or stable_tag != version:
    sys.exit('Plugin header, AGF_VERSION, theme and stable tag must match.')
out = root/'build'
out.mkdir(exist_ok=True)
def archive(target, files):
    with zipfile.ZipFile(target,'w',zipfile.ZIP_DEFLATED,compresslevel=9) as z:
        for name, data in sorted(files):
            info = zipfile.ZipInfo(name, (2026,1,1,0,0,0))
            info.compress_type = zipfile.ZIP_DEFLATED
            info.external_attr = 0o100644 << 16
            z.writestr(info,data)
theme = [(p.relative_to(root/'theme').as_posix(),p.read_bytes()) for p in (root/'theme/agf').rglob('*') if p.is_file()]
archive(out/'agf-theme.zip',theme)
files=[]
for folder in ['assets','includes','templates','vendor']:
    files += [('agf/'+p.relative_to(root).as_posix(),p.read_bytes()) for p in (root/folder).rglob('*') if p.is_file()]
for name in ['agf.php','readme.txt','README.md','CHANGELOG.md','LICENSE']:
    files.append(('agf/'+name,(root/name).read_bytes()))
files.append(('agf/packages/agf-theme.zip',(out/'agf-theme.zip').read_bytes()))
archive(out/'agf.zip',files)
manifest={'version':version,'files':{p.name:hashlib.sha256(p.read_bytes()).hexdigest() for p in [out/'agf.zip',out/'agf-theme.zip']}}
(out/'checksums.json').write_text(json.dumps(manifest,indent=2)+'\n')
print(json.dumps(manifest,indent=2))
