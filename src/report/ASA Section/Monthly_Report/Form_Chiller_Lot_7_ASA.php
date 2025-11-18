<?php
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../../includes/auth.php';
$csrfToken = $_SESSION['csrf'] ?? '';
$userName = $user['full_name'] ?? $_SESSION['full_name'] ?? 'Pengguna';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
    <title>Monthly Service Chiller ASA</title>
</head>
<body>
<style type="text/css">
  @page {
    size: A4 landscape;
    margin: 15mm;
  }

  body {
    margin: 0;
    font-family: Arial, sans-serif;
    color: #000;
    background: #e0e0e0;
  }

  .pdf-page {
    width: 297mm;
    min-height: 210mm;
    height: auto;
    background: #fff;
    margin: 3mm auto;
    padding: 5mm 7mm;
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
  }

  /* Force desktop layout during PDF export on mobile */
  body.pdf-exporting .tg {
    width: 100% !important;
    table-layout: fixed !important;
  }

  body.pdf-exporting .tg td,
  body.pdf-exporting .tg th {
    font-size: 10px !important;
    padding: 2px 2px !important;
    display: table-cell !important;
  }

  body.pdf-exporting .tg input[type="text"] {
    font-size: 11px !important;
  }

  .tg {
    border-collapse: collapse;
    border-spacing: 0;
    width: 100%;
    table-layout: fixed;
    margin: 0 auto;
  }

  .tg td,
  .tg th {
    border: 1px solid #1b2f8a;
    font-family: Arial, sans-serif;
    font-size: 10px;
    padding: 2px 2px;
    vertical-align: middle;
    overflow: hidden;
    line-height: 1.1;
    min-height: 14px;
  }

  .tg .tg-header {
    border: none !important;
    padding: 0 0 12px;
    text-align: center;
  }

  .tg .tg-header img {
    display: block;
    margin: 0 auto;
  }

  .tg .tg-gap-line {
    border: none !important;
    padding: 6px 0 12px;
  }

  .tg .tg-title {
    background-color: #1b2f8a;
    color: #ffffff;
    font-weight: bold;
    font-size: 16px;
    text-transform: uppercase;
    text-align: center;
    letter-spacing: 0.6px;
    padding: 10px 6px;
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

  .tg .tg-number {
    text-align: center;
    font-weight: bold;
  }

  .tg .tg-checkbox {
    text-align: center;
    font-size: 18px;
  }

  .tg input[type="text"] {
    background: transparent;
    border: none;
    width: 100%;
    text-align: center;
    font-size: 11px;
    padding: 2px 0;
    line-height: 1.2;
    min-height: 14px;
    display: inline-block;
    box-sizing: border-box;
  }

  .tg .tg-note {
    padding: 12px 14px;
    border: 1px solid #1b2f8a;
  }

  .tg .note-title {
    display: block;
    font-weight: bold;
    margin-bottom: 12px;
  }

  .tg .note-lines {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  .tg .note-lines span {
    display: block;
    height: 8px;
  }

  .tg .meta-inline {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    gap: 24px;
    font-weight: bold;
  }

  .tg .meta-inline > span {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
  }

  .tg .meta-inline input[type="text"] {
    line-height: 1.5 !important;
    min-height: 20px !important;
    padding: 3px 4px !important;
    font-size: 12px !important;
  }

  .tg .meta-field {
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .tg .meta-field .meta-label {
    font-weight: bold;
    white-space: nowrap;
  }

  .tg .meta-field input[type="text"] {
    line-height: 1.5 !important;
    min-height: 20px !important;
    padding: 3px 4px !important;
    font-size: 12px !important;
  }

  .tg .meta-field .meta-line {
    flex: 1;
    border-bottom: 1px solid #000;
    height: 16px;
  }

  .tg .signature-row td {
    border: none !important;
    text-align: center;
    padding: 16px 32px 12px;
  }

  .tg .signature-title {
    display: block;
    font-weight: bold;
    margin-bottom: 70px;
  }

  .tg .signature-line {
    display: block;
    border-top: 1px solid #000;
    padding-top: 4px;
    margin: 0 auto;
    width: 80%;
  }

  .signature-visual {
    margin: 4px 0;
    min-height: 70px;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .signature-image {
    max-width: 140px;
    height: 60px;
    display: block;
    visibility: hidden;
    margin-top: 4px;
  }

  .signature-image.is-visible {
    visibility: visible;
  }

  .signature-sections {
    display: flex;
    justify-content: space-around;
    align-items: flex-start;
    margin-top: -8px;
    gap: 40px;
  }

  .signature-section {
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 45%;
    box-sizing: border-box;
    padding: 8px;
  }

  .signature-section > div {
    text-align: center;
    margin-bottom: 8px;
  }

  .signature-section > div:nth-child(1) {
    font-weight: bold;
    font-size: 9px;
  }

  .signature-section > div:nth-child(2) {
    font-size: 8px;
    margin-bottom: 4px;
  }

  .signature-section input[type="text"] {
    border: none !important;
    border-bottom: none !important;
    background: transparent;
    padding: 2px;
    margin: 0;
    font-family: inherit;
    font-size: 8px;
    color: inherit;
    outline: none;
    width: 80%;
    text-align: center;
  }

  .signature-container-cell {
    border: none !important;
    padding: 12px 0 !important;
    text-align: center;
    min-height: 100px;
  }

  .signature-block {
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 100%;
    padding: 8px 0;
    gap: 6px;
  }

  .signature-text {
    font-weight: bold;
    font-size: 9px;
    margin: 0;
    text-align: center;
  }

  .signature-line {
    width: 80%;
    border-top: 1px solid #000;
    margin: 4px 0 0;
    padding-top: 2px;
  }

  .signature-name {
    font-size: 8px;
    margin: 2px 0;
    text-align: center;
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

  .signature-input {
    margin: 10px 0;
  }

  .signature-canvas {
    border: 1px solid #000;
    margin: 10px 0;
  }

  .upload-button, .action-button {
    background: #4CAF50;
    color: white;
    border: none;
    padding: 6px 10px;
    font-size: 11px;
    cursor: pointer;
    border-radius: 3px;
    margin: 2px;
  }

  .action-button {
    background: #2196F3;
  }

  .main-button {
    background: #1b2f8a;
    color: white;
    border: none;
    padding: 10px 20px;
    font-size: 14px;
    cursor: pointer;
    border-radius: 4px;
    margin: 5px;
    min-width: 120px;
  }

  .main-button:hover {
    background: #152a7a;
  }

  .main-button:active {
    background: #0f1f5a;
  }

  /* ========== RESPONSIVE MOBILE FIX ========== */
  /* Mobile styles only apply when NOT exporting PDF */
  @media (max-width: 768px) {
    /* Skip all mobile styles during PDF export */
    body:not(.pdf-exporting) {
      background: #fff;
      padding: 0;
    }

    body:not(.pdf-exporting) .pdf-page {
      width: 100%;
      min-height: 100vh;
      height: auto;
      margin: 0;
      padding: 15px;
      box-shadow: none;
      border: none;
    }

    body:not(.pdf-exporting) .tg {
      width: 100% !important;
      display: table;
      font-size: 11px;
    }

    body:not(.pdf-exporting) .tg .tg-title {
      font-size: 14px;
      padding: 12px 8px;
    }

    body:not(.pdf-exporting) .tg .meta-inline {
      flex-direction: column;
      gap: 10px;
      align-items: flex-start;
    }

    body:not(.pdf-exporting) .tg .meta-inline > span {
      width: 100%;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    body:not(.pdf-exporting) .tg .meta-inline input[type="text"] {
      flex: 1;
      min-width: 0;
    }

    body:not(.pdf-exporting) .tg .meta-field {
      width: 100%;
    }

    body:not(.pdf-exporting) .tg .meta-field input[type="text"] {
      flex: 1;
      min-width: 0;
    }

    /* Tabel tetap sebagai tabel, tapi dengan scrolling horizontal */
    body:not(.pdf-exporting) .tg-wrapper {
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    body:not(.pdf-exporting) .tg td, 
    body:not(.pdf-exporting) .tg th {
      font-size: 10px;
      padding: 6px 4px;
      min-width: 60px;
    }

    body:not(.pdf-exporting) .tg .tg-subtitle {
      font-size: 9px;
      padding: 8px 2px;
      writing-mode: horizontal-tb;
    }

    body:not(.pdf-exporting) .tg .tg-number {
      min-width: 30px;
    }

    body:not(.pdf-exporting) .tg .tg-checkbox {
      min-width: 40px;
    }

    body:not(.pdf-exporting) .tg td:nth-child(3) {
      min-width: 150px;
    }

    body:not(.pdf-exporting) .tg input[type="text"]:not(.tg .meta-inline input):not(.tg .meta-field input) {
      width: 100%;
      font-size: 10px;
      padding: 4px;
      box-sizing: border-box;
    }

    body:not(.pdf-exporting) .tg textarea {
      width: 100%;
      font-size: 11px;
      padding: 8px;
      box-sizing: border-box;
      min-height: 80px;
    }

    /* Signature section responsive */
    body:not(.pdf-exporting) .signature-sections {
      flex-direction: column;
      gap: 25px;
      margin-top: 10px;
      padding: 15px 0;
    }

    body:not(.pdf-exporting) .signature-section {
      width: 100%;
      padding: 15px;
      border: 1px solid #e0e0e0;
      border-radius: 8px;
      background: #f9f9f9;
    }

    body:not(.pdf-exporting) .signature-section > div:nth-child(1) {
      font-size: 12px;
    }

    body:not(.pdf-exporting) .signature-section > div:nth-child(2) {
      font-size: 11px;
    }

    body:not(.pdf-exporting) .signature-section input[type="text"] {
      width: 100%;
      font-size: 11px;
    }

    body:not(.pdf-exporting) .signature-image { 
      max-width: 140px; 
      height: 60px; 
      display: none; 
      margin-top: 6px; 
      position: static; 
    }

    body:not(.pdf-exporting) .upload-button, 
    body:not(.pdf-exporting) .action-button {
      padding: 8px 12px;
      font-size: 12px;
    }

    body:not(.pdf-exporting) .signature-text {
      font-size: 12px;
    }

    body:not(.pdf-exporting) .signature-name {
      font-size: 11px;
    }

    /* Button container */
    body:not(.pdf-exporting) .main-actions {
      flex-direction: column;
      gap: 10px;
      padding: 15px;
    }

    body:not(.pdf-exporting) .main-button {
      width: 100%;
      padding: 12px;
      font-size: 16px;
    }

    /* Modal signature pad responsive */
    body:not(.pdf-exporting) #sigPadModal > div {
      width: 90%;
      max-width: 400px;
    }

    body:not(.pdf-exporting) #sigCanvas {
      width: 100%;
      height: auto;
    }
  }

  /* Tablet landscape optimization */
  @media (min-width: 769px) and (max-width: 1024px) {
    .pdf-page {
      width: 100%;
      margin: 0;
      padding: 20px;
    }

    .tg {
      width: 100% !important;
    }

    .tg td, .tg th {
      font-size: 11px;
      padding: 4px 2px;
    }
  }

  /* Desktop - Kembalikan ke normal */
  @media (min-width: 1025px) {
    .tg {
      width: 100% !important;
    }
    .tg tr {
      display: table-row;
    }
    .tg td, .tg th {
      display: table-cell;
      font-size: 12px;
      padding: 2px 1px;
    }
  }
</style>

<form id="ahuForm" method="post" onsubmit="return false;">
<div class="pdf-page">
  <table class="tg">
    <colgroup>
      <col style="width: 4%">
      <col style="width: 6%">
      <col style="width: 45%">
      <col style="width: 15%">
      <col style="width: 15%">
      <col style="width: 15%">
</colgroup>
<thead>
  <tr>
    <th class="tg-header" colspan="6"><img src="" alt="Image" style="width:900px; height:150px;"></th>
  </tr>
</thead>
<tbody>
  <tr>
    <td class="tg-title" colspan="6">Monthly Service Chiller</td>
  </tr>
  <tr>
    <td class="tg-gap-line" colspan="6"></td>
  </tr>
  <tr>
    <td class="tg-meta" colspan="3">
      <div class="meta-inline">
  <span>Person In Charge: <input type="text" name="person_in_charge" style="background: transparent; border: none; flex: 1; min-width: 0; font-size: 12px;" required></span>
  <span style="flex: 0 0 auto;">Date: <input type="text" name="date" value="<?php echo date('d/m/Y'); ?>" style="background: transparent; border: none; width:110px; font-size: 12px;" readonly></span>
      </div>
    </td>
    <td class="tg-subtitle" colspan="3">UNIT</td>
  </tr>
  <tr>
    <td class="tg-meta" colspan="3">
      <div class="meta-field">
        <span class="meta-label">Location:</span>
        <input type="text" name="location" style="background: transparent; border: none; flex:1; height:16px; font-size: 12px;" required>
      </div>
    </td>
    <td class="tg-subtitle">CHILLER 1</td>
    <td class="tg-subtitle">CHILLER 2</td>
    <td class="tg-subtitle">CHILLER 3</td>
  </tr>
  <tr>
    <td class="tg-number">1</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[1]"></td>
    <td>Set Point Temperature</td>
    <td><input type="text" name="chiller1[1]"></td>
    <td><input type="text" name="chiller2[1]"></td>
    <td><input type="text" name="chiller3[1]"></td>
  </tr>
  <tr>
    <td class="tg-number">2</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[2]"></td>
    <td>Leaving &amp; Return Temperature (C/F)</td>
    <td><input type="text" name="chiller1[2]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[2]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[2]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">3</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[3]"></td>
    <td>Sys1 Suction &amp; Discharge Pressure (PSIG/Bar/Kpa)</td>
    <td><input type="text" name="chiller1[3]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[3]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[3]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">4</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[4]"></td>
    <td>Sys 1 Oil Pressure (If Applycable Acces for Check)</td>
    <td><input type="text" name="chiller1[4]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[4]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[4]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">5</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[5]"></td>
    <td>Sys 1 Ampere Compressor No 1</td>
    <td><input type="text" name="chiller1[5]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[5]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[5]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">6</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[6]"></td>
    <td>Sys 1 Ampere Fan Condenser No 1</td>
    <td><input type="text" name="chiller1[6]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[6]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[6]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">7</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[7]"></td>
    <td>Sys 1 Ampere Fan Condenser No 2</td>
    <td><input type="text" name="chiller1[7]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[7]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[7]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">8</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[8]"></td>
    <td>Sys 1 Ampere Fan Condenser No 3</td>
    <td><input type="text" name="chiller1[8]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[8]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[8]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">9</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[9]"></td>
    <td>Sys 1 Ampere Fan Condenser No 4</td>
    <td><input type="text" name="chiller1[9]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[9]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[9]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">10</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[10]"></td>
    <td>Sys 1 Ampere Fan Condenser No 5</td>
    <td><input type="text" name="chiller1[10]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[10]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[10]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">11</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[11]"></td>
    <td>Sys 2 Suction &amp; Discharge Pressure (PSIG/Bar/Kpa)</td>
    <td><input type="text" name="chiller1[11]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[11]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[11]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">12</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[12]"></td>
    <td>Sys 2 Oil Pressure (If Applycable Acces for Check)</td>
    <td><input type="text" name="chiller1[12]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[12]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[12]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">13</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[13]"></td>
    <td>Sys 2 Ampere Compressor No 1</td>
    <td><input type="text" name="chiller1[13]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[13]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[13]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">14</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[14]"></td>
    <td>Sys 2 Ampere Fan Condenser No 1</td>
    <td><input type="text" name="chiller1[14]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[14]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[14]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">15</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[15]"></td>
    <td>Sys 2 Ampere Fan Condenser No 2</td>
    <td><input type="text" name="chiller1[15]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[15]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[15]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">16</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[16]"></td>
    <td>Sys 2 Ampere Fan Condenser No 3</td>
    <td><input type="text" name="chiller1[16]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[16]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[16]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">17</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[17]"></td>
    <td>Sys 2 Ampere Fan Condenser No 4</td>
    <td><input type="text" name="chiller1[17]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[17]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[17]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">18</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[18]"></td>
    <td>Sys 2 Ampere Fan Condenser No 5</td>
    <td><input type="text" name="chiller1[18]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[18]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[18]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">19</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[19]"></td>
    <td>Sight Glass Indicator</td>
    <td><input type="text" name="chiller1[19]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[19]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[19]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">20</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[20]"></td>
    <td>Oil Level Sys 1 &amp; Sys 2</td>
    <td><input type="text" name="chiller1[20]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[20]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[20]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">21</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[21]"></td>
    <td>Voltage</td>
    <td><input type="text" name="chiller1[21]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[21]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[21]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-number">22</td>
    <td class="tg-checkbox"><input type="checkbox" name="check[22]"></td>
    <td>Evaporator Water Pressure Sys 1 &amp; Sys 2</td>
    <td><input type="text" name="chiller1[22]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller2[22]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
    <td><input type="text" name="chiller3[22]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
  </tr>
  <tr>
    <td class="tg-note" colspan="6">
      <span class="note-title">Note :</span>
      <textarea name="note" rows="5" style="width:100%; border:none; resize:none; background: transparent; font-size: 12px;"></textarea>
    </td>
  </tr>
  <tr>
    <td colspan="6" class="signature-container-cell">
      <div class="signature-sections">
        <div class="signature-block">
          <div class="signature-text">Diketahui Oleh,</div>
          <div class="signature-text">Customer</div>
          <div class="signature-visual">
            <canvas id="signatureCanvasCustomer" style="border:1px solid #000; width:120px; height:60px; background:#fff; display:none;"></canvas>
            <img id="sig_img_customer" src="" alt="" class="signature-image" />
          </div>
          <div style="display:flex; gap:4px; justify-content:center; align-items:center; flex-wrap:wrap; margin: 4px 0;">
            <button type="button" class="action-button" onclick="openSignPad('customer')" style="padding:4px 6px; font-size:10px;">Gambar</button>
            <input type="file" accept="image/png" id="upload_customer" style="display:none" onchange="onUploadSignature(event, 'customer')">
            <button type="button" class="upload-button" onclick="document.getElementById('upload_customer').click()">Upload PNG</button>
            <button type="button" class="action-button" onclick="clearSignature('customer')" style="background:#f44336; padding:4px 6px; font-size:10px;">Clear</button>
          </div>
          <div class="signature-line"></div>
          <div class="signature-name" id="sign_name_customer_display">(<span id="sign_name_customer_preview">______________________</span>)</div>
          <input type="text" id="sign_name_customer" name="sign_name_customer" placeholder="Nama Customer" style="font-size:8px; width:80%; border:none; text-align:center; margin-top:4px;" oninput="updateSignaturePreview('customer')">
        </div>

        <div class="signature-block">
          <div class="signature-text">Dibuat Oleh,</div>
          <div class="signature-text">PT. GMS</div>
          <div class="signature-visual">
            <canvas id="signatureCanvasCompany" style="border:1px solid #000; width:120px; height:60px; background:#fff; display:none;"></canvas>
            <img id="sig_img_company" src="" alt="" class="signature-image" />
          </div>
          <div style="display:flex; gap:4px; justify-content:center; align-items:center; flex-wrap:wrap; margin: 4px 0;">
            <button type="button" class="action-button" onclick="openSignPad('company')" style="padding:4px 6px; font-size:10px;">Gambar</button>
            <input type="file" accept="image/png" id="upload_company" style="display:none" onchange="onUploadSignature(event, 'company')">
            <button type="button" class="upload-button" onclick="document.getElementById('upload_company').click()">Upload PNG</button>
            <button type="button" class="action-button" onclick="clearSignature('company')" style="background:#f44336; padding:4px 6px; font-size:10px;">Clear</button>
          </div>
          <div class="signature-line"></div>
          <div class="signature-name" id="sign_name_company_display">(<span id="sign_name_company_preview">______________________</span>)</div>
          <input type="text" id="sign_name_company" name="sign_name_company" placeholder="Nama Penandatangan PT. GMS" style="font-size:8px; width:80%; border:none; text-align:center; margin-top:4px;" oninput="updateSignaturePreview('company')">
        </div>
      </div>
    </td>
  </tr>
</tbody></table>
</div>

<div id="sigPadModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); align-items:center; justify-content:center; z-index:2000;">
  <div style="background:#fff; padding:12px; border-radius:6px; width:420px; box-shadow:0 8px 24px rgba(0,0,0,.3);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
      <div style="font-weight:600">Tanda Tangan</div>
      <button onclick="closeSigPad()" style="background:#eee; border:none; padding:6px 8px; cursor:pointer;">Tutup</button>
    </div>
    <canvas id="sigCanvas" width="380" height="160" style="border:1px solid #ddd; width:100%; height:auto; background:#fff; touch-action: none;"></canvas>
    <div style="display:flex; gap:8px; justify-content:flex-end; margin-top:8px;">
      <button class="action-button" onclick="clearCanvas()" style="background:#f44336;">Clear</button>
      <button class="action-button" onclick="saveCanvas()">Simpan</button>
    </div>
  </div>
</div>

<div id="loadingIndicator" class="loading">
  <div class="spinner"></div>
</div>

<div style="text-align:center; margin:20px;" class="main-actions">
  <button type="button" class="main-button" onclick="window.location.href='/Artha-Solusi-Aditama-web/dashboard.php?page=report'">Kembali ke Dashboard</button>
  <button type="button" class="main-button" onclick="previewPDF()">Preview PDF</button>
  <button type="button" class="main-button" onclick="downloadPDF()">Download PDF</button>
  <button type="button" class="main-button" onclick="submitReport()">Submit</button>
</div>

<!-- Success Modal -->
<div id="successModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
  <div style="background: white; border-radius: 8px; padding: 24px; max-width: 400px; width: 90%; margin: 0 16px;">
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
let signatures = {};
let activeSigTarget = null;
const canvas = document.getElementById('sigCanvas');
const ctx = canvas.getContext('2d');
let drawing = false;
let lastX = 0;
let lastY = 0;

ctx.fillStyle = '#fff';
ctx.fillRect(0, 0, canvas.width, canvas.height);

function setSignatureImage(target, dataUrl) {
  const imgEl = document.getElementById('sig_img_' + target);
  if (!imgEl) return;

  if (dataUrl) {
    imgEl.src = dataUrl;
    imgEl.classList.add('is-visible');
  } else {
    imgEl.src = '';
    imgEl.classList.remove('is-visible');
  }
}

function openSignPad(target) {
  activeSigTarget = target;
  document.getElementById('sigPadModal').style.display = 'flex';
  
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, canvas.width, canvas.height);
}

function closeSigPad() {
  document.getElementById('sigPadModal').style.display = 'none';
}

function clearCanvas() {
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, canvas.width, canvas.height);
}

function saveCanvas() {
  if (!activeSigTarget) return closeSigPad();

  const data = canvas.toDataURL('image/png');
  signatures[activeSigTarget] = data;
  setSignatureImage(activeSigTarget, data);
  
  const name = document.getElementById('sign_name_' + activeSigTarget).value || '______________________';
  document.getElementById('sign_name_' + activeSigTarget + '_preview').textContent = name;

  closeSigPad();
}

function onUploadSignature(e, target) {
  const file = e.target.files && e.target.files[0];
  if (!file) return;
  
  const reader = new FileReader();
  reader.onload = function(ev) {
    signatures[target] = ev.target.result;
    setSignatureImage(target, ev.target.result);
    
    const name = document.getElementById('sign_name_' + target).value || '______________________';
    document.getElementById('sign_name_' + target + '_preview').textContent = name;
  };
  reader.readAsDataURL(file);
}

function clearSignature(target) {
  signatures[target] = null;
  setSignatureImage(target, null);
  
  const canvasId = target === 'customer' ? 'signatureCanvasCustomer' : 'signatureCanvasCompany';
  const canvas = document.getElementById(canvasId);
  if (canvas) {
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    canvas.style.display = 'none';
  }
}

function updateSignaturePreview(target) {
  const name = document.getElementById('sign_name_' + target).value || '';
  document.getElementById('sign_name_' + target + '_preview').textContent = name;
  
  const displayDiv = document.getElementById('sign_name_' + target + '_display');
  if (name.trim() === '') {
    displayDiv.style.display = 'none';
  } else {
    displayDiv.style.display = 'block';
    displayDiv.innerHTML = '(' + name + ')';
  }
}

canvas.addEventListener('pointerdown', (e) => {
  drawing = true;
  const rect = canvas.getBoundingClientRect();
  const scaleX = canvas.width / rect.width;
  const scaleY = canvas.height / rect.height;
  lastX = (e.clientX - rect.left) * scaleX;
  lastY = (e.clientY - rect.top) * scaleY;
  e.preventDefault();
});

canvas.addEventListener('pointermove', (e) => {
  if (!drawing) return;
  const rect = canvas.getBoundingClientRect();
  const scaleX = canvas.width / rect.width;
  const scaleY = canvas.height / rect.height;
  const x = (e.clientX - rect.left) * scaleX;
  const y = (e.clientY - rect.top) * scaleY;
  
  ctx.strokeStyle = '#000';
  ctx.lineWidth = 2;
  ctx.lineCap = 'round';
  ctx.beginPath();
  ctx.moveTo(lastX, lastY);
  ctx.lineTo(x, y);
  ctx.stroke();
  
  lastX = x;
  lastY = y;
  e.preventDefault();
});

canvas.addEventListener('pointerup', () => {
  drawing = false;
});

canvas.addEventListener('pointerleave', () => {
  drawing = false;
});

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

function applySignaturesToDocument() {
  console.log('applySignaturesToDocument: Starting signature application');
  try {
    ['customer','company'].forEach((t) => {
      setSignatureImage(t, signatures[t]);
      
      const namePreview = document.getElementById('sign_name_' + t + '_preview');
      const nameInput = document.getElementById('sign_name_' + t);
      if (namePreview && nameInput) {
        namePreview.textContent = nameInput.value || '';
        
        const displayDiv = document.getElementById('sign_name_' + t + '_display');
        if (nameInput.value.trim() === '') {
          displayDiv.style.display = 'none';
        } else {
          displayDiv.style.display = 'block';
          displayDiv.innerHTML = '(' + nameInput.value + ')';
        }
      }
    });
  } catch(e) {
    console.error('applySignaturesToDocument error:', e);
  }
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

    // Hide buttons EXCEPT main action buttons
    const buttons = document.querySelectorAll('button:not(.upload-button):not(.main-button), input[type="button"]:not(.upload-button), input[type="submit"]:not(.main-button)');
    console.log('prepareForExport: Found', buttons.length, 'buttons to hide');
    buttons.forEach(btn => {
      btn.style.display = 'none';
      btn.setAttribute('data-hidden-for-pdf', 'true');
    });

    // Hide main action buttons container
    const mainActions = document.querySelector('.main-actions');
    if (mainActions) {
      mainActions.style.display = 'none';
      mainActions.setAttribute('data-hidden-for-pdf', 'true');
    }

    const buttonContainers = document.querySelectorAll('.button-container');
    buttonContainers.forEach(container => {
      container.style.display = 'none';
      container.setAttribute('data-hidden-for-pdf', 'true');
    });

    const fileInputs = document.querySelectorAll('input[type="file"]:not(#upload_customer):not(#upload_company)');
    fileInputs.forEach(input => {
      input.style.display = 'none';
      input.setAttribute('data-hidden-for-pdf', 'true');
      const label = input.closest('label') || document.querySelector(`label[for="${input.id}"]`);
      if (label) {
        label.style.display = 'none';
        label.setAttribute('data-hidden-for-pdf', 'true');
      }
    });

    const allLabels = document.querySelectorAll('label');
    let hiddenLabelsCount = 0;
    allLabels.forEach(label => {
      if (label.querySelector('input[type="file"]') && !label.querySelector('.upload-button')) {
        label.style.display = 'none';
        label.setAttribute('data-hidden-for-pdf', 'true');
        hiddenLabelsCount++;
      }
    });

    const canvases = document.querySelectorAll('canvas');
    canvases.forEach(canvas => {
      canvas.style.display = 'none';
      canvas.setAttribute('data-hidden-for-pdf', 'true');
    });

    const actionButtons = document.querySelectorAll('.action-button');
    actionButtons.forEach(btn => {
      btn.style.display = 'none';
      btn.setAttribute('data-hidden-for-pdf', 'true');
    });

    const sigButtons = document.querySelectorAll('[onclick*="openSignPad"], [onclick*="clearSignature"]');
    sigButtons.forEach(btn => {
      btn.style.display = 'none';
      btn.setAttribute('data-hidden-for-pdf', 'true');
    });

    try {
      Array.from(document.querySelectorAll('label')).forEach(label => {
        try {
          const txt = (label.textContent || '').trim().toLowerCase();
          const hasFile = !!label.querySelector && !!label.querySelector('input[type="file"]');
          if (hasFile || txt === 'upload' || txt.includes('upload')) {
            label.setAttribute('data-hidden-for-pdf','true');
            label.style.display = 'none';
          }
        } catch(_) { try{ label.style.display='none'; label.setAttribute('data-hidden-for-pdf','true'); } catch(_){} }
      });
    } catch(_){}

    const clearButtons = document.querySelectorAll('.photo-clear-btn');
    clearButtons.forEach(btn => {
      btn.style.display = 'none';
      btn.setAttribute('data-hidden-for-pdf', 'true');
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
        visibility: hidden !important;
        opacity: 0 !important;
        position: absolute !important;
        left: -9999px !important;
      }
      input[type="file"] {
        display: none !important;
        visibility: hidden !important;
        opacity: 0 !important;
        position: absolute !important;
        left: -9999px !important;
      }
      canvas {
        display: none !important;
        visibility: hidden !important;
        opacity: 0 !important;
        position: absolute !important;
        left: -9999px !important;
      }
      .action-button, .upload-button {
        display: none !important;
        visibility: hidden !important;
        opacity: 0 !important;
        position: absolute !important;
        left: -9999px !important;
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

    const hiddenElements = document.querySelectorAll('[data-hidden-for-pdf]');
    hiddenElements.forEach(el => {
      el.style.display = '';
      el.removeAttribute('data-hidden-for-pdf');
    });

    console.log('restoreAfterExport: Elements restored after PDF export');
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

  const removedButtons = [];
  try {
    applySignaturesToDocument();
    prepareForExport();

    const uploadButtons = document.querySelectorAll('.upload-button');
    uploadButtons.forEach(btn => {
      const parent = btn.parentNode;
      parent.removeChild(btn);
      removedButtons.push({ button: btn, parent: parent });
    });

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('p', 'mm', 'a4');

    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      logging: false
    });

    addCanvasToPdf(pdf, canvas);
    pdf.save('Monthly_Service_Chiller.pdf');
  } catch (error) {
    console.error('downloadPDF error:', error);
    alert('Error generating PDF: ' + error.message);
  }
  finally {
    removedButtons.forEach(item => {
      item.parent.appendChild(item.button);
    });

    restoreAfterExport();
    if (loading) loading.classList.remove('show');
  }
}

// New function to handle form submission with PDF upload
async function submitReport() {
  const element = document.querySelector('.pdf-page');
  if (!element) {
    alert('Error: Document container not found');
    return;
  }

  // Validate required fields
  const personInCharge = document.querySelector('input[name="person_in_charge"]');
  const location = document.querySelector('input[name="location"]');
  
  if (!personInCharge || !personInCharge.value.trim()) {
    alert('Person In Charge harus diisi!');
    personInCharge.focus();
    return;
  }
  
  if (!location || !location.value.trim()) {
    alert('Location harus diisi!');
    location.focus();
    return;
  }

  const loading = document.getElementById('loadingIndicator');
  if (loading) loading.classList.add('show');

  const removedButtons = [];
  try {
    applySignaturesToDocument();
    prepareForExport();

    const uploadButtons = document.querySelectorAll('.upload-button');
    uploadButtons.forEach(btn => {
      const parent = btn.parentNode;
      parent.removeChild(btn);
      removedButtons.push({ button: btn, parent: parent });
    });

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('p', 'mm', 'a4');

    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      logging: false
    });

    addCanvasToPdf(pdf, canvas);
    const blob = pdf.output('blob');
    
    // Upload to server
    const formData = new FormData();
    formData.append('title', 'Monthly Service Chiller');
    formData.append('pdf', blob, 'Monthly-Service-Chiller.pdf');
    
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
    // Redirect after a short delay to show the modal
    setTimeout(() => {
      window.location.href = '/Artha-Solusi-Aditama-web/dashboard.php?page=report&tab=download';
    }, 2000);
    
    // Restore buttons
  } catch (error) {
    console.error('submitReport error:', error);
    alert('Error submitting report: ' + error.message);
  }
  finally {
    removedButtons.forEach(item => {
      item.parent.appendChild(item.button);
    });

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

  const removedButtons = [];
  try {
    applySignaturesToDocument();
    prepareForExport();

    const uploadButtons = document.querySelectorAll('.upload-button');
    uploadButtons.forEach(btn => {
      const parent = btn.parentNode;
      parent.removeChild(btn);
      removedButtons.push({ button: btn, parent: parent });
    });

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('p', 'mm', 'a4');
    const previewWindow = window.open('', '_blank');

    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      logging: false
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
  }
  finally {
    removedButtons.forEach(item => {
      item.parent.appendChild(item.button);
    });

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
</script>
</form>
</body>
</html>