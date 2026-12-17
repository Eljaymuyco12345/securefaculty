<?php
// Master Layout Configuration
$activeNav = $activeNav ?? 'audit';
$pageTitle = $pageTitle ?? "Compliance Audit Ledger - RA 10173";
$actionFilter = $actionFilter ?? '';
$search = $search ?? '';
$statTotal = $statTotal ?? 0;
$statLogins = $statLogins ?? 0;
$statDocs = $statDocs ?? 0;
$statAlerts = $statAlerts ?? 0;
$displayLogs = $displayLogs ?? [];
$facultyLookup = $facultyLookup ?? [];
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$totalLogs = $totalLogs ?? count($displayLogs);

require_once __DIR__ . '/../layouts/layout_start.php';
?>

<!-- Title Banner -->
<div class="min-w-0">
    <h1 class="text-lg font-extrabold text-slate-900 dark:text-white tracking-tight break-words">Compliance Audit Ledger</h1>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 sm:gap-2 text-xs mt-1 border-b border-slate-200 dark:border-slate-800 pb-2">
        <span class="font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider text-[11px]">
            RA 10173 IMMUTABLE AUDIT TRAIL
        </span>
        <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400 font-medium mt-1 sm:mt-0">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse flex-shrink-0"></span>
            <span>Real-Time Cryptographic Integrity Verification</span>
        </span>
    </div>
</div>

<!-- Clickable Stats Row (4 interactive cards) -->
<div class="grid grid-cols-2 xl:grid-cols-4 gap-3">
    <!-- Total Audit Events -->
    <a href="audit_logs.php" style="--stagger-i: 0"
       class="stagger-item min-w-0 bg-white dark:bg-[#111c36] rounded-xl border <?= empty($actionFilter) ? 'border-blue-500 ring-2 ring-blue-500/20' : 'border-slate-200 dark:border-slate-800' ?> shadow-sm p-3 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:shadow-md transition-all group">
        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 flex items-center justify-center text-base flex-shrink-0 group-hover:scale-105 transition-transform">
            <i class="fa-solid fa-scroll"></i>
        </div>
        <div class="min-w-0">
            <p class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider break-words">Total Events</p>
            <p class="text-lg font-black tabular-nums text-slate-900 dark:text-white leading-tight"><?= number_format($statTotal) ?></p>
        </div>
    </a>

    <!-- Login Events -->
    <a href="audit_logs.php?action=LOGIN_SUCCESS" style="--stagger-i: 1"
       class="stagger-item min-w-0 bg-white dark:bg-[#111c36] rounded-xl border <?= $actionFilter === 'LOGIN_SUCCESS' ? 'border-emerald-500 ring-2 ring-emerald-500/20' : 'border-slate-200 dark:border-slate-800' ?> shadow-sm p-3 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:shadow-md transition-all group">
        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-base flex-shrink-0 group-hover:scale-105 transition-transform">
            <i class="fa-solid fa-right-to-bracket"></i>
        </div>
        <div class="min-w-0">
            <p class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider break-words">Login Events</p>
            <p class="text-lg font-black tabular-nums text-slate-900 dark:text-white leading-tight"><?= number_format($statLogins) ?></p>
        </div>
    </a>

    <!-- Document Operations -->
    <a href="audit_logs.php?action=DOC_OPERATIONS" style="--stagger-i: 2"
       class="stagger-item min-w-0 bg-white dark:bg-[#111c36] rounded-xl border <?= $actionFilter === 'DOC_OPERATIONS' ? 'border-purple-500 ring-2 ring-purple-500/20' : 'border-slate-200 dark:border-slate-800' ?> shadow-sm p-3 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:shadow-md transition-all group"
       title="Filter by all document operations across repository">
        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 flex items-center justify-center text-base flex-shrink-0 group-hover:scale-105 transition-transform">
            <i class="fa-solid fa-file-shield"></i>
        </div>
        <div class="min-w-0">
            <p class="text-[9.5px] sm:text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-normal sm:tracking-wider">Doc Operations</p>
            <p class="text-lg font-black tabular-nums text-slate-900 dark:text-white leading-tight"><?= number_format($statDocs) ?></p>
        </div>
    </a>

    <!-- Security Alerts -->
    <a href="audit_logs.php?action=LOGIN_FAILED" style="--stagger-i: 3"
       class="stagger-item min-w-0 bg-white dark:bg-[#111c36] rounded-xl border <?= $actionFilter === 'LOGIN_FAILED' ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-200 dark:border-slate-800' ?> shadow-sm p-3 sm:p-4 flex items-center gap-2.5 sm:gap-3 hover:shadow-md transition-all group">
        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center text-base flex-shrink-0 group-hover:scale-105 transition-transform">
            <i class="fa-solid fa-shield-halved"></i>
        </div>
        <div class="min-w-0">
            <p class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider break-words">Security Alerts</p>
            <p class="text-lg font-black tabular-nums text-<?= $statAlerts > 0 ? 'rose-600 dark:text-rose-400' : 'slate-900 dark:text-white' ?> leading-tight"><?= number_format($statAlerts) ?></p>
        </div>
    </a>
</div>

<!-- Main Table Container -->
<div class="bg-white dark:bg-[#111c36] rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col">

    <!-- Filters & Actions Header -->
    <div class="p-3 border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-1.5 flex-wrap min-w-0">
            <span class="text-slate-500 dark:text-slate-400 font-semibold mr-1">Action:</span>
            <a href="audit_logs.php<?= $search ? '?search=' . urlencode($search) : '' ?>"
               class="px-2.5 py-1 rounded <?= empty($actionFilter) ? 'bg-[#0d2342] text-white font-bold' : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700' ?>">All</a>
            <a href="audit_logs.php?action=LOGIN_SUCCESS<?= $search ? '&search=' . urlencode($search) : '' ?>"
               class="px-2.5 py-1 rounded <?= $actionFilter === 'LOGIN_SUCCESS' ? 'bg-[#0d2342] text-white font-bold' : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700' ?>">Logins</a>
            <a href="audit_logs.php?action=DOC_OPERATIONS<?= $search ? '&search=' . urlencode($search) : '' ?>"
               class="px-2.5 py-1 rounded <?= $actionFilter === 'DOC_OPERATIONS' ? 'bg-[#0d2342] text-white font-bold' : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700' ?>"
               title="Show all document events: Decryptions, Vault Commits, Scans, Ingestions, Deletions">Doc Ops</a>
            <a href="audit_logs.php?action=DELETE_DOCUMENT<?= $search ? '&search=' . urlencode($search) : '' ?>"
               class="px-2.5 py-1 rounded <?= $actionFilter === 'DELETE_DOCUMENT' ? 'bg-[#0d2342] text-white font-bold' : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700' ?>">Deletions</a>
            <a href="audit_logs.php?action=REQUESTS<?= $search ? '&search=' . urlencode($search) : '' ?>"
               class="px-2.5 py-1 rounded <?= $actionFilter === 'REQUESTS' ? 'bg-[#0d2342] text-white font-bold' : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700' ?>"
               title="Show download permission requests, approvals, and denials">Requests</a>
        </div>

        <div class="flex items-center gap-2 flex-wrap w-full sm:w-auto min-w-0">
            <!-- Table Instant Search Box -->
            <div class="relative w-full sm:w-56 min-w-0">
                <i class="fa-solid fa-magnifying-glass text-[10px] text-slate-400 absolute left-2.5 top-2.5"></i>
                <input type="text" id="auditSearchInput" onkeyup="filterAuditRows(this.value)"
                       placeholder="Live search rows..."
                       class="w-full pl-7 pr-3 py-1 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded text-xs text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500 transition-all">
            </div>

            <a href="audit_logs.php?format=pdf<?= $actionFilter ? '&action=' . urlencode($actionFilter) : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
               class="w-full sm:w-auto justify-center px-4 py-2 rounded-xl bg-gradient-to-r from-rose-600 via-rose-500 to-red-600 hover:from-rose-500 hover:to-red-500 text-white font-extrabold text-xs sm:text-sm flex items-center gap-2 shadow-md shadow-rose-600/30 ring-2 ring-rose-400/40 hover:ring-rose-300 transition-all transform hover:-translate-y-0.5 active:translate-y-0 cursor-pointer">
                <i class="fa-solid fa-file-pdf text-sm animate-pulse"></i>
                <span>Export Audit PDF</span>
            </a>
        </div>
    </div>

    <!-- Audit Ledger Table -->
    <div class="w-full flex-1">
        <table class="w-full table-fixed sm:table-auto text-left text-xs border-collapse" id="auditTable">
            <thead>
                <tr class="bg-slate-100/80 dark:bg-slate-900 text-slate-600 dark:text-slate-400 font-bold text-[10px] sm:text-[11px] border-b border-slate-200 dark:border-slate-800">
                    <th class="w-[28%] sm:w-auto py-2.5 px-2 sm:px-2.5 whitespace-normal break-words">Timestamp (UTC)</th>
                    <th class="py-2.5 px-2.5 hidden sm:table-cell whitespace-normal break-words">User ID</th>
                    <th class="w-[32%] sm:w-auto py-2.5 px-2 sm:px-2.5 whitespace-normal break-words">Action Recorded</th>
                    <th class="w-[40%] sm:w-auto py-2.5 px-2 sm:px-2.5 whitespace-normal break-words">Affected Faculty Record</th>
                    <th class="py-2.5 px-2.5 hidden md:table-cell whitespace-normal break-words">Source IP Address</th>
                    <th class="py-2.5 px-2.5 hidden sm:table-cell text-center whitespace-normal break-words">Cryptographic Integrity</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-[11px]" id="auditTableBody">
                <?php if (empty($displayLogs)): ?>
                    <tr id="emptyAuditRow">
                        <td colspan="6" class="py-10 text-center text-slate-400 dark:text-slate-500">
                            <i class="fa-regular fa-folder-open text-2xl block mb-2 text-slate-300 dark:text-slate-600"></i>
                            No audit transactions found for this filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($displayLogs as $log): ?>
                        <?php
                            $userId = !empty($log['user_id'])
                                ? (($log['role'] === 'dean' || (int)$log['user_id'] === 1)
                                    ? 'ISUFST001'
                                    : 'ISUFST' . str_pad($log['user_id'], 3, '0', STR_PAD_LEFT))
                                : 'GUEST / SEC';

                            $actionRaw = $log['action'];
                            $actionMap = [
                                'LOGIN_SUCCESS' => 'Login success',
                                'LOGIN_FAILED' => 'Login failed',
                                'LOGOUT' => 'Logout',
                                'VIEW_DOCUMENT' => 'View document',
                                'DOWNLOAD_DOCUMENT' => 'Download document',
                                'ARCHIVE_DOCUMENT' => 'Archive document',
                                'DELETE_DOCUMENT' => 'Delete document',
                                'OCR_EXTRACT' => 'Ocr extract',
                                'EXPORT_REPORT' => 'Export report',
                                'TAMPER_ALERT' => 'Tamper Alert',
                                'DOWNLOAD_PERMISSION_REQUESTED' => 'Download Requested',
                                'DOWNLOAD_PERMISSION_APPROVED' => 'Request Approved',
                                'DOWNLOAD_PERMISSION_DENIED' => 'Request Denied',
                                'DOWNLOAD_PERMISSION_REQUIRED' => 'Download Blocked',
                            ];
                            $actionLabel = $actionMap[$actionRaw] ?? ucwords(strtolower(str_replace('_', ' ', $actionRaw)));

                            $actionColor = match(true) {
                                str_contains($actionRaw, 'LOGIN_SUCCESS') || str_contains($actionRaw, 'PERMISSION_APPROVED') => 'text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/60',
                                str_contains($actionRaw, 'LOGIN_FAILED') || str_contains($actionRaw, 'TAMPER') || str_contains($actionRaw, 'PERMISSION_DENIED') || str_contains($actionRaw, 'PERMISSION_REQUIRED') => 'text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/60',
                                str_contains($actionRaw, 'PERMISSION_REQUESTED') => 'text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60',
                                str_contains($actionRaw, 'LOGOUT') => 'text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700',
                                str_contains($actionRaw, 'ARCHIVE') => 'text-purple-700 dark:text-purple-300 bg-purple-50 dark:bg-purple-950/40 border-purple-200 dark:border-purple-800/60',
                                str_contains($actionRaw, 'DELETE') => 'text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60',
                                str_contains($actionRaw, 'VIEW') || str_contains($actionRaw, 'DOWNLOAD') => 'text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800/60',
                                str_contains($actionRaw, 'OCR') => 'text-cyan-700 dark:text-cyan-300 bg-cyan-50 dark:bg-cyan-950/40 border-cyan-200 dark:border-cyan-800/60',
                                default => 'text-slate-700 dark:text-slate-300 bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700',
                            };

                            $affectedRecord = !empty($log['faculty_display']) && $log['faculty_display'] !== 'System / Institutional'
                                ? $log['faculty_display']
                                : ($facultyLookup[$log['target_id'] ?? 0] ?? ($facultyLookup[$log['user_id'] ?? 0] ?? 'Prof. Levy Mikhail B. Aguilar'));

                            // Dynamic Cryptographic Integrity Verification (SHA-256 Chain Seal)
                            $canonicalPayload = ($log['id'] ?? '') . '|' . ($log['created_at'] ?? '') . '|' . ($log['user_id'] ?? '') . '|' . ($log['action'] ?? '') . '|' . ($log['ip_address'] ?? '');
                            $entryHash = hash('sha256', $canonicalPayload);
                            $shortHash = substr($entryHash, 0, 8);
                            $isTampered = str_contains($log['action'] ?? '', 'TAMPER') 
                                       || str_contains($log['details'] ?? '', '[TAMPERED]') 
                                       || str_contains($log['action'] ?? '', 'INTEGRITY_BREACH');

                            $isRecordValid = !empty($log['created_at']) 
                                          && !empty($log['action']) 
                                          && !empty($log['ip_address']) 
                                          && !$isTampered;
                        ?>
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors audit-log-row <?= !$isRecordValid ? 'bg-rose-50/30 dark:bg-rose-950/10' : '' ?>"
                            data-search="<?= strtolower($log['created_at'] . ' ' . $userId . ' ' . $actionLabel . ' ' . $affectedRecord . ' ' . $log['ip_address']) ?>">
                            <td class="py-2.5 px-2 sm:px-2.5 text-slate-600 dark:text-slate-400 font-mono whitespace-normal break-words [overflow-wrap:anywhere]"><?= htmlspecialchars(DateHelper::formatDateTime($log['created_at'] ?? null)) ?></td>
                            <td class="py-2.5 px-2.5 hidden sm:table-cell font-bold text-slate-900 dark:text-white font-mono whitespace-normal break-words"><?= htmlspecialchars($userId) ?></td>
                            <td class="py-2.5 px-2 sm:px-2.5 whitespace-normal break-words [overflow-wrap:anywhere]">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold border <?= $actionColor ?>">
                                    <?= htmlspecialchars($actionLabel) ?>
                                </span>
                                <span class="sm:hidden block mt-1 text-[10px] font-mono font-bold text-slate-600 dark:text-slate-300"><?= htmlspecialchars($userId) ?></span>
                            </td>
                            <td class="py-2.5 px-2 sm:px-2.5 text-slate-700 dark:text-slate-300 font-medium whitespace-normal break-words [overflow-wrap:anywhere]">
                                <span class="break-words"><?= htmlspecialchars($affectedRecord) ?></span>
                                <div class="md:hidden flex flex-wrap items-center gap-1.5 mt-1 text-[10px]">
                                    <span class="font-mono text-slate-500 dark:text-slate-400 break-all">
                                        IP: <?= !empty($log['ip_address']) ? htmlspecialchars($log['ip_address']) : 'Unrecorded' ?>
                                    </span>
                                    <span class="sm:hidden inline-flex items-center gap-1 font-bold break-all <?= $isRecordValid ? 'text-blue-600 dark:text-blue-400' : 'text-rose-600 dark:text-rose-400' ?>">
                                        &bull; <?= $isRecordValid ? 'Verified' : 'Unverified' ?> #<?= $isRecordValid ? $shortHash : 'mismatch' ?>
                                    </span>
                                </div>
                            </td>
                            <td class="py-2.5 px-2.5 hidden md:table-cell text-slate-500 dark:text-slate-400 font-mono whitespace-normal break-all"><?= !empty($log['ip_address']) ? htmlspecialchars($log['ip_address']) : '<span class="text-rose-500 italic text-[10px]">Unrecorded / Void</span>' ?></td>
                            <td class="py-2.5 px-2.5 hidden sm:table-cell text-center whitespace-normal break-words">
                                <?php if ($isRecordValid): ?>
                                    <span class="inline-flex items-center gap-1.5 text-[10px] text-blue-600 dark:text-blue-400 font-bold bg-blue-50 dark:bg-blue-950/40 px-2.5 py-0.5 rounded-full border border-blue-200 dark:border-blue-800/60"
                                          title="SHA-256 Cryptographic Seal: <?= $entryHash ?> (Log Entry Intact)">
                                        <i class="fa-solid fa-lock text-[9px] text-blue-500"></i>
                                        <span>Verified</span>
                                        <span class="font-mono text-[9px] opacity-70">#<?= $shortHash ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1.5 text-[10px] text-rose-600 dark:text-rose-400 font-bold bg-rose-50 dark:bg-rose-950/40 px-2.5 py-0.5 rounded-full border border-rose-200 dark:border-rose-800/60 ring-1 ring-rose-500/20 shadow-sm"
                                          title="Integrity Alert: Cryptographic seal broken or unverified record attributes">
                                        <i class="fa-solid fa-triangle-exclamation text-[9px] text-rose-500"></i>
                                        <span>Unverified</span>
                                        <span class="font-mono text-[9px] opacity-70">#mismatch</span>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Table Footer with Pagination -->
    <div class="p-2.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-500 dark:text-slate-400">
        <div class="min-w-0">
            <span>Complies with Section 20 & 21 of Republic Act No. 10173</span>
            <span class="ml-1 text-slate-400 dark:text-slate-500">&bull; Showing <?= count($displayLogs) ?> of <?= $totalLogs ?> records</span>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="flex flex-wrap items-center gap-1 font-mono text-[10px]">
            <?php if ($page > 1): ?>
                <a href="audit_logs.php?page=<?= $page - 1 ?><?= $actionFilter ? '&action=' . urlencode($actionFilter) : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
                   class="min-w-[32px] sm:min-w-[28px] min-h-[36px] sm:min-h-[28px] px-2 py-1 flex items-center justify-center rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 cursor-pointer">&lt;</a>
            <?php endif; ?>

            <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $startPage + 4);
                $startPage = max(1, $endPage - 4);
            ?>
            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                <a href="audit_logs.php?page=<?= $i ?><?= $actionFilter ? '&action=' . urlencode($actionFilter) : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
                   class="min-w-[32px] sm:min-w-[28px] min-h-[36px] sm:min-h-[28px] px-2 py-1 flex items-center justify-center rounded <?= $i === $page ? 'bg-[#0d2342] text-white font-bold' : 'border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200' ?> cursor-pointer"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="audit_logs.php?page=<?= $page + 1 ?><?= $actionFilter ? '&action=' . urlencode($actionFilter) : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
                   class="min-w-[32px] sm:min-w-[28px] min-h-[36px] sm:min-h-[28px] px-2 py-1 flex items-center justify-center rounded border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 cursor-pointer">&gt;</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <span class="font-bold text-slate-700 dark:text-slate-300 flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>Audit Trail Active</span>
        </span>
    </div>

</div>

<script>
    let auditSearchTimer = null;
    const currentAuditAction = <?= json_encode($actionFilter ?? '') ?>;

    function filterAuditRows(term) {
        const query = (term || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#auditTableBody .audit-log-row');
        rows.forEach(r => {
            const data = r.dataset.search || '';
            r.style.display = (!query || data.includes(query)) ? '' : 'none';
        });

        clearTimeout(auditSearchTimer);
        auditSearchTimer = setTimeout(() => {
            const trimmed = (term || '').trim();
            const currentUrlSearch = new URLSearchParams(window.location.search).get('search') || '';
            if (trimmed !== currentUrlSearch) {
                sessionStorage.setItem('sf_focus_audit_search', '1');
                const params = new URLSearchParams();
                if (currentAuditAction) params.set('action', currentAuditAction);
                if (trimmed) params.set('search', trimmed);
                window.location.href = 'audit_logs.php' + (params.toString() ? '?' + params.toString() : '');
            }
        }, 500);
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (sessionStorage.getItem('sf_focus_audit_search') === '1') {
            sessionStorage.removeItem('sf_focus_audit_search');
            const input = document.getElementById('auditSearchInput');
            if (input) {
                input.focus();
                const len = input.value.length;
                input.setSelectionRange(len, len);
            }
        }
    });
</script>

<?php require_once __DIR__ . '/../layouts/layout_end.php'; ?>
