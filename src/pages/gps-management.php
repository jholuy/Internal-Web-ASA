<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrator') {
    echo '<div class="p-6 bg-red-50 border border-red-200 rounded-lg">';
    echo '<p class="text-red-700">Access denied. Admin only.</p>';
    echo '</div>';
    exit;
}

$today = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="id" class="<?= ($_SESSION['theme'] ?? 'light') === 'dark' ? 'dark' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-mode" content="<?= htmlspecialchars($_SESSION['theme'] ?? 'light') ?>" />
    <title>GPS Tracking Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
    </script>
</head>

<body class="bg-gray-50 dark:bg-slate-900">
<div class="gps-management-container max-w-full overflow-x-hidden">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-800 dark:text-white flex items-center gap-3">
                    <i class="fas fa-map-marked-alt text-blue-500"></i>
                    GPS Tracking Management
                </h1>
                <p class="text-gray-600 dark:text-gray-400 mt-2">Real-time monitoring lokasi staff selama jam kerja</p>
            </div>
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="bg-white dark:bg-slate-800 rounded-lg shadow-sm mb-6">
        <div class="flex border-b border-gray-200 dark:border-slate-700 overflow-x-auto">
            <button class="gps-tab-button active" data-tab="tracking-staff">
                <i class="fas fa-route mr-2"></i> Tracking Staff
            </button>
            <button class="gps-tab-button" data-tab="tracking-settings">
                <i class="fas fa-cog mr-2"></i> Tracking Settings
            </button>
        </div>
    </div>

    <!-- Tab Content: Tracking Staff -->
    <div id="tracking-staff" class="gps-tab-content active">
        <div class="space-y-6">
            <!-- Live Map -->
            <section class="bg-white dark:bg-slate-800 rounded-lg shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Peta Real-Time</h2>
                    <div class="flex gap-2">
                        <button id="refresh-map" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 text-sm transition">
                            <i class="fas fa-sync-alt mr-1"></i> Refresh
                        </button>
                        <button id="center-map" class="px-4 py-2 bg-gray-200 dark:bg-slate-600 text-gray-800 dark:text-white rounded-lg hover:bg-gray-300 dark:hover:bg-slate-500 text-sm transition">
                            <i class="fas fa-crosshairs mr-1"></i> Center
                        </button>
                    </div>
                </div>
                
                <div id="map" class="rounded-lg shadow-inner relative" style="height: 500px; width: 100%; max-width: 100%; z-index: 1;"></div>
            </section>

            <!-- Summary Cards -->
            <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                    <div class="text-sm text-gray-600 dark:text-gray-400">Staff Terlacak</div>
                    <div id="tracked-count" class="text-2xl font-bold text-green-600 dark:text-green-400">0</div>
                </div>
                <div class="p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-800">
                    <div class="text-sm text-gray-600 dark:text-gray-400">Tidak Terlacak</div>
                    <div id="untracked-count" class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">0</div>
                </div>
                <div class="p-4 bg-red-50 dark:bg-red-900/20 rounded-lg border border-red-200 dark:border-red-800">
                    <div class="text-sm text-gray-600 dark:text-gray-400">Keluar Radius</div>
                    <div id="alert-count" class="text-2xl font-bold text-red-600 dark:text-red-400">0</div>
                </div>
            </section>

            <!-- Staff List -->
            <section class="bg-white dark:bg-slate-800 rounded-lg shadow-sm p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Daftar Staff (Live Tracking)</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Klik card staff untuk fokus ke posisi terakhir mereka di peta.</p>
                    </div>
                    <div class="w-full md:w-72">
                        <input type="text" id="search-staff" placeholder="🔍 Cari nama staff..." 
                               class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                
                <div id="staff-list-container" class="space-y-4">
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-spinner fa-spin text-3xl mb-3"></i>
                        <p>Loading data staff...</p>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- Tab Content: Tracking Settings -->
    <div id="tracking-settings" class="gps-tab-content">
        <div class="space-y-6">
            <!-- Tracking Settings -->
            <section class="bg-white dark:bg-slate-800 rounded-lg shadow-sm p-6">
                <h2 class="text-xl font-semibold mb-4 text-gray-900 dark:text-white">Pengaturan Sistem Tracking</h2>
                
                <form id="settings-form" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">Interval Tracking (detik)</label>
                        <input type="number" name="tracking_interval_seconds" class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white" value="300" min="60" max="900">
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            <i class="fas fa-info-circle"></i> Rekomendasi: 300 detik (5 menit)
                        </p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">Mode Tracking</label>
                        <select name="tracking_mode" class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white">
                            <option value="balanced">Balanced (Rekomendasi)</option>
                            <option value="high_accuracy">High Accuracy (Baterai Tinggi)</option>
                            <option value="battery_saving">Battery Saving</option>
                        </select>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">Jam Mulai Break</label>
                            <input type="time" name="break_start_time" class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white" value="12:00">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">Jam Selesai Break</label>
                            <input type="time" name="break_end_time" class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white" value="13:00">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">Minimal Akurasi GPS (meter)</label>
                        <input type="number" name="min_accuracy_meters" class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white" value="50" min="10" max="200">
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            <i class="fas fa-info-circle"></i> Lokasi dengan akurasi di atas nilai ini akan ditolak
                        </p>
                    </div>
                    
                    <div>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="geofencing_enabled" class="w-4 h-4" checked>
                            <span class="text-sm font-medium text-gray-900 dark:text-gray-200">Aktifkan Geofencing</span>
                        </label>
                    </div>
                    
                    <button type="submit" class="px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                        <i class="fas fa-save mr-1"></i> Simpan Pengaturan
                    </button>
                </form>
            </section>

            <!-- Geofence Management -->
            <section class="bg-white dark:bg-slate-800 rounded-lg shadow-sm p-4 md:p-6">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
                    <div class="flex-1 geofence-header">
                        <h2 class="text-lg md:text-xl font-semibold text-gray-900 dark:text-white">Kelola Lokasi Absensi</h2>
                        <p class="text-xs md:text-sm text-gray-600 dark:text-gray-400 mt-1">
                            <i class="fas fa-info-circle"></i> Tambahkan lokasi kantor atau project. Staff bisa absen dari lokasi manapun yang aktif.
                        </p>
                    </div>
                    <button id="add-geofence" class="w-full sm:w-auto px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 text-sm transition whitespace-nowrap flex-shrink-0">
                        <i class="fas fa-plus mr-1"></i> Tambah Lokasi
                    </button>
                </div>
                
                <div id="geofence-list" class="space-y-3 md:space-y-4">
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-spinner fa-spin text-3xl mb-3"></i>
                        <p>Loading lokasi...</p>
                    </div>
                </div>
            </section>

            <!-- Tracking Reports -->
            <section class="bg-white dark:bg-slate-800 rounded-lg shadow-sm p-6">
                <h2 class="text-xl font-semibold mb-4 text-gray-900 dark:text-white">Laporan Tracking</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">Tanggal Mulai</label>
                        <input type="date" id="report-start-date" class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white" value="<?= $today ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">Tanggal Akhir</label>
                        <input type="date" id="report-end-date" class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white" value="<?= $today ?>">
                    </div>
                </div>
                
                <div class="flex gap-2 mb-6">
                    <button id="generate-report" class="px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                        <i class="fas fa-chart-line mr-1"></i> Generate Laporan
                    </button>
                    <button id="export-excel" class="px-6 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition">
                        <i class="fas fa-file-excel mr-1"></i> Export Excel
                    </button>
                </div>
                
                <div id="report-container">
                    <p class="text-center text-gray-500 py-8">Pilih tanggal dan klik "Generate Laporan" untuk melihat rekap 1 bulan.</p>
                </div>
            </section>
        </div>
    </div>

    <!-- Modal: Add/Edit Geofence -->
    <div id="geofence-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50" style="display: none;">
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-xl p-6 w-full max-w-2xl mx-4">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white" id="modal-title">Tambah Lokasi Baru</h3>
                <button onclick="closeGeofenceModal()" class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            
            <form id="geofence-form" class="space-y-4">
                <input type="hidden" id="zone-id" name="zone_id">
                
                <div>
                    <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">
                        <i class="fas fa-tag"></i> Nama Lokasi <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="zone-name" name="name" placeholder="Contoh: Kantor Pusat, Project A, Site B" required
                           class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">
                            <i class="fas fa-map-pin"></i> Latitude <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.000001" id="zone-lat" name="latitude" placeholder="-6.200000" required
                               class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">
                            <i class="fas fa-map-pin"></i> Longitude <span class="text-red-500">*</span>
                        </label>
                        <input type="number" step="0.000001" id="zone-lng" name="longitude" placeholder="106.816666" required
                               class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-2 text-gray-900 dark:text-gray-200">
                        <i class="fas fa-circle-notch"></i> Radius (meter) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="zone-radius" name="radius" placeholder="500" min="50" max="5000" required
                           class="w-full px-4 py-2 border border-gray-300 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        <i class="fas fa-info-circle"></i> Min: 50m, Max: 5000m (5km). Staff bisa absen jika dalam radius ini.
                    </p>
                </div>
                
                <div class="flex gap-2">
                    <button type="button" onclick="useCurrentLocation()" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition">
                        <i class="fas fa-crosshairs mr-1"></i> Gunakan Lokasi Saat Ini
                    </button>
                    <button type="button" onclick="pickFromMap()" class="px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition">
                        <i class="fas fa-map-marked-alt mr-1"></i> Pilih dari Peta
                    </button>
                </div>
                
                <!-- Mini Map Preview -->
                <div id="mini-map" class="rounded-lg border border-gray-300 dark:border-slate-600" style="height: 250px; display: none;"></div>
                
                <div class="flex gap-2 pt-4 border-t border-gray-200 dark:border-slate-700">
                    <button type="submit" class="flex-1 px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                        <i class="fas fa-save mr-1"></i> <span id="submit-text">Simpan Lokasi</span>
                    </button>
                    <button type="button" onclick="closeGeofenceModal()" class="px-6 py-2 bg-gray-300 dark:bg-slate-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-400 dark:hover:bg-slate-500 transition">
                        <i class="fas fa-times mr-1"></i> Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
<style>
.gps-tab-button {
    cursor: pointer;
    padding: 0.75rem 1.5rem;
    border-bottom: 2px solid transparent;
    transition: all 0.3s;
    white-space: nowrap;
    color: #6b7280;
}
.dark .gps-tab-button {
    color: #9ca3af;
}
.gps-tab-button.active {
    border-bottom-color: #3b82f6;
    color: #3b82f6;
    font-weight: 600;
}
.gps-tab-button:hover {
    background-color: rgba(59, 130, 246, 0.05);
}
.dark .gps-tab-button:hover {
    background-color: rgba(59, 130, 246, 0.15);
}
.gps-tab-content {
    display: none;
}
.gps-tab-content.active {
    display: block;
    animation: fadeIn 0.3s ease-in;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
.staff-card {
    transition: all 0.3s ease;
}
.staff-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.dark .staff-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}
#map {
    border: 1px solid #e5e7eb;
    position: relative;
    z-index: 1;
}
.dark #map {
    border: 1px solid #475569;
}

/* Ensure Leaflet controls don't overlap sidebar */
.leaflet-control-container {
    position: relative;
    z-index: 10;
}

/* GPS Management responsive fixes */
.gps-management-container {
    position: relative;
    z-index: 1;
}

@media (max-width: 768px) {
    #map {
        height: 400px !important;
        max-width: 100%;
        overflow: hidden;
    }
    
    /* Ensure map doesn't overflow on mobile */
    .gps-management-container {
        max-width: 100vw;
        overflow-x: hidden;
    }
    
    /* Reduce map controls size on mobile */
    .leaflet-control-zoom a,
    .leaflet-control-layers-toggle {
        width: 26px !important;
        height: 26px !important;
        line-height: 26px !important;
    }
}

.geofence-header {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    text-align: left;
    width: 100%;
}

.geofence-header h2,
.geofence-header p {
    text-align: left;
    width: 100%;
}

/* ===== GEOFENCE SECTION RESPONSIVE FIX ===== */
#geofence-list > div {
    overflow: hidden;
}

/* Mobile: Stack geofence card elements vertically */
@media (max-width: 640px) {
    #geofence-list > div {
        padding: 1rem !important;
    }
    
    #geofence-list > div > div {
        flex-direction: column !important;
        gap: 1rem;
    }
    
    /* Action buttons section on mobile */
    #geofence-list > div > div > .flex.items-center.gap-2.ml-4 {
        margin-left: 0 !important;
        flex-direction: row;
        justify-content: space-between;
        width: 100%;
        flex-wrap: wrap;
    }
    
    /* Ensure toggle and buttons don't overflow */
    #geofence-list > div > div > .flex.items-center.gap-2.ml-4 button {
        padding: 0.5rem !important;
        font-size: 0.875rem;
    }
    
    /* Title section full width */
    #geofence-list > div > div > .flex-1 {
        width: 100%;
    }
}

/* Extra small mobile */
@media (max-width: 480px) {
    #geofence-list > div h3 {
        font-size: 1rem !important;
    }
    
    #geofence-list > div .space-y-1 {
        font-size: 0.8125rem !important;
    }
    
    /* Stack action buttons vertically if needed */
    #geofence-list > div > div > .flex.items-center.gap-2.ml-4 {
        gap: 0.5rem !important;
    }
}

/* Modal responsive fix */
@media (max-width: 640px) {
    #geofence-modal > div {
        margin: 1rem;
        max-width: calc(100vw - 2rem);
        padding: 1.25rem !important;
    }
    
    #geofence-modal .grid.grid-cols-2 {
        grid-template-columns: 1fr !important;
    }
    
    #geofence-modal .flex.gap-2 {
        flex-direction: column;
        gap: 0.75rem !important;
    }
    
    #geofence-modal .flex.gap-2 button {
        width: 100%;
    }
    
    /* Keep "Gunakan Lokasi" buttons side by side */
    #geofence-form > div > .flex.gap-2:not(.pt-4) {
        flex-direction: row !important;
    }
    
    #geofence-form > div > .flex.gap-2:not(.pt-4) button {
        flex: 1;
        font-size: 0.8125rem;
        padding: 0.625rem 0.5rem !important;
    }
}
</style>

<script type="text/javascript">
(function() {
    'use strict';
    
function hasValidCheckout(checkOutTime) {
    return Boolean(checkOutTime && checkOutTime !== '0000-00-00 00:00:00');
}

function formatTimeHM(value) {
    if (!value) return '-';
    const raw = String(value);
    if (raw.includes('T')) {
        const date = new Date(raw);
        if (!Number.isNaN(date.getTime())) {
            return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        }
    }
    return raw.length >= 16 ? raw.substring(11, 16) : raw;
}

function formatDateTime(value) {
    if (!value) return '-';
    const raw = String(value);
    if (raw.includes('T')) {
        const date = new Date(raw);
        if (!Number.isNaN(date.getTime())) {
            return date.toLocaleString('id-ID', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: 'short' });
        }
    }
    if (raw.length >= 16) {
        const time = raw.substring(11, 16);
        const date = raw.substring(0, 10);
        return `${time} (${date})`;
    }
    return raw;
}

function formatLatLng(location) {
    if (!location) return '-';
    const lat = Number(location.latitude);
    const lng = Number(location.longitude);
    if (Number.isNaN(lat) || Number.isNaN(lng)) return '-';
    return `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
}

// ===== MAP INITIALIZATION =====
let map = null;
let markers = {};
let geofenceCircles = {};
let activeStaff = [];

// Make initMap global for dashboard.php to call
window.initMap = function() {
    // Initialize map centered on Jakarta
    map = L.map('map').setView([-6.2088, 106.8456], 12);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
    
    // Load geofence zones
    loadGeofenceZones();
    
    // Load staff locations
    loadStaffLocations();
    
    // Auto-refresh every 2 minutes (120 seconds)
    setInterval(loadStaffLocations, 120000);
}

// ===== LOAD GEOFENCE ZONES =====
async function loadGeofenceZones() {
    try {
        const response = await fetch('/Artha-Solusi-Aditama-web/src/action/tracking-get-geofences.php');
        const data = await response.json();
        
        if (data.success) {
            // Clear existing circles
            Object.values(geofenceCircles).forEach(circle => map.removeLayer(circle));
            geofenceCircles = {};
            
            // Add circles to map
            data.zones.forEach(zone => {
                if (zone.is_active) {
                    const circle = L.circle([zone.latitude, zone.longitude], {
                        radius: zone.radius_meters,
                        color: '#3b82f6',
                        fillColor: '#3b82f6',
                        fillOpacity: 0.1,
                        weight: 2
                    }).addTo(map);
                    
                    circle.bindPopup(`<b>${zone.name}</b><br>Radius: ${zone.radius_meters}m`);
                    geofenceCircles[zone.id] = circle;
                }
            });
            
            renderGeofenceList(data.zones);
        }
    } catch (error) {
        console.error('Load geofence error:', error);
    }
}

// ===== LOAD STAFF LOCATIONS =====
async function loadStaffLocations() {
    try {
        const response = await fetch('/Artha-Solusi-Aditama-web/src/action/tracking-get-all-locations.php');
        const data = await response.json();
        
        if (data.success) {
            const normalizedStaff = data.staff.map(staff => {
                const hasCheckout = hasValidCheckout(staff.check_out_time || '');
                return {
                    ...staff,
                    is_tracking: Boolean(staff.is_tracking && !hasCheckout),
                    has_checkout: hasCheckout
                };
            });
            activeStaff = normalizedStaff;

            const trackedCount = normalizedStaff.filter(s => s.is_tracking).length;
            const untrackedCount = normalizedStaff.filter(s => !s.is_tracking).length;
            const geofenceAlerts = data.summary && typeof data.summary.geofence_alerts !== 'undefined'
                ? data.summary.geofence_alerts
                : 0;

            // Update counters
            document.getElementById('tracked-count').textContent = trackedCount;
            document.getElementById('untracked-count').textContent = untrackedCount;
            document.getElementById('alert-count').textContent = geofenceAlerts;
            
            // Clear old markers
            Object.values(markers).forEach(marker => map.removeLayer(marker));
            markers = {};
            
            // Add new markers
            activeStaff.forEach(staff => {
                if (staff.last_location) {
                    const loc = staff.last_location;
                    
                    const marker = L.marker([loc.latitude, loc.longitude]).addTo(map);
                    
                    const statusLabel = staff.is_tracking ? '🟢 Tracking aktif' : (staff.has_checkout ? '🔴 Checkout tersimpan' : '⚪️ Offline');
                    const lastSeen = formatDateTime(loc.tracked_at);
                    const popupContent = `
                        <div class="text-left p-2 space-y-1">
                            <div class="font-bold text-base">${staff.full_name}</div>
                            <div class="text-sm">${statusLabel}</div>
                            <div class="text-xs text-gray-600">Terakhir update: ${lastSeen}</div>
                            <div class="text-xs text-gray-600">Koordinat: ${formatLatLng(loc)}</div>
                        </div>
                    `;
                    
                    marker.bindPopup(popupContent);
                    markers[staff.user_id] = marker;
                }
            });
            
            renderStaffList(activeStaff);
        }
    } catch (error) {
        console.error('Load locations error:', error);
    }
}

// ===== RENDER STAFF LIST =====
function renderStaffList(staff) {
    const container = document.getElementById('staff-list-container');
    
    if (staff.length === 0) {
        container.innerHTML = '<p class="text-gray-500 dark:text-gray-400 text-center py-8">Tidak ada staff yang sedang tracking hari ini</p>';
        return;
    }
    
    container.innerHTML = staff.map(s => {
        const isTracking = s.is_tracking;
        const statusBadge = isTracking
            ? '<span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm font-medium">🟢 Tracking</span>'
            : `<span class="px-3 py-1 ${s.has_checkout ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : 'bg-gray-100 dark:bg-slate-600 text-gray-600 dark:text-gray-300'} rounded-full text-sm font-medium">${s.has_checkout ? '🔴 Offline (Checkout)' : '⚫ Offline'}</span>`;
        const checkIn = formatTimeHM(s.check_in_time);
        const checkOut = s.has_checkout ? formatTimeHM(s.check_out_time) : '-';
        const lastUpdate = s.last_location ? formatDateTime(s.last_location.tracked_at) : '-';
        const lastLatLng = formatLatLng(s.last_location);
        const distance = (typeof s.distance_traveled_km === 'number' && !Number.isNaN(s.distance_traveled_km)) ? s.distance_traveled_km.toFixed(2) + ' km' : '0 km';
        const accuracy = s.last_location ? Math.round(s.last_location.accuracy) + 'm' : '-';
        const detailSection = s.last_location ? `
            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Check-in:</span>
                    <span class="font-medium text-gray-900 dark:text-white">${checkIn}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Check-out:</span>
                    <span class="font-medium text-gray-900 dark:text-white">${checkOut}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Terakhir Update:</span>
                    <span class="font-medium text-gray-900 dark:text-white">${lastUpdate}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Lokasi Terakhir:</span>
                    <span class="font-mono text-gray-700 dark:text-gray-300">${lastLatLng}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Jarak Tempuh:</span>
                    <span class="font-medium text-gray-900 dark:text-white">${distance}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Akurasi GPS:</span>
                    <span class="font-medium text-gray-900 dark:text-white">${accuracy}</span>
                </div>
            </div>
        ` : '<p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Belum ada data lokasi</p>';
        
        return `
            <div class="staff-card p-4 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center text-blue-600 dark:text-blue-400 font-bold text-lg">
                            ${s.full_name.charAt(0).toUpperCase()}
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white">${s.full_name}</h3>
                            <p class="text-sm text-gray-600 dark:text-gray-400">${s.email || '-'}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        ${statusBadge}
                    </div>
                </div>
                ${detailSection}
                <div class="mt-3 flex gap-2">
                    <button onclick="focusOnStaff(${s.user_id})" class="flex-1 px-3 py-1 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded hover:bg-blue-100 dark:hover:bg-blue-900/50 text-sm transition">
                        <i class="fas fa-map-marker-alt mr-1"></i> Lihat di Map
                    </button>
                    <button onclick="viewStaffRoute(${s.user_id}, ${s.attendance_id})" class="flex-1 px-3 py-1 bg-gray-50 dark:bg-slate-600 text-gray-600 dark:text-gray-300 rounded hover:bg-gray-100 dark:hover:bg-slate-500 text-sm transition">
                        <i class="fas fa-route mr-1"></i> Lihat Rute
                    </button>
                </div>
            </div>
        `;
    }).join('');
}

// ===== RENDER GEOFENCE LIST =====
function renderGeofenceList(zones) {
    const container = document.getElementById('geofence-list');
    
    if (zones.length === 0) {
        container.innerHTML = `
            <div class="text-center py-12 bg-gray-50 dark:bg-slate-800 rounded-lg border-2 border-dashed border-gray-300 dark:border-slate-600">
                <i class="fas fa-map-marked-alt text-4xl md:text-5xl text-gray-400 dark:text-gray-500 mb-3 md:mb-4"></i>
                <p class="text-gray-600 dark:text-gray-300 font-medium mb-2 text-sm md:text-base">Belum ada lokasi absensi</p>
                <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400 mb-4 px-4">Tambahkan lokasi kantor atau project untuk memulai</p>
                <button onclick="openAddGeofenceModal()" class="px-4 md:px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition text-sm md:text-base">
                    <i class="fas fa-plus mr-2"></i> Tambah Lokasi Pertama
                </button>
            </div>
        `;
        return;
    }
    
    container.innerHTML = zones.map((z, index) => `
        <div class="p-3 md:p-4 border border-gray-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-700 hover:shadow-md transition">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-2 flex-wrap">
                        <h3 class="font-semibold text-base md:text-lg text-gray-900 dark:text-white">${z.name}</h3>
                        <span class="px-2 py-0.5 text-xs rounded-full flex-shrink-0 ${z.is_active ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-gray-100 dark:bg-slate-600 text-gray-600 dark:text-gray-300'}">
                            ${z.is_active ? '✓ Aktif' : '✗ Nonaktif'}
                        </span>
                    </div>
                    <div class="space-y-1 text-xs md:text-sm text-gray-600 dark:text-gray-300">
                        <p class="break-all">
                            <i class="fas fa-map-pin w-4"></i> 
                            <span class="font-mono">${z.latitude.toFixed(6)}, ${z.longitude.toFixed(6)}</span>
                        </p>
                        <p>
                            <i class="fas fa-circle-notch w-4"></i> 
                            Radius: <span class="font-semibold">${z.radius_meters}m</span>
                            ${z.radius_meters >= 1000 ? ` (${(z.radius_meters/1000).toFixed(1)} km)` : ''}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            <i class="fas fa-clock w-4"></i> 
                            Dibuat: ${new Date(z.created_at).toLocaleDateString('id-ID', {day: '2-digit', month: 'short', year: 'numeric'})}
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 sm:ml-4 justify-end sm:justify-start flex-shrink-0">
                    <label class="relative inline-flex items-center cursor-pointer" title="${z.is_active ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan'}">
                        <input type="checkbox" ${z.is_active ? 'checked' : ''} onchange="toggleGeofence(${z.id}, this.checked)" class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                    <button onclick="editGeofence(${z.id})" class="p-2 text-blue-600 hover:bg-blue-50 rounded transition" title="Edit lokasi">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button onclick="deleteGeofence(${z.id}, '${z.name.replace(/'/g, "\\'")}')" class="p-2 text-red-600 hover:bg-red-50 rounded transition" title="Hapus lokasi">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}

// ===== UTILITY FUNCTIONS =====
window.focusOnStaff = function focusOnStaff(userId) {
    const marker = markers[userId];
    if (marker) {
        map.setView(marker.getLatLng(), 16);
        marker.openPopup();
    }
    
    // Switch to tracking staff tab
    const trackingTabButton = document.querySelector('[data-tab="tracking-staff"]');
    if (trackingTabButton) {
        trackingTabButton.click();
    }
}

window.viewStaffRoute = async function viewStaffRoute(userId, attendanceId) {
    alert('Fitur visualisasi rute akan segera hadir');
}

window.toggleGeofence = async function toggleGeofence(zoneId, isActive) {
    try {
        const response = await fetch('/Artha-Solusi-Aditama-web/src/action/tracking-toggle-geofence.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ zone_id: zoneId, is_active: isActive })
        });
        
        const data = await response.json();
        if (data.success) {
            loadGeofenceZones();
            showNotification('success', isActive ? 'Lokasi diaktifkan' : 'Lokasi dinonaktifkan');
        }
    } catch (error) {
        console.error('Toggle geofence error:', error);
        showNotification('error', 'Gagal mengubah status lokasi');
    }
}

// ===== GEOFENCE CRUD FUNCTIONS =====
let miniMap = null;
let miniMarker = null;

window.openAddGeofenceModal = function openAddGeofenceModal() {
    document.getElementById('modal-title').textContent = 'Tambah Lokasi Baru';
    document.getElementById('submit-text').textContent = 'Simpan Lokasi';
    document.getElementById('geofence-form').reset();
    document.getElementById('zone-id').value = '';
    document.getElementById('mini-map').style.display = 'none';
    document.getElementById('geofence-modal').classList.remove('hidden');
    document.getElementById('geofence-modal').style.display = 'flex';
}

window.closeGeofenceModal = function closeGeofenceModal() {
    document.getElementById('geofence-modal').classList.add('hidden');
    document.getElementById('geofence-modal').style.display = 'none';
    if (miniMap) {
        miniMap.remove();
        miniMap = null;
        miniMarker = null;
    }
}

window.editGeofence = async function editGeofence(zoneId) {
    try {
        const response = await fetch('/Artha-Solusi-Aditama-web/src/action/tracking-get-geofences.php');
        const data = await response.json();
        
        if (data.success) {
            const zone = data.zones.find(z => z.id === zoneId);
            if (zone) {
                document.getElementById('modal-title').textContent = 'Edit Lokasi';
                document.getElementById('submit-text').textContent = 'Update Lokasi';
                document.getElementById('zone-id').value = zone.id;
                document.getElementById('zone-name').value = zone.name;
                document.getElementById('zone-lat').value = zone.latitude;
                document.getElementById('zone-lng').value = zone.longitude;
                document.getElementById('zone-radius').value = zone.radius_meters;
                
                document.getElementById('geofence-modal').classList.remove('hidden');
                document.getElementById('geofence-modal').style.display = 'flex';
            }
        }
    } catch (error) {
        console.error('Edit geofence error:', error);
        showNotification('error', 'Gagal memuat data lokasi');
    }
}

window.deleteGeofence = async function deleteGeofence(zoneId, zoneName) {
    if (!confirm(`Hapus lokasi "${zoneName}"?\n\nStaff tidak akan bisa absen dari lokasi ini setelah dihapus.`)) {
        return;
    }
    
    try {
        const response = await fetch('/Artha-Solusi-Aditama-web/src/action/tracking-delete-geofence.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ zone_id: zoneId })
        });
        
        const data = await response.json();
        if (data.success) {
            loadGeofenceZones();
            showNotification('success', data.message);
        } else {
            showNotification('error', data.message);
        }
    } catch (error) {
        console.error('Delete geofence error:', error);
        showNotification('error', 'Gagal menghapus lokasi');
    }
}

window.useCurrentLocation = function useCurrentLocation() {
    if (!navigator.geolocation) {
        showNotification('error', 'Browser tidak mendukung geolocation');
        return;
    }
    
    showNotification('info', 'Mengambil lokasi saat ini...');
    
    navigator.geolocation.getCurrentPosition(
        (position) => {
            document.getElementById('zone-lat').value = position.coords.latitude.toFixed(6);
            document.getElementById('zone-lng').value = position.coords.longitude.toFixed(6);
            showNotification('success', 'Lokasi berhasil diambil!');
            
            // Show on mini map
            showMiniMap(position.coords.latitude, position.coords.longitude);
        },
        (error) => {
            showNotification('error', 'Gagal mengambil lokasi: ' + error.message);
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }
    );
}

window.pickFromMap = function pickFromMap() {
    const lat = parseFloat(document.getElementById('zone-lat').value) || -6.2088;
    const lng = parseFloat(document.getElementById('zone-lng').value) || 106.8456;
    
    showMiniMap(lat, lng);
    showNotification('info', 'Klik pada peta untuk memilih lokasi');
}

function showMiniMap(lat, lng) {
    const miniMapEl = document.getElementById('mini-map');
    miniMapEl.style.display = 'block';
    
    if (!miniMap) {
        miniMap = L.map('mini-map').setView([lat, lng], 15);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(miniMap);
        
        miniMarker = L.marker([lat, lng], {draggable: true}).addTo(miniMap);
        
        miniMarker.on('dragend', function(e) {
            const pos = e.target.getLatLng();
            document.getElementById('zone-lat').value = pos.lat.toFixed(6);
            document.getElementById('zone-lng').value = pos.lng.toFixed(6);
        });
        
        miniMap.on('click', function(e) {
            miniMarker.setLatLng(e.latlng);
            document.getElementById('zone-lat').value = e.latlng.lat.toFixed(6);
            document.getElementById('zone-lng').value = e.latlng.lng.toFixed(6);
        });
    } else {
        miniMap.setView([lat, lng], 15);
        miniMarker.setLatLng([lat, lng]);
    }
    
    setTimeout(() => miniMap.invalidateSize(), 100);
}

// Form submission
document.getElementById('geofence-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = {
        name: document.getElementById('zone-name').value.trim(),
        latitude: parseFloat(document.getElementById('zone-lat').value),
        longitude: parseFloat(document.getElementById('zone-lng').value),
        radius: parseInt(document.getElementById('zone-radius').value)
    };
    
    const zoneId = document.getElementById('zone-id').value;
    const isEdit = zoneId !== '';
    
    if (isEdit) {
        formData.zone_id = parseInt(zoneId);
    }
    
    // Validation
    if (!formData.name) {
        showNotification('error', 'Nama lokasi wajib diisi');
        return;
    }
    
    if (formData.radius < 50 || formData.radius > 5000) {
        showNotification('error', 'Radius harus antara 50-5000 meter');
        return;
    }
    
    try {
        const url = isEdit ? '/Artha-Solusi-Aditama-web/src/action/tracking-update-geofence.php' : '/Artha-Solusi-Aditama-web/src/action/tracking-create-geofence.php';
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });
        
        const data = await response.json();
        if (data.success) {
            closeGeofenceModal();
            loadGeofenceZones();
            showNotification('success', data.message);
        } else {
            showNotification('error', data.message);
        }
    } catch (error) {
        console.error('Save geofence error:', error);
        showNotification('error', 'Gagal menyimpan lokasi');
    }
});

// Notification helper
function showNotification(type, message) {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        info: 'bg-blue-500',
        warning: 'bg-yellow-500'
    };
    
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 ${colors[type]} text-white px-6 py-3 rounded-lg shadow-lg z-50 animate-slide-in`;
    notification.innerHTML = `
        <div class="flex items-center gap-2">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// ===== TAB SWITCHING =====
document.querySelectorAll('.gps-tab-button').forEach(btn => {
    btn.addEventListener('click', function() {
        // Remove active class from all buttons and contents
        document.querySelectorAll('.gps-tab-button').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.gps-tab-content').forEach(c => c.classList.remove('active'));
        
        // Add active class to clicked button and corresponding content
        this.classList.add('active');
        document.getElementById(this.dataset.tab).classList.add('active');
    });
});

// ===== BUTTON HANDLERS =====
document.getElementById('refresh-map').addEventListener('click', loadStaffLocations);
document.getElementById('center-map').addEventListener('click', () => {
    map.setView([-6.2088, 106.8456], 12);
});

// Add Geofence button
document.getElementById('add-geofence').addEventListener('click', openAddGeofenceModal);

// ===== SEARCH STAFF =====
document.getElementById('search-staff').addEventListener('input', function(e) {
    const query = e.target.value.toLowerCase();
    const filtered = activeStaff.filter(s => s.full_name.toLowerCase().includes(query));
    renderStaffList(filtered);
});

// ===== TRACKING REPORTS =====
document.getElementById('generate-report').addEventListener('click', async function() {
    const startDate = document.getElementById('report-start-date').value;
    const endDate = document.getElementById('report-end-date').value;
    
    if (!startDate || !endDate) {
        showNotification('error', 'Pilih tanggal mulai dan akhir');
        return;
    }
    
    const container = document.getElementById('report-container');
    container.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-3xl text-blue-500 mb-3"></i><p class="text-gray-600 dark:text-gray-400">Memuat laporan...</p></div>';
    
    try {
        const response = await fetch(`/Artha-Solusi-Aditama-web/src/action/tracking-get-all-locations.php?start_date=${startDate}&end_date=${endDate}`);
        const data = await response.json();
        
        if (data.success && data.staff) {
            // Generate report table
            const reportHTML = `
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-100 dark:bg-slate-700 border-b border-gray-200 dark:border-slate-600">
                                <th class="px-4 py-3 text-left font-semibold text-gray-900 dark:text-white">Staff</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-900 dark:text-white">Status</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-900 dark:text-white">Check-in</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-900 dark:text-white">Check-out</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-900 dark:text-white">Jarak Tempuh</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-900 dark:text-white">Update Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-slate-700">
                            ${data.staff.map(s => {
                                const hasCheckout = hasValidCheckout(s.check_out_time);
                                const statusBadge = s.is_tracking && !hasCheckout
                                    ? '<span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded text-xs">Tracking</span>'
                                    : '<span class="px-2 py-1 bg-gray-100 dark:bg-slate-600 text-gray-600 dark:text-gray-300 rounded text-xs">Offline</span>';
                                const distance = (typeof s.distance_traveled_km === 'number' && !isNaN(s.distance_traveled_km)) 
                                    ? s.distance_traveled_km.toFixed(2) + ' km' 
                                    : '0 km';
                                const lastUpdate = s.last_location ? formatDateTime(s.last_location.tracked_at) : '-';
                                
                                return `
                                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/50">
                                        <td class="px-4 py-3 text-gray-900 dark:text-white">${s.full_name}</td>
                                        <td class="px-4 py-3">${statusBadge}</td>
                                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">${formatTimeHM(s.check_in_time)}</td>
                                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">${hasCheckout ? formatTimeHM(s.check_out_time) : '-'}</td>
                                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">${distance}</td>
                                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-xs">${lastUpdate}</td>
                                    </tr>
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                    <h4 class="font-semibold text-blue-900 dark:text-blue-300 mb-2">Ringkasan</h4>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                        <div>
                            <span class="text-gray-600 dark:text-gray-400">Total Staff:</span>
                            <span class="font-bold text-gray-900 dark:text-white ml-2">${data.staff.length}</span>
                        </div>
                        <div>
                            <span class="text-gray-600 dark:text-gray-400">Tracking Aktif:</span>
                            <span class="font-bold text-green-600 dark:text-green-400 ml-2">${data.staff.filter(s => s.is_tracking && !hasValidCheckout(s.check_out_time)).length}</span>
                        </div>
                        <div>
                            <span class="text-gray-600 dark:text-gray-400">Total Jarak:</span>
                            <span class="font-bold text-gray-900 dark:text-white ml-2">${data.staff.reduce((sum, s) => sum + (s.distance_traveled_km || 0), 0).toFixed(2)} km</span>
                        </div>
                        <div>
                            <span class="text-gray-600 dark:text-gray-400">Periode:</span>
                            <span class="font-bold text-gray-900 dark:text-white ml-2">${new Date(startDate).toLocaleDateString('id-ID')} - ${new Date(endDate).toLocaleDateString('id-ID')}</span>
                        </div>
                    </div>
                </div>
            `;
            
            container.innerHTML = reportHTML;
            showNotification('success', 'Laporan berhasil dibuat');
        } else {
            container.innerHTML = '<p class="text-center text-gray-500 dark:text-gray-400 py-8">Tidak ada data tracking untuk periode ini</p>';
        }
    } catch (error) {
        console.error('Generate report error:', error);
        container.innerHTML = '<p class="text-center text-red-500 py-8">Gagal memuat laporan</p>';
        showNotification('error', 'Gagal memuat laporan');
    }
});

document.getElementById('export-excel').addEventListener('click', function() {
    const startDate = document.getElementById('report-start-date').value;
    const endDate = document.getElementById('report-end-date').value;
    
    if (!startDate || !endDate) {
        showNotification('error', 'Pilih tanggal mulai dan akhir terlebih dahulu');
        return;
    }
    
    // Check if report is generated
    const reportContainer = document.getElementById('report-container');
    if (!reportContainer.querySelector('table')) {
        showNotification('warning', 'Generate laporan terlebih dahulu sebelum export');
        return;
    }
    
    // Create CSV content from table
    const table = reportContainer.querySelector('table');
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const csvRow = [];
        cols.forEach(col => {
            // Remove HTML tags and clean text
            let text = col.textContent.trim();
            text = text.replace(/"/g, '""'); // Escape quotes
            csvRow.push('"' + text + '"');
        });
        csv.push(csvRow.join(','));
    });
    
    // Download CSV
    const csvContent = '\uFEFF' + csv.join('\n'); // UTF-8 BOM for Excel
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', `tracking-report-${startDate}-${endDate}.csv`);
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    showNotification('success', 'Laporan berhasil diexport ke CSV');
});

// ===== INITIALIZE =====
// Check if already initialized to prevent double init
if (typeof window.gpsManagementInitialized === 'undefined') {
    window.gpsManagementInitialized = false;
}

function initializeGPSManagement() {
    if (window.gpsManagementInitialized) {
        console.log('GPS Management already initialized, skipping...');
        return;
    }
    
    console.log('Initializing GPS Management...');
    window.gpsManagementInitialized = true;
    
    // Wait a bit for the page to fully load
    setTimeout(() => {
        if (document.getElementById('map')) {
            initMap();
        }
    }, 500);
}

// Auto-initialize on DOMContentLoaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeGPSManagement);
} else {
    // DOM already loaded
    initializeGPSManagement();
}

})();
</script>
</body>
</html>