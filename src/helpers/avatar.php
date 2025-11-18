<?php
function getAvatarUrl($user) {
    $baseAvatarPath = './public/assets/uploads/avatar/';
    $baseImagePath = './public/assets/images/';
    
    // Cek validitas path avatar user (hanya file hasil upload avatar)
    if (!empty($user['avatar'])) {
        $avatarPath = $user['avatar'];
        
        // Normalisasi path - hapus ./ di awal jika ada
        $normalizedPath = ltrim($avatarPath, './');
        
        // Cek pattern avatar yang valid
        if (preg_match('#^public/assets/uploads/avatar/\d+/avatar-\d+-[a-f0-9]{12}\.(jpg|jpeg|png|webp)$#i', $normalizedPath)) {
            // Deteksi environment (localhost vs hosting)
            $isLocalhost = (
                $_SERVER['HTTP_HOST'] === 'localhost' || 
                strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false ||
                strpos($_SERVER['HTTP_HOST'], 'xampp') !== false
            );
            
            if ($isLocalhost) {
                // Localhost - gunakan path dengan /Artha-Solusi-Aditama-web
                $absolutePath = $_SERVER['DOCUMENT_ROOT'] . '/Artha-Solusi-Aditama-web/' . $normalizedPath;
            } else {
                // Hosting - path langsung dari document root
                $absolutePath = $_SERVER['DOCUMENT_ROOT'] . '/' . $normalizedPath;
            }
            
            // Debug log untuk troubleshooting
            error_log("Avatar check - Path: $avatarPath, Normalized: $normalizedPath, Absolute: $absolutePath, Exists: " . (file_exists($absolutePath) ? 'YES' : 'NO'));
            
            if (file_exists($absolutePath)) {
                return $avatarPath;
            }
        }
    }
    
    // Default avatar berdasarkan gender
    $default_male = $baseImagePath . 'avatar-male.png';
    $default_female = $baseImagePath . 'avatar-female.png';
    $default_neutral = $baseImagePath . 'avatar-default.png';
    
    if (!isset($user['gender']) || empty($user['gender'])) {
        return $default_neutral;
    }
    
    return (strtolower($user['gender']) === 'female') ? $default_female : $default_male;
}
?>