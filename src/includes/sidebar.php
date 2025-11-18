<?php
// Prevent caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/avatar.php'; 
$avatar_url = getAvatarUrl($user);

$stmt = $pdo->prepare("SELECT id, full_name, username, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Struktur menu baru dengan dropdown
$menus = [
    'dashboard' => [
        'icon' => 'fas fa-home',
        'text' => 'Dashboard',
        'roles' => ['administrator', 'technician_manager', 'sales', 'technician'],
        'link' => 'dashboard.php?page=dashboard',
        'dropdown' => [
            'inbox' => [
                'icon' => 'fas fa-inbox',
                'text' => 'Inbox',
                'link' => 'dashboard.php?page=inbox',
                'roles' => ['administrator', 'technician_manager', 'sales', 'technician']
            ],
            'profile' => [
                'icon' => 'fas fa-user',
                'text' => 'Profile',
                'link' => 'dashboard.php?page=profile',
                'roles' => ['administrator', 'technician_manager', 'sales', 'technician']
            ],
            'settings' => [
                'icon' => 'fas fa-cog',
                'text' => 'Settings',
                'link' => 'dashboard.php?page=settings',
                'roles' => ['administrator', 'technician_manager', 'sales', 'technician']
            ],
            'account' => [
                'icon' => 'fas fa-users-cog',
                'text' => 'Account Handler',
                'link' => 'dashboard.php?page=account',
                'roles' => ['administrator']
            ]
        ]
    ],
    'absence' => [
        'icon' => 'fas fa-user-check',
        'text' => 'Absence',
        'roles' => ['administrator', 'technician_manager', 'sales', 'technician'],
        'link' => 'dashboard.php?page=absence',
        'dropdown' => [
            'absen-list' => [
                'icon' => 'fas fa-list',
                'text' => 'List Absence',
                'link' => 'dashboard.php?page=absen-list',
                'roles' => ['administrator', 'technician_manager', 'sales', 'technician']
            ],
            'holidays' => [
                'icon' => 'fas fa-calendar-alt',
                'text' => 'Holiday Management',
                'link' => 'dashboard.php?page=holidays',
                'roles' => ['administrator']
            ],
            'gps' => [
                'icon' => 'fas fa-map-marker-alt',
                'text' => 'GPS Management',
                'link' => 'dashboard.php?page=gps',
                'roles' => ['administrator']
            ]
        ]
    ],
    'report' => [
        'icon' => 'fas fa-chart-line',
        'text' => 'Report',
        'roles' => ['administrator', 'technician_manager', 'sales', 'technician'],
        'link' => 'dashboard.php?page=report',
        'dropdown' => [
            'schedules' => [
                'icon' => 'fas fa-calendar-check',
                'text' => 'Work Schedule',
                'link' => 'dashboard.php?page=schedules',
                'roles' => ['administrator']
            ]
        ]
    ],
    'tools' => [
        'icon' => 'fas fa-tools',
        'text' => 'Tools',
        'roles' => ['administrator', 'technician_manager', 'technician', 'sales'],
        'link' => 'dashboard.php?page=tools',
        'dropdown' => [
            'tool-history' => [
                'icon' => 'fas fa-history',
                'text' => 'History Tools',
                'link' => 'dashboard.php?page=tool-history',
                'roles' => ['administrator', 'technician_manager', 'technician', 'sales']
            ]
        ]
    ]
];

$currentPage = $_GET['page'] ?? 'dashboard';

// Helper function untuk cek apakah submenu active
function isDropdownActive($dropdown, $currentPage, $userRole) {
    foreach ($dropdown as $key => $item) {
        if (in_array($userRole, $item['roles']) && $key === $currentPage) {
            return true;
        }
    }
    return false;
}
?>

<script src="https://cdn.tailwindcss.com/3.4.17"></script>

<style>
/* Custom Scrollbar for Sidebar */
nav.flex-1::-webkit-scrollbar {
    width: 6px;
}
nav.flex-1::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 10px;
}
nav.flex-1::-webkit-scrollbar-thumb {
    background: rgba(59, 130, 246, 0.5);
    border-radius: 10px;
    transition: background 0.3s ease;
}
nav.flex-1::-webkit-scrollbar-thumb:hover {
    background: rgba(59, 130, 246, 0.8);
}
.dark nav.flex-1::-webkit-scrollbar-track {
    background: rgba(0, 0, 0, 0.2);
}
.dark nav.flex-1::-webkit-scrollbar-thumb {
    background: rgba(96, 165, 250, 0.5);
}
.dark nav.flex-1::-webkit-scrollbar-thumb:hover {
    background: rgba(96, 165, 250, 0.8);
}

.sidebar-dropdown {
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    padding-left: 2rem;
    transition:
        max-height 0.3s cubic-bezier(0.4, 0, 0.2, 1),
        opacity 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    will-change: max-height, opacity;
}
.sidebar-dropdown.open {
    max-height: 500px;
    opacity: 1;
}
.chevron-animated {
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    display: inline-block;
    cursor: pointer;
}
.chevron-animated.rotate {
    transform: rotate(180deg);
}
.menu-row {
    position: relative;
    display: flex;
    align-items: stretch;
}
.menu-link {
    display: block;
    width: 100%;
    padding: 0.75rem 3rem 0.75rem 0.75rem;
    border-radius: 0.5rem;
    text-decoration: none;
    transition: background 0.2s;
}
.menu-link:hover {
    background: rgba(59,130,246,0.18);
}
.menu-chevron {
    position: absolute;
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    z-index: 2;
    background: none;
    border: none;
    height: 24px;
    width: 24px;
    padding: 0;
    margin: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

/* Sidebar Responsive & Slide Animation */
@media (max-width: 767px), (max-height: 500px) {
    #mainSidebar {
        width: 80vw;
        max-width: 320px;
        transition: transform 0.3s cubic-bezier(0.4,0,0.2,1);
        transform: translateX(-100%);
        display: flex !important;
    }
    #mainSidebar.show {
        transform: translateX(0);
    }
    
    #sidebarOverlay {
        display: block !important;
    }
}

@media (min-width: 768px) and (min-height: 501px) {
    #mainSidebar {
        display: flex !important;
        transform: translateX(0) !important;
    }
    
    #sidebarOverlay {
        display: none !important;
    }
}

@media (max-width: 767px), (max-height: 500px) {
    body > div.md\:ml-64 {
        margin-left: 0 !important;
    }
}

.z-60 { z-index: 60; }
.transition-opacity { transition: opacity 0.3s cubic-bezier(0.4,0,0.2,1);}
.opacity-0 { opacity: 0; }
.opacity-100 { opacity: 1;}

/* Sidebar gradient for Light and Dark */
#mainSidebar {
    background: linear-gradient(135deg, #f8fafc 80%, #dbeafe 100%);
    color: #1f2937;
}
.dark #mainSidebar {
    background: linear-gradient(135deg, #0f172a 80%, #1e3a8a 100%);
    color: #ffffff;
}
</style>

<!-- Overlay Blur for Mobile -->
<div id="sidebarOverlay"
     class="fixed inset-0 z-50 bg-black/40 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-300 md:hidden"></div>

<aside id="mainSidebar"
    class="fixed top-0 left-0 h-screen w-64 shadow-lg
    z-60 hidden md:flex flex-col transition-transform duration-300 ease-in-out">
    <!-- Logo -->
    <div class="flex items-center gap-3 px-4 py-5 border-b border-white/10 dark:border-white/10 border-slate-200">
        <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center">
            <img src="./public/assets/images/logo.png" alt="Logo" class="w-8 h-8 object-contain">
        </div>
        <h1 class="text-sm font-semibold text-slate-800 dark:text-white">PT. Artha Solusi Aditama</h1>
    </div>
    
    <!-- User Info -->
    <div class="flex flex-col items-center text-center p-4 border-b border-white/10 dark:border-white/10 border-slate-200">
        <div class="w-16 h-16 rounded-full mb-2 border-2 border-white/20 bg-blue-500 flex items-center justify-center overflow-hidden">
            <img src="<?= $avatar_url ?>" alt="Avatar" class="w-16 h-16 object-cover rounded-full">
        </div>
        <span class="font-medium text-slate-800 dark:text-white"><?= htmlspecialchars($user['full_name']) ?></span>
        <span class="text-xs opacity-80 text-slate-600 dark:text-slate-300"><?= htmlspecialchars($user['role']) ?></span>
    </div>
    
    <!-- Menu -->
    <nav class="flex-1 overflow-y-auto overflow-x-hidden p-3 space-y-1 text-slate-800 dark:text-white scroll-smooth">
        <?php foreach ($menus as $menuKey => $menu): ?>
            <?php if (in_array($user['role'], $menu['roles'])): ?>
                <div>
                    <div class="menu-row w-full">
                        <!-- Main Menu Link -->
                        <?php 
                        // Check if parent menu is active (exact match or has active submenu)
                        $isParentActive = ($currentPage === $menuKey);
                        if (!$isParentActive && isset($menu['dropdown'])) {
                            $isParentActive = isDropdownActive($menu['dropdown'], $currentPage, $user['role']);
                        }
                        ?>
                        <a href="<?= $menu['link'] ?>"
                           class="menu-link ajax-link<?= $isParentActive ? ' bg-blue-700 text-white' : '' ?>"
                           style="position: relative;">
                            <i class="<?= $menu['icon'] ?> w-5 text-blue-400"></i>
                            <span class="ml-4"><?= $menu['text'] ?></span>
                        </a>
                        
                        <?php if (isset($menu['dropdown']) && !empty($menu['dropdown'])): ?>
                            <?php 
                            // Filter dropdown berdasarkan role
                            $visibleDropdown = array_filter($menu['dropdown'], function($item) use ($user) {
                                return in_array($user['role'], $item['roles']);
                            });
                            ?>
                            
                            <?php if (!empty($visibleDropdown)): ?>
                                <!-- Chevron Dropdown Trigger -->
                                <button type="button"
                                    class="menu-chevron dropdown-chevron"
                                    data-target="dropdown-<?= $menuKey ?>"
                                    tabindex="0"
                                    aria-label="<?= $menu['text'] ?> Dropdown"
                                >
                                    <i class="fas fa-chevron-down chevron-animated text-xs<?= isDropdownActive($menu['dropdown'], $currentPage, $user['role']) ? ' rotate' : '' ?>"></i>
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (isset($menu['dropdown']) && !empty($visibleDropdown)): ?>
                        <!-- Dropdown Submenu -->
                        <div id="dropdown-<?= $menuKey ?>"
                            class="sidebar-dropdown<?= isDropdownActive($menu['dropdown'], $currentPage, $user['role']) ? ' open' : '' ?>">
                            <?php foreach ($menu['dropdown'] as $subKey => $subMenu): ?>
                                <?php if (in_array($user['role'], $subMenu['roles'])): ?>
                                    <a href="<?= $subMenu['link'] ?>"
                                        class="ajax-link flex items-center gap-3 p-2 rounded-lg hover:bg-blue-500/30 transition <?= $currentPage === $subKey ? 'bg-blue-700 text-white' : '' ?>">
                                        <i class="<?= $subMenu['icon'] ?> w-4 text-blue-400"></i>
                                        <span><?= $subMenu['text'] ?></span>
                                    </a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Dropdown toggle untuk semua menu
    const chevronButtons = document.querySelectorAll('.dropdown-chevron');
    
    chevronButtons.forEach(chevronBtn => {
        const targetId = chevronBtn.getAttribute('data-target');
        const dropdown = document.getElementById(targetId);
        const icon = chevronBtn.querySelector('.chevron-animated');
        
        if (!dropdown || !icon) return;
        
        let open = dropdown.classList.contains('open');
        
        chevronBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            open = !open;
            
            if (open) {
                dropdown.classList.add('open');
                icon.classList.add('rotate');
                chevronBtn.setAttribute('aria-expanded', 'true');
            } else {
                dropdown.classList.remove('open');
                icon.classList.remove('rotate');
                chevronBtn.setAttribute('aria-expanded', 'false');
            }
        });
    });

    // Sidebar mobile slide/blur with ANIMATION
    const sidebar = document.getElementById('mainSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const hamburger = document.getElementById('sidebarToggle');
    let sidebarOpen = false;
    
    // Helper to detect mobile
    function isMobile() {
        return window.innerWidth < 768;
    }

    function openSidebar() {
        if (!isMobile()) return;
        sidebar.classList.remove('hidden');
        void sidebar.offsetWidth;
        sidebar.classList.add('show', 'flex');
        overlay.classList.remove('pointer-events-none');
        overlay.classList.add('opacity-100');
        overlay.classList.remove('opacity-0');
        document.body.style.overflow = 'hidden';
        sidebarOpen = true;
    }
    
    function closeSidebar() {
        if (!isMobile()) return;
        sidebar.classList.remove('show');
        overlay.classList.remove('opacity-100');
        overlay.classList.add('opacity-0');
        sidebarOpen = false;
        setTimeout(() => {
            sidebar.classList.add('hidden');
            sidebar.classList.remove('flex');
            overlay.classList.add('pointer-events-none');
            document.body.style.overflow = '';
        }, 300);
    }
    
    hamburger?.addEventListener('click', openSidebar);
    overlay?.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', function(e) { 
        if (e.key === "Escape" && sidebarOpen) closeSidebar(); 
    });

    // Responsive reset
    window.addEventListener('resize', function () {
        if (!isMobile()) {
            sidebar.classList.remove('hidden', 'show');
            sidebar.classList.add('flex');
            overlay.classList.add('pointer-events-none', 'opacity-0');
            overlay.classList.remove('opacity-100');
            document.body.style.overflow = '';
            sidebarOpen = false;
        } else if (!sidebarOpen) {
            sidebar.classList.add('hidden');
            sidebar.classList.remove('flex', 'show');
            overlay.classList.add('pointer-events-none', 'opacity-0');
            overlay.classList.remove('opacity-100');
            document.body.style.overflow = '';
        }
    });
});
</script>