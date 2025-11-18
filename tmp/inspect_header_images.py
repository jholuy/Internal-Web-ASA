import re
from pathlib import Path
path = Path(r"c:/xampp/htdocs/Artha-Solusi-Aditama-web/src/report/ASA Section/Service Report ASA.php")
data = path.read_text()
for match in re.finditer(r'<img id="header-image"[^>]+>', data):
    snippet = match.group(0)
    print('header-image:', snippet[:120])
    print('---')

for match in re.finditer(r'<img id="header-image-right"[^>]+>', data):
    snippet = match.group(0)
    print('header-image-right:', snippet[:120])
    print('---')
