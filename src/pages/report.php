<?php
// Make user info available for creator name and render saved reports
@date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../includes/auth.php';
// Path to saved reports index
$reportsDir = $_SERVER['DOCUMENT_ROOT'] . '/Artha-Solusi-Aditama-web/public/assets/uploads/reports/';
$reportsIndexFile = $reportsDir . 'index.json';
$savedReports = [];
if (file_exists($reportsIndexFile)) {
    $json = @file_get_contents($reportsIndexFile);
    $arr = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('reports index.json decode error: ' . json_last_error_msg());
        $arr = [];
    }
    if (is_array($arr)) $savedReports = $arr;
}
// Sections store
$sectionsFile = $reportsDir . 'sections.json';
$sections = [];
if (file_exists($sectionsFile)) {
    $raw = @file_get_contents($sectionsFile);
    $arr = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('reports sections.json decode error: ' . json_last_error_msg());
        $arr = [];
    }
    if (is_array($arr)) $sections = $arr;
}
// Ensure default section exists
if (empty($sections)) { $sections = ['GMS Report']; }
$roleStr = strtolower(trim($user['role'] ?? ($_SESSION['role'] ?? '')));
$isAdmin = ($roleStr !== '') && (preg_match('/admin|administrator/', $roleStr) === 1);
?>
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        },
                        secondary: {
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            300: '#cbd5e1',
                            400: '#94a3b8',
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Smooth collapsible sections */
        .section-toggle i { transition: transform 0.25s ease; }
        .section-toggle i.rotated { transform: rotate(90deg); }
        .section-content {
            max-height: 0;
            opacity: 0;
            overflow: hidden;
            transform: translateY(-4px);
            transition: max-height 0.35s ease, opacity 0.3s ease, transform 0.3s ease;
            will-change: max-height, opacity, transform;
        }
        .section-content.open {
            opacity: 1;
            transform: translateY(0);
        }
        
        /* Responsive tab navigation */
        @media (max-width: 768px) {
            .tab-navigation-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: thin;
                scrollbar-color: #cbd5e1 #f8fafc;
            }
            .tab-navigation-container::-webkit-scrollbar {
                height: 4px;
            }
            .tab-navigation-container::-webkit-scrollbar-track {
                background: #f8fafc;
                border-radius: 2px;
            }
            .tab-navigation-container::-webkit-scrollbar-thumb {
                background: #cbd5e1;
                border-radius: 2px;
            }
            .tab-navigation-container::-webkit-scrollbar-thumb:hover {
                background: #94a3b8;
            }
            .tab-navigation-container .flex {
                flex-wrap: nowrap;
                min-width: max-content;
            }
            .tab-button {
                white-space: nowrap;
                flex-shrink: 0;
            }
        }
        
        .form-card {
            transition: all 0.2s ease;
        }
        
        .form-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        
        .download-card {
            transition: all 0.2s ease;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        
        .download-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        
        /* Animasi untuk modal */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideIn {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .modal-overlay {
            animation: fadeIn 0.3s ease-out;
            /* Ensure always above sidebar or other fixed elements */
            z-index: 9999 !important;
        }
        
        .modal-container {
            animation: slideIn 0.3s ease-out;
        }
    </style>
<body class="bg-gray-50 dark:bg-slate-900 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="bg-gradient-to-r from-primary-600 to-primary-800 dark:from-primary-700 dark:to-primary-900 text-white rounded-2xl p-6 mb-8 shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold"><i class="fas fa-file-pdf mr-3"></i>Report Generator</h1>
                    <p class="mt-2 opacity-90">Buat dan kelola form HTML untuk menghasilkan PDF</p>
                </div>
                <div class="hidden md:block">
                    <div class="bg-white/10 backdrop-blur-sm rounded-full p-3">
                        <i class="fas fa-rocket text-2xl"></i>
                    </div>
                </div>
            </div>
        </div>
        
                    <!-- Modal: Artha Monthly PM Report -->
                    <div id="artha-modal" class="fixed inset-0 bg-black/60 dark:bg-black/80 z-50 hidden modal-overlay items-center justify-center">
                        <div class="bg-white dark:bg-slate-800 rounded-none md:rounded-2xl w-full md:max-w-5xl mx-0 md:mx-4 flex flex-col modal-container overflow-hidden h-screen md:h-auto" style="max-height:90vh;">
                            <div class="p-4 border-b border-gray-200 dark:border-slate-700 flex items-center justify-between">
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Monthly PM Report - AC Split</h3>
                                <button id="arthaCloseBtn" class="text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300"><i class="fas fa-times text-xl"></i></button>
                            </div>
                            <div class="flex-1 overflow-hidden">
                                <iframe id="arthaFrame" src="/Artha-Solusi-Aditama-web/src/report/Monthly%20PM%20Report%20AC%20Split.html" class="w-full h-full" style="min-height:60vh; background:#f8fafc"></iframe>
                            </div>
                            <div id="artha-tools" class="px-3 md:px-4 py-2 md:py-3 border-t border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 flex flex-col md:flex-row md:items-center md:justify-between gap-2 md:gap-3 sticky bottom-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <!-- Name inputs for signatures -->
                                    <div class="flex items-center gap-2">
                                        <input id="arthaCustNameInput" type="text" placeholder="Nama Customer" class="px-3 py-1 border border-gray-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white dark:placeholder:text-slate-400 rounded text-sm" style="width:140px;">
                                        <input id="arthaCompNameInput" type="text" placeholder="Nama Perusahaan" class="px-3 py-1 border border-gray-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white dark:placeholder:text-slate-400 rounded text-sm" style="width:140px;">
                                    </div>
                                    
                                    <label for="arthaCustSigInput" class="cursor-pointer bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-300 px-3 py-2 rounded-lg text-sm flex items-center gap-2">
                                        <i class="fas fa-signature"></i>
                                        Upload TTD Customer
                                    </label>
                                    <input id="arthaCustSigInput" type="file" accept="image/*" class="hidden" />
                                    <button id="arthaCustSigClear" type="button" class="bg-red-100 dark:bg-red-900/30 hover:bg-red-200 dark:hover:bg-red-900/50 text-red-700 dark:text-red-400 px-3 py-2 rounded-lg text-sm">Hapus TTD Customer</button>

                                    <label for="arthaCompSigInput" class="cursor-pointer bg-gray-100 dark:bg-slate-700 hover:bg-gray-200 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-300 px-3 py-2 rounded-lg text-sm flex items-center gap-2">
                                        <i class="fas fa-user-tie"></i>
                                        Upload TTD Perusahaan
                                    </label>
                                    <input id="arthaCompSigInput" type="file" accept="image/*" class="hidden" />
                                    <button id="arthaCompSigClear" type="button" class="bg-red-100 dark:bg-red-900/30 hover:bg-red-200 dark:hover:bg-red-900/50 text-red-700 dark:text-red-400 px-3 py-2 rounded-lg text-sm">Hapus TTD Perusahaan</button>
                                </div>
                                <div class="flex items-center gap-2 mt-1 md:mt-0">
                                    <button id="arthaAddRow" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-slate-600 text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700">Add Row</button>
                                    <button id="arthaEdit" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-slate-600 text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700">Edit</button>
                                    <button id="arthaPreview" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-slate-600 text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700">Preview</button>
                                </div>
                            </div>
                            <div class="p-4 border-t border-gray-200 dark:border-slate-700 flex items-center justify-end gap-2">
                                <button id="arthaCancel" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-slate-600 text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700">Batal</button>
                                <button id="arthaSubmit" class="px-4 py-2 rounded-xl bg-primary-600 text-white hover:bg-primary-700">Submit</button>
                            </div>
                        </div>
                    </div>

        <!-- Tabs Navigation -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-200 dark:border-slate-700 p-2 mb-8 tab-navigation-container overflow-hidden">
            <div class="grid grid-cols-2 <?= $isAdmin ? 'md:grid-cols-3' : 'md:grid-cols-2' ?> gap-2">
                <button id="generator-tab" class="tab-button py-3 px-4 rounded-xl font-semibold text-sm transition-all duration-300 flex items-center justify-center gap-2 bg-gradient-to-r from-primary-600 to-primary-700 text-white shadow-md">
                    <i class="fas fa-plus-circle"></i>
                    <span>Form Generator</span>
                </button>
                <button id="download-tab" class="tab-button py-3 px-4 rounded-xl font-semibold text-sm transition-all duration-300 flex items-center justify-center gap-2 text-gray-600 dark:text-slate-400 hover:bg-gray-100 dark:hover:bg-slate-700">
                    <i class="fas fa-download"></i>
                    <span>Form Download</span>
                </button>
                <?php if ($isAdmin): ?>
                <button id="recycle-tab" class="tab-button py-3 px-4 rounded-xl font-semibold text-sm transition-all duration-300 flex items-center justify-center gap-2 text-gray-600 dark:text-slate-400 hover:bg-gray-100 dark:hover:bg-slate-700 col-span-2 md:col-span-1">
                    <i class="fas fa-recycle"></i>
                    <span>Recycle Bin</span>
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Tab Contents -->
        <div class="relative">
            <!-- Form Generator Tab -->
            <div id="generator-content" class="tab-content active">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Sections</h2>
                    <?php if ($isAdmin): ?>
                    <button id="create-section-btn" class="px-3 py-2 rounded-lg text-sm bg-primary-600 text-white hover:bg-primary-700">
                        <i class="fas fa-folder-plus mr-2"></i>Tambah Section
                    </button>
                    <?php endif; ?>
                </div>
                <?php foreach ($sections as $section): ?>
                    <div class="mb-6">
                        <?php
                            // Friendly display names for known sections
                            $secLower = strtolower(trim($section));
                            $display = $section;
                            if (strpos($secLower, 'gms') !== false || strpos($secLower, 'gms report') !== false) {
                                $display = 'Report PT. Gandri Mitra Sukses';
                            } elseif (strpos($secLower, 'artha') !== false) {
                                $display = 'Report PT. Artha Solusi Aditama';
                            }
                        ?>
                        <div class="flex items-center justify-between w-full bg-white dark:bg-slate-800 rounded-xl px-4 py-3 border border-gray-200 dark:border-slate-700 hover:border-primary-300 dark:hover:border-primary-600">
                            <button type="button" class="section-toggle text-left flex-1 flex items-center">
                                <span class="flex items-center text-base font-semibold text-gray-800 dark:text-white">
                                    <i class="fas fa-chevron-right mr-2 transition-transform"></i>
                                    <?= htmlspecialchars($display) ?>
                                </span>
                            </button>
                            <div class="ml-3 flex items-center gap-2">
                                <?php if ($isAdmin): ?>
                                    <button type="button" class="section-edit text-sm px-3 py-1 rounded-md bg-yellow-50 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400" data-name="<?= htmlspecialchars($section) ?>"><i class="fas fa-pen"></i></button>
                                    <button type="button" class="section-delete text-sm px-3 py-1 rounded-md bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400" data-name="<?= htmlspecialchars($section) ?>"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="section-content mt-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                <?php if (strpos(strtolower(trim($section)), 'gms report') !== false || strpos(strtolower(trim($section)), 'gms') !== false): ?>
                                    <a href="/Artha-Solusi-Aditama-web/src/report/GMS Section/Service Report GMS.php" class="block">
                                        <div id="service-report-card" class="download-card bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-5 hover:border-primary-300 dark:hover:border-primary-600 cursor-pointer">
                                            <div class="flex items-start justify-between">
                                                <div>
                                                    <h4 class="font-semibold text-gray-800 dark:text-white">Service Report</h4>
                                                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Isi form service dan submit untuk membuat PDF.</p>
                                                </div>
                                                <div class="bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg p-2">
                                                    <i class="fas fa-file-alt"></i>
                                                </div>
                                            </div>
                                            <div class="flex gap-2 mt-4">
                                                <span class="bg-primary-600 hover:bg-primary-700 text-white py-2 px-4 rounded-xl text-sm flex items-center shadow">
                                                    <i class="fas fa-pen mr-2"></i> Buka Form
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                    <a href="/Artha-Solusi-Aditama-web/src/report/Commissioning-AC-Split-New.html" class="block">
                                        <div class="download-card bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-5 hover:border-primary-300 dark:hover:border-primary-600 cursor-pointer">
                                            <div class="flex items-start justify-between">
                                                <div>
                                                    <h4 class="font-semibold text-gray-800 dark:text-white">Commissioning AC Split</h4>
                                                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Form commissioning AC Split (A4 satu halaman).</p>
                                                </div>
                                                <div class="bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg p-2">
                                                    <i class="fas fa-snowflake"></i>
                                                </div>
                                            </div>
                                            <div class="flex gap-2 mt-4">
                                                <span class="bg-primary-600 hover:bg-primary-700 text-white py-2 px-4 rounded-xl text-sm flex items-center shadow">
                                                    <i class="fas fa-pen mr-2"></i> Buka Form
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                    <a href="/Artha-Solusi-Aditama-web/src/report/GMS Section/Monthly PM Report AC Split GMS.php" class="block">
                                        <div class="download-card bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-5 hover:border-primary-300 dark:hover:border-primary-600 cursor-pointer">
                                            <div class="flex items-start justify-between">
                                                <div>
                                                    <h4 class="font-semibold text-gray-800 dark:text-white">Monthly PM Report - AC Split</h4>
                                                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Form Monthly PM Report khusus PT. Gandri Mitra Sukses.</p>
                                                </div>
                                                <div class="bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg p-2">
                                                    <i class="fas fa-tools"></i>
                                                </div>
                                            </div>
                                            <div class="flex gap-2 mt-4">
                                                <span class="bg-primary-600 hover:bg-primary-700 text-white py-2 px-4 rounded-xl text-sm flex items-center shadow">
                                                    <i class="fas fa-pen mr-2"></i> Buka Form
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                    <a href="/Artha-Solusi-Aditama-web/src/report/GMS%20Section/Monthly_AHU_Report_Sumitomo_GMS.php" class="block">
                                        <div class="download-card bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-5 hover:border-primary-300 dark:hover:border-primary-600 cursor-pointer">
                                            <div class="flex items-start justify-between">
                                                <div>
                                                    <h4 class="font-semibold text-gray-800 dark:text-white">Monthly AHU Report Sumitomo</h4>
                                                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Form Monthly AHU Report untuk PT. Gandri Mitra Sukses.</p>
                                                </div>
                                                <div class="bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg p-2">
                                                    <i class="fas fa-wind"></i>
                                                </div>
                                            </div>
                                            <div class="flex gap-2 mt-4">
                                                <span class="bg-primary-600 hover:bg-primary-700 text-white py-2 px-4 rounded-xl text-sm flex items-center shadow">
                                                    <i class="fas fa-pen mr-2"></i> Buka Form
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                    <a href="/Artha-Solusi-Aditama-web/src/report/GMS%20Section/Monthly_Service_Chiller_GMS.php" class="block">
                                        <div class="download-card bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-5 hover:border-primary-300 dark:hover:border-primary-600 cursor-pointer">
                                            <div class="flex items-start justify-between">
                                                <div>
                                                    <h4 class="font-semibold text-gray-800 dark:text-white">Monthly Service Chiller GMS</h4>
                                                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Form Monthly Service Chiller untuk PT. Gandri Mitra Sukses.</p>
                                                </div>
                                                <div class="bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg p-2">
                                                    <i class="fas fa-snowflake"></i>
                                                </div>
                                            </div>
                                            <div class="flex gap-2 mt-4">
                                                <span class="bg-primary-600 hover:bg-primary-700 text-white py-2 px-4 rounded-xl text-sm flex items-center shadow">
                                                    <i class="fas fa-pen mr-2"></i> Buka Form
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                <?php elseif (strpos(strtolower(trim($section)), 'artha') !== false): ?>
                                    <a href="/Artha-Solusi-Aditama-web/src/report/ASA%20Section/Service%20Report%20ASA.php" class="block">
                                        <div id="service-report-asa-card" class="download-card bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-5 hover:border-primary-300 dark:hover:border-primary-600 cursor-pointer">
                                            <div class="flex items-start justify-between">
                                                <div>
                                                    <h4 class="font-semibold text-gray-800 dark:text-white">Service Report ASA</h4>
                                                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Form service report untuk PT. Artha Solusi Aditama.</p>
                                                </div>
                                                <div class="bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg p-2">
                                                    <i class="fas fa-file-alt"></i>
                                                </div>
                                            </div>
                                            <div class="flex gap-2 mt-4">
                                                <span class="bg-primary-600 hover:bg-primary-700 text-white py-2 px-4 rounded-xl text-sm flex items-center shadow">
                                                    <i class="fas fa-pen mr-2"></i> Buka Form
                                                </span>
                                            </div>
                                        </div>
                                    </a>

                                    <a href="/Artha-Solusi-Aditama-web/src/report/ASA Section/Monthly PM Report AC Split ASA.php" class="block">
                                        <div id="artha-report-card" class="download-card bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-5 hover:border-primary-300 dark:hover:border-primary-600 cursor-pointer">
                                            <div class="flex items-start justify-between">
                                                <div>
                                                    <h4 class="font-semibold text-gray-800 dark:text-white">Monthly PM Report - AC Split</h4>
                                                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Form Monthly PM Report (editable, A4).</p>
                                                </div>
                                                <div class="bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg p-2">
                                                    <i class="fas fa-tools"></i>
                                                </div>
                                            </div>
                                            <div class="flex gap-2 mt-4">
                                                <span class="bg-primary-600 hover:bg-primary-700 text-white py-2 px-4 rounded-xl text-sm flex items-center shadow">
                                                    <i class="fas fa-pen mr-2"></i> Buka Form
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                    <!-- Individual ASA AHU and Monthly Service Chiller cards removed - combined Monthly Report card available below -->
                                    <a href="/Artha-Solusi-Aditama-web/src/report/ASA%20Section/Monthly_Report/Report_Monthly_ASA.php" class="block">
                                        <div class="download-card bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-5 hover:border-primary-300 dark:hover:border-primary-600 cursor-pointer">
                                            <div class="flex items-start justify-between">
                                                <div>
                                                    <h4 class="font-semibold text-gray-800 dark:text-white">Monthly Report (Combined)</h4>
                                                    <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Gabungkan beberapa form Monthly (Pump, Chiller 1-4, Chiller 5-8, Chiller Lot 7, AHU) menjadi satu flow multi-step.</p>
                                                </div>
                                                <div class="bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg p-2">
                                                    <i class="fas fa-layer-group"></i>
                                                </div>
                                            </div>
                                            <div class="flex gap-2 mt-4">
                                                <span class="bg-primary-600 hover:bg-primary-700 text-white py-2 px-4 rounded-xl text-sm flex items-center shadow">
                                                    <i class="fas fa-pen mr-2"></i> Buka Form
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                <?php else: ?>
                                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-dashed border-gray-300 dark:border-slate-600 p-5 text-sm text-gray-500 dark:text-slate-400">
                                        Belum ada form di section ini.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Form Download Tab -->
            <div id="download-content" class="tab-content">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-6">Form Tersedia untuk Download</h3>
                <div id="reports-list" class="space-y-6">
                    <?php
                    $activeReports = [];
                    foreach ($savedReports as $rep) {
                        if (!($rep['deleted'] ?? false)) {
                            $activeReports[] = $rep;
                        }
                    }
                    if (empty($activeReports)) {
                        echo '<div class="text-gray-500 dark:text-slate-400 text-sm italic">Belum ada report yang di-submit.</div>';
                    } else {
                        // Build groups: months -> dates -> items
                        $groups = [];
                        foreach ($activeReports as $rep) {
                            $ts = strtotime($rep['created_at'] ?? '') ?: time();
                            $monthKey = date('Y-m', $ts);
                            $monthLabel = date('F Y', $ts);
                            $dayKey = date('Y-m-d', $ts);
                            $dayLabel = date('d M Y', $ts);
                            if (!isset($groups[$monthKey])) $groups[$monthKey] = ['label' => $monthLabel, 'days' => []];
                            if (!isset($groups[$monthKey]['days'][$dayKey])) $groups[$monthKey]['days'][$dayKey] = ['label' => $dayLabel, 'items' => []];
                            $groups[$monthKey]['days'][$dayKey]['items'][] = $rep;
                        }
                        // Sort months and days descending
                        krsort($groups);
                        foreach ($groups as $mkey => $month) {
                            echo '<div class="space-y-4" data-month="'.htmlspecialchars($mkey).'">';
                            echo '<div class="text-sm font-semibold text-gray-700 dark:text-slate-300">'.$month['label'].'</div>';
                            $days = $month['days']; krsort($days);
                            foreach ($days as $dkey => $day) {
                                echo '<div class="space-y-3" data-day="'.htmlspecialchars($dkey).'">';
                                echo '<div class="text-xs text-gray-500 dark:text-slate-400">'.$day['label'].'</div>';
                                foreach (array_reverse($day['items']) as $rep) {
                                    $title = htmlspecialchars($rep['title'] ?? 'Report');
                                    $creator = htmlspecialchars($rep['creator_name'] ?? 'Unknown');
                                    $created = htmlspecialchars($rep['created_at'] ?? '');
                                    $url = htmlspecialchars($rep['url'] ?? '#');
                                    $id = htmlspecialchars($rep['id'] ?? '');
                                    echo '<div class="download-card bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-6 hover:border-primary-300 dark:hover:border-primary-600" data-id="'.$id.'">';
                                    echo '  <div class="flex flex-col md:flex-row md:items-center md:justify-between">';
                                    echo '    <div class="mb-4 md:mb-0">';
                                    echo '      <h4 class="font-semibold text-gray-800 dark:text-white">'.$title.'</h4>';
                                    echo '      <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Dibuat oleh: <span class="font-medium text-gray-700 dark:text-slate-300">'.$creator.'</span> • <span>'.$created.'</span></p>';
                                    echo '    </div>';
                                    echo '    <div class="flex flex-wrap gap-2">';
                                    echo '      <a class="bg-green-500 hover:bg-green-600 text-white py-2.5 px-5 rounded-xl text-sm flex items-center shadow-sm hover:shadow-md" href="'.$url.'" download><i class="fas fa-download mr-2"></i>Download</a>';
                                    echo '      <button class="inspect-btn bg-primary-500 hover:bg-primary-600 text-white py-2.5 px-5 rounded-xl text-sm flex items-center shadow-sm hover:shadow-md" data-url="'.$url.'"><i class="fas fa-eye mr-2"></i>Preview</button>';
                                    if ($isAdmin) {
                                        echo '  <button class="delete-report bg-red-500 hover:bg-red-600 text-white py-2.5 px-5 rounded-xl text-sm flex items-center shadow-sm hover:shadow-md" data-id="'.$id.'"><i class="fas fa-trash mr-2"></i>Hapus</button>';
                                    }
                                    echo '    </div>';
                                    echo '  </div>';
                                    echo '</div>';
                                }
                                echo '</div>';
                            }
                            echo '</div>';
                        }
                    }
                    ?>
                </div>
            </div>

            <!-- Recycle Bin Tab -->
            <?php if ($isAdmin): ?>
            <div id="recycle-content" class="tab-content">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-6">Recycle Bin - Deleted Reports</h3>
                <div class="space-y-4">
                    <?php
                    $recycleReports = [];
                    foreach ($savedReports as $rep) {
                        if (($rep['deleted'] ?? false)) {
                            $recycleReports[] = $rep;
                        }
                    }
                    if (empty($recycleReports)) {
                        echo '<div class="text-center py-12 text-gray-500 dark:text-slate-400">Recycle bin is empty</div>';
                    } else {
                        foreach ($recycleReports as $rep) {
                            $title = htmlspecialchars($rep['title'] ?? 'Report');
                            $creator = htmlspecialchars($rep['creator_name'] ?? 'Unknown');
                            $created = htmlspecialchars($rep['created_at'] ?? '');
                            $deletedAt = htmlspecialchars($rep['deleted_at'] ?? '');
                            $id = htmlspecialchars($rep['id'] ?? '');
                            echo '<div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 p-6" data-id="'.$id.'">';
                            echo '  <div class="flex flex-col md:flex-row md:items-center md:justify-between">';
                            echo '    <div class="mb-4 md:mb-0">';
                            echo '      <h4 class="font-semibold text-gray-800 dark:text-white">'.$title.'</h4>';
                            echo '      <p class="text-sm text-gray-500 dark:text-slate-400 mt-1">Created by: <span class="font-medium text-gray-700 dark:text-slate-300">'.$creator.'</span> • <span>'.$created.'</span></p>';
                            echo '      <p class="text-sm text-red-500 dark:text-red-400 mt-1">Deleted: <span>'.$deletedAt.'</span></p>';
                            echo '    </div>';
                            echo '    <div class="flex flex-wrap gap-2">';
                            echo '      <button class="restore-report bg-blue-500 hover:bg-blue-600 text-white py-2.5 px-5 rounded-xl text-sm flex items-center shadow-sm hover:shadow-md" data-id="'.$id.'"><i class="fas fa-undo mr-2"></i>Restore</button>';
                            echo '      <button class="permanent-delete-report bg-red-600 hover:bg-red-700 text-white py-2.5 px-5 rounded-xl text-sm flex items-center shadow-sm hover:shadow-md" data-id="'.$id.'"><i class="fas fa-trash-alt mr-2"></i>Delete Permanently</button>';
                            echo '    </div>';
                            echo '  </div>';
                            echo '</div>';
                        }
                    }
                    ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal: Inspect Saved PDF -->
    <div id="pdfInspectModal" class="fixed inset-0 bg-black bg-opacity-60 dark:bg-black/80 items-center justify-center z-50 hidden modal-overlay">
        <div class="bg-white dark:bg-slate-800 rounded-none md:rounded-2xl w-full md:max-w-5xl mx-0 md:mx-4 modal-container overflow-hidden flex flex-col h-screen md:h-auto">
            <div class="p-4 border-b border-gray-200 dark:border-slate-700 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Preview PDF</h3>
                <button id="pdfInspectClose" class="text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"><i class="fas fa-times text-xl"></i></button>
            </div>
            <iframe id="pdfInspectFrame" class="w-full flex-1 md:h-[75vh] dark:bg-slate-900"></iframe>
        </div>
    </div>

    <!-- Modal: Template runner -->
    <div id="template-modal" class="fixed inset-0 bg-black/60 dark:bg-black/80 z-50 hidden modal-overlay items-center justify-center">
        <div class="bg-white dark:bg-slate-800 rounded-none md:rounded-2xl w-full md:max-w-5xl mx-0 md:mx-4 flex flex-col modal-container overflow-hidden h-screen md:h-auto" style="max-height:90vh;">
            <div class="p-4 border-b border-gray-200 dark:border-slate-700 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Service Report</h3>
                <button id="templateCloseBtn" class="text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"><i class="fas fa-times text-xl"></i></button>
            </div>
            <div class="flex-1 overflow-hidden">
                <iframe id="templateFrame" src="/Artha-Solusi-Aditama-web/src/report/GMS%20Section/Service%20Report%20GMS.php" class="w-full h-full dark:bg-slate-900" style="min-height:60vh; background:#f8fafc"></iframe>
            </div>
            <!-- Modal-level tools: upload signatures, photos, and preview -->
            <div id="template-tools" class="px-3 md:px-4 py-2 md:py-3 border-t border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 flex flex-col md:flex-row md:items-center md:justify-between gap-2 md:gap-3 sticky bottom-0">
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Customer signature upload/clear -->
                    <label for="custSigInput" class="cursor-pointer bg-gray-100 hover:bg-gray-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-300 px-3 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fas fa-signature"></i>
                        Upload TTD Customer
                    </label>
                    <input id="custSigInput" type="file" accept="image/*" class="hidden" />
                    <button id="custSigClear" type="button" class="bg-red-100 hover:bg-red-200 dark:bg-red-900/30 dark:hover:bg-red-900/50 text-red-700 dark:text-red-400 px-3 py-2 rounded-lg text-sm">Hapus TTD Customer</button>

                    <!-- Technician signature upload/clear -->
                    <label for="techSigInput" class="cursor-pointer bg-gray-100 hover:bg-gray-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-300 px-3 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fas fa-user-cog"></i>
                        Upload TTD Teknisi
                    </label>
                    <input id="techSigInput" type="file" accept="image/*" class="hidden" />
                    <button id="techSigClear" type="button" class="bg-red-100 hover:bg-red-200 dark:bg-red-900/30 dark:hover:bg-red-900/50 text-red-700 dark:text-red-400 px-3 py-2 rounded-lg text-sm">Hapus TTD Teknisi</button>

                    <!-- Photos before/after -->
                    <label for="beforePhotosInput" class="cursor-pointer bg-primary-50 hover:bg-primary-100 dark:bg-primary-900/30 dark:hover:bg-primary-900/50 text-primary-700 dark:text-primary-400 px-3 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fas fa-images"></i>
                        Upload Foto Before
                    </label>
                    <input id="beforePhotosInput" type="file" accept="image/*" multiple class="hidden" />
                    <label for="afterPhotosInput" class="cursor-pointer bg-primary-50 hover:bg-primary-100 dark:bg-primary-900/30 dark:hover:bg-primary-900/50 text-primary-700 dark:text-primary-400 px-3 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fas fa-images"></i>
                        Upload Foto After
                    </label>
                    <input id="afterPhotosInput" type="file" accept="image/*" multiple class="hidden" />
                </div>
                <div class="flex items-center gap-2 mt-1 md:mt-0">
                    <button id="templatePreview" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-slate-600 text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700">Preview</button>
                </div>
            </div>
            <div class="p-4 border-t border-gray-200 dark:border-slate-700 flex items-center justify-end gap-2">
                <button id="templateCancel" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-slate-600 text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-700">Batal</button>
                <button id="templateSubmit" class="px-4 py-2 rounded-xl bg-primary-600 text-white hover:bg-primary-700">Submit</button>
            </div>
        </div>
    </div>

            <!-- Modal: Message (replace alert) -->
            <div id="messageModal" class="fixed inset-0 bg-black/60 dark:bg-black/80 items-center justify-center z-50 hidden modal-overlay">
                <div class="bg-white dark:bg-slate-800 rounded-2xl w-full max-w-md mx-4 modal-container p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h3 id="messageModalTitle" class="text-lg font-semibold text-gray-800 dark:text-white">Pesan</h3>
                        <button id="messageModalClose" class="text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"><i class="fas fa-times"></i></button>
                    </div>
                    <div id="messageModalBody" class="text-sm text-gray-700 dark:text-slate-300 mb-4">...</div>
                    <div class="text-right">
                        <button id="messageModalOk" class="px-4 py-2 rounded-xl bg-primary-600 text-white hover:bg-primary-700">OK</button>
                    </div>
                </div>
            </div>

    <!-- Modal: Confirmation -->
    <div id="confirmModal" class="fixed inset-0 bg-black/60 dark:bg-black/80 items-center justify-center z-50 hidden modal-overlay">
        <div class="bg-white dark:bg-slate-800 rounded-2xl w-full max-w-md mx-4 modal-container p-4">
            <div class="flex items-center justify-between mb-3">
                <h3 id="confirmModalTitle" class="text-lg font-semibold text-gray-800 dark:text-white">Konfirmasi</h3>
                <button id="confirmModalClose" class="text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"><i class="fas fa-times"></i></button>
            </div>
            <div id="confirmModalBody" class="text-sm text-gray-700 dark:text-slate-300 mb-4">Apakah Anda yakin?</div>
            <div class="flex justify-end gap-2">
                <button id="confirmModalCancel" class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50">Batal</button>
                <button id="confirmModalOk" class="px-4 py-2 rounded-xl bg-red-500 text-white hover:bg-red-600">Hapus</button>
            </div>
        </div>
    </div>

    <!-- Modal Add Section -->
    <div id="add-section-modal" class="fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50 hidden modal-overlay">
        <div class="bg-white rounded-2xl w-full max-w-md mx-4 modal-container">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-xl font-semibold text-gray-800">Tambah Section Baru</h3>
            </div>
            <div class="p-6">
                <div class="mb-5">
                    <label for="section-name" class="block text-sm font-medium text-gray-700 mb-2">Nama Section</label>
                    <input type="text" id="section-name" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-primary-500 focus:border-primary-500" placeholder="Masukkan nama section">
                </div>
            </div>
            <div class="p-6 border-t border-gray-200 flex justify-end space-x-3">
                <button class="px-5 py-2.5 rounded-xl border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 transition-colors">
                    Batal
                </button>
                <button class="px-5 py-2.5 rounded-xl bg-primary-600 text-white font-medium hover:bg-primary-700 transition-colors">
                    Simpan
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Add Form -->
    <div id="add-form-modal" class="fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50 hidden modal-overlay">
        <div class="bg-white rounded-2xl w-full max-w-2xl mx-4 modal-container">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-xl font-semibold text-gray-800">Tambah Form Baru</h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                    <div>
                        <label for="form-name" class="block text-sm font-medium text-gray-700 mb-2">Nama Form</label>
                        <input type="text" id="form-name" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-primary-500 focus:border-primary-500" placeholder="Masukkan nama form">
                    </div>
                    <div>
                        <label for="form-section" class="block text-sm font-medium text-gray-700 mb-2">Pilih Section</label>
                        <select id="form-section" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-primary-500 focus:border-primary-500">
                            <option selected>Pilih section...</option>
                            <option value="1">Data Pribadi</option>
                            <option value="2">Data Pendidikan</option>
                        </select>
                    </div>
                </div>
                <div class="mb-5">
                    <label for="form-file" class="block text-sm font-medium text-gray-700 mb-2">Upload File</label>
                    <div class="flex items-center justify-center w-full">
                        <label for="form-file" class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-gray-300 rounded-xl cursor-pointer hover:border-primary-400 transition-colors">
                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
                                <p class="text-sm text-gray-500">Klik untuk upload file HTML atau PDF</p>
                            </div>
                            <input id="form-file" type="file" class="hidden" />
                        </label>
                    </div>
                </div>
                <div class="bg-gray-50 rounded-xl p-4 border border-dashed border-gray-300">
                    <div class="text-center py-5">
                        <i class="fas fa-file-upload text-4xl text-gray-400 mb-3"></i>
                        <p class="text-gray-500">Preview akan ditampilkan di sini setelah file diupload</p>
                    </div>
                </div>
            </div>
            <div class="p-6 border-t border-gray-200 flex justify-end space-x-3">
                <button class="px-5 py-2.5 rounded-xl border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 transition-colors">
                    Batal
                </button>
                <button class="px-5 py-2.5 rounded-xl bg-primary-600 text-white font-medium hover:bg-primary-700 transition-colors">
                    Simpan
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Preview -->
    <div id="preview-modal" class="fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50 hidden modal-overlay">
        <div class="bg-white rounded-2xl w-full max-w-4xl mx-4 modal-container">
            <div class="p-6 border-b border-gray-200 flex justify-between items-center">
                <h3 class="text-xl font-semibold text-gray-800">Preview Form</h3>
                <button class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="p-6 max-h-[70vh] overflow-y-auto">
                <div class="bg-gray-100 rounded-xl p-8">
                    <h4 class="text-2xl font-bold text-center mb-2">Form Biodata</h4>
                    <p class="text-center text-gray-500 mb-8">Isi data diri Anda dengan lengkap dan benar</p>
                    
                    <div class="bg-white rounded-xl p-6 shadow-sm">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                                <input type="text" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-primary-500 focus:border-primary-500" placeholder="Masukkan nama lengkap">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Lahir</label>
                                <input type="date" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-primary-500 focus:border-primary-500">
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Alamat</label>
                            <textarea class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-primary-500 focus:border-primary-500" rows="3" placeholder="Masukkan alamat lengkap"></textarea>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                <input type="email" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-primary-500 focus:border-primary-500" placeholder="email@contoh.com">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">No. Telepon</label>
                                <input type="tel" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-primary-500 focus:border-primary-500" placeholder="+62 812 3456 7890">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="p-6 border-t border-gray-200 flex justify-end space-x-3">
                <button class="px-5 py-2.5 rounded-xl border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 transition-colors">
                    Tutup
                </button>
                <button class="px-5 py-2.5 rounded-xl bg-primary-600 text-white font-medium hover:bg-primary-700 transition-colors">
                    Download PDF
                </button>
            </div>
        </div>
    </div>

    <script>
        // Tab Switching
        function initReports(){
            if (window.__reportsInitDone) return; window.__reportsInitDone = true;
            const currentUserName = <?= json_encode(trim(($user['full_name'] ?? $_SESSION['full_name'] ?? 'Pengguna'))) ?>;
            const tabButtons = document.querySelectorAll('.tab-button');
            const tabContents = document.querySelectorAll('.tab-content');
            // Modal helpers
            function showModal(el){ el.classList.remove('hidden'); el.classList.add('flex'); }
            function hideModal(el){ el.classList.add('hidden'); el.classList.remove('flex'); }
            
            // Check URL parameter for tab selection
            const urlParams = new URLSearchParams(window.location.search);
            const activeTab = urlParams.get('tab');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    let target;
                    if (button.id === 'generator-tab') target = 'generator-content';
                    else if (button.id === 'download-tab') target = 'download-content';
                    else if (button.id === 'recycle-tab') target = 'recycle-content';
                    else target = 'generator-content';
                    
                    // Update active tab button
                    tabButtons.forEach(btn => {
                        btn.classList.remove('bg-gradient-to-r', 'from-primary-600', 'to-primary-700', 'text-white', 'shadow-md');
                        btn.classList.add('text-gray-600', 'dark:text-slate-400');
                    });
                    
                    button.classList.remove('text-gray-600', 'dark:text-slate-400');
                    button.classList.add('bg-gradient-to-r', 'from-primary-600', 'to-primary-700', 'text-white', 'shadow-md');
                    
                    // Update active tab content
                    tabContents.forEach(content => content.classList.remove('active'));
                    document.getElementById(target).classList.add('active');
                });
            });
            
            // Auto-open download tab if URL parameter exists
            if (activeTab === 'download') {
                document.getElementById('download-tab').click();
            } else if (activeTab === 'recycle') {
                document.getElementById('recycle-tab').click();
            }
            
            // Collapsible sections toggle with smooth animation
            const toggles = document.querySelectorAll('.section-toggle');
            toggles.forEach((btn) => {
                btn.addEventListener('click', () => {
                    // find the outer .mb-6 wrapper (closest) because we may have inner controls
                    const container = btn.closest('.mb-6') || btn.parentElement;
                    const content = container ? container.querySelector('.section-content') : null;
                    const icon = btn.querySelector('i');
                    if (!content) return;
                    const isOpen = content.classList.contains('open');
                    // Close others
                    document.querySelectorAll('.section-content.open').forEach(el => {
                        if (el !== content) {
                            el.style.maxHeight = el.scrollHeight + 'px';
                            requestAnimationFrame(() => {
                                el.style.maxHeight = '0px';
                                el.classList.remove('open');
                            });
                        }
                    });
                    document.querySelectorAll('.section-toggle i').forEach(ic => ic.classList.remove('rotated'));

                    if (!isOpen) {
                        // Open this
                        content.classList.add('open');
                        content.style.maxHeight = content.scrollHeight + 'px';
                        if (icon) icon.classList.add('rotated');
                        // After transition, set to auto for dynamic content
                        content.addEventListener('transitionend', function setAuto(e){
                            if (e.propertyName === 'max-height') {
                                content.style.maxHeight = 'none';
                                content.removeEventListener('transitionend', setAuto);
                            }
                        });
                    } else {
                        // Close this
                        if (getComputedStyle(content).maxHeight === 'none') {
                            content.style.maxHeight = content.scrollHeight + 'px';
                        }
                        requestAnimationFrame(() => {
                            content.style.maxHeight = '0px';
                            content.classList.remove('open');
                        });
                    }
                });
            });
            
            // Modal Handling
            const addSectionBtn = document.getElementById('add-section-btn');
            const addFormBtn = document.getElementById('add-form-btn');
            const addSectionModal = document.getElementById('add-section-modal');
            const addFormModal = document.getElementById('add-form-modal');
            const previewModal = document.getElementById('preview-modal');
            const previewButtons = document.querySelectorAll('.preview-btn');
            // Optional: leave these buttons functional if present
            if (addSectionBtn) addSectionBtn.addEventListener('click', () => showModal(addSectionModal));
            if (addFormBtn) addFormBtn.addEventListener('click', () => showModal(addFormModal));
            previewButtons.forEach(button => { button.addEventListener('click', () => showModal(previewModal)); });
            
            // Close modals when clicking outside
            const modals = document.querySelectorAll('[id$="-modal"]');
            modals.forEach(modal => {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) {
                        hideModal(modal);
                    }
                });
            });
            
            // Close buttons
            const closeButtons = document.querySelectorAll('button:not(.preview-btn)');
            closeButtons.forEach(button => {
                if (button.textContent === 'Tutup' || button.textContent === 'Batal') {
                    button.addEventListener('click', () => {
                        modals.forEach(modal => hideModal(modal));
                    });
                }
            });

            // Service Report now opens directly via href link - no modal needed
            // const openSrvBtns = document.querySelectorAll('#service-report-card, .open-service-report');
            const templateModal = document.getElementById('template-modal');
            const templateFrame = document.getElementById('templateFrame');
            
            // Service Report now opens directly - no iframe load handler needed
            /* 
            // Also apply toolbar hiding once iframe finishes loading (e.g., first time or reload)
            templateFrame.addEventListener('load', () => {
                try {
                    const cw = templateFrame.contentWindow;
                    if (cw && cw.document) {
                        let style = cw.document.getElementById('hide-iframe-controls');
                        if (!style) {
                            style = cw.document.createElement('style');
                            style.id = 'hide-iframe-controls';
                            style.textContent = `
                                .toolbar,
                                .floating-actions,
                                .fixed-actions,
                                .pdf-actions,
                                .button-container { display: none !important; }
                            `;
                            cw.document.head.appendChild(style);
                        }
                    }
                } catch (e) { }
            });
            */
            
            document.getElementById('templateCloseBtn').addEventListener('click', ()=> hideModal(templateModal));
            document.getElementById('templateCancel').addEventListener('click', ()=> hideModal(templateModal));

            // Preview buttons in Download tab
            document.querySelectorAll('.inspect-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const url = btn.dataset.url;
                    const modal = document.getElementById('pdfInspectModal');
                    const frame = document.getElementById('pdfInspectFrame');
                    frame.src = url;
                    showModal(modal);
                });
            });
            document.getElementById('pdfInspectClose').addEventListener('click', ()=> hideModal(document.getElementById('pdfInspectModal')));

            // Submit: render to PDF in iframe and upload (wait for iframe readiness)
            document.getElementById('templateSubmit').addEventListener('click', async () => {
                const iframe = document.getElementById('templateFrame');
                const maxWait = 5000; const interval = 200; let waited = 0;
                let cw = iframe.contentWindow;
                while((!cw || !cw.document) && waited < maxWait) { await new Promise(r=>setTimeout(r, interval)); waited += interval; cw = iframe.contentWindow; }
                if (!cw || !cw.document) { showMessage('Iframe belum siap', 'Iframe template belum siap. Coba lagi sebentar.'); return; }
                try {
                    if (typeof cw.prepareForPDF === 'function') {
                        cw.prepareForPDF();
                    } else {
                        try {
                            if (cw && cw.document && cw.document.createElement) {
                                const style = cw.document.createElement('style');
                                style.id = 'force-pdf-style';
                                style.textContent = '.document-container{margin:0 !important; box-shadow:none !important;} .button-container{display:none !important;}';
                                cw.document.head.appendChild(style);
                            }
                        } catch (e) {}
                    }
                    let wrapper = null; try { wrapper = cw.document.getElementById('reportWrapper') || cw.document.getElementById('serviceReport'); } catch(e){}
                    if (!wrapper) throw new Error('Konten report tidak ditemukan.');
                    const opt = { margin: 0, filename: 'Service-Report.pdf', pagebreak: { mode: ['css', 'legacy'] }, image: { type: 'jpeg', quality: 0.95 }, html2canvas: { scale: 2, useCORS: true }, jsPDF: { unit: 'mm', format: 'letter', orientation: 'portrait' } };
                    const blob = await cw.html2pdf().set(opt).from(wrapper).toPdf().get('pdf').then(pdf => pdf.output('blob'));
                    const fd = new FormData(); fd.append('title','Service Report'); fd.append('pdf', blob, 'Service-Report.pdf'); fd.append('csrf', <?= json_encode($_SESSION['csrf'] ?? '') ?>);
                    const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/save_report.php', { method: 'POST', body: fd });
                    const data = await resp.json(); if (!data.success) throw new Error(data.message || 'Gagal menyimpan.');
                    document.getElementById('download-tab').click(); setTimeout(()=> window.location.reload(), 300);
                } catch (err) {
                    showMessage('Gagal submit report', 'Gagal submit report: ' + err.message);
                } finally {
                    try { if (cw && typeof cw.restoreAfterPDF === 'function') cw.restoreAfterPDF(); if (cw && cw.document) { const forced = cw.document.getElementById('force-pdf-style'); if (forced) forced.remove(); } } catch(e){}
                }
            });

            // Artha modal wiring
            const arthaCardBtns = document.querySelectorAll('#artha-report-card, .open-artha-report');
            const arthaModal = document.getElementById('artha-modal');
            const arthaFrame = document.getElementById('arthaFrame');
            function showArtha(){ if (arthaModal) { arthaModal.classList.remove('hidden'); arthaModal.classList.add('flex'); } }
            function hideArtha(){ if (arthaModal) { arthaModal.classList.add('hidden'); arthaModal.classList.remove('flex'); } }
            arthaCardBtns.forEach(el => el.addEventListener('click', (e)=>{ e.stopPropagation(); showArtha(); }));
            document.getElementById('arthaCloseBtn').addEventListener('click', ()=> hideArtha());
            document.getElementById('arthaCancel').addEventListener('click', ()=> hideArtha());

            // Ensure iframe automatically goes to preview mode when loaded
            if (arthaFrame) {
                arthaFrame.addEventListener('load', () => {
                    setTimeout(() => {
                        withArthaDoc(cw => {
                            // Don't auto-enable preview mode, let user control it
                            // if (typeof cw.setPreviewMode === 'function') {
                            //     cw.setPreviewMode(true);
                            // }
                            console.log('Artha iframe loaded and ready');
                        });
                    }, 500); // Small delay to ensure iframe is fully loaded
                });
            }

            // Forward uploads/clears to iframe document (Monthly PM Report)
            const arthaCustSigInput = document.getElementById('arthaCustSigInput');
            const arthaCompSigInput = document.getElementById('arthaCompSigInput');
            const arthaCustSigClear = document.getElementById('arthaCustSigClear');
            const arthaCompSigClear = document.getElementById('arthaCompSigClear');
            const arthaPreviewBtn = document.getElementById('arthaPreview');
            const arthaEditBtn = document.getElementById('arthaEdit');
            const arthaCustNameInput = document.getElementById('arthaCustNameInput');
            const arthaCompNameInput = document.getElementById('arthaCompNameInput');

            async function withArthaDoc(cb){ const cw = await waitForFrameDoc(arthaFrame); if (!cw) return; try { await cb(cw); } catch(e){ console.error('withArthaDoc error', e); } }
            if (arthaCustSigInput) arthaCustSigInput.addEventListener('change', () => withArthaDoc(cw => {
                const file = arthaCustSigInput.files && arthaCustSigInput.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        if (typeof cw.uploadSignatureData === 'function') {
                            cw.uploadSignatureData('customer', e.target.result);
                        }
                    };
                    reader.readAsDataURL(file);
                }
                arthaCustSigInput.value = '';
            }));
            if (arthaCompSigInput) arthaCompSigInput.addEventListener('change', () => withArthaDoc(cw => {
                const file = arthaCompSigInput.files && arthaCompSigInput.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        if (typeof cw.uploadSignatureData === 'function') {
                            cw.uploadSignatureData('company', e.target.result);
                        }
                    };
                    reader.readAsDataURL(file);
                }
                arthaCompSigInput.value = '';
            }));
            if (arthaCustSigClear) arthaCustSigClear.addEventListener('click', () => withArthaDoc(cw => { if (typeof cw.clearSignature === 'function') cw.clearSignature('customer'); }));
            if (arthaCompSigClear) arthaCompSigClear.addEventListener('click', () => withArthaDoc(cw => { if (typeof cw.clearSignature === 'function') cw.clearSignature('company'); }));
            
            // Add name input event listeners
            if (arthaCustNameInput) arthaCustNameInput.addEventListener('input', () => withArthaDoc(cw => {
                const nameInput = cw.document.getElementById('sign_name_customer');
                if (nameInput) {
                    nameInput.value = arthaCustNameInput.value;
                    if (typeof cw.updateNamePreview === 'function') {
                        cw.updateNamePreview('customer');
                    }
                }
            }));
            
            if (arthaCompNameInput) arthaCompNameInput.addEventListener('input', () => withArthaDoc(cw => {
                const nameInput = cw.document.getElementById('sign_name_company');
                if (nameInput) {
                    nameInput.value = arthaCompNameInput.value;
                    if (typeof cw.updateNamePreview === 'function') {
                        cw.updateNamePreview('company');
                    }
                }
            }));
            
            // Add Edit button functionality
            if (arthaEditBtn) arthaEditBtn.addEventListener('click', () => withArthaDoc(cw => {
                if (typeof cw.setPreviewMode === 'function') {
                    cw.setPreviewMode(false);
                }
            }));

            // Add Row: forward to iframe's addRow() function
            const arthaAddRowBtn = document.getElementById('arthaAddRow');
            if (arthaAddRowBtn) arthaAddRowBtn.addEventListener('click', () => withArthaDoc(cw => {
                if (typeof cw.addRow === 'function') cw.addRow();
            }));

            if (arthaPreviewBtn) arthaPreviewBtn.addEventListener('click', async ()=>{
                // First sync all data to iframe
                withArthaDoc(cw => {
                    // Always sync names (allow empty to be explicitly set) so preview shows consistent placeholders
                        try {
                        const custNameInput = cw.document.getElementById('sign_name_customer');
                        if (custNameInput && arthaCustNameInput) {
                            // Only overwrite iframe input when parent input has a non-empty value.
                            // This prevents clearing a name typed directly inside the iframe.
                            const v = (arthaCustNameInput.value || '').trim();
                            if (v !== '') custNameInput.value = v;
                        }
                        const compNameInput = cw.document.getElementById('sign_name_company');
                        if (compNameInput && arthaCompNameInput) {
                            const v2 = (arthaCompNameInput.value || '').trim();
                            if (v2 !== '') compNameInput.value = v2;
                        }
                        // Update name previews and ensure signature images are visible in the iframe before preview
                        if (typeof cw.updateNamePreview === 'function') { try { cw.updateNamePreview('customer'); cw.updateNamePreview('company'); } catch(_){} }
                        if (typeof cw.ensureSignatureImagesVisible === 'function') { try { cw.ensureSignatureImagesVisible(); } catch(_){} }
                        // Enable preview mode (hides inputs inside iframe and shows static preview)
                        if (typeof cw.setPreviewMode === 'function') cw.setPreviewMode(true);
                    } catch(e){ console.error('sync names to artha iframe failed', e); }
                });
                
                const iframe = arthaFrame;
                const maxWait = 5000; const interval = 200; let waited = 0;
                let cw = iframe.contentWindow;
                while((!cw || !cw.document) && waited < maxWait) { await new Promise(r=>setTimeout(r, interval)); waited += interval; cw = iframe.contentWindow; }
                if (!cw || !cw.document) { showMessage('Iframe belum siap','Iframe belum siap untuk preview.'); return; }

                // ensure wrapper exists
                waited = 0; let wrapper = null;
                while (waited < maxWait) {
                    try { wrapper = cw.document.querySelector('.a4-page') || cw.document.querySelector('.pdf-page') || cw.document.getElementById('serviceReport'); } catch(e){ wrapper = null; }
                    if (wrapper) break;
                    await new Promise(r=>setTimeout(r, interval)); waited += interval;
                }
                if (!wrapper) { showMessage('Konten tidak ditemukan','Konten report tidak ditemukan di iframe.'); return; }

                // ensure html2pdf available
                waited = 0; while (waited < maxWait && !(typeof cw.html2pdf === 'function')) { await new Promise(r=>setTimeout(r, interval)); waited += interval; }
                if (typeof cw.html2pdf !== 'function') { showMessage('Library belum siap', 'Library html2pdf belum siap di iframe.'); return; }

                try {
                    console.log('report.php: Starting PDF preview generation');
                    // Call prepareForExport without parameter since it works on global document
                    if (typeof cw.prepareForExport === 'function') {
                        console.log('report.php: Calling prepareForExport');
                        cw.prepareForExport();
                    }
                    
                    // Use createExportClone for consistent PDF generation
                    let cloneData = null;
                    if (typeof cw.createExportClone === 'function') {
                        console.log('report.php: Calling createExportClone');
                        cloneData = cw.createExportClone(wrapper);
                    }
                    
                    const targetElement = cloneData ? cloneData.clone : wrapper;
                    
                    // Use same options as iframe for consistency
                    const opt = {
                        margin: 0,
                        filename: 'Monthly-PM-Report-AC-Split.pdf',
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
                            format: 'a4', 
                            orientation: 'portrait' 
                        },
                        pagebreak: { mode: ['css', 'legacy'] }
                    };
                    const dataUrl = await cw.html2pdf().set(opt).from(targetElement).toPdf().get('pdf').then(pdf => pdf.output('datauristring'));
                    const modal = document.getElementById('pdfInspectModal');
                    const frame = document.getElementById('pdfInspectFrame');
                    frame.src = dataUrl;
                    showModal(modal);
                    
                    // Clean up clone if created
                    if (cloneData && cloneData.off && cloneData.off.parentNode) {
                        try { cloneData.off.parentNode.removeChild(cloneData.off); } catch(_){}
                    }
                } catch(e){ showMessage('Preview gagal', 'Preview gagal: ' + e.message); } finally { try{ if (cw && typeof cw.restoreAfterExport === 'function') cw.restoreAfterExport(); } catch(_){} }
            });

            // Submit: render PDF in iframe and upload to server (same pattern as commissioning)
            document.getElementById('arthaSubmit').addEventListener('click', async ()=>{
                // Wait for iframe window & DOM to be ready (helps when users click quickly)
                const maxWait = 5000; const interval = 200;
                let waited = 0;
                let cw = arthaFrame.contentWindow;
                while((!cw || !cw.document) && waited < maxWait) {
                    await new Promise(r => setTimeout(r, interval));
                    waited += interval;
                    cw = arthaFrame.contentWindow;
                }
                if (!cw || !cw.document) { showMessage('Iframe belum siap', 'Iframe belum siap. Coba lagi sebentar.'); return; }

                // Sync all data and enable preview mode before generating PDF
                withArthaDoc(cw => {
                    try {
                        // Always copy names into iframe inputs (explicit empty string allowed)
                        const custNameInput = cw.document.getElementById('sign_name_customer');
                        if (custNameInput && arthaCustNameInput) custNameInput.value = arthaCustNameInput.value || '';
                        const compNameInput = cw.document.getElementById('sign_name_company');
                        if (compNameInput && arthaCompNameInput) compNameInput.value = arthaCompNameInput.value || '';
                        // Ensure preview text and signature images are applied before preparing export
                        if (typeof cw.updateNamePreview === 'function') { try { cw.updateNamePreview('customer'); cw.updateNamePreview('company'); } catch(_){} }
                        if (typeof cw.ensureSignatureImagesVisible === 'function') { try { cw.ensureSignatureImagesVisible(); } catch(_){} }
                        if (typeof cw.setPreviewMode === 'function') cw.setPreviewMode(true);
                    } catch(e){ console.error('sync names before submit failed', e); }
                });

                // Ensure the report wrapper exists
                waited = 0; let wrapper = null;
                while (waited < maxWait) {
                    try { wrapper = cw.document.querySelector('.a4-page') || cw.document.getElementById('serviceReport'); } catch(e) { wrapper = null; }
                    if (wrapper) break;
                    await new Promise(r => setTimeout(r, interval)); waited += interval;
                }
                    if (!wrapper) { showMessage('Konten tidak ditemukan', 'Konten report tidak ditemukan di iframe. Pastikan halaman ter-load.'); return; }

                // Ensure html2pdf is available in iframe
                waited = 0; while (waited < maxWait && !(typeof cw.html2pdf === 'function')) { await new Promise(r=>setTimeout(r, interval)); waited += interval; }
                if (typeof cw.html2pdf !== 'function') { showMessage('Library belum siap', 'Library html2pdf belum siap di iframe. Coba reload halaman.'); return; }

                try {
                    if (typeof cw.prepareForExport === 'function') cw.prepareForExport(wrapper);
                    
                    // Use createExportClone for consistent PDF generation
                    let cloneData = null;
                    if (typeof cw.createExportClone === 'function') {
                        cloneData = cw.createExportClone(wrapper);
                    }
                    
                    const targetElement = cloneData ? cloneData.clone : wrapper;
                    
                    const opt = { margin:0, filename: 'Monthly-PM-Report-AC-Split.pdf', pagebreak:{ mode:['css'] }, image:{ type:'jpeg', quality:0.95 }, html2canvas:{ scale:1.3, useCORS:true }, jsPDF:{ unit:'mm', format:'a4', orientation:'portrait' } };
                    const blob = await cw.html2pdf().set(opt).from(targetElement).toPdf().get('pdf').then(pdf => pdf.output('blob'));
                    const fd = new FormData(); fd.append('title','Monthly PM Report - AC Split'); fd.append('pdf', blob, 'Monthly-PM-Report-AC-Split.pdf'); fd.append('csrf', <?= json_encode($_SESSION['csrf'] ?? '') ?>);
                    const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/save_report.php', { method:'POST', body: fd });
                    let data;
                    try { data = await resp.json(); } catch(e) { throw new Error('Server response bukan JSON (status ' + resp.status + ')'); }
                    if (!data.success) throw new Error(data.message || 'Gagal menyimpan.');
                    document.getElementById('download-tab').click(); setTimeout(()=> window.location.reload(), 300);
                    
                    // Clean up clone if created
                    if (cloneData && cloneData.off && cloneData.off.parentNode) {
                        try { cloneData.off.parentNode.removeChild(cloneData.off); } catch(_){}
                    }
                } catch(err){ 
                    showMessage('Gagal submit report', 'Gagal submit report: ' + err.message); 
                } finally { 
                    // Restore form mode after PDF generation
                    try{ 
                        if (cw && typeof cw.setPreviewMode === 'function') {
                            cw.setPreviewMode(false);
                        }
                        if (cw && typeof cw.restoreAfterExport === 'function') {
                            cw.restoreAfterExport();
                        }
                    } catch(_){} 
                }
            });

            // Modal tools wiring: signatures and photos
            const custSigInput = document.getElementById('custSigInput');
            const techSigInput = document.getElementById('techSigInput');
            const beforePhotosInput = document.getElementById('beforePhotosInput');
            const afterPhotosInput = document.getElementById('afterPhotosInput');
            const custSigClear = document.getElementById('custSigClear');
            const techSigClear = document.getElementById('techSigClear');
            const previewBtn = document.getElementById('templatePreview');

            async function withDoc(cb){ const cw = await waitForFrameDoc(templateFrame); if (!cw) return; try { await cb(cw); } catch(e){ console.error('withDoc error', e); } }

            custSigInput.addEventListener('change', () => withDoc(cw => {
                const upload = cw.document.getElementById('customerSignatureUpload');
                if (!upload) return;
                // Transfer file via DataTransfer for compatibility
                const dt = new DataTransfer();
                Array.from(custSigInput.files||[]).forEach(f=>dt.items.add(f));
                upload.files = dt.files;
                upload.dispatchEvent(new cw.Event('change', { bubbles: true }));
                custSigInput.value = '';
            }));
            techSigInput.addEventListener('change', () => withDoc(cw => {
                const upload = cw.document.getElementById('technicianSignatureUpload');
                if (!upload) return;
                const dt = new DataTransfer();
                Array.from(techSigInput.files||[]).forEach(f=>dt.items.add(f));
                upload.files = dt.files;
                upload.dispatchEvent(new cw.Event('change', { bubbles: true }));
                techSigInput.value = '';
            }));
            beforePhotosInput.addEventListener('change', () => withDoc(cw => {
                const upload = cw.document.getElementById('beforePhotosUpload');
                if (!upload) return;
                const dt = new DataTransfer();
                Array.from(beforePhotosInput.files||[]).forEach(f=>dt.items.add(f));
                upload.files = dt.files;
                upload.dispatchEvent(new cw.Event('change', { bubbles: true }));
                beforePhotosInput.value = '';
            }));
            afterPhotosInput.addEventListener('change', () => withDoc(cw => {
                const upload = cw.document.getElementById('afterPhotosUpload');
                if (!upload) return;
                const dt = new DataTransfer();
                Array.from(afterPhotosInput.files||[]).forEach(f=>dt.items.add(f));
                upload.files = dt.files;
                upload.dispatchEvent(new cw.Event('change', { bubbles: true }));
                afterPhotosInput.value = '';
            }));
            custSigClear.addEventListener('click', ()=> withDoc(cw => {
                const btn = cw.document.getElementById('clearSignatureCustomer');
                if (btn) btn.click();
            }));
            techSigClear.addEventListener('click', ()=> withDoc(cw => {
                const btn = cw.document.getElementById('clearSignatureTechnician');
                if (btn) btn.click();
            }));

            // External Preview uses the template’s html2pdf to render a quick preview in a new overlay
            previewBtn.addEventListener('click', async () => {
                const iframe = templateFrame;
                const maxWait = 5000; const interval = 200; let waited = 0;
                let cw = iframe.contentWindow;
                while((!cw || !cw.document) && waited < maxWait) { await new Promise(r=>setTimeout(r, interval)); waited += interval; cw = iframe.contentWindow; }
                if (!cw || !cw.document) { showMessage('Iframe belum siap', 'Iframe template belum siap untuk preview. Coba lagi sebentar.'); return; }

                // ensure wrapper exists
                waited = 0; let wrapper = null;
                while (waited < maxWait) {
                    try { wrapper = cw.document.getElementById('reportWrapper') || cw.document.getElementById('serviceReport'); } catch(e){ wrapper = null; }
                    if (wrapper) break;
                    await new Promise(r=>setTimeout(r, interval)); waited += interval;
                }
                if (!wrapper) { showMessage('Konten tidak ditemukan', 'Konten report tidak ditemukan di iframe.'); return; }

                // ensure html2pdf available
                waited = 0; while (waited < maxWait && !(typeof cw.html2pdf === 'function')) { await new Promise(r=>setTimeout(r, interval)); waited += interval; }
                if (typeof cw.html2pdf !== 'function') { showMessage('Library belum siap', 'Library html2pdf belum siap di iframe.'); return; }

                try {
                    if (typeof cw.prepareForPDF === 'function') cw.prepareForPDF();
                    // Match submit options so CSS page breaks are honored (prevents a blank first page)
                    const opt = { margin: 0, pagebreak: { mode: ['css','legacy'] }, image: { type: 'jpeg', quality: 0.95 }, html2canvas: { scale: 2, useCORS: true }, jsPDF: { unit: 'mm', format: 'letter', orientation: 'portrait' } };
                    const dataUrl = await cw.html2pdf().set(opt).from(wrapper).toPdf().get('pdf').then(pdf => pdf.output('datauristring'));
                    // Reuse existing pdfInspectModal for preview
                    const modal = document.getElementById('pdfInspectModal');
                    const frame = document.getElementById('pdfInspectFrame');
                    frame.src = dataUrl;
                    showModal(modal);
                } catch(e) {
                    showMessage('Preview gagal', 'Preview gagal: ' + e.message);
                } finally {
                    try { if (cw && typeof cw.restoreAfterPDF === 'function') cw.restoreAfterPDF(); } catch(_) {}
                }
            });

            // Admin: delete report (move to recycle bin)
            document.querySelectorAll('.delete-report').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const confirmed = await showConfirm('Hapus Report', 'Pindahkan report ini ke recycle bin?', { confirmText: 'Hapus', cancelText: 'Batal' });
                    if (!confirmed) return;
                    const id = btn.dataset.id;
                    try {
                        const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/delete_report.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': <?= json_encode($_SESSION['csrf'] ?? '') ?> }, body: JSON.stringify({ id }) });
                        const data = await resp.json();
                        if (!data.success) throw new Error(data.message || 'Gagal menghapus');
                        // Remove card from UI
                        const card = document.querySelector(`.download-card[data-id="${id}"]`);
                        if (card) card.remove();
                        // Redirect to recycle tab if provided
                        if (data.redirect_url) {
                            window.location.href = data.redirect_url;
                        } else {
                            showMessage('Berhasil', 'Report berhasil dihapus ke recycle bin');
                        }
                    } catch (e) {
                        showMessage('Gagal menghapus', 'Gagal menghapus: ' + e.message);
                    }
                });
            });

            // Admin: restore report from recycle bin
            document.querySelectorAll('.restore-report').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const confirmed = await showConfirm('Restore Report', 'Kembalikan report ini ke daftar download?', { confirmText: 'Restore', cancelText: 'Batal' });
                    if (!confirmed) return;
                    const id = btn.dataset.id;
                    try {
                        const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/restore_report.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': <?= json_encode($_SESSION['csrf'] ?? '') ?> }, body: JSON.stringify({ id }) });
                        const data = await resp.json();
                        if (!data.success) throw new Error(data.message || 'Gagal restore');
                        // Remove card from UI and reload to refresh download tab
                        const card = document.querySelector(`[data-id="${id}"]`);
                        if (card) card.remove();
                        showMessage('Berhasil', 'Report berhasil direstore');
                        // Reload page to refresh download tab
                        setTimeout(() => window.location.reload(), 1000);
                    } catch (e) {
                        showMessage('Gagal restore', 'Gagal restore: ' + e.message);
                    }
                });
            });

            // Admin: permanent delete report from recycle bin
            document.querySelectorAll('.permanent-delete-report').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const confirmed = await showConfirm('Hapus Permanen', 'Hapus report ini secara permanen? Tindakan ini tidak dapat dibatalkan.', { confirmText: 'Hapus', cancelText: 'Batal' });
                    if (!confirmed) return;
                    const id = btn.dataset.id;
                    try {
                        const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/permanent_delete_report.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': <?= json_encode($_SESSION['csrf'] ?? '') ?> }, body: JSON.stringify({ id }) });
                        const data = await resp.json();
                        if (!data.success) throw new Error(data.message || 'Gagal menghapus permanen');
                        // Remove card from UI
                        const card = document.querySelector(`[data-id="${id}"]`);
                        if (card) card.remove();
                        showMessage('Berhasil', 'Report berhasil dihapus permanen');
                        // Reload page to refresh recycle tab
                        setTimeout(() => window.location.reload(), 1000);
                    } catch (e) {
                        showMessage('Gagal menghapus permanen', 'Gagal menghapus permanen: ' + e.message);
                    }
                });
            });

            // Admin: add section
            const addSectionBtn2 = document.getElementById('create-section-btn');
            if (addSectionBtn2) {
                addSectionBtn2.addEventListener('click', async () => {
                    const name = prompt('Nama Section baru');
                    if (!name) return;
                    try {
                        const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/update_sections.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'add', name }) });
                        const data = await resp.json();
                        if (!data.success) throw new Error(data.message || 'Gagal menambah section');
                        // Reload to reflect
                        window.location.reload();
                    } catch (e) {
                        showMessage('Gagal menambah section', 'Gagal menambah section: ' + e.message);
                    }
                });
            }

            // Message modal helpers (replace alert)
            function showMessage(title, body) {
                const modal = document.getElementById('messageModal');
                const t = document.getElementById('messageModalTitle');
                const b = document.getElementById('messageModalBody');
                if (t) t.textContent = title || 'Pesan';
                if (b) b.textContent = body || '';
                if (modal) { modal.classList.remove('hidden'); modal.classList.add('flex'); }
            }
            function hideMessage() { const modal = document.getElementById('messageModal'); if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); } }
            const msgClose = document.getElementById('messageModalClose'); if (msgClose) msgClose.addEventListener('click', hideMessage);
            const msgOk = document.getElementById('messageModalOk'); if (msgOk) msgOk.addEventListener('click', hideMessage);

            // Confirmation modal helper
            const confirmModal = document.getElementById('confirmModal');
            const confirmTitle = document.getElementById('confirmModalTitle');
            const confirmBody = document.getElementById('confirmModalBody');
            const confirmOk = document.getElementById('confirmModalOk');
            const confirmCancel = document.getElementById('confirmModalCancel');
            const confirmClose = document.getElementById('confirmModalClose');
            function showConfirm(title, body, opts) {
                return new Promise(resolve => {
                    const options = opts || {};
                    let settled = false;
                    if (confirmTitle) confirmTitle.textContent = title || 'Konfirmasi';
                    if (confirmBody) confirmBody.textContent = body || '';
                    if (confirmOk) confirmOk.textContent = options.confirmText || 'Ya';
                    if (confirmCancel) confirmCancel.textContent = options.cancelText || 'Batal';
                    function cleanup(result) {
                        if (settled) return;
                        settled = true;
                        if (confirmOk) confirmOk.removeEventListener('click', onOk);
                        if (confirmCancel) confirmCancel.removeEventListener('click', onCancel);
                        if (confirmClose) confirmClose.removeEventListener('click', onCancel);
                        if (confirmModal) confirmModal.removeEventListener('click', onOutside);
                        hideModal(confirmModal);
                        resolve(result);
                    }
                    function onOk() { cleanup(true); }
                    function onCancel() { cleanup(false); }
                    function onOutside(evt) { if (evt.target === confirmModal) cleanup(false); }
                    if (confirmOk) confirmOk.addEventListener('click', onOk, { once: true });
                    if (confirmCancel) confirmCancel.addEventListener('click', onCancel, { once: true });
                    if (confirmClose) confirmClose.addEventListener('click', onCancel, { once: true });
                    if (confirmModal) confirmModal.addEventListener('click', onOutside);
                    showModal(confirmModal);
                });
            }

            // Admin: edit / delete section handlers
            document.querySelectorAll('.section-edit').forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    e.stopPropagation();
                    const oldName = btn.dataset.name;
                    const newName = prompt('Ubah nama section:', oldName);
                    if (!newName || newName.trim() === '') return;
                    try {
                        const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/update_sections.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'rename', name: oldName, new_name: newName }) });
                        const data = await resp.json();
                        if (!data.success) throw new Error(data.message || 'Gagal merename section');
                        window.location.reload();
                    } catch (err) { showMessage('Gagal merename section', 'Gagal merename section: ' + err.message); }
                });
            });
            document.querySelectorAll('.section-delete').forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    e.stopPropagation();
                    const name = btn.dataset.name;
                    const confirmed = await showConfirm('Hapus Section', `Hapus section "${name}"? Semua form di section ini akan hilang dari tampilan.`, { confirmText: 'Hapus', cancelText: 'Batal' });
                    if (!confirmed) return;
                    try {
                        const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/update_sections.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'delete', name }) });
                        const data = await resp.json();
                        if (!data.success) throw new Error(data.message || 'Gagal menghapus section');
                        window.location.reload();
                    } catch (err) { showMessage('Gagal menghapus section', 'Gagal menghapus section: ' + err.message); }
                });
            });

            document.addEventListener('click', async (e) => {
                // Service Report now uses direct <a href> link - no need for event listener
                // Skip service-report-card to allow default link behavior
                
                // Inspect / preview saved PDF
                const inspectBtn = e.target.closest('.inspect-btn');
                if (inspectBtn) {
                    e.preventDefault(); e.stopPropagation();
                    const url = inspectBtn.dataset.url;
                    const modal = document.getElementById('pdfInspectModal');
                    const frame = document.getElementById('pdfInspectFrame');
                    frame.src = url;
                    showModal(modal);
                    return;
                }

                // Delete saved report (admin)
                const delBtn = e.target.closest('.delete-report');
                if (delBtn) {
                    e.preventDefault(); e.stopPropagation();
                    const confirmed = await showConfirm('Hapus Report', 'Pindahkan report ini ke recycle bin?', { confirmText: 'Hapus', cancelText: 'Batal' });
                    if (!confirmed) return;
                    const id = delBtn.dataset.id;
                    try {
                        const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/delete_report.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': <?= json_encode($_SESSION['csrf'] ?? '') ?> }, body: JSON.stringify({ id }) });
                        const data = await resp.json(); if (!data.success) throw new Error(data.message || 'Gagal menghapus');
                        const card = document.querySelector(`.download-card[data-id="${id}"]`);
                        if (card) card.remove();
                    } catch (err) {
                        showMessage('Gagal menghapus', 'Gagal menghapus: ' + err.message);
                    }
                    return;
                }

                const permDel = e.target.closest('.permanent-delete-report');
                if (permDel) {
                    e.preventDefault(); e.stopPropagation();
                    const confirmed = await showConfirm('Hapus Permanen', 'Hapus report ini secara permanen? Tindakan ini tidak dapat dibatalkan.', { confirmText: 'Hapus', cancelText: 'Batal' });
                    if (!confirmed) return;
                    const id = permDel.dataset.id;
                    try {
                        const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/permanent_delete_report.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': <?= json_encode($_SESSION['csrf'] ?? '') ?> }, body: JSON.stringify({ id }) });
                        const data = await resp.json(); if (!data.success) throw new Error(data.message || 'Gagal menghapus permanen');
                        const card = document.querySelector(`[data-id="${id}"]`);
                        if (card) card.remove();
                        showMessage('Berhasil', 'Report berhasil dihapus permanen');
                        setTimeout(() => window.location.reload(), 1000);
                    } catch (err) {
                        showMessage('Gagal menghapus permanen', 'Gagal menghapus permanen: ' + err.message);
                    }
                    return;
                }

                // Section edit / delete delegation for dynamic elements
                const secEdit = e.target.closest('.section-edit');
                if (secEdit) {
                    e.preventDefault(); e.stopPropagation();
                    const oldName = secEdit.dataset.name;
                    const newName = prompt('Ubah nama section:', oldName);
                    if (!newName || newName.trim() === '') return;
                    try {
                        const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/update_sections.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'rename', name: oldName, new_name: newName }) });
                        const data = await resp.json();
                        if (!data.success) throw new Error(data.message || 'Gagal merename section');
                        window.location.reload();
                    } catch (err) { showMessage('Gagal merename section', 'Gagal merename section: ' + err.message); }
                    return;
                }

                const secDel = e.target.closest('.section-delete');
                if (secDel) {
                    e.preventDefault(); e.stopPropagation();
                    const name = secDel.dataset.name;
                    const confirmed = await showConfirm('Hapus Section', `Hapus section "${name}"? Semua form di section ini akan hilang dari tampilan.`, { confirmText: 'Hapus', cancelText: 'Batal' });
                    if (!confirmed) return;
                    try {
                        const resp = await fetch('/Artha-Solusi-Aditama-web/src/action/update_sections.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'delete', name }) });
                        const data = await resp.json(); if (!data.success) throw new Error(data.message || 'Gagal menghapus section'); window.location.reload();
                    } catch (err) { showMessage('Gagal menghapus section', 'Gagal menghapus section: ' + err.message); }
                    return;
                }
            });
        }

        // Run init immediately if DOM already ready, otherwise attach listener
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initReports);
        } else {
            initReports();
        }
    </script>
</body>