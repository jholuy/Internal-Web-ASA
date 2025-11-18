<?php
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../includes/auth.php';
$csrfToken = $_SESSION['csrf'] ?? '';
$userName = $user['full_name'] ?? $_SESSION['full_name'] ?? 'Pengguna';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
    <title>Schedule On/Off Chiller & Pump SBI Plant203 ASA</title>
</head>
<body>
<style type="text/css">
  @page {
    size: A4 landscape;
    margin: 10mm;
  }

  body {
    margin: 0;
    font-family: Arial, sans-serif;
    color: #000;
    background: #e0e0e0;
  }

  .pdf-page {
    width: 297mm;
    min-height: 190mm;
    height: auto;
    background: #fff;
    margin: 2mm auto;
    padding: 1mm 5mm 3mm;
    box-sizing: border-box;
    box-shadow: 0 0 8px rgba(0, 0, 0, 0.1);
    border: 1px solid #c5c5c5;
    overflow: visible;
  }

  body.pdf-exporting {
    background: #fff;
  }

  body.pdf-exporting .pdf-page {
    box-shadow: none !important;
    border: none !important;
    margin: 0 auto !important;
    width: 297mm !important;
    min-width: 297mm !important;
    padding: 0mm 4mm 2mm !important;
  }

  .header-container {
    text-align: center;
    margin-bottom: 5px;
    margin-top: 0;
    width: 100%;
  }

  .header-logo {
    width: 800px;
    height: 150px;
    object-fit: contain;
    margin: 0 auto;
    display: block;
  }

  body.pdf-exporting .tg {
    width: 100% !important;
    table-layout: fixed !important;
    border-collapse: collapse !important;
  }

  body.pdf-exporting .tg td,
  body.pdf-exporting .tg th {
    font-size: 10px !important;
    padding: 4px 3px !important;
    display: table-cell !important;
    border: 1px solid #1b2f8a !important;
    vertical-align: middle !important;
    line-height: 1.2 !important;
    height: auto !important;
    min-height: 20px !important;
  }

  body.pdf-exporting .tg .tg-title {
    font-size: 18px !important;
    padding: 8px 6px !important;
  }

  body.pdf-exporting .tg input[type="text"] {
    font-size: 10px !important;
    width: 100% !important;
    height: auto !important;
    min-height: 18px !important;
    line-height: 1.2 !important;
  }

  body.pdf-exporting .tg col {
    display: table-column !important;
  }

  .tg {
    border-collapse: collapse;
    border-spacing: 0;
    width: 100%;
    table-layout: fixed;
    margin: 0 auto;
    font-size: 11px;
  }

  .tg td,
  .tg th {
    border: 1px solid #1b2f8a;
    font-family: Arial, sans-serif;
    font-size: 11px;
    padding: 4px 3px;
    vertical-align: middle;
    overflow: hidden;
    line-height: 1.2;
    min-height: 20px;
    height: auto;
  }

  .tg .tg-number {
    text-align: center !important;
    font-weight: bold;
  }

  .tg .tg-checkbox {
    text-align: center !important;
    vertical-align: middle !important;
  }

  .tg input[type="checkbox"] {
    width: 16px;
    height: 16px;
    margin: 0 auto;
    display: block;
    transform: scale(1.3);
  }

  .tg .tg-gap-line {
    border: none !important;
    padding: 6px 0 12px;
  }

  .tg .tg-title {
    background-color: #1b2f8a;
    color: #ffffff;
    font-weight: bold;
    font-size: 18px;
    text-transform: uppercase;
    text-align: center;
    letter-spacing: 0.6px;
    padding: 8px 6px;
    border-bottom: none;
  }

  .tg .tg-title,
  .tg .tg-meta,
  .tg .tg-subtitle {
    border-top: 2px solid #1b2f8a;
  }

  .tg .tg-label {
    font-weight: bold;
  }

  .tg .tg-meta {
    background-color: #e8ecff;
    font-weight: bold;
    padding: 6px 4px !important;
  }

  .tg .tg-subtitle {
    background-color: #e8ecff;
    font-weight: bold;
    text-align: center;
  }

  .tg input[type="text"] {
    background: transparent;
    border: none;
    width: 100%;
    text-align: center;
    font-size: 11px;
    padding: 3px 2px;
    line-height: 1.2;
    min-height: 18px;
    display: inline-block;
    box-sizing: border-box;
    pointer-events: auto;
    height: auto;
  }

  .tg .tg-note {
    padding: 10px 12px;
    border: 1px solid #1b2f8a;
  }

  .tg .note-title {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
    font-size: 12px;
  }

  .tg textarea {
    width: 100%;
    border: none;
    resize: none;
    background: transparent;
    font-size: 11px;
    font-family: Arial, sans-serif;
    line-height: 1.3;
    min-height: 60px;
    padding: 4px;
    box-sizing: border-box;
  }

  .doc-number {
    text-align: right;
    margin-top: 10px;
    font-family: Arial, sans-serif;
    font-size: 11px;
    font-weight: bold;
    color: #333;
  }

  .loading {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
  }

  .loading.show {
    display: flex;
  }

  .spinner {
    width: 50px;
    height: 50px;
    border: 5px solid #f3f3f3;
    border-top: 5px solid #3498db;
    border-radius: 50%;
    animation: spin 1s linear infinite;
  }

  @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }

  .main-button {
    background: #1b2f8a;
    color: white;
    border: none;
    padding: 12px 24px;
    font-size: 14px;
    cursor: pointer;
    border-radius: 4px;
    margin: 8px;
    min-width: 140px;
    transition: background 0.3s ease;
  }

  .main-button:hover {
    background: #152a7a;
  }

  .main-button:active {
    background: #0f1f5a;
  }

  @media (max-width: 768px) {
    body:not(.pdf-exporting) {
      background: #fff;
      padding: 0;
    }

    body:not(.pdf-exporting) .pdf-page {
      width: 100%;
      min-height: 100vh;
      height: auto;
      margin: 0;
      padding: 10px;
      box-shadow: none;
      border: none;
    }

    body:not(.pdf-exporting) .header-container {
      margin-bottom: 8px;
    }

    body:not(.pdf-exporting) .header-logo {
      width: 100%;
      max-width: 800px;
      height: auto;
      max-height: 150px;
    }

    body:not(.pdf-exporting) .tg {
      width: 100% !important;
      display: table;
      font-size: 10px;
    }

    body:not(.pdf-exporting) .tg .tg-title {
      font-size: 14px;
      padding: 10px 8px;
    }

    body:not(.pdf-exporting) .tg td, 
    body:not(.pdf-exporting) .tg th {
      font-size: 9px;
      padding: 5px 3px;
      min-width: 50px;
    }

    body:not(.pdf-exporting) .tg input[type="text"] {
      width: 100%;
      font-size: 9px;
      padding: 4px;
      box-sizing: border-box;
    }

    body:not(.pdf-exporting) .tg textarea {
      width: 100%;
      font-size: 10px;
      padding: 8px;
      box-sizing: border-box;
      min-height: 80px;
    }

    body:not(.pdf-exporting) .table-wrapper {
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    body:not(.pdf-exporting) .main-button {
      padding: 10px 18px;
      font-size: 13px;
      min-width: 120px;
      margin: 5px;
    }
  }

  @media (min-width: 769px) and (max-width: 1024px) {
    .pdf-page {
      width: 100%;
      margin: 0;
      padding: 15px;
    }

    .header-logo {
      width: 100%;
      max-width: 800px;
      height: auto;
      max-height: 150px;
    }

    .tg {
      width: 100% !important;
    }

    .tg td, .tg th {
      font-size: 10px;
      padding: 5px 3px;
    }

    .tg .tg-title {
      font-size: 16px !important;
    }
  }

  @media (min-width: 1025px) {
    .tg {
      width: 100% !important;
    }
    .tg tr {
      display: table-row;
    }
    .tg td, .tg th {
      display: table-cell;
      font-size: 11px;
      padding: 4px 3px;
    }
  }
</style>

<form id="ahuForm" method="post" onsubmit="return false;">
<div class="pdf-page">
  <div class="header-container">
    <img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAA+gAAADICAIAAAD0hVwYAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAEuWlUWHRYTUw6Y29tLmFkb2JlLnhtcAAAAAAAPD94cGFja2V0IGJlZ2luPSfvu78nIGlkPSdXNU0wTXBDZWhpSHpyZVN6TlRjemtjOWQnPz4KPHg6eG1wbWV0YSB4bWxuczp4PSdhZG9iZTpuczptZXRhLyc+CjxyZGY6UkRGIHhtbG5zOnJkZj0naHR0cDovL3d3dy53My5vcmcvMTk5OS8wMi8yMi1yZGYtc3ludGF4LW5zIyc+CgogPHJkZjpEZXNjcmlwdGlvbiByZGY6YWJvdXQ9JycKICB4bWxuczpBdHRyaWI9J2h0dHA6Ly9ucy5hdHRyaWJ1dGlvbi5jb20vYWRzLzEuMC8nPgogIDxBdHRyaWI6QWRzPgogICA8cmRmOlNlcT4KICAgIDxyZGY6bGkgcmRmOnBhcnNlVHlwZT0nUmVzb3VyY2UnPgogICAgIDxBdHRyaWI6Q3JlYXRlZD4yMDI1LTEwLTEzPC9BdHRyaWI6Q3JlYXRlZD4KICAgICA8QXR0cmliOkV4dElkPmM4NmNkNWEyLTc2MDItNGZlMS1hZjIwLWNiZjYxNTI4MDZhZTwvQXR0cmliOkV4dElkPgogICAgIDxBdHRyaWI6RmJJZD41MjUyNjU5MTQxNzk1ODA8L0F0dHJpYjpGYklkPgogICAgIDxBdHRyaWI6VG91Y2hUeXBlPjI8L0F0dHJpYjpUb3VjaFR5cGU+CiAgICA8L3JkZjpsaT4KICAgPC9yZGY6U2VxPgogIDwvQXR0cmliOkFkcz4KIDwvcmRmOkRlc2NyaXB0aW9uPgoKIDxyZGY6RGVzY3JpcHRpb24gcmRmOmFib3V0PScnCiAgeG1sbnM6ZGM9J2h0dHA6Ly9wdXJsLm9yZy9kYy9lbGVtZW50cy8xLjEvJz4KICA8ZGM6dGl0bGU+CiAgIDxyZGY6QWx0PgogICAgPHJkZjpsaSB4bWw6bGFuZz0neC1kZWZhdWx0Jz5LT1AgU1VSQVQgQVNBIC0gMTwvcmRmOmxpPgogICA8L3JkZjpBbHQ+CiAgPC9kYzp0aXRsZT4KIDwvcmRmOkRlc2NyaXB0aW9uPgoKIDxyZGY6RGVzY3JpcHRpb24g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" alt="PT. ARTHA SOLUSI ADITAMA" class="header-logo">
  </div>

  <div class="table-wrapper">
    <table class="tg">
      <colgroup>
        <col style="width: 4%">
        <col style="width: 6%">
        <col style="width: 20%">
        <col style="width: 7%">
        <col style="width: 7%">
        <col style="width: 7%">
        <col style="width: 7%">
        <col style="width: 7%">
        <col style="width: 7%">
        <col style="width: 7%">
        <col style="width: 7%">
        <col style="width: 7%">
        <col style="width: 7%">
        <col style="width: 7%">
        <col style="width: 7%">
      </colgroup>
      <tbody>
        <tr>
          <td class="tg-title" colspan="15">Schedule On/Off Chiller &amp; Pump</td>
        </tr>
        <tr>
          <td class="tg-gap-line" colspan="15"></td>
        </tr>
        <tr>
          <td class="tg-b0xd" colspan="2">NO. &amp; Check</td>
          <td class="tg-lcf4"><span style="font-weight:bold">Equipment</span></td>
          <td class="tg-b0xd"><input type="text" name="time_header[1]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[2]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[3]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[4]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[5]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[6]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[7]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[8]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[9]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[10]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[11]" ></td>
          <td class="tg-b0xd"><input type="text" name="time_header[12]" ></td>
        </tr>
        <tr>
          <td class="tg-number">1</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[1]"></td>
          <td class="tg-0pky">CHILLER 1</td>
          <td><input type="text" name="chiller1[1]"></td>
          <td><input type="text" name="chiller1[2]"></td>
          <td><input type="text" name="chiller1[3]"></td>
          <td><input type="text" name="chiller1[4]"></td>
          <td><input type="text" name="chiller1[5]"></td>
          <td><input type="text" name="chiller1[6]"></td>
          <td><input type="text" name="chiller1[7]"></td>
          <td><input type="text" name="chiller1[8]"></td>
          <td><input type="text" name="chiller1[9]"></td>
          <td><input type="text" name="chiller1[10]"></td>
          <td><input type="text" name="chiller1[11]"></td>
          <td><input type="text" name="chiller1[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">2</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[2]"></td>
          <td class="tg-0pky">CHILLER 2</td>
          <td><input type="text" name="chiller2[1]"></td>
          <td><input type="text" name="chiller2[2]"></td>
          <td><input type="text" name="chiller2[3]"></td>
          <td><input type="text" name="chiller2[4]"></td>
          <td><input type="text" name="chiller2[5]"></td>
          <td><input type="text" name="chiller2[6]"></td>
          <td><input type="text" name="chiller2[7]"></td>
          <td><input type="text" name="chiller2[8]"></td>
          <td><input type="text" name="chiller2[9]"></td>
          <td><input type="text" name="chiller2[10]"></td>
          <td><input type="text" name="chiller2[11]"></td>
          <td><input type="text" name="chiller2[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">3</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[3]"></td>
          <td class="tg-0pky">CHILLER 3</td>
          <td><input type="text" name="chiller3[1]"></td>
          <td><input type="text" name="chiller3[2]"></td>
          <td><input type="text" name="chiller3[3]"></td>
          <td><input type="text" name="chiller3[4]"></td>
          <td><input type="text" name="chiller3[5]"></td>
          <td><input type="text" name="chiller3[6]"></td>
          <td><input type="text" name="chiller3[7]"></td>
          <td><input type="text" name="chiller3[8]"></td>
          <td><input type="text" name="chiller3[9]"></td>
          <td><input type="text" name="chiller3[10]"></td>
          <td><input type="text" name="chiller3[11]"></td>
          <td><input type="text" name="chiller3[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">4</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[4]"></td>
          <td class="tg-0pky">CHILLER 4</td>
          <td><input type="text" name="chiller4[1]"></td>
          <td><input type="text" name="chiller4[2]"></td>
          <td><input type="text" name="chiller4[3]"></td>
          <td><input type="text" name="chiller4[4]"></td>
          <td><input type="text" name="chiller4[5]"></td>
          <td><input type="text" name="chiller4[6]"></td>
          <td><input type="text" name="chiller4[7]"></td>
          <td><input type="text" name="chiller4[8]"></td>
          <td><input type="text" name="chiller4[9]"></td>
          <td><input type="text" name="chiller4[10]"></td>
          <td><input type="text" name="chiller4[11]"></td>
          <td><input type="text" name="chiller4[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">5</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[5]"></td>
          <td class="tg-0pky">CHILLER 5</td>
          <td><input type="text" name="chiller5[1]"></td>
          <td><input type="text" name="chiller5[2]"></td>
          <td><input type="text" name="chiller5[3]"></td>
          <td><input type="text" name="chiller5[4]"></td>
          <td><input type="text" name="chiller5[5]"></td>
          <td><input type="text" name="chiller5[6]"></td>
          <td><input type="text" name="chiller5[7]"></td>
          <td><input type="text" name="chiller5[8]"></td>
          <td><input type="text" name="chiller5[9]"></td>
          <td><input type="text" name="chiller5[10]"></td>
          <td><input type="text" name="chiller5[11]"></td>
          <td><input type="text" name="chiller5[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">6</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[6]"></td>
          <td class="tg-0pky">CHILLER 6</td>
          <td><input type="text" name="chiller6[1]"></td>
          <td><input type="text" name="chiller6[2]"></td>
          <td><input type="text" name="chiller6[3]"></td>
          <td><input type="text" name="chiller6[4]"></td>
          <td><input type="text" name="chiller6[5]"></td>
          <td><input type="text" name="chiller6[6]"></td>
          <td><input type="text" name="chiller6[7]"></td>
          <td><input type="text" name="chiller6[8]"></td>
          <td><input type="text" name="chiller6[9]"></td>
          <td><input type="text" name="chiller6[10]"></td>
          <td><input type="text" name="chiller6[11]"></td>
          <td><input type="text" name="chiller6[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">7</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[7]"></td>
          <td class="tg-0pky">CHILLER 7</td>
          <td><input type="text" name="chiller7[1]"></td>
          <td><input type="text" name="chiller7[2]"></td>
          <td><input type="text" name="chiller7[3]"></td>
          <td><input type="text" name="chiller7[4]"></td>
          <td><input type="text" name="chiller7[5]"></td>
          <td><input type="text" name="chiller7[6]"></td>
          <td><input type="text" name="chiller7[7]"></td>
          <td><input type="text" name="chiller7[8]"></td>
          <td><input type="text" name="chiller7[9]"></td>
          <td><input type="text" name="chiller7[10]"></td>
          <td><input type="text" name="chiller7[11]"></td>
          <td><input type="text" name="chiller7[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">8</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[8]"></td>
          <td class="tg-0pky">CHILLER 8</td>
          <td><input type="text" name="chiller8[1]"></td>
          <td><input type="text" name="chiller8[2]"></td>
          <td><input type="text" name="chiller8[3]"></td>
          <td><input type="text" name="chiller8[4]"></td>
          <td><input type="text" name="chiller8[5]"></td>
          <td><input type="text" name="chiller8[6]"></td>
          <td><input type="text" name="chiller8[7]"></td>
          <td><input type="text" name="chiller8[8]"></td>
          <td><input type="text" name="chiller8[9]"></td>
          <td><input type="text" name="chiller8[10]"></td>
          <td><input type="text" name="chiller8[11]"></td>
          <td><input type="text" name="chiller8[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">9</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[9]"></td>
          <td class="tg-0pky">PUMP CHILLER 1 - 1</td>
          <td><input type="text" name="pump1[1]"></td>
          <td><input type="text" name="pump1[2]"></td>
          <td><input type="text" name="pump1[3]"></td>
          <td><input type="text" name="pump1[4]"></td>
          <td><input type="text" name="pump1[5]"></td>
          <td><input type="text" name="pump1[6]"></td>
          <td><input type="text" name="pump1[7]"></td>
          <td><input type="text" name="pump1[8]"></td>
          <td><input type="text" name="pump1[9]"></td>
          <td><input type="text" name="pump1[10]"></td>
          <td><input type="text" name="pump1[11]"></td>
          <td><input type="text" name="pump1[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">10</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[10]"></td>
          <td class="tg-0pky">PUMP CHILLER 1 - 2</td>
          <td><input type="text" name="pump2[1]"></td>
          <td><input type="text" name="pump2[2]"></td>
          <td><input type="text" name="pump2[3]"></td>
          <td><input type="text" name="pump2[4]"></td>
          <td><input type="text" name="pump2[5]"></td>
          <td><input type="text" name="pump2[6]"></td>
          <td><input type="text" name="pump2[7]"></td>
          <td><input type="text" name="pump2[8]"></td>
          <td><input type="text" name="pump2[9]"></td>
          <td><input type="text" name="pump2[10]"></td>
          <td><input type="text" name="pump2[11]"></td>
          <td><input type="text" name="pump2[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">11</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[11]"></td>
          <td class="tg-0pky">PUMP CHILLER 2 - 1</td>
          <td><input type="text" name="pump3[1]"></td>
          <td><input type="text" name="pump3[2]"></td>
          <td><input type="text" name="pump3[3]"></td>
          <td><input type="text" name="pump3[4]"></td>
          <td><input type="text" name="pump3[5]"></td>
          <td><input type="text" name="pump3[6]"></td>
          <td><input type="text" name="pump3[7]"></td>
          <td><input type="text" name="pump3[8]"></td>
          <td><input type="text" name="pump3[9]"></td>
          <td><input type="text" name="pump3[10]"></td>
          <td><input type="text" name="pump3[11]"></td>
          <td><input type="text" name="pump3[12]"></td>
        </tr>
        <tr>
          <td class="tg-number">12</td>
          <td class="tg-checkbox"><input type="checkbox" name="check[12]"></td>
          <td class="tg-0pky">PUMP CHILLER 2 - 2</td>
          <td><input type="text" name="pump4[1]"></td>
          <td><input type="text" name="pump4[2]"></td>
          <td><input type="text" name="pump4[3]"></td>
          <td><input type="text" name="pump4[4]"></td>
          <td><input type="text" name="pump4[5]"></td>
          <td><input type="text" name="pump4[6]"></td>
          <td><input type="text" name="pump4[7]"></td>
          <td><input type="text" name="pump4[8]"></td>
          <td><input type="text" name="pump4[9]"></td>
          <td><input type="text" name="pump4[10]"></td>
          <td><input type="text" name="pump4[11]"></td>
          <td><input type="text" name="pump4[12]"></td>
        </tr>
        <tr>
          <td class="tg-note" colspan="15">
            <span class="note-title">Note & Remarks Change Unit:</span>
            <textarea name="note" rows="4"></textarea>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
  <div class="doc-number">Doc No. : 005-MPMR-SBI-24</div>
</div>

<div id="sigPadModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); align-items:center; justify-content:center; z-index:2000;">
  <div style="background:#fff; padding:15px; border-radius:6px; width:450px; box-shadow:0 8px 24px rgba(0,0,0,.3);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
      <div style="font-weight:600; font-size:16px;">Tanda Tangan</div>
      <button onclick="closeSigPad()" style="background:#eee; border:none; padding:8px 12px; cursor:pointer; border-radius:4px;">Tutup</button>
    </div>
    <canvas id="sigCanvas" width="420" height="180" style="border:1px solid #ddd; width:100%; height:auto; background:#fff; touch-action: none;"></canvas>
    <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:12px;">
      <button class="action-button" onclick="clearCanvas()" style="background:#f44336; color:white; border:none; padding:8px 16px; border-radius:4px; cursor:pointer;">Clear</button>
      <button class="action-button" onclick="saveCanvas()" style="background:#1b2f8a; color:white; border:none; padding:8px 16px; border-radius:4px; cursor:pointer;">Simpan</button>
    </div>
  </div>
</div>

<div id="loadingIndicator" class="loading">
  <div class="spinner"></div>
</div>

<div style="text-align:center; margin:25px;" class="main-actions">
  <button type="button" class="main-button" onclick="window.location.href='/Artha-Solusi-Aditama-web/dashboard.php?page=report'">Kembali ke Dashboard</button>
  <button type="button" class="main-button" onclick="previewPDF()">Preview PDF</button>
  <button type="button" class="main-button" onclick="downloadPDF()">Download PDF</button>
  <button type="button" class="main-button" onclick="submitReport()">Submit</button>
</div>

<div id="successModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
  <div style="background: white; border-radius: 8px; padding: 24px; max-width: 400px; width: 90%; margin: 0 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
    <div style="display: flex; align-items: center; margin-bottom: 16px;">
      <div style="flex-shrink: 0;">
        <svg style="height: 24px; width: 24px; color: #10b981;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
        </svg>
      </div>
      <div style="margin-left: 12px;">
        <h3 style="font-size: 18px; font-weight: 500; color: #111827;">Success!</h3>
      </div>
    </div>
    <div style="margin-top: 8px;">
      <p style="font-size: 14px; color: #6b7280;" id="successMessage">Report submitted successfully!</p>
    </div>
    <div style="margin-top: 16px; display: flex; justify-content: flex-end;">
      <button type="button" onclick="closeSuccessModal()" style="padding: 8px 16px; background: #2563eb; color: white; border-radius: 6px; border: none; cursor: pointer; font-size: 14px;">OK</button>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
let isDrawing = false;
let lastX = 0;
let lastY = 0;

function initSignatureCanvas() {
  const canvas = document.getElementById('sigCanvas');
  const ctx = canvas.getContext('2d');
  
  ctx.strokeStyle = '#000';
  ctx.lineWidth = 2;
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';
  
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, canvas.width, canvas.height);
  
  canvas.addEventListener('mousedown', startDrawing);
  canvas.addEventListener('mousemove', draw);
  canvas.addEventListener('mouseup', stopDrawing);
  canvas.addEventListener('mouseout', stopDrawing);
  
  canvas.addEventListener('touchstart', handleTouchStart);
  canvas.addEventListener('touchmove', handleTouchMove);
  canvas.addEventListener('touchend', stopDrawing);
}

function handleTouchStart(e) {
  e.preventDefault();
  const touch = e.touches[0];
  const mouseEvent = new MouseEvent('mousedown', {
    clientX: touch.clientX,
    clientY: touch.clientY
  });
  document.getElementById('sigCanvas').dispatchEvent(mouseEvent);
}

function handleTouchMove(e) {
  e.preventDefault();
  const touch = e.touches[0];
  const mouseEvent = new MouseEvent('mousemove', {
    clientX: touch.clientX,
    clientY: touch.clientY
  });
  document.getElementById('sigCanvas').dispatchEvent(mouseEvent);
}

function startDrawing(e) {
  isDrawing = true;
  const canvas = e.target;
  const rect = canvas.getBoundingClientRect();
  lastX = e.clientX - rect.left;
  lastY = e.clientY - rect.top;
}

function draw(e) {
  if (!isDrawing) return;
  
  const canvas = e.target;
  const ctx = canvas.getContext('2d');
  const rect = canvas.getBoundingClientRect();
  const currentX = e.clientX - rect.left;
  const currentY = e.clientY - rect.top;
  
  ctx.beginPath();
  ctx.moveTo(lastX, lastY);
  ctx.lineTo(currentX, currentY);
  ctx.stroke();
  
  lastX = currentX;
  lastY = currentY;
}

function stopDrawing() {
  isDrawing = false;
}

function clearCanvas() {
  const canvas = document.getElementById('sigCanvas');
  const ctx = canvas.getContext('2d');
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, canvas.width, canvas.height);
}

function saveCanvas() {
  closeSigPad();
}

function openSigPad() {
  document.getElementById('sigPadModal').style.display = 'flex';
  initSignatureCanvas();
}

function closeSigPad() {
  document.getElementById('sigPadModal').style.display = 'none';
}

function applySignaturesToDocument() {
}

function addCanvasToPdf(pdf, canvas) {
  const imgData = canvas.toDataURL('image/png');
  const pageWidth = pdf.internal.pageSize.getWidth();
  const pageHeight = pdf.internal.pageSize.getHeight();
  const marginX = 8;
  const marginY = 10;
  const usableWidth = pageWidth - marginX * 2;
  const usableHeight = pageHeight - marginY * 2;
  const scale = Math.min(usableWidth / canvas.width, usableHeight / canvas.height);
  const imgWidth = canvas.width * scale;
  const imgHeight = canvas.height * scale;
  const offsetX = marginX + (usableWidth - imgWidth) / 2;
  const offsetY = marginY + (usableHeight - imgHeight) / 2;

  pdf.addImage(imgData, 'PNG', offsetX, offsetY, imgWidth, imgHeight);
}

function prepareForExport() {
  if (!window.__prepareForExportInProgress) window.__prepareForExportInProgress = false;
  if (window.__prepareForExportInProgress) {
    console.warn('prepareForExport: re-entrant call detected, skipping');
    return;
  }
  window.__prepareForExportInProgress = true;
  try {
    console.log('prepareForExport: Starting PDF preparation');
    document.body.classList.add('pdf-exporting');
    applySignaturesToDocument();

    const inputs = document.querySelectorAll('input[type="text"], input[type="number"], select, textarea');
    inputs.forEach(input => {
      const span = document.createElement('span');
      if (input.tagName === 'SELECT') {
        span.textContent = input.options[input.selectedIndex]?.text || '';
      } else {
        span.textContent = input.value || (input.getAttribute('placeholder') || '');
      }
      
      const computedStyle = window.getComputedStyle(input);
      span.style.cssText = `
        display: inline-block;
        width: ${computedStyle.width};
        height: ${computedStyle.height};
        min-height: ${computedStyle.minHeight};
        padding: ${computedStyle.padding};
        margin: ${computedStyle.margin};
        border: ${computedStyle.border};
        text-align: ${computedStyle.textAlign};
        font-size: ${computedStyle.fontSize};
        font-family: ${computedStyle.fontFamily};
        line-height: ${computedStyle.lineHeight};
        vertical-align: middle;
        box-sizing: border-box;
        overflow: hidden;
        white-space: nowrap;
        background: transparent;
      `;
      
      input.parentNode.replaceChild(span, input);
    });

    const checkboxes = document.querySelectorAll('input[type="checkbox"]');
    checkboxes.forEach(checkbox => {
      const span = document.createElement('span');
      span.textContent = checkbox.checked ? '✓' : '';
      span.style.cssText = `
        display: block;
        width: 100%;
        text-align: center;
        font-weight: bold;
        font-size: 14px;
        line-height: 1;
        vertical-align: middle;
      `;
      checkbox.parentNode.replaceChild(span, checkbox);
    });

    const buttons = document.querySelectorAll('button, input[type="button"], input[type="submit"]');
    buttons.forEach(btn => {
      btn.style.display = 'none';
      btn.setAttribute('data-hidden-for-pdf', 'true');
    });

    const mainActions = document.querySelector('.main-actions');
    if (mainActions) {
      mainActions.style.display = 'none';
      mainActions.setAttribute('data-hidden-for-pdf', 'true');
    }

    const tables = document.querySelectorAll('.tg');
    tables.forEach(table => {
      table.style.width = '100%';
      table.style.tableLayout = 'fixed';
    });

    const style = document.createElement('style');
    style.id = 'pdf-hide-style';
    style.textContent = `
      .main-actions {
        display: none !important;
      }
      button:not(.main-button):not(.upload-button), 
      input[type="button"]:not(.main-button):not(.upload-button), 
      input[type="submit"]:not(.main-button) {
        display: none !important;
      }
      input[type="file"] {
        display: none !important;
      }
      canvas {
        display: none !important;
      }
      .action-button, .upload-button {
        display: none !important;
      }
      .tg {
        table-layout: fixed !important;
        border-collapse: collapse !important;
      }
      .tg td, .tg th {
        border: 1px solid #1b2f8a !important;
        padding: 4px 3px !important;
        vertical-align: middle !important;
        height: auto !important;
        min-height: 20px !important;
        font-size: 11px !important;
        line-height: 1.2 !important;
      }
      .tg .tg-number, .tg .tg-checkbox {
        text-align: center !important;
        vertical-align: middle !important;
      }
    `;
    document.head.appendChild(style);
    console.log('prepareForExport: Injected global CSS for PDF export');
  } catch (error) {
    console.error('prepareForExport error:', error);
  } finally {
    window.__prepareForExportInProgress = false;
  }
}

function restoreAfterExport() {
  try {
    document.body.classList.remove('pdf-exporting');
    const injectedStyle = document.getElementById('pdf-hide-style');
    if (injectedStyle) {
      injectedStyle.remove();
      console.log('restoreAfterExport: Injected CSS removed');
    }

    window.location.reload();
    
    console.log('restoreAfterExport: Page reloaded to restore form elements');
  } catch (error) {
    console.error('restoreAfterExport error:', error);
  }
}

async function downloadPDF() {
  const element = document.querySelector('.pdf-page');
  if (!element) {
    alert('Error: Document container not found');
    return;
  }

  const loading = document.getElementById('loadingIndicator');
  if (loading) loading.classList.add('show');

  try {
    prepareForExport();

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('l', 'mm', 'a4');

    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      logging: false,
      backgroundColor: '#ffffff'
    });

    addCanvasToPdf(pdf, canvas);
    pdf.save('Schedule_On_Off_Chiller_&_Pump.pdf');
  } catch (error) {
    console.error('downloadPDF error:', error);
    alert('Error generating PDF: ' + error.message);
  } finally {
    restoreAfterExport();
    if (loading) loading.classList.remove('show');
  }
}

async function submitReport() {
  const element = document.querySelector('.pdf-page');
  if (!element) {
    alert('Error: Document container not found');
    return;
  }

  const loading = document.getElementById('loadingIndicator');
  if (loading) loading.classList.add('show');

  try {
    prepareForExport();

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('l', 'mm', 'a4');

    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      logging: false,
      backgroundColor: '#ffffff'
    });

    addCanvasToPdf(pdf, canvas);
    const blob = pdf.output('blob');
    
    const formData = new FormData();
    formData.append('title', 'Schedule On/Off Chiller & Pump');
    formData.append('pdf', blob, 'Schedule-On-Off-Chiller-&-Pump.pdf');
    
    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
    if (tokenMeta) {
      formData.append('csrf', tokenMeta.getAttribute('content'));
    }
    
    const response = await fetch('/Artha-Solusi-Aditama-web/src/action/save_report.php', {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: formData
    });
    
    if (!response.ok) {
      throw new Error('Failed to submit report');
    }
    
    const contentType = response.headers.get('content-type') || '';
    if (!contentType.includes('application/json')) {
      const text = await response.text();
      console.error('Unexpected response:', text);
      throw new Error('Server returned non-JSON response');
    }
    
    const result = await response.json();
    if (!result.success) {
      throw new Error(result.message || 'Server failed to save report');
    }
    
    showSuccessModal('Report submitted successfully!');
    setTimeout(() => {
      window.location.href = '/Artha-Solusi-Aditama-web/dashboard.php?page=report&tab=download';
    }, 2000);
  } catch (error) {
    console.error('submitReport error:', error);
    alert('Error submitting report: ' + error.message);
  } finally {
    restoreAfterExport();
    if (loading) loading.classList.remove('show');
  }
}

async function previewPDF() {
  const element = document.querySelector('.pdf-page');
  if (!element) {
    alert('Error: Document container not found');
    return;
  }

  const loading = document.getElementById('loadingIndicator');
  if (loading) loading.classList.add('show');

  try {
    prepareForExport();

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('l', 'mm', 'a4');
    const previewWindow = window.open('', '_blank');

    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      logging: false,
      backgroundColor: '#ffffff'
    });

    addCanvasToPdf(pdf, canvas);
    const pdfUrl = pdf.output('bloburl');
    if (previewWindow) {
      previewWindow.location = pdfUrl;
    } else {
      window.open(pdfUrl, '_blank');
    }
  } catch (error) {
    console.error('previewPDF error:', error);
    alert('Error previewing PDF: ' + error.message);
  } finally {
    restoreAfterExport();
    if (loading) loading.classList.remove('show');
  }
}

function showSuccessModal(message) {
  document.getElementById('successMessage').textContent = message;
  document.getElementById('successModal').style.display = 'flex';
}

function closeSuccessModal() {
  document.getElementById('successModal').style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function() {
  console.log('Schedule On/Off Chiller & Pump form loaded');
});
</script>
</form>
</body>
</html>