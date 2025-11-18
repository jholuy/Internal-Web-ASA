<?php
require_once __DIR__ . './../includes/auth.php';
require_once __DIR__ . './../config/database.php';
require_once __DIR__ . './../helpers/avatar.php';


$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$birthdaysToday = [];
try {
  $birthdayStmt = $pdo->prepare("
    SELECT id, username, full_name, birth_date
    FROM users
    WHERE is_active = 1
      AND birth_date IS NOT NULL
      AND DATE_FORMAT(birth_date, '%m-%d') = DATE_FORMAT(CURDATE(), '%m-%d')
    ORDER BY full_name ASC
  ");
  $birthdayStmt->execute();
  $birthdaysToday = $birthdayStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $birthdayError) {
  $birthdaysToday = [];
}

$todayBirthdayLabel = date('d F Y');
if (class_exists('IntlDateFormatter')) {
  try {
    $formatter = new IntlDateFormatter('id_ID', IntlDateFormatter::LONG, IntlDateFormatter::NONE, 'Asia/Jakarta');
    $todayBirthdayLabel = $formatter->format(new DateTime('now', new DateTimeZone('Asia/Jakarta')));
  } catch (Throwable $formatterError) {
    $todayBirthdayLabel = date('d F Y');
  }
}

$avatar_url = getAvatarUrl($user);

$roleStr = strtolower(trim($_SESSION['role'] ?? ''));
$isAdmin = $roleStr && preg_match('/admin|administrator/', $roleStr);
if ($isAdmin) {
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM tool_permits WHERE status = 'pending'");
  $stmt->execute();
  $pending_loans = (int)$stmt->fetchColumn();
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'");
  $stmt->execute();
  $pending_leaves = (int)$stmt->fetchColumn();
  
  $pending_password_resets = 0;
  try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending'");
    $stmt->execute();
    $pending_password_resets = (int)$stmt->fetchColumn();
  } catch (Exception $e) {
    $pending_password_resets = 0;
  }
  
  $pending_notifications = $pending_loans + $pending_leaves + $pending_password_resets;
  
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE status IN ('approved', 'rejected') AND decided_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
  $stmt->execute();
  $recent_processed = (int)$stmt->fetchColumn();
} else {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM tool_permits 
        WHERE status = 'pending' 
        AND to_user_id = ?
        AND permit_type IN ('handover', 'return')
    ");
    $stmt->execute([$_SESSION['user_id']]);
  $pending_loans = (int)$stmt->fetchColumn();
  $pending_notifications = $pending_loans;
  $recent_processed = 0;
}

$overdue_warning_count = 0;
if ($isAdmin) {
  $overdueQuery = "
    SELECT COUNT(*) AS overdue_total
    FROM tool_permits tp
    JOIN tools t ON t.id = tp.tool_id
    JOIN users uto ON uto.id = tp.to_user_id
    WHERE tp.status = 'approved'
      AND tp.permit_type IN ('loan', 'handover')
      AND t.tool_type = 'company'
      AND t.current_status IN ('Loan', 'Handover', 'Project')
      AND uto.role = 'technician'
      AND uto.is_active = 1
      AND TIMESTAMPDIFF(HOUR, COALESCE(tp.start_date, tp.approved_at, tp.created_at), NOW()) > 72
      AND tp.id = (
        SELECT tp2.id
        FROM tool_permits tp2
        WHERE tp2.tool_id = tp.tool_id
        AND tp2.status = 'approved'
        AND tp2.permit_type IN ('loan', 'handover')
        ORDER BY COALESCE(tp2.approved_at, tp2.created_at) DESC, tp2.id DESC
        LIMIT 1
      )
  ";

  try {
    $stmt = $pdo->prepare($overdueQuery);
    $stmt->execute();
    $overdue_warning_count = (int)($stmt->fetchColumn() ?: 0);
  } catch (Throwable $overdueEx) {
    $overdue_warning_count = 0;
  }
} else {
  $overdueQuery = "
    SELECT COUNT(*) AS overdue_total
    FROM tool_permits tp
    JOIN tools t ON t.id = tp.tool_id
    JOIN users uto ON uto.id = tp.to_user_id
    WHERE tp.status = 'approved'
      AND tp.permit_type IN ('loan', 'handover')
      AND t.tool_type = 'company'
      AND t.current_status IN ('Loan', 'Handover', 'Project')
      AND tp.to_user_id = ?
      AND uto.role = 'technician'
      AND uto.is_active = 1
      AND TIMESTAMPDIFF(HOUR, COALESCE(tp.start_date, tp.approved_at, tp.created_at), NOW()) > 72
      AND tp.id = (
        SELECT tp2.id
        FROM tool_permits tp2
        WHERE tp2.tool_id = tp.tool_id
        AND tp2.status = 'approved'
        AND tp2.permit_type IN ('loan', 'handover')
        ORDER BY COALESCE(tp2.approved_at, tp2.created_at) DESC, tp2.id DESC
        LIMIT 1
      )
  ";

  try {
    $stmt = $pdo->prepare($overdueQuery);
    $stmt->execute([$_SESSION['user_id']]);
    $overdue_warning_count = (int)($stmt->fetchColumn() ?: 0);
  } catch (Throwable $overdueEx) {
    $overdue_warning_count = 0;
  }
}

$header_notification_total = ($pending_notifications ?? 0) + $overdue_warning_count;
$has_overdue_warning = $overdue_warning_count > 0;
$serverTheme = (($user['theme'] ?? ($_SESSION['theme'] ?? 'light')) === 'dark') ? 'dark' : 'light';
?>

<!-- Global Fonts & Tailwind -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="./public/assets/css/style.css">
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<script>
(function(){
  var theme = <?= json_encode($serverTheme) ?>;
  var html = document.documentElement;
  html.setAttribute('data-theme', theme);
  if (theme === 'dark') {
    html.classList.add('dark');
  } else {
    html.classList.remove('dark');
  }
})();
</script>
<style>
select option {
  background-color: #ffffff !important;
  color: #0f172a !important;
}
.dark select option {
  background-color: rgb(30 41 59) !important;
  color: #ffffff !important;
}
.notification-count {
  position: absolute;
  top: -6px;
  right: -6px;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 999px;
  background: #ef4444;
  color: #fff;
  font-size: 0.7rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  line-height: 1;
  box-shadow: 0 2px 6px rgba(239, 68, 68, 0.4);
}

/* Theme-aware overrides so inputs stay readable regardless of device forcing dark mode */
html[data-theme="light"] body {
  background-color: #f8fafc !important;
  color: #0f172a !important;
}

html[data-theme="dark"] body {
  background-color: #0f172a !important;
  color: #e2e8f0 !important;
}

html[data-theme="light"] input,
html[data-theme="light"] select,
html[data-theme="light"] textarea,
html[data-theme="light"] .input-like {
  background-color: #ffffff !important;
  color: #0f172a !important;
  border-color: #cbd5f5 !important;
}

html[data-theme="dark"] input,
html[data-theme="dark"] select,
html[data-theme="dark"] textarea,
html[data-theme="dark"] .input-like {
  background-color: #1e293b !important;
  color: #f8fafc !important;
  border-color: #334155 !important;
}

html[data-theme="light"] input::placeholder,
html[data-theme="light"] textarea::placeholder {
  color: #94a3b8;
}

html[data-theme="dark"] input::placeholder,
html[data-theme="dark"] textarea::placeholder {
  color: #cbd5f5;
}

html[data-theme="dark"] select option {
  background-color: #1e293b !important;
  color: #f8fafc !important;
}

/* Normalize most common utility classes when user toggles dark mode */
html[data-theme="dark"] .bg-white,
html[data-theme="dark"] .bg-slate-50,
html[data-theme="dark"] .bg-slate-100,
html[data-theme="dark"] .bg-blue-50,
html[data-theme="dark"] .bg-slate-200 {
  background-color: #111827 !important;
  color: #e2e8f0 !important;
}

html[data-theme="dark"] .border-slate-200,
html[data-theme="dark"] .border-gray-200,
html[data-theme="dark"] .border-slate-300 {
  border-color: #334155 !important;
}

html[data-theme="dark"] .text-slate-800,
html[data-theme="dark"] .text-slate-700,
html[data-theme="dark"] .text-gray-800,
html[data-theme="dark"] .text-gray-700,
html[data-theme="dark"] .text-black {
  color: #e2e8f0 !important;
}

html[data-theme="light"] .dark\:bg-slate-900,
html[data-theme="light"] .dark\:bg-slate-800,
html[data-theme="light"] .dark\:bg-slate-700 {
  background-color: inherit !important;
}

html[data-theme="light"] .dark\:text-white,
html[data-theme="light"] .dark\:text-slate-200,
html[data-theme="light"] .dark\:text-slate-300 {
  color: inherit !important;
}

.birthday-strip {
  position: relative;
  z-index: 1;
  margin: 2.5rem auto 0;
  width: min(96vw, 820px);
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.9);
  border: 1px solid rgba(148, 163, 184, 0.35);
  box-shadow: 0 12px 32px rgba(15, 23, 42, 0.18);
  backdrop-filter: blur(14px);
  padding: 0.9rem 1.2rem;
  color: #0f172a;
}

.dark .birthday-strip {
  background: rgba(15, 23, 42, 0.92);
  border-color: rgba(148, 163, 184, 0.25);
  box-shadow: 0 12px 32px rgba(15, 23, 42, 0.45);
  color: #e2e8f0;
}

.birthday-strip__title {
  font-weight: 600;
  font-size: 0.95rem;
  letter-spacing: -0.01em;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.birthday-strip__date {
  font-size: 0.82rem;
  font-weight: 500;
  color: #64748b;
}

.dark .birthday-strip__date {
  color: #cbd5e1;
}

.birthday-strip__list {
  margin-top: 0.5rem;
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.birthday-strip__link {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.4rem 0.75rem;
  border-radius: 999px;
  background: rgba(37, 99, 235, 0.08);
  color: #1d4ed8;
  font-size: 0.87rem;
  font-weight: 500;
  text-decoration: none;
  transition: background 0.15s ease, color 0.15s ease;
}

.birthday-strip__link:hover {
  background: rgba(37, 99, 235, 0.16);
  color: #1d4ed8;
}

.dark .birthday-strip__link {
  background: rgba(96, 165, 250, 0.14);
  color: #bfdbfe;
}

.dark .birthday-strip__link:hover {
  background: rgba(96, 165, 250, 0.24);
  color: #e0f2fe;
}

.birthday-strip__username {
  font-size: 0.78rem;
  color: #64748b;
}

.dark .birthday-strip__username {
  color: #cbd5f5;
}

.birthday-strip__empty {
  margin-top: 0.45rem;
  font-size: 0.86rem;
  color: #475569;
}

.dark .birthday-strip__empty {
  color: #94a3b8;
}

.birthday-strip__close {
  position: absolute;
  top: 0.35rem;
  right: 0.4rem;
  border: none;
  background: transparent;
  color: inherit;
  cursor: pointer;
  font-size: 1rem;
  padding: 0.25rem;
  border-radius: 999px;
  opacity: 0.7;
  transition: opacity 0.15s ease;
}

.birthday-strip__close:hover {
  opacity: 1;
}

html[data-theme="light"] [data-theme-container] {
  background: #ffffff !important;
  color: #0f172a !important;
}

html[data-theme="dark"] [data-theme-container] {
  background: linear-gradient(145deg, #0f172a, #1e293b) !important;
  color: #e2e8f0 !important;
}

.notification-count.alert {
  background: #f97316;
  box-shadow: 0 0 0 rgba(249, 115, 22, 0.45);
  animation: badgePulse 1.5s ease-out infinite;
}

#notification-btn.bell-alert i {
  animation: bellSwing 1.6s ease-in-out infinite;
  transform-origin: top center;
}

.notification-warning-icon {
  width: 42px;
  height: 42px;
  border-radius: 14px;
  background: rgba(249, 115, 22, 0.18);
  color: #ea580c;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.2rem;
  font-weight: 700;
  animation: badgePulse 1.6s ease-out infinite;
}

.birthday-thread-modal {
  position: fixed;
  inset: 0;
  display: none;
  align-items: center;
  justify-content: center;
  background: rgba(15, 23, 42, 0.55);
  z-index: 99998;
  padding: 16px;
}

.birthday-thread-card {
  width: min(720px, 95vw);
  max-height: 90vh;
  background: #fff;
  color: #0f172a;
  border-radius: 18px;
  box-shadow: 0 18px 48px rgba(15, 23, 42, 0.35);
  display: flex;
  flex-direction: column;
  position: relative;
  padding: 28px 24px 20px 24px;
}

.dark .birthday-thread-card {
  background: #0f172a;
  color: #e2e8f0;
  box-shadow: 0 18px 48px rgba(15, 23, 42, 0.6);
}

.birthday-thread-close {
  position: absolute;
  top: 14px;
  right: 16px;
  border: none;
  background: transparent;
  color: inherit;
  font-size: 1.6rem;
  cursor: pointer;
  opacity: 0.7;
  transition: opacity 0.2s ease;
}

.birthday-thread-close:hover {
  opacity: 1;
}

.birthday-thread-title {
  font-size: 1.35rem;
  font-weight: 600;
  margin-bottom: 18px;
}

.birthday-thread-users {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 16px;
}

.birthday-thread-user {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  border: none;
  border-radius: 999px;
  background: #e0f2fe;
  color: #1d4ed8;
  padding: 6px 12px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: background 0.15s ease, transform 0.15s ease;
}

.birthday-thread-user:hover {
  background: #bfdbfe;
  transform: translateY(-1px);
}

.birthday-thread-user-active {
  background: #2563eb;
  color: #fff;
}

.dark .birthday-thread-user {
  background: rgba(59, 130, 246, 0.18);
  color: #bfdbfe;
}

.dark .birthday-thread-user:hover {
  background: rgba(96, 165, 250, 0.28);
}

.dark .birthday-thread-user-active {
  background: #3b82f6;
  color: #fff;
}

.birthday-thread-messages {
  flex: 1 1 auto;
  overflow-y: auto;
  padding-right: 4px;
  margin-bottom: 18px;
}

.birthday-thread-empty {
  font-size: 0.92rem;
  color: #64748b;
  text-align: center;
  margin-bottom: 16px;
}

.dark .birthday-thread-empty {
  color: #cbd5e1;
}

.birthday-thread-message {
  border-radius: 14px;
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  padding: 12px 14px;
  margin-bottom: 12px;
}

.dark .birthday-thread-message {
  border-color: #1e293b;
  background: rgba(15, 23, 42, 0.9);
}

.birthday-thread-replies {
  margin-left: 28px;
  padding-left: 12px;
  border-left: 1px solid rgba(37, 99, 235, 0.2);
}

.dark .birthday-thread-replies {
  border-left-color: rgba(148, 163, 184, 0.35);
}

.birthday-thread-message-header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 8px;
}

.birthday-thread-message-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #bfdbfe;
}

.dark .birthday-thread-message-avatar {
  border-color: rgba(147, 197, 253, 0.6);
}

.birthday-thread-message-meta {
  display: flex;
  flex-direction: column;
  font-size: 0.85rem;
  color: #475569;
}

.dark .birthday-thread-message-meta {
  color: #94a3b8;
}

.birthday-thread-message-body {
  font-size: 0.95rem;
  color: #1f2937;
  margin-bottom: 8px;
  white-space: pre-wrap;
}

.dark .birthday-thread-message-body {
  color: #e2e8f0;
}

.birthday-thread-message-actions {
  display: flex;
  gap: 12px;
  font-size: 0.82rem;
}

.birthday-thread-reply-btn {
  border: none;
  background: transparent;
  color: #2563eb;
  cursor: pointer;
  padding: 0;
}

.birthday-thread-reply-btn:hover {
  text-decoration: underline;
}

.dark .birthday-thread-reply-btn {
  color: #93c5fd;
}

.birthday-thread-form textarea {
  width: 100%;
  border: 1.5px solid #cbd5f5;
  border-radius: 10px;
  padding: 10px 12px;
  resize: vertical;
  font-size: 1rem;
  background: #fff;
  color: #0f172a;
}

.dark .birthday-thread-form textarea {
  background: #0f172a;
  color: #e2e8f0;
  border-color: #1e293b;
}

.birthday-thread-form-actions {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 10px;
  margin-top: 10px;
}

.birthday-thread-submit {
  background: #2563eb;
  color: #fff;
  border: none;
  border-radius: 8px;
  padding: 8px 18px;
  font-weight: 600;
  cursor: pointer;
}

.birthday-thread-submit:hover {
  background: #1d4ed8;
}

.birthday-thread-cancel-reply {
  background: transparent;
  border: none;
  color: #64748b;
  cursor: pointer;
}

.dark .birthday-thread-cancel-reply {
  color: #cbd5e1;
}

.birthday-thread-reply-info {
  font-size: 0.85rem;
  color: #475569;
  margin-bottom: 8px;
}

.dark .birthday-thread-reply-info {
  color: #cbd5e1;
}

.birthday-thread-loading {
  text-align: center;
  padding: 20px 0;
  color: #64748b;
  font-size: 0.95rem;
}

.dark .birthday-thread-loading {
  color: #cbd5e1;
}

.birthday-thread-error {
  color: #dc2626;
  text-align: center;
  font-size: 0.9rem;
  margin-bottom: 12px;
}

@media (max-width: 520px) {
  .birthday-thread-card {
    padding: 24px 18px 16px 18px;
  }
  .birthday-thread-message {
    padding: 10px 12px;
  }
}

@keyframes badgePulse {
  0% {
    transform: scale(1);
    box-shadow: 0 0 0 0 rgba(249, 115, 22, 0.35);
  }
  55% {
    transform: scale(1.12);
    box-shadow: 0 0 0 12px rgba(249, 115, 22, 0);
  }
  100% {
    transform: scale(1);
    box-shadow: 0 0 0 0 rgba(249, 115, 22, 0);
  }
}

@keyframes bellSwing {
  0%, 100% { transform: rotate(0deg); }
  20% { transform: rotate(10deg); }
  40% { transform: rotate(-8deg); }
  60% { transform: rotate(6deg); }
  80% { transform: rotate(-4deg); }
}

.dashboard-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    grid-template-rows: 1fr 1fr;
    gap: 20px;
    height: calc(100vh - 48px);
    max-width: 1200px;
    margin: 0 auto;
    grid-template-areas: 
        "chat-project tools absen"
        "chat-project tools report";
}
.chat-project { grid-area: chat-project; }
.tools { grid-area: tools; }
.absen { grid-area: absen; }
.report { grid-area: report; }
.dashboard-card {
    border-radius: 20px;
    background: #fff;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.09);
    transition: all 0.3s ease;
}
.dashboard-card:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.13);
}
.dashboard-title {
    font-size: 16px;
    font-weight: 600;
    text-align: center;
    color: #1e293b;
    line-height: 1.4;
}
@media (max-width: 1024px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
        grid-template-rows: repeat(4, auto);
        height: auto;
        gap: 16px;
        grid-template-areas: 
            "chat-project"
            "absen"
            "tools"
            "report";
    }
    .dashboard-card { min-height: 120px; }
    .dashboard-title { font-size: 14px; }
}

header {
  background: linear-gradient(135deg, rgba(255, 255, 255, 0.92) 0%, rgba(241, 245, 249, 0.78) 45%, rgba(255, 255, 255, 0.9) 100%) !important;
  backdrop-filter: blur(18px);
  -webkit-backdrop-filter: blur(18px);
  border-bottom: none;
  box-shadow: 0 14px 30px -18px rgba(15, 23, 42, 0.28);
  transition: background 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
}

@media (max-width: 767px), (max-height: 500px) {
  header {
    left: 0 !important;
    width: 100% !important;
  }
    
  #sidebarToggle {
    display: block !important;
  }
}

@media (min-width: 768px) and (min-height: 501px) {
  header {
    left: 16rem !important;
    width: calc(100% - 16rem) !important;
  }
    
  #sidebarToggle {
    display: none !important;
  }
}

html[data-theme="dark"] header,
.dark header {
  background: linear-gradient(140deg, rgba(17, 24, 39, 0.9) 0%, rgba(30, 41, 59, 0.78) 55%, rgba(17, 24, 39, 0.84) 100%) !important;
  border-bottom: none;
  box-shadow: 0 16px 34px -18px rgba(7, 16, 32, 0.7);
}
</style>

<!-- Theme Manager Script - Load BEFORE any content to prevent flash -->
<script src="./public/assets/js/theme-manager.js"></script>
<script>
(function(){
  try {
    var serverTheme = <?= json_encode($serverTheme) ?>;
    document.documentElement.setAttribute('data-theme', serverTheme);
    if (window.ThemeManager) {
      window.ThemeManager.syncWithServer(serverTheme);
    }
  } catch (e) {
    console.error('Theme sync error:', e);
  }
})();

const APP_BASE_SEGMENT = <?= json_encode(trim(BASE_URL, '/')) ?>;

function prependBasePath(relPath) {
  const normalizedPath = String(relPath || '').replace(/^\/+/, '');
  if (!normalizedPath) {
    return APP_BASE_SEGMENT ? `/${APP_BASE_SEGMENT}/` : '/';
  }
  if (!APP_BASE_SEGMENT) {
    return `/${normalizedPath}`;
  }
  const baseNormalized = APP_BASE_SEGMENT.replace(/^\/+/, '');
  if (normalizedPath.startsWith(baseNormalized + '/')) {
    return `/${normalizedPath}`;
  }
  return `/${baseNormalized}/${normalizedPath}`;
}

function assetUrl(p){
  const fallback = prependBasePath('public/assets/images/avatar-default.png');
  if(!p) return fallback;
  try {
    let str = String(p).trim();
    if (!str || str === 'null' || str === 'undefined') return fallback;
    if (/\$\{[^}]+\}/.test(str)) return fallback;
    if (/^https?:\/\//i.test(str)) return str;
    str = str.replace(/^\.\//,'').replace(/^\/+/, '');
    if (!str) return fallback;
    if (str.startsWith('uploads/')) {
      str = 'public/assets/' + str;
    }
    return prependBasePath(str);
  } catch(e) {
    return fallback;
  }
}

function resolveProofAsset(rawPath) {
  const resolved = assetUrl(rawPath);
  if (!resolved || /\$\{[^}]+\}/.test(resolved)) {
    return assetUrl('');
  }
  return resolved;
}

function attachAvatarFallback(imgEl) {
  if (!imgEl) {
    return;
  }
  const fallbackSrc = assetUrl('public/assets/images/avatar-default.png');
  imgEl.addEventListener('error', function handleAvatarError() {
    if (imgEl.dataset.fallbackApplied === '1') {
      return;
    }
    imgEl.dataset.fallbackApplied = '1';
    imgEl.src = fallbackSrc;
  }, { once: true });
}

function htmlEscape(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}
</script>

<header class="flex justify-between items-center bg-white dark:bg-slate-900 dark:text-white p-4 shadow-none fixed left-0 md:left-64 top-0 w-full md:w-[calc(100%-16rem)] z-40">
    <!-- Hamburger for Mobile -->
    <button class="md:hidden text-slate-700 dark:text-white hover:bg-blue-500/30 rounded-lg px-2 py-1 transition" id="sidebarToggle" type="button" aria-label="Open Sidebar">
        <i class="fas fa-bars text-2xl"></i>
    </button>
    <!-- Search -->
    <div class="flex-1 mx-4">
        <div class="relative">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" placeholder="Search..." 
                class="w-full pl-10 pr-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none text-sm bg-white dark:bg-slate-900 border-slate-300 dark:border-slate-700 text-slate-800 dark:text-white">
        </div>
    </div>
    <!-- Notification -->
  <div class="relative mx-4">
  <button class="relative text-slate-700 dark:text-white text-lg hover:text-blue-500 transition<?= $has_overdue_warning ? ' bell-alert' : '' ?>" id="notification-btn" data-has-overdue="<?= $has_overdue_warning ? '1' : '0' ?>">
    <i class="fas fa-bell"></i>
    <?php if ($header_notification_total > 0): ?>
    <span class="notification-count<?= $has_overdue_warning ? ' alert' : '' ?>"><?= (int)$header_notification_total ?></span>
    <?php endif; ?>
  </button>
  <div id="notification-dropdown" class="hidden fixed md:absolute left-4 right-4 md:left-auto md:right-6 md:translate-x-0 top-[60px] md:top-auto mt-2 w-auto md:w-80 bg-white dark:bg-slate-800/90 dark:text-white border border-slate-200 dark:border-white/10 rounded-lg shadow-lg z-50 max-h-[70vh] md:max-h-96 overflow-y-auto">
        <div class="p-3 border-b border-slate-200 dark:border-white/10 font-semibold">Notifikasi</div>
        <div id="notifications-list"></div>
    <div class="border-t border-slate-200 dark:border-white/10">
      <a href="?page=inbox<?= $isAdmin && $pending_password_resets > 0 ? '&section=password&status=pending' : '' ?>" class="block text-center text-blue-600 dark:text-blue-300 hover:underline p-3 text-sm">
        Lihat semua notifikasi
      </a>
    </div>
    </div>
    </div>
    <!-- User Dropdown -->
    <div class="relative">
    <button id="userMenuToggle" class="flex items-center gap-2 hover:bg-blue-500/30 px-2 py-1 rounded-lg transition">
      <span class="text-sm text-slate-700 dark:text-white font-medium"><?php echo htmlspecialchars($user['full_name']); ?></span>
            <div class="w-8 h-8 rounded-full overflow-hidden flex items-center justify-center">
                <img src="<?= $avatar_url ?>" alt="Avatar" class="w-8 h-8 rounded-full object-cover">
            </div>
        </button>
        <div id="userMenu" class="hidden absolute right-0 mt-2 w-48 bg-white dark:bg-slate-800/90 text-gray-900 dark:text-white border border-slate-200 dark:border-white/10 rounded-lg shadow-lg">
            <a href="../pages/dashboard.php?pages=profile" class="block px-4 py-2 hover:bg-blue-500/30 text-sm user-menu-ajax">Profile</a>
            <a href="settings" class="block px-4 py-2 hover:bg-blue-500/30 text-sm user-menu-ajax">Settings</a>
            <a href="./src/auth/logout.php" class="block px-4 py-2 hover:bg-blue-500/30 text-sm">Logout</a>
        </div>
    </div>
</header>

<div id="birthdayThreadModal" class="birthday-thread-modal" aria-hidden="true">
  <div class="birthday-thread-card" role="dialog" aria-modal="true" aria-labelledby="birthdayThreadTitle">
    <button type="button" id="birthdayThreadClose" class="birthday-thread-close" aria-label="Tutup">&times;</button>
    <h2 id="birthdayThreadTitle" class="birthday-thread-title">Ucapan Ulang Tahun</h2>
    <div id="birthdayThreadUsers" class="birthday-thread-users"></div>
    <div id="birthdayThreadError" class="birthday-thread-error" style="display:none;"></div>
    <div id="birthdayThreadMessages" class="birthday-thread-messages"></div>
    <div id="birthdayThreadEmpty" class="birthday-thread-empty" style="display:none;">Belum ada ucapan. Jadilah yang pertama!</div>
    <form id="birthdayThreadForm" class="birthday-thread-form" autocomplete="off">
      <input type="hidden" name="birthday_user_id" id="birthdayThreadUserId" value="">
      <input type="hidden" name="parent_id" id="birthdayThreadParentId" value="">
      <div id="birthdayThreadReplyInfo" class="birthday-thread-reply-info" style="display:none;"></div>
      <textarea id="birthdayThreadMessage" name="message" rows="3" placeholder="Tulis ucapan terbaikmu untuk rekan yang berulang tahun..."></textarea>
      <div class="birthday-thread-form-actions">
        <button type="button" id="birthdayThreadCancelReply" class="birthday-thread-cancel-reply" style="display:none;">Batal Balas</button>
        <button type="submit" class="birthday-thread-submit">Kirim</button>
      </div>
    </form>
  </div>
</div>

<script>
const birthdayThreadDom = {
  modal: document.getElementById('birthdayThreadModal'),
  card: document.querySelector('#birthdayThreadModal .birthday-thread-card'),
  closeBtn: document.getElementById('birthdayThreadClose'),
  users: document.getElementById('birthdayThreadUsers'),
  error: document.getElementById('birthdayThreadError'),
  messages: document.getElementById('birthdayThreadMessages'),
  emptyState: document.getElementById('birthdayThreadEmpty'),
  form: document.getElementById('birthdayThreadForm'),
  userIdInput: document.getElementById('birthdayThreadUserId'),
  parentIdInput: document.getElementById('birthdayThreadParentId'),
  replyInfo: document.getElementById('birthdayThreadReplyInfo'),
  cancelReply: document.getElementById('birthdayThreadCancelReply'),
  textarea: document.getElementById('birthdayThreadMessage'),
  submitBtn: document.querySelector('#birthdayThreadForm .birthday-thread-submit'),
  title: document.getElementById('birthdayThreadTitle')
};

const birthdayThreadState = {
  threadDate: null,
  birthdayUsers: [],
  activeUserId: null,
  messages: [],
  messageMap: new Map(),
  currentUser: null,
  isOpen: false,
  isLoading: false,
  previousBodyOverflow: ''
};

let birthdayThreadAbortController = null;

function birthdayThreadShowError(message) {
  if (!birthdayThreadDom.error) {
    return;
  }
  if (message) {
    birthdayThreadDom.error.textContent = message;
    birthdayThreadDom.error.style.display = 'block';
  } else {
    birthdayThreadDom.error.textContent = '';
    birthdayThreadDom.error.style.display = 'none';
  }
}

function clearBirthdayThreadError() {
  birthdayThreadShowError('');
}

function truncateText(value, limit) {
  if (!value) {
    return '';
  }
  const trimmed = String(value).trim();
  if (trimmed.length <= limit) {
    return trimmed;
  }
  const sliceLength = Math.max(limit - 3, 0);
  return trimmed.slice(0, sliceLength) + '...';
}

function setBirthdayModalVisible(show) {
  if (!birthdayThreadDom.modal) {
    return;
  }
  if (show) {
    birthdayThreadState.previousBodyOverflow = document.body.style.overflow;
    birthdayThreadDom.modal.style.display = 'flex';
    birthdayThreadDom.modal.setAttribute('aria-hidden', 'false');
    birthdayThreadState.isOpen = true;
    document.body.style.overflow = 'hidden';
    setTimeout(() => {
      if (birthdayThreadDom.textarea && !birthdayThreadDom.textarea.disabled) {
        birthdayThreadDom.textarea.focus();
      }
    }, 200);
  } else {
    birthdayThreadDom.modal.style.display = 'none';
    birthdayThreadDom.modal.setAttribute('aria-hidden', 'true');
    birthdayThreadState.isOpen = false;
    document.body.style.overflow = birthdayThreadState.previousBodyOverflow || '';
    birthdayThreadState.previousBodyOverflow = '';
    clearBirthdayReplyTarget();
    clearBirthdayThreadError();
  }
}

function updateBirthdayModalTargetInfo(birthdayUser) {
  const targetName = birthdayUser ? (birthdayUser.full_name || birthdayUser.username || 'Rekan') : null;
  if (birthdayThreadDom.title) {
    birthdayThreadDom.title.textContent = targetName ? `Ucapan untuk ${targetName}` : 'Ucapan Ulang Tahun';
  }
  if (birthdayThreadDom.textarea) {
    birthdayThreadDom.textarea.placeholder = targetName
      ? `Tulis ucapan terbaik untuk ${targetName}...`
      : 'Tulis ucapan terbaikmu untuk rekan yang berulang tahun...';
  }
}

function resetBirthdayThreadForm() {
  birthdayThreadDom.form?.reset();
  if (birthdayThreadDom.userIdInput) {
    birthdayThreadDom.userIdInput.value = birthdayThreadState.activeUserId ? String(birthdayThreadState.activeUserId) : '';
  }
  if (birthdayThreadDom.textarea) {
    birthdayThreadDom.textarea.value = '';
  }
  if (birthdayThreadDom.parentIdInput) {
    birthdayThreadDom.parentIdInput.value = '';
  }
  clearBirthdayReplyTarget();
}

function clearBirthdayReplyTarget() {
  if (birthdayThreadDom.parentIdInput) {
    birthdayThreadDom.parentIdInput.value = '';
  }
  if (birthdayThreadDom.replyInfo) {
    birthdayThreadDom.replyInfo.textContent = '';
    birthdayThreadDom.replyInfo.style.display = 'none';
  }
  if (birthdayThreadDom.cancelReply) {
    birthdayThreadDom.cancelReply.style.display = 'none';
  }
}

function setBirthdayReplyTarget(messageId) {
  if (!messageId) {
    return;
  }
  const raw = birthdayThreadState.messageMap.get(messageId);
  if (!raw) {
    return;
  }
  if (birthdayThreadDom.parentIdInput) {
    birthdayThreadDom.parentIdInput.value = messageId;
  }
  if (birthdayThreadDom.replyInfo) {
    const senderName = raw.sender && raw.sender.name ? raw.sender.name : 'rekan';
    const preview = truncateText(raw.message || '', 80);
    birthdayThreadDom.replyInfo.textContent = preview
      ? `Membalas ${senderName}: "${preview}"`
      : `Membalas ${senderName}`;
    birthdayThreadDom.replyInfo.style.display = 'block';
  }
  if (birthdayThreadDom.cancelReply) {
    birthdayThreadDom.cancelReply.style.display = 'inline-flex';
  }
  if (birthdayThreadDom.textarea && !birthdayThreadDom.textarea.disabled) {
    birthdayThreadDom.textarea.focus();
    const currentLength = birthdayThreadDom.textarea.value.length;
    birthdayThreadDom.textarea.setSelectionRange(currentLength, currentLength);
  }
}

function renderBirthdayUsers() {
  if (!birthdayThreadDom.users) {
    return;
  }
  const users = Array.isArray(birthdayThreadState.birthdayUsers) ? birthdayThreadState.birthdayUsers : [];
  birthdayThreadDom.users.innerHTML = '';
  if (!users.length) {
    const empty = document.createElement('div');
    empty.className = 'text-sm text-gray-500 dark:text-gray-300';
    empty.textContent = 'Tidak ada rekan yang berulang tahun hari ini.';
    birthdayThreadDom.users.appendChild(empty);
    return;
  }
  users.forEach((user) => {
    const button = document.createElement('button');
    button.type = 'button';
    const isActive = Number(user.id) === Number(birthdayThreadState.activeUserId);
    button.className = 'birthday-thread-user' + (isActive ? ' birthday-thread-user-active' : '');
    button.dataset.userId = String(user.id);
    const avatar = assetUrl(user.avatar_url);
    const displayName = htmlEscape(user.full_name || user.username || 'Rekan');
    button.innerHTML = `<img src="${avatar}" alt="${displayName}" class="w-7 h-7 rounded-full border border-sky-200 dark:border-slate-700"> <span>${displayName}</span>`;
    attachAvatarFallback(button.querySelector('img'));
    button.addEventListener('click', () => {
      setActiveBirthdayUser(user.id);
    });
    birthdayThreadDom.users.appendChild(button);
  });
}

function setActiveBirthdayUser(userId, options = {}) {
  if (!userId) {
    return;
  }
  const normalizedId = Number(userId);
  if (!options.force && normalizedId === birthdayThreadState.activeUserId && !options.refetch) {
    return;
  }
  birthdayThreadState.activeUserId = normalizedId;
  if (birthdayThreadDom.userIdInput) {
    birthdayThreadDom.userIdInput.value = String(normalizedId);
  }
  renderBirthdayUsers();
  fetchBirthdayThread(normalizedId, options);
}

function showBirthdayLoading() {
  if (!birthdayThreadDom.messages) {
    return;
  }
  birthdayThreadDom.messages.innerHTML = '<div class="birthday-thread-loading">Memuat ucapan...</div>';
  if (birthdayThreadDom.emptyState) {
    birthdayThreadDom.emptyState.style.display = 'none';
  }
}

function buildBirthdayMessageElement(message) {
  const wrapper = document.createElement('div');
  wrapper.className = 'birthday-thread-message';
  wrapper.dataset.messageId = message.id;
  const sender = message.sender || {};
  const avatar = assetUrl(sender.avatar_url);
  const senderName = htmlEscape(sender.name || 'Rekan');
  const senderUsername = sender.username ? htmlEscape(sender.username) : '';
  const createdLabel = htmlEscape(message.created_at_label || message.created_at || '');
  const messageHtml = htmlEscape(message.message || '').replace(/\r?\n/g, '<br>');
  wrapper.innerHTML = `
    <div class="birthday-thread-message-header">
      <img src="${avatar}" class="birthday-thread-message-avatar" alt="${senderName}">
      <div class="birthday-thread-message-meta">
        <span class="font-medium">${senderName}</span>
        ${senderUsername ? `<span class="text-xs text-slate-500 dark:text-slate-400">@${senderUsername}</span>` : ''}
        <span class="text-xs text-slate-400 dark:text-slate-500">${createdLabel}</span>
      </div>
    </div>
    <div class="birthday-thread-message-body">${messageHtml}</div>
    <div class="birthday-thread-message-actions">
      <button type="button" class="birthday-thread-reply-btn" data-message-id="${message.id}">Balas</button>
    </div>
  `;
  const replyBtn = wrapper.querySelector('.birthday-thread-reply-btn');
  if (replyBtn) {
    replyBtn.addEventListener('click', () => setBirthdayReplyTarget(message.id));
  }
  attachAvatarFallback(wrapper.querySelector('.birthday-thread-message-avatar'));
  if (Array.isArray(message.replies) && message.replies.length) {
    const repliesContainer = document.createElement('div');
    repliesContainer.className = 'birthday-thread-replies';
    message.replies.forEach((child) => {
      repliesContainer.appendChild(buildBirthdayMessageElement(child));
    });
    wrapper.appendChild(repliesContainer);
  }
  return wrapper;
}

function renderBirthdayMessages(messages, options = {}) {
  if (!birthdayThreadDom.messages) {
    return;
  }
  const list = Array.isArray(messages) ? messages : [];
  birthdayThreadDom.messages.innerHTML = '';
  if (!list.length) {
    if (birthdayThreadDom.emptyState) {
      birthdayThreadDom.emptyState.style.display = 'block';
    }
    return;
  }
  if (birthdayThreadDom.emptyState) {
    birthdayThreadDom.emptyState.style.display = 'none';
  }
  list.forEach((msg) => {
    birthdayThreadDom.messages.appendChild(buildBirthdayMessageElement(msg));
  });
  const focusId = options.focusMessageId;
  if (focusId) {
    const focusEl = birthdayThreadDom.messages.querySelector(`[data-message-id="${focusId}"]`);
    if (focusEl) {
      focusEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
  }
  birthdayThreadDom.messages.scrollTop = birthdayThreadDom.messages.scrollHeight;
}

function indexBirthdayMessages(messages) {
  if (!(birthdayThreadState.messageMap instanceof Map)) {
    birthdayThreadState.messageMap = new Map();
  }
  birthdayThreadState.messageMap.clear();
  const walk = (list) => {
    list.forEach((entry) => {
      if (!entry || !entry.id) {
        return;
      }
      birthdayThreadState.messageMap.set(entry.id, entry);
      if (Array.isArray(entry.replies) && entry.replies.length) {
        walk(entry.replies);
      }
    });
  };
  if (Array.isArray(messages)) {
    walk(messages);
  }
}

function setBirthdayFormEnabled(enabled) {
  const allow = Boolean(enabled);
  if (birthdayThreadDom.textarea) {
    birthdayThreadDom.textarea.disabled = !allow;
  }
  if (birthdayThreadDom.submitBtn) {
    birthdayThreadDom.submitBtn.disabled = !allow;
  }
}

function fetchBirthdayThread(userId, options = {}) {
  if (!userId || !birthdayThreadDom.messages) {
    return;
  }
  if (birthdayThreadAbortController) {
    birthdayThreadAbortController.abort();
  }
  const controller = new AbortController();
  birthdayThreadAbortController = controller;
  birthdayThreadState.isLoading = true;
  showBirthdayLoading();
  clearBirthdayThreadError();
  setBirthdayFormEnabled(false);

  fetch(`./src/action/birthday_thread_fetch.php?birthday_user_id=${encodeURIComponent(userId)}`, { signal: controller.signal })
    .then((res) => res.json())
    .then((response) => {
      if (controller.signal.aborted) {
        return;
      }
      birthdayThreadAbortController = null;
      birthdayThreadState.isLoading = false;

      if (!response || response.success !== true) {
        const errMsg = response && response.error ? response.error : 'Gagal memuat data ulang tahun.';
        throw new Error(errMsg);
      }

      const data = response.data || {};
      birthdayThreadState.threadDate = data.thread_date || birthdayThreadState.threadDate;
      birthdayThreadState.currentUser = data.current_user || birthdayThreadState.currentUser;

      if (data.birthday_user && typeof data.birthday_user.id !== 'undefined') {
        const normalizedId = Number(data.birthday_user.id);
        const enriched = {
          id: normalizedId,
          full_name: data.birthday_user.full_name || data.birthday_user.username || 'Rekan',
          username: data.birthday_user.username || null,
          avatar_url: data.birthday_user.avatar_url || null
        };
        const existingIndex = birthdayThreadState.birthdayUsers.findIndex((item) => Number(item.id) === normalizedId);
        if (existingIndex >= 0) {
          birthdayThreadState.birthdayUsers[existingIndex] = { ...birthdayThreadState.birthdayUsers[existingIndex], ...enriched };
        } else {
          birthdayThreadState.birthdayUsers.push(enriched);
        }
        birthdayThreadState.activeUserId = normalizedId;
      }

      const messages = Array.isArray(data.messages) ? data.messages : [];
      birthdayThreadState.messages = messages;
      indexBirthdayMessages(messages);
      renderBirthdayUsers();
      updateBirthdayModalTargetInfo(data.birthday_user || null);
      renderBirthdayMessages(messages, { focusMessageId: options.focusMessageId });
      setBirthdayFormEnabled(true);
      clearBirthdayReplyTarget();
      clearBirthdayThreadError();
    })
    .catch((error) => {
      if (controller.signal.aborted) {
        return;
      }
      birthdayThreadAbortController = null;
      birthdayThreadState.isLoading = false;
      birthdayThreadShowError(error.message || 'Gagal memuat data ulang tahun.');
      if (birthdayThreadDom.messages) {
        birthdayThreadDom.messages.innerHTML = '';
      }
      if (birthdayThreadDom.emptyState) {
        birthdayThreadDom.emptyState.style.display = 'none';
      }
      setBirthdayFormEnabled(false);
    });
}

function openBirthdayThreadModalFromNotification(payload) {
  if (!birthdayThreadDom.modal) {
    return;
  }
  const users = Array.isArray(payload && payload.birthday_users) ? payload.birthday_users : [];
  birthdayThreadState.threadDate = payload && payload.thread_date ? payload.thread_date : null;
  birthdayThreadState.birthdayUsers = users.map((user) => ({
    id: Number(user.id),
    full_name: user.full_name || user.username || 'Rekan',
    username: user.username || null,
    avatar_url: user.avatar_url || null
  }));
  birthdayThreadState.messages = [];
  birthdayThreadState.messageMap = new Map();
  birthdayThreadState.activeUserId = birthdayThreadState.birthdayUsers.length ? birthdayThreadState.birthdayUsers[0].id : null;

  clearBirthdayThreadError();
  resetBirthdayThreadForm();
  if (birthdayThreadDom.messages) {
    birthdayThreadDom.messages.innerHTML = '';
  }
  if (birthdayThreadDom.emptyState) {
    birthdayThreadDom.emptyState.style.display = birthdayThreadState.activeUserId ? 'none' : 'block';
  }
  renderBirthdayUsers();
  const activeEntry = birthdayThreadState.birthdayUsers.find((entry) => Number(entry.id) === Number(birthdayThreadState.activeUserId)) || null;
  updateBirthdayModalTargetInfo(activeEntry);
  setBirthdayFormEnabled(false);
  setBirthdayModalVisible(true);

  if (birthdayThreadState.activeUserId) {
    showBirthdayLoading();
    fetchBirthdayThread(birthdayThreadState.activeUserId, { force: true });
  }
}

birthdayThreadDom.closeBtn?.addEventListener('click', () => setBirthdayModalVisible(false));
birthdayThreadDom.modal?.addEventListener('click', (event) => {
  if (event.target === birthdayThreadDom.modal) {
    setBirthdayModalVisible(false);
  }
});
birthdayThreadDom.cancelReply?.addEventListener('click', () => clearBirthdayReplyTarget());

if (birthdayThreadDom.form) {
  birthdayThreadDom.form.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!birthdayThreadState.activeUserId) {
      return;
    }
    const messageValue = birthdayThreadDom.textarea ? birthdayThreadDom.textarea.value.trim() : '';
    if (!messageValue) {
      birthdayThreadShowError('Pesan tidak boleh kosong.');
      birthdayThreadDom.textarea?.focus();
      return;
    }

    clearBirthdayThreadError();

    const submitBtn = birthdayThreadDom.submitBtn;
    if (submitBtn && !submitBtn.dataset.originalText) {
      submitBtn.dataset.originalText = submitBtn.textContent;
    }
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = 'Mengirim...';
    }
    if (birthdayThreadDom.textarea) {
      birthdayThreadDom.textarea.disabled = true;
    }

    const payload = new URLSearchParams();
    payload.append('birthday_user_id', String(birthdayThreadState.activeUserId));
    if (birthdayThreadDom.parentIdInput && birthdayThreadDom.parentIdInput.value) {
      payload.append('parent_id', birthdayThreadDom.parentIdInput.value);
    }
    payload.append('message', messageValue);

    fetch('./src/action/birthday_thread_post.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: payload.toString()
    })
      .then((res) => res.json())
      .then((response) => {
        if (!response || response.success !== true) {
          const err = response && response.error ? response.error : 'Gagal mengirim ucapan.';
          throw new Error(err);
        }
        if (birthdayThreadDom.textarea) {
          birthdayThreadDom.textarea.value = '';
        }
        clearBirthdayReplyTarget();
        fetchBirthdayThread(birthdayThreadState.activeUserId, {
          focusMessageId: response.message ? response.message.id : undefined,
          force: true
        });
      })
      .catch((error) => {
        birthdayThreadShowError(error.message || 'Gagal mengirim ucapan.');
      })
      .finally(() => {
        if (birthdayThreadDom.textarea) {
          birthdayThreadDom.textarea.disabled = false;
          birthdayThreadDom.textarea.focus();
        }
        if (submitBtn) {
          submitBtn.disabled = false;
          if (submitBtn.dataset.originalText) {
            submitBtn.textContent = submitBtn.dataset.originalText;
          }
        }
      });
  });
}

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape' && birthdayThreadState.isOpen) {
    setBirthdayModalVisible(false);
  }
});

const userMenuToggle = document.getElementById('userMenuToggle');
userMenuToggle?.addEventListener('click', () => {
    document.getElementById('userMenu').classList.toggle('hidden');
});
const hamburger = document.getElementById('sidebarToggle');
hamburger?.addEventListener('click', function(){
    const sidebar = document.getElementById('mainSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (!sidebar || !overlay) return;
    function isMobile(){ return window.innerWidth < 768; }
    if (!isMobile()) return;
    if (sidebar.classList.contains('hidden')) {
        sidebar.classList.remove('hidden');
        void sidebar.offsetWidth;
        sidebar.classList.add('show', 'flex');
        overlay.classList.remove('pointer-events-none');
        overlay.classList.add('opacity-100');
        overlay.classList.remove('opacity-0');
        document.body.style.overflow = 'hidden';
    } else {
        sidebar.classList.remove('show');
        overlay.classList.remove('opacity-100');
        overlay.classList.add('opacity-0');
        setTimeout(() => {
            sidebar.classList.add('hidden');
            sidebar.classList.remove('flex');
            overlay.classList.add('pointer-events-none');
            document.body.style.overflow = '';
        }, 300);
    }
});


document.querySelectorAll('.user-menu-ajax').forEach(function(link) {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        var page = this.getAttribute('data-page');
        if (!page) return;
        var main = document.getElementById('main-content');
        if (!main) return window.location.href = page;
        main.innerHTML = '<div class="p-8 text-center text-slate-400">Loading...</div>';
        fetch(page)
            .then(r => r.text())
            .then(html => {
                main.innerHTML = html;
                document.getElementById('userMenu').classList.add('hidden');
            })
            .catch(() => { main.innerHTML = '<div class="p-8 text-center text-red-400">Gagal memuat halaman.</div>'; });
    });
});


function fetchAndRenderNotifications(options = {}) {
  const dropdown = document.getElementById('notification-dropdown');
  const list = document.getElementById('notifications-list');
  const notificationBtn = document.getElementById('notification-btn');
  if (!dropdown || !list || !notificationBtn) {
    return;
  }

  const showLoading = options.showLoading === true;
  if (showLoading) {
    list.innerHTML = '<div class="p-3 text-gray-500">Memuat notifikasi...</div>';
  }

  fetch('./src/action/get_notifications.php')
    .then(res => res.json())
    .then(data => {
      const meta = data.meta || {};
      const warn = Boolean(meta.overdue_count);
      notificationBtn.classList.toggle('bell-alert', warn);
      notificationBtn.dataset.hasOverdue = warn ? '1' : '0';

      const badgeEl = notificationBtn.querySelector('.notification-count');
      if (badgeEl) {
        badgeEl.classList.toggle('alert', warn);
        if (typeof meta.badge_total === 'number') {
          badgeEl.textContent = meta.badge_total;
          badgeEl.style.display = meta.badge_total > 0 ? '' : 'none';
        }
      } else if (typeof meta.badge_total === 'number' && meta.badge_total > 0) {
        const badge = document.createElement('span');
        badge.className = 'notification-count' + (warn ? ' alert' : '');
        badge.textContent = meta.badge_total;
        notificationBtn.appendChild(badge);
      }

      const formatDateTime = (value, opts = { dateStyle: 'short', timeStyle: 'short' }) => {
        if (!value) return '-';
        const dt = new Date(value);
        if (Number.isNaN(dt.getTime())) return value;
        try {
          return dt.toLocaleString('id-ID', opts);
        } catch (err) {
          return dt.toLocaleString();
        }
      };

      list.innerHTML = '';
      const items = data.notifications || [];
      if (items.length === 0) {
        list.innerHTML = '<div class="p-3 text-gray-500">Tidak ada notifikasi pending</div>';
        return;
      }
      items.forEach(n => {
        const item = document.createElement('div');
        item.className = 'p-3 border-b border-slate-200 dark:border-white/10';
        if (n.kind === 'loan') {
          const proofSrc = resolveProofAsset(n.photo_proof_path);
          item.innerHTML = `
              <div class="flex gap-3">
    <img src="${proofSrc}" class="w-16 h-16 object-cover rounded border" alt="bukti">
                <div class="flex-1">
                  <div class="font-medium">${n.tool_name || 'Peralatan'} (${n.tool_code || '-'})</div>
                  <div class="text-sm text-gray-500">${n.permit_type === 'return' ? `Pengembalian dari: ${n.from_user_name || 'User Unknown'}` : `Dari: ${n.from_user_name || 'User Unknown'} → ${n.to_user_name || 'User Unknown'}`}</div>
                  ${n.start_date ? `<div class=\"text-xs text-gray-400\">${new Date(n.start_date).toLocaleDateString('id-ID')} → ${new Date(n.end_date).toLocaleDateString('id-ID')}</div>` : ''}
                  ${n.reason ? `<div class=\"text-xs italic text-gray-500\">Tujuan: ${n.reason}</div>` : ''}
                  <div class="mt-2 flex gap-2">
                    <button class="approve-loan px-2 py-1 text-white bg-green-600 rounded text-xs" data-id="${n.id}">✔ Approve</button>
                    <button class="reject-loan px-2 py-1 text-white bg-red-600 rounded text-xs" data-id="${n.id}">✖ Reject</button>
                  </div>
                </div>
              </div>`;
          const proofImg = item.querySelector('img');
          if (proofImg) {
            proofImg.src = proofSrc;
          }
        } else if (n.kind === 'birthday') {
          const users = Array.isArray(n.birthday_users) ? n.birthday_users : [];
          const total = users.length;
          const nameList = users.map(user => htmlEscape(user.full_name || user.username || 'Rekan'));
          let titleText;
          if (total > 1) {
            titleText = `${total} rekan berulang tahun hari ini`;
          } else if (total === 1) {
            titleText = `${nameList[0]} berulang tahun hari ini`;
          } else {
            titleText = 'Rayakan rekan yang berulang tahun';
          }

          let descriptionText = '';
          if (total === 1) {
            descriptionText = `Rayakan bersama ${nameList[0]}.`;
          } else if (total > 1) {
            const previewNames = nameList.slice(0, 3);
            descriptionText = previewNames.join(', ');
            if (total > 3) {
              descriptionText += `, dan ${total - 3} lainnya`;
            }
          }

          const previewUsers = users.slice(0, 3);
          const previewHtml = previewUsers.map(user => {
            const avatar = assetUrl(user.avatar_url);
            const displayName = htmlEscape(user.full_name || user.username || 'Rekan');
            return `<span class="inline-flex items-center gap-2 text-xs text-blue-700 dark:text-blue-200 bg-blue-50 dark:bg-white/5 border border-blue-200 dark:border-white/10 px-2 py-1 rounded-full"><img src="${avatar}" alt="${displayName}" class="birthday-thread-inline-avatar w-6 h-6 rounded-full border border-blue-200 dark:border-white/10">${displayName}</span>`;
          }).join('');
          const extraCount = Math.max(total - previewUsers.length, 0);

          item.innerHTML = `
              <div class="flex gap-3">
                <div class="w-12 h-12 rounded-full bg-blue-100 dark:bg-blue-500/20 flex items-center justify-center text-blue-600 dark:text-blue-200 text-xl">🎉</div>
                <div class="flex-1">
                  <div class="font-semibold text-blue-600 dark:text-blue-200">${titleText}</div>
                  ${descriptionText ? `<div class="text-sm text-gray-600 dark:text-gray-300">${descriptionText}</div>` : '<div class="text-sm text-gray-600 dark:text-gray-300">Kirim ucapan terbaikmu untuk mereka.</div>'}
                  <div class="mt-2 flex flex-wrap gap-2">${previewHtml}${extraCount > 0 ? `<span class="text-xs text-blue-600 dark:text-blue-200">+${extraCount} lainnya</span>` : ''}</div>
                  <button type="button" class="birthday-thread-open mt-3 inline-flex items-center gap-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-400 rounded-full px-3 py-1.5">Buka ruang ucapan<span aria-hidden="true">→</span></button>
                </div>
              </div>`;

          const openBtn = item.querySelector('.birthday-thread-open');
          if (openBtn) {
            openBtn.addEventListener('click', (event) => {
              event.preventDefault();
              document.getElementById('notification-dropdown')?.classList.add('hidden');
              openBirthdayThreadModalFromNotification({
                thread_date: n.thread_date || null,
                birthday_users: users
              });
            });
          }
          item.querySelectorAll('.birthday-thread-inline-avatar').forEach((imgEl) => attachAvatarFallback(imgEl));
        } else if (n.kind === 'schedule') {
          const sd = n.schedule_date ? new Date(n.schedule_date).toLocaleDateString('id-ID') : '-';
          item.innerHTML = `
              <div class="flex gap-3">
                <div class="w-10 h-10 rounded bg-blue-100 flex items-center justify-center text-blue-600">📅</div>
                <div class="flex-1">
                  <div class="font-medium">Jadwal Hari Ini</div>
                  <div class="text-xs text-gray-500">${sd} • Tempat: ${n.destination || '-'}</div>
                  ${n.details ? `<div class=\"text-xs italic text-gray-500\">${n.details}</div>` : ''}
                  <div class="text-[10px] text-gray-400 mt-1">Dibuat oleh ${n.created_by || 'Administrator'}</div>
                </div>
              </div>`;
        } else if (n.kind === 'overdue') {
          const borrowedLabel = n.borrowed_at ? formatDateTime(n.borrowed_at) : null;
          const dueLabel = n.due_at ? formatDateTime(n.due_at, { dateStyle: 'short', timeStyle: 'short' }) : null;
          const overdueText = n.over_text || 'Telah melewati batas pinjam 3 hari';
          item.innerHTML = `
              <div class="flex gap-3">
                <div class="notification-warning-icon">!</div>
                <div class="flex-1">
                  <div class="font-semibold text-amber-600">Peringatan Pengembalian Barang</div>
                  <div class="text-sm text-gray-600 dark:text-gray-300">${htmlEscape(n.tool_name || 'Tools')} <span class="text-xs text-gray-400">(${htmlEscape(n.tool_code || '-')})</span></div>
                  ${n.borrower_name ? `<div class="text-xs text-gray-500">Peminjam: ${htmlEscape(n.borrower_name)}</div>` : ''}
                  ${borrowedLabel ? `<div class="text-xs text-gray-400">Dipinjam: ${borrowedLabel}</div>` : ''}
                  ${dueLabel ? `<div class="text-xs text-gray-400">Jatuh tempo: ${dueLabel}</div>` : ''}
                  <div class="mt-1 text-xs font-medium text-red-500">${htmlEscape(overdueText)}</div>
                </div>
              </div>`;
        } else if (n.kind === 'password_reset') {
          item.innerHTML = `
              <div class="flex gap-3">
                <div class="w-10 h-10 rounded bg-orange-100 flex items-center justify-center text-orange-600">🔐</div>
                <div class="flex-1">
                  <div class="font-medium">Permintaan Reset Password</div>
                  <div class="text-sm text-gray-500">${htmlEscape(n.full_name || '-')}</div>
                  ${n.username ? `<div class="text-xs text-gray-400">@${htmlEscape(n.username)}</div>` : ''}
                  ${n.email ? `<div class="text-xs text-gray-400">${htmlEscape(n.email)}</div>` : ''}
                  <div class="mt-2">
                    <a href="?page=inbox&section=password&status=pending" class="inline-flex items-center text-xs text-orange-600 hover:underline">Buka Inbox</a>
                  </div>
                </div>
              </div>`;
        } else {
          const proofSrc = resolveProofAsset(n.proof_path);
          const uname = n.user_name || 'User';
          const type = (n.type || '').toUpperCase();
          const sd = n.start_date ? new Date(n.start_date).toLocaleDateString('id-ID') : '-';
          const ed = n.end_date ? new Date(n.end_date).toLocaleDateString('id-ID') : '-';
          item.innerHTML = `
              <div class="flex gap-3">
    <img src="${proofSrc}" class="w-16 h-16 object-cover rounded border" alt="bukti">
                <div class="flex-1">
                  <div class="font-medium">${uname} <span class="text-xs text-gray-500">(${type})</span></div>
                  <div class="text-xs text-gray-500">${sd} → ${ed}</div>
                  ${n.reason ? `<div class=\"text-xs italic text-gray-500\">Alasan: ${n.reason}</div>` : ''}
                  <div class="mt-2 flex gap-2">
                    <button class="approve-leave px-2 py-1 text-white bg-green-600 rounded text-xs" data-id="${n.id}">✔ Approve</button>
                    <button class="reject-leave px-2 py-1 text-white bg-red-600 rounded text-xs" data-id="${n.id}">✖ Reject</button>
                  </div>
                </div>
              </div>`;
          const proofImg = item.querySelector('img');
          if (proofImg) {
            proofImg.src = proofSrc;
          }
        }
        list.appendChild(item);
        item.querySelectorAll('img').forEach(function (imgEl) {
          const rawSrc = imgEl.getAttribute('src') || '';
          if (!rawSrc || /\$\{[^}]+\}/.test(rawSrc) || rawSrc === '#') {
            imgEl.setAttribute('src', assetUrl(''));
          }
        });
      });

      document.querySelectorAll('.approve-loan').forEach(btn => btn.addEventListener('click', function(){ handleLoanAction(this.dataset.id, 'approve'); }));
      document.querySelectorAll('.reject-loan').forEach(btn => btn.addEventListener('click', function(){ handleLoanAction(this.dataset.id, 'reject'); }));
      document.querySelectorAll('.approve-leave').forEach(btn => btn.addEventListener('click', function(){ handleLeaveAction(this.dataset.id, 'approve'); }));
      document.querySelectorAll('.reject-leave').forEach(btn => btn.addEventListener('click', function(){ handleLeaveAction(this.dataset.id, 'reject'); }));
    })
    .catch(err => {
      console.error('Notification fetch failed:', err);
      if (!dropdown.classList.contains('hidden') || showLoading) {
        list.innerHTML = '<div class="p-3 text-red-500">Gagal memuat notifikasi.</div>';
      }
    });
}


document.getElementById('notification-btn')?.addEventListener('click', function(e) {
  e.stopPropagation();
  const dropdown = document.getElementById('notification-dropdown');
  if (!dropdown) {
    return;
  }
  const willOpen = dropdown.classList.contains('hidden');
  dropdown.classList.toggle('hidden');
  if (willOpen) {
    fetchAndRenderNotifications({ showLoading: true });
  }
});

function handleLoanAction(permitId, action) {
  fetch('./src/action/handle_loan_action.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `id=${permitId}&action=${action}`
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      const dropdown = document.getElementById('notification-dropdown');
      dropdown.classList.add('hidden');
      setTimeout(() => {
        document.getElementById('notification-btn').click();
      }, 100);
      
      if (typeof window.refreshAllToolsData === 'function') {
        setTimeout(() => {
          window.refreshAllToolsData();
        }, 200);
      }
      
      alert('Permintaan berhasil ' + (action === 'approve' ? 'disetujui' : 'ditolak'));
      
    } else {
      alert('Gagal memproses: ' + data.message);
    }
  })
  .catch(err => {
    alert('Error: ' + err.message);
  });
}

function handleLeaveAction(id, action) {
  fetch('./src/action/handle_leave_request.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `id=${id}&action=${action}`
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      const dropdown = document.getElementById('notification-dropdown');
      dropdown.classList.add('hidden');
      setTimeout(() => {
        document.getElementById('notification-btn').click();
      }, 100);
      alert('Permintaan berhasil ' + (action === 'approve' ? 'disetujui' : 'ditolak'));
    } else {
      alert('Gagal memproses: ' + (data.message || ''));
    }
  })
  .catch(err => alert('Error: ' + err.message));
}

document.addEventListener('click', function(e) {
  const notifBtn = document.getElementById('notification-btn');
  const notifDropdown = document.getElementById('notification-dropdown');
  const userMenuToggle = document.getElementById('userMenuToggle');
  const userMenu = document.getElementById('userMenu');
  
  if (notifDropdown && !notifDropdown.classList.contains('hidden')) {
    if (!notifBtn.contains(e.target) && !notifDropdown.contains(e.target)) {
      notifDropdown.classList.add('hidden');
    }
  }
  
  if (userMenu && !userMenu.classList.contains('hidden')) {
    if (!userMenuToggle.contains(e.target) && !userMenu.contains(e.target)) {
      userMenu.classList.add('hidden');
    }
  }
});

document.addEventListener('DOMContentLoaded', function() {
  const notifDropdown = document.getElementById('notification-dropdown');
  if (notifDropdown) {
    notifDropdown.classList.add('hidden');
  }
  fetchAndRenderNotifications();
});
</script>