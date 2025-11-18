import re
from pathlib import Path
path = Path(r"c:/xampp/htdocs/Artha-Solusi-Aditama-web/src/report/ASA Section/Service Report ASA.php")
data = path.read_text()
updated = data.replace('class="logo-left" alt="Header GMS"', 'alt="PT. Artha Solusi Aditama"')
updated = re.sub(r'\s*<img id="header-image-right"[^>]+>\r?\n?', '', updated)
if updated != data:
    path.write_text(updated)
