<?php
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../includes/auth.php';
$csrfToken = $_SESSION['csrf'] ?? '';
$userName = $user['full_name'] ?? $_SESSION['full_name'] ?? 'Pengguna';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Service Report ASA Generator</title>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- CDN untuk html2pdf -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        @page {
            /* Samakan ukuran halaman dengan kanvas 612x792pt (Letter) agar tidak terpotong */
            size: 612pt 792pt;
            margin: 0;
        }
        
        * {
            box-sizing: border-box;
        }
        
        html, body { 
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
        }
        
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background-color: #f0f0f0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            scrollbar-gutter: stable both-edges;
        }
        
        /* Wrapper for responsive preview scaling */
        #reportWrapper { 
            transform-origin: top center; 
            transition: transform .2s ease;
            width: 612pt;
            max-width: 100%;
        }
        
        .document-container {
            position: relative;
            width: 612pt; /* Letter width in points */
            height: 792pt; /* Letter height in points */
            background-color: white;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin: 20px auto;
            overflow: hidden;
            box-sizing: border-box;
        }
        .document-content {
            position: relative;
            width: 100%;
            height: 100%;
            padding: 10pt;
            box-sizing: border-box;
        }
        .line {
            position: absolute;
            background-color: black;
        }
        .horizontal {
            height: 1px;
            transform-origin: left center;
        }
        .vertical {
            width: 1px;
            transform-origin: center top;
        }
        .thick {
            height: 2px;
            width: 2px;
        }
        .text {
            position: absolute;
            color: #000000;
            font-family: Arial, sans-serif;
        }
        .bold {
            font-weight: bold;
        }
        .small {
            font-size: 7pt;
        }
        .medium {
            font-size: 9pt;
        }
        .large {
            font-size: 13pt;
        }
        .signature-role {
            font-style: italic;
            font-size: 6pt;
            line-height: 1.2;
            display: block;
            text-align: center;
            z-index: 2;
        }
        input[type="text"], textarea {
            border: none;
            border-bottom: 1px dotted #000;
            background: transparent;
            padding: 0 0 0 3pt; /* Tambah padding kiri untuk geser text ke kanan */
            margin: 0;
            font-family: inherit;
            font-size: inherit;
            color: inherit;
            outline: none;
        }
        input[type="text"]::placeholder, textarea::placeholder {
            color: #999;
        }
        .readonly-field {
            cursor: not-allowed !important;
        }
        .mobile-input.readonly-field {
            background-color: #f1f5f9;
            border-color: #cbd5f5 !important;
            font-weight: 600;
            box-shadow: none !important;
        }
        .mobile-input.readonly-field:focus {
            box-shadow: none !important;
        }
        .doc-number-row {
            display: flex;
            align-items: center;
            gap: 4pt;
            white-space: nowrap;
        }
        .doc-number-row .doc-number-label {
            flex: 0 0 auto;
        }
        .doc-number-row .doc-number-value {
            flex: 1 1 auto;
            width: auto !important;
        }
        #Document.readonly-field {
            font-size: 6pt !important;
            letter-spacing: 0.25pt;
            min-width: 150pt;
            width: auto !important;
            white-space: nowrap;
        }
        #mobileDocument.readonly-field {
            font-size: 0.78rem !important;
            font-weight: 500;
            white-space: nowrap;
            letter-spacing: 0.01em;
        }
        .button-container {
            position: fixed;
            bottom: 20px;
            right: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            z-index: 1000;
            max-width: 250px;
        }
        .mobile-form-wrapper {
            width: 100%;
            max-width: 960px;
            margin: 0 auto;
            padding: 24px 16px 140px;
        }
        .mobile-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.12);
            padding: 28px;
            display: flex;
            flex-direction: column;
            gap: 28px;
        }
        .mobile-section {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .mobile-section h2 {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }
        .mobile-section p {
            margin: 0;
            color: #64748b;
            font-size: 0.85rem;
        }
        .mobile-field-grid {
            display: grid;
            gap: 16px;
        }
        .mobile-field-grid.two-col {
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        }
        .mobile-label {
            display: block;
            font-size: 0.9rem;
            font-weight: 600;
            color: #1f2937;
        }
        .mobile-input,
        .mobile-textarea {
            margin-top: 6px;
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-size: 0.95rem;
            background: #fff;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        .mobile-textarea {
            min-height: 110px;
            resize: vertical;
        }
        .mobile-input:focus,
        .mobile-textarea:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15);
        }
        .mobile-helper {
            font-size: 0.8rem;
            color: #94a3b8;
        }
        .mobile-signature-role {
            display: block;
            margin-top: 4px;
            font-size: 0.8rem;
            color: #475569;
        }
        .mobile-checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        .mobile-checkbox {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 999px;
            border: 1px solid #d1d5db;
            background: #fff;
            font-size: 0.85rem;
            font-weight: 600;
            color: #1f2937;
            cursor: pointer;
            transition: all .2s ease;
        }
        .mobile-checkbox input {
            display: none;
        }
        .mobile-checkbox.active {
            border-color: #2563eb;
            background: rgba(37, 99, 235, 0.12);
            color: #1d4ed8;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.18);
        }
        .mobile-sparepart-item {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .mobile-sparepart-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 700;
            color: #0f172a;
            font-size: 0.95rem;
        }
        .mobile-sparepart-remove {
            font-size: 0.8rem;
            color: #dc2626;
            cursor: pointer;
            border: none;
            background: transparent;
        }
        .mobile-photo-grid {
            display: grid;
            gap: 14px;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        }
        .mobile-photo-cell {
            position: relative;
            padding: 0;
            border-radius: 14px;
            overflow: hidden;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 120px;
        }
        .mobile-photo-cell.filled img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .mobile-photo-cell .mobile-photo-remove {
            position: absolute;
            top: 6px;
            right: 6px;
            background: rgba(239, 68, 68, 0.9);
            color: #fff;
            border: none;
            border-radius: 999px;
            font-size: 0.7rem;
            padding: 4px 8px;
            cursor: pointer;
        }
        .mobile-photo-cell.empty {
            flex-direction: column;
            gap: 6px;
            color: #94a3b8;
            font-size: 0.8rem;
            cursor: pointer;
            text-align: center;
        }
        .mobile-photo-cell.empty span {
            font-weight: 600;
            color: #64748b;
        }
        .mobile-photo-cell.empty::before {
            content: "+";
            font-size: 1.4rem;
            font-weight: 600;
            color: #94a3b8;
        }
        .mobile-photo-empty {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 120px;
            border: 1px dashed #cbd5f5;
            border-radius: 12px;
            background: #f8fafc;
            color: #94a3b8;
            font-size: 0.85rem;
        }
        .mobile-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .mobile-actions button {
            width: 100%;
            padding: 14px 18px;
            border-radius: 12px;
            border: none;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .mobile-actions button.primary {
            background: #2563eb;
            color: #fff;
        }
        .mobile-actions button.secondary {
            background: #111827;
            color: #fff;
        }
        .mobile-actions button.ghost {
            background: #e2e8f0;
            color: #1e293b;
        }
        .mobile-actions button:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 28px rgba(15, 23, 42, 0.18);
        }
        .mobile-hidden {
            display: none !important;
        }
        .signature-container {
            position: absolute;
            width: 151.18pt;
            height: 60pt;
            background: transparent;
            z-index: 1;
        }
        .signature-name-input {
            position: absolute;
            width: 150pt;
            border: none;
            border-bottom: none;
            background: transparent;
            font-size: 7pt;
            color: #000;
            text-align: center;
            outline: none;
            padding: 0;
            z-index: 2;
        }
        #signatureCustomerContainer {
            top: 650pt;
            left: 87pt;
        }
        #signatureCustomerContainer,
        #signatureCustomerContainer canvas,
        #signatureCustomerContainer img {
            width: 122.78pt;
        }
        #signatureTechnicianContainer {
            top: 650pt;
            left: 390.9pt;
        }
        #signatureTechnicianContainer,
        #signatureTechnicianContainer canvas,
        #signatureTechnicianContainer img {
            width: 132.86pt;
        }
        .signature-container canvas,
        .signature-container img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 60pt;
        }
        body.pdf-export {
            background: #ffffff;
        }
        body.pdf-export .header-logo img,
        body.pdf-export #header-image {
            max-height: 300pt !important;
            width: auto !important;
            height: auto !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        body.pdf-export .signature-container {
            position: absolute !important;
            width: auto !important;
            height: 60pt !important;
            margin: 0 !important;
        }
        body.pdf-export #signatureCustomerContainer {
            top: 650pt !important;
            left: 87pt !important;
        }
        body.pdf-export #signatureTechnicianContainer {
            top: 650pt !important;
            left: 390.9pt !important;
        }
        body.pdf-export .signature-container canvas,
        body.pdf-export .signature-container img {
            position: absolute !important;
            width: 100% !important;
            height: 60pt !important;
        }
        body.pdf-export #signatureCustomerContainer,
        body.pdf-export #signatureCustomerContainer canvas,
        body.pdf-export #signatureCustomerContainer img {
            width: 122.78pt !important;
        }
        body.pdf-export #signatureTechnicianContainer,
        body.pdf-export #signatureTechnicianContainer canvas,
        body.pdf-export #signatureTechnicianContainer img {
            width: 132.86pt !important;
        }
        @media (min-width: 1024px) {
            .mobile-form-wrapper { display: none; }
        }
        @media (max-width: 1023px) {
            body {
                display: block;
                background: #e2e8f0;
                padding-bottom: 140px;
            }
            #reportWrapper {
                position: absolute;
                left: -9999px;
                top: auto;
                width: 1px;
                height: 1px;
                overflow: hidden;
            }
            .button-container {
                position: absolute;
                left: -9999px;
                top: auto;
                width: 1px;
                height: 1px;
                overflow: hidden;
            }
            .button-container .action-button {
                display: none;
            }
            .signature-container {
                position: relative !important;
                top: 0 !important;
                left: 0 !important;
                width: 100% !important;
                height: auto !important;
            }
            .signature-container canvas,
            .signature-container img {
                position: relative !important;
                width: 100% !important;
                height: auto !important;
            }
            .signature-upload,
            .signature-remove {
                position: static;
                width: 100%;
                margin-top: 8px;
                height: auto;
                font-size: 0.9rem;
                padding: 10px 12px;
                border-radius: 10px;
            }
            .signature-remove {
                background: #ef4444;
                color: #fff;
            }
        }
        .action-button {
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            white-space: nowrap;
        }
        .action-button:hover {
            background-color: #45a049;
        }
        .action-button.preview {
            background-color: #2196F3;
        }
        .action-button.preview:hover {
            background-color: #0b7dda;
        }
        .checkbox-container {
            position: absolute;
            width: 10px;
            height: 10px;
            /* only reduce border thickness and make it slightly muted */
            border: 0.9px solid rgba(0,0,0,0.6);
            cursor: pointer;
            display: flex;
            justify-content: center;
            align-items: center;
            box-sizing: border-box;
            background: transparent;
        }
        .checkbox-container.checked::after {
            content: "✓";
            /* restore original checkmark sizing/weight so the mark itself isn't visually heavier */
            font-size: 8pt;
            line-height: 1;
            font-weight: 400;
            color: #000;
        }
        .signature-canvas {
            border: 1px solid #000;
            position: absolute;
            width: 151.18pt;
            height: 60pt;
            background-color: #fff;
            cursor: crosshair;
        }
    /* ensure signatures render above template lines and text */
    .signature-canvas, .signature-image { z-index: 50; }
        /* Tombol upload & hapus hanya distyling saat berada di area button-container */
        .button-container .signature-upload,
        .button-container .signature-remove {
            position: static;
            margin-top: 5px;
            margin-bottom: 5px;
            left: unset;
            top: unset;
            width: auto;
            height: auto;
            display: inline-block;
        }
        .signature-image {
            display: none;
            position: absolute;
            width: 151.18pt;
            height: 60pt;
            object-fit: contain;
        }
        .signature-upload {
            position: absolute;
            width: 151.18pt;
            height: 24pt;
            background: #f7f7f7;
            z-index: 2;
            padding: 2pt 0;
            font-size: 8pt;
        }
        .signature-remove {
            position: absolute;
            background: #f44336;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 2pt 10pt;
            cursor: pointer;
            font-size: 8pt;
            width: 80pt;
            height: 18pt;
            left: 35pt;
            top: 62pt;
            z-index: 3;
        }
        .signature-remove.tech {
            left: 35pt;
            top: 62pt;
        }
        /* Header tunggal ditaruh di tengah */
        .header-logo {
            position: absolute;
            top: 35pt;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
            width: auto;
            max-width: 500pt;
            padding: 0;
        }
        .header-logo img {
            display: block;
            max-width: 100%;
            max-height: 300pt;
            width: auto;
            height: auto;
            object-fit: contain;
            background: transparent;
            padding: 0;
            margin: 0;
        }
        #header-image {
            position: static;
            top: auto;
            left: auto;
            transform: none;
            width: auto;
            height: auto;
            max-height: 300pt;
            z-index: 1;
            object-fit: contain;
            background: transparent;
            padding: 0;
            margin: 0;
        }
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: rgba(15, 23, 42, 0.82);
            backdrop-filter: blur(2px);
            padding: 40px;
            box-sizing: border-box;
            align-items: center;
            justify-content: center;
            overflow: auto;
        }
            @media (max-width: 768px) {
                .modal {
                    padding: 16px;
                }
                .modal-content {
                    width: 100%;
                    height: calc(100vh - 48px);
                    border-radius: 12px;
                }
                .close {
                    top: 12px;
                    right: 16px;
                    font-size: 28px;
                }
            }
        .modal-content {
            display: block;
            width: min(92vw, 1040px);
            height: min(92vh, 1350px);
            border: none;
            border-radius: 18px;
            background: #ffffff;
            box-shadow: 0 28px 70px rgba(15, 23, 42, 0.45);
        }
        .close {
            position: absolute;
            top: 24px;
            right: 32px;
            color: #f8fafc;
            font-size: 34px;
            font-weight: 600;
            cursor: pointer;
            line-height: 1;
        }
        #sparepart-table-wrapper {
            position: absolute;
            top: 540pt;
            left: 65pt;
            width: 306.27pt; /* sejajar dengan garis (65.4 -> 371.67) */
        }
        #sparepart-table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
            table-layout: fixed; /* agar kolom persis */
            font-size: 7pt;
        }
        #sparepart-table thead { display: none; }
        #sparepart-table th, #sparepart-table td {
            border: none; /* garis sudah disediakan oleh template */
            padding: 0; /* hindari geser tinggi */
            text-align: center; /* isi ke tengah */
            height: 7.8pt; /* selaras dengan jeda garis 540.2 -> 548 -> ... */
            line-height: 7.8pt;
            vertical-align: middle;
        }
        /* Definisi kolom mengikuti garis vertikal: 65.4 | 87 | 238 | 275.9 | 371.7 */
        #sparepart-table col:nth-child(1) { width: 21.6pt; }  /* No. */
        #sparepart-table col:nth-child(2) { width: 151pt; }  /* Item */
        #sparepart-table col:nth-child(3) { width: 37.9pt; }  /* Qty */
    #sparepart-table col:nth-child(4) { width: 95.8pt; } /* Description */
    /* Input rapih dan transparan */
    .sp-input { width: 100%; background: transparent; border: none; padding: 0; margin: 0; font-size: 7pt; height: 7.8pt; line-height: 7.8pt; text-align: center; outline: none; box-sizing: border-box; }
        .sp-cell { display: flex; align-items: center; gap: 2pt; }
        .sp-remove { background: transparent; border: none; cursor: pointer; font-size: 8pt; line-height: 1; padding: 0 2pt; }
        #add-sparepart-row {
            font-size: 8pt;
            margin-top: 2pt; /* agak didekatkan tapi tetap di bawah garis */
            margin-bottom: 0;
        }
    /* Page 2: Photo Documentation */
    .photo-grid { position: absolute; display: grid; grid-template-columns: repeat(2, 1fr); grid-auto-rows: 90pt; gap: 6pt; max-height: 640pt; overflow: hidden; }
    .photo-item { position: relative; width: 100%; height: 100%; border: 1px solid #ccc; background: #fdfdfd; display: flex; align-items: center; justify-content: center; }
    .photo-item img { max-width: 100%; max-height: 100%; object-fit: cover; }
    .photo-remove { position: absolute; top: 2pt; right: 2pt; background: rgba(244,67,54,0.9); color: #fff; border: none; border-radius: 2pt; padding: 0 4pt; font-size: 8pt; cursor: pointer; display: none; }
    .photo-item:hover .photo-remove { display: block; }
    /* Table version */
    .photo-table { position: absolute; border-collapse: collapse; table-layout: fixed; background: transparent; }
    .photo-table td { width: 50%; height: 90pt; border: 1px solid #000; padding: 0; vertical-align: middle; text-align: center; background: #fdfdfd; position: relative; }
    .photo-table img { max-width: 100%; max-height: 100%; object-fit: cover; display: block; margin: 0 auto; }
    .photo-table .cell-remove { position: absolute; top: 2pt; right: 2pt; background: rgba(244,67,54,0.9); color: #fff; border: none; border-radius: 2pt; padding: 0 4pt; font-size: 8pt; cursor: pointer; display: none; }
    .photo-table td:hover .cell-remove { display: block; }

    @media print {
            body {
                background-color: white;
            }
            .document-container {
                box-shadow: none;
                margin: 0;
                width: 100%;
                height: 100%;
            }
            .button-container,
            .signature-upload,
            .signature-remove,
            #add-sparepart-row,
            .sp-remove,
            .cell-remove { display: none !important; }
            input, textarea {
                border: none;
            }
            .signature-canvas {
                display: none;
            }
            .signature-image {
                display: block !important;
                object-fit: contain;
            }
            .photo-table td { border-color: #000 !important; }
            /* Reduce thickness and visual weight of template lines and checkboxes for print/PDF */
            .line.horizontal, .line.vertical { 
                /* make template lines thinner in print */
                height: 0.6pt !important; 
                width: auto !important;
                background-color: rgba(0,0,0,0.85) !important;
            }
            .line.vertical { width: 0.6pt !important; }
            .line.thick { height: 1pt !important; }
            .checkbox-container {
                /* make print border even thinner and slightly muted so checkmark stands out */
                border-width: 0.5pt !important;
                border-style: solid !important;
                border-color: rgba(0,0,0,0.55) !important;
                background: transparent !important;
            }
            .checkbox-container.checked::after { font-size: 8pt !important; font-weight: 400 !important; color: #000 !important; }
            /* Make signature borders lighter in print */
            .signature-image, .signature-canvas { border-width: 0.7pt !important; border-color: rgba(0,0,0,0.85) !important; }
        }
    </style>
</head>
<body>
    <div id="mobileFormWrapper" class="mobile-form-wrapper">
        <div class="mobile-card">
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div class="space-y-1">
                    <h1 class="text-2xl font-bold text-slate-900">Service Report GMS</h1>
                    <p class="text-sm text-slate-500">Isi data laporan dengan nyaman di perangkat mobile. Template PDF tetap mengikuti layout original.</p>
                </div>
                <div class="text-sm text-slate-500">
                    <span class="block">Pengguna aktif</span>
                    <span class="font-semibold text-slate-800"><?= htmlspecialchars($userName) ?></span>
                </div>
            </div>

            <form id="mobileForm" class="space-y-10" autocomplete="off">
                <section class="mobile-section" id="mobile-report-meta">
                    <div>
                        <h2>Informasi Laporan</h2>
                        <p>Nomor surat, jadwal dan teknisi.</p>
                    </div>
                    <div class="mobile-field-grid two-col">
                        <label class="mobile-label">Nomor Report (WR)
                            <input type="text" id="mobileReportNumber" class="mobile-input readonly-field" placeholder="WR - ASA-250001" data-sync="#reportNumber" readonly aria-readonly="true">
                            <span class="mobile-helper">Nomor dibuat otomatis, tidak perlu diubah.</span>
                        </label>
                        <label class="mobile-label">Nomor Dokumen
                            <input type="text" id="mobileDocument" class="mobile-input readonly-field" value="FM-QHSE-ASA-03-01 - Rev.00" data-sync="#Document" readonly aria-readonly="true" title="Nomor dokumen ditetapkan">
                            <span class="mobile-helper">Nomor dokumen tetap sesuai standar, tidak bisa diubah.</span>
                        </label>
                        <label class="mobile-label">Start Date
                            <input type="date" id="mobileDateField" class="mobile-input" data-sync-date="#dateField">
                            <span class="mobile-helper">Value will be formatted automatically when entering PDF.</span>
                        </label>
                        <label class="mobile-label">End Date
                            <input type="date" id="mobileEndDateField" class="mobile-input" data-sync-date="#endDateField">
                            <span class="mobile-helper">Value will be formatted automatically when entering PDF.</span>
                        </label>
                        <label class="mobile-label">Arrival Time
                            <input type="time" id="mobileArrivalTime" class="mobile-input" data-sync="#arrivalTime">
                        </label>
                        <label class="mobile-label">Completion Time
                            <input type="time" id="mobileCompletionTime" class="mobile-input" data-sync="#completionTime">
                        </label>
                        <label class="mobile-label">Technician Leader
                            <input type="text" id="mobileTechnicianName" class="mobile-input" placeholder="Technician Name" data-sync="#technicianName">
                        </label>
                    </div>
                </section>

                <section class="mobile-section" id="mobile-customer-info">
                    <div>
                        <h2>Data Customer</h2>
                        <p>Lengkapi identitas pelanggan dan PIC.</p>
                    </div>
                    <div class="mobile-field-grid two-col">
                        <label class="mobile-label">Customer
                            <input type="text" id="mobileCustomerName" class="mobile-input" placeholder="Nama Customer" data-sync="#customerName">
                        </label>
                        <label class="mobile-label">Alamat
                            <input type="text" id="mobileCustomerAddress" class="mobile-input" placeholder="Alamat Customer" data-sync="#customerAddress">
                        </label>
                        <label class="mobile-label">Attention / PIC
                            <input type="text" id="mobilePicName" class="mobile-input" placeholder="Nama PIC" data-sync="#picName">
                        </label>
                        <label class="mobile-label">Telepon
                            <input type="tel" id="mobilePhoneNumber" class="mobile-input" placeholder="Nomor Telepon" data-sync="#phoneNumber">
                        </label>
                    </div>
                </section>

                <section class="mobile-section" id="mobile-activity">
                    <div>
                        <h2>Activity Check List</h2>
                        <p>Pilih lebih dari satu bila diperlukan.</p>
                    </div>
                    <div class="mobile-checkbox-group">
                        <label class="mobile-checkbox" data-checkbox="#checkbox1">
                            <input type="checkbox" id="mobileActivity1">Installation
                        </label>
                        <label class="mobile-checkbox" data-checkbox="#checkbox2">
                            <input type="checkbox" id="mobileActivity2">Cleaning / Maintenance
                        </label>
                        <label class="mobile-checkbox" data-checkbox="#checkbox3">
                            <input type="checkbox" id="mobileActivity3">Repair / Troubleshooting
                        </label>
                    </div>
                </section>

                <section class="mobile-section" id="mobile-unit">
                    <div>
                        <h2>Deskripsi Unit</h2>
                        <p>Informasi perangkat atau area kerja.</p>
                    </div>
                    <textarea id="mobileUnitDescription" class="mobile-textarea" placeholder="Tuliskan deskripsi unit" data-sync="#unitDescription"></textarea>
                </section>

                <section class="mobile-section" id="mobile-problem">
                    <div>
                        <h2>Problem / Issue</h2>
                        <p>Catat masalah yang ditemukan di lapangan.</p>
                    </div>
                    <textarea id="mobileProblemIssue" class="mobile-textarea" placeholder="Deskripsi masalah" data-sync="#problemIssue"></textarea>
                </section>

                <section class="mobile-section" id="mobile-action">
                    <div>
                        <h2>Action</h2>
                        <p>Langkah perbaikan atau tindak lanjut.</p>
                    </div>
                    <textarea id="mobileActionTaken" class="mobile-textarea" placeholder="Tindakan yang dilakukan" data-sync="#actionTaken"></textarea>
                </section>

                <section class="mobile-section" id="mobile-notes">
                    <div>
                        <h2>Notes</h2>
                        <p>Catatan tambahan atau temuan khusus.</p>
                    </div>
                    <textarea id="mobileNotes" class="mobile-textarea" placeholder="Catatan tambahan" data-sync="#notes"></textarea>
                </section>

                <section class="mobile-section" id="mobile-sparepart">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2>Sparepart / Material</h2>
                            <p>Kelola daftar suku cadang yang digunakan.</p>
                        </div>
                        <button type="button" id="mobileAddSparepart" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                            + Tambah Baris
                        </button>
                    </div>
                    <div id="mobileSparepartList" class="flex flex-col gap-4"></div>
                    <p class="mobile-helper">Maksimal 10 baris. Data otomatis tersimpan ke template PDF.</p>
                </section>

                <section class="mobile-section" id="mobile-signatures">
                    <div>
                        <h2>Tanda Tangan</h2>
                        <p>Gunakan area berikut untuk tanda tangan atau upload gambar.</p>
                    </div>
                    <div class="grid gap-6 md:grid-cols-2">
                        <div class="flex flex-col gap-3">
                            <span class="text-sm font-semibold text-slate-700">Customer</span>
                            <div id="mobileCustomerSignatureTarget" class="flex flex-col gap-3"></div>
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <button type="button" class="w-full rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100" data-trigger="#customerSignatureUpload">Upload Tanda Tangan</button>
                                <button type="button" class="w-full rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-100" data-clear="#clearSignatureCustomer">Hapus</button>
                            </div>
                            <label class="mobile-label">Nama Penanda Tangan
                                <input type="text" id="mobileCustomerSignatureName" class="mobile-input" placeholder="Full Name" data-sync="#customerSignatureName">
                                <span class="mobile-signature-role">(Customer)</span>
                            </label>
                        </div>
                        <div class="flex flex-col gap-3">
                            <span class="text-sm font-semibold text-slate-700">Teknisi</span>
                            <div id="mobileTechnicianSignatureTarget" class="flex flex-col gap-3"></div>
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <button type="button" class="w-full rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100" data-trigger="#technicianSignatureUpload">Upload Tanda Tangan</button>
                                <button type="button" class="w-full rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-100" data-clear="#clearSignatureTechnician">Hapus</button>
                            </div>
                            <label class="mobile-label">Nama Penanda Tangan
                                <input type="text" id="mobileTechnicianSignatureName" class="mobile-input" placeholder="Full Name" data-sync="#technicianSignatureName">
                                <span class="mobile-signature-role">(Teknisi PT. Artha Solusi Aditama)</span>
                            </label>
                        </div>
                    </div>
                </section>

                <section class="mobile-section" id="mobile-photos">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2>Photo Documentation</h2>
                            <p>Upload foto sebelum dan sesudah pekerjaan.</p>
                        </div>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <button type="button" class="rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700" data-trigger="#beforePhotosUpload">Upload Before</button>
                            <button type="button" class="rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700" data-trigger="#afterPhotosUpload">Upload After</button>
                        </div>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-600">Before</h3>
                        <div id="mobileBeforePhotos" class="mobile-photo-grid"></div>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-600">After</h3>
                        <div id="mobileAfterPhotos" class="mobile-photo-grid"></div>
                    </div>
                </section>

                <section class="mobile-section" id="mobile-actions">
                    <h2>Export &amp; Submit</h2>
                    <div class="mobile-actions">
                        <button type="button" class="secondary" id="mobilePreviewBtn">Preview PDF</button>
                        <button type="button" class="ghost" id="mobileSubmitBtn">Submit Report</button>
                    </div>
                    <p class="mobile-helper">Semua tombol di atas memakai template PDF asli tanpa perubahan.</p>
                </section>
            </form>
        </div>
    </div>

    <div id="reportWrapper">
    <div class="document-container" id="serviceReport">
        <div class="document-content">
            <div class="header-logo">
                <img id="header-image" alt="PT. Artha Solusi Aditama" src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAmEAAABcCAYAAAAmjmIRAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAAJcEhZcwAADsMAAA7DAcdvqGQAAKC6SURBVHhe7V0HeB3Fub136+336qr33nt1wdgY9yZLtuTee5Os7m6ZYnrvhBYIAUJIQoBA6Amd0EkIaQTSIAUSeGkkJOw7Z7R7uZIl2/SXvD3fN9/MTvmn7szZmdkZhw0bNmzYsGHDhg0bNmzYsGHDhg0bNmzYsGHDhg0bNmzYsGHDhg0bNmzYsGHDhg0bNmzYsGHDhg0bNmzYsGHDhg0bNmzYsGHDhg0bNmzYsGHDhg0bNmzYsGHDhg0bNmzYsHEI3G53GtSJmqZdoSjKjZIkfQ36V/x+/xXBYPBk6NvhVmh6t2HDhg0bNmzYsPFJAASrQ9NUA+TLkGXZcDqdwkydSlFkw+/3Xm56t2HDhg0bNmzYsPEJAHxLuUOSZBAwBaRLMmAnSBjtqBwOpwGi9hTsPSKEDRs2bNiwYcOGjY8LrUTVPL9yyrohQZGEcfZLzIg5FENygphBd+net1SHWm4GsmHDhg0bNmzYsBENl8uVrkrSCu7zMq1GgjMlJSXWpXm7JEn9myyphiJpYtbL6XSAfEmG5JAMGQRMgdIV1789Ln+PGfaIiI2N9ZtGGzZs2LBhw4aN/2rIXq9roSrL31NkzVBl93c8nvhK082C7FW9FX6XZ6VLVi/waK4HXbLyluZ0Gh5FMTyqImbAHJJkOLgfTHKCjIGQORwGiJ3hUtSfyU75PJ8nuDbWF1tkyhyEfodDilHVBX6X+o3YgGsJrOQBFxs2bNiwYcOGjf8yeDyeZEVxX65p7j/Lsmooqstwyi5DVr0/kjXPzJiYmKDL5Vrm9fpv1RTXz1SQNJfiNTTZY8hO3fDofiPgDRoet+9tVQ/80ukK/syheX8h6d53FJfn37KuG7LE5Umnoam6ARmGLrtfcmueL2s+d7MjzeG2kuJTPP0eSfmTDhLnd6vvaJp8gc/nizPdbdiwYcOGDRs2/jvgcvnGybLrKSjDKSmGrGiGBCImgyg5Jd3Qdf2vbrf6qqqo70l4lpWg4ZACbzul8LOynHCRJMWtcSvhUeGwO83rcCRCZILD4Yt3OLzQHUkOXc9zaJ5ZIGVdmtt/veIK/EiWvX9VVb+hksRp8rvBWP8LIIJ9IHO3aE7X+7oDRM2pGIpTQvwuw+X1fM/l948RCbZhw4YNGzZs2PgPh+r3hpa5dO+vJEkznCA9kiKJJcSBPV2yIYOUKTDrqgSz9k+n0/eoQ4rb43DEj0V4rzu9MUXJa5rgLl/aqJcs2aAVLdwvZ84/Xc1ccJqc3nS6M3XWCY60qau1nOkzlczJox3+oliEcwUS0qe4A8lnyK7gU5rufp/HW2gqiR8UN/hLbpCvIMweQ5FchgZ7r1v9WdCtNYmU27Bhw4YNGzZs/KdCVdVaTdF+R7KlKMoA+ZIchoMEDDqPmOBGe011/0NRPN/QtGBLwBEI65nTskLFC7f7S1bcpOcv+55atOpPSuna99WaNkMb1WPo1R2Gq7zdcFe0G1rpZpjXG66Slf90lSz5nb900Xe0ojmXyZnHNzsyJ7jc7vQUVY1ZoCr+b0ti+VM2HDL3kymGw+EG8fMbEnTVqRoexWl4delNr1ddambBhg0bNmzYsGHjPw9e1VsqS9LPOAMlcQM9iZfiMJwylSyWI1XV84Csh6f6kmvj/HlzRrsK5n3dVbz8DV/FRsMDsuWr6zHUqk5Dq99haKP3GM7anYZav9NwN+wytNo+w1W3x1Cq4Fa909CregxX2TbDV7/V0MqW/M1dseBltajxLFdOa4bDkRlyaMF5Dk1/0amTiHE2TgMJ9BuKw2eoDtXQkUYNBNGlKa+CQNpHXdiwYcOGDRs2/mOhuTTXNbJTMmSQG3HKvSIbTkUzHIrv1w4l2MkN+aGilgnu4sV3uMtX/9td22Ho9b2GUtMDYtVluKs7QcY6DXdtN8gW3Bp2gIR1Gkpdu6E1wB+ImFa311Aq9xpa1T7422fotTsMicStZruhVmw2PIVr/+jNWXSmltVY6Ag7Au5Q6GzVpb8lOWRD494whxtEzIU0qoYCcujz+R71er3ce/Z5wWnqHxeflBwbHx12HXy2YHnbZf7pQzL1/2+w2pbdxmz8Z8CjetaqTuUfMveD8Ywv1W84tNBjDiU8ypE2K9VXMPdCX9mqv+rV2w0JxEuq22046/caDpArtRYErGLjP92Fy34ZU73+1/6yVb9xl67+hVy89BdK+dJfyEVQhat+oRRv+KVW2v4rd3nP62p595/Vip2GDmImc3asYb+hVvUZ7oo2w1285KdKzuRNjry8gO4JTJNlz/clh2ZIDtVwgow5JZchqS7D5fLsNpP/eeDjvtx252DDxkfHh31//i+REabdfv9t2LDxAeKCcdWqU/stiY7D6TUcetxXHd6ERL1w3kRX0aIX3eXrDa2qw5Cq+wxn3X7D0dBvOEbtM6SGXsNVs9lwFS/8ur94Xn44v6nYl9dY4iuYV6RlzitypEwrdMROLHSkNBZqmYtht7xYK9xU6CprWyoVbn7DXbPL8NT3G87qPYazYa+hjdpleOt7DE/h8n/48ubfGC5vTtM0f4Gk+e5zKi7DIStQmiFr7t/5fD6eL/Z5dWYup9N5AtR3oZ6AelySpCegHpdl+Unoz8HPs6qqPu71eq9zuVxdwWAwZyDoAHgILfzewDAI/z2Yn9M07XlFUZ61ZJrqCbg9Zcp8Ds/PMA6Yn4DfDuif2PlpSG8FtKugvMLiMEAa5iMt98Io0kjdMkM9DfUc0vw8FPPzDZTB+TBzH18K1FBM1HXdkvM088qwNMOOZSsUzE9a5UT5cGe50P4hmDNgXg3zg1APw8x0ROoGYVhm9Mf8xcOuH/p36AaZdH8cyir3J1AW34X7mVABqMMCMtajLnaYjx8b3KcZCoUuhc70POfxeL6CtDVnZma66A4zf0ypovkwiEWZL4DfLyN9ov2wbUHmI263+yyYx8OPNuD1EORCPUjFsmAZQbFtP456ehIyHobbA1DzoQ4Hpvcs+H8IStQh0vOYJRNuj0A9ALmz6ZlA2ubg+Tv0b9bLU/D/EPyzvgYBfhuQxwuhPwv35+D/BpQVZakDPhyLoWqgnHCbAjl3w9+j0J+EEvkxdbarh1AmzDP/5v6oWAfVPWA8PBDfqcjjA4j/eywXWFl9B9vpM7AX9YX8fRVlsBdm/gQl6n8oeLQQtFsR5iEo8S5Sp4I8tmXmmfU1Hv1RKezupD3sWLbiXYJinKI8GB6K7iId8Ev1jBnmUaRnLtyHg9Ufr4Q6qgO5keeTIfc7Zh2IOkd6qZiGA/QiPB4eWZDB9vUow9EMndfjPYJyu8UcKw4L+BuNMJfCqA/Y2LDx2cAZHx/vC7hDV6pO/X1FDvxb1mKvhL1fzZ21wV2y4o96TbfhBFnSoNSanYZUtxeEiURspyHXtRtqyeK/ONInLRwQd5SIHet3lyy/01W+zVAqOg2tYTdk9hqOul5DrtltaOUgY2WdhjdvyfOBnBl1Dp8jTgkEbpM03kHpNLweL18wZUDY5wJ2Nni3fcXoAG9DxyR+asDLT/UeOpIfQH8Jdn+H2UBHysNr/4bO6yK/388/Qx2BQCAMu1cYBvp7kPEj6OwMv88wtEenIJaH4f0NPIvOEIPga2YY3sN5AWV9gjgDsv8GPTIoHgbsrMLwvw/5ZJ4jd4XC/DrTaqrXmAcqmN+HegV5WA+/LENRh/DfCnsRFrJ+yzKAIsn6jWkn3Ezz96FT7oson7cpl+UEvxxsOUjFQd4JZvmIeKkj3LfhRnLBGxg4M0KimYGwFzE8ZZtppN/r4ZYP5YM6EtHXERfr7WWY0wesPhrS0tLcKJuTkJ5/QObfYcV2xLy+jHb2DgbQJ+E+He53wm2qCHQoPPC/GX4i7QT6r800fh9tUZQp1L/glwRoGvSheWS9hOA2Gf7+ArOQw/Jh/cA8h+5QRxqwxHsCNRphOcgKGZaCPUlctBzWC83peLfONuvlYei1sKMcCy6Uw1lwe4/pg6yXYMdyegnmt+H/bsQ1G2aW03QRYoBwhuC2Fnn4I9NCxThA4l5HufDoG6blI82aJSYmetHOvoc4f8LHAdvDgu0vC/5vNvMp0mLqP4E96+sVKLYDpvU96E9Db4E+lDwzzUGoBii2GdHmzTy+i+cNKM94uKnQJ6At/Q/k0u1/zDIjiX2F/hmWbqb+c+gs1xeg3rDcUfZbIWskuOGPH08/hXm4D66hYDmkIcxVlM90Mw4q1NNriCtvwNth0Uv/Zp4M5I9l+D+Q1Qg3lssRxwqEuxjqrwjL98GGjc8Gra2tctAbPNmluP7tlDyGU469yuFLjpPym/bKpSv+rlZ3GBL3btXuM7TaEwy5ag+IUp/hqOdyJIhZdbsh5y142ZE2NSwE1s72xJYtqvNUtlYFK9dVectWVHjyl1V6yxZVBMuba+JL5vCFEp2ct3BJt1qy8V963S5Drt0FmSRhPSB8O0H29ht69T7DVdFtqAVLX3Vkz5yFXi5Bcrm/pUqK4dfcfw77g6sp53NCZNDCy7/IevlN/WHzqiV+wc1GR/Jj2sPMToWKJNeVmZkZQifBjuoH0FuSk5PFpebBYDAGzz+jPIYxO6Q2uplIgfvFlAU/55h2HxvofJKRzh8zXqgvwmrYr+5hkItwHAQj6YW+lg4mUmHXDv0tyjbL6D10kpylsDCfbsjTNTCXDFgJrKR/q/wQhsTBOtCXV2uNQzjOHr4Pt8itDjBXwf73MEbC4nnYr3eUZSHjpqJfM/2cJToqINwchHuXaUDYNab1R4GEtOxh/Ej/m8gbZw2tWQA/iMJ8uH0Xg5IYrBHvRNMtGn7IuJZ5Mf38D9QBhCH5tFCO9N5EP8wv1P9A9jbT7RBA3v1Mk+mXZcOZxI+Cs6Cs9syB/PmSkpKhZCLyXiFNaYjvp8jHItMqAqT9IPOHMifZp7tVTiRCopxgtt63YwecImC7/qaVDirIOn/A6WNhklVGkLnMtDsikN5mhCGZFOmF+XW8i1ZbJnFifp6BP9FGYf4n7PZDDTuLifCnMQ0wCgUzP2asmUFHTEzMWMj4A/L8ANrYBFiJskPcfJf+xHQwPPS/4nkK3UyUwJ7lxndtg2k3HCaybsy0fpg+mnn+K5SoE5aFaR6xbZrwMI9oT3+C2WqjjP866EdLqDMR3y+gM+xFUJHysmHjUwU6ukZdc/9NU32GU4m51ZtYkSDlNO11lK7+J/d7OeoH/nRUQMTUmhMNR80Bw9nQI/aCSTW7DXdll6HlLbnCFOfw57f2eEpXveau3PiKVLLh53LxhlfUwrWvKMUrfqqWLn7VW9DyVChrZib9hkuXF2uVbX+U6/YYct0+EY+zrhd6L0jfTsjfA30P4u4x1JJlv5bzZkxxxaSke9TAE26HagRd/jeSY+KPERF/jkAnsYQdDpXZeT085IeBFri9b7njZf8rOgx+bXnQCT4HxSuZopECv/wCteSxY+gccIqAHc9d8PcF8/ljA2naAPUPxolO9Pfo9DkTdDQohvoRVCS9yOMhX8pwO4cdK93NsuBsZhLdYLcEisuPMXyOAmfMrMGEiiRsqJ/jIO9X0KsHHsUsYx3i+oNV5rBinMOeLYe8lll+qEzzJLodBSTEc62ZNpbbbdaS4YcFyp6zIu+wjFD2hyy9EWhXCfB3C/MFdbxpbQGvs/sqDtYcBKkg70TTbShCiOfbkCXqAuovKP/NplsE/f39EuJ82MofFaz5EfFRZovOtWQwTqTve7A73ExaOvz9GO+HRcIEQWO7RLrfohzkYa9wiSJvJkhermc88DOUhKkIezP0SJ1HyfkoEHFD5tdY9kwX0sxlzaMCyp0fcZzlEmGRltdRj6MGXAcAuYXQfkZ3vj/w8y6etwvHAbA+RDrgtp/+YLTqjMubhCBbSNsY+Pk56rVM2JpAmZJEvg2jCIt4/gIyaM0iWkhG2J/C7xbz+RCwfTKNZlq5BHq0KIH/XyLvnAW00k71NNxGJEXwPx/qZZTRt614qVD3N8F5pOX2QUD47fD/T7YXqN+gjMQYZcPGpwq/318oScoriuI1ZC32Cbc7NsWb19jpKV3xnlrTBUK0GwokrK7PkEGESIqcXIocBRJW12UodTsMT+nWf/jzV86ivJKSVp+3YMnjPBNMqRpw5xKmt7LPcNd0GtzU7ynfaLhzmjbRP950p1K26WtO+JXrQb44w4YwDsZbuxsEEKSsHnHX88yxNsNVsOhX7vQZdR5PXK2qeH7Bw1u9Hs/D6CjEQP55AS/+Er70MIoOEoPLUBLmgzu/KsVUu9lRn8LlAfjlHoRBVzHFxsamwP4VGCMdCuRy79dQkPydAX3oAPRRwDTeYcZlxdlnuh0J3G8hSJgVFh3xISQMnTc7fy67Cn/w8w6U6OTxvBRquIEwQsJMNRwJEwMgZHPPjADM9bB7k/HgURASlPuIJAz+RbrxaOlHRcIQtgr+f2F23hwc/w1rLp19aKDjX0YZTCvSHU26Wb8R0oP3tgD+OGMZvRzpRFluZH6ZflP/OWdVTfdoWLIq4e9P9M94Yf4d82O6WZDgxn10Qi4VzB+bhFGhPp7Ky8sbkYShPNKRJpKwBaaVAN6trbB/H8ah5WSlSbwPKI9sxPNrGIfWpQb7r0IX9U2FeuPM0kcGyq0CMrmMbtXfX6Lb4+EAvwsRTpAwKpT36/iI4LLiIMDfGqh/Mw7WF/R3EZf14cE8i3zD7QD9wGiVNcluBGgTk6EOwjio30B5HQ+/ERIG819QRzOE44BfUb7I127YD9cfiXeJ6We8LAfonNk62htOKuH/QYQ7ge+jmUfWDbc6TDb9DIUM96/B/RTo16N8rPJn+KMlYSHEc68VnynjcDN9Nmx8fHDpKxQKXC3zhHwl9AbGtTEJ5cvneguW/dVb1SHIE2eh+BekVL8DBKlbzFA560CMSMLq2w2trtPQ8lY/7U5tTqNMT9HC2e7SdW97anoNrRrh6/cZMoibq2oXSFSPoVbvNFSYldxF3Mwtvsq04g1NPNRVrusYWOYE6XPwr8v6XYajAc9i1q3HkKu6DR/S5Stofd6ROCFL88U2qXrwHy7dbQQCrk9sSe6jAC8tZ7KsF58v8sN4jt7cyz0SL9HdUnjJz4M99ypwOcCC6BTxVRYhYVFhDiFEnBVBxxNZTviIsDri4xDnv5n+qA7wB7A/0p4fQpAwdmBWRwYZw5Gw0dDEsgv9Qf0dnfm8AVchgz8FDMUgEoawJGGH3B8KWZOjv15RhvWwe5PxRMX3SZMwJ8LtQXgRhyUD6iPt00P6uyiLaYWsX+B56CxvZNCEv4vw8THTfGR+UxHmZaaDCuVKORxoRwJlOeGX+45Eus0w/CiItCfOhCGeRyw/VLD+REgY8ndYEgZwJuwn8Be9bM1y2mfVKXTuwzuEsFhAPBfBX6ScTHySJEzUCeSdijqIbmvM41G1A4QZNBOGuuVMWHSeRBwgZnmQ+zL9WPHAzG0DRKQ+YH9YEsaPb8RxyE8dw5Cwv8Kv+MAGIm0C/nJQB9ZyvWhHpmLcJ/I9YPrMuJnOy+l2FGCa7kH4eoT/PWVY+YTdjQNeBgP5qERa+LNJBfzdaMUNJ4Y7WhI2DXkS8TAsZFF/Afaf555jG/9lEJvvqZLBldix+tzuVlmS/6y7YwzNl74rpX5llbtgyc/c5dsNV/VusfeLy40SSJdUz2XJLph7QMJAikjCRrWDVG0y5IzWUyBfvKBq4aoT1MrtIHAD4R0gYZxNU6t2wG8v5O0HsTtoSCXrfufg1UVAuHJjqlq04YdKdTv8cr/ZPhCv3ZDfOxBPA4hf/R5Dgb1WvcPwVW42XKXzvuqYMMHn1MKXSJILJMz3digk9jZ8LsBLK0iY1engBX4YzxESRsKLzuGPfME50PElhzX3xwwLkjD4fYX+2KmYMof98vwEIDpPdEJnI23cnPt7qzNCvO/DbqS/oKIxaCaM4SFvOBJGYvSe1VHC/Db8jbS53MKg5UiEIQkb2H94GKAM6+D3d2Y+rLDNpvMgoJzLLH94tPQjkjDOMiGee1FG3LQs8m2q1+CcOuDrqCDqALJarbSaA8FrKKt91o8cQ5AbFxfHP+IESFQYhvFbaUHZHi4PIk5A7K1iGMhguJ8iP1z6ssB9avyDMVKOMH9kEsa4ovLIZabDzoTBX/RypADSuhb2/7LyivT9DB8k/IuOS5DRYB6Zl6F/O5KE3QJd1DcVyvkjkzDOxKPu7kca+Gfjv5kmKsRBgjjoj+jhAL+RmTAz3LAkDFCR55tMP8Iv7H47dCUAfg5HwixZhwDtZRAJg5w/Qz/S+xmRx49CpOke1Af/xPw3dNEOYf4JzAWmt8OBJIyzrjLk3Mp+wgxP/TXIiG6XAvC3E/5u4E8R0PkzjehjqSPM0ZAwtu/LkPenEF58tFHBnj/GDF2KtWHjo8GtyY0eXX1Zk+VfeVyul3wez4tu3fOWIuPLTY972Jc0Ll7Jar5Br9wGsrTLkKs5gwUiVcMN+SBDnJEaBXNDt+Go7TQco/ncZihlK96Rk+aKr8xw5YpUtXDdY46KLkOp328otf0gYVxS7DW4tKnUdBrOGpAskDCtHmSucN5pInHoJ/S81Qfd1V2GXEt3humC/A4oxEcZdf0gaPsNZ1WPodW2Ga6ade8rJQvadEdillMOvKSouhEK+e7g34YlJSW+vHBeIJwXDuTlHdUszicB7meyOlDqDyckJESWI/Fyj4MdN20LPxyIYD10H1gE6IDFTBj94lHIhD50T9gnBnRC+YjrBQx2Y6A/YqWT8SLtt5veDocICaNiJzYcCQPa4EZiJ/xA56/0h8xqDcEhJGyEJbZBQLrrkAexPASz1bFaSytDwR8LRBxUpvmIJAx1tApx3AX5x0B/i2XGuoX+Puow+keKI8EayLIQ/o+mDJFuKtiTjHVjsI2QriiIsCjv85lHKxzy8FfIOeJtEpRrhWF4U48mqxykPvHlSMYDuU8faTkSfknCBv15jbyyvl632pGVbjz/AuXeaf4FeDh8UiRMlD3KbwPK+jaQ5bGQ+3fmj4rtAHJH3DtlAf4iM2Fmfl5HuGFn9+DvXORf5BePJM5/gf/oJcMjzoSNBMg9ZDkSdh+GiKxAXu5A2jiT9TemkQrpeR9yjrS5niAJ4wcsy2QBwr7P9LOeWZaw3kM3C+FwOID65nEr4kMR/r8Of+IdoEK8RyRhkM2fcl5E2FGoQ5JokWbqcP7KgC8bNj4G2Mm5Ne3LKhqzIlGhgTrQWTvxImuxf/f4s2d5S1qW6GWr3pNqug1lFMhO3W4QqZ2Gyn1gtSBCXCYctUcsSzrw7AQpc9Z3GHLxssd8SdNFh+cpXTpVqdj6dwn+HFzG5Llfo/YaztG9ht7QYeh1HWJWzQGCJtX0Gt7aTY+5w8eL2YJg8fLJasHaN7WanSBivYYM/866dsTH5U/IqNkvyJlU3430wL5mu+Gu2vTbYEVLtsMdu9kh6f/SNfU9n64/GfJ57vW6vY+4vK7HVV3mGU+RL7VPC3hhxZ4wvMxCweo7PGqAbhgQSvBy89waq0Ok+9VQ/HtyWFh7wqL8U31aM2HsvPYg3fyKZF46GSfTy7zA7ddQ9cLjyBhEwqiQ/shfgvxKhTYNMn9BuTCL/WDQ+fv4kTCUhHHP1ZGIm5gJQ1x/YHxWOUKdhvAkGFwCpRJm5I+bciNpp1/oRyJhCgbAO0CMRD5hvt9Mn1Aw382ZZ+Hz6GAN6CsR/u9WujkgUEd5Ur0Ke26ej54JZDgJ5cnzoSLxY3D5JeyPOPsAv/yzU9Q3BzuaYR1NoEnCxJ+GdDPdPyoJO8dKI8xHJGGoQ/4d+ROv1ztoOZJAeldDTmRpm7plhlwegbKNH2Wm96H4JGfCZKSTPziIv4Eh91amg/XGtEDn1ovDnrmHeo2QMCqYh90TRiCeDXAXs23QrXrrNZ0FIO8TI2Fo3yN9uBwC+P8G4uY5aTRHb86nPJbDkd6HCAlj/4my+4FVt5QD2d+N/gCD23S4PW7OFONRvpH+YRYK5sORMPG+oe5ORjxW37eL4RmXqdvX4tn4+EgIhSrcqvZbRcJLhYYpsYHxRHyH15DU1G/oGeNyfCVLX9Br28QmeOeY3WLmS67vNLTa7YZc1wkSNkCeHDW7BDnj7Jhctd1QS1aS5BCSXrDiDKm6DWSNe7n2ws8ucfiqk9cX1XGJcjtIGAgdnumulm77qz93qRiEg+WzYqSsRffplR2GUr3dcDWAbNV0IW7OxIF8UfGvSaRJ7E1Deji7pufPP8/hzU50aH6ezWOoTnSmyCOPsJAUyVDd6u8gftAfQJ8G8PKK5Ui+uOwwoF7H81V4gS+DHfe0iE4Zz/yy+xLcDjuTg44hBf5/DqPoEKhD5qc1E8azoHhYqbXskIm43mZeYBZ5gjphwGl4YBAoQjoH7QmDzoH7QuTjC5B3G3RxnhfLAfoDCMO6PxqCPGhPGMIOuzF/KBAP/478vRUnBhgrLyJ9VKwreBV2SI/Y6E1FN+iHJWGo03GQy30j3NfHNrCQ8iiL8cHMWYQjLeUMBxfSwr1hPL/JkhVJr5nWu9FGrEGaZeiEf/EHI8xWnn4Df4cs3wwF/DUibES+qUffRMGN+YKEUdEP9I9EwiD73Oi8IF4uRx7uT1Ke4cb3Z7hZYxUy+qDeYZlQXrQy7e5EOQ36y9CEBrlfpT+YhUI5fyQShnANiOsFa0kQMpcxbhitNNAstl6MBOTvEBIWVb+DAHmcWYv8aY06ZtoH7RdFu+Mh0sKdClafOglDedYgTc+DMIsVAKSTM1kifqYV6eTH02GPfYGMCAkjEF58HFn5gPk9850SbQ9218DPLpp51AncSbpE2qngdtMwR6BEIx5+eBiulS7+ncwz5kS9MU64H+3PSTZsDA+f4t4sswHzUm4ohxMdBJchldi/yFr63EDxss2esrWGWtthSKNBtrgXa3SPITeQgLWD/JgkrK4fJGwvSBhnyfoMtXzrX125q8TfP8GMJTFawfrvO0DaRHjuIxN/VnIZcZ8h13aDNIFY1XWBgHWATO029Modhjt7+dUlJa0DL0lG8/FyyYpnxF+QtX2GUrMb5I1HVPDPzG6oTkHieIyFo44kb4ehFS15w503Z7TkiVvvlHVDlTFoOZBX5BEjhyGrXPqSdgr5ny7EcqTVWZgvLzsNkq5fowN6GOaz0YGIYykGgoyMz5KEoZNdiU7nHhoHbMTAfI2VD+YLzzw6Yui+mgiQv2L4FSSM+aaOMOJrnQQ0Ss6/8cxOTRCXo8THImGM10oHnjljwI6ein+VCTPSNZ/phtmKg/phSRjyfCXq01xSdzg5+EDGa+zArXKAnwvpNuDlqGD55Z+OE5Gu70KGmO2hXMqEnTBD/w1060cGGfnjyfYir2ZZ/wphj+aIEZ5jF6k3M++RmRXuH0V75MAoyoayoX8YEhbJP9J7AdNPGYwH6Xv6cMd5IE/8O/KHaKMjklnI42Gy/KNO/HVrlYEVD8rxJwg/9G9VMRNm5lUo5P/DkjCRL8j+Mson+geIDMT9opVHU2d5jQjkczH8HBUJg/0muIs/JKnMuhvUxyHPJ1ruVLD61EkY0vAFhD/VfCR4NqD46YNpZH2gvnkG4IhAHQ4iYWy/CPdzhrUUZPHsL6Y1j/KhW3vuWKeChDFOKvg/LAnz+XybUPb3w2jNxkoIdyPrjO8Ydch46mi2P9iwMSzyHHl6wBd4QMx+yfgyU9CBOlWQsIChulMfciVNzHQVrXzeVbXNkKq3G85RO0CidohzwGQuN9ZtB9nhciQPUgUJq91juEbvNfSaLkMtWoMXe7RYcvNkr56tFre/66iH3zHcxN8nDlyVavuFciK8Wg3yxr8r69sNZfQeQwMJ8xSuftIRUxsZkPXSpVPdVdveUyp7kZ69iJ9Ejj8EgBDWQgchc3LfmHlshrtqi+Epbr3A4U5NcyieVzkDpjhAxGQFJAydn4qO3qXcBdEjLv19EsDLGpkJQ8fBDuBhEinY8e8aqg81a8Cw6Gw+CxKmIp6vosMRSwgWYDca6h12QtCtDs36i/EQIM+ChMEoOi9T8RofDiTidHbaURbkPJaXl3fEa4Ci8HFI2B+YdisPsLb+9BoEpL+A6WP94dHyOyIJ8/v9Bej8eXjmoJkm5HMXw1JRFtRbZjv4qODXfQvkPow8iJkxK42QyzL9Jsz8KYabw79muZvqd0PTNxwgg7MwIs0Mz/YLu+iDRrnU+Sh0ES/9QP+wM2GCsCCO85g2q3wQ15FIGA/Q/D7SYy0JUc5w8coYUFsh70GoPzONVn7gxrg4OItyomdAh7soL5iFQjwfeiYsEAjkIr4XQqHQ0DOl+iH7X2xTpvoD7MQf5MPhw5AwxMfZIbG/1CzLf6N+rP1WIn94/qgkbNA5YTAfFQlDOF4Z9Az0QT8hoEx3Q4a4SYPphZkHEGeYzocA5cQPowgJA0iK+HerKEdTDk+0T8I72AVZ0WckChIGJfxSR/wjkjD+LIX03gEZy00rC+NRxtxnJ/oNmKmOeknWho1B0LTYIlXW35HZ2TjxUqnowJ264VBjDU8ga0egYs0ipWTd39113YbKPyBrdxjyqL0gPQMb8uUa/g3ZC3suR+4dID/V3YYPRM1duoaHQIqX3lvSdi1JlYOb+EcN7BmTa0GiavaapGk3SNV+QcRksZzYZ6iIw122/j5H/ITIPoHYMduKPNUd7yhVkFO9C/4468U0dEMW/66EHTf31zM95sXhZcte0/Om5zpl7+kKCKbqxABkLkc6NbyILvn1YNDD62w+NaBjiJAwvvx4fggdxXCbqI8KnxUJQxwkKm9CfRHxHED6edXPAXRi50OJK0qszghp4vUvwwKdVISE0T87QfjnCfksmw0MD90akOh2NoPR/SjwkUkY4vwD42YZmnnhVTsWIr/cI02llj88WvqIJAyd92bk+Q34Ox2P/CvvRMg4ABm8ozHSDsyyO5oNyQKQyxkffpVbZMEiHBrKrBVx8J5La0Cj7Ne555AeYNdmxW3q/Au1ToQ+DOBnP5QYbEzZf8Rz9PKZmAmjG8zCD/SjIWHJSG/0DBTvbjyV6aYMtgPEedjlyJiYmAyk5UW8SzxJnfFJEyZMUCCHh9QON5vKNkUy9hjLgQrPjOddDLbR10m5kAaxZwlmoVgOwuVDAGH6UGdvIS8HoZ+I+LgMyPfoJtj9g/LNvL6HNHSZway6jeDDkDDgdOaLdWbm7x2Et5bTRJ0wLSxnS8HqUyVhfNeRP95OcRLCcD+aKAekkbcyiMOfWQ7Q/wV/I96riXKKJmGinBB+Euwjp/hDvY80cW/hV+AW+aiyliNZJlZ8fB6JhCFtY1FuvNboSvhjnTHdVNxCIT7eKIPljPi/bgazYePDIeyP2y5L2vsSlyBBwhwyOh3JZUiuxHfiU6rGeksWX6fXdhg6N8BXcslvt6GIvxB5PMU+KB6aunNA8eDUUbwrstdwV21721W8Qrz4ekFLtqu07WVeM+QE8eLfk5xJU+r7IY+XfXeBMJE89RtKNY+Z2GUoDTwNv8Pw1W57w1u2NnI2VEx170JvVc+/df49yU34o7m/jGnYI/7WFPvMBCEEYQSRc9b0Gd7Kde97C2ct9WgxMxXJ9XfVgQ5KxpeQjM5HAinQpPddrkFf9p848LKKjfl8aanwYnPmwJoBOaTTPRLQqX1WM2GnWWlGRyM6HJrRGQudHRoV3aDzd3UuFxwC5DeyHEn/ZllYf4WR7NxEeZRPBffoP7qOhI9Kwngchjgx30w/1bDnhAHiiAoqmK0yH0rCRD1ywzDkPMt8IN9CrqVTwf59Z1TZoSyfPdoT9EGoromLi7NOdx+u3SQhbV82y5fp/CPkW1cXjYadGPjpbvoZdMjpcEDaB52thLK6LxgM8v5EC+KwVsqD2fJ3RBKGgXI9BjnrbzYrL9spx2wDvN/vqSPNhCE+3g9aikfKEHKQ5+vhNvQU/Ajw/qQhXzeb9UH1D6jon0sY58ciYdwMjnRxH574g49xUV5UWxOzVYyfdjA/ONKyFvKyGO5s1yItkDcSCSMBvXFIfDxP0NpKIOoEYU+kG/1RwepTI2EgykGkgZeiR/LPPMPJSqMoH9rxGTpvEohuXxEgbDX8Rs+Esb55u8E9lM3wVMjfu7D7Bv+OHPD2AQmz/MGKcY1IwpDXM5hWpo3+o83RcZl2b6E9HXFW2YaNoZC8euB2yakZTvE3JF4sicTEbcielO+mFDdWe8uW/1IBSXLWkID1GRIPWK0G4eEyIs/0AhEjAZLqePDqDkMGEdNAfjzl6x70FcwWf6j5Kzau0Era/66RYNVx+bEbRIx/VR4Y+LuyjnvAeMXRHkODPL16gMjJIH+uunbDVbz2OU/xht2x1R3n+it7/6CVdxp6Hfd/bTckXuhdy4Ni98I/75fsE2HFJn2kgyfy++rajGBFy52JmZVZsup5WpYGXhwSMKcOpTkMr1v5QqujNTLz8UkDL624tsh6iaEesTaofhRYJIzyRF7QoSCOT5qEJSCd3G/DX9DZmVGxcwyYnRuJifibkUpVBekY9vBJ2PPaInE/JhU7XHRykV/zYc5GXD+xZJkdMu/MPJqztNZbZUAF81GRMJRhPeLhMlCkDBHnSIe1ljNdMAq/pv9hZ8Iw+M6CXC69ZJvlZJUXZ2YCkLNGckr/tPIKWbwp4Uh/gQpyEQgEboF8/rVnkZZDYBKT38AoBgekZdyAi8ONuK5n2q28wO2GAacR4Yf/X3IAgixRL7BbOeAUAZcjOTCKcjFl8+7Iw5EwGX5vh99B1yDheRPDU1EW4uR9oyOSMJQH/6h9ZRjycgPSxMNWh4NVdimIQ+wJRDycZYr+y41X4AiSBl2kBXn/UCQM7asF7zivA8qGGvT+mGqBxP7WlI/0/gPvybCX4qNOuadU7GnDI/2ThB3yQ0FsbGwR0sn3RpShWWc9A64fAGFPssqYOqw+NRKGNMxGOL4PvJuU+WZdRZcFymGgzk3F5cmR3sMaxMkz6QbBLB+R3yg5O0xnCzrK4mbmGWah8DwSCUuHTN7Nyw8YppHvLtPLv2n9SAfJ4BsIL+QwPpQpbyaxYePoEdSD2YrkeolngZGEaTIGUjQoTQsY7pi8k935zc2uivUgNT0gWhaxAeERs02W2i1mw6g4S6aCaPmqev7tyV8k/khJG93idhcu/pK3ossIVO81gtW7DT83zHMP2OgTDL12p+Gp64bqNdwgZK7qTpCmHsMNkuWqbYfdNsNT0wbVbniq2w1vbZfhBSnk8qirvsdQ67sNtYGq09AatoujLtz1A+7uGsis7jJ8NVuN2Nqlfw6UTMhzurRrFA0vKvIqqeiEXBioQMQ8uvx4okMck/CpAC/tMqtzMDuKj0vCePr5K5RlKcgckYTBP5cVufzXCnVUy3xI3zYMCnfDOCI51VXlqyTvVLouvhRfYNpM5wggpwid8I+stLLzgp1YjgSswXoJ7Hk/oTUzQD/c0zHSIGwNpuutcoWZaSAJixUuw0OEQzobEN+b7JTN8qN+xJkw5MPqxIdeji3k6ppyo66qXIIcFjwWQXZKv2IZWPEiDTyS5HCnbwvZoVCIxIDnhFnnYtHeKgeh89gLyLwPZUfZr/h8Pn4MiTLm4IHwvzXLX5whBTvOIg0LlNEWpI2HUlp557lI1uXoVtzisFa60x/LE+pIM2FT4J+zkNZBvyLtSOuxSNvvrfigWJcjEXEn4r0IeeDG6UFxIf4vISzv+bPOM7PKyIJ4Rn7EEQdQPK7D2vbgNI8/4FU3kTrC84e5O5K3CHxNU5RB51ZFA+9XgqYqv0JCrLJluV0Gp0PeN9QRZ9L/RX8sX6TljZiYmEOu+kF5dLNu6cdM90vD9TOo1xMoy8of/B8VCYOsyZD/NsOaaeH+q2H3UVpAvm5GmMMR2Fi4v8p0wGzlL/p9iNQd2y/ceSbdIPCIG9iLDfpmvn6GsuCxONHQYce0iDzjme/AsCQMeeqDG/cKD23DTItID+TcCT9WOVDWk6xTutmwcVTwO/yxmua5TFE8IGGKOL6BJEx3hd7TY7Km6QULDuoVmw2lps88lNVUvK7IUpx9gk7FQ1zVqr2Gv6bnfzwlLeIAv5jayUFXQVOXp3jVueHyTWfHlm44J756/fmxdW3n+2razg9Urj8/vnbDeTFVa88NVa06J1C29JxQ1cqzQxUrzg1VLDs3WL38vBihVp4XU7Pq/JjqNefGVK87L7ZmI2RsFSpu1IYLw6PWXhQ3et0liaM3XpI8ejNU28Wpo7ZflFLfdmFy3brLUqsXnRnOH18cCIT2uhXN0CRuLsZgqjgN1aUYXrf7kWRH8hH/Svyo4KDJF9XsYEgyvvNxXthwOJyKl/4XlGd1ptAtEsav+EjHhfgaEN9r9IfHfyIM9ykdCcmQ+Sw6I+t+NHZGlGnpQr5Xl4/TVPl9mQRe5bKO/J7LG9nbEgHSymtQfsh0UrEMoKyzpqyOjoPPmfAn/FCHH56HtWrAeUSsNf0KYgH9SDNhIu0IU4uysGZCrPDWoG0NhJbfcrqzvBkXdYQ5TviIQmpS6gyUwxsgBtbm4khZAVbZkSScbMVJWdBHPPfJhAjn9/u/zMEaaf4D0toiXIYA9nMgjwexUq5VF5HBBPYLEPc/6M68Q+chooeQVtjXIrw4i45phc5ZqejN4yJvhmE4Mag/RFlmXqhfa7ofAu5RQx54Ujzb46AzlszN0LcybXiknPdRLiO119mI8w3m13wmRL0hvV9kOiCH+7EGHeRqAWnm0Rv/pj/IsPYhWXXEH1LEcqSVL/j5MDNhE90u9edeb+TvVFFWUFY90CyrvMIHZcvyhXym9x28c4cs6aOv4GxR5E5VKLaXoWfz8Zn3YIo6gB/eyjBo6bq2tlZccg15ByiH8ZplbV3gfVgEg8FJCCOOaKCC+c+oL/7RPSwQz0T4G3oRuEiLqQuF9O5heijTLOs/w87KnygrGuDOsrFImBVeAOF7KYPhEZZXGEXavAkVab3BLBvRvmC+3iqTKGTBnj97WFtUouOhLuRC1hSWnyUPin0Vt0bYsHH04H4LTfNud7u8b6o8qBV9qqrHvKHGFdV4ypbfr1VtNxTutxJLjjyLC8SLx0KYZrmOS4c7oPrgj+d97TS06vZ3POULP5iibuUyX6vcP9B4hbLM1C0lnvuFbjX0Q/wMUv39EXUz4hisbhb6g/39Cty12toNeNH6pYxwaqtP0v7mcboNyeE2dG/gPcWt3xwXF8dDKyMv9CcNvNAb+MKaHQRnIL6Pl/iI15WMBITNQkf1S8o0OwDK5vVQ0RD5gRt/WRcdHBWsnoU63KyfjgHqTMh/HwPm0JmhwWU0ARxPll7QdXZE5gAhS7/WtMGHgCLeGsgTJ/xb5YAyiF4mYV0TyXB7xsoT04twv4bfEff3wJ/YcE6/LFvI53Uowx29MCjt8DsOYf5kdaJMF57FgZrDYBT9Qa6Iw4wnevDn1zM3mt+H9L87ZM+UBSuPBEmpiNPKK8w3w96aZRoWkHsd/PI+zd8gDX9CnA+gjubDKRvyKmC3BXLeYTqhOKsydDZB6HBrhZyfMQ1m3DwsmFf/cOmMhHMLlDjIFm5cJmPaRjrOQoIcXukSqTO0T14HtRRulGepKsjhTM3P6RdyeS7UIX/CwU8R3HiNjZAHvzxV/iq0gQmQm422ORrqCri9ibhORpDoerXMLCdeXs0/b99BGd0Pec1856AXoNz2wPwO0wFZXDod9D7ALgVpeILuVGyvCEd/RwTCpuq6+oQsO38Rnx7PJTgLTFt0WtkGj4F624oDcTLP3xp6QC3sVkKJmTAq+PsX0s9jL1iuvNd0P+zFTyaUgbTyfLoRST383RBV94ybd8AecSUA5TYTfqPPXWMZD/17UCAmJiYd5f4k3H+N/nVQ2xlKfJCeBsjiDx+iHCgb4TgTNagckK+5cP8+3zXTirA+mLjvlO+FAdI3xbSLhhcyH6BsyBEzj3i+A/aRODgeAjwm5X186EbLGFRvJrj3k0uWVhlS3i8gN7rObdg4OqDRHufR9B+4FN3wBlIfic2cUKSXr/q1VNtl8BwvcV8j/35s2APFzfA7ofpM1QvFOxyhajoMrW7zm966JSPdaP+5IiMuo9bjdL3plryGWw3+zBeI3UQSZzp/0mBHwxOb9+PlFMcH8EVlB4BndgJ3wo57Yj7Mn5nc/LkZ4e6M6qysToAd4imwW2aSANFxwK4W7j+mX3RQvDJlxEub4bcKfr6BgUSkFWkUAx10zvpQHsuKuleWHc0yiJ+msBNiB0SSMpAWWZZegt4KWfz7bjNkPMnO0UyD8INy+CPi4F9HJHpWR0pMgf2fGT/9U8HMvU2cObPIDcnFLLjtQ3jxp5IpU+iwfwzuvEFguMMf+YXNMhSHl1odshn+T1D7kF5uWPfBfjri3QG/3zfTIRT9QpFU7ob/mQ5VWiPJ8gsyyoDnz+m69hTcdsKNg4/VgTtDLlemrkrcwyY2u8NO1B9lm+XC5T5xtt5wQL18ETK5jMtzv3gFzMMI/1eGpQyE5yGdz8IPz4U6LKED+BHAq4xINt5keKqo/HFW5T7YcQ/Y0KVS5ikObpvh/xKGiQ5v5YlyLDfLnmk18/rWkME0AuQtE+5Xwd9PGRZWVppYR2/imX9jkuQNC8T1JYTt4lIT6pAn5/McPu69s+InoeFVNHs5+2YGk0AaimC/EfHfij4xkgem29TPgd0m+B32ZHf4acZXyUuKwoGeBM/1jCJJ3XF+f4HZz7DcnPyrU1WltYj/FquskK9IuUG/Df5qYTcLqheK1xRFypBpoT8qq3yhXoW/u5F2LpsON8vO/YirzDy8Sxls9wxv5u022LM/OmSDOdz5/m9H+/uplUamx9S5lMtDcXlrgWjrSMc81O1P6If+/X4/75zdyfI1/Qh/8JME+9Xw93VLLnWmx8wrD3HmYbdcWTkR6X2H7tCfh1/O8kYvOfIQY+4FZHqiwXa+GeVyDcNa8hkX/DP9V8BuBfI2B/rt7PvojrTxSrNTEY59SCTNXPpEuPnwexZlMY+WPLMsn4P70D7Nho0jI+zz36DKLsPjT/uar2xekVa25o9yPY+L4Mb3XVD8A3KH+JNxQPEORxCzehI0XsS9z9BG7TeU6o6/xR7TfY23fH1nTM2W3tjqzh2x9e07Y2vX98XULO+NrV3dl1i/bWdyw47dsaPad/pq1+3wVK/ZEYS7r2FtX8zozVCbeqlix2zYEXvMpp3xx8L/sZt3pR63ZXfK+K170sdv35N2bOfetGM696aPa9+dPnbb7vTxW3Znwi3t2C17MyZs25cxoX1fyvhN/dQzjtmwN6li5rzEtKIy2aH+0qv5jYRQ0j6R8YHZt08DHLi454XLhBuheNYWFaeseSzDNry4PPRy6LLCSGAnwOMGuhB2K8JyqXAD9HXoeIRMmDv4zH1Hpn8LXPZZi46FG38HfV1GA3J5pxvvNBSyoTbBrhPy+VUYLc8rSQ7OnGyH//W6Lq3Ds5XH9TCzM+eyGI8yYGe5FR0W00lCJtIMu41mekl4ojsslhvJK/2tZzg8b4LOL25rmZF+uHTImRXKYf6tsqUiYWO83DwfnW6CG9XptgXhkG5RjlZYbgzvRcfLuHzoTBvxzKUq/kQg4mBcDAcz89gFP/McA0SFxG49zPRD/3SzBgmRhiBnMBWJJIpKyEO+RJopE4plfwzUcKAMktro+uNtBlNQrqKszM5/xHOWRkAS8stZQe5bFOUB82KUK+M63DUy8fDbBcW8MB8MG1GwE/Vsmqlb5bcB7ZB2XE490l+hFcgf9zEKeVArkFaWz3AzjRZYTnynomWj6EUbXsv0QOYcvCOHzFiEw+ESuHcg7+IdsNIOxfrZiPJle2XbGZGEQbPaCt8DHj/SCbn8MSWCxGAwS1ckum1DukTZoPyi2yHd6tm2oHrhh+2faWCaRLoYzvS/Dn7mo0x5TMfhiHcI4Xh0Cvsj0V5MJczMM3S6iSNNosE2Bo1uTMc6vnMwi/qkHd0QdjV0AaYbz3w/xPtrlifv7KRsi4yKWUPTXxvzz3Qwn3gWZYI8inJA/PxxhWW/kfmGPJYx0zP0thMeJTP0IyYPqgdp2g7dyrP13lFWB81IG8/bY79hlSvz1YH4uPcz0odwzyX880eA7UwzrChHlAdlQ2cZM702CbPxoeANeQIPqorX8AbTLompWjhDKV/zT15N5ORsmKXMc8Gc/COxlkdDgHzx3kaefF9zgiHjWePG+4rthqey/X1P+fb3XaVdhpt/NHJ/WeWa9/WqTYZW3m7olbvw3GnIlVsMubrNUGraDKlqsyFX4ZmqmorPUNAVqpr1hlqz0VCrtxpaJWRUbTdcULxYXK+CXc02U7XBH+zqNht6zVbDVbnW8JXMecabW1+quDwv6JrLCAaDPMeMiLxg/4X4b86bDRsfF3w/7Hfks4Vd3jZsDEUQX0marD2uyj7DF8ralzhq2SK5bIWhNvA0+h5DqucJ+dAbOg11dLfBOxodddsNB0kaD1+t5Sn3PIC1C+SnQ9wD6anpNtzVfSBJfYZWBRJWvx1yNhvOhnb47zWk2v2GAtImjpbg3jJr4z8VfwQQauCnAOEmjp7gpd3thow4eSQGL/x2clbO0sUyKWfreP/kTqSXe9ggvxZpKV/8qqd0aqUW9D6harIRjvNZ91rasGHDhg0bNmx8TgiHA7JT/Z7HFTKCwbSe5PqFS9Sixdxkbyg8pLV8u6FUdBhS+RbDWbbBkCo2Gs7KDYZSvcmQoJSazSBPWw2tjpd6d3FJEmG7BAHzQPGoCDHjVbPecFavF7Neahn8VnYJfx8o2AnVZehQrhoeV9FruEDaNF6FVL3N0Gu3If52Q2/YY6h1PKdsv+GgqqMy96+B3El4luv3Ik0HkKZdhrts2Wueoom1/nDgu5rqNGKCnvP4Z5dZAjZs2LBhw4YNG58LwpJTeUZXfIbXldSVUrcqPVi+uNdbsb7dW7KlM1i2uSumaku3v2pTd0wN1fqemLpNvYljO/pi67fuiB3d0Rds2NYbbOjo8zR09yq1XV1K5fYOrbR9u7u0rcNdvnm7Ury6XapY2eYoWdomFS5vcxeuadNLlkMtNdWAWSte0u4uXtbuLYOqWAm1ut1bumI77fSCZZvdZWu3yQVrL9fLO/6lVPBqIh7UutcQJ/gLfb95BdI+kMCdUPsMd+Uuw1+2/LXYwhl1gbD/u36XZqTFx5yHfNskzIYNGzZs2LDx+YEnektO9QmP4jfCgYwPfUfaZ43EnOYENXfxz93V2wytlpd3dxoSrzGqg6rpMeTqXkODclVyL9pOw1O52whXrH0tubyp1ufzPeFTVSM1HD7LFGfDhg0bNmzYsPF5Id4nO7VHAmrQSAxlnM3fqUvqW5NS6pfHJtcujssbtzq+YsqmBKqcMZsSso9fm1h2fHti2ZyDifUz+5NKWvuTsvGcM6U7IW/crvikcW3xvgkb4nwI6y+CjIINccm1fN6A56ZYR0lLmLq/aFJsoGRqeKhKM1W0Hf3n1LZGLuX1lq86VaveZKh1bYazwdyb1jDw44Bcw3PLegy1ZruhVO809Np9hr960/Ohwhnlitv/fa+mG8mh8G5TlA0bNmzYsGHDxucDnqejSa67vbLHiAulfDm/fFaOP3PKt+Xs5kedxWselovXPirlL39ULqBa8qhasvIJV/m6J+XCZU/KxcuflPMWPyEVr3hcLYAqXPmEs3jVk1LJ2ifUonVPuHLXPq7nrn7cmb/uMUfp+iccJesfl0pWPirntj4iF698DPIfdxavflwqWvOEs2gt1LonnAjrLF37hFS2/km5ZOMTctH6J7TCFd/T0qddH8ycIH5P99esHqVWbHhHrus0HKP6oLgZH6put+Gs2SM2+Dvq2kHKdsC8x1DLNn7TkVJR4FC9v3ZrLiPsCw574rgNGzZs2LBhw8ZnAp8vKd7vjjnolt1/ViXZ8IUSvhXKmpgZKFj0ex774KzrAZnZZcjVOwx3VZfhrdpu+Gt7Db2qx/DV4Ll8o+EqXv6up2KLuN9RFcdNdBlSxQ5Dr+g3/BV7DXcFL93uMKSGLsMJoiSP6jDUho2GOAKjoc+QQKRksYzIPyX3GVI9SFUdZIzaaWi1ew1PZZ8RqGyDWvO+p6iVZ7GAOG7xeUvWfUOtgoyaXvH3ptzAPyj3GmrNPqQDdnXbDa0G6UZ4V9GKqxyelGqH5npLV3Uj5PFfOtx1LZ83vF5vgnnO19His97Xxvh4UvcRL8n+hMFZ0MPet+lyxfCMrKHXkBwt/lv3B7rcbneKaeap6DyM89M6G8+GDRs2bBwlNF2XJ2mK70GX02foTp42LhmKL+ZZLa4431uw4jtuECpJnIh/QPxtqFf1gmh1ij8bPXjWyra96a9Yd3J6w5a5ntK1ZyvFG/7kEkuCIEZ1u0GsTjDUyj2GVgUCVr3ZUMfSbSdIGK9C6gRZ4+XfuwwFBEoBaVJrYF/NA2BBzMb2icNhaafX9Bk+ECpPwzaQumW3OhIrxBUb4YrNa93V7e9y6VFGvNwXxovFedWSCvKlgMi5ENZftt3wFSzrk4Lxq5xu9z8VSTJcsma4Ve1hEDEeKPppIF8aOHyzTdO0bpg7XC7XcKehRwZ/kK88VVWfgj/rLrujAQ8FrIXiYYSbJUnpQvgeWdZ4nc2nARl54SGFR3vIrHVg7SF3LVoYuD5La1UUfbOiaNs1jfmXtrM8TC8eSVLv1jTPJeZzNAShQPgOXXc9jbwPe1ipoiijoPGAXB4AyUNGOz0ez1ThaAJlNg/l1+l2f9AmFIUnZvOATkkckgsVceNhk0gvr1/aSPI8YMtbpcThqawP65DboyJ4siY3S4qy2Tdw6fZwmAbZPKiS7YqHhjJNIx3uSnhkWT4P6fw2zDLC5iFdvFzfOvD1oxJPHlbKQzbFoZmQybQwTZHtAp8yeMgnDywWB+7iOYR6XwgzD83kDPdHJeI2bNiw8RlBcYyRVelnMsiX7vQYqpPXeTgNh+Z506GGytWs+ae4y9cZrnpuej/RcNYcAGnqE2eAaXU8aJUzXVvPGbgb0uGYMGGCEqzu+LJS1Q0S1WY4SLhG7xLnfLlG9xpa/TYQJZAxngtWtsfwV59keGpOhpxd4vgJV023IFt67U5DqtoOctYB/7sMlYQKurO2zZAh11O9+k1X4VxBZmIL16Q4i9Y+K0jfKF6d1CcIHK9W4rlhUgPihjxfyeZ3fbnz5zrd4dOcvLYCJExyyIam6IaqKL8KBn3rPuHjKigrFwPktRj4noXOk+JPx4D4IsjCzAEvhyIYDGZjMH84ioQdbZoqQQZu1HX3cyARm91ub7vH4+Wl3SQcw816WHJ5wTAJ3KcCXoeF/O5A/kl6HkX+P7hTNAomCWtE2n+pqvrZyMdmp1O9WNP058LhBJIeNwjWrS6X78KBEIcC5bwVZOMZlGGWaWWBeUW1q7VIw9cQDy8r5un2fbKsfg9lTQLBy7FnguT1wX0n7B/COF6F9Cfqumc9inAr1CZV1b6jquI0fQGQuGQSR8h6C+FugBUHfw0yd+H5JpgHkbzDwO10Ok/WPe6bJVVdPsJMKOtxPMqQ1y3xzjteGXQCnp9GXCMtrfN+u9NB6u5kGZt2I0GU04DxiHCz/NxuD6+n4lVZIM/K15Gee+E24uwy/E5FWuLNx48CK428YP4s1PkLiJdEkBd/n4f4/wAzSf+IJAxlxVPbB91tasOGDRufB45xyo7XZaduaA7d0CXNUGSHge/l9x2af6acMneOu2DxvzzVID81JxqOqgMgQn0gQh2GA7p7zF4j/pgu3lEXQdbYk/a7qvtAiEDCxrUbjtEdYpZLrtj4b7l89V+dxSv+4qnY9q6/pPddf27PP3z5Hf/wl295Vy9Z/ndX2Yq/62Vr/u4uW/93T9n6v+hlG/6sFG39h16733BW7zacY3YbypgeQ6vcaKhFiyMHrerl605wVm02HHW9IGB7DHnUDpA/Htq6B+nYZeh1fYaveO2vPanHVEp6cODORSfvKHMbkoR8u9wGBnsOmJ/413NMTMzMUCh0rvnI2ZjnMLCfCiMHVM7YJEGRxNIsZlISEhK+GBsby+uMaM97z1JpD3AQ5VLS0OtWBMmKi4tbHB8ff76wAUAEdmBg+l5eXl7AtAphACqCvZgp4lIsnq9BmnbwEYpXnuQiDGefxPUnSIdlz+UsKhFXRkYGlyKtQZ1LhLwj0VryigCEaKJ5jyVnjc7AAHzYP1JBcu4BWSo1Hzlo/wjkUpAkDPTdSO8XhAPhFuXCeEX+kJ/CcDjmaaQth3HCLwdapj1CLCBjBer/DPMRZeTp1zTXizQiPIm9yDfSernPF9gJOajCmMjsjiwrV4BaHrIkCv8nI77fo+w4E8N8Z4FILY4i9mG4s+6Gu9MPyZL2yIpyHUhd9D2iw93XSPCmB85CCSDOLyPcPeYj/3RO0zRHoZXulJTEBXFxsbwMWWvFB5M5y0ZZbO+ZUKxvq41whszHWT20E7oNTUMESUm++NjY8E3p6emi3klINU35na7L1r2xjCfflCMx/2hr96BOeQ8g4ybRLDTbo/iQM9sK73Jkmph+Bflje2c7HATEVwu3L5rmStTBSdFtxwQJYSHJNB+YRqThZpQ3r5liPH6ki1dLMQ2RdmLDhg0bnzrQ+aVLivyMrnkMxaEZqoOXkIKEqbrhcCVc6E2fU+rJm/+qq2LrAAmrPgCiA4LT0GE467nfqsdwV66LkKGS0WvDcVU93/bX7TGk+q2GEyRMGttuuEZ1gTStOz9QtnKpq3TBIk/BwuUJJZuWJBW3L0soXLc0oWTJkhjYB6Bc+c2LvLktC11pTYu9ecuXBMu3btDKu3+rNRwwlNH9Bk/QV2s6DVfZulc8Gc3i8l+tdGGxs3Tt76WqHkOp2WdoTJs4OX+3UBr8ewuXfs3tzxytaYHfqrxsmpfhyrohKR5DVlzvezx+dsqfODAwNGEA4GXDy6C3YwAg2SvgpcEgA1+B/XN45gB4Pczfg+5MTU29Ge5cwuT9a8/D3wHYu6CfCnUrZLwMxfv6rBkuMXiAhK1BfI9gIFqNcKtBKm6E9TK6AYkIez0GrW9C7mPQp8NvC9QbkPUs2sIEDFB7EO5RuD0LGadCz4Z6DHJuRZhr4OdZDnZQVbB7EYP9VJiT4OcZyL8VYX9jDqhDIdIJMroH4VYIm5HxHaSTF4zzHrqNGLBvRBhxoTDS0AklSJjH75mp6tId8PstVVXuh1VCYmJiKUjo90AcU+DvHkVR78RYXwU3UT4kREgjL8/mbA3lr3Y65atdLq9VRhGgXE4NBsODlnODwdiJ4XDcHodjQjQxEbJBuFhfTSi3H0JVchkVhGINnJj3dMR5E+zvQH4eQjvgXXQRwF82yuYuhL8e/h70ut1X1tbWWpdKHwLUVz+0r6DcWc8bIPNa2E2gG+RUgnxdCbevIw+cmfMkJMQuTUqKv4NtzuNx7fT5vI/CXvZ6XYsR/ruI8zuot6+Z5OwGlg/CnwOZLyDN1ntxCEFJSUlJD4UC9zM96DdW67p6EtJyFZzUYJDLg9p9MKO9qa+iPKYjf7yT822oW2FfjnBfRvy8cPpHUAvwfAz0l+DvIrjfC7e7kI5teH4Icq+D3aD7GuH3GKT5Kvhbhoz1s8xNJ5FWhMtHOBKuW5GPH0NVoOx5h+nbyOMj8FIN/St4/ib8vAa/9o86NmzY+EwhOdlJOVVDdeqG7JBATEDCNBUq5gVHsDxGz2m6zlUOElbXbzhqTxAzTdwwLzd0gfBsfd9VtVxcgl0xpdsbrlpzkb+s/Z/uil5D4RLm6O3Q2w29eP3LgdL1h1yWe7QIlGy6TS7vNtRRBwypei9I1S7DVbXtfSl7jjkbMEHRStZepyFevXK34a7uMVSQRQfIoGPULkOr3PBvvWDeWkWJ2aiBeGEENZxO5JUzf7rfUHXf64ribhiQ9ckChKARHf9j6OS/jkHmVRCFyEwIBsk6dPyP8s9UDDa58PMdWEsJCQnXYXD5IgaIg7AXS2sYXJfAfD3NIFsFCPcLDB4kGIQYdDCYr8Zg9ATi2Q21D+TlQQ5QXIbCALUPgxb3Ajkgey3kPYV4EiHra0gTL+LmDNyUiooKcAB3Awawb5NswfwMwt7CmS/k5XIQr22Q3QD7l5KSkmZCT4W9IBWQ+02EiVziGw3ICMN9H8+jM62GhabJJGFXwsjjQ85GXDfHxQWt2aE+5PtixBsfDPm+FR8fFPl3uZTbNU3ZnxROKo6LCz+NeM5DvpeKEAOIEAiU2Rq4PQ4j5e8HCbshEAhxOSsCkjjI6INx0P4mkLUul8szLIlEWXdA0yH/ANL8bdRFDfK6Ki0tzY36Pw11x4uBhT+ohxFHZGZHc8jNmqo+PnbsWD/8JrpU7Weoq+H2DgpA/n7k4S74YR5IzG9EffHiaBXx3IE03AI/VyuK/A+U18S4uJjFCQnxd5gXD5/s83key8tz6HDjHr20hIRstoMH4c4LoLmk+CRkpyOOdTBfDrthgfyl+nzueyHnApCw3W63/mVVlS+DU5LP54gLBr1iRgxt5Gy0iz1QyWh3j6P+ODMWQl7FHkGklfV6JtLOD4NXkJdOthf4/yHKivvqUmH/AJ6ZvggQ/2jYP488/QNpZT/EerYUSdiVVjtAPk6A+haMCur2UYTj/kBCEG0Q1z6kZ8S82rBhw8anAnRG2yRJ+5cCQuJ0OEHCoBTZUNzhf3oCWdM8eS2rlZL1/+JGekf9fqh9IEJdhlq/zVAqV/3WXblYkJekho0lnooN73DDvhf+eO+jOgpkrGyToectO+hw9HNGwDk9r02PL5ngix3b6M9rWBooHLsGelsgdmyv/wO1xp8cNRMQV7mkUytbZ2gNuw219oAhV+8xVP4cUNDKTlWjHzln7Uy5aNu7WkWf4UXcnBUTf3TW9Rpa2fJXHGljylQ9fLvmlA2X0yH2hDkk1XDqPsPlC91nLoN84oDceVCXcADCgPAoBhwuMwpgoDsWA8Njo0ePdmPAKIH5QdpjgL4ag9Jfoa4RHgHYXQg5J5uPJDX3YhBaaz4KcCYMg8nF5iOXXqZh0PsD/DbA/uvJyclLaA+ylQP1HPzXQL89JSWFMzaEkwMh9GeQzjtuvvlmGQPmNRicBUmB/wuRDmFG3PchbCPNQABpPR1hXkcaW007C2JARPyLQPaOFzbDQ/hDGd3P9AobAHKvBMG6iefWAb0YcC9CGvO8Xu3ZsrJsscSkqtKaUIz/ltTU+Eq32/UW/P0LabF+GqBca8aQ7X0zwp9jPkK+PkVR1FdR/mK2DZCQt5XgAINIOchAbCgUPgNuxabVIGAA55KpztkmyHoY5fAQ8rEEA348wtyFchNlxfCwexZpiOxbQ1pZphfQzOVCt6bfhHxbZRsNUUYoA+7BIjkRwPM6+P8+2lMm2tBDsOKMzjGq6qgFGYpPTk5YnJgYx435qPvYSeFwzP1MJ59RHilOp+NxtJUfc1kRctdDjphthHkN5EXa01CQTMXFxYKgJ3DJnNA9Hv3J2NgYkRdAVRSJs7+voUza0QbS0YaeQjjuyRLuKAdurv8x4jnAZXO017vhh3sU41B+96PNlMFMUvwA2qH10SEAeWNgz4+Fqcj/I5BB8h55jyH3OZQN9zyyjMqQrycRXy7CURcfDrW1tUij0obwL0NWZCnfhg0bNj4LoFPXimVZfUeSZEPiXiluzJeoXCBiCV/0Jc+OU0pWv8ALu52jdhuO2r2GXrvDcNdsNjwVix/JA6mioIRRvRvUqg5x0bazkn87HjCUOhCxkrW/8ecuFF/1WcVLMuOLl98RLFv2g0DNsh8Ea5a9GFu18odxlVt+GKjp+aG/esdLgeqOl+IqVv8glDvzWzG5x6YznLtwRp1csOhvanW3OHpCG3UAJLDHcFes+rM7b+4c+vEVbIhzFm64113XZzh5JyX/vuTxFlWbDGd24+mOYHKNrHj/rjgkA6zNkGXFUDSXIXt874OE7aWMTwMYvGeShNGMTn4COvu3YBQzABgYuFH8CZoxiB8P80sw5mDAvgphejCoXIRBchPdMXi3wY4zOGLvDOQOIisEiQ7sORMhAP/HYeD5MwkJ9CsQH5d5BBFA2G9iIMpGmK9zJgx+s5G+GzCg9cN/HdJye0lJSRgD4vUYGMWMI8KdDiWIH+zvw0A+hWlAmB9kZGTUYpC8HAPsSs7+wIsgDATyPBvyxJJfZmZmEgc+4TCAQSQJcd8DeZHBFmVwhculPbBhwwZVkhybVVU+D3HE+wKeH/n92iz6CYS8bcGQ97S0tPi8cDj0MMpsHgb9+woKCqw/DCNpQTpWQ+YgEuZ0Kn9EHsUsSyAQswBhm2hGmbH9ibAoVw74Frk4BCiXbdb+L5RrDuJ5C/m+gD+rALeg7E+jG8q5FrK+Bj1yvAfcqt26+2GUt4/5DPr9l6IMBs36RANyuSeMfyIKIL61iO91pK8Y+n2QL2brAgE3ZywbUFzzExPjv0E71NsMPAuy7/W6z/B6XXfxWA+E+SpnwhB+LdJj/YG6GGXFq72GRUqKH001fFN8/MAyIGd0g0Hf0zExgWuRvxwQskehpqMc90N+L/ME+8fR3tjuxqKcWdezkf5NUCfBLgPud5kkDK+E99vIEwkb/3y8E2bu3YoAfmvg52rzMQlp/zrS/jj3BNICz/cgzB6a0U7rIOOb0DnD9iDqazLKJhXuP0d5zoOcZZBHwnmknxds2LBh4xOFrCgq988Y6LRAwrgk6TScTtXQXDG/Ur2pFVrh4l5n+cr3eQQEN8i7q3cY3sr173uLm0+hgNraDWp8Q99tMkgS92JJDftBxkCW+Ldj0bKvOBzTSdScnvxlK7zFG/+tVW03HBXbQKi2GzrInFbVbkiQ66jeB/k7DFfVFsNfsuhdb/YMMXMTW70oxV+x9jm1vNNQ63aBYO2C/HakY5MRV7P8MvT+YjbMXbmuQypb957KvyN5AfioHsNXtvR3Ssr4MWow7kKnrBmKUzZUEDESTllXDd3r/YPfHz/i0s/HAQaEMgzAd6HT/yl0HmMgBlCo9zC4cd9TBczc73IxBoRroP8K6gD8v4IB4VbYbcVA9TbqZTsGsXwMVDfg+StQHCQjMyEmxsP+Xgw0P0K83Hh+Jp5fxPN55qxHOcI/AbeLoM6HbP5BxpHuVKTtXjw3kZAhzKVI29XwwzR8EWn5FeL+NlQjwr8I/7dB3wb/v4Pb+RiFl0N/GmFOhf+X6c6ZNsrmMij8bkT6/wh5B5G3szHonQf/3BzdDd36U1ICAfDBjn/7/Rb6zdDPkGXnRU6n448INwl+UlVVekRVlR8inipvwNsG84Pwc5bH4zof8eS53fopbrfrbbhvwGB7L+Q/BlnjKJ+RIG1TIOs7SM/LkH8mZJ8Jp1/gI4REQ+NRE263502328slvrORR2u/oxOyuJ9pgfkcAZdpWR4oN+776+SMHe3hdznCc+aSz/Vwfxpxnwv9AvifkunIBLfUepC+Y0BKvLHh8NluXb8Ribg8HApx2VjTVX09ym1lNGlF+bVCxvcR16MDZSRfABlvwE58SECfibjfgPEMXVdPRjnkKor8JZQNSJq71e/3XuL1et6EnPnI/3kovy+B2F7o8/lfhR33KH4X8n4CGeMg/x48/8Asw9OhyhkH4IyPd/jgfj7K/teQfS3LE35vQ3qe0jRHCdrLKNijvuRTkF+QMc93ofOj4JvwcwVJD/zcg3AHEe5u2D2GtF8FP7+F4l+PnLH8LcrwdOgs39/CzwmIW5Qv7LKQLu6L47L86SS7MJ8AfwbCvAovXAplu0Ebkc+Bn0vgLma/4H4Nnr8B+5mQ8TysDiJdtyONr+B5DP3YsGHDxmcGdEhr0SEZYGOGJEvQuUEfZEXxvO8PZpzqyJ6TKBc1vyyDHGm1uwxXRY/hKln9N3/xfLGvIqd2Q4a/eO0v3HVdhtrQayg1vYZe22foJWvelbPnzKafkpJWzVu65i7OZkn1PCfsBBCpA/DfZSg8wLWOZ4NxuRNudR2Gp2qzkVCzScw81G7YoLryl13qr9xuuGoRR0079K1GoG6LESht/ZU3faL4Iypt/PpyuWTJz3SQRbUeJKxyo+HPabzYE0qtlHTfbxwS8ucA2aSSuPTqMNxenRt0P/G/Igl09vxrbBbKlmc7WX+MefE8GYozeNxzVAwzN3Rz2aQEgwFnX6Zi8JyKMNxHx6kUbrqW+RWPQaaRCs9DQb8kNdPgPg/6XMZjEjAxcMGefxLOhTzrXCnO3PAPQ4bTMCgWmumaxfRioOQgNhnm42HmAMwzrziQHkt7yOHgHIMwIk6SHNjxOAnrDCqFgzl0ujM9JH6Uo/M5HA7zL1HCScJGefDDIx1YZvNk2TFXVR3WrFgQdjOhZmCwTOas04B/R5OZL+4NYznxZwHOkKBN8DgMnYRQzFDRDuFnm3FwtovpsY6Q4LIUyfgU1Fsz/MyF3MgxBiibfJIl8zECli/yyHhZhuOhRFwkTpyxg1HMXAJcxmTZi3emxCH2AbI8BWFNQ3PRZX06PPP4EjEbg+fjUOf7LFJLMG8INw3p47Ix0zkfz6ynaLB+uUeM6Wdd0J3lUo20Mo1T0d64zJdolgfLe5JZ/jOgpkOmaE8wT4OeB7delB/3V1k/JVAuZyKnaJpYOmVZst3wEF9CUhTHsXAT7RCKBIhtke2c+easZx005oHkmO2JaeN7cizqgMvJ02gHRTPrifVj1WUCwjDtLAu6sZwpj/Hw2VpeLoM769panmb6WS6sMx5iy/poYl1AJsOOeLyGDRs2bHxayJEU6W5vwPcT3e16AWTsGVmSXlOdkuHTY16P86cUeIqa1mtla/7tqt0hSFigavMzvBeSgQsbVre4Mxtf8VSt+41avv4NX8Xm1wMVG37rzZ13hyNttPjl35ezeJxctPYvThAo55gdhrN2v6FUnQRCxb8sQcJquedsl+EY1Q2Cxhmy7UawavN3fVWrxZlC8WWLV/sLFr0RqF7/W2/Fut/EVG/8XXzNpj8E8ue9EZc/Q5ygT8Q0rL1GLltvuBE+pnz179KL55dq/tgLHCCWThBMp1M3nA4eTeEE2XQYHp/Kgx4/DYjB4jOCIFlHwGeZnsMiJiYm6HQ6L4AuyOCQ5cnhMFzah9p9Wvn7sHKPJq1HAycI0w6PR+fyr0XkjoSjaQcfBfEgMpeRpMN8tHn5tNJCfFp1bcOGDRufC5xh/rUWEAdEBkscDi024K53q/IfPE7ZiPPGXeqvXx7rrlhzj1LVYXhqew1/3bZ7YnIGLtOuaFiWnduwZGLi6LUNOcd0jUuu3XhMStnyMZmlTWITMzcb+3OWfUEv22JIIFjy2A6DS4buyn7DVbULRGynIdXsBgnjyfxthtywzfDWdxresvW/pyzKyGuYHiibvKYufey6YzPGtI0tn7hjfPlxvZPGzNwzPq9mYeTPy+xj29bpRcuN+OqtRmbV+u7E2NzjND3wB6fuNEAwf6xpgccV2f+crkovu1zOB7hx2Qz6aSJ60BhucBo6qET7iXaj2XIbaSAayf5IGBrncOmUWJemmfpwfqIxnBzJWrIzYZmtdFMfKX4LTi4/mWYLVngLwxEXyoz2NzTM4fBh/H4UUL4Vx6cd10iIjn+kNByuXo4GHze8DRs2bPz/gFdXT/Y4nUZA8bwbF1cwI7Zufb1asepXXAr01ay7M7l2Q+QPxsMhpXJdlbdo/at6ZY8h1+8wJJAtvWGn4aomAdtlSHV7DCePk4Cbs4HXD3UaWk2bEaje9O+YypWRWa6jQUL50kZPduP7Mfktt+ZXtqT6/CkPOhwKl1p/FkoIVYTDqWmBQHyuz+criokRZ1p9XgOejU8Wdj3asGHDho3/Hrhcjky3JD3mV9yG15f0fFLxmExfecs6raD5vXDNygcKJ/WV54/ryMmb2JNbPbU/L29sT27x5N78jIbu7AzYU9HNV7bhPK2s3ZCrQMBq9wjSpdT1GWpdr+Gs3Wk46nZHlJMn3tftNNTabpC0NiNpXPc3KxpPrS6Ysie7dGJbbv6kjpyKSVsLiiatK8g4dl12+tj1uQl1q3OCUBkN27ITylq6vSnHPp9VOqvS5UndKclew+MO/jsQiI2cMP45wZqZOVqy8FmSiqEzRASfP+00MN6Rlto+jfg/7fzYsGHDhg0bnxxkWZurKq6/SIrXCIXTb2htbfUllsw5yZ/f/G58/aY/xjZ0vBU3uvOvyWO730mqa/tzQkPPWzF1PW+HazrfDFZt+62/ZttbvtrOd5XaLnHVEWe7eL2Qkwe+QvEuSl7izbO/pJq94pJwJxXIGo+78I/ebcQft//v4TE9fw2Pbv9Lcv3G/0kZtemPCaM2vxMatfWPnpqNb7qq1v3aW7P6zVDNwt8nlM96NaV82mR/bPocp+x9WwGB9Hj815sb1In/lIH4/+KyjUhTRkZGTXx8vHU6+ScKt9udam6kHomcfRxEl2l0O7AI33BlbrnZsGHDhg0bny24f0dWvafKTsnw624jMz79xJUrV7oSi+af5y5aaWhVnYZU3W0otZ2GWtNmSJU9hrNyN/ReQ6kG0arpMJw12w1HQ7fhGAUCNoozXyBj3JAPpdT2gGx1C8V7KZ31cOcG/bqdIGO8pxJ+y9oMpa4H8toNV8VGQy3dIC73FnvIRsPP6E7D1bDW0Etm/SGtds7i2KTselmNeUWSXIYsuV5ANj4VwnAkcN+SJEmbXC4XD1/9oq7pX3I6nbye6JBrckaANfgfiQSMRCCOCP6hpmk8YoDX93j2cdO86TSUfIg4kpKSxnu93letQ1uBo0nbUAyVHQHKiie18ygI7vkScdL+SEB6jgeB+xKMZ0NF7naErG6U+XX8A9i0ikaNKkk84Z9xiPQw/27FfZWmaXv4x6ZlD2RB1paoPXE2bNiwYcPGZ4BEh9etKDd5HY73Y1Xve+lxedsnTFjpChYvuUCv2Py+DnIl13YZ2tjdIFK7DOeoEwxnw15DauBfkJ0gVFCjQZgECSPBgr+aPYbCmS9BvDoHVB2Pr+gxVa9QMpRrDAhZdaeIw8UjLeBPHrsXxA7hx/Ceyg5DL1v8u5ia1gWpqaPyXd6k5yWHx3Cpvrc9ngB/sSeGHfQ/ZTDOnEAg8ADUWRjc60EU5iiy/Fuf7h50VU40EhMTS+Ni4haaj59muik7JhAItcXFJb6iaeIwzKEb3gkSD0E+xJlWsbFfBxkbaXl3JNL0YUniUecbxKksLi6O1wGNAXm6xufzXQtrZ3x8PO/PvAzmehCxq/UoIpYRDMb43O5nSI55QKppXa86la/53L7N5rEXFuFSQ6HQt0DC7jMPorVhw4YNGzY+OyTHxR0bcHne1hyKocuhv4bCudsmTHhQ0XLn7VGKVrylN5BAgTiN3mUoo0mM+gyJy44gTyRVTs6AceN9PUgaiBr/hhwgYSBT1n6w2t0Is9uQofRRkFENeZwtq+szFISVOYNmHgjr5FlkdTsNT3WHIWcteFHPmD0pNrasSFOTnnTJMYYuef/k9wSteww/0izRJwBBJEBcvpSQkCAOniW8LtftmjJwETXAvzMXqJK6IC2clsozoUL+4F1+n/8GjcdJORy8Y3ABZ4eCwaC46gaEoyAlJaWAZxuBZMwUs5W6OIuMZ0d9GIj0JSSkjImPT/wuzTz1HFoD0pwFItLK87FoTyD+SXhuBBG5KSMjQ5zYzrPLoC2G4h184oJlkKIM+Cnj2WcgObzGyLp4mfdGLoDdfB7OSgswvvqg1zsR8ngZu4R4E0BUrZsAmHeGX4C8Rc7KioJIP9KVHefxiMvc05LSxqcmpTxMOUGf/yav1yvOpEoMh0fFBEJfy3Q4XPz7NyEuboPX471EkxVedePIzs5O9Kiu22SHfFCTtZlRZEsC6VyKfJ8CIneHTcJs2LBhw8ZnDr/Hv0bXfP9yyh5DVgKGoob+5vEl7efJ33J24yxX6fKfqlVbDRmkiEuMUjWXGXeAPIFYgXQ5aqhAnkDCJBIxkDQuP0q1+6D3g6ztH1A1vHdyn+Hg0RWj9htKwx5BuKRRDMNZtn7Y7TXUyk7DV7L+X6705lt8ybOL/K7MMZIU+7wm+UHAVCPg8dxbWPjBJcmfJ0CavqS5XPdhEL9QdsqX+Ly+a1JiUwp5PlZcOO50kJ3rvS7v7W5dvy45Obk2FAj+yONyP8iDKkEADuia/mWQkK+C1NzCvzphfhnqWRCgvapL/Qn8XeHyefZJsvxjEJjoOxMPh4g70jchMTHpUZq5DId0vuVyuS4AgblW19U7YC2B9DWCIH4VhOcg1MtI5zruswOh4qXHJyHeO5GOq0gOEe5uqF+AjB1EGp9ISkrqzsnJCebm5vKE+F3Iw90gYWfHB+Lz3JrrcpCjc9y6+yuQkYL4b4RMcZVTOBzei2feEHAT1N1MB+2jEFlGtIDympOSkLQvvqTEpyvaTZB7gPYkhTExYZ6OLoX8/tkga9NBbLe6FE3czwm7lQnh+IfwvE+T5O8iHG80IMlsQFp5+n0jyv82WFkH0dqwYcOGDRufPrg3RlW9dylqwHAqXkPWoBTd0DXvv3yeuOvjPfFJesGybH/Rkus95av/oVdvNdwgYmp1n6HU7QPROmDIdQeg7zcc/Buyttdw1HcZjgYosTQJ+yoQL3Ft0QARk+sPGOIUffrnHjHOpDXsBgEDYSvdbmi5y18NZDdvSUubGg55U5fJUui3iuwzFF5NJDsNv1d5NRD4fPaCRUEQBJCJL3k8nvNkh4MXDc+UndLzIAAb4STznjtelB0fEzNO1zTeDenIzc6+IScrp4/mlLiUAp4On5qaOgrk6Hm/n/f1xd4D4vRFusclxF0XDAdvoDkcCt0MYiTCmeByGvd4cbaKdxVS8YJj6+R3kT4QlPFI4wM0gyC1gGz8DKq2qCgjGXE+zTsYNU29F3GKWbFQKPRVhFmHdCxBuOtoN3v2bBKyH8HPYpCv86Dfz7sn8/LyOtB+LkM+J4PM/I6zSW7d9VxsTPjnIFYzdEW9g3JVh4P3Beogf3tB1MTdhrRn2WRnZ1cgPbxXk8uGI5FLcXZYYnz8VhBBccq+y+8fq8jys4jzflmSnwv4gt8M+8OjAr6YHXBORB3shvv1FYkV3uS4+EsTY2NPYjiUwYRQMPTTGH/MWJDJA0hTBvwuQbruh5t1H6UNGzZs2LDx6cPvDo/2uGPeczg1Q9JchpN3TILoYGAyVMVtuF3hl/3+1BkTMie4QqXzZ3vKFj3orVzzrl7VbmjVOwylBkQM5MpRvRcEC6oB5Gr0bsMxdseAGt0HkmXuGSPhquMF4PDHsLU7DK1uhyFXdRtq5XbDWbDqDTln0YWxWS2F/rjUfJc35ipF8/zbCVLolFVDcXsMRdMNTVOM2JD/aDfAf1oQhAFk4nqQljXCBlAldZnH5f5RRkZBNkhMWmwodquuat+TnE5eoeRIS065JT8nX9wFmJ6engLitdqt65yp+gntQH6uAqkRMzUJSQk3Jqcm76YZ8dwK1UUzwWU6zp6ZpIYk637qICVidsgC0jYBMr9Dc2JiYhnq9emKigovz1GTZecjCQkJo30+72NwFrNAOTk5V4KYLQAZ2w23m2hHJCUl3YT0boZdN0jjl2lHEpafn38enudnpGfcBVLDTfN+ELJcLkmqsnoS8v1U0B+8AHF7QXJaEf99DAu/Ccj7skAg8CgI3q9oZyKaiEXMvPYHBJBLo9FwZQaDIa/XdzeI8HqX6lrgdEjfdTqc9yuS/GPE/VvkY0swEOD9k6KO8isrU1OSk+9C3Hx+GOV1H9LEOxTfggxeCP15LW/bsGHDho3/b3C5Yhbrms9wOhVDUWRDUSXokgEnw+mQDVUCEVMD7wU94ctCoYTy1tabZW9Z81K9aOH1eunqNz2VbYarstPQK7pApLrFsRS8P9LRADWqA2ob1HaoLrGvTJwhVtVjuKu7DV9Fu+ErWm+4clc+r+cuPd2RNrvem5OToIVT22Vv6Ke8jsghIx2q03DqmuFQNMMJYqhpfsOle28ZyMHnBkEQQAyuBUFZLmwAt8t1ha5pz2dlZWV63d673bp7K4hGrkvT7gFpSUtLSflabm7uCSRoHrf7QU3Tdrjd7lRJcpKIuUFebkpJSdpPWTFxMdcmp6ZyZoczbjeAyIi9WsBIM0bREH64BIo0ij1hMBeBdDzF2U8QsxRNkx/hfi1Zlp6HfO7P4kwRL/S+OSUlZTNIyQ9BsNJM+weR7lKkrxfhxUwd/GwFaTsH5KwOROcFkMQa2ifEJewLeUKVHtVTyXsTQ4HQvZAzEeUwHcTx2/QD2bcg7/0sB5fL9STkJqF8hi4HijwkxSXNdGuauNS8qKgomWVLM+FS9fPiwnHXow4G3Y4AYrUZZX41zSBnKxH3rTSDbI0Dgb2ERJTPBNIyG+m6fZiT+m3YsGHDho1PDxhc43XNfYNXdxk+l2ooTochO0F6JNmQQMwkJ+xAxtySbuiq9zXVFXtuMCEjx1E72+Munj/KXdCyJVS69N5Q6fJf+0tW/9NbvsnwVIOU1XYbWs1mQ61dD7UJ5i2GXrXNcFdCL177J0/+shfdmS1XBrMXtiZmtGTnxNRiHE/arPtCT0suz/sYLUG6HANKIhFTDUlzG07Zbeh6jCFJHrHE9nmBe74w0HeDQL2Ogf1FWN2pqsq3YX7d69WPw7Pqdus3glzd43a77gDBfRMD/bqEhIT1CPNjkI7puq5d63apcNfp/ge/3/MNmN/QdfVJj8vVq2jyb1RNfTQQ49up6drrICtPgLSI66IAzthYf/gNC+55AtF5VNf1t6HOhflaWXa+gzTuABk7A+ptkhUuHcLuDa/X+w2E+QFIygUgNZmcGYL7sxB1D1QL0pyH9vIi0v8aCFcHzPf7vL5fBjyeaUG/v1dX9R9qivLtkM83N8brLXNr+otoV7fHhGKuBtkrQRx3Qt4fIKsZYc/D8/2I61uI/208nyHL8gEQwNOZdkAQMPhfpCnqH/1e/8OwuNPtct8PMpmBtK1VJOluXVVPYxsWIQYgwkF2m6JoV7e2lmiII5QYF3dZwOe7T3JK3/ANXDwu/BGIn5dv38nlUTwW4PkmlHWE6NmwYcOGDRufGjC4+nSn8yyX5PyHyykZqoNKMWRJMZxOkDHoIBggYprhcroNjyvuf3Rv8m2aP2W2PyW7IL1wckrimGUJ8aULxyZWLF0TV7X6jGD5qpvDZUtvDZcsuD2mZNGtoeIll3mLl273FC2ZrRUsLkqsaE5IzqnNCCeGR3lDoTN9Pv8vNcStIS5F1kG83IbDCZ0kkDN0khNuUEiHqrmecKjecjP5nxc4iHMPEf/c42xRBogO/3AMmedNyVyCg54O0pICPQmKfw1y71Mi/1TkzI/b7UjjTBjdTZ2EIglkJJY6VDJIBuPhUl8C1JE2jzNd1pIaD7GlzGQrDijKoGzKpNnaB5VI4pGWlha2Lt02dYZL57M5UyVkgKxxL5pIK5THzHMqyoB3fYr4vQ5vglkm3LsmgzixrBhnwJSVjjjTSaJAlGJAhBpSU1MvgD3DW3lgWOEPOq+iogwniZX5bMEiVdSpeA4Yf96w5JCMZUO3CJtVTpz9YloYjwhnxiXKwIYNGzZs2Pj0gQHXLUntisP5G4xMYvZLASFykpRp+p9dHtfFAZf7cr/q+rXq1AyMW4asBgy3P+GPUHerevAkbyBxYUxMypjE9NzSUFJWZkJ2dmJ2dlliSkpuelJSfnFiVv6ouKT8mbFJmVs0T+gSXzjxBd3nEUuOiuI0dEX+iy7JL8hO9T1Fgb1DQ/yamJnTQcBcivQvn67dyBkZM9WfO7ix3jRGQxCB/v4IAfjcMUI6D4ehaUd+Bl3OHQ2R3wFjBB82PgcI22aQO+vsNyuuDy0HiA5DOR8m3TZs2LBhw8bnA1mWZ2AwfEQC6XFC4fkXXq93qenMvUmjNEXb49Y9DyuK+h7GN8PhlA1NcxkKlaL/TtXcP1V013OSrD6hqvqTsHtW1d0/1l2+32i6928ut9eQJO4/0wxVVQ2P1/Oqz+e+2u/3zMAgnIcwB+D+niwriJ9KNlwu1+uapnXmhcM8j+r/CqIHcUuXzFkhPo80+H+WGI5kWOm2CMohfsz9UdHpH5oXhrHySd3aT0Vd2JvlYMmPjsuKz9KJoXFFuxHR4awyPlpEh7XwYcJ/Xhgu3TZs2LBh478ZIFqpHo/nYhCfe9xud51pPWgwCGYGQ3Af4/f7D4RCocdgBiFzCMIk8Q9Lp1Ns7qdyco8ZFcyKwqVN9W2/z/d0MBi8GGpeTExMunmQqACXwRDvZsh8B7L+Cf+3canKdP6/hmiSQUTMH2H26dNCdPqGwnKLdrfsotMvzFEEk6BuPVNZYSxZlj1h6fD/gYwosifCtn7gRkUzYYW1YLkPtY+GRQqJ4fzy2SKMVFbarTg/Cg6Xnv/P+P9cLta7YMOGDRsfDtbeoCNh9OjRbp/P9y3OapGEkXAJIgYVIWBQJGAgbX8G6ToGwQ7XOYlOG0RwJuSuNe/5+48CCORYKG7u/jwHICvuCMkRTx/gaNJGPyMRk2HDD2k39PNRBqJo2Vb6h8NwaRguvR8m/CHgnjX+UWo+fibA+1SBjxHr4yMHz9XQR0yvSfqPKj+A8Jc2tSWcNW/T8oJ5m5sEOf7gwyFaltBLpq7Ny5m2aHHutJXLy5o7lla1tEXvrxsB/ZLZHg7j5/8mAmlp4aS8wX/dfggMam+BQKAe/UH0HsZh4fV6WefWocz/bRBtIKa2NZhQv3WMsPmEEKhZkZs+sa904GnEbROD4A7np3rT6xnmiP49Y9ZUO6pa4vkRGjtq/nFxNc3iFo+BuP7PfGzb+P8MTdO6SLJIvEjEqGA9aCaM7uhkbk878vUwH2c24jMBX0YMijxr6mLk/XKoK0AYz6CbruvHI69/jIuL3BH5eYOdjCjTwsJCP9J5JtJ4Ah4VHpuBujod6nIMFMPNegozCHEvBpErw+Hw7mhSnBifuBVhr3Dr7jNBUiK3GKQkJezJSE7mIa2ElJycHKfK+olOh/MK2SHPNe0FUJZaQlzCKRh8zjA33PNcskyU4S7EF1l+To9NT1Fl+Qy3rp+Cx0gbomxFkfZwg79pJfPDAOhAHZkds8h/QHE6rkCGLsPHQOGAtcPJnxECHt/ZsL/S7/V2m/aDwPPUUJ+8fFwA7ZzXZl0MdSna9hUog6tY/4mJidz8/4kA+R+LepoMYyzk86/Us49mdjV51NQpKccvPCdz1vozPDWzVprW0YjICE5YcnLm3I0H8lraf5o6a7M4psQE/Qh/rf39WuyE1cuyZm6+KHvqku7c6St6ylo695ct3PHF6kUdos0MShf3Dg4mc9H6fwzik1KXJ2VmfvA3stNxLur6ItTzRrzvjTBfinq5EPXCMlBgPhF2XEHg37eRgR3PE+CHZ9Yd8WxDtEseIsw6j8Z/XNkNBtuCuX2gsNHvH7fjlMTjdvGGi48Hq41Vt+TFTeq7L+H4veeL5wESFt3uhis/px6fl+vPqhkFszXeDOfP4Z7Q1hI3a+9L3kk9k9nvh0e3NAdqFvIHJPofGpcNG58PMGAcg87mLxYJI+mCdYSA0R4dF/d2RZ/6/p8MBfkpAFl4HIPzhSAw0/H8U3S0V6PDTUV5PAMC0WL6/cyBdLWAXPAHBmfUzFQJBvU74+Pjd4GcVGVkZMSkpqbyqIkm1A83xb8YdQZXpHMBAWlOT09/Fv7GIfw3kcd22pdkZibFx8b3KQ7HWOR5NKx0Li+iR7sw6PW8n56UuoL+CF3VT/PonnM0zd0YDoYf4zliAw6OLLSJr6UkJZ0OosdzxjTEU6Kr2sOqor5JgkRvJH7xcXGX+b1+EquVIGM8ysKJtCW6XPrXnZLzfZS/OPUfpMwTCgXOViTpPY+mzaIdIKMQTkVaj/V5PPtBGh+2zhbLzs6uT05M3gbjOM5E0G4IFMTTlJKSYhE3ogD1fjfUJTAfi/oeh/LbgbKZM+D8sRHp0Jl3yP8iyucc0+qwSBs9KzV95qrT0xu33e6tn2OR0EMQN3lVfmZL5+00Zy/cWZAyd7P4CzYCc99d/vzO9uy5nQdSppruE/rF3aDFS/YvrFzWd97oFbv5B+2wCB+/dkrilPUc6P7ToKdn5mzilVzms9PrdS2MiQm+hQ+FVtRzJt6Zu7xez0Mg3vzjV0L9zEpIiP0u2hD/ZI4A7TsT7eQptOXIHbMjIELcCMg5DnFx9vO/AVJwwvp1NPinnrI6ae6ZTwrbCI5u9upQgIg1LA0kzDr56qQ5p51nWh4J0cQJiPqA+AARu8DUnXnpiy54IHnhOYM+HpNrN3gSZnUtTZq5xT7OxsbnD3REWRign8UAKTbbR5Mvi5hhoP4jBtjxZpD/dIiXFETry/n5+bymiGRlGfL5yujRo0kc7uAzymQaOuFj6U6gU82Gn7noYMXl0yZyuQ+PX8HmzIfokNBpp8JvIwnu0INE4TfWlDHomiILICLrcnNzI3+RFhUVxaL8b0ZaLsRgMY178CgDaRRHfZCQgWQ8DlI2UQSIAvx0xsbG3kgz9IOQLQ6Q9brdB4O+4DqQPB6FQVhp8KQmJT6UlTpAwph2VdG/5lJd4jkUiPmGW3HXT6mo8Lpdrqu8bu81IFAzkCbrMnBe9j1KlqQXOMtFCxCchphAzL2MK7OyMpSakvLlpNhYzkA4QSpzFUV6DmXHr1PCmVGeEeNSlbs1TW6iRRIGzXT4E66AS9Ofz05L41KfGgoGbxjSLgcNCKgHN/It6hhgHkU+UWbnooytA3T5zCWKQfVkIhFpI9k8BvokwzAkxEfzRPOoDqIIqhF2x1nlgLbCd0pcbo7y2YN648xbBCxX1OFoqALTytqz58hp3bope0HXpcK8rD8ha8Heyvg5O/OSmnumZ8zaHJM8uysufV7PHpCvpwqX7Z4T37rFFzN5QzC7edus0iW9s/OWtokZyKx53ZmlS3ZdRXPM5B3BhMaOU0JTtnwtYXrPspyF/TvLVu7vLl22tzI8vS2QOr+/onTlOcfkLjx1bsaSU2MS5+7ISpq77/bY2V2nBKYuyzNnLiLllz1/c0Xy3N6mtJZ9E0pa+8We0NSpGyvTZ206NuH4RYlpo1vc6Y1rUtJnrWlMn7FxSsqkJh6tQkQG0djCsf7g2HkTM6cuml4ytUUQdoQLZ05dOz19+pqpGeNm8Tovh3dMc0IqSGdw3MrazGkbjyOxDY1fUp58zOJxiRVTIgf3WsjIza2Fn+h3QcQHcn8F6mUezbGxoTmJifE/ycwcmL3F81K0E7GUiPd2qiw7+AHANMloQ/egffTATDvxzrH+UKdTYczk7Rm040yqOZuajzbyJOr/NChxuT/qeQbkMjxJ3xAoo0D0Iu3A4ahVQwXjKlLq5o9NqFudEzt2TV3OjI7j46atT46pnZ2RdtzyaWlT1oxPnLjseFdta0ba9O76gpb+6QnHr03kcUOp07fMjJu+fkLCtM2TkydvyAiO31QdnLDxOM+x65P99U3I5exJvqpxkaXauPqFBeFjlk2JO37bsXl5bWzTSur09orkGbuOcY1rmxA/c09PzPRdT7iP6x6VtPDiebGN5z7qqNucnjBrb2Pi3H6Rv5Ll/Rk5i3Y3x83YPsM3bvWA7Op5md7R6yezbfombBB9gb9uTWHqtO5ZmXP38DxGgaTmM85In3/uBY5jlmd4p3Qc7z2+PdF1THtG4pw9x6NtigOnXcduGK+N3VQYP2Elj9VxeEfNSfSPXzVwXdvMPZn+abtnxc7dNckxeq1oR6ghxT+9b3RS05nz8pZfcUfxiqvETHhoUmd5xqydMeEZu+enzz/pubhJbWscmStd6TN66wrm7mrKnL19jGPCSrFaEJzSU+WbuqsoPL1nanjCujSWb/rsnqlZJnELg0CiTU4KjVs9IX7sikj/BIj2Rt1XPnN8wrj5k1InNIt8OBx5et7stgnJ01bNjTmmdWCJu2KZN2ZaR6lv6oaimGlbpwWQB1fdwnS9qnmKo3yceAds/PdDxUDRiIH+ZHRSF6Lj4IGXt4JAfAX61SAMl+HrsQ0dy0fdY/F/DWKgBgH4MgbStTQjzyejDF7hXYvI933I890oj1OhfgqCkw6Ck4ZO+qvoSM/krBOI1z74L8bzT0BcH4Z/3mX4E5TfcSQWwB7I5AXaD6CzXsU4LJDMwW43ypMdE19YCf5SIOcsqDMh917OnjAu2G9GXPNBpr4HYnwi3B5G/JxViZANxJWOQeciDBQc9K0OQADhciDjHoS7CB39XsQdwgDiArleE/AHrgj4/A+CeZDQMJxIS2ZG2sNFOVmRpTDZoU9yaZ6nAr7QmalJGfNhpTCfiXEJz4HMnawr6p3BQOBaDEBiQERZVSiy8hzvtuQz8rrS6XBeSzOXL2MCoVv8breYdSKB1XXlWb9f4yAk0i6WIzXtbr8sHzIzxZmyuJjwrUUpRbGxGPwkh7Q/4PN9y+ty84R9a+YjAtRZEeojeqlOAGm8BHl4CGV6JurtUs4qmk6EKFuUHQnYIyirl1BXZ8H8FMrxWpi5JIw0+2dnZ2cnQs7NqKtLYfcc3NYiv0kI8wLKXVxhhTo9AfaDvvRZDv6gf4036J1kWkVQ0LJtS+HinsuzF+1KzFlx8Kb81af/NnPJvsvSWnbck7Vwz1lpLZ156c091xUvP/B6ydL9J6XP2VKaMmPTOdlN2y4oau15oKRl95UFi/vjUmdt6ChetnOUY3qbXrB476UpjR2n5bWdr+cvOvl7WQv27M1fuu/YnIX7JuUuP+2anGWnv1Gw7OyripaefW/OopOujWvqm5G5+Oyfxzbt+Kp32kIMmCBhJklMmrkmM2Nex52pzTuvzFxw8g8Sm/cu8s/amJ88u+0sDGLnpc1uuzY4bl5OaNLSS1Jmrb0gbfbWB9JmbD0VQZ2oCMpwcj9b0pSVB8PHzN+XO3vNPTmNa04Jjtsckzpl64GMaesvSZ+24cqEaVuuDs/qTE1DGpJmdj8Tmrjp9PTZXd9KmtFxTei4lXtixy75euzYxeLvb1Mu4UzPTZ6bkZsy1nx2WMezoF7Wx8eHL6M5Kytrqqapf0xIiBVEPz4+9gvQ3Dk5mYu9Xv0g/H4Z7eYGfgChXX87JibmXtTx+aj/R/FujgXxOhb1fh3azjlowxfxnUd9Pwe/J0PO8aj/X8PfN2DXgHa0FH7OwHt7LeTyOrHI0j8hSepqtNMP2gE+HHwFEzanjF3+vaTRK6fHjV/bnjpz56txE7vHB45dPC1p4qprUqeuPSlu4pqnPWOWT0ue3tOWu+DUPyXP2j0tacqG8akztt0cnrp5f9yM9pfipm1ZAAK2Kmby9h8HJm9fHDx2aU3s6PnXBBumiKV3T8nMpLhxS66POWbZwcQpvY8mzjy4Nn7O/pVZC8/4TXLTiTe5x21rT24647r0hRe8oR/ftzFt/gWL0+Zf/HNtXFd/SvNJt6S2nHKlY3SnO2PBSV/OWrjvisTGnntiZ/Wc45mwJcl1zIadoWM3nR0/o+vy4OQtkxJAgGIntn0xZVrXvpymHT/Ka94p3suU+eeenrLgwnMc41fVxzbv+2nS/JM3ucdvrk9u7n82cd6eterU9lrX+K3n+Kb2nBMzu+c8x7EL02Mmr78tafq280juQtP6Lg9N33114oL+x2Lm7zvgmN3vSWw9aWtS8wnXIO3n5C+45GcFiy9uSpqzd15Gy8m/yF50cEpwxt7u7MXn/S44aftBz/i26qRZu27Pa9p7QVbz7hdDM7vHp8w/a03CvNPf8M0+cFXszF1XBaf33BOY1LEvrbHv5oymXTfFNvb6E6Z1bAoeu/7L4QkbLkuesvUOkjvmR3yw1G5Qw+M2rPbXNJ+aeNyCL4WPW/gFR950Pfa4bVuy5my/OHXGui96jln5VUfVqvxw0/7+hOYDv4hv3HV53KyuWxJm9d4cOm79fk/9gi8FxrTuKClpjfz4ZuP/CTjQgZwEOIvwn7oxdwRYREMgKSnpBnSiP8JAzFPl38IgKr6e0dl+x+t1i3sc0Tnfgw50Cjrf/ehExb2R6JDHgHT9HJ1wFTrb+9HRsgN3oiP9IgbzjZCzBv5fRSf8deg/Q7jbzFkOxm0NFhas9AThtwlqLuRchQF+O9IxF4P3OAziZ0Om2LPGHyMQ32swRggxSNj0nJwcEj3K4pesF/6C1kwN6vEg0vss8no78hKIWuJ0hAKhXaFg6E765zPdsjIzH8nPyVkkPBD46o+Libva5/EbiuLijIBDU7TdLkUTsyxIa6Fbd7+GtHNGiEtwJKcckMRXf8DrbZOdTjH4YUBUkJebUAhiRsKcMXyGMvgMOKdMmeLVVfVbIGLWEkKkzFLjk5aDTM6gmTMi1Dnjhnx8NSkhQZRRNPDxsB1xmF/HHwCE9VKUxXUsYwyMa1hvtGfbh8ZBMsAyQVqvRb7u5uwj6no/6uIemtFmTkP9n8J9eih/MWuJ+t4HeWfx3YH5NphFG4KMA6hHc89LBJF2CDij92VVLOpoK27tuKwQHX3+0hNPL1hx8MXcdSeWFizfv7Bk+Yni/s7s+fuOLVx84F6aCxbuX5s7r09cFp89pz2xdMGBl0uaT2wpaG7fAnYily3fNaF06Z4nSMxKWvt9+QtOfCq7ZXdDweId4woW7Ti+YPUp+/KWn/KT+KaTckuWHixJm9v3bMyU9rLkead+JXXe2STdjpzJG4KZE1aGSia0+nzTV8enNXeXcRkqc8GZF6XMO7k/sbFzYmpT300Zzbtr0ubtGO/Ia9O9ExbAD8p0Vu+GnOY9t9XWXq5aRC59ypqp6dM2fYFXqRUs7orLmrWxMnba1saEGR1sU07HuLb42Jm9j4Sn72hOnLv/7ITG/fd7p/QnJDcd2J7UvPc+x4SuuPDxbR2xEzeeDQpmvVtcvg/mFmWtMGc2iUi5oo4rfT7vMzCGUG+teP8fwbt2NZcnU1OTN6AeS1GnL+H9ugd1x6XJd6HK8RF2N9qQ2IqBNrMfpOpihNmHOt6PNlKKui1iG4Ssu+D3XPpjvwBZE/m+wf3naAN3wv+DUFwSFVeE0RtUdDuQWF/ChHLKmNL15djx7fX+GacUxMw84anArL2L9Cmrjvcdv7qEeXYdv/58edLG4xzHnpyc0HLWU6HGk7b657SN9s1um0ARMTO6zg/O6GoSpKTxxEcTGvu7AhOW5SUev8H6uHFyNjJu3HIxCxc75+QTEprOvCB23qlz0pac/6PEpeeK2arkBec2ZSw8T9xhm9Z80vS0uaf+QB/bk5vdclpDxryDDztK+rX4uf3icn7U09Lw7N03hmfuHJU2/8Q7chefMSahcefk+AlbfOE5ey9NmrtvC/1lzetamL9g5w+SJnZnZs2/+NSsBZeImd+8NVfelbvqC+LO3YxF51ybs+yCVa7ZPV0py869IK755JrA7J31jtrWYOKcHddlztt3QbihLeCf1lvIdpS54vTOlGWnf903+2BR8sKz7spac24h23tu63mP5C44qylhwcmjM5ef//30ZWdNyVx5albG0tOeyN98Tg4JVXBKd7ZjdIs7Y+G+G32zujfEzTtzfOz8g6+EFp48N6b1tIyYeft+6JnSMTW2cW9hcvP+p2Jn7ypKmLUzh7PI3indZeHp2x+JmduVbs1mpzbuG5U0ve/WlKZTYmNaW4PecYsqfA1tJTGTe78amL5HzJp5j+u4JDR93xnxLSdviW856dmExaeMSZy3b2L87B1PxM/sqQoeu+x4/+hFN/JnCPq3YeO/CeJFQSf8FXSc3MzNfSBiWYKQJOd9ycnhZprBEe4rLMxjp3UNOmdxByKBTvYZ3ruITvUL6Gg7aQdScD3IEDd9d4LwXIjOl0QJfW4wxyJEQHSnayEyq0Xg63sLBnp0tAMACbgImrjEmgM8nnmfpJje5jIG8kFyKGRgcNgCgvBdpO+7GDgmYOBZj6/+Uxg/BpZrQHYupD8gko74uMRvJAQTxNIZIGdmZD5RXFgo4mOnoqmuyxB2IvJX5PcGf4gBZSJIGOMUS5tt09t0l6rfrqoOsQcmEQOTJivPWySMZEpV1K/SzOW65KTkmzGQiSVdLuXIsvIMiGpk+ZXLlqqq3O12a4KoWbMcGOhqMtPSWDaDjkShnpqXlxYfjv2WsDT9M+2cwY0qe8kibhikL4N9pD5pX1VVFY909XMARl0/hHItRjl2IG2Xm94OoC5F+aEMTke9s15YjnnwewbawisYtPnjgQPhOat5Is2wOwHpuDTqD0irvq3z2AbsTSJWs7Rje82S3i/RnDd/x7LiRXvFnZ2FC3esqlp94A4YnYXzdk8rX3KSGBjr155xce26MyIXttcvO/mbo1acur2spW0pN9qXtPQdLF+8QwxyhfNOnl+6+JQ7HRi0cpq3bcxfsjknZ2HfjNxFu+/mMmTa1M5w5sxt30yf0VGX1njizelzT1rIpcUCfLnnTF55e9rExedzGSZ+Yltu4ow95+QtPv/nOfNO2ylmQxp3HsyY0/dEJgZ/krC4aR3J3glbFifN2Pl4yaJT72acFgnLmbp5dd7M9i8IYmYieU7ftrSmvmvMR0fyvH2XxTfu7o1tPLA0Zd4pKI9+JbX1xM6UhSd9CRWvJszu60qe0XEJZxjMII78/LTU7Lz0zebjUDhRJ3ehXZ6E+p+P+mtGPT6M96Md7TCXJA0k6kHUFfcWxsEthwQefh9E++B7zfa6Ee3wGpCvdNTr7WgrP4YSfQXkXAp1Fs1oNw/BX3N8fHwS3kdeH0ZSGI8wiSRs9AOIehfbFQbIF9uFpRwpkzp7k6b27fEd33tsaMbec2Pn7LvCc+yKqfrEgaUvffyaLa7jt+xWp+6rDc456fyY2fu+5Juy7ZjA9PViWTV2Zsfy2Gk953DQT2g8eHFS80m3xk9tm540acAdQPytcmDC2jzXxI27grMPfD+l5YLT/PNOzE9sPfWhhPlniD2W4eknNKc3nyIIf/qcXVOy5u5/mObMxl0TC5YcfIxmR9XqeM/E9tWxc3Y/nNLcz7tenSnNJ2zJaDn4ZHhWz1ccIPGpS896LHvpWWJvWdnag4nFy3c/n9nUMyZ/4WXnFC35gvhIK1p51UOFKy4X72XukotvyFp6qfg4Slpy9rfj5p/8o/SlZ4oZ+twFZ56Y3XLql7kUHp6+Lg0fDvuK157z45wVZ10Xs+CsadnLz/8uSVXFlDO9hYvPvrVgyflzg0suiUlfcdFjGcsuOD5/+WnFGUtPfTFlYb8goKHp/RXBKW2XZi3a98vYeTuXOyb0u+Ln7n0m1HxiZcKig4nxC/Y/7ZvZV5w076TMtNYDL4Snd5cE8K74prbPD87s/GZ4dvezIE5iqZTInX/C3LyFp3yjcM3pkVlP/8S2sXFTe+9PmXuS2J+ZOvekjalzT74hZu6+aXGNe77tb9oZmzir+7ik2b23xrTuCGbMbZ8Uf9yarzhKph7yEWnDxn8qBgY7E+iMSZoiy26iMwQURbonNTVJTJUnJyfeVVCQc4zLpe2MjQ3xom4HN/xikP0OCREe+dehWMpCB34tvqZXgIAtBlF6FB24G4Oshs69k2HoB4jEPwS0FwMUOnr6t/525ObgRRgYxEAM0lWDdF9L2SAjefB7gMSGe5VA3sTMQzTg/zT4uZJmDBAL4+MTIoM1AYKRGwqE+0EuIiQ0Jzv3O0lJqWIGRPyR6fXf5XP7xEAjO5WrXaprEQjHhIA/8PCGDRtUyoiLieNypCBdJbm5eaokP12ROHDRNtKeGRuOvYE/A4R9vuJwKHQD0i82hKPMYr1e3yASxrzouvotj0cTM15EYWZhVm5u/q7RlZWpJC4IP+jqq6Av2BQbiLH2fglgABwHUsWfDqwyjwxwqKdzUX+RJUiPx1ONsuqPImwCyGcnykYQGJi5nCtmtDDwngTzAeS5DGT7SQys49AmNmOQP3ns2LEpsOOy8j4z3E4M6GfSPBKYJ2vZrHJh+4bKhV1i+ba4ZefyysW7xQb83Ka2ueXLdghzfmPP5PKFezmD66hZfnB91fITflm6cI/o3Mubu79VuXDHceXztyzm/rD8xs4ripq7tyTP3hCXO2/3i6VLDp6WOGtbQ/KMjX2O6dP1gsW9TXkLep6Euycd5Cp31uZbsidtLchv3veV/Ob+FcVzVgz6QSB32qZpGdO235U0qbs+Y/bOnsxZO3clHr95YvzY9bmO5A2e5Enr7kw5ftOiuGmbbtPGr2nMbT5pevWy0x6qWTgwA0DkN24ZXzB927czJ2wRA1fCuDkV2XO2zs6a0/5iaOKaTJLHlDldl8ViUEpt3rsibd4BUR6p83ZvSG7eKQhqSmPP1uRZbYN+eMjOz27ILcy1bm6IhmgDqKcdaBM/ys/PX0w71NeP0D6vxjsUJrHCu/w9EGpB/tE2u/DuVqAd4X1IEv0E6vV8EKkuuBVUVlaGUP8NaLsvURbesy/gvRVL0GhP34HbQvgrxPv7IkicmFmGnGVou9HL/9GwnoWeMnHV2Py5fQ8Hjls3LXx8d0nKzJ7vJRy/roMkmO7+UYtGJc3oujd++s5WbUxXUea8E36cNbd3h2PywMxJcNKm6rS5u+5MnLV7mzZ5b3HawjMfS5mz57z4ki3W/k1H4fyusUkz2u5zTVozJnXuuRvT5593RvKsE6alNx+4N6PxoPgQTJy0e1bG7BPuSgFJyGzcuyaraf9DtM+e3V1fumj/d/Om9wdijm/7mjp23ar4ye3j0hp3XFe0aN+UzOY+vntyYNrWq/Qp67cUrD73izmLTruFM6g5izrqCpb23euftDW2eMmlZ5cuvZyrCY6ixefeX7TwPP5o4yhdeclTeYvP/iJn0rhvKmXhaWMLV57x49oNl6sk/gWtp1+QNHNzcdL0tm9nNnYuqlhz6vzCZSd/JW/h2WvLVp/7m6xFJ4ifSvKXnPJU4ZITL0matyczfcFp96UtPntC3aZLCktXXfJE5oITZ2a1nrQ+ef4pz+uTduYkzdx9MG3+ift8E7ri0uYceCJxSn+ZY+72UGJT9+OBOZ153ubuhOQ53U/GT+/JTWnecWVoZufpwSnbspPmdt+b0thVnQPyxDgzZ24vzp+74zsZ07aKWU9/XWNh7IQNRanTtj+cOrtT9K0p07v3ZzXua0+cuXNU0syurwcnbA8lTNs+Jm3W9js4g+ebsHpczLgV11v1bcPGfw040OJLtQsD42/QWb6ITpkdsoUWWZbeAgn4RigU2Azyxcu7v5qZmVIdGxv7NUly3u3zeb8JM6fq2cn8moQLA/hadNCvw+8j6LQr/X7/zYjjO9C/igGfftmxikEWfkrRkV+OQdv6M83qkIU70sOZM754gjSgAw/B7iJ8Ud+JDv1b6Ni5fyQNcl5GHl6E/jWo++CH+1tI5ASZA/gHYg4GmafgfisGmXsw+IyKi8tI1lTPxU6ncqtL817j98dG/Tko7XW7vG/7vf6nka9iHsAKgjNflbWHnE7pm4qssLMMYjDzxMfFnaUqygMuXb8deebfpM7C9MIUj+75kuyU/keV5XNAVLhPwpmalNTqc3u/JTmd3waB4YZmBzdFo8zOVRT9zz5f8HrUhVhCwqC2E3H/Af4e4kxfMBhXrWuuJ91u389USb0FpOaOpPj4+eFAuAHybkHB3erV3SfmOQYTKMhZgnK2iKkoWxIdYDvkv4ay+xFkce/jrTC/DP9DN/Bz0/EP4f4a5CxF+dP/j5DmtSjPn8H8Aw7OqOPvwPw1lPMzkP0z5Hk90v4TmH+KeOYgHPcN/hyDcuRPQ+499IU8u31h36C/cAsmzZ9btaDtxarFO3+TM7vz8qKWHV8tWdD7Zn5Le3fB/K3Xlizq+HVJS+fBsvmdt1Uu2Pn78uauS4tmtZeVL+w7q3xB9wsV89q/kjd9I/c5Svmzl/fGT2j1lc/f1VnQ1PtSyuR1/cUL9n+9eOmpLybN6DyVm40zZndNypnfNy+3ZdePSxbu+UZhY+ftuTM2rijBx0PGzI6ejBlrHi+as2Q2SRGJIlVx44bxhY3bHi9u6rgxc8aWe9Ombb0vdcr6jTmzN9xa1LLuG3lN6y5LmbapsGBxzz15S3Z9vaj1wH3VS09+s3x+z9akcVO2ZE+ZszaP+9SmbdlXOG3bt9KPX/rl5AnN6zJmLYnJnLzixLwZK+/NmrbiysTjl60NH78xtbh1x+O5TT2vpUzZuKpw4c7n0+dseyk0fvGKtDlbHkubsfqZ5NEzeHah+JM4KyejrzY58rPJIUA9VCmK9nMQIdEufL7AbbKsRgiyJKlLVFUHqXLeivezjR9PqPvFqMvbUce3od2fg7BhEK7taJsPoJ5vBnHbB7I2Ee3gV2gbP8D7XoP37ny05yfw4TMK7lMh622+g2hj/YiGM7lsXwMzzZK2Ny0hYeDvSwP2sGN5Z06YG8qZvvq7CRMWiH1rGZPX3Jp6/Aox+0xkTljpSp22/q7UGVvW8zl3bsfX8xu3ieVQwMkZzLw57TdlzGjHx0C/lNW876rsub2CzOaOmdVdhDIvbOyoq1i255nyFf23lCw+/fmqpRe8WrHgxPsqF+z+Q1lTm5iVTJ3cnp81c8czWU07Li5YcvK38hec8I67ftnmwpbes/Oaev4YGLtyaX7Lvq8WLzv5m3ktex4oXXrCqznzer+QN7frK2ULer5Z0tJ1S8rc9WNLWvpL8uftvKdoXtddhfPab82cu6WqcGHX2LJFp/20sPmEn2ZM3VybN3fvkpw5fc/kt/ZfXwbCVbD4pLPSGttPyZy57frMqZuvy5jZdjA8fnlxTuP25/Pm7f5hRlPf+tzWXd8qXH7gztLl+x/Pbz3wcmbTgcVFS08+KbO5+6n46RuvyGnd+Uzh4r2n5y/s2VO8aP8fCpq7r8lu6irInrvr7vzmrq8ULDywuWTZaS/nNO24Ka9pxzPZLbsfKJyHD5Cm3b9PmrJlX15z9xdSZmx5PXjsyt782V1XFjb3vZUxZVtvVmPfxVmNO+4pnL/vxtIlJ7xVtHDX/uCYBav18plbuIcye9r6dZmTVt2XNn7hF+JGz+tPrp3tyZq8aXnezE2P5Uxbf1PcuBW7/fVbY9Nntn0ha872V9KmbdqbPn3L1Zmz215JmdnRHzut7dr4yeufDY9pFasSjoEVANFubNj4TwcbMgd8/p2SxdkYWppLW5z65YwCbx7gVzrNVAgj9gvlgQhZBzeSKNGcjsGYS480UynoqHkWVh4Gdw7kggCYYNxu2HNjbGQpBrBeruiXLNpMgpFvETdzWY1LiNkY6EmiOMtgyWM4xmmFj4OfSFi8zdpAurR8j2OA+ACWX1EuZvrEeV7mMhqXPzl1H5kxAxhfblR5OElwXQ7xTP9U1tKhE/4ydcfA32ImZKQJflzpuh6kvUg/y92MP4v5JOGDmX8kZTEf0EXZgfjxi57PVNEDr5UXltGwfzxCMY2UV0CZiG/okjEVn5kucVE5dKaBy1AJIFpMQwbTYLoVcsbP9BMw008zSSj/lMwCCYv8yUcy6I51p2BQFksN5iyYk7NRpau60itXnJyaMrUrnZvzU5v70hL5Bb64K66ouSO5pLUnqbCxN6WyZXdqYWN/5BDaktb2jII56xivQNLEeZk5MzasLmm9WcuDjJjaDcG8tjv1nOXnZYSn9wdymvbN4GxGwcITZuQvPHB/QfO++sLJWz841BZpip28aNhDbrn3DANwbuKUTQlUwm7R2sTclmV5mStXijZSvvnUmJSFOwuKl5yUWbioPyVx2TKvo7IylDN5cmSPC8hYWvJk8ZeYVWewW5oWd+xSq106mPa0ls5U/jVW0rojI37mliTO9sSiDBKbNyXEjm30k8zAK9tf9KxBRGYUWM7mn5r9Ej5MmBYuGUX75XvCNhWpL/PdKTLfa7GsbtY3/Wn4KKMM5iOT9WzWdVrU0nk62xp0ttnod9PpdrjRBQ30QXy2ZkQFBv7+HPA7sOxqfWAJ8O9Q6+9UupM8C7MJErU8a7m2doM6YWW/WI5PK5kazmuYLsqqZv3JyQUr+4sKWs7Mrlt1dXr1mtNTalHORdPWR+qAf+RyeTlz5RlJuQtPSncULY/Na9kVnzarM9WR1uIu7L3Sn9tySl7WvJMyy5eelsa9UpwVKl/SkVO4qDfShhKndHtBxHLYhvmcifSUN5+WljJ1T7rDzEcG4ilc2J+VtrZ/YBkOxDQH9Zw6gX9Kcum2Vc5He+B7Edt4uj9l+YWx2ctPKchf0p+TLt6HgWV9usdMbs8Izt0ectx8s8z3h39x8h0SdT95QxDEUMRRsvy0jLQ5O/OYVuY1p7U/g3EEpq4Ns/3FHduRzB9HaOZ7x2X7tNFnu5Nm7snMaDkpu3DhqVnlS06N4Z+WqIdIG0T5JyUf05oR/Rdv9py1iRmTNqPvHthKkYn2zDwnTlmWQHN649YULm16pu1OTmzuT2A6mV54jW43NobALhwbNmx8bOSPnja5YsqCOaWTlsyubto8r3r+5nk1zVubqQtzywdm4b5w27ya1i0Lalu2tVa2dDbXLd81r25x96Ky+R0LKhd1LyiYs/WrmdPWbSprbm+uaO5cVL2gb9GoZbvnFzd1b8pr6vtm8cL9a4sW7D9Y0LLnicLmztW1S/taCpq2LChp3NxaOnfT/PI5G+eWzVrXXNa4sbl49oamfJiLoGguplvzxmaq0jkb5vGZqhTpqkJ6GKZs9uYm6pXIQ8XcrfOpV8J/eeOWlgr4K5+zbm5546bGAbuNLaVNkNNkyoFMyqK5pHF9Y/HcDU3UB9SaxsJj507LqjxWzKr+N6HfMKT8MZNm5Y2fO6doytLm0tlr5pfOQTmIMl83t2DGyqbcaavm5k5b0zigVs3Nn766uQB6wcwBd/otnbN2Hsu+AmFZjmWwoxvLtappy9xylHP5LJQ5yxmqbO7mpqLGdc0505bPYz2VQTEc7SiXdkxH0azVcEObmLe5iTLK4F48e41oD+VztiANG+fWtPQ050yBPZ6LZ2xuorm6qXteZWN7c9387nlsC7UtXa2iTTRuba5B+yydiXTO2TavHGnLnbqmqWzetiamoRhtqHTu5jms9wLkoWjWxubC2WvnFM5a30izSCP8FbGMRB42NlMVsD0iLBXd8uF3oHzWNOXMXCvaGeUVop3Tby7kWSpv+oY5VLnTNsG8Fua1c2hfSB1lLuQgnwP6urlMC2WxDES6IF+kcxbaqek/f/q65vxpa+cxfN6UVZDDOlw1N3vG6tnZU9fNzpq2vjFr2jphlzttRWPm+IUzwmjf7oK6/9ZbGD5RkISR1V6Gr/gv4YuHexauczidI6hD3ZzyYZQiH6oico5aXTuMErJkRRE6nw9VH6SP/oak+VpLgYMOVdcJ5aTcQxXlRcv6QH0QZ7Si/8OpQ8JY8Q9NxxA7p3MgT5TB/MnDlAPLWsRjulnlL8rNig/24lmkBX6GS9NRKhHXsOEH5Coa02yVE3Wmi2kZUFZenbJynaJoA/Ywy1BOkWdLfRBmQKEtmGGiy4lulpyBMpMP8ROJU6jBMi01yH9UuMH+B5Qlb6gazu9g9UF8I8YJFR1muHioov3I0fmlm1mWEVl4HggzTNkMUpH29CWh+E6x3WieL8l66EZvfNa/QmllRjCz2ghn1xsxmbVGTAYU9cy6AZU1oMJU2XVGLJWwqzdi88YasbljjFDOGCMme7QRyBpl+LLGGqHssUY4f4IRzp1gxEEF08fADXruZCOQOcHwpY42gtnjjNj8Y6HDDFkhxBtKrzZCKVVCBVKrDD8U9UBatRHMqDFCSE8IaQum1xgBqGA6wog0w16EhxLpR15oZz3DPPCMMGmWnDrIpKId5CPuIPxS5gfyodMttdLwJRUansS8952e8Dcduu86h6xd78S74VTMsoWKfn8OV9dCWXUknuGf7znfRRH+g/eeZvYTws10t95J+hnoQ0y36PC0M2UMapuWX7YFtiW37w5ffLrhSys2Atko/2zkP6PaCKBcAigTH/OeXGH4UkyFZ38a6sZUfBZlxHJlHUSVsx+6ZRdEPbJeRJ3QnuWMOgiwjbE+6A9yKCtAWfRDd7aNLJizKIf1NJAuUW8Z9fDL+m0w/Bmj4DYKbvVIE+KCfLblMFRM9ii0X8hhXFZbgL3VFnzpeEbbDUIPIo2B1Foh15+G+GHnp4LfIJ4Zp/DDuCFHKMjwIz76pZlptuz8iMeHcmJ5sryEPewoz4e8+Kinspyhp1DBbCo/FewjSqRpIG0iLqbLfD/YXv2sG9QR7fwoIypRf5G6qzC8yZVQVYaXcYo0sA7LDU9SkaHFpL8ve2N/b/bvg9rzUBVpb0epBoePGus+AYV+7npZZht3RA79/izAmbBat9tdrygKmeuHU8rhFOQNVcPJ+CgKskR6jyQT6TgkX9FpjLYfpBhmGHXYMMOo6LiGU8OFGaSsuEewgwzmb8S6E/FYfgf0oX4HytF8Pqo0jaBEXEPsotwOTSOfh1HwN+B3iPkwin6Gkz807HB+jqyi/X+YcB9HDRcn1XB+R1aD8wtzpDyGPg9XNsMoq47plxfcK26oQAO+5UqFUkPlA2YHN0dHK17FM5IZSoShDP64APtgrcMRhq5B+aC8tIc/8QyddpYbdYajTkU5g5RlR91Uwp+pM27r+WiVFddQdTg/wh5xqWXITxnKrd7h9o+O1IPiQFkKNaTcB+pnZBXtD/qArA/so+pV1LFVh9az6ecD8wfuERWRIXRu0B/QFccouOFZaVBcLt7NiPx5rXbA/WvMr1m+ogyinqmPZI74N/VoP9F2kbI224T1PNSPMLOtmc+WXbTZerbaVLSdUGx/lDGcMv0MDUs1NG+W+XAq2s9w/hlX9PNQ/9bzSOZoFW1v1Y/IT5S95S9aH6poP0hVoF2MURwKz77jPmSzDQ1RVns7WjWcjE9Qme8Bl+xt2LBhw4YNGzZs/H+CvUfMhg0bHxaRfiP6ANcPAYaxzh8TG/6tTet8jgKfuY3iA7cP4hMyBowRs/X8fw3/V9P1cRB9fpxsHZ1jw4YNGzZs2PjPwH8jOfn/CNYjybING/9lcDj+F2GeyOgcReRcAAAAAElFTkSuQmCC">            </div>
            <div class="line horizontal" style="top: 85.55pt; left: 65.15pt; width: 477.55pt;"></div>
            <div class="line horizontal" style="top: 86.5pt; left: 65.15pt; width: 477.55pt;"></div>
            <div class="line vertical" style="top: 134.05pt; left: 64.9pt; height: 65.65pt;"></div>
            <div class="line vertical" style="top: 135pt; left: 542.35pt; height: 64.7pt;"></div>
            <div class="line vertical" style="top: 135.25pt; left: 352.95pt; height: 63.45pt;"></div>
            <div class="line horizontal" style="top: 134.5pt; left: 65.4pt; width: 477.9pt;"></div>
            <div class="line horizontal" style="top: 198.7pt; left: 65.4pt; width: 477.9pt;"></div>
            <div class="line vertical" style="top: 205.8pt; left: 64.9pt; height: 86.18pt;"></div>
            <div class="line vertical" style="top: 206.75pt; left: 542.35pt; height: 85.23pt;"></div>
            <div class="line vertical" style="top: 206.75pt; left: 237.75pt; height: 85.23pt;"></div>
            <div class="line horizontal" style="top: 206.3pt; left: 65.4pt; width: 477.9pt;"></div>
            <div class="line horizontal" style="top: 292pt; left: 65.4pt; width: 477.9pt;"></div>
            <div class="line vertical" style="top: 300.85pt; left: 64.7pt; height: 93.5pt;"></div>
            <div class="line vertical" style="top: 300.85pt; left: 542.1pt; height: 93.5pt;"></div>
            <div class="line horizontal" style="top: 301.6pt; left: 65.65pt; width: 476pt;"></div>
            <div class="line horizontal" style="top: 394.35pt; left: 65.65pt; width: 476pt;"></div>
            <div class="line vertical" style="top: 403.45pt; left: 64.9pt; height: 93.27pt;"></div>
            <div class="line vertical" style="top: 404.45pt; left: 542.35pt; height: 92.27pt;"></div>
            <div class="line horizontal" style="top: 403.95pt; left: 65.4pt; width: 477.9pt;"></div>
            <div class="line horizontal" style="top: 496.75pt; left: 65.4pt; width: 477.9pt;"></div>
            <div class="line vertical" style="top: 530.25pt; left: 64.9pt; height: 88.08pt;"></div>
            <div class="line vertical" style="top: 531.45pt; left: 87pt; height: 86.88pt;"></div>
            <div class="line vertical" style="top: 531.45pt; left: 238pt; height: 86.88pt;"></div>
            <div class="line vertical" style="top: 531.45pt; left: 275.9pt; height: 86.88pt;"></div>
            <div class="line vertical" style="top: 531.2pt; left: 371.7pt; height: 87.13pt;"></div>
            <div class="line horizontal" style="top: 530.7pt; left: 65.4pt; width: 306.27pt;"></div>
            <div class="line horizontal" style="top: 618.35pt; left: 65.4pt; width: 306.27pt;"></div>
            <div class="line horizontal" style="top: 540.2pt; left: 65.65pt; width: 305.81pt; height: 0.5pt;"></div>
            <div class="line horizontal" style="top: 548pt; left: 65.65pt; width: 305.81pt; height: 0.5pt;"></div>
            <div class="line horizontal" style="top: 555.8pt; left: 65.65pt; width: 305.81pt; height: 0.5pt;"></div>
            <div class="line horizontal" style="top: 563.6pt; left: 65.65pt; width: 305.81pt; height: 0.5pt;"></div>
            <div class="line horizontal" style="top: 571.4pt; left: 65.65pt; width: 305.81pt; height: 0.5pt;"></div>
            <div class="line horizontal" style="top: 579.2pt; left: 65.65pt; width: 305.81pt; height: 0.5pt;"></div>
            <div class="line horizontal" style="top: 587pt; left: 65.65pt; width: 305.81pt; height: 0.5pt;"></div>
            <div class="line horizontal" style="top: 594.8pt; left: 65.65pt; width: 305.81pt; height: 0.5pt;"></div>
            <div class="line horizontal" style="top: 602.6pt; left: 65.65pt; width: 305.81pt; height: 0.5pt;"></div>
            <div class="line horizontal" style="top: 610.4pt; left: 65.65pt; width: 305.81pt; height: 0.5pt;"></div>
            <div class="line vertical" style="top: 512.45pt; left: 542.35pt; height: 124.38pt;"></div>
            <div class="line vertical" style="top: 511.5pt; left: 390.65pt; height: 125.33pt;"></div>
            <div class="line horizontal" style="top: 511.95pt; left: 391.15pt; width: 151.18pt;"></div>
            <div class="line horizontal" style="top: 635.85pt; left: 391.15pt; width: 151.18pt;"></div>
            <div class="line horizontal" style="top: 718.9pt; left: 87pt; width: 122.78pt;"></div>
            <div class="line horizontal" style="top: 718.9pt; left: 390.9pt; width: 132.86pt;"></div>
            <div class="text large bold" style="top: 94.15pt; left: 246.4pt;">SERVICE REPORT</div>
            <div class="line horizontal thick" style="top: 108.05pt; left: 245.75pt; width: 116.68pt;"></div>
            <div class="text medium" style="top: 114.6pt; left: 373.95pt; font-size: 10pt;">No :</div>
            <div class="text medium" style="top: 114.05pt; left: 410.05pt;"></div>
            <div class="text small bold" style="top: 143.7pt; left: 65.3pt;">Customer</div>
            <div class="text small bold" style="top: 143.7pt; left: 118.7pt;">:</div>
            <div class="text small bold" style="top: 153.8pt; left: 65.3pt;">Address</div>
            <div class="text small bold" style="top: 153.8pt; left: 118.7pt;">:</div>
            <div class="text small bold" style="top: 172.1pt; left: 65.3pt;">Attention / PIC</div>
            <div class="text small bold" style="top: 172.1pt; left: 118.7pt;">:</div>
            <div class="text small bold" style="top: 181.25pt; left: 65.3pt;">Phone</div>
            <div class="text small bold" style="top: 181.25pt; left: 118.7pt;">:</div>
            <div class="text small bold" style="top: 143.7pt; left: 354.65pt;">Start Date</div>
            <div class="text small bold" style="top: 143.7pt; left: 411.5pt;">:</div>
            <div class="text small bold" style="top: 153.8pt; left: 354.65pt;">End Date</div>
            <div class="text small bold" style="top: 153.8pt; left: 411.5pt;">:</div>
            <div class="text small bold" style="top: 162.9pt; left: 354.65pt;">Arrival Time</div>
            <div class="text small bold" style="top: 162.9pt; left: 411.5pt;">:</div>
            <div class="text small bold" style="top: 172.05pt; left: 354.65pt;">Completion Time</div>
            <div class="text small bold" style="top: 172.05pt; left: 411.5pt;">:</div>
            <div class="text small bold" style="top: 181.2pt; left: 354.65pt;">Technician Leader</div>
            <div class="text small bold" style="top: 181.2pt; left: 411.5pt;">:</div>
            <div class="text small bold" style="top: 207.25pt; left: 66.85pt;">Activity Check List :</div>
            <div class="text small bold" style="top: 207.25pt; left: 239.65pt;">Unit Description :</div>
            <div class="text small" style="top: 226pt; left: 135.5pt;">Installation</div>
            <div class="text small" style="top: 245.25pt; left: 135.5pt;">Cleaning / Maintenance Service</div>
            <div class="text small" style="top: 264.45pt; left: 135.5pt;">Repair / Troubleshooting</div>
            <div class="checkbox-container" id="checkbox1" style="top: 226pt; left: 97pt;" onclick="toggleCheckbox(this)"></div>
            <div class="checkbox-container" id="checkbox2" style="top: 245.25pt; left: 97pt;" onclick="toggleCheckbox(this)"></div>
            <div class="checkbox-container" id="checkbox3" style="top: 264.45pt; left: 97pt;" onclick="toggleCheckbox(this)"></div>
            <div class="text small bold" style="top: 302.6pt; left: 66.85pt;">Problem / Issue :</div>
            <div class="text small bold" style="top: 404.9pt; left: 66.85pt;">Action :</div>
            <div class="text small bold" style="top: 512.35pt; left: 70.1pt;">Sparepart / Material Used :</div>
            <div class="text small bold" style="top: 516pt; left: 394pt;">NOTES :</div>
            <div class="text small" style="top: 531.1pt; left: 71.1pt;">NO.</div>
            <div class="text small" style="top: 531.1pt; left: 156.3pt;">Item</div>
            <div class="text small" style="top: 531.1pt; left: 252.35pt;">Qty</div>
            <div class="text small" style="top: 531.1pt; left: 307.8pt;">Description</div>
            <div class="text small" style="top: 626.5pt; left: 88.65pt;">Batam, <span id="currentDate"></span></div>
            <div class="text small signature-role" style="top: 740pt; left: 87pt; width: 122.78pt;">(Customer)</div>
            <div class="text small signature-role" style="top: 740pt; left: 390.9pt; width: 132.86pt;">(Technician PT. Artha Solusi Aditama)</div>
            <div class="text small bold doc-number-row" style="top: 754.6pt; left: 480.2pt; width: 220pt;">
                <span class="doc-number-label">Doc :</span>
                <input type="text" id="Document" class="readonly-field doc-number-value" value="FM-QHSE-ASA-03-01 - Rev.00" readonly aria-readonly="true" title="Nomor dokumen ditetapkan">
            </div>
            <input type="text" id="customerName" placeholder="Nama Customer" style="top: 142.7pt; left: 125pt; width: 220pt; position: absolute; font-size: 7pt;">
            <input type="text" id="customerAddress" placeholder="Alamat Customer" style="top: 152.8pt; left: 125pt; width: 220pt; position: absolute; font-size: 7pt;">
            <input type="text" id="picName" placeholder="Nama PIC" style="top: 171.1pt; left: 125pt; width: 220pt; position: absolute; font-size: 7pt;">
            <input type="text" id="phoneNumber" placeholder="Nomor Telepon" style="top: 180.25pt; left: 125pt; width: 220pt; position: absolute; font-size: 7pt;">
            <input type="text" id="dateField" placeholder="Start Date" style="top: 142.7pt; left: 418pt; width: 120pt; position: absolute; font-size: 7pt;">
            <input type="text" id="endDateField" placeholder="End Date" style="top: 152.8pt; left: 418pt; width: 120pt; position: absolute; font-size: 7pt;">
            <input type="text" id="arrivalTime" placeholder="HH:MM" style="top: 161.9pt; left: 418pt; width: 120pt; position: absolute; font-size: 7pt;">
            <input type="text" id="completionTime" placeholder="HH:MM" style="top: 171.05pt; left: 418pt; width: 120pt; position: absolute; font-size: 7pt;">
            <input type="text" id="technicianName" placeholder="Technician Name" style="top: 180.2pt; left: 418pt; width: 120pt; position: absolute; font-size: 7pt;">
            <textarea id="unitDescription" placeholder="Deskripsi Unit" style="top: 218pt; left: 243pt; width: 296pt; height: 70pt; position: absolute; font-size: 7pt; border: none; resize: none; overflow: hidden; white-space: pre-wrap;"></textarea>
            <textarea id="problemIssue" placeholder="Deskripsi masalah yang ditemukan" style="top: 310pt; left: 68pt; width: 470pt; height: 80pt; position: absolute; font-size: 7pt; border: none; resize: none; overflow: hidden;"></textarea>
            <textarea id="actionTaken" placeholder="Tindakan yang dilakukan" style="top: 412pt; left: 68pt; width: 470pt; height: 80pt; position: absolute; font-size: 7pt; border: none; resize: none; overflow: hidden;"></textarea>
            <textarea id="notes" placeholder="Catatan tambahan" style="top: 530pt; left: 396pt; width: 142pt; height: 100pt; position: absolute; font-size: 7pt; border: none; resize: none; overflow: hidden;"></textarea>
            <input type="text" id="reportNumber" class="readonly-field" placeholder="WR - ASA-250001" style="top: 115pt; left: 400pt; width: 120pt; position: absolute; font-size: 10pt; height: 20px;" readonly aria-readonly="true" title="Nomor dibuat otomatis oleh sistem">

            <!-- DYNAMIC SPAREPART TABLE -->
            <div id="sparepart-table-wrapper">
                <table id="sparepart-table">
                    <colgroup>
                        <col />
                        <col />
                        <col />
                        <col />
                    </colgroup>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody id="sparepart-table-body">
                        <!-- Rows will be added dynamically -->
                    </tbody>
                </table>
                <button id="add-sparepart-row" type="button" onclick="addSparepartRow()">+ Tambah Baris</button>
            </div>

            <!-- Signature Customer -->
            <div id="signatureCustomerContainer" class="signature-container">
                <canvas id="signatureCanvasCustomer" class="signature-canvas"></canvas>
                <img id="signatureImageCustomer" class="signature-image" src="">
            </div>

            <!-- Signature Technician -->
            <div id="signatureTechnicianContainer" class="signature-container">
                <canvas id="signatureCanvasTechnician" class="signature-canvas"></canvas>
                <img id="signatureImageTechnician" class="signature-image" src="">
            </div>
            <input type="text" id="customerSignatureName" class="signature-name-input" placeholder="Full Name" style="top: 722pt; left: 87pt; width: 122.78pt;">
            <input type="text" id="technicianSignatureName" class="signature-name-input" placeholder="Full Name" style="top: 722pt; left: 390.9pt; width: 132.86pt;">
        </div>
    </div>

    <!-- PAGE 2: Photo Documentation -->
    <div class="document-container" id="serviceReportPhotos" style="page-break-before: always; break-before: page;">
        <div class="document-content">
            <div class="text large bold" style="top: 30pt; left: 50%; transform: translateX(-50%);">PHOTO DOCUMENTATION</div>
            <div id="beforeLabel" class="text medium bold" style="top: 60pt; left: 185pt; transform: translateX(-50%);">Pic Before</div>
            <div id="afterLabel" class="text medium bold" style="top: 60pt; left: 440pt; transform: translateX(-50%);">Pic After</div>

            <table id="beforeTable" class="photo-table" style="top: 80pt; left: 65pt; width: 240pt;">
                <tbody>
                    <tr><td></td><td></td></tr>
                    <tr><td></td><td></td></tr>
                    <tr><td></td><td></td></tr>
                    <tr><td></td><td></td></tr>
                </tbody>
            </table>
            <table id="afterTable" class="photo-table" style="top: 80pt; left: 320pt; width: 240pt;">
                <tbody>
                    <tr><td></td><td></td></tr>
                    <tr><td></td><td></td></tr>
                    <tr><td></td><td></td></tr>
                    <tr><td></td><td></td></tr>
                </tbody>
            </table>
        </div>
    </div>
    </div>

    <div id="pdfPreviewModal" class="modal">
        <span class="close" onclick="closeModal()">&times;</span>
    <iframe class="modal-content" id="pdfPreviewFrame" title="Preview PDF"></iframe>
    </div>

    <div class="button-container">
        <button class="action-button preview" onclick="previewPDF()">Preview PDF</button>
        <button class="action-button" onclick="submitReport()" style="background-color: #2563eb; color: white;">Submit Report</button>
        <!-- Tombol upload dan hapus signature customer -->
        <input type="file" id="customerSignatureUpload" class="signature-upload" accept="image/*">
        <button id="clearSignatureCustomer" class="signature-remove">Hapus Tanda Tangan Customer</button>
        <!-- Tombol upload dan hapus signature teknisi -->
        <input type="file" id="technicianSignatureUpload" class="signature-upload tech" accept="image/*">
        <button id="clearSignatureTechnician" class="signature-remove tech">Hapus Tanda Tangan Teknisi</button>
    <!-- Upload Foto Page 2 -->
    <input type="file" id="beforePhotosUpload" class="signature-upload" accept="image/*" multiple>
    <input type="file" id="afterPhotosUpload" class="signature-upload" accept="image/*" multiple>
        <button class="action-button" type="button" onclick="goBackToDashboard()">Kembali ke Dashboard</button>
    </div>

    <script>
        const DASHBOARD_CONTENT_URL = '../../../dashboard.php?page=dashboard';
        function goBackToDashboard() {
            window.location.href = DASHBOARD_CONTENT_URL;
        }
        // Responsive preview: scale report to fit small screens without horizontal scroll
        (function() {
            let lastScale;
            let scaleLocked = false;

            const computeScale = (force = false) => {
                const wrapper = document.getElementById('reportWrapper');
                if (!wrapper) return;
                if (scaleLocked && !force) return;

                const baseWidthPx = 816; // approximately 612pt in px
                const innerWidth = window.innerWidth || document.documentElement.clientWidth || baseWidthPx;
                
                // Jika layar besar (desktop), jangan scale - tampilkan full size
                if (innerWidth >= 900) {
                    wrapper.style.transform = 'scale(1)';
                    lastScale = 1;
                    return;
                }
                
                // Hanya scale di mobile/tablet
                const scrollbarCompensation = Math.max(0, innerWidth - (document.documentElement ? document.documentElement.clientWidth : innerWidth));
                const effectiveWidth = innerWidth + scrollbarCompensation;
                const padding = 16; // account for page margins on small screens
                const availableWidth = Math.max(0, effectiveWidth - padding);
                const scale = Math.min(1, availableWidth / baseWidthPx);

                if (!force && typeof lastScale === 'number' && Math.abs(scale - lastScale) < 0.05) return;
                if (typeof lastScale !== 'number' || scale !== lastScale) {
                    wrapper.style.transform = `scale(${scale})`;
                    lastScale = scale;
                }
            };

            window.lockReportPreviewScale = function lockReportPreviewScale() {
                scaleLocked = true;
            };

            window.unlockReportPreviewScale = function unlockReportPreviewScale(force = false) {
                scaleLocked = false;
                computeScale(force);
            };

            window.addEventListener('resize', () => computeScale(false));
            window.addEventListener('orientationchange', () => computeScale(false));
            window.addEventListener('DOMContentLoaded', () => computeScale(true));
        })();
        const MAX_SPAREPART_ROWS = 10;
        function addSparepartRow(item = '', qty = '', desc = '') {
            const tbody = document.getElementById("sparepart-table-body");
            if (!tbody || tbody.children.length >= MAX_SPAREPART_ROWS) return;
            const tr = document.createElement("tr");
            tr.innerHTML = `
                <td class="sp-no"></td>
                <td><input class="sp-input sp-item" type="text" value="${item || ""}"></td>
                <td><input class="sp-input sp-qty" type="text" value="${qty || ""}"></td>
                <td>
                    <div class="sp-cell">
                        <input class="sp-input sp-desc" type="text" value="${desc || ""}">
                        <button class="sp-remove" type="button" title="Hapus" onclick="removeSparepartRow(this)">✖</button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
            updateSparepartRowNumbers();
        }
        function updateSparepartRowNumbers() {
            const tbody = document.getElementById("sparepart-table-body");
            if (!tbody) return;
            const rows = Array.from(tbody.children);
            rows.forEach((row, index) => {
                row.dataset.index = index;
                const numberCell = row.querySelector('.sp-no');
                if (numberCell) numberCell.textContent = index + 1;
                const removeBtn = row.querySelector('.sp-remove');
                if (removeBtn) removeBtn.style.display = rows.length > 1 ? '' : 'none';
            });
            rebuildMobileSpareparts();
        }
        function removeSparepartRow(btn) {
            const tbody = document.getElementById("sparepart-table-body");
            if (!tbody) return;
            const row = btn.closest("tr");
            if (row) {
                row.remove();
            }
            if (!tbody.children.length) {
                addSparepartRow();
            }
            updateSparepartRowNumbers();
            rebuildMobileSpareparts();
        }
        window.addEventListener("DOMContentLoaded", function() {
            const tbody = document.getElementById('sparepart-table-body');
            if (tbody && !tbody.children.length) {
                for(let i=0;i<3;i++) addSparepartRow();
            } else {
                updateSparepartRowNumbers();
            }
            const mobileForm = document.getElementById('mobileForm');
            if (mobileForm) {
                mobileForm.addEventListener('submit', (event) => event.preventDefault());
            }
            const docInput = document.getElementById('Document');
            if (docInput) {
                docInput.value = DOC_NUMBER_VALUE;
                docInput.readOnly = true;
                docInput.classList.add('readonly-field');
                docInput.setAttribute('aria-readonly', 'true');
            }
            const mobileDocInput = document.getElementById('mobileDocument');
            if (mobileDocInput) {
                mobileDocInput.value = DOC_NUMBER_VALUE;
                mobileDocInput.readOnly = true;
                mobileDocInput.classList.add('readonly-field');
                mobileDocInput.setAttribute('aria-readonly', 'true');
            }
            initializeMobileExperience();
            updatePhotoPreview();
            fetchReportNumber(true).catch(() => {});
        });

        function toggleCheckbox(element) {
            element.classList.toggle('checked');
            syncMobileCheckboxes();
        }

        document.querySelectorAll('#reportWrapper textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        });
        document.querySelectorAll('#reportWrapper input, #reportWrapper textarea').forEach(input => {
            input.addEventListener('focus', function() {
                this.style.backgroundColor = 'rgba(0,0,0,0.05)';
            });
            input.addEventListener('blur', function() {
                this.style.backgroundColor = 'transparent';
            });
        });

        function setupSignature(canvasId, imgId, uploadId, clearBtnId) {
            const canvas = document.getElementById(canvasId);
            const ctx = canvas.getContext('2d');
            const img = document.getElementById(imgId);
            const upload = document.getElementById(uploadId);
            const clearBtn = document.getElementById(clearBtnId);
            let drawing = false;
            let isUploadImg = false;
            let lastPoint = null;

            const getDeviceScale = () => Math.max(window.devicePixelRatio || 1, 1.5);

            const restoreFromDataUrl = (dataUrl, width, height) => {
                if (!dataUrl) return;
                const tempImg = new Image();
                tempImg.onload = () => {
                    ctx.drawImage(tempImg, 0, 0, width, height);
                };
                tempImg.src = dataUrl;
            };

            const isCanvasEmpty = () => {
                if (isUploadImg && img && img.src) return false;
                const { width, height } = canvas;
                if (!width || !height) return true;
                const imageData = ctx.getImageData(0, 0, width, height).data;
                for (let i = 3; i < imageData.length; i += 4) {
                    if (imageData[i] !== 0) return false;
                }
                return true;
            };

            const syncCanvasSize = () => {
                const rect = canvas.getBoundingClientRect();
                const cssWidth = rect.width || canvas.offsetWidth || 150;
                const cssHeight = rect.height || canvas.offsetHeight || 60;
                if (!cssWidth || !cssHeight) return;
                const dpr = getDeviceScale();
                const preserveDrawing = !isUploadImg && !isCanvasEmpty();
                const existingData = preserveDrawing ? canvas.toDataURL('image/png') : null;

                canvas.width = cssWidth * dpr;
                canvas.height = cssHeight * dpr;
                canvas.style.width = `${cssWidth}px`;
                canvas.style.height = `${cssHeight}px`;
                ctx.setTransform(1, 0, 0, 1, 0, 0);
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.scale(dpr, dpr);
                ctx.lineWidth = 2;
                ctx.lineCap = 'round';
                ctx.strokeStyle = '#000';
                if (existingData) {
                    restoreFromDataUrl(existingData, cssWidth, cssHeight);
                }
            };

            const getRelativePoint = (clientX, clientY) => {
                const rect = canvas.getBoundingClientRect();
                return {
                    x: clientX - rect.left,
                    y: clientY - rect.top
                };
            };

            const startStroke = (point) => {
                drawing = true;
                lastPoint = point;
                ctx.beginPath();
                ctx.moveTo(point.x, point.y);
                isUploadImg = false;
            };

            const moveStroke = (point) => {
                if (!drawing || !lastPoint) return;
                ctx.lineTo(point.x, point.y);
                ctx.stroke();
                lastPoint = point;
            };

            const endStroke = () => {
                if (!drawing) return;
                drawing = false;
                ctx.closePath();
                lastPoint = null;
            };

            canvas.addEventListener('mousedown', (e) => {
                if (typeof window.lockReportPreviewScale === 'function') {
                    window.lockReportPreviewScale();
                }
                const point = getRelativePoint(e.clientX, e.clientY);
                startStroke(point);
            });
            canvas.addEventListener('mousemove', (e) => {
                if (!drawing) return;
                const point = getRelativePoint(e.clientX, e.clientY);
                moveStroke(point);
            });
            ['mouseup', 'mouseleave'].forEach(evt => {
                canvas.addEventListener(evt, endStroke);
            });

            canvas.addEventListener('touchstart', (e) => {
                e.preventDefault();
                if (typeof window.lockReportPreviewScale === 'function') {
                    window.lockReportPreviewScale();
                }
                const touch = e.touches[0];
                if (!touch) return;
                const point = getRelativePoint(touch.clientX, touch.clientY);
                startStroke(point);
            }, { passive: false });
            canvas.addEventListener('touchmove', (e) => {
                e.preventDefault();
                if (!drawing) return;
                const touch = e.touches[0];
                if (!touch) return;
                const point = getRelativePoint(touch.clientX, touch.clientY);
                moveStroke(point);
            }, { passive: false });
            ['touchend', 'touchcancel'].forEach(evt => {
                canvas.addEventListener(evt, (e) => {
                    e.preventDefault();
                    endStroke();
                }, { passive: false });
            });

            upload.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(ev) {
                        img.src = ev.target.result;
                        img.style.display = "block";
                        canvas.style.display = "none";
                        isUploadImg = true;
                        window.requestAnimationFrame(syncCanvasSize);
                    };
                    reader.readAsDataURL(file);
                }
            });

            clearBtn.addEventListener('click', function() {
                ctx.save();
                ctx.setTransform(1, 0, 0, 1, 0, 0);
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.restore();
                img.src = "";
                img.style.display = "none";
                canvas.style.display = "block";
                upload.value = "";
                isUploadImg = false;
                window.requestAnimationFrame(syncCanvasSize);
            });

            if (typeof ResizeObserver !== 'undefined') {
                const resizeObserver = new ResizeObserver(() => {
                    window.requestAnimationFrame(syncCanvasSize);
                });
                resizeObserver.observe(canvas);
            }

            function showImage() {
                if (!isUploadImg) {
                    img.src = canvas.toDataURL('image/png');
                }
                img.style.display = "block";
                canvas.style.display = "none";
            }
            function hideImage() {
                img.style.display = "none";
                if (!isUploadImg) canvas.style.display = "block";
            }
            syncCanvasSize();

            window.addEventListener('resize', () => {
                window.requestAnimationFrame(syncCanvasSize);
            });
            window.addEventListener('orientationchange', () => {
                setTimeout(syncCanvasSize, 250);
            });

            return {
                canvas,
                img,
                upload,
                clearBtn,
                isEmpty: () => isCanvasEmpty(),
                showImage,
                hideImage,
                syncSize: syncCanvasSize,
                exportDataUrl: () => {
                    if (isUploadImg && img && img.src) {
                        return img.src;
                    }
                    if (!isCanvasEmpty()) {
                        try {
                            return canvas.toDataURL('image/png');
                        } catch (err) {
                            console.warn('Failed to export signature canvas', err);
                        }
                    }
                    return null;
                }
            };
        }

    // Inisialisasi signature, tombol upload & hapus sekarang di luar area canvas
    const signatureCustomer = setupSignature('signatureCanvasCustomer','signatureImageCustomer','customerSignatureUpload','clearSignatureCustomer');
    const signatureTechnician = setupSignature('signatureCanvasTechnician','signatureImageTechnician','technicianSignatureUpload','clearSignatureTechnician');

        const signatureTargets = [
            { containerId: 'signatureCustomerContainer', mobileTargetId: 'mobileCustomerSignatureTarget' },
            { containerId: 'signatureTechnicianContainer', mobileTargetId: 'mobileTechnicianSignatureTarget' }
        ];
        const signaturePlacementCache = new Map();

        function rememberSignaturePlacement(containerId) {
            if (signaturePlacementCache.has(containerId)) return;
            const container = document.getElementById(containerId);
            if (!container || !container.parentElement) return;
            signaturePlacementCache.set(containerId, {
                parent: container.parentElement,
                nextSibling: container.nextSibling
            });
        }

        function moveSignatureToMobile(containerId, mobileTargetId) {
            const container = document.getElementById(containerId);
            const target = document.getElementById(mobileTargetId);
            if (!container || !target) return;
            rememberSignaturePlacement(containerId);
            if (container.parentElement !== target) {
                target.appendChild(container);
            }
        }

        function restoreSignatureContainer(containerId) {
            const snapshot = signaturePlacementCache.get(containerId);
            const container = document.getElementById(containerId);
            if (!snapshot || !container) return;
            if (snapshot.nextSibling && snapshot.parent.contains(snapshot.nextSibling)) {
                snapshot.parent.insertBefore(container, snapshot.nextSibling);
            } else {
                snapshot.parent.appendChild(container);
            }
        }

        function ensureSignaturesInTemplate() {
            signatureTargets.forEach(({ containerId }) => restoreSignatureContainer(containerId));
        }

        function handleResponsivePlacement() {
            const isMobile = window.matchMedia('(max-width: 1023px)').matches;
            signatureTargets.forEach(({ containerId, mobileTargetId }) => {
                if (isMobile) moveSignatureToMobile(containerId, mobileTargetId);
                else restoreSignatureContainer(containerId);
            });
            window.requestAnimationFrame(() => {
                if (signatureCustomer && typeof signatureCustomer.syncSize === 'function') {
                    signatureCustomer.syncSize();
                }
                if (signatureTechnician && typeof signatureTechnician.syncSize === 'function') {
                    signatureTechnician.syncSize();
                }
            });
            if (isMobile) {
                rebuildMobileSpareparts();
                updatePhotoPreview();
                syncMobileCheckboxes();
            }
        }

        function autoResizeMobileTextarea(textarea) {
            if (!textarea) return;
            const resize = () => {
                textarea.style.height = 'auto';
                textarea.style.height = `${Math.max(textarea.scrollHeight, 110)}px`;
            };
            textarea.addEventListener('input', resize);
            resize();
        }

        function formatDateForTemplate(value) {
            if (!value) return '';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return value;
            return date.toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' });
        }

        function parseDateForInput(value) {
            if (!value) return '';
            const direct = new Date(value);
            if (!Number.isNaN(direct.getTime())) {
                return direct.toISOString().slice(0, 10);
            }
            const monthMap = {
                'januari': 'January',
                'februari': 'February',
                'maret': 'March',
                'april': 'April',
                'mei': 'May',
                'juni': 'June',
                'juli': 'July',
                'agustus': 'August',
                'september': 'September',
                'oktober': 'October',
                'november': 'November',
                'desember': 'December'
            };
            const parts = value.trim().toLowerCase().split(/\s+/);
            if (parts.length === 3 && monthMap[parts[1]]) {
                const normalized = `${parts[0]} ${monthMap[parts[1]]} ${parts[2]}`;
                const parsed = new Date(normalized);
                if (!Number.isNaN(parsed.getTime())) {
                    return parsed.toISOString().slice(0, 10);
                }
            }
            return '';
        }

        function bindMobileField(formEl, templateEl, options = {}) {
            if (!formEl || !templateEl) return;
            const { toTemplate = (val) => val, fromTemplate = (val) => val } = options;
            let syncing = false;
            const pushToTemplate = () => {
                if (syncing) return;
                syncing = true;
                const next = toTemplate(formEl.value);
                if (templateEl.value !== next) {
                    templateEl.value = next;
                    templateEl.dispatchEvent(new Event('input', { bubbles: true }));
                    templateEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
                syncing = false;
            };
            const pullToForm = () => {
                if (syncing) return;
                syncing = true;
                const source = fromTemplate(templateEl.value ?? '');
                if (source !== undefined && formEl.value !== source) {
                    formEl.value = source;
                    if (formEl.tagName === 'TEXTAREA') {
                        autoResizeMobileTextarea(formEl);
                    }
                }
                syncing = false;
            };
            formEl.addEventListener('input', pushToTemplate);
            if (formEl.type === 'date' || formEl.type === 'time') {
                formEl.addEventListener('change', pushToTemplate);
            }
            templateEl.addEventListener('input', pullToForm);
            templateEl.addEventListener('change', pullToForm);
            pullToForm();
        }

        function setupMobileFieldBindings() {
            const form = document.getElementById('mobileForm');
            if (!form) return;
            form.querySelectorAll('[data-sync]').forEach(el => {
                const targetSelector = el.getAttribute('data-sync');
                const templateEl = targetSelector ? document.querySelector(targetSelector) : null;
                bindMobileField(el, templateEl);
            });
            form.querySelectorAll('[data-sync-date]').forEach(el => {
                const targetSelector = el.getAttribute('data-sync-date');
                const templateEl = targetSelector ? document.querySelector(targetSelector) : null;
                bindMobileField(el, templateEl, {
                    toTemplate: formatDateForTemplate,
                    fromTemplate: parseDateForInput
                });
            });
            form.querySelectorAll('textarea').forEach(autoResizeMobileTextarea);
        }

        function setupSignatureNameAutofill() {
            const link = (sourceSelector, targetSelector) => {
                const source = document.querySelector(sourceSelector);
                const target = document.querySelector(targetSelector);
                if (!source || !target) return;

                const markManual = () => {
                    target.dataset.manual = 'true';
                };

                const attemptCopy = () => {
                    if (target.dataset.manual === 'true') return;
                    if (!source.value) return;
                    target.value = source.value;
                    target.dataset.autoFilled = 'true';
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                    target.dispatchEvent(new Event('change', { bubbles: true }));
                };

                source.addEventListener('input', attemptCopy);
                source.addEventListener('change', attemptCopy);
                target.addEventListener('input', () => {
                    if (target.value && target.value !== source.value) {
                        target.dataset.manual = 'true';
                    } else if (!target.value) {
                        target.dataset.manual = '';
                    }
                });
                attemptCopy();
            };

            link('#customerName', '#customerSignatureName');
            link('#technicianName', '#technicianSignatureName');
        }

        function syncMobileCheckboxes() {
            document.querySelectorAll('[data-checkbox]').forEach(label => {
                const targetSelector = label.getAttribute('data-checkbox');
                const target = targetSelector ? document.querySelector(targetSelector) : null;
                const isChecked = !!(target && target.classList.contains('checked'));
                label.classList.toggle('active', isChecked);
                const checkbox = label.querySelector('input[type="checkbox"]');
                if (checkbox) checkbox.checked = isChecked;
            });
        }

        function setupMobileCheckboxHandlers() {
            document.querySelectorAll('[data-checkbox]').forEach(label => {
                label.addEventListener('click', (event) => {
                    event.preventDefault();
                    const targetSelector = label.getAttribute('data-checkbox');
                    const target = targetSelector ? document.querySelector(targetSelector) : null;
                    if (target) {
                        toggleCheckbox(target);
                    } else {
                        syncMobileCheckboxes();
                    }
                });
            });
            syncMobileCheckboxes();
        }

        function rebuildMobileSpareparts() {
            const container = document.getElementById('mobileSparepartList');
            if (!container) return;
            const rows = Array.from(document.querySelectorAll('#sparepart-table-body tr'));
            container.innerHTML = '';
            if (!rows.length) {
                const empty = document.createElement('div');
                empty.className = 'mobile-photo-empty';
                empty.textContent = 'Belum ada data sparepart.';
                container.appendChild(empty);
            } else {
                rows.forEach(row => {
                    const index = Number(row.dataset.index || '0');
                    const itemInput = row.querySelector('.sp-item');
                    const qtyInput = row.querySelector('.sp-qty');
                    const descInput = row.querySelector('.sp-desc');
                    const card = document.createElement('div');
                    card.className = 'mobile-sparepart-item';
                    card.dataset.index = index;
                    card.innerHTML = `
                        <div class="mobile-sparepart-header">
                            <span>Baris ${index + 1}</span>
                            <button type="button" class="mobile-sparepart-remove">Hapus</button>
                        </div>
                        <label class="mobile-label">Item
                            <input type="text" class="mobile-input" data-field="item" value="${itemInput ? itemInput.value : ''}">
                        </label>
                        <div class="mobile-field-grid two-col">
                            <label class="mobile-label">Qty
                                <input type="text" class="mobile-input" data-field="qty" value="${qtyInput ? qtyInput.value : ''}">
                            </label>
                            <label class="mobile-label">Deskripsi
                                <input type="text" class="mobile-input" data-field="desc" value="${descInput ? descInput.value : ''}">
                            </label>
                        </div>
                    `;
                    container.appendChild(card);

                    card.querySelectorAll('[data-field]').forEach(field => {
                        const type = field.getAttribute('data-field');
                        const templateInput = type === 'item' ? itemInput : type === 'qty' ? qtyInput : descInput;
                        if (!templateInput) return;
                        field.value = templateInput.value;
                        field.addEventListener('input', () => {
                            templateInput.value = field.value;
                            templateInput.dispatchEvent(new Event('input', { bubbles: true }));
                        });
                    });

                    const removeBtn = card.querySelector('.mobile-sparepart-remove');
                    const templateRemove = row.querySelector('.sp-remove');
                    if (removeBtn) {
                        if (!templateRemove || templateRemove.style.display === 'none') {
                            removeBtn.style.display = 'none';
                        }
                        removeBtn.addEventListener('click', () => {
                            if (templateRemove) {
                                templateRemove.click();
                            } else {
                                row.remove();
                                updateSparepartRowNumbers();
                            }
                        });
                    }
                });
            }
            const addButton = document.getElementById('mobileAddSparepart');
            if (addButton) {
                const tbody = document.getElementById('sparepart-table-body');
                const count = tbody ? tbody.children.length : 0;
                addButton.disabled = count >= MAX_SPAREPART_ROWS;
                addButton.classList.toggle('opacity-50', addButton.disabled);
                addButton.classList.toggle('cursor-not-allowed', addButton.disabled);
            }
        }

        function setupMobileSparepartHandlers() {
            const addButton = document.getElementById('mobileAddSparepart');
            if (addButton) {
                addButton.addEventListener('click', () => {
                    const tbody = document.getElementById('sparepart-table-body');
                    if (tbody && tbody.children.length >= MAX_SPAREPART_ROWS) {
                        alert('Maksimal 10 baris sparepart sudah tercapai.');
                        return;
                    }
                    addSparepartRow();
                });
            }
        }

        function triggerHiddenControl(button, attribute) {
            const selector = button.getAttribute(attribute);
            if (!selector) return;
            const target = document.querySelector(selector);
            if (target) target.click();
        }

        function setupTriggerButtons() {
            document.querySelectorAll('[data-trigger]').forEach(button => {
                button.addEventListener('click', () => triggerHiddenControl(button, 'data-trigger'));
            });
            document.querySelectorAll('[data-clear]').forEach(button => {
                button.addEventListener('click', () => triggerHiddenControl(button, 'data-clear'));
            });
        }

    function renderPhotoPreview(containerId, tableEl, uploadSelector) {
            const container = document.getElementById(containerId);
            if (!container) return;
            container.innerHTML = '';

            if (!tableEl) {
                const empty = document.createElement('div');
                empty.className = 'mobile-photo-empty';
                empty.textContent = 'Belum ada foto.';
                container.appendChild(empty);
                return;
            }

            const cells = Array.from(tableEl.querySelectorAll('td'));
            if (!cells.length) {
                const empty = document.createElement('div');
                empty.className = 'mobile-photo-empty';
                empty.textContent = 'Belum ada foto.';
                container.appendChild(empty);
                return;
            }

            cells.forEach((td, index) => {
                const slot = document.createElement('div');
                slot.className = 'mobile-photo-cell';
                const img = td.querySelector('img');
                if (img) {
                    slot.classList.add('filled');
                    const previewImg = document.createElement('img');
                    previewImg.src = img.src;
                    slot.appendChild(previewImg);
                    const removeBtn = td.querySelector('.cell-remove');
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'mobile-photo-remove';
                    btn.textContent = 'Hapus';
                    btn.addEventListener('click', () => {
                        if (removeBtn) {
                            removeBtn.click();
                        } else {
                            td.innerHTML = '';
                            updatePhotoPreview();
                        }
                    });
                    slot.appendChild(btn);
                } else {
                    slot.classList.add('empty');
                    const label = document.createElement('span');
                    label.textContent = `Slot ${index + 1}`;
                    slot.appendChild(label);
                    if (uploadSelector) {
                        slot.addEventListener('click', () => {
                            const targetInput = document.querySelector(uploadSelector);
                            if (targetInput) {
                                targetInput.click();
                            }
                        });
                    }
                }
                container.appendChild(slot);
            });
        }

        function updatePhotoPreview() {
            const beforeTable = document.getElementById('beforeTable');
            const afterTable = document.getElementById('afterTable');
            renderPhotoPreview('mobileBeforePhotos', beforeTable, '#beforePhotosUpload');
            renderPhotoPreview('mobileAfterPhotos', afterTable, '#afterPhotosUpload');
        }

        function setupMobileActionButtons() {
            const previewBtn = document.getElementById('mobilePreviewBtn');
            if (previewBtn) previewBtn.addEventListener('click', () => previewPDF());
            const submitBtn = document.getElementById('mobileSubmitBtn');
            if (submitBtn) submitBtn.addEventListener('click', () => submitReport());
        }

        function initializeMobileExperience() {
            setupMobileFieldBindings();
            setupSignatureNameAutofill();
            setupMobileCheckboxHandlers();
            setupMobileSparepartHandlers();
            setupTriggerButtons();
            setupMobileActionButtons();
            handleResponsivePlacement();
            window.addEventListener('resize', handleResponsivePlacement);
            window.addEventListener('orientationchange', handleResponsivePlacement);
        }

    const DOC_NUMBER_VALUE = 'FM-QHSE-ASA-03-01 - Rev.00';
    const REPORT_NUMBER_ENDPOINT = '/Artha-Solusi-Aditama-web/src/action/next_report_number.php';
        let reportNumberMeta = null;
        let reportNumberFetchPromise = null;

        function applyReportNumberData(data) {
            if (!data) return;

            const displayValue = (data.display || data.full || data.input || '').trim();
            const rawValue = (data.input || '').trim();
            const compactValue = (data.compact || (displayValue ? displayValue.replace(/\s+/g, '') : '')).trim();
            const sequenceValue = typeof data.sequence === 'number' ? data.sequence : null;
            const yearValue = typeof data.year === 'number' ? data.year : null;
            const yearShortValue = (data.year_short || (yearValue !== null ? String(yearValue % 100).padStart(2, '0') : '')).trim();

            reportNumberMeta = {
                input: displayValue,
                full: displayValue || rawValue,
                raw: rawValue,
                compact: compactValue,
                sequence: sequenceValue,
                year: yearValue,
                yearShort: yearShortValue
            };

            const reportInput = document.getElementById('reportNumber');
            if (reportInput) {
                const valueToUse = reportNumberMeta.input;
                reportInput.value = valueToUse;
                reportInput.dataset.fullNumber = reportNumberMeta.full;
                if (reportNumberMeta.raw) {
                    reportInput.dataset.rawNumber = reportNumberMeta.raw;
                }
                if (reportNumberMeta.compact) {
                    reportInput.dataset.compactNumber = reportNumberMeta.compact;
                }
                if (reportNumberMeta.sequence !== null) {
                    reportInput.dataset.sequence = String(reportNumberMeta.sequence);
                }
                if (reportNumberMeta.year !== null) {
                    reportInput.dataset.year = String(reportNumberMeta.year);
                }
                if (reportNumberMeta.yearShort) {
                    reportInput.dataset.yearShort = reportNumberMeta.yearShort;
                }
                reportInput.readOnly = true;
                reportInput.classList.add('readonly-field');
                reportInput.setAttribute('aria-readonly', 'true');
                reportInput.dispatchEvent(new Event('input', { bubbles: true }));
                reportInput.dispatchEvent(new Event('change', { bubbles: true }));
            }

            const mobileInput = document.getElementById('mobileReportNumber');
            if (mobileInput) {
                mobileInput.value = reportNumberMeta.input;
                mobileInput.dataset.fullNumber = reportNumberMeta.full;
                if (reportNumberMeta.raw) {
                    mobileInput.dataset.rawNumber = reportNumberMeta.raw;
                }
                if (reportNumberMeta.compact) {
                    mobileInput.dataset.compactNumber = reportNumberMeta.compact;
                }
                mobileInput.readOnly = true;
                mobileInput.classList.add('readonly-field');
                mobileInput.setAttribute('aria-readonly', 'true');
            }
        }

        async function fetchReportNumber(force = false) {
            if (!force && reportNumberMeta && reportNumberMeta.input) {
                return reportNumberMeta;
            }
            if ((!force && reportNumberFetchPromise) || (force && reportNumberFetchPromise)) {
                return reportNumberFetchPromise;
            }

            const request = (async () => {
                try {
                    const response = await fetch(REPORT_NUMBER_ENDPOINT, { credentials: 'same-origin' });
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    const payload = await response.json();
                    if (!payload.success || !payload.data) {
                        throw new Error(payload.message || 'Gagal mendapatkan nomor report');
                    }
                    applyReportNumberData(payload.data);
                    return reportNumberMeta;
                } catch (error) {
                    console.error('Gagal mengambil nomor report otomatis:', error);
                    return reportNumberMeta;
                } finally {
                    reportNumberFetchPromise = null;
                }
            })();

            reportNumberFetchPromise = request;
            return request;
        }

        async function ensureReportNumber(force = false) {
            return fetchReportNumber(force);
        }

        function waitForImage(img) {
            return new Promise((resolve) => {
                if (!img) return resolve();
                if (img.complete && img.naturalWidth !== 0) return resolve();
                const cleanup = () => {
                    img.removeEventListener('load', cleanup);
                    img.removeEventListener('error', cleanup);
                    resolve();
                };
                img.addEventListener('load', cleanup, { once: true });
                img.addEventListener('error', cleanup, { once: true });
            });
        }

        async function prepareForPDF() {
            ensureSignaturesInTemplate();
            if (typeof window.lockReportPreviewScale === 'function') {
                window.lockReportPreviewScale();
            }
            const customerDataUrl = (signatureCustomer && typeof signatureCustomer.exportDataUrl === 'function')
                ? signatureCustomer.exportDataUrl()
                : null;
            const technicianDataUrl = (signatureTechnician && typeof signatureTechnician.exportDataUrl === 'function')
                ? signatureTechnician.exportDataUrl()
                : null;
            const body = document.body;
            if (body) {
                body.classList.add('pdf-export');
                body.dataset.prevDisplay = body.style.display || '';
                body.dataset.prevJustify = body.style.justifyContent || '';
                body.dataset.prevAlign = body.style.alignItems || '';
                body.dataset.prevMinHeight = body.style.minHeight || '';
                body.dataset.prevHeight = body.style.height || '';
                body.dataset.prevPadding = body.style.padding || '';
                body.dataset.prevMargin = body.style.margin || '';
                body.style.display = 'block';
                body.style.justifyContent = 'flex-start';
                body.style.alignItems = 'flex-start';
                body.style.minHeight = 'auto';
                body.style.height = 'auto';
                body.style.padding = '0';
                body.style.margin = '0';
            }
            // Disable preview scale during export to keep true dimensions
            const wrapper = document.getElementById('reportWrapper');
            const prevTransform = wrapper ? wrapper.style.transform : '';
            if (wrapper) {
                wrapper.dataset.prevTransform = prevTransform;
                wrapper.dataset.prevDisplay = wrapper.style.display || '';
                wrapper.dataset.prevMargin = wrapper.style.margin || '';
                wrapper.dataset.prevWidth = wrapper.style.width || '';
                wrapper.dataset.prevHeight = wrapper.style.height || '';
                wrapper.dataset.prevPosition = wrapper.style.position || '';
                wrapper.dataset.prevLeft = wrapper.style.left || '';
                wrapper.dataset.prevTop = wrapper.style.top || '';
                wrapper.dataset.prevOverflow = wrapper.style.overflow || '';
                wrapper.style.display = 'block';
                wrapper.style.margin = '0 auto';
                wrapper.style.width = '612pt';
                wrapper.style.height = 'auto';
                wrapper.style.transform = 'none';
                wrapper.style.position = 'relative';
                wrapper.style.left = '0';
                wrapper.style.top = '0';
                wrapper.style.overflow = 'visible';
            }
            await new Promise(resolve => {
                window.requestAnimationFrame(() => {
                    if (signatureCustomer && typeof signatureCustomer.syncSize === 'function') {
                        signatureCustomer.syncSize();
                    }
                    if (signatureTechnician && typeof signatureTechnician.syncSize === 'function') {
                        signatureTechnician.syncSize();
                    }
                    resolve();
                });
            });
            const imagePromises = [];
            const applySignature = (signatureObj, dataUrl) => {
                if (!signatureObj) return;
                const { img, canvas } = signatureObj;
                if (dataUrl) {
                    if (img) {
                        img.src = dataUrl;
                        img.style.display = 'block';
                        imagePromises.push(waitForImage(img));
                    }
                    if (canvas) {
                        canvas.style.display = 'none';
                    }
                } else {
                    if (img) img.style.display = 'none';
                    if (canvas) canvas.style.display = 'block';
                }
            };
            applySignature(signatureCustomer, customerDataUrl);
            applySignature(signatureTechnician, technicianDataUrl);
            // Hide signature containers if no signature
            if (!customerDataUrl) {
                const container = document.getElementById('signatureCustomerContainer');
                if (container) container.style.display = 'none';
                const nameInput = document.getElementById('customerSignatureName');
                if (nameInput) nameInput.style.display = 'none';
                const roleDiv = document.querySelector('.signature-role[style*="left: 87pt"]');
                if (roleDiv) roleDiv.style.display = 'none';
            }
            if (!technicianDataUrl) {
                const container = document.getElementById('signatureTechnicianContainer');
                if (container) container.style.display = 'none';
                const nameInput = document.getElementById('technicianSignatureName');
                if (nameInput) nameInput.style.display = 'none';
                const roleDiv = document.querySelector('.signature-role[style*="left: 390.9pt"]');
                if (roleDiv) roleDiv.style.display = 'none';
            }
            if (imagePromises.length) {
                await Promise.all(imagePromises);
            }
            const templateFields = document.querySelectorAll('#reportWrapper input, #reportWrapper textarea');
            templateFields.forEach(input => {
                input.style.border = 'none';
            });
            document.querySelectorAll('.signature-upload, .signature-remove').forEach(el => el.style.display = "none");
            // Sembunyikan kontrol tabel yang tidak boleh ikut ke PDF
            document.querySelectorAll('#add-sparepart-row, .sp-remove').forEach(el => el.style.display = 'none');
            const btnContainer = document.querySelector('.button-container');
            if (btnContainer) btnContainer.style.display = 'none';
            const headerImg = document.getElementById('header-image');
            if (headerImg) {
                if (!headerImg.src || headerImg.src === window.location.href) headerImg.style.display = 'none';
                else headerImg.style.display = 'block';
            }
            const container = document.getElementById('serviceReport');
            container.style.width = "612pt";
            container.style.height = "790pt"; // sedikit lebih kecil menghindari overflow rounding
            container.style.margin = "0";
            container.style.boxShadow = "none";
            container.style.transformOrigin = 'top left';
            container.style.transform = 'scale(0.995)';
            const container2 = document.getElementById('serviceReportPhotos');
            if (container2) {
                container2.style.width = "612pt";
                container2.style.height = "790pt";
                container2.style.margin = "0";
                container2.style.boxShadow = "none";
                container2.style.transformOrigin = 'top left';
                container2.style.transform = 'scale(0.995)';
            }
            // Hide empty rows and labels on Page 2 before rendering
            const beforeTable = document.getElementById('beforeTable');
            const afterTable = document.getElementById('afterTable');
            const beforeLabel = document.getElementById('beforeLabel');
            const afterLabel = document.getElementById('afterLabel');
            if (beforeTable) {
                Array.from(beforeTable.tBodies[0].rows).forEach(tr => {
                    const hasImg = Array.from(tr.cells).some(td => td.querySelector('img'));
                    tr.style.display = hasImg ? '' : 'none';
                });
            }
            if (afterTable) {
                Array.from(afterTable.tBodies[0].rows).forEach(tr => {
                    const hasImg = Array.from(tr.cells).some(td => td.querySelector('img'));
                    tr.style.display = hasImg ? '' : 'none';
                });
            }
            if (beforeLabel) {
                const hasAnyBefore = beforeTable && Array.from(beforeTable.querySelectorAll('img')).length > 0;
                beforeLabel.style.display = hasAnyBefore ? '' : 'none';
                beforeTable.style.display = hasAnyBefore ? '' : 'none';
            }
            if (afterLabel) {
                const hasAnyAfter = afterTable && Array.from(afterTable.querySelectorAll('img')).length > 0;
                afterLabel.style.display = hasAnyAfter ? '' : 'none';
                afterTable.style.display = hasAnyAfter ? '' : 'none';
            }
        }
    function restoreAfterPDF() {
            signatureCustomer.hideImage();
            signatureTechnician.hideImage();
            signatureCustomer.canvas.style.display = 'block';
            signatureTechnician.canvas.style.display = 'block';
            // Restore signature containers
            const customerContainer = document.getElementById('signatureCustomerContainer');
            if (customerContainer) customerContainer.style.display = '';
            const technicianContainer = document.getElementById('signatureTechnicianContainer');
            if (technicianContainer) technicianContainer.style.display = '';
            const customerNameInput = document.getElementById('customerSignatureName');
            if (customerNameInput) customerNameInput.style.display = '';
            const technicianNameInput = document.getElementById('technicianSignatureName');
            if (technicianNameInput) technicianNameInput.style.display = '';
            const customerRoleDiv = document.querySelector('.signature-role[style*="left: 87pt"]');
            if (customerRoleDiv) customerRoleDiv.style.display = '';
            const technicianRoleDiv = document.querySelector('.signature-role[style*="left: 390.9pt"]');
            if (technicianRoleDiv) technicianRoleDiv.style.display = '';
            const templateFields = document.querySelectorAll('#reportWrapper input, #reportWrapper textarea');
            templateFields.forEach(input => {
                if (input.classList && input.classList.contains('signature-name-input')) {
                    input.style.borderBottom = 'none';
                } else {
                    input.style.borderBottom = '1px dotted #000';
                }
            });
            document.querySelectorAll('.signature-upload, .signature-remove').forEach(el => el.style.display = "");
            // Pulihkan kontrol tabel
            document.querySelectorAll('#add-sparepart-row, .sp-remove').forEach(el => el.style.display = '');
            const btnContainer = document.querySelector('.button-container');
            if (btnContainer) btnContainer.style.display = '';
            const headerImageEl = document.getElementById('header-image');
            if (headerImageEl) headerImageEl.style.display = 'block';
            // Restore preview scale
            const wrapper = document.getElementById('reportWrapper');
            if (wrapper) {
                wrapper.style.transform = wrapper.dataset.prevTransform || '';
                wrapper.style.display = wrapper.dataset.prevDisplay || '';
                wrapper.style.margin = wrapper.dataset.prevMargin || '';
                wrapper.style.width = wrapper.dataset.prevWidth || '';
                wrapper.style.height = wrapper.dataset.prevHeight || '';
                wrapper.style.position = wrapper.dataset.prevPosition || '';
                wrapper.style.left = wrapper.dataset.prevLeft || '';
                wrapper.style.top = wrapper.dataset.prevTop || '';
                wrapper.style.overflow = wrapper.dataset.prevOverflow || '';
                delete wrapper.dataset.prevTransform;
                delete wrapper.dataset.prevDisplay;
                delete wrapper.dataset.prevMargin;
                delete wrapper.dataset.prevWidth;
                delete wrapper.dataset.prevHeight;
                delete wrapper.dataset.prevPosition;
                delete wrapper.dataset.prevLeft;
                delete wrapper.dataset.prevTop;
                delete wrapper.dataset.prevOverflow;
            }
            const body = document.body;
            if (body) {
                body.classList.remove('pdf-export');
                body.style.display = body.dataset.prevDisplay || '';
                body.style.justifyContent = body.dataset.prevJustify || '';
                body.style.alignItems = body.dataset.prevAlign || '';
                body.style.minHeight = body.dataset.prevMinHeight || '';
                body.style.height = body.dataset.prevHeight || '';
                body.style.padding = body.dataset.prevPadding || '';
                body.style.margin = body.dataset.prevMargin || '';
                delete body.dataset.prevDisplay;
                delete body.dataset.prevJustify;
                delete body.dataset.prevAlign;
                delete body.dataset.prevMinHeight;
                delete body.dataset.prevHeight;
                delete body.dataset.prevPadding;
                delete body.dataset.prevMargin;
            }
            const container = document.getElementById('serviceReport');
            container.style.width = "612pt";
            container.style.height = "792pt";
            container.style.margin = "20px auto";
            container.style.boxShadow = "0 0 10px rgba(0, 0, 0, 0.1)";
            container.style.transform = '';
            container.style.transformOrigin = '';
            const container2 = document.getElementById('serviceReportPhotos');
            if (container2) {
                container2.style.width = "612pt";
                container2.style.height = "792pt";
                container2.style.margin = "20px auto";
                container2.style.boxShadow = "0 0 10px rgba(0, 0, 0, 0.1)";
                container2.style.transform = '';
                container2.style.transformOrigin = '';
            }
            // Restore hidden rows/labels for editing state
            const beforeTable = document.getElementById('beforeTable');
            const afterTable = document.getElementById('afterTable');
            const beforeLabel = document.getElementById('beforeLabel');
            const afterLabel = document.getElementById('afterLabel');
            if (beforeTable) {
                Array.from(beforeTable.tBodies[0].rows).forEach(tr => { tr.style.display = ''; });
                const hasAnyBefore = Array.from(beforeTable.querySelectorAll('img')).length > 0;
                if (beforeLabel) beforeLabel.style.display = hasAnyBefore ? '' : '';
                beforeTable.style.display = '';
            }
            if (afterTable) {
                Array.from(afterTable.tBodies[0].rows).forEach(tr => { tr.style.display = ''; });
                const hasAnyAfter = Array.from(afterTable.querySelectorAll('img')).length > 0;
                if (afterLabel) afterLabel.style.display = hasAnyAfter ? '' : '';
                afterTable.style.display = '';
            }
            if (typeof window.unlockReportPreviewScale === 'function') {
                window.unlockReportPreviewScale(true);
            }
            handleResponsivePlacement();
        }
        async function generatePDF() {
            await ensureReportNumber(true);
            await prepareForPDF();
            const element = document.getElementById('reportWrapper');
            const opt = {
                margin: 0,
                filename: 'service-report.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, allowTaint: true, backgroundColor: '#ffffff', scrollY: 0 },
                // keep previous mode to avoid very tall single-page output
                pagebreak: { mode: 'avoid-all' },
                jsPDF: { unit: 'mm', format: 'letter', orientation: 'portrait' }
            };
            try {
                await html2pdf().set(opt).from(element).save();
            } finally {
                restoreAfterPDF();
            }
        }
        
        // Submit Report to Server
        async function submitReport() {
            // Confirm before submit
            if (!confirm('Submit report ini? Report akan disimpan dan muncul di tab Download.')) {
                return;
            }
            
            try {
                const numberData = await ensureReportNumber(true);
                // Prepare PDF
                await prepareForPDF();
                const element = document.getElementById('reportWrapper');
                const opt = {
                    margin: 0,
                    filename: 'Service-Report.pdf',
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2, useCORS: true, allowTaint: true, backgroundColor: '#ffffff', scrollY: 0 },
                    pagebreak: { mode: 'avoid-all' },
                    jsPDF: { unit: 'mm', format: 'letter', orientation: 'portrait' }
                };
                
                // Show loading indicator
                const loadingMsg = document.createElement('div');
                loadingMsg.id = 'loading-msg';
                loadingMsg.style.cssText = 'position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:rgba(0,0,0,0.8);color:white;padding:20px 40px;border-radius:10px;z-index:99999;font-size:16px;';
                loadingMsg.textContent = 'Generating PDF...';
                document.body.appendChild(loadingMsg);
                
                // Generate PDF blob Cource Somems 
                const blob = await html2pdf().set(opt).from(element).outputPdf('blob');
                
                loadingMsg.textContent = 'Uploading to server...';
                
                // Get CSRF token from meta tag
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const reportInput = document.getElementById('reportNumber');
                const displayNumber = (numberData && numberData.input)
                    || (reportInput && reportInput.value)
                    || '';
                const fullNumber = (numberData && numberData.full)
                    || (reportInput && reportInput.dataset && reportInput.dataset.fullNumber)
                    || displayNumber;
                const rawNumber = (numberData && (numberData.raw || numberData.inputRaw))
                    || (reportInput && reportInput.dataset && reportInput.dataset.rawNumber)
                    || (displayNumber ? displayNumber.replace(/^\s*WR\s*-\s*/i, '').trim() : '');
                const compactNumber = (numberData && numberData.compact)
                    || (reportInput && reportInput.dataset && reportInput.dataset.compactNumber)
                    || (rawNumber ? `WR-ASA-${rawNumber.replace(/^ASA-?/i, '')}` : '');
                const yearShortNumber = (numberData && numberData.yearShort)
                    || (reportInput && reportInput.dataset && reportInput.dataset.yearShort)
                    || (numberData && numberData.year ? String(numberData.year % 100).padStart(2, '0') : '');
                
                // Create FormData
                const formData = new FormData();
                formData.append('title', 'Service Report');
                formData.append('pdf', blob, 'Service-Report.pdf');
                formData.append('csrf', csrfToken);
                if (fullNumber) {
                    formData.append('report_number', fullNumber);
                }
                if (rawNumber) {
                    formData.append('report_number_input', rawNumber);
                }
                if (compactNumber) {
                    formData.append('report_number_compact', compactNumber);
                }
                if (yearShortNumber) {
                    formData.append('report_number_year_short', yearShortNumber);
                }
                const sequenceValue = (numberData && typeof numberData.sequence === 'number')
                    ? numberData.sequence
                    : ((reportInput && reportInput.dataset && reportInput.dataset.sequence)
                        ? parseInt(reportInput.dataset.sequence, 10)
                        : null);
                if (sequenceValue !== null && !Number.isNaN(sequenceValue)) {
                    formData.append('report_number_sequence', String(sequenceValue));
                }

                const yearValueForPayload = (numberData && typeof numberData.year === 'number')
                    ? numberData.year
                    : ((reportInput && reportInput.dataset && reportInput.dataset.year)
                        ? parseInt(reportInput.dataset.year, 10)
                        : null);
                if (yearValueForPayload !== null && !Number.isNaN(yearValueForPayload)) {
                    formData.append('report_number_year', String(yearValueForPayload));
                }
                
                // Upload to server
                const response = await fetch('/Artha-Solusi-Aditama-web/src/action/save_report.php', {
                    method: 'POST',
                    body: formData
                });
                
                // Remove loading
                if (loadingMsg.parentNode) {
                    loadingMsg.parentNode.removeChild(loadingMsg);
                }
                
                // Check response status
                if (!response.ok) {
                    throw new Error('Server error: ' + response.status + ' ' + response.statusText);
                }
                
                // Try to parse JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    const text = await response.text();
                    console.error('Response is not JSON:', text.substring(0, 500));
                    throw new Error('Server mengembalikan HTML, bukan JSON. Mungkin ada error di PHP atau session habis. Check console untuk detail.');
                }
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Report berhasil di-submit!');
                    // Redirect to report.php with download tab active
                    window.location.href = '/Artha-Solusi-Aditama-web/src/pages/report.php?tab=download';
                } else {
                    throw new Error(result.message || 'Gagal menyimpan report');
                }
                
            } catch (error) {
                // Remove loading if still exists
                const loadingMsg = document.getElementById('loading-msg');
                if (loadingMsg && loadingMsg.parentNode) {
                    loadingMsg.parentNode.removeChild(loadingMsg);
                }
                
                alert('Gagal submit report: ' + error.message);
                console.error('Submit error:', error);
            } finally {
                restoreAfterPDF();
            }
        }
        
        async function previewPDF() {
            await ensureReportNumber(true);
            await prepareForPDF();
            const element = document.getElementById('reportWrapper');
            const opt = {
                margin: 0,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, allowTaint: true, backgroundColor: '#ffffff', scrollY: 0 },
                // keep previous mode to avoid very tall single-page output
                pagebreak: { mode: 'avoid-all' },
                jsPDF: { unit: 'mm', format: 'letter', orientation: 'portrait' }
            };
            try {
                const pdfData = await html2pdf().set(opt).from(element).outputPdf('datauristring');
                const iframe = document.getElementById('pdfPreviewFrame');
                iframe.src = pdfData;
                document.getElementById('pdfPreviewModal').style.display = 'flex';
            } finally {
                restoreAfterPDF();
            }
        }
        function closeModal() {
            document.getElementById('pdfPreviewModal').style.display = 'none';
        }
        window.addEventListener('load', function() {
            const today = new Date();
            const options = { year: 'numeric', month: 'long', day: 'numeric' };
            const formattedDate = today.toLocaleDateString('id-ID', options);
            document.getElementById('currentDate') && (document.getElementById('currentDate').textContent = formattedDate);
            const dateFieldEl = document.getElementById('dateField');
            if (dateFieldEl) {
                dateFieldEl.value = formattedDate;
                dateFieldEl.dispatchEvent(new Event('input', { bubbles: true }));
            }

            // Auto-trim ruang kosong (transparan/putih) agar logo memenuhi tinggi header
            function trimImageBackground(imgEl) {
                if (!imgEl || !imgEl.src || !imgEl.src.startsWith('data:image')) return;
                const src = imgEl.src;
                const tempImg = new Image();
                tempImg.onload = function() {
                    const w = tempImg.naturalWidth;
                    const h = tempImg.naturalHeight;
                    if (!w || !h) return;
                    const c = document.createElement('canvas');
                    c.width = w; c.height = h;
                    const ctx = c.getContext('2d');
                    ctx.drawImage(tempImg, 0, 0);
                    const imgData = ctx.getImageData(0, 0, w, h);
                    const data = imgData.data;
                    // Ambil warna latar dari sudut (rata-rata 4 sudut)
                    function px(x, y) {
                        const i = (y * w + x) * 4; return [data[i], data[i+1], data[i+2], data[i+3]];
                    }
                    const corners = [px(0,0), px(w-1,0), px(0,h-1), px(w-1,h-1)];
                    const bg = corners.reduce((a,[r,g,b,a4])=>[a[0]+r,a[1]+g,a[2]+b,a[3]+a4],[0,0,0,0]).map(v=>Math.round(v/4));
                    const thr = 10; // toleransi
                    function isBg(r,g,b,a4){
                        // transparan atau mendekati warna latar (sering putih)
                        if (a4 === 0) return true;
                        return Math.abs(r-bg[0])<=thr && Math.abs(g-bg[1])<=thr && Math.abs(b-bg[2])<=thr;
                    }
                    let top=h, left=w, right=0, bottom=0, found=false;
                    for (let y=0;y<h;y++){
                        for (let x=0;x<w;x++){
                            const i=(y*w+x)*4;
                            const r=data[i], g=data[i+1], b=data[i+2], a4=data[i+3];
                            if (!isBg(r,g,b,a4)){
                                found=true;
                                if (x<left) left=x; if (x>right) right=x; if (y<top) top=y; if (y>bottom) bottom=y;
                            }
                        }
                    }
                    if (!found) return;
                    const cw = Math.max(1, right-left+1);
                    const ch = Math.max(1, bottom-top+1);
                    const out = document.createElement('canvas');
                    out.width = cw; out.height = ch;
                    const octx = out.getContext('2d');
                    octx.drawImage(c, left, top, cw, ch, 0, 0, cw, ch);
                    try { imgEl.src = out.toDataURL('image/png'); } catch(e){}
                };
                tempImg.src = src;
            }
            trimImageBackground(document.getElementById('header-image'));
        });
        window.addEventListener('click', function(event) {
            if (event.target === document.getElementById('pdfPreviewModal')) {
                closeModal();
            }
        });

        // Page 2: Photo uploads
        function fillNextEmptyCell(tableEl, dataUrl) {
            if (!tableEl) return false;
            const cells = tableEl.querySelectorAll('td');
            for (const td of cells) {
                if (!td.querySelector('img')) {
                    const img = document.createElement('img');
                    img.src = dataUrl;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'cell-remove';
                    btn.textContent = '✖';
                    btn.addEventListener('click', () => {
                        td.innerHTML = '';
                        updatePhotoPreview();
                    });
                    td.innerHTML = '';
                    td.appendChild(img);
                    td.appendChild(btn);
                    updatePhotoPreview();
                    return true;
                }
            }
            return false;
        }
        function handlePhotoUploads(inputEl, tableEl) {
            if (!inputEl || !tableEl) return;
            const files = Array.from(inputEl.files || []);
            if (!files.length) return;
            files.forEach(file => {
                const reader = new FileReader();
                reader.onload = ev => { fillNextEmptyCell(tableEl, ev.target.result); };
                reader.readAsDataURL(file);
            });
            inputEl.value = '';
            updatePhotoPreview();
        }
        window.addEventListener('DOMContentLoaded', function() {
            const beforeInput = document.getElementById('beforePhotosUpload');
            const afterInput = document.getElementById('afterPhotosUpload');
            const beforeTable = document.getElementById('beforeTable');
            const afterTable = document.getElementById('afterTable');
            if (beforeInput) beforeInput.addEventListener('change', () => handlePhotoUploads(beforeInput, beforeTable));
            if (afterInput) afterInput.addEventListener('change', () => handlePhotoUploads(afterInput, afterTable));
        });
    </script>
</body>
</html>