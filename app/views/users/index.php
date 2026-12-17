<?php
$search = $search ?? '';
$statusFilter = $statusFilter ?? 'all';
$users = $users ?? [];
$totalUsers = $totalUsers ?? count($users);
$activeUsers = $activeUsers ?? count($users);
$deanCount = $deanCount ?? 0;
$inactiveUsers = $inactiveUsers ?? 0;
$activeNav = $activeNav ?? 'users';
$pageTitle = $pageTitle ?? 'User & Access Management - RBAC Administration';
require_once __DIR__ . '/../layouts/layout_start.php';
?>

<!-- Title Banner -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
    <div class="min-w-0">
        <h1 class="text-lg font-extrabold text-slate-900 dark:text-white tracking-tight break-words">User & Access Management</h1>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 break-words">
            Role-Based Access Control (RBAC) &bull; Account Provisioning &bull; RA 10173 Identity Governance
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" onclick="openCreateUserModal()"
                class="px-3.5 py-1.5 bg-[#1da055] hover:bg-[#188c49] text-white rounded-lg font-bold text-xs shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-user-plus text-xs"></i>
            <span>Provision New User</span>
        </button>
    </div>
</div>

<!-- Telemetry Summary Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
    <div class="bg-white dark:bg-[#111c36] rounded-xl border border-slate-200 dark:border-slate-800 p-3.5 shadow-sm transition-colors min-w-0">
        <div class="flex items-center justify-between gap-1 text-slate-400 dark:text-slate-500">
            <span class="text-[10px] font-bold uppercase tracking-wider break-words">Total Accounts</span>
            <i class="fa-solid fa-users text-blue-600 dark:text-blue-400 flex-shrink-0"></i>
        </div>
        <p class="text-xl font-black text-slate-900 dark:text-slate-100 mt-1"><?= $totalUsers ?></p>
        <span class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 block break-words">Managed in CICI Registry</span>
    </div>

    <div class="bg-white dark:bg-[#111c36] rounded-xl border border-slate-200 dark:border-slate-800 p-3.5 shadow-sm transition-colors min-w-0">
        <div class="flex items-center justify-between gap-1 text-slate-400 dark:text-slate-500">
            <span class="text-[10px] font-bold uppercase tracking-wider break-words">Active Faculty</span>
            <i class="fa-solid fa-user-check text-emerald-600 dark:text-emerald-400 flex-shrink-0"></i>
        </div>
        <p class="text-xl font-black text-emerald-700 dark:text-emerald-400 mt-1"><?= $activeUsers ?></p>
        <span class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-0.5 block break-words">Authorized for Ingestion</span>
    </div>

    <div class="bg-white dark:bg-[#111c36] rounded-xl border border-slate-200 dark:border-slate-800 p-3.5 shadow-sm transition-colors min-w-0">
        <div class="flex items-center justify-between gap-1 text-slate-400 dark:text-slate-500">
            <span class="text-[10px] font-bold uppercase tracking-wider break-words">Administrators</span>
            <i class="fa-solid fa-user-shield text-indigo-600 dark:text-indigo-400 flex-shrink-0"></i>
        </div>
        <p class="text-xl font-black text-indigo-700 dark:text-indigo-400 mt-1"><?= $deanCount ?></p>
        <span class="text-[10px] text-indigo-600 dark:text-indigo-400 mt-0.5 block break-words">Dean Clearance Officers</span>
    </div>

    <div class="bg-white dark:bg-[#111c36] rounded-xl border border-slate-200 dark:border-slate-800 p-3.5 shadow-sm transition-colors min-w-0">
        <div class="flex items-center justify-between gap-1 text-slate-400 dark:text-slate-500">
            <span class="text-[10px] font-bold uppercase tracking-wider break-words">Suspended</span>
            <i class="fa-solid fa-user-slash text-rose-500 dark:text-rose-400 flex-shrink-0"></i>
        </div>
        <p class="text-xl font-black text-rose-600 dark:text-rose-400 mt-1"><?= $inactiveUsers ?></p>
        <span class="text-[10px] text-rose-500 dark:text-rose-400 mt-0.5 block break-words">Access Blocked Server-Side</span>
    </div>
</div>

<!-- Search & Filtering Toolbar -->
<div class="bg-white dark:bg-[#111c36] rounded-xl border border-slate-200 dark:border-slate-800 p-3 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs transition-colors">
    <form method="GET" action="users.php" class="flex-1 flex flex-wrap items-center gap-2 min-w-0">
        <div class="relative w-full sm:w-auto sm:flex-1 sm:min-w-[200px] min-w-0">
            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-2.5"></i>
            <input type="text" id="usersSearchInput" name="search" value="<?= htmlspecialchars($search) ?>"
                   oninput="filterUsersLive(this.value)"
                   placeholder="Live search by name, CICI ID, email, or employee number..."
                   class="w-full pl-8 pr-3 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 focus:bg-white dark:focus:bg-slate-900 transition-all">
        </div>

        <select name="status" onchange="this.form.submit()"
                class="flex-1 sm:flex-none px-3 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs text-slate-700 dark:text-slate-200 focus:outline-none focus:border-blue-500">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active Only</option>
            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Suspended Only</option>
        </select>

        <button type="submit" class="px-3 py-1.5 bg-[#0d2342] dark:bg-slate-800 text-white rounded-lg font-bold text-xs hover:bg-[#14335e] dark:hover:bg-slate-700 border border-transparent dark:border-slate-700 transition-all cursor-pointer">
            Filter
        </button>

        <?php if ($search !== '' || $statusFilter !== 'all'): ?>
            <a href="users.php" class="text-rose-600 dark:text-rose-400 hover:underline text-xs flex items-center gap-1">
                <i class="fa-solid fa-xmark"></i> Clear
            </a>
        <?php endif; ?>
    </form>

    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">
        Showing <strong><?= count($users) ?></strong> Registered Accounts
    </div>
</div>

<!-- Users Table -->
<div class="bg-white dark:bg-[#111c36] rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden transition-colors">
    <div class="w-full">
        <table class="w-full table-fixed sm:table-auto text-left text-xs border-collapse">
            <thead>
                <tr class="bg-slate-50 dark:bg-slate-900/90 text-slate-700 dark:text-slate-300 font-bold border-b border-slate-200 dark:border-slate-800 text-[11px] uppercase tracking-wider">
                    <th class="py-2.5 px-2 sm:px-2.5 whitespace-normal break-words">User & Profile</th>
                    <th class="py-2.5 px-2.5 hidden sm:table-cell whitespace-normal break-words">Role</th>
                    <th class="py-2.5 px-2.5 hidden lg:table-cell whitespace-normal break-words">Rank & Department</th>
                    <th class="py-2.5 px-2.5 hidden xl:table-cell whitespace-normal break-words">Employee ID</th>
                    <th class="py-2.5 px-2.5 hidden md:table-cell text-center whitespace-normal break-words">Archived Assets</th>
                    <th class="py-2.5 px-2.5 hidden sm:table-cell text-center whitespace-normal break-words">Status</th>
                    <th class="w-[100px] sm:w-auto py-2.5 px-2 sm:px-2.5 text-right whitespace-normal">Actions</th>
                </tr>
            </thead>
            <tbody id="users-table-body" class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" class="p-12 text-center text-slate-400 dark:text-slate-500">
                            <i class="fa-solid fa-user-xmark text-3xl mb-2 block"></i>
                            No users found matching your search criteria.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u):
                        $isActive = !isset($u['is_active']) || (int)$u['is_active'] === 1;
                        $isSelf = (int)$u['id'] === (int)$currentUser['id'];
                    ?>
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition-colors <?= !$isActive ? 'bg-rose-50/30 dark:bg-rose-950/20' : '' ?>">
                            <td class="py-2.5 px-2 sm:px-2.5 whitespace-normal break-words [overflow-wrap:anywhere]">
                                <div class="flex items-start sm:items-center gap-2.5 min-w-0">
                                    <?php $rowAvatar = (!empty($u['avatar_path']) && is_file(BASE_DIR . '/public/' . $u['avatar_path'])) ? $u['avatar_path'] : ''; ?>
                                    <div class="w-8 h-8 rounded-full overflow-hidden <?= $u['role'] === 'dean' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' ?> flex items-center justify-center font-bold text-xs flex-shrink-0 shadow-inner">
                                        <?php if ($rowAvatar): ?>
                                            <img src="<?= htmlspecialchars($rowAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($u['full_name'], ENT_QUOTES, 'UTF-8') ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <?= htmlspecialchars(mb_strtoupper(mb_substr($u['full_name'] ?? 'U', 0, 1, 'UTF-8')), ENT_QUOTES, 'UTF-8') ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <strong class="text-slate-900 dark:text-slate-100 block break-words"><?= htmlspecialchars($u['full_name']) ?></strong>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 font-mono block break-all">@<?= htmlspecialchars($u['username']) ?> &bull; <?= htmlspecialchars($u['email'] ?? 'No email') ?></span>
                                        <div class="xl:hidden flex flex-wrap items-center gap-1.5 mt-1 text-[10px]">
                                            <span class="sm:hidden inline-flex items-center gap-1 px-1.5 py-0.5 rounded font-bold uppercase <?= $u['role'] === 'dean' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800' : 'bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800' ?>">
                                                <?= strtoupper($u['role']) ?>
                                            </span>
                                            <span class="sm:hidden inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full font-bold <?= $isActive ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800' ?>">
                                                <?= $isActive ? 'Active' : 'Suspended' ?>
                                            </span>
                                            <span class="lg:hidden text-slate-600 dark:text-slate-300 font-medium break-words">
                                                <?= htmlspecialchars($u['academic_rank'] ?? 'Faculty') ?> (<?= htmlspecialchars($u['department'] ?? 'CICI') ?>)
                                            </span>
                                            <span class="font-mono text-slate-500 dark:text-slate-400">
                                                ID: <?= htmlspecialchars($u['employee_id'] ?? 'N/A') ?>
                                            </span>
                                            <span class="md:hidden font-mono text-slate-500 dark:text-slate-400">
                                                &bull; <?= (int)($u['cert_count'] ?? $u['certificate_count'] ?? 0) ?> records
                                            </span>
                                            <?php $isOnline = !empty($u['last_seen_at']) && strtotime($u['last_seen_at']) >= (time() - 120); ?>
                                            <span class="inline-flex items-center gap-1 ml-1 text-[10px] font-semibold <?= $isOnline ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' ?>">
                                                <span class="w-1.5 h-1.5 rounded-full <?= $isOnline ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                                                <?= $isOnline ? 'Online' : 'Offline' ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-2.5 px-2.5 hidden sm:table-cell whitespace-normal break-words">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase <?= $u['role'] === 'dean' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800' : 'bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800' ?>">
                                    <i class="fa-solid <?= $u['role'] === 'dean' ? 'fa-shield-halved' : 'fa-user' ?> text-[9px]"></i>
                                    <span><?= strtoupper($u['role']) ?></span>
                                </span>
                            </td>

                            <td class="py-2.5 px-2.5 hidden lg:table-cell whitespace-normal break-words">
                                <span class="text-slate-800 dark:text-slate-200 font-medium block"><?= htmlspecialchars($u['academic_rank'] ?? 'Faculty') ?></span>
                                <span class="text-[10px] text-slate-400 dark:text-slate-500"><?= htmlspecialchars($u['department'] ?? 'CICI') ?></span>
                            </td>

                            <td class="py-2.5 px-2.5 hidden xl:table-cell font-mono text-[11px] text-slate-600 dark:text-slate-400 whitespace-normal break-words">
                                <?= htmlspecialchars($u['employee_id'] ?? 'N/A') ?>
                            </td>

                            <td class="py-2.5 px-2.5 hidden md:table-cell text-center whitespace-normal break-words">
                                <span class="inline-block px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold font-mono text-[10px] border border-slate-200 dark:border-slate-700">
                                    <?= (int)($u['cert_count'] ?? $u['certificate_count'] ?? 0) ?> records
                                </span>
                            </td>

                            <td class="py-2.5 px-2.5 hidden sm:table-cell text-center whitespace-normal">
                                <?php if ($isActive): ?>
                                    <span id="user-status-badge-<?= (int)$u['id'] ?>" class="inline-flex items-center justify-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 transition-colors">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                    </span>
                                <?php else: ?>
                                    <span id="user-status-badge-<?= (int)$u['id'] ?>" class="inline-flex items-center justify-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800 transition-colors">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Suspended
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="py-2.5 px-2 sm:px-2.5 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1">
                                    <button type="button" onclick="openFacultyHistoryModal(<?= (int)$u['id'] ?>, <?= htmlspecialchars(json_encode($u['full_name']), ENT_QUOTES, 'UTF-8') ?>)"
                                            class="touch-target p-1.5 rounded bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-blue-700 dark:text-blue-400 text-xs transition-all cursor-pointer"
                                            title="Faculty Personal History">
                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                    </button>

                                    <button type="button" onclick="openEditUserModal(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, 'UTF-8') ?>)"
                                            class="touch-target p-1.5 rounded bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs transition-all cursor-pointer"
                                            title="Edit Profile">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    <button type="button" onclick="openResetPasswordModal(<?= (int)$u['id'] ?>, <?= htmlspecialchars(json_encode($u['full_name']), ENT_QUOTES, 'UTF-8') ?>)"
                                            class="touch-target p-1.5 rounded bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-amber-700 dark:text-amber-400 text-xs transition-all cursor-pointer"
                                            title="Reset Security Password">
                                        <i class="fa-solid fa-key"></i>
                                    </button>

                                    <?php if (!$isSelf): ?>
                                        <button type="button" id="user-status-btn-<?= (int)$u['id'] ?>" onclick="toggleUserStatus(<?= (int)$u['id'] ?>, <?= htmlspecialchars(json_encode($u['full_name']), ENT_QUOTES, 'UTF-8') ?>, <?= $isActive ? 'true' : 'false' ?>)"
                                                class="touch-target p-1.5 rounded <?= $isActive ? 'hover:bg-rose-100 dark:hover:bg-rose-950/60 text-slate-400 hover:text-rose-600 dark:hover:text-rose-400' : 'hover:bg-emerald-100 dark:hover:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400' ?> text-xs transition-all cursor-pointer"
                                                title="<?= $isActive ? 'Suspend User Access' : 'Reactivate User Access' ?>">
                                            <i class="fa-solid <?= $isActive ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal 1: Provision New User -->
<div id="modal-create-user" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="modal-card-anim bg-white dark:bg-[#111c36] rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl max-w-lg w-full max-h-[90dvh] flex flex-col p-4 sm:p-6 space-y-4 overflow-hidden">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800 flex-shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <i class="fa-solid fa-user-plus text-emerald-600 dark:text-emerald-400 text-sm flex-shrink-0"></i>
                <h3 class="modal-title text-sm font-bold text-slate-900 dark:text-slate-100 break-words">Provision New Academic Account</h3>
            </div>
            <button type="button" onclick="closeCreateUserModal()" aria-label="Close modal" class="touch-target p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 flex-shrink-0">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="createUserForm" onsubmit="submitCreateUser(event)" class="flex-1 min-h-0 space-y-3 text-xs overflow-y-auto pr-1">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="min-w-0">
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Username (CICI ID): *</label>
                    <input type="text" id="new_username" required placeholder="e.g., juan.delacruz"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
                </div>
                <div class="min-w-0">
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Temporary Password: *</label>
                    <div class="relative">
                        <input type="password" id="new_password" required minlength="8"
                               pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}"
                               title="Minimum 8 characters with uppercase, lowercase, number, and special character"
                               placeholder="Min. 8 chars (Aa1!)"
                               class="w-full pl-3 pr-9 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
                        <button type="button" onclick="const i=document.getElementById('new_password');const ic=this.querySelector('i');if(i.type==='password'){i.type='text';ic.className='fa-regular fa-eye-slash';}else{i.type='password';ic.className='fa-regular fa-eye';}"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                                title="Show / Hide Password">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                    <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">Must include uppercase, lowercase, number, and special character.</p>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Full Name (with Honorifics): *</label>
                <input type="text" id="new_fullname" required placeholder="e.g., Prof. Juan D. Dela Cruz, MIT"
                       class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Official Email:</label>
                    <input type="email" id="new_email" placeholder="juan.delacruz@isufst.edu.ph"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Role Clearance: *</label>
                    <select id="new_role" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-blue-500 font-medium transition-colors">
                        <option value="faculty" class="bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100" selected>Faculty (Standard Vault & Pipeline Access)</option>
                        <option value="dean" class="bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">Dean (Administrative Oversight & Audits)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Employee ID Number:</label>
                    <input type="text" id="new_empid" placeholder="e.g., ISUFST-2026-042"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Academic Rank:</label>
                    <select id="new_rank" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-blue-500 font-medium transition-colors">
                        <option value="Instructor I">Instructor I</option>
                        <option value="Instructor II">Instructor II</option>
                        <option value="Instructor III">Instructor III</option>
                        <option value="Assistant Professor I">Assistant Professor I</option>
                        <option value="Assistant Professor II">Assistant Professor II</option>
                        <option value="Assistant Professor III">Assistant Professor III</option>
                        <option value="Assistant Professor IV">Assistant Professor IV</option>
                        <option value="Associate Professor I">Associate Professor I</option>
                        <option value="Associate Professor II">Associate Professor II</option>
                        <option value="Associate Professor III">Associate Professor III</option>
                        <option value="Associate Professor IV">Associate Professor IV</option>
                        <option value="Associate Professor V">Associate Professor V</option>
                        <option value="Professor I">Professor I</option>
                        <option value="Professor II">Professor II</option>
                        <option value="Professor III">Professor III</option>
                        <option value="Professor IV">Professor IV</option>
                        <option value="Professor V">Professor V</option>
                        <option value="Professor VI">Professor VI</option>
                        <option value="College Dean">College Dean</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Specialization / Discipline:</label>
                <input type="text" id="new_spec" placeholder="e.g., Cybersecurity, Data Science, Software Engineering"
                       class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-end gap-2">
                <button type="button" onclick="closeCreateUserModal()" class="px-4 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold transition-colors">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#1da055] hover:bg-[#188c49] text-white font-bold shadow-md shadow-emerald-600/20 transition-colors">
                    Create Account
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Edit Profile -->
<div id="modal-edit-user" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="modal-card-anim bg-white dark:bg-[#111c36] rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl max-w-lg w-full max-h-[90dvh] flex flex-col p-4 sm:p-6 space-y-4 overflow-hidden">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800 flex-shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <i class="fa-solid fa-user-pen text-blue-600 dark:text-blue-400 text-sm flex-shrink-0"></i>
                <h3 class="modal-title text-sm font-bold text-slate-900 dark:text-slate-100 break-words">Update User Record</h3>
            </div>
            <button type="button" onclick="closeEditUserModal()" aria-label="Close modal" class="touch-target p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 flex-shrink-0">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="editUserForm" onsubmit="submitEditUser(event)" class="flex-1 min-h-0 space-y-3 text-xs overflow-y-auto pr-1">
            <input type="hidden" id="edit_user_id">

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Username: *</label>
                <input type="text" id="edit_username" required minlength="3" maxlength="32"
                       pattern="[a-zA-Z0-9._-]{3,32}"
                       title="3-32 characters: letters, numbers, dots, underscores, or hyphens"
                       placeholder="e.g., juan.delacruz"
                       class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Full Name: *</label>
                <input type="text" id="edit_fullname" required
                       class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="min-w-0">
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Official Email:</label>
                    <input type="email" id="edit_email"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
                </div>
                <div class="min-w-0">
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Role Clearance: *</label>
                    <select id="edit_role" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-blue-500 font-medium transition-colors">
                        <option value="faculty" class="bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">Faculty</option>
                        <option value="dean" class="bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">Dean</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Employee ID:</label>
                    <input type="text" id="edit_empid"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Academic Rank:</label>
                    <select id="edit_rank" class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-blue-500 font-medium transition-colors">
                        <option value="Instructor I">Instructor I</option>
                        <option value="Instructor II">Instructor II</option>
                        <option value="Instructor III">Instructor III</option>
                        <option value="Assistant Professor I">Assistant Professor I</option>
                        <option value="Assistant Professor II">Assistant Professor II</option>
                        <option value="Assistant Professor III">Assistant Professor III</option>
                        <option value="Assistant Professor IV">Assistant Professor IV</option>
                        <option value="Associate Professor I">Associate Professor I</option>
                        <option value="Associate Professor II">Associate Professor II</option>
                        <option value="Associate Professor III">Associate Professor III</option>
                        <option value="Associate Professor IV">Associate Professor IV</option>
                        <option value="Associate Professor V">Associate Professor V</option>
                        <option value="Professor I">Professor I</option>
                        <option value="Professor II">Professor II</option>
                        <option value="Professor III">Professor III</option>
                        <option value="Professor IV">Professor IV</option>
                        <option value="Professor V">Professor V</option>
                        <option value="Professor VI">Professor VI</option>
                        <option value="College Dean">College Dean</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Specialization:</label>
                <input type="text" id="edit_spec"
                       class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-end gap-2">
                <button type="button" onclick="closeEditUserModal()" class="px-4 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold transition-colors">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#0d2342] hover:bg-[#14335e] dark:bg-blue-600 dark:hover:bg-blue-500 text-white font-bold shadow-md transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 3: Reset Password -->
<div id="modal-reset-pass" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="modal-card-anim bg-white dark:bg-[#111c36] rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl max-w-sm w-full max-h-[90dvh] flex flex-col overflow-hidden p-4 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800 flex-shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <i class="fa-solid fa-key text-amber-600 dark:text-amber-400 text-sm flex-shrink-0"></i>
                <h3 class="modal-title text-sm font-bold text-slate-900 dark:text-slate-100 break-words">Reset User Password</h3>
            </div>
            <button type="button" onclick="closeResetPasswordModal()" aria-label="Close modal" class="touch-target p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 flex-shrink-0">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="resetPassForm" onsubmit="submitResetPassword(event)" class="flex-1 min-h-0 overflow-y-auto space-y-3 text-xs pr-1">
            <input type="hidden" id="reset_user_id">
            <p class="text-slate-600 dark:text-slate-400 text-xs break-words">
                Resetting credentials for: <strong id="reset_user_name" class="text-slate-900 dark:text-slate-100 break-words"></strong>
            </p>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">New Password (Bcrypt Hashed): *</label>
                <div class="relative">
                    <input type="password" id="reset_new_password" required minlength="6" placeholder="Min. 6 characters"
                           class="w-full pl-3 pr-9 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-colors">
                    <button type="button" onclick="const i=document.getElementById('reset_new_password');const ic=this.querySelector('i');if(i.type==='password'){i.type='text';ic.className='fa-regular fa-eye-slash';}else{i.type='password';ic.className='fa-regular fa-eye';}"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                            title="Show / Hide Password" aria-label="Show or hide password">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-end gap-2">
                <button type="button" onclick="closeResetPasswordModal()" class="px-4 py-2 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold transition-colors">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-500 text-white font-bold shadow-md shadow-amber-600/20 transition-colors">
                    Set New Password
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openCreateUserModal() {
        if (typeof setBodyModalLock === 'function') setBodyModalLock(true);
        document.getElementById('modal-create-user').classList.remove('hidden');
    }
    function closeCreateUserModal() {
        document.getElementById('modal-create-user').classList.add('hidden');
        if (typeof setBodyModalLock === 'function') setBodyModalLock(false);
        document.getElementById('createUserForm').reset();
    }

    function openEditUserModal(user) {
        document.getElementById('edit_user_id').value = user.id;
        document.getElementById('edit_username').value = user.username || '';
        document.getElementById('edit_fullname').value = user.full_name || '';
        document.getElementById('edit_email').value = user.email || '';
        const roleSelect = document.getElementById('edit_role');
        roleSelect.value = user.role || 'faculty';
        if (parseInt(user.id) === <?= (int)$currentUser['id'] ?>) {
            roleSelect.disabled = true;
            roleSelect.title = 'Self-demotion is restricted to protect administrative access';
        } else {
            roleSelect.disabled = false;
            roleSelect.title = '';
        }
        document.getElementById('edit_empid').value = user.employee_id || '';
        const rankSelect = document.getElementById('edit_rank');
        const rankVal = (user.academic_rank || '').trim();
        if (rankVal && !Array.from(rankSelect.options).some(o => o.value === rankVal)) {
            const opt = document.createElement('option');
            opt.value = rankVal;
            opt.textContent = rankVal;
            rankSelect.appendChild(opt);
        }
        rankSelect.value = rankVal || 'Instructor I';
        document.getElementById('edit_spec').value = user.specialization || '';
        if (typeof setBodyModalLock === 'function') setBodyModalLock(true);
        document.getElementById('modal-edit-user').classList.remove('hidden');
    }
    function closeEditUserModal() {
        document.getElementById('modal-edit-user').classList.add('hidden');
        if (typeof setBodyModalLock === 'function') setBodyModalLock(false);
    }

    function openResetPasswordModal(id, name) {
        document.getElementById('reset_user_id').value = id;
        document.getElementById('reset_user_name').textContent = name;
        const resetInput = document.getElementById('reset_new_password');
        resetInput.value = '';
        resetInput.type = 'password';
        const resetIcon = resetInput.parentElement ? resetInput.parentElement.querySelector('button i') : null;
        if (resetIcon) resetIcon.className = 'fa-regular fa-eye';
        if (typeof setBodyModalLock === 'function') setBodyModalLock(true);
        document.getElementById('modal-reset-pass').classList.remove('hidden');
    }
    function closeResetPasswordModal() {
        document.getElementById('modal-reset-pass').classList.add('hidden');
        if (typeof setBodyModalLock === 'function') setBodyModalLock(false);
    }

    function submitCreateUser(e) {
        e.preventDefault();
        const payload = {
            action: 'create',
            username: document.getElementById('new_username').value,
            password: document.getElementById('new_password').value,
            full_name: document.getElementById('new_fullname').value,
            email: document.getElementById('new_email').value,
            role: document.getElementById('new_role').value,
            employee_id: document.getElementById('new_empid').value,
            academic_rank: document.getElementById('new_rank').value,
            specialization: document.getElementById('new_spec').value,
            csrf_token: window.CSRF_TOKEN || ''
        };

        fetch('api/user_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.CSRF_TOKEN || ''
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                closeCreateUserModal();
                showSystemAlert({
                    title: 'Account Provisioned',
                    message: data.message,
                    type: 'success',
                    onOk: () => location.reload()
                });
            } else {
                showSystemAlert({
                    title: 'Provisioning Failed',
                    message: data.message,
                    type: 'error'
                });
            }
        })
        .catch(err => {
            showSystemAlert({ title: 'Error', message: err.message, type: 'error' });
        });
    }

    function submitEditUser(e) {
        e.preventDefault();
        const payload = {
            action: 'update_profile',
            user_id: document.getElementById('edit_user_id').value,
            username: document.getElementById('edit_username').value,
            full_name: document.getElementById('edit_fullname').value,
            email: document.getElementById('edit_email').value,
            role: document.getElementById('edit_role').value,
            employee_id: document.getElementById('edit_empid').value,
            academic_rank: document.getElementById('edit_rank').value,
            specialization: document.getElementById('edit_spec').value,
            csrf_token: window.CSRF_TOKEN || ''
        };

        fetch('api/user_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.CSRF_TOKEN || ''
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                closeEditUserModal();
                showSystemAlert({
                    title: 'Profile Updated',
                    message: data.message,
                    type: 'success',
                    onOk: () => location.reload()
                });
            } else {
                showSystemAlert({
                    title: 'Update Failed',
                    message: data.message,
                    type: 'error'
                });
            }
        })
        .catch(err => {
            showSystemAlert({ title: 'Error', message: err.message, type: 'error' });
        });
    }

    function submitResetPassword(e) {
        e.preventDefault();
        const payload = {
            action: 'reset_password',
            user_id: document.getElementById('reset_user_id').value,
            new_password: document.getElementById('reset_new_password').value,
            csrf_token: window.CSRF_TOKEN || ''
        };

        fetch('api/user_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': window.CSRF_TOKEN || ''
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                closeResetPasswordModal();
                showSystemAlert({
                    title: 'Password Updated',
                    message: data.message,
                    type: 'success'
                });
            } else {
                showSystemAlert({
                    title: 'Reset Failed',
                    message: data.message,
                    type: 'error'
                });
            }
        })
        .catch(err => {
            showSystemAlert({ title: 'Error', message: err.message, type: 'error' });
        });
    }

    function toggleUserStatus(userId, fullName, currentlyActive) {
        const actionWord = currentlyActive ? 'suspend' : 'reactivate';
        showSystemConfirm({
            title: `Confirm Account ${currentlyActive ? 'Suspension' : 'Reactivation'}`,
            message: `Are you sure you wish to ${actionWord} the account for "${fullName}"? ${currentlyActive ? 'This will immediately revoke their ability to sign in or ingest records.' : 'This will restore their access to the personal vault.'}`,
            type: currentlyActive ? 'danger' : 'info',
            confirmText: `Yes, ${actionWord.toUpperCase()}`,
            onConfirm: function() {
                // #6 Optimistic UI Update: Immediately reflect target state in row badge & button
                const badgeEl = document.getElementById(`user-status-badge-${userId}`);
                const btnEl = document.getElementById(`user-status-btn-${userId}`);
                const prevBadgeHtml = badgeEl ? badgeEl.innerHTML : '';
                const prevBadgeClass = badgeEl ? badgeEl.className : '';
                const prevBtnHtml = btnEl ? btnEl.innerHTML : '';
                const prevBtnClass = btnEl ? btnEl.className : '';

                const nextActive = !currentlyActive;
                if (badgeEl) {
                    if (nextActive) {
                        badgeEl.className = 'inline-flex items-center justify-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 transition-colors';
                        badgeEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active';
                    } else {
                        badgeEl.className = 'inline-flex items-center justify-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800 transition-colors';
                        badgeEl.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Suspended';
                    }
                }
                if (btnEl) {
                    btnEl.innerHTML = `<i class="fa-solid ${nextActive ? 'fa-user-slash' : 'fa-user-check'}"></i>`;
                }

                const rollbackOptimisticUi = function() {
                    if (badgeEl) {
                        badgeEl.className = prevBadgeClass;
                        badgeEl.innerHTML = prevBadgeHtml;
                    }
                    if (btnEl) {
                        btnEl.className = prevBtnClass;
                        btnEl.innerHTML = prevBtnHtml;
                    }
                };

                fetch('api/user_handler.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': window.CSRF_TOKEN || ''
                    },
                    body: JSON.stringify({
                        action: 'toggle_status',
                        user_id: userId,
                        csrf_token: window.CSRF_TOKEN || ''
                    })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        showSystemAlert({
                            title: 'Status Updated',
                            message: data.message,
                            type: 'success',
                            onOk: () => location.reload()
                        });
                    } else {
                        rollbackOptimisticUi();
                        showSystemAlert({ title: 'Error', message: data.message, type: 'error' });
                    }
                })
                .catch(err => {
                    rollbackOptimisticUi();
                    showSystemAlert({ title: 'Error', message: err.message, type: 'error' });
                });
            }
        });
    }

    function filterUsersLive(term) {
        const query = (term || '').toLowerCase().trim();
        const tbody = document.getElementById('users-table-body');
        if (!tbody) return;
        tbody.querySelectorAll('tr').forEach(row => {
            const text = (row.textContent || '').toLowerCase();
            row.style.display = (!query || text.includes(query)) ? '' : 'none';
        });
    }
</script>

<dialog id="facultyHistoryModal" class="m-auto w-[calc(100%-1.5rem)] max-w-3xl rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111c36] text-slate-900 dark:text-slate-100 shadow-2xl p-0 backdrop:bg-slate-950/70">
    <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
        <div>
            <h3 class="text-base font-bold" id="fhModalTitle">Faculty Personal History</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400" id="fhModalSub">Loading profile &amp; activity...</p>
        </div>
        <button type="button" onclick="document.getElementById('facultyHistoryModal').close()" class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div id="fhModalBody" class="p-4 sm:p-5 max-h-[70vh] overflow-y-auto space-y-4 text-xs"></div>
</dialog>
<script>
async function openFacultyHistoryModal(userId, fullName) {
    const dlg = document.getElementById('facultyHistoryModal');
    const title = document.getElementById('fhModalTitle');
    const sub = document.getElementById('fhModalSub');
    const body = document.getElementById('fhModalBody');
    if (!dlg || !body) return;
    title.textContent = fullName + ' — Personal History';
    sub.textContent = 'Loading records and activity...';
    body.innerHTML = '<div class="py-8 text-center text-slate-400">Loading...</div>';
    dlg.showModal();
    try {
        const res = await fetch('api/faculty_history.php?user_id=' + encodeURIComponent(userId));
        const data = await res.json();
        if (data.status !== 'success') {
            body.innerHTML = '<div class="p-4 text-rose-500">' + (data.message || 'Failed to load history.') + '</div>';
            return;
        }
        const u = data.user || {};
        sub.textContent = (u.academic_rank || u.role || 'Faculty') + ' • ' + (u.department || 'CICT') + (u.email ? ' • ' + u.email : '');
        const certs = data.certificates || [];
        const acts = data.activities || [];
        const esc = s => String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

        let html = '<div><h4 class="font-bold text-slate-800 dark:text-slate-200 mb-2">Uploaded Records (' + certs.length + ')</h4>';
        if (!certs.length) {
            html += '<p class="text-slate-400 italic">No records uploaded yet.</p>';
        } else {
            html += '<div class="space-y-1.5">' + certs.map(c =>
                '<div class="p-2.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 flex items-center justify-between gap-2">' +
                '<div class="min-w-0"><div class="font-semibold truncate">' + esc(c.title) + '</div><div class="text-[11px] text-slate-500">' + esc(c.category) + ' • ' + esc(c.issuer) + '</div></div>' +
                '<div class="text-[11px] text-slate-500 shrink-0">' + esc(c.date_issued || c.created_at) + '</div></div>'
            ).join('') + '</div>';
        }
        html += '</div><div><h4 class="font-bold text-slate-800 dark:text-slate-200 mb-2">Activity Timeline (' + acts.length + ')</h4>';
        if (!acts.length) {
            html += '<p class="text-slate-400 italic">No recorded activity yet.</p>';
        } else {
            html += '<div class="space-y-1.5">' + acts.map(a =>
                '<div class="p-2 rounded-lg border border-slate-200 dark:border-slate-800 flex items-start justify-between gap-2">' +
                '<div class="min-w-0"><span class="font-bold text-blue-600 dark:text-blue-400">' + esc(a.action) + '</span> <span class="text-slate-600 dark:text-slate-300">' + esc(a.details) + '</span></div>' +
                '<div class="text-[11px] text-slate-400 shrink-0">' + esc(a.created_at) + '</div></div>'
            ).join('') + '</div>';
        }
        html += '</div>';
        body.innerHTML = html;
    } catch (e) {
        body.innerHTML = '<div class="p-4 text-rose-500">Network error loading history.</div>';
    }
}
</script>
<?php require_once __DIR__ . '/../layouts/layout_end.php'; ?>
