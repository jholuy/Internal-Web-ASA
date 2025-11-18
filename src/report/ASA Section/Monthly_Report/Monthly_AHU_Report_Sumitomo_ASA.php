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
    <title>Monthly AHU Report Sumitomo ASA</title>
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
    height: 210mm;
    background: #fff;
    margin: 3mm auto;
    padding: 5mm 7mm;
    box-sizing: border-box;
    box-shadow: 0 0 8px rgba(0, 0, 0, 0.1);
    border: 1px solid #c5c5c5;
    overflow: hidden;
  }

  .tg {
    border-collapse: collapse;
    border-spacing: 0;
    width: 70%;
    table-layout: fixed;
    margin: 0 auto;
  }

  .tg td,
  .tg th {
    border: 1px solid #1b2f8a;
    font-family: Arial, sans-serif;
    font-size: 12px;
    padding: 2px 1px;
    vertical-align: middle;
    overflow: hidden;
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

  .tg .meta-field {
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .tg .meta-field .meta-label {
    font-weight: bold;
    white-space: nowrap;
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

  .signature-image { 
    max-width: 100px; 
    height: 40px; 
    display: none; 
    margin-top: 4px; 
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

  .signature-image { 
    max-width: 140px; 
    height: 60px; 
    display: none; 
    margin-top: 6px; 
    position: static; 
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
  }

  .signature-text {
    font-weight: bold;
    font-size: 9px;
    margin: 2px 0;
    text-align: center;
  }

  .signature-line {
    width: 80%;
    border-top: 1px solid #000;
    margin: 6px 0;
    padding-top: 4px;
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

  .doc-footer {
    font-size: 12px;
    text-align: right;
    margin-top: 6px;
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
    body {
      background: #fff;
      padding: 0;
    }

    .pdf-page {
      width: 100%;
      min-height: 100vh;
      height: auto;
      margin: 0;
      padding: 15px;
      box-shadow: none;
      border: none;
    }

    .tg {
      width: 100% !important;
      display: table;
      font-size: 11px;
    }

    .tg .tg-title {
      font-size: 14px;
      padding: 12px 8px;
    }

    .tg .meta-inline {
      flex-direction: column;
      gap: 10px;
      align-items: flex-start;
    }

    .tg .meta-inline > span {
      width: 100%;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .tg .meta-inline input[type="text"] {
      flex: 1;
      min-width: 0;
    }

    .tg .meta-field {
      width: 100%;
    }

    .tg .meta-field input[type="text"] {
      flex: 1;
      min-width: 0;
    }

    /* Tabel tetap sebagai tabel, tapi dengan scrolling horizontal */
    .tg-wrapper {
      overflow-x: auto;
      -webkit-overflow-scrolling: touch;
    }

    .tg td, .tg th {
      font-size: 10px;
      padding: 6px 4px;
      min-width: 60px;
    }

    .tg .tg-subtitle {
      font-size: 9px;
      padding: 8px 2px;
      writing-mode: horizontal-tb;
    }

    .tg .tg-number {
      min-width: 30px;
    }

    .tg .tg-checkbox {
      min-width: 40px;
    }

    .tg td:nth-child(3) {
      min-width: 150px;
    }

    .tg input[type="text"]:not(.tg .meta-inline input):not(.tg .meta-field input) {
      width: 100%;
      font-size: 10px;
      padding: 4px;
      box-sizing: border-box;
    }

    .tg textarea {
      width: 100%;
      font-size: 11px;
      padding: 8px;
      box-sizing: border-box;
      min-height: 80px;
    }

    /* Signature section responsive */
    .signature-sections {
      flex-direction: column;
      gap: 25px;
      margin-top: 10px;
      padding: 15px 0;
    }

    .signature-section {
      width: 100%;
      padding: 15px;
      border: 1px solid #e0e0e0;
      border-radius: 8px;
      background: #f9f9f9;
    }

    .signature-section > div:nth-child(1) {
      font-size: 12px;
    }

    .signature-section > div:nth-child(2) {
      font-size: 11px;
    }

    .signature-section input[type="text"] {
      font-size: 11px;
      width: 90%;
      padding: 6px;
    }

    .signature-image {
      max-width: 180px;
      height: 80px;
    }

    .upload-button, .action-button {
      padding: 8px 12px;
      font-size: 12px;
      margin: 4px;
    }

    .signature-text {
      font-size: 12px;
      margin: 4px 0;
    }

    .signature-name {
      font-size: 11px;
    }

    /* Button container */
    .main-actions {
      padding: 20px 15px !important;
      display: flex !important;
      flex-direction: column;
      gap: 10px;
    }

    .main-button {
      display: block !important;
      width: 100% !important;
      padding: 14px !important;
      font-size: 15px !important;
      margin: 0 !important;
    }

    .doc-footer {
      font-size: 10px;
      margin-top: 15px;
      text-align: center;
    }

    /* Modal signature pad responsive */
    #sigPadModal > div {
      width: 90% !important;
      max-width: 420px;
      margin: 0 15px;
    }

    #sigCanvas {
      width: 100% !important;
      height: 180px !important;
    }
  }

  /* Tablet landscape optimization */
  @media (min-width: 769px) and (max-width: 1024px) {
    .pdf-page {
      width: 95%;
      padding: 15px;
    }

    .tg {
      width: 90%;
    }

    .tg td, .tg th {
      font-size: 11px;
      padding: 4px 2px;
    }
  }

  /* Desktop - Kembalikan ke normal */
  @media (min-width: 1025px) {
    .tg {
      display: table;
    }
    .tg tr {
      display: table-row;
    }
    .tg td, .tg th {
      display: table-cell;
    }
  }
</style>

<form id="ahuForm" method="post" onsubmit="return false;">
<div class="pdf-page">
  <table class="tg">
    <colgroup>
      <col style="width: 4%" />
      <col style="width: 6%" />
      <col style="width: 34%" />
      <col style="width: 9%" />
      <col style="width: 9%" />
      <col style="width: 9%" />
      <col style="width: 9%" />
      <col style="width: 10%" />
      <col style="width: 10%" />
    </colgroup>
    <thead>
      <tr>
        <th class="tg-header" colspan="9">
          <img src="" alt="Header" width="900px" height="150px" />
        </th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td class="tg-title" colspan="9">Monthly Service - AHU</td>
      </tr>
      <tr>
        <td class="tg-gap-line" colspan="9"></td>
      </tr>
      <tr>
        <td class="tg-meta" colspan="3">
          <div class="meta-inline">
            <span>Person In Charge: <input type="text" name="person_in_charge" style="background: transparent; border: none; width:150px; font-size: 12px;" required></span>
            <span>Date: <input type="text" name="date" value="<?php echo date('d/m/Y'); ?>" style="background: transparent; border: none; width:100px; font-size: 12px;" readonly></span>
          </div>
        </td>
        <td class="tg-subtitle" colspan="6">UNIT</td>
      </tr>
      <tr>
        <td class="tg-meta" colspan="3">
          <div class="meta-field">
            <span class="meta-label">Location:</span>
            <input type="text" name="location" style="background: transparent; border: none; flex:1; height:16px; font-size: 12px;" required>
          </div>
        </td>
        <td class="tg-subtitle">AHU 1-1</td>
        <td class="tg-subtitle">AHU 1-2</td>
        <td class="tg-subtitle">AHU 2-1</td>
        <td class="tg-subtitle">AHU 2-2</td>
        <td class="tg-subtitle">AHU 3-1</td>
        <td class="tg-subtitle">AHU 3-2</td>
      </tr>
      <tr>
        <td class="tg-number">1</td>
        <td class="tg-checkbox"><input type="checkbox" name="check[1]"></td>
        <td>Check and record the motor's ampere</td>
        <td><input type="text" name="ahu1_1[1]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu1_2[1]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_1[1]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_2[1]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_1[1]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_2[1]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
      </tr>
      <tr>
        <td class="tg-number">2</td>
        <td class="tg-checkbox"><input type="checkbox" name="check[2]"></td>
        <td>Check and record the motor's voltage</td>
        <td><input type="text" name="ahu1_1[2]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu1_2[2]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_1[2]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_2[2]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_1[2]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_2[2]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
      </tr>
      <tr>
        <td class="tg-number">3</td>
        <td class="tg-checkbox"><input type="checkbox" name="check[3]"></td>
        <td>Check and record water temperature (In - Out)</td>
        <td><input type="text" name="ahu1_1[3]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu1_2[3]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_1[3]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_2[3]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_1[3]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_2[3]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
      </tr>
      <tr>
        <td class="tg-number">4</td>
        <td class="tg-checkbox"><input type="checkbox" name="check[4]"></td>
        <td>Check and record air temperature</td>
        <td><input type="text" name="ahu1_1[4]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu1_2[4]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_1[4]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_2[4]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_1[4]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_2[4]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
      </tr>
      <tr>
        <td class="tg-number">5</td>
        <td class="tg-checkbox"><input type="checkbox" name="check[5]"></td>
        <td>Check for abnormal noise and vibration; lubricate the bearings if necessary</td>
        <td><input type="text" name="ahu1_1[5]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu1_2[5]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_1[5]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_2[5]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_1[5]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_2[5]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
      </tr>
      <tr>
        <td class="tg-number">6</td>
        <td class="tg-checkbox"><input type="checkbox" name="check[6]"></td>
        <td>Check the pulley alignment and condition of V-belt</td>
        <td><input type="text" name="ahu1_1[6]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu1_2[6]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_1[6]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_2[6]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_1[6]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_2[6]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
      </tr>
      <tr>
        <td class="tg-number">7</td>
        <td class="tg-checkbox"><input type="checkbox" name="check[7]"></td>
        <td>Check condition of coil surface</td>
        <td><input type="text" name="ahu1_1[7]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu1_2[7]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_1[7]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_2[7]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_1[7]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_2[7]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
      </tr>
      <tr>
        <td class="tg-number">8</td>
        <td class="tg-checkbox"><input type="checkbox" name="check[8]"></td>
        <td>Check condition of filter</td>
        <td><input type="text" name="ahu1_1[8]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu1_2[8]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_1[8]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_2[8]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_1[8]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_2[8]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
      </tr>
      <tr>
        <td class="tg-number">9</td>
        <td class="tg-checkbox"><input type="checkbox" name="check[9]"></td>
        <td>Check condition of drain pan</td>
        <td><input type="text" name="ahu1_1[9]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu1_2[9]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_1[9]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu2_2[9]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_1[9]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
        <td><input type="text" name="ahu3_2[9]" style="background: transparent; border: none; width:100%; text-align: center; font-size: 12px;"></td>
      </tr>
      <tr>
        <td class="tg-note" colspan="9">
          <span class="note-title">Note :</span>
          <textarea name="note" rows="5" style="width:100%; border:none; resize:none; background: transparent; font-size: 12px;"></textarea>
        </td>
      </tr>
      <tr>
        <td colspan="9" class="signature-container-cell">
          <div class="signature-sections">
            <div class="signature-block">
              <div class="signature-text">Diketahui Oleh,</div>
              <div class="signature-text">Customer</div>
              <div style="height: 30px; margin: 10px 0;"></div>
              <div style="margin: 6px 0;">
                <canvas id="signatureCanvasCustomer" style="border:1px solid #000; width:80px; height:40px; background:#fff; display:none;"></canvas>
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
              <div style="height: 30px; margin: 10px 0;"></div>
              <div style="margin: 6px 0;">
                <canvas id="signatureCanvasCompany" style="border:1px solid #000; width:80px; height:40px; background:#fff; display:none;"></canvas>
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
    </tbody>
  </table>

  <div class="doc-footer">DOC No. : 004-MPMR-SBI-24</div>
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
  
  const imgEl = document.getElementById('sig_img_' + activeSigTarget);
  imgEl.src = data;
  imgEl.style.display = 'block';
  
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
    const imgEl = document.getElementById('sig_img_' + target);
    imgEl.src = ev.target.result;
    imgEl.style.display = 'block';
    
    const name = document.getElementById('sign_name_' + target).value || '______________________';
    document.getElementById('sign_name_' + target + '_preview').textContent = name;
  };
  reader.readAsDataURL(file);
}

function clearSignature(target) {
  signatures[target] = null;
  const imgEl = document.getElementById('sig_img_' + target);
  imgEl.src = '';
  imgEl.style.display = 'none';
  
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

function applySignaturesToDocument() {
  console.log('applySignaturesToDocument: Starting signature application');
  try {
    ['customer','company'].forEach((t) => {
      const img = document.getElementById('sig_img_' + t);
      if (signatures[t] && img) {
        img.src = signatures[t];
        img.style.display = 'block';
      }
      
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

  try {
    applySignaturesToDocument();
    prepareForExport();

    const uploadButtons = document.querySelectorAll('.upload-button');
    const removedButtons = [];
    uploadButtons.forEach(btn => {
      const parent = btn.parentNode;
      parent.removeChild(btn);
      removedButtons.push({ button: btn, parent: parent });
    });

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('l', 'mm', 'a4');
    
    await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      logging: false
    }).then(canvas => {
      const imgData = canvas.toDataURL('image/png');
      pdf.addImage(imgData, 'PNG', 0, 0, 297, 210);
      pdf.save('Monthly_AHU_Report.pdf');
    }).finally(() => {
      removedButtons.forEach(item => {
        item.parent.appendChild(item.button);
      });
      
      restoreAfterExport();
      if (loading) loading.classList.remove('show');
    });
  } catch (error) {
    console.error('downloadPDF error:', error);
    alert('Error generating PDF: ' + error.message);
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

  try {
    applySignaturesToDocument();
    prepareForExport();

    const uploadButtons = document.querySelectorAll('.upload-button');
    const removedButtons = [];
    uploadButtons.forEach(btn => {
      const parent = btn.parentNode;
      parent.removeChild(btn);
      removedButtons.push({ button: btn, parent: parent });
    });

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('l', 'mm', 'a4');
    
    const blob = await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      logging: false
    }).then(canvas => {
      const imgData = canvas.toDataURL('image/png');
      pdf.addImage(imgData, 'PNG', 0, 0, 297, 210);
      return pdf.output('blob');
    });
    
    // Upload to server
    const formData = new FormData();
    formData.append('title', 'Monthly AHU Report Sumitomo');
    formData.append('pdf', blob, 'Monthly-AHU-Report-Sumitomo.pdf');
    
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
    removedButtons.forEach(item => {
      item.parent.appendChild(item.button);
    });
    
    restoreAfterExport();
    if (loading) loading.classList.remove('show');
    
  } catch (error) {
    console.error('submitReport error:', error);
    alert('Error submitting report: ' + error.message);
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
    applySignaturesToDocument();
    prepareForExport();

    const uploadButtons = document.querySelectorAll('.upload-button');
    const removedButtons = [];
    uploadButtons.forEach(btn => {
      const parent = btn.parentNode;
      parent.removeChild(btn);
      removedButtons.push({ button: btn, parent: parent });
    });

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('l', 'mm', 'a4');
    
    await html2canvas(element, {
      scale: 2,
      useCORS: true,
      allowTaint: true,
      logging: false
    }).then(canvas => {
      const imgData = canvas.toDataURL('image/png');
      pdf.addImage(imgData, 'PNG', 0, 0, 297, 210);
      pdf.output('dataurlnewwindow');
    }).finally(() => {
      removedButtons.forEach(item => {
        item.parent.appendChild(item.button);
      });
      
      restoreAfterExport();
      if (loading) loading.classList.remove('show');
    });
  } catch (error) {
    console.error('previewPDF error:', error);
    alert('Error previewing PDF: ' + error.message);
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
?>