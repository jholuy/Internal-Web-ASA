<?php
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../includes/auth.php';
$csrfToken = $_SESSION['csrf'] ?? '';
$userName = $user['full_name'] ?? $_SESSION['full_name'] ?? 'Pengguna';

$templatePath = __DIR__ . '/../Monthly PM Report AC Split.html';
$reportHtml = file_get_contents($templatePath);
if ($reportHtml === false) {
    http_response_code(500);
    echo 'Template Monthly PM Report AC Split tidak ditemukan.';
    exit;
}

$reportHtml = str_replace(
    '<head>',
    '<head>' . PHP_EOL . '    <meta name="csrf-token" content="' . htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') . '">',
    $reportHtml
);

$reportHtml = str_replace(
'        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background-color: #f0f0f0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }',
'        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background-color: #f0f0f0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        :root {
            --page-width: 210mm;
            --page-height: 297mm;
        }
        body.landscape {
            --page-width: 297mm;
            --page-height: 210mm;
        }',
    $reportHtml
);

$reportHtml = str_replace(
'        .document-container {
            position: relative;
            width: 210mm;
            max-width: 210mm;
            height: auto;
            background-color: white;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin: 10px auto;
            padding-top: 4mm;
            overflow: visible;
            box-sizing: border-box;
            display: block;
        }',
'        .document-container {
            position: relative;
            width: var(--page-width);
            max-width: var(--page-width);
            min-height: var(--page-height);
            background-color: white;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin: 10px auto;
            padding-top: 4mm;
            overflow: visible;
            box-sizing: border-box;
            display: block;
        }',
    $reportHtml
);

$reportHtml = str_replace(
'    <div class="button-container">
        <button class="action-button preview" onclick="previewPDF()">Preview PDF</button>
        <button class="action-button" onclick="generatePDF()">Unduh PDF</button>
        <button class="action-button" onclick="addRow()">Add Row</button>
    </div>',
'    <div class="button-container">
        <button class="action-button preview" onclick="previewPDF()">Preview PDF</button>
        <button class="action-button" onclick="generatePDF()">Unduh PDF</button>
    <button class="action-button" onclick="submitMonthlyReport(this)" style="background-color:#2563eb;color:#fff;">Submit Report</button>
        <button class="action-button" onclick="addRow()">Add Row</button>
    </div>',
    $reportHtml
);

$additionalCss = <<<CSS
        body.landscape .document-container {
            page: landscape;
        }
        body:not(.landscape) .document-container {
            page: portrait;
        }
        #reportWrapper.scrollable-preview {
            overflow-x: auto;
        }
        .continued-spacer td {
            padding: 0 !important;
            border: none !important;
            height: 12mm !important;
        }
        table.main-data {
            margin-left: auto !important;
            margin-right: auto !important;
        }
        .continued-header-start td,
        .continued-header-start th {
            padding-top: 6px !important;
        }
        .page-break-marker td {
            padding: 0 !important;
            border: none !important;
            height: 0 !important;
        }
        .page-break {
            height: 0;
            page-break-after: always;
            break-after: page;
        }
        @page portrait {
            size: 210mm 297mm;
        }
        @page landscape {
            size: 297mm 210mm;
        }
CSS;
$reportHtml = str_replace('        .content-main { ', $additionalCss . PHP_EOL . '        .content-main { ', $reportHtml);

$computeScaleOriginal = <<<JS
        (function() {
            function computeScale() {
                const wrapper = document.getElementById('reportWrapper');
                const container = document.querySelector('.document-container');
                if (!wrapper || !container) return;
                const vw = Math.max(document.documentElement.clientWidth || 0, window.innerWidth || 0);
                const target = container.getBoundingClientRect().width;
                const margin = 24;
                let scale = Math.min(1, (vw - margin) / target);
                if (!isFinite(scale) || scale <= 0) scale = 1;
                wrapper.style.transformOrigin = 'top center';
                wrapper.style.transform = 'scale(' + scale + ')';
            }
            window.addEventListener('DOMContentLoaded', computeScale);
            window.addEventListener('resize', computeScale);
        })();
JS;

$computeScaleReplacement = <<<JS
        (function() {
            function computeScale() {
                const wrapper = document.getElementById('reportWrapper');
                const container = document.querySelector('.document-container');
                if (!wrapper || !container) return;
                const vw = Math.max(document.documentElement.clientWidth || 0, window.innerWidth || 0);
                const target = container.offsetWidth || container.getBoundingClientRect().width;
                const margin = 24;
                const available = vw - margin;
                if (!target || !isFinite(target) || target <= 0) {
                    wrapper.style.transformOrigin = 'top center';
                    wrapper.style.transform = 'scale(1)';
                    wrapper.removeAttribute('data-scale');
                    wrapper.classList.remove('scrollable-preview');
                    return;
                }
                let scale = available < target ? available / target : 1;
                if (!isFinite(scale) || scale <= 0) scale = 1;
                const MIN_SCALE = 0.9;
                if (scale < MIN_SCALE) scale = MIN_SCALE;
                wrapper.style.transformOrigin = 'top center';
                wrapper.style.transform = 'scale(' + scale + ')';
                wrapper.dataset.scale = scale.toFixed(3);
                wrapper.classList.toggle('scrollable-preview', scale < 1);
            }
            window.addEventListener('DOMContentLoaded', computeScale);
            window.addEventListener('resize', computeScale);
        })();
JS;

$reportHtml = str_replace($computeScaleOriginal, $computeScaleReplacement, $reportHtml);

$reportHtml = preg_replace('/<tr>(\s*<td class="tg-f4yw" rowspan="2">Number Air Cond<\/td>)/', '<tr class="header-row">$1', $reportHtml, 1);
$reportHtml = preg_replace('/<tr>(\s*<td class="tg-7yig">Before<\/td>)/', '<tr class="header-row">$1', $reportHtml, 1);
$reportHtml = preg_replace('/<tr>(\s*<td class="tg-f4yw"><input type="text" class="tbl-input")/', '<tr class="data-row">$1', $reportHtml);
$reportHtml = preg_replace(
    '/<table class="tg" style="table-layout: fixed; width:95%;">/',
    '<table id="monthly-pm-data-table" class="tg main-data" style="table-layout: fixed; width:95%;">',
    $reportHtml,
    1
);

$reportHtml = str_replace(
'        function addRow() {
            const table = document.querySelector(\'.tg\');
            if (!table) return;
            const tbody = table.querySelector(\'tbody\') || table;
            
            // Find a template row (data row with inputs)
            const rows = Array.from(tbody.querySelectorAll(\'tr\'));
            let templateRow = null;
            for (let i = 0; i < rows.length; i++) {
                const r = rows[i];
                if (r.querySelector && r.querySelector(\'input.tbl-input\')) { 
                    templateRow = r; 
                    break; 
                }
            }
            
            if (templateRow) {
                const clone = templateRow.cloneNode(true);
                // Clear input values
                const inputs = clone.querySelectorAll(\'input\');
                inputs.forEach(inp => { inp.value = \'\'; });
                
                // Reset photo containers
                const photoCells = clone.querySelectorAll(\'.photo-upload-container\');
                photoCells.forEach(container => {
                    const preview = container.querySelector(\'.photo-preview\');
                    if (preview) {
                        preview.src = \'\';
                        preview.style.display = \'none\';
                    }
                    const placeholder = container.querySelector(\'.photo-placeholder\');
                    if (placeholder) {
                        placeholder.style.display = \'block\';
                    }
                    const clearBtn = container.querySelector(\'.photo-clear-btn\');
                    if (clearBtn) {
                        clearBtn.style.display = \'none\';
                    }
                    const fileInput = container.querySelector(\'.photo-input\');
                    if (fileInput) {
                        fileInput.value = \'\';
                    }
                });
                
                tbody.appendChild(clone);
            }
        }',
'        function addRow() {
            const table = document.getElementById(\'monthly-pm-data-table\');
            if (!table) return;
            const tbody = table.querySelector(\'tbody\') || table;
            
            const rows = Array.from(tbody.querySelectorAll(\'tr\'));
            let templateRow = null;
            for (let i = 0; i < rows.length; i++) {
                const r = rows[i];
                if (r.classList && r.classList.contains(\'data-row\')) {
                    templateRow = r;
                    break;
                }
            }
            
            if (templateRow) {
                const clone = templateRow.cloneNode(true);
                clone.classList.add(\'data-row\');
                const inputs = clone.querySelectorAll(\'input[type="text"]\');
                inputs.forEach(inp => { inp.value = \'\'; });
                
                const photoCells = clone.querySelectorAll(\'.photo-upload-container\');
                photoCells.forEach(container => {
                    const preview = container.querySelector(\'.photo-preview\');
                    if (preview) {
                        preview.src = \'\';
                        preview.style.display = \'none\';
                    }
                    const placeholder = container.querySelector(\'.photo-placeholder\');
                    if (placeholder) {
                        placeholder.style.display = \'block\';
                    }
                    const clearBtn = container.querySelector(\'.photo-clear-btn\');
                    if (clearBtn) {
                        clearBtn.style.display = \'none\';
                    }
                    const fileInput = container.querySelector(\'.photo-input\');
                    if (fileInput) {
                        fileInput.value = \'\';
                    }
                });
                
                tbody.appendChild(clone);
                if (typeof rebalancePages === \'function\') {
                    rebalancePages();
                }
            }
        }',
    $reportHtml
);

$submitMonthlyFunction = <<<JS
        async function submitMonthlyReport(button) {
            let off = null;
            let clone = null;
            const resetButtonState = () => {
                if (!button) return;
                button.disabled = false;
                button.textContent = button.dataset.originalText || 'Submit Report';
                delete button.dataset.originalText;
            };

            try {
                if (button) {
                    button.disabled = true;
                    button.dataset.originalText = button.textContent;
                    button.textContent = 'Submitting...';
                }

                const element = document.querySelector('.document-container');
                if (!element) {
                    throw new Error('Document container not found');
                }

                const loading = document.getElementById('loadingIndicator');
                if (loading) loading.classList.add('show');

                applySignaturesToDocument();
                prepareForExport();

                const cloneData = createExportClone(element);
                if (!cloneData) {
                    throw new Error('Failed to create export clone');
                }

                off = cloneData.off;
                clone = cloneData.clone;

                rebalancePages();
                const isLandscape = document.body.classList.contains('landscape');
                const pageWidthValue = isLandscape ? 297 : 210;
                const pageHeightValue = isLandscape ? 210 : 297;
                const opt = {
                    margin: 5,
                    filename: 'Monthly-PM-Report-AC-Split-ASA.pdf',
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: {
                        scale: 2,
                        useCORS: false,
                        allowTaint: true,
                        backgroundColor: '#ffffff',
                        scrollY: 0
                    },
                    jsPDF: {
                        unit: 'mm',
                        format: [pageWidthValue, pageHeightValue],
                        orientation: isLandscape ? 'landscape' : 'portrait'
                    },
                    pagebreak: { mode: ['css', 'legacy'] }
                };

                const pdfBlob = await html2pdf().set(opt).from(clone).outputPdf('blob');

                const formData = new FormData();
                formData.append('title', 'Monthly PM Report AC Split ASA');
                formData.append('pdf', pdfBlob, opt.filename);

                const tokenMeta = document.querySelector('meta[name="csrf-token"]');
                if (tokenMeta) {
                    formData.append('csrf', tokenMeta.getAttribute('content'));
                }

                const response = await fetch('/Artha-Solusi-Aditama-web/src/action/save_report.php', {
                    method: 'POST',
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

                alert('Report submitted successfully!');
                window.location.href = '/Artha-Solusi-Aditama-web/src/pages/report.php?tab=download';
            } catch (error) {
                console.error('submitMonthlyReport error:', error);
                alert('Error submitting report: ' + error.message);
            } finally {
                const loading = document.getElementById('loadingIndicator');
                if (loading) loading.classList.remove('show');
                try { if (off && off.parentNode) off.parentNode.removeChild(off); } catch(_){ }
                try { if (typeof restoreAfterExport === 'function') restoreAfterExport(); } catch(_){ }
                try { if (window.__pdfCloneInProgress) window.__pdfCloneInProgress = false; } catch(_){ }
                resetButtonState();
            }
        }
JS;

$reportHtml = str_replace(
'        function previewPDF() {',
    $submitMonthlyFunction . PHP_EOL . '        function previewPDF() {',
    $reportHtml
);

$paginationScripts = <<<JS
        const LANDSCAPE_LIMIT = 12;
        const PORTRAIT_ROWS_PER_PAGE = 20;
        const COLUMN_COUNT = 8;

        function createSpacerRow() {
            const spacer = document.createElement('tr');
            spacer.className = 'continued-spacer';
            const td = document.createElement('td');
            td.colSpan = COLUMN_COUNT;
            td.innerHTML = '&nbsp;';
            spacer.appendChild(td);
            return spacer;
        }

        function cloneHeaderRows(headerRows) {
            return headerRows.map((source, index) => {
                const clone = source.cloneNode(true);
                clone.classList.remove('header-row');
                clone.classList.add('continued-header');
                if (index === 0) {
                    clone.classList.add('continued-header-start');
                }
                return clone;
            });
        }

        function rebalancePages(root) {
            const isDocumentRoot = !root || root === document || root === document.body;
            const context = isDocumentRoot ? document : root;
            const table = isDocumentRoot
                ? document.getElementById('monthly-pm-data-table')
                : (context && context.querySelector ? context.querySelector('#monthly-pm-data-table') : null);
            if (!table) return;

            const tbody = table.querySelector('tbody') || table;
            Array.from(tbody.querySelectorAll('.page-break-marker, .continued-header, .continued-spacer')).forEach(el => el.remove());

            const headerRows = Array.from(tbody.querySelectorAll('tr.header-row'));
            if (!headerRows.length) return;

            const dataRows = Array.from(tbody.querySelectorAll('tr.data-row'));
            if (!dataRows.length) return;

            const totalRows = dataRows.length;
            const useLandscape = totalRows <= LANDSCAPE_LIMIT;
            const needsPortrait = !useLandscape;

            if (isDocumentRoot) {
                document.body.classList.toggle('landscape', useLandscape);
            }

            if (!needsPortrait) {
                if (isDocumentRoot && typeof window.recomputeReportScale === 'function') {
                    window.recomputeReportScale(true);
                }
                return;
            }

            let counter = 0;
            for (let i = 0; i < dataRows.length; i++) {
                counter++;
                const row = dataRows[i];
                if (counter === PORTRAIT_ROWS_PER_PAGE && i !== dataRows.length - 1) {
                    counter = 0;
                    const breakRow = document.createElement('tr');
                    breakRow.className = 'page-break-marker';
                    const breakCell = document.createElement('td');
                    breakCell.colSpan = COLUMN_COUNT;
                    breakCell.innerHTML = '<div class="page-break"></div>';
                    breakRow.appendChild(breakCell);

                    const afterRow = row.nextSibling;
                    if (afterRow) {
                        tbody.insertBefore(breakRow, afterRow);
                    } else {
                        tbody.appendChild(breakRow);
                    }

                    let insertRef = breakRow.nextSibling;
                    const spacerRow = createSpacerRow();
                    if (insertRef) {
                        tbody.insertBefore(spacerRow, insertRef);
                    } else {
                        tbody.appendChild(spacerRow);
                    }
                    insertRef = spacerRow.nextSibling;

                    const headers = cloneHeaderRows(headerRows);
                    headers.forEach(headerRow => {
                        if (insertRef) {
                            tbody.insertBefore(headerRow, insertRef);
                        } else {
                            tbody.appendChild(headerRow);
                        }
                        insertRef = headerRow.nextSibling;
                    });
                }
            }

            if (isDocumentRoot && typeof window.recomputeReportScale === 'function') {
                window.recomputeReportScale(true);
            }
        }

        function initializePagination() {
            rebalancePages();
        }

        document.addEventListener('DOMContentLoaded', () => {
            initializePagination();
        });
JS;
$reportHtml = str_replace(
'        function clearPhoto(container) {
            const preview = container.querySelector(\'.photo-preview\');
            const placeholder = container.querySelector(\'.photo-placeholder\');
            const input = container.querySelector(\'.photo-input\');
            const clearBtn = container.querySelector(\'.photo-clear-btn\');
            
            preview.src = \'\';
            preview.style.display = \'none\';
            placeholder.style.display = \'block\';
            clearBtn.style.display = \'none\';
            input.value = \'\';
        }',
'        function clearPhoto(container) {
            const preview = container.querySelector(\'.photo-preview\');
            const placeholder = container.querySelector(\'.photo-placeholder\');
            const input = container.querySelector(\'.photo-input\');
            const clearBtn = container.querySelector(\'.photo-clear-btn\');
            
            preview.src = \'\';
            preview.style.display = \'none\';
            placeholder.style.display = \'block\';
            clearBtn.style.display = \'none\';
            input.value = \'\';
        }

' . $paginationScripts,
    $reportHtml
);

$reportHtml = str_replace(
'                const opt = {
                    margin: 10,
                    filename: \'Monthly-PM-Report-AC-Split.pdf\',
                    image: { type: \'jpeg\', quality: 0.98 },
                    html2canvas: { 
                        scale: 2, 
                        useCORS: false, 
                        allowTaint: true, 
                        backgroundColor: \'#ffffff\', 
                        scrollY: 0 
                    },
                    jsPDF: { 
                        unit: \'mm\', 
                        format: \'a4\', 
                        orientation: \'portrait\' 
                    },
                    pagebreak: { mode: [\'css\', \'legacy\'] }
                };',
'                rebalancePages();
                const isLandscape = document.body.classList.contains(\'landscape\');
                const pageWidthValue = isLandscape ? 297 : 210;
                const pageHeightValue = isLandscape ? 210 : 297;
                const opt = {
                    margin: 5,
                    filename: \'Monthly-PM-Report-AC-Split-ASA.pdf\',
                    image: { type: \'jpeg\', quality: 0.98 },
                    html2canvas: { 
                        scale: 2, 
                        useCORS: false, 
                        allowTaint: true, 
                        backgroundColor: \'#ffffff\', 
                        scrollY: 0 
                    },
                    jsPDF: { 
                        unit: \'mm\', 
                        format: [pageWidthValue, pageHeightValue], 
                        orientation: isLandscape ? \'landscape\' : \'portrait\' 
                    },
                    pagebreak: { mode: [\'css\', \'legacy\'] }
                };',
    $reportHtml
);

$reportHtml = str_replace(
'                const opt = {
                    margin: 10,
                    filename: \'Monthly-PM-Report-AC-Split.pdf\',
                    image: { type: \'jpeg\', quality: 0.98 },
                    html2canvas: { 
                        scale: 2, 
                        useCORS: false, 
                        allowTaint: true, 
                        backgroundColor: \'#ffffff\', 
                        scrollY: 0 
                    },
                    jsPDF: { 
                        unit: \'mm\', 
                        format: \'a4\', 
                        orientation: \'portrait\' 
                    },
                    pagebreak: { mode: [\'css\', \'legacy\'] }
                };',
'                rebalancePages();
                const isLandscape = document.body.classList.contains(\'landscape\');
                const pageWidthValue = isLandscape ? 297 : 210;
                const pageHeightValue = isLandscape ? 210 : 297;
                const opt = {
                    margin: 5,
                    filename: \'Monthly-PM-Report-AC-Split-ASA.pdf\',
                    image: { type: \'jpeg\', quality: 0.98 },
                    html2canvas: { 
                        scale: 2, 
                        useCORS: false, 
                        allowTaint: true, 
                        backgroundColor: \'#ffffff\', 
                        scrollY: 0 
                    },
                    jsPDF: { 
                        unit: \'mm\', 
                        format: [pageWidthValue, pageHeightValue], 
                        orientation: isLandscape ? \'landscape\' : \'portrait\' 
                    },
                    pagebreak: { mode: [\'css\', \'legacy\'] }
                };',
    $reportHtml
);

$createExportReplacement = <<<JS
                const isLandscape = document.body.classList.contains('landscape');
                const marginMm = 5;
                const pageWidthValue = isLandscape ? 297 : 210;
                const pageHeightValue = isLandscape ? 210 : 297;
                const pageWidth = pageWidthValue + 'mm';
                const pageHeight = pageHeightValue + 'mm';
                const contentWidthValue = Math.max(pageWidthValue - marginMm * 2, 10);
                const contentWidth = contentWidthValue + 'mm';

                const id = 'monthly-pm-pdf-clone';
                let off = document.getElementById(id);
                if (off) { try { off.parentNode.removeChild(off); } catch(_){} }
                const container = document.createElement('div');
                container.id = id;
                container.style.position = 'absolute';
                container.style.top = '0';
                container.style.left = '50%';
                container.style.transform = 'translateX(-50%)';
                container.style.pointerEvents = 'none';
                container.style.opacity = '0';
                container.style.zIndex = '9999';
                container.style.display = 'flex';
                container.style.justifyContent = 'center';
                container.style.alignItems = 'flex-start';
                container.style.width = pageWidth;
                container.style.maxWidth = pageWidth;
                container.style.margin = '0 auto';
                container.style.padding = '0';
                container.style.boxSizing = 'border-box';
                if (isLandscape) {
                    container.classList.add('landscape');
                }
                document.body.appendChild(container);
                off = container;

                const clone = srcEl.cloneNode(true);
                try {
                    clone.style.width = contentWidth;
                    clone.style.maxWidth = contentWidth;
                    clone.style.minHeight = pageHeight;
                    clone.style.boxSizing = 'border-box';
                    clone.style.margin = '0 auto';
                    clone.style.display = 'block';
                    clone.style.transform = 'none';
                    clone.style.position = 'relative';
                    clone.style.padding = '0';
                } catch(_){ }
                container.appendChild(clone);
                try { rebalancePages(clone); } catch(_){ }
JS;
$reportHtml = preg_replace(
'/const id = \'monthly-pm-pdf-clone\';(.*?)container.appendChild\(clone\);/s',
$createExportReplacement,
$reportHtml,
1
);

$reportHtml = str_replace(
'                try {
                    const main = clone.querySelector(\'.document-container\') || clone.querySelector(\'.a4-page\') || clone.querySelector(\'#serviceReport\') || clone;
                        if (main) {
                            try { main.style.margin = \'0 auto\'; } catch(_){ }
                            try { main.style.transform = \'none\'; } catch(_){ }
                            try { main.style.boxShadow = \'none\'; } catch(_){ }
                            try { main.style.left = \'0\'; } catch(_){ }
                            try { main.style.position = \'relative\'; } catch(_){ }
                            // Ensure clone uses fixed A4 width instead of runtime px measurement which may vary across contexts
                                main.style.width = \'100%\';
                                main.style.maxWidth = \'100%\';
                                main.style.maxWidth = \'210mm\';
                                main.style.boxSizing = \'border-box\';
                                main.style.marginLeft = \'auto\';
                                main.style.marginRight = \'auto\';
                } catch(e) { console.error(\'createExportClone alignment fix error:\', e); }',
"                try {\n                    const main = clone.querySelector('.document-container') || clone.querySelector('.a4-page') || clone.querySelector('#serviceReport') || clone;\n                        if (main) {\n                            try { main.style.margin = '0 auto'; } catch(_){ }\n                            try { main.style.transform = 'none'; } catch(_){ }\n                            try { main.style.boxShadow = 'none'; } catch(_){ }\n                            try { main.style.left = '0'; } catch(_){ }\n                            try { main.style.position = 'relative'; } catch(_){ }\n                            try {\n                                main.style.width = contentWidth;\n                                main.style.maxWidth = contentWidth;\n                                main.style.minHeight = pageHeight;\n                                main.style.boxSizing = 'border-box';\n                                main.style.marginLeft = 'auto';\n                                main.style.marginRight = 'auto';\n                            } catch(_){ }\n                        }\n                } catch(e) { console.error('createExportClone alignment fix error:', e); }",
    $reportHtml
);

$reportHtml = str_replace(
'        async function prepareForPDF() {',
'        async function prepareForPDF() {
            rebalancePages();',
    $reportHtml
);

$reportHtml = str_replace(
'            window.addEventListener(\'resize\', computeScale);',
'            window.addEventListener(\'resize\', computeScale);
            window.recomputeReportScale = computeScale;',
    $reportHtml
);

$reportHtml = str_replace(
'                            const finalVal = liveVal || previewVal || inp.value || \'______________________\';
                            span.textContent = finalVal;
                            span.style.display = \'inline-block\';',
'                            const finalVal = liveVal || previewVal || inp.value || \'______________________\';
                            span.textContent = \'\';
                            span.innerHTML = \'&nbsp;\';
                            span.style.display = \'inline-block\';',
    $reportHtml
);

$createExportWrapper = <<<JS
        window.createExportClone = (function(internalFn) {
            return function(srcEl) {
                try {
                    const fn = (typeof internalFn === 'function') ? internalFn :
                        ((typeof createExportClone === 'function' && createExportClone !== window.createExportClone) ? createExportClone : null);
                    if (typeof fn !== 'function') {
                        throw new Error('createExportClone internal implementation missing');
                    }
                    return fn.call(this, srcEl);
                } catch(e) {
                    console.error('window.createExportClone error:', e);
                    return null;
                }
            };
        })(typeof createExportClone === 'function' ? createExportClone : null);
JS;
$reportHtml = str_replace(
'        window.createExportClone = function(srcEl) {
            try {
                // prefer the internal createExportClone but protect against recursion
                return createExportClone(srcEl);
            } catch(e) {
                console.error(\'window.createExportClone error:\', e);
                return null;
            }
        };',
    $createExportWrapper,
    $reportHtml
);

echo $reportHtml;
