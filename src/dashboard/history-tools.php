<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// Query untuk mendapatkan data history
$current_month = date('Y-m');
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// History Company Tools (per bulan)
$company_history = [];
$stmt_company = $pdo->prepare("
    SELECT 
        t.name as tool_name,
        t.code as tool_code,
        tp.permit_type,
        u_from.full_name as from_user,
        COALESCE(u_to.full_name, 'PT. Artha Solusi Aditama') as to_user,
        tp.start_date,
        tp.end_date,
        tp.created_at,
        tp.status,
        MONTH(tp.created_at) as bulan,
        YEAR(tp.created_at) as tahun
    FROM tool_permits tp
    JOIN tools t ON tp.tool_id = t.id
    JOIN users u_from ON tp.from_user_id = u_from.id
    LEFT JOIN users u_to ON tp.to_user_id = u_to.id
    WHERE t.tool_type = 'company'
    AND tp.permit_type IN ('loan', 'handover', 'return', 'force_return')
    AND tp.status = 'approved'
    ORDER BY tp.created_at DESC
");
$stmt_company->execute();
$company_data = $stmt_company->fetchAll(PDO::FETCH_ASSOC);

// Kelompokkan data company per bulan
foreach ($company_data as $item) {
    $key = $item['tahun'] . '-' . str_pad($item['bulan'], 2, '0', STR_PAD_LEFT);
    $company_history[$key][] = $item;
}

// History Project Tools
$project_history = [];
$stmt_project = $pdo->prepare("
    SELECT 
        t.name as tool_name,
        t.code as tool_code,
        u_from.full_name as from_user,
        u_to.full_name as to_user,
        tp.start_date,
        tp.end_date,
        tp.created_at,
        tp.status,
        MONTH(tp.created_at) as bulan,
        YEAR(tp.created_at) as tahun
    FROM tool_permits tp
    JOIN tools t ON tp.tool_id = t.id
    JOIN users u_from ON tp.from_user_id = u_from.id
    JOIN users u_to ON tp.to_user_id = u_to.id
    WHERE t.tool_type = 'company'
    AND tp.permit_type = 'project'
    AND tp.status = 'approved'
    ORDER BY tp.created_at DESC
");
$stmt_project->execute();
$project_data = $stmt_project->fetchAll(PDO::FETCH_ASSOC);

// Kelompokkan data project per bulan
foreach ($project_data as $item) {
    $key = $item['tahun'] . '-' . str_pad($item['bulan'], 2, '0', STR_PAD_LEFT);
    $project_history[$key][] = $item;
}

// History Personal Tools (hanya admin)
$personal_history = [];
if ($role === 'administrator') {
    $stmt_personal = $pdo->prepare("
        SELECT 
            mc.check_month,
            u.full_name as technician_name,
            COUNT(mci.id) as total_tools,
            SUM(CASE WHEN mci.status = 'Good' THEN 1 ELSE 0 END) as good_count,
            SUM(CASE WHEN mci.status = 'Repair' THEN 1 ELSE 0 END) as repair_count,
            SUM(CASE WHEN mci.status = 'Missing' THEN 1 ELSE 0 END) as missing_count,
            mc.checked_at,
            checker.full_name as checked_by
        FROM monthly_checks mc
        JOIN users u ON mc.user_id = u.id
        LEFT JOIN monthly_check_items mci ON mc.id = mci.check_id
        JOIN users checker ON mc.checked_by = checker.id
        WHERE u.role = 'technician'
        GROUP BY mc.id
        ORDER BY mc.check_month DESC, mc.checked_at DESC
    ");
    $stmt_personal->execute();
    $personal_data = $stmt_personal->fetchAll(PDO::FETCH_ASSOC);
    
    // Kelompokkan data personal per bulan
    foreach ($personal_data as $item) {
        $key = $item['check_month'];
        $personal_history[$key][] = $item;
    }
}

// Overdue company loans (admin oversight)
$overdue_loans = [];
if ($role === 'administrator') {
    $stmt_overdue = $pdo->prepare("
        SELECT 
            tp.id,
            t.name AS tool_name,
            t.code AS tool_code,
            uto.id AS technician_id,
            uto.full_name AS technician_name,
            COALESCE(tp.start_date, tp.approved_at, tp.created_at) AS borrowed_at,
            TIMESTAMPDIFF(HOUR, COALESCE(tp.start_date, tp.approved_at, tp.created_at), NOW()) AS hours_out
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
        ORDER BY hours_out DESC
    ");
    $stmt_overdue->execute();
    $overdueRows = $stmt_overdue->fetchAll(PDO::FETCH_ASSOC);

    foreach ($overdueRows as $row) {
        $borrowedAt = $row['borrowed_at'] ? new DateTime($row['borrowed_at']) : null;
        $dueAt = $borrowedAt ? (clone $borrowedAt)->modify('+3 days') : null;
        $hoursOut = (int)($row['hours_out'] ?? 0);
        $lateHours = max($hoursOut - 72, 0);
        $lateDays = intdiv($lateHours, 24);
        $remainingHours = $lateHours % 24;
        $segments = [];
        if ($lateDays > 0) {
            $segments[] = $lateDays . ' hari';
        }
        if ($remainingHours > 0) {
            $segments[] = $remainingHours . ' jam';
        }
        $overdueText = $segments ? ('Terlambat ' . implode(' ', $segments)) : 'Telah melewati batas pinjam 3 hari';

        $overdue_loans[] = [
            'tool_name' => $row['tool_name'],
            'tool_code' => $row['tool_code'],
            'technician_name' => $row['technician_name'],
            'borrowed_at' => $borrowedAt ? $borrowedAt->format('Y-m-d H:i:s') : null,
            'due_at' => $dueAt ? $dueAt->format('Y-m-d H:i:s') : null,
            'overdue_text' => $overdueText,
            'hours_out' => $hoursOut,
        ];
    }
}

// Monthly check readiness (admin oversight)
$monthly_check_overview = [];
if ($role === 'administrator') {
    $stmt_monthly = $pdo->prepare("
        SELECT 
            u.id,
            u.full_name,
            (
                SELECT mc.checked_at 
                FROM monthly_checks mc 
                WHERE mc.user_id = u.id AND mc.check_month = :month
                ORDER BY mc.checked_at DESC LIMIT 1
            ) AS last_checked_at
        FROM users u
        WHERE u.role = 'technician' AND u.is_active = 1
        ORDER BY u.full_name ASC
    ");
    $stmt_monthly->execute([':month' => $current_month]);
    $monthly_check_overview = $stmt_monthly->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History Tools</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
        }
        
        .card-hover {
            transition: all 0.3s ease;
        }
        
        .card-hover:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        .fade-in {
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .tab-active {
            position: relative;
        }
        
        .tab-active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            right: 0;
            height: 2px;
            background-color: #3b82f6;
        }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen transition-colors duration-200">
    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">History Tools</h1>
                    <p class="text-gray-500 dark:text-gray-400 mt-2">Rekapan semua aktivitas tools perusahaan</p>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="text-sm text-gray-500 dark:text-gray-400"><?= date('d F Y') ?></span>
                </div>
            </div>
            <div class="w-16 h-1 bg-primary-500 rounded-full mt-4"></div>
        </div>

        <!-- Tabs Navigation -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-2 mb-8 overflow-hidden">
            <div class="grid grid-cols-2 <?= $role === 'administrator' ? 'md:grid-cols-3' : 'md:grid-cols-2' ?> gap-2">
                <button type="button" id="tab-company" class="tab-button py-3 px-4 rounded-xl font-semibold text-sm transition-all duration-200 flex items-center justify-center gap-2 bg-gradient-to-r from-primary-600 to-primary-700 text-white shadow-md">
                    <i class="fas fa-building"></i>
                    <span>Company Tools</span>
                </button>
                <button type="button" id="tab-project" class="tab-button py-3 px-4 rounded-xl font-semibold text-sm transition-all duration-200 flex items-center justify-center gap-2 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700">
                    <i class="fas fa-project-diagram"></i>
                    <span>Project Tools</span>
                </button>
                <?php if ($role === 'administrator'): ?>
                <button type="button" id="tab-personal" class="tab-button py-3 px-4 rounded-xl font-semibold text-sm transition-all duration-200 flex items-center justify-center gap-2 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 col-span-2 md:col-span-1">
                    <i class="fas fa-user"></i>
                    <span>Personal Tools</span>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tab Contents -->
        <div id="tab-content" class="fade-in">
            <!-- Company Tools History -->
            <div id="content-company" class="tab-content-item">
                <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-4 sm:space-y-0">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center">
                        <i class="fas fa-history text-primary-500 mr-2"></i>
                        Rekapan Company Tools
                    </h2>
                    <div class="flex items-center space-x-2 bg-white dark:bg-gray-800 pl-3 pr-2 py-2 rounded-lg border border-gray-200 dark:border-gray-700">
                        <i class="fas fa-filter text-gray-400"></i>
                        <select id="company-month-filter" class="bg-transparent border-0 focus:ring-0 text-sm">
                            <option value="all">Semua Bulan</option>
                            <?php
                            $months = array_keys($company_history);
                            rsort($months);
                            foreach ($months as $month) {
                                $month_name = date('F Y', strtotime($month . '-01'));
                                echo "<option value='$month'>$month_name</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <?php if (empty($company_history)): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-8 text-center border border-dashed border-gray-300 dark:border-gray-700">
                    <i class="fas fa-tools text-4xl text-gray-300 dark:text-gray-600 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-500 dark:text-gray-400">Tidak ada data history</h3>
                    <p class="text-gray-400 dark:text-gray-500 mt-1">Belum ada aktivitas company tools yang tercatat</p>
                </div>
                <?php else: ?>
                    <?php foreach ($company_history as $month => $items): ?>
                    <div class="company-month-section mb-8" data-month="<?= $month ?>">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0 w-3 h-3 bg-primary-500 rounded-full mr-2"></div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                <?= date('F Y', strtotime($month . '-01')) ?>
                            </h3>
                            <span class="ml-2 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs px-2 py-1 rounded-full">
                                <?= count($items) ?> aktivitas
                            </span>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                            <?php foreach ($items as $item): ?>
                            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden card-hover">
                                <div class="p-5 border-b border-gray-100 dark:border-gray-700">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h4 class="font-semibold text-gray-900 dark:text-white"><?= htmlspecialchars($item['tool_name']) ?></h4>
                                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1"><?= htmlspecialchars($item['tool_code']) ?></p>
                                        </div>
                                        <span class="status-badge 
                                            <?= $item['permit_type'] === 'loan' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200' : 
                                            ($item['permit_type'] === 'handover' ? 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200' : 
                                            ($item['permit_type'] === 'return' ? 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200' :
                                            ($item['permit_type'] === 'force_return' ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' :
                                            'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'))) ?>">
                                            <?= $item['permit_type'] === 'loan' ? 'Peminjaman' : 
                                            ($item['permit_type'] === 'handover' ? 'Serah Terima' : 
                                            ($item['permit_type'] === 'return' ? 'Pengembalian' :
                                            ($item['permit_type'] === 'force_return' ? 'Return Paksa' : 'Project'))) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="p-5">
                                    <div class="flex items-center justify-between py-2">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center text-primary-600 dark:text-primary-400">
                                                <i class="fas fa-user text-xs"></i>
                                            </div>
                                            <div class="ml-3">
                                                <p class="text-sm font-medium text-gray-900 dark:text-white">Dari</p>
                                                <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($item['from_user']) ?></p>
                                            </div>
                                        </div>
                                        
                                        <i class="fas fa-arrow-right text-gray-300 dark:text-gray-600 mx-2"></i>
                                        
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center text-green-600 dark:text-green-400">
                                                <i class="fas fa-user-check text-xs"></i>
                                            </div>
                                            <div class="ml-3">
                                                <p class="text-sm font-medium text-gray-900 dark:text-white">Kepada</p>
                                                <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($item['to_user']) ?></p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">Periode</p>
                                                <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                    <?= date('d M Y', strtotime($item['start_date'])) ?> - <?= date('d M Y', strtotime($item['end_date'])) ?>
                                                </p>
                                            </div>
                                            <div class="text-right">
                                                <p class="text-xs text-gray-500 dark:text-gray-400">Tanggal</p>
                                                <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                    <?= date('d M Y', strtotime($item['created_at'])) ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Project Tools History -->
            <div id="content-project" class="tab-content-item hidden">
                <div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-4 sm:space-y-0">
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white flex items-center">
                        <i class="fas fa-project-diagram text-primary-500 mr-2"></i>
                        Rekapan Project Tools
                    </h2>
                    <div class="flex items-center space-x-2 bg-white dark:bg-gray-800 pl-3 pr-2 py-2 rounded-lg border border-gray-200 dark:border-gray-700">
                        <i class="fas fa-filter text-gray-400"></i>
                        <select id="project-month-filter" class="bg-transparent border-0 focus:ring-0 text-sm">
                            <option value="all">Semua Bulan</option>
                            <?php
                            $months = array_keys($project_history);
                            rsort($months);
                            foreach ($months as $month) {
                                $month_name = date('F Y', strtotime($month . '-01'));
                                echo "<option value='$month'>$month_name</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <?php if (empty($project_history)): ?>
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-8 text-center border border-dashed border-gray-300 dark:border-gray-700">
                    <i class="fas fa-project-diagram text-4xl text-gray-300 dark:text-gray-600 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-500 dark:text-gray-400">Tidak ada data history</h3>
                    <p class="text-gray-400 dark:text-gray-500 mt-1">Belum ada aktivitas project tools yang tercatat</p>
                </div>
                <?php else: ?>
                    <?php foreach ($project_history as $month => $items): ?>
                    <div class="project-month-section mb-8" data-month="<?= $month ?>">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0 w-3 h-3 bg-primary-500 rounded-full mr-2"></div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                <?= date('F Y', strtotime($month . '-01')) ?>
                            </h3>
                            <span class="ml-2 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs px-2 py-1 rounded-full">
                                <?= count($items) ?> aktivitas
                            </span>
                        </div>
                        
                        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden border border-gray-200 dark:border-gray-700">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="bg-gray-50 dark:bg-gray-700">
                                        <tr>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Tanggal</th>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Tools</th>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Dari</th>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Kepada</th>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Periode</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                        <?php foreach ($items as $item): ?>
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-150">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                                <?= date('d M Y', strtotime($item['created_at'])) ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="font-medium text-gray-900 dark:text-white"><?= htmlspecialchars($item['tool_name']) ?></div>
                                                <div class="text-gray-500 dark:text-gray-400 text-sm"><?= htmlspecialchars($item['tool_code']) ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                                <?= htmlspecialchars($item['from_user']) ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                                <?= htmlspecialchars($item['to_user']) ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                                <?= date('d M Y', strtotime($item['start_date'])) ?> - <?= date('d M Y', strtotime($item['end_date'])) ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Personal Tools History (Admin only) -->
            <?php if ($role === 'administrator'): ?>
            <div id="content-personal" class="tab-content-item hidden">
                <div class="space-y-8">
                    <section class="bg-white dark:bg-gray-800 border border-amber-200 dark:border-amber-600/30 rounded-xl shadow-sm">
                        <div class="px-6 py-5 border-b border-amber-100 dark:border-amber-500/40 bg-amber-50/70 dark:bg-amber-900/30 flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-amber-700 dark:text-amber-200 flex items-center">
                                    <i class="fas fa-exclamation-triangle mr-2"></i>
                                    Peminjaman Melebihi 3 Hari
                                </h3>
                                <p class="text-sm text-amber-700/80 dark:text-amber-200/80">Teknisi yang harus segera mengembalikan tools perusahaan.</p>
                            </div>
                            <span class="inline-flex items-center justify-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/20 text-amber-700 dark:text-amber-200">
                                <?= count($overdue_loans) ?> teknisi
                            </span>
                        </div>
                        <?php if (empty($overdue_loans)): ?>
                        <div class="px-6 py-10 text-center text-sm text-amber-700/80 dark:text-amber-200/80">
                            <i class="fas fa-check-circle text-2xl mb-3"></i>
                            <div>Tidak ada peminjaman yang melewati batas 3 hari.</div>
                        </div>
                        <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-amber-100 dark:divide-amber-500/40">
                                <thead class="bg-amber-50 dark:bg-amber-900/40 text-xs font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-200">
                                    <tr>
                                        <th class="px-6 py-3 text-left">Teknisi</th>
                                        <th class="px-6 py-3 text-left">Tools</th>
                                        <th class="px-6 py-3 text-left">Dipinjam</th>
                                        <th class="px-6 py-3 text-left">Jatuh Tempo</th>
                                        <th class="px-6 py-3 text-left">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-amber-100 dark:divide-amber-500/40 text-sm text-gray-900 dark:text-gray-50">
                                    <?php foreach ($overdue_loans as $loan): ?>
                                    <tr>
                                        <td class="px-6 py-4 font-medium flex items-center gap-2 text-gray-900 dark:text-white">
                                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                            <?= htmlspecialchars($loan['technician_name']) ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-gray-900 dark:text-white"><?= htmlspecialchars($loan['tool_name']) ?></div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kode: <?= htmlspecialchars($loan['tool_code']) ?></div>
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <?= $loan['borrowed_at'] ? date('d M Y H:i', strtotime($loan['borrowed_at'])) : '-' ?>
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <?= $loan['due_at'] ? date('d M Y H:i', strtotime($loan['due_at'])) : '-' ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-200">
                                                <?= htmlspecialchars($loan['overdue_text']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </section>

                    <section class="bg-white dark:bg-gray-800 border border-primary-200 dark:border-primary-700/40 rounded-xl shadow-sm">
                        <div class="px-6 py-5 border-b border-primary-100 dark:border-primary-700/40 bg-primary-50/80 dark:bg-primary-900/30 flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-primary-700 dark:text-primary-300 flex items-center">
                                    <i class="fas fa-calendar-check mr-2"></i>
                                    Pengecekan Bulanan Teknisi
                                </h3>
                                <p class="text-sm text-primary-700/80 dark:text-primary-200/80">Pantau teknisi yang telah atau belum melakukan pengecekan personal tools bulan <?= date('F Y') ?>.</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-primary-100 dark:divide-primary-700/40">
                                <thead class="bg-primary-50 dark:bg-primary-900/30 text-xs font-semibold uppercase tracking-wide text-primary-700 dark:text-primary-200">
                                    <tr>
                                        <th class="px-6 py-3 text-left">Teknisi</th>
                                        <th class="px-6 py-3 text-left">Status Cek Bulanan</th>
                                        <th class="px-6 py-3 text-left">Terakhir Cek</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-primary-100 dark:divide-primary-700/40 text-sm text-gray-900 dark:text-gray-50">
                                    <?php foreach ($monthly_check_overview as $row): ?>
                                    <?php
                                        $isDone = !empty($row['last_checked_at']);
                                        $statusLabel = $isDone ? 'Sudah Dicek' : 'Belum Dicek';
                                        $statusClass = $isDone ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-200' : 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-200';
                                        $lastCheck = $isDone ? date('d M Y', strtotime($row['last_checked_at'])) : '-';
                                    ?>
                                    <tr>
                                        <td class="px-6 py-4 font-medium text-gray-900 dark:text-white flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full <?= $isDone ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                                            <?= htmlspecialchars($row['full_name']) ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold <?= $statusClass ?>">
                                                <?= $statusLabel ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <?= $lastCheck ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Tab switching functionality
        const tabs = document.querySelectorAll('.tab-button');
        const tabContents = document.querySelectorAll('.tab-content-item');
        
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const targetId = tab.id.replace('tab-', 'content-');
                
                // Update active tab
                tabs.forEach(t => {
                    t.classList.remove('bg-gradient-to-r', 'from-primary-600', 'to-primary-700', 'text-white', 'shadow-md');
                    t.classList.add('text-gray-600', 'dark:text-gray-400');
                });
                tab.classList.add('bg-gradient-to-r', 'from-primary-600', 'to-primary-700', 'text-white', 'shadow-md');
                tab.classList.remove('text-gray-600', 'dark:text-gray-400');
                
                // Show target content
                tabContents.forEach(content => {
                    content.classList.add('hidden');
                });
                const targetContent = document.getElementById(targetId);
                if (targetContent) {
                    targetContent.classList.remove('hidden');
                }
            });
        });
        
        // Filter functionality for each tab
        const setupFilter = (filterId, sectionClass) => {
            const filter = document.getElementById(filterId);
            if (filter) {
                filter.addEventListener('change', function() {
                    const selectedMonth = this.value;
                    const sections = document.querySelectorAll(`.${sectionClass}`);
                    
                    sections.forEach(section => {
                        if (selectedMonth === 'all' || section.getAttribute('data-month') === selectedMonth) {
                            section.style.display = 'block';
                        } else {
                            section.style.display = 'none';
                        }
                    });
                });
            }
        };
        
        setupFilter('company-month-filter', 'company-month-section');
        setupFilter('project-month-filter', 'project-month-section');
    });
    </script>
</body>
</html>