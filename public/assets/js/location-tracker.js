/**
 * GPS Location Tracker (Client-Side)
 * Purpose: Automatically track user location during work hours
 * Features: Background tracking, offline queue, break time pause, battery optimization
 */

class LocationTracker {
    constructor() {
        this.isTracking = false;
        this.watchId = null;
        this.trackingInterval = null;
        this.settings = null;
        this.attendanceId = null;
        this.offlineQueue = [];
        this.lastPosition = null;
        this.isOnline = navigator.onLine;
        
        console.log('[LocationTracker] Constructor called, initializing...');
        
        // Bind events
        window.addEventListener('online', () => this.handleOnline());
        window.addEventListener('offline', () => this.handleOffline());
        
        // Load offline queue from localStorage
        this.loadOfflineQueue();
        
        console.log('[LocationTracker] Initialized successfully');
    }
    
    /**
     * Initialize tracking (call after check-in)
     */
    async startTracking(attendanceId) {
        console.log('[LocationTracker] ========================================');
        console.log('[LocationTracker] START TRACKING CALLED');
        console.log('[LocationTracker] Attendance ID:', attendanceId);
        console.log('[LocationTracker] Current time:', new Date().toLocaleString());
        console.log('[LocationTracker] Navigator online:', navigator.onLine);
        console.log('[LocationTracker] Geolocation available:', !!navigator.geolocation);
        console.log('[LocationTracker] ========================================');
        
        this.attendanceId = attendanceId;
        
        try {
            // Get tracking settings from server
            console.log('[LocationTracker] Step 1: Fetching settings...');
            const settingsUrl = '/Artha-Solusi-Aditama-web/src/action/tracking-get-settings.php';
            console.log('[LocationTracker] Settings URL:', settingsUrl);
            
            const response = await fetch(settingsUrl, {
                method: 'GET',
                headers: { 'Content-Type': 'application/json' }
            });
            
            console.log('[LocationTracker] Settings response status:', response.status, response.statusText);
            console.log('[LocationTracker] Settings response ok:', response.ok);
            
            if (!response.ok) {
                const errorText = await response.text();
                console.error('[LocationTracker] Settings error response:', errorText);
                throw new Error('Failed to get tracking settings: ' + response.status + ' - ' + errorText);
            }
            
            const data = await response.json();
            console.log('[LocationTracker] Settings data received:', data);
            
            if (!data.success) {
                console.error('[LocationTracker] Settings returned success=false:', data);
                throw new Error(data.message || 'Settings request failed');
            }
            
            if (!data.settings.should_track) {
                console.warn('[LocationTracker] Tracking not enabled for user');
                console.warn('[LocationTracker] Settings:', data.settings);
                return false;
            }
            
            this.settings = data.settings;
            console.log('[LocationTracker] ✅ Settings loaded successfully:', this.settings);
            console.log('[LocationTracker] - Tracking interval:', this.settings.tracking_interval_minutes, 'minutes');
            console.log('[LocationTracker] - Work hours:', this.settings.work_start_time, '-', this.settings.work_end_time);
            
            // Start tracking session on server
            console.log('[LocationTracker] Step 2: Starting session on server...');
            const sessionUrl = '/Artha-Solusi-Aditama-web/src/action/tracking-start-session.php';
            console.log('[LocationTracker] Session URL:', sessionUrl);
            
            const sessionResponse = await fetch(sessionUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ attendance_id: attendanceId })
            });
            
            console.log('[LocationTracker] Session response status:', sessionResponse.status, sessionResponse.statusText);
            
            if (!sessionResponse.ok) {
                const errorText = await sessionResponse.text();
                console.error('[LocationTracker] Session error response:', errorText);
                throw new Error('Failed to start session: ' + sessionResponse.status + ' - ' + errorText);
            }
            
            const sessionData = await sessionResponse.json();
            console.log('[LocationTracker] Session data received:', sessionData);
            
            if (!sessionData.success) {
                console.error('[LocationTracker] Session returned success=false:', sessionData);
                throw new Error(sessionData.message || 'Failed to start tracking session');
            }
            
            console.log('[LocationTracker] ✅ Session started successfully, ID:', sessionData.session_id);
            
            // Request permission for geolocation
            if (!navigator.geolocation) {
                console.error('[LocationTracker] Browser does not support geolocation');
                alert('Browser Anda tidak mendukung GPS tracking');
                return false;
            }
            
            console.log('[LocationTracker] Step 3: Starting periodic tracking...');
            
            // Start periodic tracking
            this.isTracking = true;
            this.startPeriodicTracking();
            
            console.log('[LocationTracker] ✅ Periodic tracking started');
            
            // Show notification
            this.showNotification('GPS Tracking Aktif', 'Lokasi Anda sedang dilacak selama jam kerja');
            
            console.log('[LocationTracker] ========================================');
            console.log('[LocationTracker] TRACKING STARTED SUCCESSFULLY');
            console.log('[LocationTracker] ========================================');
            
            return true;
            
        } catch (error) {
            console.error('[LocationTracker] ========================================');
            console.error('[LocationTracker] START TRACKING ERROR');
            console.error('[LocationTracker] Error:', error);
            console.error('[LocationTracker] Error message:', error.message);
            console.error('[LocationTracker] Error stack:', error.stack);
            console.error('[LocationTracker] ========================================');
            alert('Gagal memulai GPS tracking: ' + error.message);
            return false;
        }
    }
    
    /**
     * Stop tracking (call after check-out)
     */
    async stopTracking() {
        console.log('[LocationTracker] Stopping tracking...');
        
        if (!this.isTracking) {
            console.log('[LocationTracker] Already stopped');
            return;
        }
        
        try {
            // Stop intervals
            if (this.watchId) {
                navigator.geolocation.clearWatch(this.watchId);
                this.watchId = null;
            }
            
            if (this.trackingInterval) {
                clearInterval(this.trackingInterval);
                this.trackingInterval = null;
            }
            
            this.isTracking = false;
            
            // Stop tracking session on server
            const response = await fetch('/Artha-Solusi-Aditama-web/src/action/tracking-stop-session.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ attendance_id: this.attendanceId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                console.log('[LocationTracker] Session stopped successfully');
                this.showNotification('GPS Tracking Dihentikan', 'Tracking selesai - Total jarak: ' + (data.total_distance || 0) + ' km');
            }
            
        } catch (error) {
            console.error('[LocationTracker] Stop tracking error:', error);
        }
    }
    
    /**
     * Start periodic location capture
     */
    startPeriodicTracking() {
        const intervalSeconds = this.settings.tracking_interval_seconds || 300; // default 5 minutes (OPTIMAL for performance)
        
        console.log('[LocationTracker] ========================================');
        console.log('[LocationTracker] STARTING PERIODIC TRACKING');
        console.log('[LocationTracker] Interval:', intervalSeconds, 'seconds (', intervalSeconds/60, 'minutes)');
        console.log('[LocationTracker] First capture: immediate');
        console.log('[LocationTracker] Next capture: every', intervalSeconds, 'seconds');
        console.log('[LocationTracker] ========================================');
        
        // Get location immediately
        console.log('[LocationTracker] Capturing first location now...');
        this.captureLocation();
        
        // Then capture every interval
        this.trackingInterval = setInterval(() => {
            console.log('[LocationTracker] Periodic capture triggered');
            console.log('[LocationTracker] - isTracking:', this.isTracking);
            console.log('[LocationTracker] - isBreakTime:', this.isBreakTime());
            
            if (this.isTracking && !this.isBreakTime()) {
                console.log('[LocationTracker] Capturing location...');
                this.captureLocation();
            } else if (this.isBreakTime()) {
                console.log('[LocationTracker] ⏸️ Break time - skipping location capture');
            } else if (!this.isTracking) {
                console.log('[LocationTracker] ⏸️ Not tracking - skipping capture');
            }
        }, intervalSeconds * 1000);
        
        console.log('[LocationTracker] Interval timer set, ID:', this.trackingInterval);
    }
    
    /**
     * Check if current time is break time
     */
    isBreakTime() {
        if (!this.settings) return false;
        
        const now = new Date();
        const currentTime = now.getHours().toString().padStart(2, '0') + ':' + 
                          now.getMinutes().toString().padStart(2, '0') + ':00';
        
        return (currentTime >= this.settings.break_start_time && 
                currentTime <= this.settings.break_end_time);
    }
    
    /**
     * Capture current GPS location
     */
    captureLocation() {
        if (!navigator.geolocation) {
            console.error('[LocationTracker] Geolocation not available');
            return;
        }
        
        console.log('[LocationTracker] ========================================');
        console.log('[LocationTracker] CAPTURE LOCATION CALLED');
        console.log('[LocationTracker] Time:', new Date().toLocaleString());
        console.log('[LocationTracker] isTracking:', this.isTracking);
        console.log('[LocationTracker] attendanceId:', this.attendanceId);
        console.log('[LocationTracker] ========================================');
        
        navigator.geolocation.getCurrentPosition(
            (position) => this.handlePosition(position),
            (error) => this.handleError(error),
            {
                enableHighAccuracy: this.settings.tracking_mode === 'high_accuracy',
                timeout: 10000,
                maximumAge: 30000
            }
        );
    }
    
    /**
     * Handle successful position capture
     */
    async handlePosition(position) {
        console.log('[LocationTracker] GPS position received:', position);
        
        const location = {
            latitude: position.coords.latitude,
            longitude: position.coords.longitude,
            accuracy: position.coords.accuracy,
            speed: position.coords.speed,
            heading: position.coords.heading,
            battery: await this.getBatteryLevel(),
            timestamp: new Date().toISOString(),
            attendance_id: this.attendanceId
        };
        
        console.log('[LocationTracker] Location data prepared:', location);
        this.lastPosition = location;
        
        // Send to server or queue if offline
        if (this.isOnline) {
            console.log('[LocationTracker] Online - sending to server');
            this.sendLocation(location);
        } else {
            console.log('[LocationTracker] Offline - queueing location');
            this.queueLocation(location);
        }
    }
    
    /**
     * Handle geolocation error
     */
    handleError(error) {
        console.error('[LocationTracker] Geolocation error:', error);
        console.error('[LocationTracker] Error code:', error.code);
        console.error('[LocationTracker] Error message:', error.message);
        
        switch(error.code) {
            case error.PERMISSION_DENIED:
                console.error('[LocationTracker] Permission denied by user');
                alert('Anda harus mengizinkan akses lokasi untuk GPS tracking');
                this.stopTracking();
                break;
            case error.POSITION_UNAVAILABLE:
                console.warn('[LocationTracker] Location unavailable');
                break;
            case error.TIMEOUT:
                console.warn('[LocationTracker] Location timeout');
                break;
        }
    }
    
    /**
     * Send location to server
     */
    async sendLocation(location) {
        console.log('[LocationTracker] ======================================');
        console.log('[LocationTracker] SENDING LOCATION TO SERVER');
        console.log('[LocationTracker] Location data:', location);
        console.log('[LocationTracker] Time:', new Date().toLocaleString());
        
        try {
            const url = '/Artha-Solusi-Aditama-web/src/action/tracking-save-location.php';
            console.log('[LocationTracker] POST URL:', url);
            console.log('[LocationTracker] Request body:', JSON.stringify(location));
            
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(location)
            });
            
            console.log('[LocationTracker] Response status:', response.status, response.statusText);
            console.log('[LocationTracker] Response ok:', response.ok);
            
            if (!response.ok) {
                const errorText = await response.text();
                console.error('[LocationTracker] Server error response:', errorText);
                
                // Try to parse as JSON for better error details
                try {
                    const errorJson = JSON.parse(errorText);
                    console.error('[LocationTracker] Error details:', errorJson);
                    if (errorJson.details) {
                        console.error('[LocationTracker] Database error:', errorJson.details);
                    }
                } catch (e) {
                    // Not JSON, just log the text
                    console.error('[LocationTracker] Raw error:', errorText.substring(0, 500));
                }
                
                throw new Error('Server error: ' + response.status + ' - ' + errorText.substring(0, 200));
            }
            
            const data = await response.json();
            console.log('[LocationTracker] Response data:', data);
            
            if (data.success) {
                console.log('[LocationTracker] ✅ Location saved successfully, ID:', data.location_id);
                console.log('[LocationTracker] ======================================');
                
                // Show geofence alert if any
                if (data.geofence_alert) {
                    this.showNotification(
                        'Peringatan Geofence',
                        `Anda berada di luar area ${data.geofence_alert.zone_name} (${data.geofence_alert.distance}m)`
                    );
                }
            } else {
                console.warn('[LocationTracker] ⚠️ Failed to save location');
                console.warn('[LocationTracker] Server message:', data.message);
                console.warn('[LocationTracker] ======================================');
                
                // If server error, queue for retry
                if (response.status >= 500) {
                    console.log('[LocationTracker] Server error detected, queueing location for retry');
                    this.queueLocation(location);
                }
            }
            
        } catch (error) {
            console.error('[LocationTracker] ======================================');
            console.error('[LocationTracker] ❌ SEND LOCATION ERROR');
            console.error('[LocationTracker] Error:', error);
            console.error('[LocationTracker] Error message:', error.message);
            console.error('[LocationTracker] Error stack:', error.stack);
            console.error('[LocationTracker] ======================================');
            
            // Queue for retry
            console.log('[LocationTracker] Queueing location for retry due to error');
            this.queueLocation(location);
        }
    }
    
    /**
     * Queue location for offline sync
     */
    queueLocation(location) {
        console.log('[LocationTracker] Queueing location for offline sync');
        this.offlineQueue.push(location);
        this.saveOfflineQueue();
        
        // Show notification
        console.log('[LocationTracker] Queue size:', this.offlineQueue.length);
    }
    
    /**
     * Save offline queue to localStorage
     */
    saveOfflineQueue() {
        try {
            localStorage.setItem('gps_tracking_queue', JSON.stringify(this.offlineQueue));
            console.log('[LocationTracker] Queue saved to localStorage');
        } catch (e) {
            console.error('[LocationTracker] Failed to save queue:', e);
        }
    }
    
    /**
     * Load offline queue from localStorage
     */
    loadOfflineQueue() {
        try {
            const queue = localStorage.getItem('gps_tracking_queue');
            if (queue) {
                this.offlineQueue = JSON.parse(queue);
                console.log('[LocationTracker] Loaded queue from localStorage:', this.offlineQueue.length, 'items');
            }
        } catch (e) {
            console.error('[LocationTracker] Failed to load queue:', e);
            this.offlineQueue = [];
        }
    }
    
    /**
     * Sync offline queue when back online
     */
    async syncOfflineQueue() {
        if (this.offlineQueue.length === 0) return;
        
        console.log(`[LocationTracker] Syncing ${this.offlineQueue.length} queued locations`);
        
        try {
            const response = await fetch('/Artha-Solusi-Aditama-web/src/action/tracking-sync-offline.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ locations: this.offlineQueue })
            });
            
            const data = await response.json();
            
            if (data.success) {
                console.log('[LocationTracker] Sync complete:', data.summary);
                // Clear queue after successful sync
                this.offlineQueue = [];
                this.saveOfflineQueue();
                
                this.showNotification('Sinkronisasi Berhasil', `${data.summary.success} lokasi berhasil disinkronkan`);
            }
            
        } catch (error) {
            console.error('[LocationTracker] Sync error:', error);
        }
    }
    
    /**
     * Handle online event
     */
    handleOnline() {
        console.log('[LocationTracker] Device back online');
        this.isOnline = true;
        this.syncOfflineQueue();
    }
    
    /**
     * Handle offline event
     */
    handleOffline() {
        console.log('[LocationTracker] Device went offline');
        this.isOnline = false;
    }
    
    /**
     * Get battery level (if available)
     */
    async getBatteryLevel() {
        try {
            if ('getBattery' in navigator) {
                const battery = await navigator.getBattery();
                return Math.round(battery.level * 100);
            }
        } catch (e) {
            console.warn('[LocationTracker] Battery API not available');
        }
        return null;
    }
    
    /**
     * Show notification
     */
    showNotification(title, message) {
        // Simple console notification (can be enhanced with UI toast)
        console.log(`[LocationTracker] Notification: ${title} - ${message}`);
        
        // Optional: Web Notification API (requires permission)
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification(title, { body: message });
        }
    }
}

// Initialize global instance
console.log('[LocationTracker] Creating global instance...');
window.locationTracker = new LocationTracker();
console.log('[LocationTracker] Global instance created:', window.locationTracker);
