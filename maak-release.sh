#!/bin/sh
# Maakt de twee bestanden voor een release: theorie-examen-training.zip en update.json.
# Verhoog eerst het versienummer (twee keer) in theorie-examen-training.php en
# beschrijf de wijzigingen in WIJZIGINGEN.md.
set -e
cd "$(dirname "$0")"
python3 - <<'PY'
import datetime, html, json, re, sys

plugin = 'theorie-examen-training/'
main = open(plugin + 'theorie-examen-training.php', encoding='utf-8').read()

def header(name):
    return re.search(r'^ \* ' + name + r':\s*(\S.*)$', main, re.M).group(1).strip()

version = header('Version')
if not re.fullmatch(r'\d+\.\d+\.\d+', version):
    sys.exit(f'Versie {version} is geen geldig nummer, zoals 1.14.0.')
if f"const TET_VERSION = '{version}';" not in main:
    sys.exit('Version en TET_VERSION in theorie-examen-training.php zijn niet gelijk.')

sections = re.findall(r'^## (\S+)\n(.*?)(?=^## |\Z)', open(plugin + 'WIJZIGINGEN.md', encoding='utf-8').read(), re.M | re.S)
if not sections or sections[0][0] != version:
    sys.exit(f'Beschrijf versie {version} bovenaan in WIJZIGINGEN.md.')

changelog = ''
for number, text in sections[:10]:
    items = ''.join(f'<li>{html.escape(item)}</li>' for item in re.findall(r'^- (.+)$', text, re.M))
    changelog += f'<h4>{html.escape(number)}</h4><ul>{items}</ul>'

json.dump({
    'version': version,
    'date': datetime.date.today().isoformat(),
    'requires': header('Requires at least'),
    'requires_php': header('Requires PHP'),
    'tested': header('Tested up to'),
    'changelog': changelog,
}, open('update.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=4)
print(f'Versie {version} klaar. Maak een release met de tag v{version} en voeg beide bestanden toe.')
PY
rm -f theorie-examen-training.zip
zip -rqX theorie-examen-training.zip theorie-examen-training -x '*.DS_Store'
