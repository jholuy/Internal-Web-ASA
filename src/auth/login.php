<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika sudah login, langsung redirect ke dashboard sesuai role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'customer') {
        header('Location: ../../dashboard-customer.php');
    } else {
        header('Location: ../../dashboard.php');
    }
    exit;
}

// Untuk menampilkan error di halaman login (tidak carry over antar back/forward)
$error = '';
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require '../config/database.php';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $requested_role = $_POST['role'] ?? '';

    // Validate inputs
    if (empty($username) || empty($password)) {
        $_SESSION['error'] = 'Username dan password harus diisi';
        header('Location: ./login.php');
        exit;
    }

    try {
        // Query untuk mencari user berdasarkan username
        $query = "SELECT id, full_name, username, password, role FROM users 
                  WHERE username = ? AND is_active = 1";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Validasi role
            if ($requested_role === 'customer' && $user['role'] !== 'customer') {
                $_SESSION['error'] = 'Bukan akun customer. Silakan login melalui form karyawan.';
                header('Location: ./login.php');
                exit;
            } else if ($requested_role === 'karyawan' && $user['role'] === 'customer') {
                $_SESSION['error'] = 'Bukan akun karyawan. Silakan login melalui form customer.';
                header('Location: ./login.php');
                exit;
            }

            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['logged_in'] = true;

            // Update last login
            $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = ?";
            $updateStmt = $pdo->prepare($updateQuery);
            $updateStmt->execute([$user['id']]);

            // Redirect ke dashboard sesuai role
            if ($user['role'] === 'customer') {
                header('Location: ../../dashboard-customer.php');
            } else {
                header('Location: ../../dashboard.php');
            }
            exit;
        } else {
            $_SESSION['error'] = 'Username atau password salah';
            header('Location: ./login.php');
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Terjadi kesalahan sistem. Silakan coba lagi nanti.';
        error_log("Login error: " . $e->getMessage());
        header('Location: ./login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login PT. Artha Solusi Aditama</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .card-container {
      background-image: url('../../public/assets/images/hero-section.jpg');
      background-size: cover;
      background-position: center;
    }
    .error-message {
      color: #ef4444;
      background-color: #fee2e2;
      padding: 0.5rem 1rem;
      border-radius: 0.375rem;
      margin-bottom: 1rem;
      display: flex;
      align-items: center;
    }
  </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

<div class="relative w-[900px] h-[500px] rounded-2xl shadow-2xl overflow-hidden card-container">

  <!-- Overlay Panel - Transparan dengan efek glass -->
  <div id="overlay" class="absolute top-0 left-0 w-1/2 h-full bg-white/10 backdrop-blur-sm border-r border-white/20 flex flex-col items-center justify-center p-8 transition-all duration-500 ease-in-out z-10">
    <h2 id="overlay-title" class="text-3xl font-bold mb-4 text-white">Halo, Customer!</h2>
    <p id="overlay-text" class="mb-6 text-center px-4 text-white/90">
      Klik tombol di bawah untuk login sebagai Karyawan
    </p>
    <button id="toggle-btn" class="bg-blue-500 text-white px-6 py-2 rounded-lg font-semibold hover:bg-blue-600 transition">
      Login Karyawan
    </button>
  </div>

  <!-- Form Karyawan (dengan background semi-transparan) -->
  <form id="karyawan-form" method="POST" class="absolute top-0 left-0 w-1/2 h-full p-8 flex flex-col justify-center space-y-6 transition-all duration-500 ease-in-out z-20 bg-white">
    <h2 class="text-2xl font-bold text-gray-800">Login Karyawan</h2>
    <?php if ($error): ?>
      <div class="error-message">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
        </svg>
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>
    <input type="hidden" name="role" value="karyawan" />
    <input type="text" name="username" placeholder="Username" required
           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-400" />
    <input type="password" name="password" placeholder="Password" required
           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-400" />
    <div class="text-right mb-2">
      <a href="javascript:void(0)" onclick="showForgotPassword()" class="text-xs text-blue-600 hover:text-blue-800 hover:underline">Lupa Password?</a>
    </div>
    <button type="submit" class="w-full bg-blue-500 hover:bg-blue-600 text-white py-2 rounded-lg">Masuk</button>
  </form>

  <!-- Form Customer (dengan background semi-transparan) -->
  <form id="customer-form" method="POST" class="absolute top-0 left-1/2 w-1/2 h-full p-8 flex flex-col justify-center space-y-6 transition-all duration-500 ease-in-out z-20 bg-white">
    <h2 class="text-2xl font-bold text-gray-800">Login Customer</h2>
    <?php if ($error): ?>
      <div class="error-message">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
        </svg>
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>
    <input type="hidden" name="role" value="customer" />
    <input type="text" name="username" placeholder="Username Customer" required
           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-400" />
    <input type="password" name="password" placeholder="Password" required
           class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-400" />
    <div class="text-right mb-2">
      <a href="javascript:void(0)" onclick="showForgotPassword()" class="text-xs text-green-600 hover:text-green-800 hover:underline">Lupa Password?</a>
    </div>
    <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white py-2 rounded-lg">Masuk</button>
  </form>

</div>

<!-- Forgot Password Modal -->
<div id="forgotPasswordModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
  <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-8 relative">
    <button onclick="closeForgotPassword()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 transition">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
      </svg>
    </button>
    
    <div class="text-center mb-6">
      <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
        </svg>
      </div>
      <h2 class="text-2xl font-bold text-gray-800">Lupa Password?</h2>
      <p class="text-gray-600 text-sm mt-2">Masukkan username atau email Anda</p>
    </div>

    <form id="forgotPasswordForm" class="space-y-4">
      <div>
        <label class="block text-sm font-semibold text-gray-700 mb-2">Username atau Email</label>
        <input type="text" name="username_or_email" required
               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
               placeholder="Masukkan username atau email">
      </div>

      <div id="forgotPasswordMessage" class="hidden"></div>

      <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg font-semibold transition">
        Kirim Link Reset
      </button>
    </form>

    <div class="mt-6 text-center">
      <p class="text-xs text-gray-500">
        Jika tidak menerima email, silakan hubungi administrator
      </p>
    </div>
  </div>
</div>

<script>
  const overlay = document.getElementById('overlay');
  const btn = document.getElementById('toggle-btn');
  const title = document.getElementById('overlay-title');
  const text = document.getElementById('overlay-text');
  const karyawanForm = document.getElementById('karyawan-form');
  const customerForm = document.getElementById('customer-form');

  let showCustomer = true;

  function toggleForms() {
    showCustomer = !showCustomer;
    
    if (showCustomer) {
      // Tampilkan customer form
      overlay.classList.remove('left-1/2');
      overlay.classList.add('left-0');
      title.textContent = 'Halo, Customer!';
      text.textContent = 'Klik tombol di bawah untuk login sebagai karyawan';
      btn.textContent = 'Login Karyawan';
      btn.classList.remove('bg-green-500', 'hover:bg-green-600');
      btn.classList.add('bg-blue-500', 'hover:bg-blue-600');
      
      karyawanForm.classList.add('opacity-0', '-translate-x-full');
      karyawanForm.classList.remove('opacity-100', 'translate-x-0');
      customerForm.classList.add('opacity-100', 'translate-x-0');
      customerForm.classList.remove('opacity-0', 'translate-x-full');
    } else {
      // Tampilkan karyawan form
      overlay.classList.remove('left-0');
      overlay.classList.add('left-1/2');
      title.textContent = 'Halo, Karyawan!';
      text.textContent = 'Klik tombol di bawah untuk login sebagai Customer';
      btn.textContent = 'Login Customer';
      btn.classList.remove('bg-blue-500', 'hover:bg-blue-600');
      btn.classList.add('bg-green-500', 'hover:bg-green-600');
      
      karyawanForm.classList.add('opacity-100', 'translate-x-0');
      karyawanForm.classList.remove('opacity-0', '-translate-x-full');
      customerForm.classList.add('opacity-0', 'translate-x-full');
      customerForm.classList.remove('opacity-100', 'translate-x-0');
    }
  }

  btn.addEventListener('click', toggleForms);

  window.addEventListener('DOMContentLoaded', () => {
    karyawanForm.classList.add('opacity-0', '-translate-x-full');
    customerForm.classList.add('opacity-100', 'translate-x-0');
  });

  // Forgot Password Modal
  function showForgotPassword() {
    document.getElementById('forgotPasswordModal').classList.remove('hidden');
    document.getElementById('forgotPasswordMessage').classList.add('hidden');
    document.getElementById('forgotPasswordForm').reset();
  }

  function closeForgotPassword() {
    document.getElementById('forgotPasswordModal').classList.add('hidden');
  }

  // Close modal when clicking outside
  document.getElementById('forgotPasswordModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
      closeForgotPassword();
    }
  });

  // Handle forgot password form
  document.getElementById('forgotPasswordForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const messageDiv = document.getElementById('forgotPasswordMessage');
    
    // Disable submit button
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<svg class="animate-spin h-5 w-5 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';
    
    const formData = new FormData(form);
    
    fetch('forgot-password-handler.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.text())
    .then(data => {
      submitBtn.disabled = false;
      submitBtn.innerHTML = 'Kirim Link Reset';
      
      if (data.startsWith('OK')) {
        messageDiv.className = 'bg-blue-50 border-l-4 border-blue-500 p-4 rounded';
        messageDiv.innerHTML = `
          <div class="flex items-start">
            <svg class="w-6 h-6 text-blue-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
            </svg>
            <div class="text-sm text-blue-800">
              <p class="font-semibold mb-2">✅ Request Reset Password Terkirim!</p>
              <p class="mb-2">Permintaan Anda telah dikirim ke administrator untuk diproses.</p>
              <ul class="list-disc list-inside space-y-1 text-xs mt-3">
                <li>Administrator akan mereview request Anda</li>
                <li>Anda akan dihubungi setelah disetujui</li>
                <li>Atau hubungi admin untuk proses lebih cepat</li>
              </ul>
              <p class="mt-3 text-xs font-semibold text-blue-600">
                📞 Hubungi administrator jika urgent
              </p>
            </div>
          </div>
        `;
        messageDiv.classList.remove('hidden');
        form.reset();
      } else {
        messageDiv.className = 'bg-red-50 border-l-4 border-red-500 p-4 rounded';
        messageDiv.innerHTML = `
          <div class="flex items-center">
            <svg class="w-5 h-5 text-red-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
            </svg>
            <p class="text-sm text-red-700">${data.replace('ERROR:', '').trim()}</p>
          </div>
        `;
        messageDiv.classList.remove('hidden');
      }
    })
    .catch(error => {
      submitBtn.disabled = false;
      submitBtn.innerHTML = 'Kirim Link Reset';
      
      messageDiv.className = 'bg-red-50 border-l-4 border-red-500 p-4 rounded';
      messageDiv.innerHTML = `
        <div class="flex items-center">
          <svg class="w-5 h-5 text-red-500 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
          </svg>
          <p class="text-sm text-red-700">Terjadi kesalahan. Silakan coba lagi.</p>
        </div>
      `;
      messageDiv.classList.remove('hidden');
    });
  });
</script>

</body>
</html>