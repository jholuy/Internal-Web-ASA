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
    <title>Monthly Service Chiller GMS</title>
</head>
<body>
<style type="text/css">
  @page {
    size: A4 portrait;
    margin: 15mm;
  }

  body {
    margin: 0;
    font-family: Arial, sans-serif;
    color: #000;
    background: #e0e0e0;
  }

  .pdf-page {
    width: 210mm;
    min-height: 297mm;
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
    width: 210mm !important;
    min-width: 210mm !important;
  }

  /* Force desktop layout during PDF export on mobile */
  body.pdf-exporting .tg td,
  body.pdf-exporting .tg th {
    display: table-cell !important;
    font-size: 10px !important;
    padding: 2px 2px !important;
    min-width: auto !important;
    writing-mode: horizontal-tb !important;
  }

  body.pdf-exporting .tg input[type="text"] {
    font-size: 11px !important;
    padding: 1px 2px !important;
  }

  body.pdf-exporting .signature-sections {
    flex-direction: row !important;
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
    <th class="tg-header" colspan="6"><img src="" alt="Header" width="632" height="95" /></th>
  </tr>
</thead>
<tbody>
  <tr>
    <td class="tg-title" colspan="6">Monthly Service Chiller GMS</td>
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
          <input type="text" id="sign_name_company" name="sign_name_company" placeholder="Nama GMS" style="font-size:8px; width:80%; border:none; text-align:center; margin-top:4px;" oninput="updateSignaturePreview('company')">
        </div>
      </div>
    </td>
  </tr>
</tbody>
  </table>
</div>

<div style="text-align: center; padding: 12px 0; display: flex; justify-content: center; gap: 8px; flex-wrap: wrap; margin-bottom: 20px;">
  <button type="button" class="main-button" onclick="previewPDF()">Preview PDF</button>
  <button type="button" class="main-button" onclick="downloadPDF()">Download PDF</button>
  <button type="submit" class="main-button" onclick="submitReport()">Submit Report</button>
  <button type="button" class="main-button" onclick="window.history.back()" style="background:#666;">Back</button>
</div>
</form>

<div class="loading" id="loadingSpinner">
  <div class="spinner"></div>
</div>

<!-- Modal untuk Signature Pad (Customer) -->
<div id="sigPadModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:10000; justify-content:center; align-items:center;">
  <div style="background:#fff; padding:30px 30px 15px; border-radius:10px; text-align:center; position:relative; width:90%; max-width:450px;">
    <h3 style="margin:0 0 15px; color:#1b2f8a;">Tanda Tangan <span id="signTargetTitle"></span></h3>
    <canvas id="sigCanvas" style="border:2px solid #1b2f8a; display:block; width:100%; max-width:400px; height:auto; margin:0 auto 15px; background:#fff;"></canvas>
    <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
      <button class="main-button" onclick="saveCanvas()" style="min-width:100px; padding:10px 18px;">Simpan</button>
      <button class="main-button" onclick="clearCanvas()" style="background:#f44336; min-width:100px; padding:10px 18px;">Hapus</button>
      <button class="main-button" onclick="closeModal()" style="background:#666; min-width:100px; padding:10px 18px;">Batal</button>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
let sigCanvas, sigCtx;
let currentSignTarget = '';
let isDrawing = false;
let canvasInitialized = false;
let lastX = 0;
let lastY = 0;

const signDataURLs = {
  customer: '',
  company: ''
};

function initCanvas() {
  if (canvasInitialized) return;
  sigCanvas = document.getElementById('sigCanvas');
  sigCtx = sigCanvas.getContext('2d');
  sigCanvas.width = 400;
  sigCanvas.height = 200;
  sigCtx.lineWidth = 2;
  sigCtx.lineCap = 'round';
  sigCtx.strokeStyle = '#000';

  sigCanvas.addEventListener('pointerdown', startDrawing);
  sigCanvas.addEventListener('pointermove', draw);
  sigCanvas.addEventListener('pointerup', stopDrawing);
  sigCanvas.addEventListener('pointerout', stopDrawing);
  sigCanvas.addEventListener('pointercancel', stopDrawing);

  canvasInitialized = true;
}

function openSignPad(target) {
  currentSignTarget = target;
  const titleText = target === 'customer' ? 'Customer' : 'PT. GMS';
  document.getElementById('signTargetTitle').textContent = titleText;
  document.getElementById('sigPadModal').style.display = 'flex';
  if (!canvasInitialized) initCanvas();
  clearCanvas();
}

function startDrawing(e) {
  e.preventDefault();
  isDrawing = true;
  const rect = sigCanvas.getBoundingClientRect();
  lastX = e.clientX - rect.left;
  lastY = e.clientY - rect.top;
}

function draw(e) {
  if (!isDrawing) return;
  e.preventDefault();
  const rect = sigCanvas.getBoundingClientRect();
  const currentX = e.clientX - rect.left;
  const currentY = e.clientY - rect.top;

  sigCtx.beginPath();
  sigCtx.moveTo(lastX, lastY);
  sigCtx.lineTo(currentX, currentY);
  sigCtx.stroke();

  lastX = currentX;
  lastY = currentY;
}

function stopDrawing(e) {
  if (!isDrawing) return;
  isDrawing = false;
}

function clearCanvas() {
  if (sigCtx && sigCanvas) {
    sigCtx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
  }
}

function saveCanvas() {
  if (!sigCanvas) return;
  const dataURL = sigCanvas.toDataURL('image/png');
  signDataURLs[currentSignTarget] = dataURL;
  setSignatureImage(currentSignTarget, dataURL);
  closeModal();
}

function setSignatureImage(target, dataUrl) {
  const img = document.getElementById(`sig_img_${target}`);
  if (img) {
    img.src = dataUrl;
    if (dataUrl) {
      img.classList.add('is-visible');
    } else {
      img.classList.remove('is-visible');
    }
  }
}

function closeModal() {
  document.getElementById('sigPadModal').style.display = 'none';
}

function onUploadSignature(event, target) {
  const file = event.target.files[0];
  if (file && file.type === 'image/png') {
    const reader = new FileReader();
    reader.onload = function(e) {
      const dataURL = e.target.result;
      signDataURLs[target] = dataURL;
      setSignatureImage(target, dataURL);
    };
    reader.readAsDataURL(file);
  } else {
    alert('Please upload a PNG image file.');
  }
}

function clearSignature(target) {
  signDataURLs[target] = '';
  setSignatureImage(target, '');
  document.getElementById(`sign_name_${target}`).value = '';
  document.getElementById(`sign_name_${target}_preview`).textContent = '______________________';
}

function updateSignaturePreview(target) {
  const nameInput = document.getElementById(`sign_name_${target}`);
  const namePreview = document.getElementById(`sign_name_${target}_preview`);
  if (nameInput && namePreview) {
    namePreview.textContent = nameInput.value || '______________________';
  }
}

function applySignaturesToDocument() {
  const customerImg = document.getElementById('sig_img_customer');
  const companyImg = document.getElementById('sig_img_company');

  if (signDataURLs.customer) {
    customerImg.src = signDataURLs.customer;
    customerImg.classList.add('is-visible');
  } else {
    customerImg.src = '';
    customerImg.classList.remove('is-visible');
  }

  if (signDataURLs.company) {
    companyImg.src = signDataURLs.company;
    companyImg.classList.add('is-visible');
  } else {
    companyImg.src = '';
    companyImg.classList.remove('is-visible');
  }
}

function addCanvasToPdf(pdf, canvas, filename) {
  const imgWidth = 210 - 16;
  const imgHeight = 297 - 20;
  const pageWidth = 210;
  const pageHeight = 297;

  const canvasAspect = canvas.width / canvas.height;
  const pageAspect = imgWidth / imgHeight;

  let finalWidth = imgWidth;
  let finalHeight = imgHeight;

  if (canvasAspect > pageAspect) {
    finalHeight = imgWidth / canvasAspect;
  } else {
    finalWidth = imgHeight * canvasAspect;
  }

  const x = (pageWidth - finalWidth) / 2;
  const y = (pageHeight - finalHeight) / 2;

  pdf.addImage(canvas, 'PNG', x, y, finalWidth, finalHeight);
  return pdf;
}

function showLoading() {
  document.getElementById('loadingSpinner').classList.add('show');
}

function hideLoading() {
  document.getElementById('loadingSpinner').classList.remove('show');
}

function prepareForExport() {
  return new Promise((resolve) => {
    document.body.classList.add('pdf-exporting');
    
    document.querySelectorAll('.main-button').forEach(btn => btn.style.display = 'none');
    document.querySelectorAll('.action-button').forEach(btn => btn.style.display = 'none');
    document.querySelectorAll('.upload-button').forEach(btn => btn.style.display = 'none');
    document.querySelectorAll('input[type="file"]').forEach(input => input.style.display = 'none');
    
    const customerNameInput = document.getElementById('sign_name_customer');
    const companyNameInput = document.getElementById('sign_name_company');
    if (customerNameInput) customerNameInput.style.display = 'none';
    if (companyNameInput) companyNameInput.style.display = 'none';

    applySignaturesToDocument();
    
    setTimeout(resolve, 100);
  });
}

function restoreAfterExport() {
  document.body.classList.remove('pdf-exporting');
  
  document.querySelectorAll('.main-button').forEach(btn => btn.style.display = '');
  document.querySelectorAll('.action-button').forEach(btn => btn.style.display = '');
  document.querySelectorAll('.upload-button').forEach(btn => btn.style.display = '');
  
  const customerNameInput = document.getElementById('sign_name_customer');
  const companyNameInput = document.getElementById('sign_name_company');
  if (customerNameInput) customerNameInput.style.display = '';
  if (companyNameInput) companyNameInput.style.display = '';
}

async function downloadPDF() {
  const { jsPDF } = window.jspdf;
  showLoading();
  
  try {
    await prepareForExport();

    const element = document.querySelector('.pdf-page');
    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: false,
      logging: false,
      backgroundColor: '#ffffff'
    });

    const pdf = new jsPDF({
      orientation: 'portrait',
      unit: 'mm',
      format: 'a4'
    });

    addCanvasToPdf(pdf, canvas, 'Monthly_Service_Chiller_GMS.pdf');
    pdf.save('Monthly_Service_Chiller_GMS.pdf');
  } catch (error) {
    console.error('Error generating PDF:', error);
    alert('Error generating PDF. Please try again.');
  } finally {
    restoreAfterExport();
    hideLoading();
  }
}

async function submitReport() {
  if (!document.querySelector('form').checkValidity()) {
    alert('Please fill in all required fields');
    return;
  }

  const { jsPDF } = window.jspdf;
  showLoading();

  try {
    await prepareForExport();

    const element = document.querySelector('.pdf-page');
    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: false,
      logging: false,
      backgroundColor: '#ffffff'
    });

    const pdf = new jsPDF({
      orientation: 'portrait',
      unit: 'mm',
      format: 'a4'
    });

    addCanvasToPdf(pdf, canvas, 'Monthly_Service_Chiller_GMS.pdf');
    const pdfBlob = pdf.output('blob');

    const formData = new FormData(document.getElementById('ahuForm'));
    formData.append('pdf_file', pdfBlob, 'Monthly_Service_Chiller_GMS.pdf');
    formData.append('report_type', 'monthly_service_chiller_gms');
    formData.append('customer_signature', signDataURLs.customer || '');
    formData.append('company_signature', signDataURLs.company || '');

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (csrfToken) {
      formData.append('csrf_token', csrfToken);
    }

    const response = await fetch('../action/save_report.php', {
      method: 'POST',
      body: formData
    });

    const result = await response.json();

    if (result.success) {
      alert('Report submitted successfully!');
      window.location.href = '../dashboard.php';
    } else {
      alert('Error: ' + (result.message || 'Failed to submit report'));
    }
  } catch (error) {
    console.error('Error submitting report:', error);
    alert('Error submitting report. Please try again.');
  } finally {
    restoreAfterExport();
    hideLoading();
  }
}

async function previewPDF() {
  const { jsPDF } = window.jspdf;
  showLoading();

  try {
    await prepareForExport();

    const element = document.querySelector('.pdf-page');
    const canvas = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: false,
      logging: false,
      backgroundColor: '#ffffff'
    });

    const pdf = new jsPDF({
      orientation: 'portrait',
      unit: 'mm',
      format: 'a4'
    });

    addCanvasToPdf(pdf, canvas, 'Monthly_Service_Chiller_GMS.pdf');
    const pdfDataUri = pdf.output('datauristring');
    const newWindow = window.open();
    newWindow.document.write(`<iframe width='100%' height='100%' src='${pdfDataUri}'></iframe>`);
  } catch (error) {
    console.error('Error previewing PDF:', error);
    alert('Error previewing PDF. Please try again.');
  } finally {
    restoreAfterExport();
    hideLoading();
  }
}

window.addEventListener('load', function() {
  applySignaturesToDocument();
});
</script>
</body>
</html>
