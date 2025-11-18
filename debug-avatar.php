<?php
// Debug avatar loading
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/avatar.php';

$userId = $_SESSION['user_id'] ?? 1;

echo "<h2>Avatar Debug Tool</h2>";

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "<p>User not found!</p>";
    exit;
}

echo "<h3>User Data:</h3>";
echo "<pre>" . print_r($user, true) . "</pre>";

echo "<h3>Avatar Tests:</h3>";

// Test getAvatarUrl function
$avatarPath = getAvatarUrl($user);
echo "<p><strong>getAvatarUrl result:</strong> " . htmlspecialchars($avatarPath) . "</p>";

// Check if avatar file exists
if (!empty($user['avatar'])) {
    $normalizedPath = ltrim($user['avatar'], './');
    
    // Check localhost vs hosting
    $isLocalhost = (
        $_SERVER['HTTP_HOST'] === 'localhost' || 
        strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false ||
        strpos($_SERVER['HTTP_HOST'], 'xampp') !== false
    );
    
    if ($isLocalhost) {
        $absolutePath = $_SERVER['DOCUMENT_ROOT'] . '/Artha-Solusi-Aditama-web/' . $normalizedPath;
        $webPath = '/Artha-Solusi-Aditama-web/' . $normalizedPath;
    } else {
        $absolutePath = $_SERVER['DOCUMENT_ROOT'] . '/' . $normalizedPath;
        $webPath = '/' . $normalizedPath;
    }
    
    echo "<p><strong>Environment:</strong> " . ($isLocalhost ? 'Localhost' : 'Hosting') . "</p>";
    echo "<p><strong>Document Root:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
    echo "<p><strong>Normalized Path:</strong> " . htmlspecialchars($normalizedPath) . "</p>";
    echo "<p><strong>Absolute File Path:</strong> " . htmlspecialchars($absolutePath) . "</p>";
    echo "<p><strong>Web Path:</strong> " . htmlspecialchars($webPath) . "</p>";
    echo "<p><strong>File Exists:</strong> " . (file_exists($absolutePath) ? 'YES' : 'NO') . "</p>";
    
    if (file_exists($absolutePath)) {
        echo "<p><strong>File Size:</strong> " . filesize($absolutePath) . " bytes</p>";
        echo "<p><strong>File Permissions:</strong> " . substr(sprintf('%o', fileperms($absolutePath)), -4) . "</p>";
    }
    
    echo "<h3>Avatar Image Test:</h3>";
    echo "<img src='" . htmlspecialchars($webPath) . "' alt='Avatar' style='width: 100px; height: 100px; border: 1px solid #ccc;' onerror='this.style.border=\"1px solid red\"; this.alt=\"Failed to load\"'>";
    
} else {
    echo "<p>No avatar set for this user.</p>";
}

echo "<h3>Default Avatar Test:</h3>";
echo "<img src='/Artha-Solusi-Aditama-web/public/assets/images/avatar-default.png' alt='Default Avatar' style='width: 100px; height: 100px; border: 1px solid #ccc;' onerror='this.style.border=\"1px solid red\"; this.alt=\"Default failed to load\"'>";

?>