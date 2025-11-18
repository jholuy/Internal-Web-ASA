<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/src/includes/auth.php';
require_once __DIR__ . '/src/config/database.php';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$resolvedTheme = (($user['theme'] ?? ($_SESSION['theme'] ?? 'light')) === 'dark') ? 'dark' : 'light';
?>

<!DOCTYPE html>
<html lang="en" class="<?= $resolvedTheme === 'dark' ? 'dark' : '' ?>" data-theme="<?= $resolvedTheme ?>">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5, user-scalable=yes" />
    <meta name="theme-mode" content="<?= htmlspecialchars($resolvedTheme) ?>" />
    <meta name="theme-color" content="<?= $resolvedTheme === 'dark' ? '#0f172a' : '#ffffff' ?>" />
    <meta name="supported-color-schemes" content="<?= $resolvedTheme === 'dark' ? 'dark' : 'light' ?>" />
    <meta name="color-scheme" content="<?= $resolvedTheme === 'dark' ? 'dark' : 'light' ?>" />
    <meta name="apple-mobile-web-app-status-bar-style" content="<?= $resolvedTheme === 'dark' ? 'black-translucent' : 'default' ?>" />
    <link rel="icon" type="image/png" href="./public/assets/images/logo.png">
    <title>Dashboard • PT. Artha Solusi Aditama</title>
    <script src="./public/assets/js/theme-manager.js"></script>
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>body{font-family:'Inter',sans-serif;}</style>
    <script>
        if (window.ThemeManager) {
            ThemeManager.syncWithServer('<?= htmlspecialchars($resolvedTheme) ?>');
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-900 dark:text-white">

<?php require __DIR__ . '/src/includes/sidebar.php'; ?>

<div class="flex flex-col md:ml-64 min-h-screen">
    <?php require __DIR__ . '/src/includes/header.php'; ?>
    
    <main class="flex-1 p-6 mt-[72px] bg-white dark:bg-slate-900" id="content">
        <?php
        $page = $_GET['page'] ?? 'dashboard';
        $allowed_pages = [
            'dashboard' => 'src/pages/dashboard-content.php',
            'inbox' => 'src/controllers/Inbox.php',
            'profile' => 'src/accounts/profile.php',
            'settings' => 'src/accounts/settings.php',
            'absence' => 'src/pages/attendance.php',
            'report' => 'src/pages/report.php',
            'tools' => 'src/pages/tools.php',
            'holidays' => 'src/pages/holiday-management.php',
            'gps' => 'src/pages/gps-management.php',
            'account' => 'src/pages/account-handler.php',
            'admin' => 'src/pages/admin-dashboard.php',
            'attendance-reset' => 'src/pages/attendance-reset.php',
            'absen-list' => 'src/dashboard/absent-list.php',
            'tool-history' => 'src/dashboard/history-tools.php',
            'check-monthly-tools' => 'src/dashboard/check_monthly_tools.php',
            'schedules' => 'src/controllers/Schedules.php'
        ];

        if (isset($allowed_pages[$page]) && file_exists(__DIR__ . '/' . $allowed_pages[$page])) {
            include __DIR__ . '/' . $allowed_pages[$page];
        } else {
            echo "<h1 class='text-xl font-bold'>Halaman tidak ditemukan.</h1>";
        }
        ?>
    </main>
    <?php require __DIR__ . '/src/includes/footer.php'; ?>
</div>

<script>
window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
        window.location.reload();
    }
});

const pageMap = {
    'dashboard': 'src/pages/dashboard-content.php',
    'inbox': 'src/controllers/Inbox.php',
    'absence': 'src/pages/attendance.php',
    'report': 'src/pages/report.php',
    'tools': 'src/pages/tools.php',
    'holidays': 'src/pages/holiday-management.php',
    'gps': 'src/pages/gps-management.php',
    'account': 'src/pages/account-handler.php',
    'profile': 'src/accounts/profile.php',
    'settings': 'src/accounts/settings.php',
    'admin': 'src/pages/admin-dashboard.php',
    'attendance-reset': 'src/pages/attendance-reset.php',
    'absen-list': 'src/dashboard/absent-list.php',
    'tool-history': 'src/dashboard/history-tools.php',
    'check-monthly-tools': 'src/dashboard/check_monthly_tools.php',
    'schedules': 'src/controllers/Schedules.php'
};

const fullReloadPages = new Set(['tools','account','absence','report','profile','check-monthly-tools','absen-list','holidays','gps','schedules','tool-history']);

const currentPage = new URLSearchParams(window.location.search).get('page') || 'dashboard';
const contentUrl = pageMap[currentPage] || pageMap['dashboard'];

function buildContentFetchUrl(basePath, sourceSearch) {
    const params = new URLSearchParams(sourceSearch);
    params.delete('page');
    const query = params.toString();
    return query ? `${basePath}?${query}` : basePath;
}

// Debug logging
console.log('Current page:', currentPage);
console.log('Content URL:', contentUrl);
console.log('Is full reload page:', fullReloadPages.has(currentPage));
console.log('Full reload pages list:', Array.from(fullReloadPages));
console.log('Checking specific:', fullReloadPages.has('absen-list'));

if (!fullReloadPages.has(currentPage) && (currentPage !== 'tools' || !document.querySelector('#tab-company'))) {
    console.log('Fetching content via AJAX for page:', currentPage);
    const initialFetchUrl = buildContentFetchUrl(contentUrl, window.location.search);
    fetch(initialFetchUrl)
    .then(res => res.text())
    .then(data => {
        document.getElementById('content').innerHTML = data;
        setSidebarActive();
        bindAjaxLinks();
        
        if (currentPage === 'tools' && typeof initToolsPageEvents === 'function') {
            initToolsPageEvents();
        }
    })
    .catch(err => {
        console.error('Failed to load content:', err);
    });
} else {
    console.log('Skipping AJAX fetch for full reload page:', currentPage);
    setSidebarActive();
    bindAjaxLinks();
    
}

function setSidebarActive() {
    const currentPage = new URLSearchParams(window.location.search).get('page') || 'dashboard';
    document.querySelectorAll('.ajax-link').forEach(link => {
        const url = new URL(link.href, window.location.origin);
        const linkPage = url.searchParams.get('page') || 'dashboard';
        
        link.classList.remove('bg-blue-700', 'text-white');
        
        if (linkPage === currentPage) {
            link.classList.add('bg-blue-700', 'text-white');
        }
    });
}

function bindAjaxLinks() {
    document.querySelectorAll('.ajax-link').forEach(link => {
        link.onclick = function(e) {
            const url = new URL(this.href, window.location.origin);
            const clickedPage = url.searchParams.get('page') || 'dashboard';
            const currentPage = new URLSearchParams(window.location.search).get('page') || 'dashboard';
            
            if (clickedPage === currentPage) {
                e.preventDefault();
                return false;
            }
            

            if (fullReloadPages.has(clickedPage)) {
                return; 
            }
            
            e.preventDefault();
            
            let contentUrl = pageMap[clickedPage] || pageMap['dashboard'];
            
            const fetchUrl = buildContentFetchUrl(contentUrl, url.search);
            fetch(fetchUrl)
            .then(res => res.text())
            .then(data => {
                let title = null;
                const titleMatch = data.match(/<title>(.*?)<\/title>/is);
                if (titleMatch && titleMatch[1]) {
                    title = titleMatch[1].trim();
                }
                
                document.getElementById('content').innerHTML = data;
                window.history.pushState({}, '', this.href);
                setSidebarActive();
                bindAjaxLinks();
                bindModalEvents();
                
                executeScriptsInContent();
                
                if (title) {
                    document.title = title;
                } else {
                    document.title = 'PT. Artha Solusi Aditama';
                }
            });
        };
    });
}

setSidebarActive();
bindAjaxLinks();

window.addEventListener('popstate', function() {
    setSidebarActive();
    bindAjaxLinks();
});

function bindModalEvents() {
    if (typeof initProfileModal === 'function') {
        return; 
    }
    
    const modal = document.getElementById('editProfileModal');
    const openBtn = document.getElementById('openEditProfileModal');
    const closeBtn = document.getElementById('closeEditProfileModal');
    
    if (openBtn && modal) {
        openBtn.onclick = function(e){ e.preventDefault(); modal.style.display = 'flex'; document.body.style.overflow = 'hidden'; };
    }
    
    if (closeBtn && modal) {
        closeBtn.onclick = function(){ modal.style.display = 'none'; document.body.style.overflow = ''; };
    }
    
    if (modal) {
        modal.onclick = function(e){ if (e.target === this) { this.style.display = 'none'; document.body.style.overflow = ''; } };
    }
    
    const avatarTrigger = document.getElementById('profileAvatar');
    const avatarModal = document.getElementById('avatarViewModal');
    const avatarModalImg = document.getElementById('avatarViewImg');
    
    if (avatarTrigger && avatarModal && avatarModalImg) {
        avatarTrigger.onclick = function(e){ e.preventDefault?.(); avatarModalImg.src = this.src; avatarModal.style.display = 'flex'; document.body.style.overflow = 'hidden'; };
        avatarModal.onclick = function(e){ if (e.target === this) { avatarModal.style.display = 'none'; document.body.style.overflow = ''; } };
        document.addEventListener('keydown', function(ev){ if (ev.key === 'Escape' && avatarModal.style.display === 'flex') { avatarModal.style.display = 'none'; document.body.style.overflow = ''; } });
    }
}

bindModalEvents();

function executeScriptsInContent() {
    const content = document.getElementById('content');
    if (!content) return;
    
    const scripts = content.querySelectorAll('script');
    scripts.forEach(script => {
        if (script.src) {
            const newScript = document.createElement('script');
            newScript.src = script.src;
            newScript.async = false;
            document.head.appendChild(newScript);
        } else {
            try {
                eval(script.textContent);
            } catch (e) {
                console.error('Error executing script:', e);
            }
        }
    });
}

window.previewAvatar = function(e) {
    const file = e.target.files[0];
    if(file){
        const filenameElement = document.getElementById('avatarFilename');
        if (filenameElement) {
            filenameElement.textContent = file.name;
        }
        const reader = new FileReader();
        reader.onload = function(ev){
            const previewElement = document.getElementById('modalPreviewAvatar');
            if (previewElement) {
                previewElement.src = ev.target.result;
            }
        };
        reader.readAsDataURL(file);
    }
};

</script>

</body>
</html>