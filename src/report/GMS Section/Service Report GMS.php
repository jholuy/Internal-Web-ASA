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
    <title>Service Report Generator</title>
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
        /* Header logo container flex kiri-kanan */
        .header-logos {
            position: absolute;
            top: 18pt;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12pt; /* jarak kecil di antara logo */
            z-index: 1;
            width: auto; /* biarkan selebar konten agar benar-benar di tengah */
        }
        .header-logos img {
            position: static !important;
            transform: none !important;
            width: auto;
            object-fit: contain;
            background: transparent;
            flex: 0 0 auto; /* jangan mengecil otomatis */
        }
        /* Ukuran logo kiri yang lebih kecil dan proporsional (pt) */
        .header-logos .logo-left {
            height: auto;           /* biar proporsional */
            max-height: 50pt;       /* batasi tinggi */
            max-width: 300pt;       /* batasi lebar, hindari melebar terlalu panjang */
            width: auto;
        }
        .header-logos .logo-right { max-width: 100pt; max-height: 48pt; height: auto; }
        /* Sembunyikan <img> tanpa sumber agar alt tidak muncul */
        .header-logos img[src=""], .header-logos img:not([src]) { display: none; }
        /* Nonaktifkan gaya lama pada #header-image agar tidak membatasi ukuran logo kiri */
        #header-image {
            position: static;
            top: auto;
            left: auto;
            transform: none;
            width: auto;
            height: auto;
            max-height: none;
            z-index: 1;
            object-fit: contain;
            background: transparent;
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
                        <h2>Report Information</h2>
                        <p>Letter number, schedule and technician.</p>
                    </div>
                    <div class="mobile-field-grid two-col">
                        <label class="mobile-label">Report Number (WR)
                            <input type="text" id="mobileReportNumber" class="mobile-input readonly-field" placeholder="WR - ASA-250001" data-sync="#reportNumber" readonly aria-readonly="true">
                            <span class="mobile-helper">Number created automatically, no need to change.</span>
                        </label>
                        <label class="mobile-label">Document Number
                            <input type="text" id="mobileDocument" class="mobile-input readonly-field" value="FM-QHSE-ASA-03-01 - Rev.00" data-sync="#Document" readonly aria-readonly="true" title="Document number remains according to standards">
                            <span class="mobile-helper">Document number remains according to standards, cannot be changed.</span>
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
                        <h2>Customer Data</h2>
                        <p>Complete customer identity and PIC.</p>
                    </div>
                    <div class="mobile-field-grid two-col">
                        <label class="mobile-label">Customer
                            <input type="text" id="mobileCustomerName" class="mobile-input" placeholder="Customer Name" data-sync="#customerName">
                        </label>
                        <label class="mobile-label">Address
                            <input type="text" id="mobileCustomerAddress" class="mobile-input" placeholder="Customer Address" data-sync="#customerAddress">
                        </label>
                        <label class="mobile-label">Attention / PIC
                            <input type="text" id="mobilePicName" class="mobile-input" placeholder="PIC Name" data-sync="#picName">
                        </label>
                        <label class="mobile-label">Phone
                            <input type="tel" id="mobilePhoneNumber" class="mobile-input" placeholder="Phone Number" data-sync="#phoneNumber">
                        </label>
                    </div>
                </section>

                <section class="mobile-section" id="mobile-activity">
                    <div>
                        <h2>Activity Check List</h2>
                        <p>Select more than one if required.</p>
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
                        <h2>Unit Description</h2>
                        <p>Device or work area information.</p>
                    </div>
                    <textarea id="mobileUnitDescription" class="mobile-textarea" placeholder="Write unit description" data-sync="#unitDescription"></textarea>
                </section>

                <section class="mobile-section" id="mobile-problem">
                    <div>
                        <h2>Problem / Issue</h2>
                        <p>Note problems found in the field.</p>
                    </div>
                    <textarea id="mobileProblemIssue" class="mobile-textarea" placeholder="Problem description" data-sync="#problemIssue"></textarea>
                </section>

                <section class="mobile-section" id="mobile-action">
                    <div>
                        <h2>Action</h2>
                        <p>Repair steps or follow-up actions.</p>
                    </div>
                    <textarea id="mobileActionTaken" class="mobile-textarea" placeholder="Actions taken" data-sync="#actionTaken"></textarea>
                </section>

                <section class="mobile-section" id="mobile-notes">
                    <div>
                        <h2>Notes</h2>
                        <p>Additional notes or special findings.</p>
                    </div>
                    <textarea id="mobileNotes" class="mobile-textarea" placeholder="Additional notes" data-sync="#notes"></textarea>
                </section>

                <section class="mobile-section" id="mobile-sparepart">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2>Sparepart / Material</h2>
                            <p>Manage the list of spare parts used.</p>
                        </div>
                        <button type="button" id="mobileAddSparepart" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                            + Add Row
                        </button>
                    </div>
                    <div id="mobileSparepartList" class="flex flex-col gap-4"></div>
                    <p class="mobile-helper">Maximum 10 rows. Data is automatically saved to PDF template.</p>
                </section>

                <section class="mobile-section" id="mobile-signatures">
                    <div>
                        <h2>Signatures</h2>
                        <p>Use the following area for signatures or upload images.</p>
                    </div>
                    <div class="grid gap-6 md:grid-cols-2">
                        <div class="flex flex-col gap-3">
                            <span class="text-sm font-semibold text-slate-700">Customer</span>
                            <div id="mobileCustomerSignatureTarget" class="flex flex-col gap-3"></div>
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <button type="button" class="w-full rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100" data-trigger="#customerSignatureUpload">Upload Signature</button>
                                <button type="button" class="w-full rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-100" data-clear="#clearSignatureCustomer">Clear</button>
                            </div>
                            <label class="mobile-label">Signatory Name
                                <input type="text" id="mobileCustomerSignatureName" class="mobile-input" placeholder="Full Name" data-sync="#customerSignatureName">
                                <span class="mobile-signature-role">(Customer)</span>
                            </label>
                        </div>
                        <div class="flex flex-col gap-3">
                            <span class="text-sm font-semibold text-slate-700">Technician</span>
                            <div id="mobileTechnicianSignatureTarget" class="flex flex-col gap-3"></div>
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <button type="button" class="w-full rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100" data-trigger="#technicianSignatureUpload">Upload Signature</button>
                                <button type="button" class="w-full rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-100" data-clear="#clearSignatureTechnician">Clear</button>
                            </div>
                            <label class="mobile-label">Signatory Name
                                <input type="text" id="mobileTechnicianSignatureName" class="mobile-input" placeholder="Full Name" data-sync="#technicianSignatureName">
                                <span class="mobile-signature-role">(Technician PT. Artha Solusi Aditama)</span>
                            </label>
                        </div>
                    </div>
                </section>

                <section class="mobile-section" id="mobile-photos">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2>Photo Documentation</h2>
                            <p>Upload photos before and after work.</p>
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
            <div class="header-logos">
                <img id="header-image" class="logo-left" alt="Header GMS" src="data:image/png;base64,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">
                <img id="header-image-right" class="logo-right" alt="ASA LOGO" src="data:image/png;base64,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">
            </div>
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
            <div class="text small" style="top: 264.45pt; left: 135.5pt;">Repair / troubleshooting</div>
            <div class="checkbox-container" id="checkbox1" style="top: 226pt; left: 97pt;" onclick="toggleCheckbox(this)"></div>
            <div class="checkbox-container" id="checkbox2" style="top: 245.25pt; left: 97pt;" onclick="toggleCheckbox(this)"></div>
            <div class="checkbox-container" id="checkbox3" style="top: 264.45pt; left: 97pt;" onclick="toggleCheckbox(this)"></div>
            <div class="text small bold" style="top: 302.6pt; left: 66.85pt;">Problem / Issue :</div>
            <div class="text small bold" style="top: 404.9pt; left: 66.85pt;">Action :</div>
            <div class="text small bold" style="top: 512.35pt; left: 70.1pt;">Sparepart / Material used :</div>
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
            <input type="text" id="customerName" placeholder="Customer Name" style="top: 142.7pt; left: 125pt; width: 220pt; position: absolute; font-size: 7pt;">
            <input type="text" id="customerAddress" placeholder="Customer Address" style="top: 152.8pt; left: 125pt; width: 220pt; position: absolute; font-size: 7pt;">
            <input type="text" id="picName" placeholder="PIC Name" style="top: 171.1pt; left: 125pt; width: 220pt; position: absolute; font-size: 7pt;">
            <input type="text" id="phoneNumber" placeholder="Phone Number" style="top: 180.25pt; left: 125pt; width: 220pt; position: absolute; font-size: 7pt;">
            <input type="text" id="dateField" placeholder="Start Date" style="top: 142.7pt; left: 418pt; width: 120pt; position: absolute; font-size: 7pt;">
            <input type="text" id="endDateField" placeholder="End Date" style="top: 152.8pt; left: 418pt; width: 120pt; position: absolute; font-size: 7pt;">
            <input type="text" id="arrivalTime" placeholder="HH:MM" style="top: 161.9pt; left: 418pt; width: 120pt; position: absolute; font-size: 7pt;">
            <input type="text" id="completionTime" placeholder="HH:MM" style="top: 171.05pt; left: 418pt; width: 120pt; position: absolute; font-size: 7pt;">
            <input type="text" id="technicianName" placeholder="Technician Name" style="top: 180.2pt; left: 418pt; width: 120pt; position: absolute; font-size: 7pt;">
            <textarea id="unitDescription" placeholder="Unit Description" style="top: 218pt; left: 243pt; width: 296pt; height: 70pt; position: absolute; font-size: 7pt; border: none; resize: none; overflow: hidden; white-space: pre-wrap;"></textarea>
            <textarea id="problemIssue" placeholder="Problem description found" style="top: 310pt; left: 68pt; width: 470pt; height: 80pt; position: absolute; font-size: 7pt; border: none; resize: none; overflow: hidden;"></textarea>
            <textarea id="actionTaken" placeholder="Actions taken" style="top: 412pt; left: 68pt; width: 470pt; height: 80pt; position: absolute; font-size: 7pt; border: none; resize: none; overflow: hidden;"></textarea>
            <textarea id="notes" placeholder="Additional notes" style="top: 530pt; left: 396pt; width: 142pt; height: 100pt; position: absolute; font-size: 7pt; border: none; resize: none; overflow: hidden;"></textarea>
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
                <button id="add-sparepart-row" type="button" onclick="addSparepartRow()">+ Add Row</button>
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
            const headerImgRight = document.getElementById('header-image-right');
            if (!headerImg.src || headerImg.src === window.location.href) headerImg.style.display = 'none';
            else headerImg.style.display = 'block';
            if (!headerImgRight.src || headerImgRight.src === window.location.href) headerImgRight.style.display = 'none';
            else headerImgRight.style.display = 'block';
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
            document.getElementById('header-image').style.display = 'block';
            document.getElementById('header-image-right').style.display = 'block';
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
                    || (rawNumber ? `ASA-${rawNumber.replace(/^ASA-?/i, '')}` : '');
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
            trimImageBackground(document.getElementById('header-image-right'));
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