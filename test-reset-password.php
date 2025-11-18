<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Reset Password - PT. Artha Solusi Aditama</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h1 class="text-3xl font-bold text-blue-600 mb-2 flex items-center gap-2">
                <i class="fas fa-lock"></i> Test Reset Password
            </h1>
            <p class="text-gray-600">PT. Artha Solusi Aditama - Password Reset Testing</p>
        </div>

        <!-- Test Checklist -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fas fa-clipboard-check"></i> Testing Checklist
            </h2>

            <!-- Admin Reset Password -->
            <div class="mb-6 border-l-4 border-blue-500 pl-4">
                <h3 class="font-bold text-lg text-blue-700 mb-3">
                    <i class="fas fa-user-shield mr-2"></i>Admin Reset Password
                </h3>
                <div class="space-y-2">
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-blue-600">
                        <span class="text-sm">Login sebagai admin/technician_manager</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-blue-600">
                        <span class="text-sm">Buka halaman Account Handler</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-blue-600">
                        <span class="text-sm">Klik tombol Reset pada salah satu user</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-blue-600">
                        <span class="text-sm">Test password < 6 karakter → harus error</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-blue-600">
                        <span class="text-sm">Test password tidak sama → harus error "Password tidak sama!"</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-blue-600">
                        <span class="text-sm">Input password valid & sama → harus success</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-blue-600">
                        <span class="text-sm">Check browser console → tidak ada 404 atau error</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-blue-600">
                        <span class="text-sm">Logout admin, login dengan user yang direset → berhasil ✅</span>
                    </label>
                </div>
            </div>

            <!-- Forgot Password -->
            <div class="mb-6 border-l-4 border-green-500 pl-4">
                <h3 class="font-bold text-lg text-green-700 mb-3">
                    <i class="fas fa-key mr-2"></i>Forgot Password Flow
                </h3>
                <div class="space-y-2">
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Di login page, klik "Lupa Password?"</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Modal forgot password muncul</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Test dengan username tidak ada → tetap success (security)</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Input username valid → link reset ditampilkan</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Klik "Salin Link" → link berhasil disalin</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Paste link di browser baru → halaman reset muncul</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Test password < 6 karakter → harus error</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Test password tidak sama → harus error</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Input password valid → reset berhasil</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Login dengan password baru → berhasil ✅</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-green-600">
                        <span class="text-sm">Coba buka link yang sama lagi → harus expired</span>
                    </label>
                </div>
            </div>

            <!-- Path Testing -->
            <div class="border-l-4 border-purple-500 pl-4">
                <h3 class="font-bold text-lg text-purple-700 mb-3">
                    <i class="fas fa-route mr-2"></i>Path & AJAX Testing
                </h3>
                <div class="space-y-2">
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-purple-600">
                        <span class="text-sm">Reset password → check console, tidak ada 404</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-purple-600">
                        <span class="text-sm">Toggle status akun → tidak ada error</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-purple-600">
                        <span class="text-sm">Hapus akun → tidak ada error</span>
                    </label>
                    <label class="flex items-start gap-2">
                        <input type="checkbox" class="mt-1 rounded text-purple-600">
                        <span class="text-sm">Edit/Simpan akun → tidak ada error</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <a href="src/auth/login.php" class="bg-blue-500 hover:bg-blue-600 text-white rounded-lg p-4 text-center transition shadow-lg">
                <i class="fas fa-sign-in-alt text-2xl mb-2 block"></i>
                <span class="font-semibold">Login Page</span>
            </a>
            <a href="dashboard.php?page=account" class="bg-green-500 hover:bg-green-600 text-white rounded-lg p-4 text-center transition shadow-lg">
                <i class="fas fa-users-cog text-2xl mb-2 block"></i>
                <span class="font-semibold">Account Handler</span>
            </a>
            <a href="RESET-PASSWORD-FIX.md" target="_blank" class="bg-purple-500 hover:bg-purple-600 text-white rounded-lg p-4 text-center transition shadow-lg">
                <i class="fas fa-book text-2xl mb-2 block"></i>
                <span class="font-semibold">Documentation</span>
            </a>
        </div>

        <!-- File Status -->
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fas fa-file-code"></i> File Status
            </h2>
            
            <div class="space-y-2">
                <?php
                $files = [
                    'src/action/account-handler-resetpw.php' => 'Handler reset password (NEW)',
                    'src/auth/forgot-password-handler.php' => 'Handler forgot password (NEW)',
                    'src/auth/reset-password.php' => 'Halaman reset password (NEW)',
                    'src/pages/account-handler.php' => 'Fixed path absolut (UPDATED)',
                    'src/auth/login.php' => 'Tambah forgot password link (UPDATED)'
                ];
                
                foreach ($files as $file => $desc) {
                    $exists = file_exists($file);
                    $color = $exists ? 'green' : 'red';
                    $icon = $exists ? 'check-circle' : 'times-circle';
                    echo "<div class='flex items-center gap-2 text-{$color}-600'>";
                    echo "<i class='fas fa-{$icon}'></i>";
                    echo "<span class='text-sm'><strong>{$file}</strong> - {$desc}</span>";
                    echo "</div>";
                }
                ?>
            </div>
        </div>

        <!-- Test Database Connection -->
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fas fa-database"></i> Database Status
            </h2>
            
            <?php
            try {
                require_once 'src/config/database.php';
                echo "<div class='text-green-600 flex items-center gap-2'>";
                echo "<i class='fas fa-check-circle'></i>";
                echo "<span>Database connection: <strong>SUCCESS</strong></span>";
                echo "</div>";
                
                // Check password_reset_tokens table
                $stmt = $pdo->query("SHOW TABLES LIKE 'password_reset_tokens'");
                if ($stmt->rowCount() > 0) {
                    echo "<div class='text-green-600 flex items-center gap-2 mt-2'>";
                    echo "<i class='fas fa-check-circle'></i>";
                    echo "<span>Table password_reset_tokens: <strong>EXISTS</strong></span>";
                    echo "</div>";
                } else {
                    echo "<div class='text-yellow-600 flex items-center gap-2 mt-2'>";
                    echo "<i class='fas fa-info-circle'></i>";
                    echo "<span>Table password_reset_tokens: <strong>WILL BE CREATED ON FIRST USE</strong></span>";
                    echo "</div>";
                }
                
                // Check users table has password column
                $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'password'");
                if ($stmt->rowCount() > 0) {
                    echo "<div class='text-green-600 flex items-center gap-2 mt-2'>";
                    echo "<i class='fas fa-check-circle'></i>";
                    echo "<span>Users table has password column: <strong>OK</strong></span>";
                    echo "</div>";
                }
                
            } catch (Exception $e) {
                echo "<div class='text-red-600 flex items-center gap-2'>";
                echo "<i class='fas fa-times-circle'></i>";
                echo "<span>Database connection: <strong>FAILED</strong></span>";
                echo "</div>";
                echo "<div class='text-sm text-red-500 mt-2'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
            }
            ?>
        </div>

        <!-- Back to Tools -->
        <div class="mt-6 text-center">
            <a href="index.php" class="inline-block bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white px-6 py-3 rounded-lg font-semibold transition shadow-lg">
                <i class="fas fa-arrow-left mr-2"></i> Back to Home
            </a>
        </div>
    </div>

    <script>
        // Auto-save checkbox state
        document.querySelectorAll('input[type="checkbox"]').forEach(cb => {
            const key = 'test_' + cb.parentElement.textContent.trim().substring(0, 50);
            cb.checked = localStorage.getItem(key) === 'true';
            cb.addEventListener('change', function() {
                localStorage.setItem(key, this.checked);
            });
        });
    </script>
</body>
</html>
