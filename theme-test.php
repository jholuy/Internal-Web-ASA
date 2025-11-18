<!DOCTYPE html>
<html lang="id" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <title>Theme Test - PT. Artha Solusi Aditama</title>
    <script src="./public/assets/js/theme-manager.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-white dark:bg-slate-900 text-slate-800 dark:text-white min-h-screen transition-colors duration-300">
    <div class="container mx-auto p-6 max-w-4xl">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg shadow-lg p-8 mb-8 text-white">
            <h1 class="text-3xl font-bold mb-2">🎨 Theme Test Page</h1>
            <p class="opacity-90">Test Dark/Light mode functionality</p>
        </div>

        <!-- Theme Control -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
                <i class="fas fa-palette"></i> Theme Control
            </h2>
            
            <div class="flex flex-wrap gap-4 mb-6">
                <button onclick="setTheme('light')" 
                    class="bg-yellow-400 hover:bg-yellow-500 text-slate-800 px-6 py-3 rounded-lg font-semibold transition shadow-lg flex items-center gap-2">
                    <i class="fas fa-sun"></i> Light Mode
                </button>
                
                <button onclick="setTheme('dark')" 
                    class="bg-slate-700 hover:bg-slate-800 text-white px-6 py-3 rounded-lg font-semibold transition shadow-lg flex items-center gap-2">
                    <i class="fas fa-moon"></i> Dark Mode
                </button>
                
                <button onclick="toggleTheme()" 
                    class="bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white px-6 py-3 rounded-lg font-semibold transition shadow-lg flex items-center gap-2">
                    <i class="fas fa-exchange-alt"></i> Toggle
                </button>
                
                <button onclick="clearStorage()" 
                    class="bg-red-500 hover:bg-red-600 text-white px-6 py-3 rounded-lg font-semibold transition shadow-lg flex items-center gap-2">
                    <i class="fas fa-trash"></i> Clear Storage
                </button>
            </div>

            <!-- Current Theme Display -->
            <div class="bg-slate-100 dark:bg-slate-700 rounded-lg p-4">
                <p class="text-sm font-semibold mb-2">Current Theme:</p>
                <p id="currentTheme" class="text-2xl font-bold"></p>
            </div>
        </div>

        <!-- Storage Info -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
                <i class="fas fa-database"></i> Storage Information
            </h2>
            
            <div class="space-y-3">
                <div class="border-b dark:border-slate-700 pb-2">
                    <span class="text-sm text-slate-600 dark:text-slate-400">localStorage Theme:</span>
                    <p id="localStorageTheme" class="font-mono font-semibold"></p>
                </div>
                
                <div class="border-b dark:border-slate-700 pb-2">
                    <span class="text-sm text-slate-600 dark:text-slate-400">HTML Class:</span>
                    <p id="htmlClass" class="font-mono font-semibold"></p>
                </div>
                
                <div class="border-b dark:border-slate-700 pb-2">
                    <span class="text-sm text-slate-600 dark:text-slate-400">Meta Theme Color:</span>
                    <p id="metaThemeColor" class="font-mono font-semibold"></p>
                </div>
                
                <div>
                    <span class="text-sm text-slate-600 dark:text-slate-400">System Preference:</span>
                    <p id="systemPreference" class="font-mono font-semibold"></p>
                </div>
            </div>
        </div>

        <!-- Visual Test Cards -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
                <i class="fas fa-eye"></i> Visual Test
            </h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Card 1 -->
                <div class="bg-slate-50 dark:bg-slate-700 rounded-lg p-4 border border-slate-200 dark:border-slate-600">
                    <h3 class="font-bold mb-2">Test Card 1</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-300">
                        This text should be readable in both light and dark mode.
                    </p>
                    <button class="mt-3 bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded text-sm">
                        Button Test
                    </button>
                </div>

                <!-- Card 2 -->
                <div class="bg-slate-50 dark:bg-slate-700 rounded-lg p-4 border border-slate-200 dark:border-slate-600">
                    <h3 class="font-bold mb-2">Test Card 2</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-300">
                        Colors and contrast should adapt automatically.
                    </p>
                    <button class="mt-3 bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded text-sm">
                        Another Button
                    </button>
                </div>

                <!-- Card 3 - Form Elements -->
                <div class="bg-slate-50 dark:bg-slate-700 rounded-lg p-4 border border-slate-200 dark:border-slate-600">
                    <h3 class="font-bold mb-2">Form Elements</h3>
                    <input type="text" placeholder="Input test" 
                        class="w-full p-2 rounded border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 mb-2">
                    <select class="w-full p-2 rounded border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800">
                        <option>Option 1</option>
                        <option>Option 2</option>
                    </select>
                </div>

                <!-- Card 4 - Icons -->
                <div class="bg-slate-50 dark:bg-slate-700 rounded-lg p-4 border border-slate-200 dark:border-slate-600">
                    <h3 class="font-bold mb-2">Icons Test</h3>
                    <div class="flex gap-3 text-2xl">
                        <i class="fas fa-home text-blue-500"></i>
                        <i class="fas fa-user text-green-500"></i>
                        <i class="fas fa-cog text-yellow-500"></i>
                        <i class="fas fa-heart text-red-500"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Test Results -->
        <div class="bg-white dark:bg-slate-800 rounded-lg shadow-lg p-6">
            <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
                <i class="fas fa-check-circle"></i> Test Results
            </h2>
            <div id="testResults" class="space-y-2 font-mono text-sm">
                <!-- Results will be populated by JavaScript -->
            </div>
        </div>

        <!-- Instructions -->
        <div class="bg-blue-50 dark:bg-blue-900/30 border-l-4 border-blue-500 p-6 rounded-lg mt-6">
            <h3 class="font-bold text-blue-700 dark:text-blue-300 mb-2">📝 Testing Instructions:</h3>
            <ol class="list-decimal list-inside space-y-1 text-sm text-blue-600 dark:text-blue-200">
                <li>Click theme toggle buttons and observe instant changes</li>
                <li>Refresh page - theme should persist</li>
                <li>Open in new tab - theme should be same</li>
                <li>Test on different browsers (Chrome, Firefox, Safari)</li>
                <li>Test on mobile devices</li>
                <li>Clear storage and test default behavior</li>
                <li>Check browser console (F12) for any errors</li>
            </ol>
        </div>

        <!-- Back to Home -->
        <div class="mt-8 text-center">
            <a href="index.php" class="inline-block bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white px-6 py-3 rounded-lg font-semibold transition shadow-lg">
                ← Back to Home
            </a>
        </div>
    </div>

    <script>
        // Theme functions
        function setTheme(theme) {
            if (window.ThemeManager) {
                ThemeManager.applyTheme(theme, true);
                updateDisplay();
            }
        }

        function toggleTheme() {
            if (window.ThemeManager) {
                ThemeManager.toggle();
                updateDisplay();
            }
        }

        function clearStorage() {
            localStorage.removeItem('asa_theme_preference');
            alert('Storage cleared! Refresh page to see default theme.');
            updateDisplay();
        }

        function updateDisplay() {
            // Current theme
            const currentTheme = window.ThemeManager ? window.ThemeManager.getTheme() : 'unknown';
            document.getElementById('currentTheme').textContent = currentTheme.toUpperCase();
            document.getElementById('currentTheme').className = 'text-2xl font-bold ' + 
                (currentTheme === 'dark' ? 'text-blue-400' : 'text-yellow-500');

            // Storage info
            document.getElementById('localStorageTheme').textContent = 
                localStorage.getItem('asa_theme_preference') || 'Not set';
            
            document.getElementById('htmlClass').textContent = 
                document.documentElement.className || 'No class';
            
            const metaTheme = document.querySelector('meta[name="theme-color"]');
            document.getElementById('metaThemeColor').textContent = 
                metaTheme ? metaTheme.content : 'Not set';
            
            const darkModeQuery = window.matchMedia('(prefers-color-scheme: dark)');
            document.getElementById('systemPreference').textContent = 
                darkModeQuery.matches ? 'Dark' : 'Light';

            // Run tests
            runTests();
        }

        function runTests() {
            const results = [];
            
            // Test 1: ThemeManager exists
            results.push({
                test: 'ThemeManager loaded',
                pass: typeof window.ThemeManager !== 'undefined',
                value: typeof window.ThemeManager !== 'undefined' ? 'Yes' : 'No'
            });

            // Test 2: localStorage available
            try {
                localStorage.setItem('test', 'test');
                localStorage.removeItem('test');
                results.push({
                    test: 'localStorage available',
                    pass: true,
                    value: 'Yes'
                });
            } catch (e) {
                results.push({
                    test: 'localStorage available',
                    pass: false,
                    value: 'No - ' + e.message
                });
            }

            // Test 3: Tailwind dark mode working
            const isDarkClass = document.documentElement.classList.contains('dark');
            results.push({
                test: 'Dark class on HTML',
                pass: true,
                value: isDarkClass ? 'Yes (Dark mode)' : 'No (Light mode)'
            });

            // Test 4: Meta tags present
            const metaThemeColor = document.querySelector('meta[name="theme-color"]');
            results.push({
                test: 'Meta theme-color',
                pass: metaThemeColor !== null,
                value: metaThemeColor ? metaThemeColor.content : 'Not found'
            });

            // Display results
            const resultsDiv = document.getElementById('testResults');
            resultsDiv.innerHTML = results.map(r => 
                `<div class="flex items-center gap-2 ${r.pass ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}">
                    <i class="fas ${r.pass ? 'fa-check-circle' : 'fa-times-circle'}"></i>
                    <span>${r.test}:</span>
                    <strong>${r.value}</strong>
                </div>`
            ).join('');
        }

        // Listen for theme changes
        window.addEventListener('themeChanged', function(e) {
            console.log('Theme changed event:', e.detail.theme);
            updateDisplay();
        });

        // Update display on load
        window.addEventListener('DOMContentLoaded', updateDisplay);
        
        // Also update after short delay to ensure ThemeManager is ready
        setTimeout(updateDisplay, 500);
    </script>
</body>
</html>
