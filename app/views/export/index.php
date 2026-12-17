<?php
$records = $records ?? [];
$isDean = $isDean ?? false;
$category = $category ?? 'All';
$search = $search ?? '';
$dateFrom = $dateFrom ?? '';
$dateTo = $dateTo ?? '';
$issuedYear = $issuedYear ?? '';
$scope = $scope ?? ($_GET['scope'] ?? 'All');
$indexing = $indexing ?? ($_GET['indexing'] ?? 'All');
$targetFacultyId = $targetFacultyId ?? (!empty($_GET['faculty_id']) ? (int)$_GET['faculty_id'] : null);
$targetFacultyName = $targetFacultyName ?? '';
$facultyMembers = $facultyMembers ?? [];
$rawIds = $rawIds ?? '';
$activeNav = $activeNav ?? 'records';
$pageTitle = $pageTitle ?? 'Institutional Accreditation Report & Certificate Ledger';

if (!function_exists('renderScopeBadge')) {
    function renderScopeBadge(?string $scope): string {
        $s = trim($scope ?? '');
        $sl = strtolower($s);
        if (str_contains($sl, 'internat')) {
            return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800" title="Accreditation Scope: International"><i class="fa-solid fa-earth-americas text-[9px] text-indigo-600 dark:text-indigo-400"></i><span>International</span></span>';
        } elseif (str_contains($sl, 'nation')) {
            return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800" title="Accreditation Scope: National"><i class="fa-solid fa-flag text-[9px] text-emerald-600 dark:text-emerald-400"></i><span>National</span></span>';
        } elseif (str_contains($sl, 'region')) {
            return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800" title="Accreditation Scope: Regional"><i class="fa-solid fa-map-location-dot text-[9px] text-amber-600 dark:text-amber-400"></i><span>Regional</span></span>';
        } else {
            return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700" title="Accreditation Scope: Institutional"><i class="fa-solid fa-building-columns text-[9px] text-slate-500 dark:text-slate-400"></i><span>Institutional</span></span>';
        }
    }
}

if (!function_exists('renderIndexingBadge')) {
    function renderIndexingBadge(?string $indexing, ?string $category = null): string {
        $idx = trim($indexing ?? '');
        $idxL = strtolower($idx);
        if (str_contains($idxL, 'scopus')) {
            return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-extrabold bg-amber-500/10 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-300 dark:border-amber-700 shadow-xs" title="Indexing: Scopus Indexed"><i class="fa-solid fa-certificate text-[9px] text-amber-600 dark:text-amber-400"></i><span>Scopus Indexed</span></span>';
        } elseif (str_contains($idxL, 'web of science') || str_contains($idxL, 'wos')) {
            return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 dark:bg-purple-950/70 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800" title="Indexing: Web of Science"><i class="fa-solid fa-flask text-[9px] text-purple-600 dark:text-purple-400"></i><span>WoS</span></span>';
        } elseif (str_contains($idxL, 'peer')) {
            return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-teal-50 dark:bg-teal-950/70 text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-800" title="Indexing: Peer-Reviewed"><i class="fa-solid fa-check-double text-[9px] text-teal-600 dark:text-teal-400"></i><span>Peer-Reviewed</span></span>';
        } elseif ($idx && $idx !== 'None' && $idx !== 'N/A') {
            return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">' . htmlspecialchars($idx) . '</span>';
        }
        return '<span class="text-slate-400 dark:text-slate-500 italic text-[10px]">None</span>';
    }
}

require_once __DIR__ . '/../layouts/layout_start.php';
?>

<!-- Print Style Optimization for Physical Hardcopy Printing (Requirement 6) -->
<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm 6mm 10mm 6mm;
        }
        header, aside, footer, #reportControls, #main-sidebar, nav, .no-print, [onclick*="toggleSidebar"] {
            display: none !important;
        }
        html, body {
            background-color: #ffffff !important;
            color: #000000 !important;
            font-size: 7.5pt !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            overflow: visible !important;
            height: auto !important;
            width: 100% !important;
        }
        main {
            padding: 0 !important;
            margin: 0 !important;
            max-width: 100% !important;
            overflow: visible !important;
            width: 100% !important;
        }
        .overflow-x-auto {
            overflow: visible !important;
            display: block !important;
            width: 100% !important;
        }
        .report-sheet {
            background-color: #ffffff !important;
            color: #000000 !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
        }
        .report-sheet * {
            color-scheme: light !important;
            color: #000000 !important;
        }
        .report-sheet table {
            width: 100% !important;
            border-collapse: collapse !important;
            page-break-inside: auto !important;
            table-layout: auto !important;
        }
        .report-sheet thead {
            display: table-header-group !important; /* Repeats table header across pages */
        }
        .report-sheet thead tr {
            background-color: #f1f5f9 !important;
        }
        .report-sheet tbody {
            display: table-row-group !important;
        }
        .report-sheet tr {
            page-break-inside: avoid !important;
            page-break-after: auto !important;
        }
        .report-sheet th, .report-sheet td {
            border: 1px solid #94a3b8 !important;
            padding: 3.5px 4.5px !important;
            color: #000000 !important;
            background-color: transparent !important;
            font-size: 7.5pt !important;
            word-break: break-word !important;
            overflow-wrap: break-word !important;
        }
        .print-signature-block {
            page-break-inside: avoid !important;
        }
        .print-signature-block p {
            color: #000000 !important;
        }
    }
</style>

<!-- Controls & Actions (Hidden during physical printing) -->
<div id="reportControls" class="space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between text-xs pb-2 border-b border-slate-200 dark:border-slate-800 gap-3">
        <div class="min-w-0">
            <h1 class="text-lg font-extrabold text-slate-900 dark:text-white tracking-tight break-words">Institutional Records &amp; Accreditation Ledger</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 break-words">AACCUP / CHED Compliance Audit Readiness &amp; Official Departmental Archive Report</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="vault.php"
               class="px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs flex items-center gap-1.5 shadow-sm transition-all">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Vault</span>
            </a>
            <a href="export.php?format=pdf<?= $category !== 'All' ? '&category=' . urlencode($category) : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $dateFrom ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo ? '&date_to=' . urlencode($dateTo) : '' ?><?= $issuedYear ? '&issued_year=' . urlencode($issuedYear) : '' ?><?= ($scope && $scope !== 'All') ? '&scope=' . urlencode($scope) : '' ?><?= ($indexing && $indexing !== 'All') ? '&indexing=' . urlencode($indexing) : '' ?><?= ($isDean && $targetFacultyId) ? '&faculty_id=' . $targetFacultyId : '' ?><?= !empty($rawIds) ? '&ids=' . urlencode($rawIds) : '' ?>"
               class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 via-rose-500 to-red-600 hover:from-rose-500 hover:to-red-500 text-white font-extrabold text-sm flex items-center gap-2.5 shadow-lg shadow-rose-600/30 ring-2 ring-rose-400/40 hover:ring-rose-300 transition-all transform hover:-translate-y-0.5 active:translate-y-0 cursor-pointer">
                <i class="fa-solid fa-file-pdf text-base "></i>
                <span>Download PDF Report</span>
            </a>
        </div>
    </div>

    <!-- Interactive Date & Category Filter Bar (Client Requirement: Filter Date From & To e.g. Nov-Dec) -->
    <div class="bg-white dark:bg-[#111c36] p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3 transition-colors print:hidden">
        <?php
        $exportActiveFilters = 0;
        if (!empty($dateFrom)) $exportActiveFilters++;
        if (!empty($dateTo)) $exportActiveFilters++;
        if (!empty($issuedYear)) $exportActiveFilters++;
        if (!empty($scope) && $scope !== 'All') $exportActiveFilters++;
        if (!empty($indexing) && $indexing !== 'All') $exportActiveFilters++;
        if ($isDean && !empty($targetFacultyId)) $exportActiveFilters++;
        if (!empty($search)) $exportActiveFilters++;
        ?>
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                <i class="fa-solid fa-sliders text-blue-600 dark:text-blue-400"></i>
                <span>Filters</span>
                <?php if ($exportActiveFilters > 0): ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-blue-300"><?= $exportActiveFilters ?> active</span>
                <?php endif; ?>
            </div>
            <button type="button" id="exportFilterToggleBtn" onclick="toggleFilterPanel('exportFilterBody', 'exportFilterToggleIcon', 'sf_export_filter_collapsed', 'exportFilterToggleLabel')"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-300 transition-colors cursor-pointer">
                <span id="exportFilterToggleLabel">Hide</span>
                <i id="exportFilterToggleIcon" class="fa-solid fa-chevron-up text-[10px]"></i>
            </button>
        </div>
        <div id="exportFilterBody">
        <form method="GET" action="export.php" id="exportFilterForm" class="space-y-3">
            <?php if (!empty($rawIds)): ?>
                <input type="hidden" name="ids" value="<?= htmlspecialchars($rawIds) ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 <?= $isDean ? 'xl:grid-cols-8' : 'xl:grid-cols-7' ?> gap-2.5 text-xs items-end">
                <!-- Date From -->
                <div class="min-w-0">
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">
                        <i class="fa-regular fa-calendar-check text-blue-600 dark:text-blue-400 mr-1"></i>Date From:
                    </label>
                    <input type="text" id="date_from" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>"
                           placeholder="YYYY-MM-DD" pattern="\d{4}-\d{2}-\d{2}" autocomplete="off"
                           class="sf-datepicker w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:border-blue-500 font-mono">
                </div>

                <!-- Date To -->
                <div class="min-w-0">
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">
                        <i class="fa-regular fa-calendar-check text-blue-600 dark:text-blue-400 mr-1"></i>Date To:
                    </label>
                    <input type="text" id="date_to" name="date_to" value="<?= htmlspecialchars($dateTo) ?>"
                           placeholder="YYYY-MM-DD" pattern="\d{4}-\d{2}-\d{2}" autocomplete="off"
                           class="sf-datepicker w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:border-blue-500 font-mono">
                </div>

                <!-- Category -->
                <div class="min-w-0">
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">
                        <i class="fa-solid fa-layer-group text-indigo-500 mr-1"></i>Category:
                    </label>
                    <select name="category"
                            class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs text-slate-800 dark:text-slate-200 font-medium focus:outline-none focus:border-blue-500">
                        <?php
                        $cats = array_merge(['All'], CategoryService::getKeys());
                        foreach ($cats as $c):
                            $disp = $c === 'All' ? 'All Categories' : CategoryService::getLabel($c);
                        ?>
                            <option value="<?= htmlspecialchars($c) ?>" <?= $category === $c ? 'selected' : '' ?>><?= htmlspecialchars($disp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($isDean): ?>
                <!-- Faculty Member (Dean Oversight) -->
                <div class="min-w-0">
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">
                        <i class="fa-solid fa-user-graduate text-indigo-500 mr-1"></i>Faculty Member:
                    </label>
                    <select name="faculty_id"
                            class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs text-slate-800 dark:text-slate-200 font-medium focus:outline-none focus:border-blue-500">
                        <option value="">All Faculty Members</option>
                        <?php foreach ($facultyMembers as $fm): ?>
                            <option value="<?= $fm['id'] ?>" <?= (int)$targetFacultyId === (int)$fm['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($fm['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <!-- Scope / Level -->
                <div class="min-w-0">
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">
                        <i class="fa-solid fa-earth-americas text-indigo-500 mr-1"></i>Scope / Level:
                    </label>
                    <select name="scope"
                            class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs text-slate-800 dark:text-slate-200 font-medium focus:outline-none focus:border-blue-500">
                        <option value="All" <?= ($scope ?? 'All') === 'All' ? 'selected' : '' ?>>All Scopes</option>
                        <option value="International" <?= ($scope ?? '') === 'International' ? 'selected' : '' ?>>International</option>
                        <option value="National" <?= ($scope ?? '') === 'National' ? 'selected' : '' ?>>National</option>
                        <option value="Regional" <?= ($scope ?? '') === 'Regional' ? 'selected' : '' ?>>Regional</option>
                        <option value="Institutional" <?= ($scope ?? '') === 'Institutional' ? 'selected' : '' ?>>Institutional</option>
                    </select>
                </div>

                <!-- Indexing Status -->
                <div class="min-w-0">
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">
                        <i class="fa-solid fa-certificate text-amber-500 mr-1"></i>Indexing:
                    </label>
                    <select name="indexing"
                            class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs text-slate-800 dark:text-slate-200 font-medium focus:outline-none focus:border-blue-500">
                        <option value="All" <?= ($indexing ?? 'All') === 'All' ? 'selected' : '' ?>>All Indexing</option>
                        <option value="Scopus" <?= ($indexing ?? '') === 'Scopus' ? 'selected' : '' ?>>Scopus</option>
                        <option value="Web of Science" <?= ($indexing ?? '') === 'Web of Science' ? 'selected' : '' ?>>WoS</option>
                        <option value="Peer-Reviewed" <?= ($indexing ?? '') === 'Peer-Reviewed' ? 'selected' : '' ?>>Peer-Reviewed</option>
                        <option value="None" <?= ($indexing ?? '') === 'None' ? 'selected' : '' ?>>None / Unindexed</option>
                    </select>
                </div>

                <!-- Keyword Search -->
                <div class="min-w-0">
                    <label class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 mb-1">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 mr-1"></i>Keyword Search:
                    </label>
                    <input type="text" id="exportSearchInput" name="search" value="<?= htmlspecialchars($search) ?>"
                           oninput="filterExportRowsLive(this.value)"
                           placeholder="Live search title, cert no, issuer..."
                           class="w-full px-2.5 py-1.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500">
                </div>

                <!-- Apply and Reset Buttons -->
                <div class="flex items-center gap-1.5 w-full min-w-0">
                    <button type="submit"
                            class="flex-1 min-h-[38px] py-2 sm:py-1.5 px-3 rounded-lg bg-[#0d2342] dark:bg-blue-600 hover:bg-[#14335e] dark:hover:bg-blue-500 text-white font-bold text-xs shadow-sm transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-filter text-[10px]"></i>
                        <span>Apply</span>
                    </button>
                    <?php if ($dateFrom || $dateTo || $category !== 'All' || $search || ($scope && $scope !== 'All') || ($indexing && $indexing !== 'All') || ($isDean && $targetFacultyId)): ?>
                        <a href="export.php<?= !empty($rawIds) ? '?ids=' . urlencode($rawIds) : '' ?>"
                           class="min-h-[38px] py-2 sm:py-1.5 px-3 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-rose-600 dark:text-rose-400 font-bold text-xs transition-all flex items-center justify-center cursor-pointer"
                           title="Reset Filters">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Date Range Presets -->
            <?php
                $curYear = date('Y');
                $isNovDec = ($dateFrom === "{$curYear}-11-01" && $dateTo === "{$curYear}-12-31");
                $isQ1 = ($dateFrom === "{$curYear}-01-01" && $dateTo === "{$curYear}-03-31");
                $isQ2 = ($dateFrom === "{$curYear}-04-01" && $dateTo === "{$curYear}-06-30");
                $isQ3 = ($dateFrom === "{$curYear}-07-01" && $dateTo === "{$curYear}-09-30");
                $isQ4 = ($dateFrom === "{$curYear}-10-01" && $dateTo === "{$curYear}-12-31");
                $isThisYear = ($dateFrom === "{$curYear}-01-01" && $dateTo === "{$curYear}-12-31");
            ?>
            <div class="flex items-center gap-1.5 flex-wrap pt-2 text-[11px] text-slate-500 dark:text-slate-400">
                <span class="font-bold flex items-center gap-1 w-full sm:w-auto">
                    <i class="fa-regular fa-clock text-blue-500"></i>
                    Quick Range Presets:
                </span>
                <div class="flex items-center gap-1.5 flex-wrap w-full sm:w-auto">
                    <button type="button" onclick="setExportDatePreset('nov-dec')"
                            class="min-h-[36px] sm:min-h-0 px-2.5 py-1.5 sm:py-1 rounded font-semibold border transition-all cursor-pointer flex items-center justify-center <?= $isNovDec ? 'bg-blue-600 text-white border-blue-700 shadow-sm ring-2 ring-blue-400/40' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700' ?>">
                        Nov – Dec (Late Year)
                    </button>
                    <button type="button" onclick="setExportDatePreset('q1')"
                            class="min-h-[36px] sm:min-h-0 px-2.5 py-1.5 sm:py-1 rounded font-semibold border transition-all cursor-pointer flex items-center justify-center <?= $isQ1 ? 'bg-blue-600 text-white border-blue-700 shadow-sm ring-2 ring-blue-400/40' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700' ?>">
                        Jan – Mar (Q1)
                    </button>
                    <button type="button" onclick="setExportDatePreset('q2')"
                            class="min-h-[36px] sm:min-h-0 px-2.5 py-1.5 sm:py-1 rounded font-semibold border transition-all cursor-pointer flex items-center justify-center <?= $isQ2 ? 'bg-blue-600 text-white border-blue-700 shadow-sm ring-2 ring-blue-400/40' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700' ?>">
                        Apr – Jun (Q2)
                    </button>
                    <button type="button" onclick="setExportDatePreset('q3')"
                            class="min-h-[36px] sm:min-h-0 px-2.5 py-1.5 sm:py-1 rounded font-semibold border transition-all cursor-pointer flex items-center justify-center <?= $isQ3 ? 'bg-blue-600 text-white border-blue-700 shadow-sm ring-2 ring-blue-400/40' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700' ?>">
                        Jul – Sep (Q3)
                    </button>
                    <button type="button" onclick="setExportDatePreset('q4')"
                            class="min-h-[36px] sm:min-h-0 px-2.5 py-1.5 sm:py-1 rounded font-semibold border transition-all cursor-pointer flex items-center justify-center <?= $isQ4 ? 'bg-blue-600 text-white border-blue-700 shadow-sm ring-2 ring-blue-400/40' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700' ?>">
                        Oct – Dec (Q4)
                    </button>
                    <button type="button" onclick="setExportDatePreset('this-year')"
                            class="min-h-[36px] sm:min-h-0 px-2.5 py-1.5 sm:py-1 rounded font-semibold border transition-all cursor-pointer flex items-center justify-center <?= $isThisYear ? 'bg-blue-600 text-white border-blue-700 shadow-sm ring-2 ring-blue-400/40' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700' ?>">
                        Current Year (<?= $curYear ?>)
                    </button>
                    <button type="button" onclick="setExportDatePreset('clear')"
                            class="min-h-[36px] sm:min-h-0 px-2.5 py-1.5 sm:py-1 rounded bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/40 text-rose-700 dark:text-rose-300 font-semibold border border-rose-200 dark:border-rose-800 transition-colors cursor-pointer flex items-center justify-center">
                        Clear Dates
                    </button>
                </div>
            </div>
        </form>
        </div>
    </div>

    <!-- Active Scope Summary Pill Bar -->
    <div class="bg-white dark:bg-[#111c36] p-3 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-2 flex-wrap">
            <span class="text-slate-500 dark:text-slate-400 font-semibold">Active Filter Scope:</span>
            <span class="px-2 py-0.5 rounded bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 font-bold border border-blue-200 dark:border-blue-800">
                Category: <?= htmlspecialchars($category) ?>
            </span>
            <?php if ($isDean && $targetFacultyId): ?>
                <span class="px-2 py-0.5 rounded bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 font-bold border border-purple-200 dark:border-purple-800">
                    <i class="fa-solid fa-user-graduate text-[9px] mr-1"></i>Faculty: <?= htmlspecialchars($targetFacultyName ?: 'ID #' . $targetFacultyId) ?>
                </span>
            <?php endif; ?>
            <?php if ($scope && $scope !== 'All'): ?>
                <span class="px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 font-bold border border-indigo-200 dark:border-indigo-800">
                    Scope: <?= htmlspecialchars($scope) ?>
                </span>
            <?php endif; ?>
            <?php if ($indexing && $indexing !== 'All'): ?>
                <span class="px-2 py-0.5 rounded bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 font-bold border border-amber-200 dark:border-amber-800">
                    Indexing: <?= htmlspecialchars($indexing) ?>
                </span>
            <?php endif; ?>
            <?php if ($dateFrom || $dateTo): ?>
                <span class="px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 font-bold border border-emerald-200 dark:border-emerald-800 font-mono">
                    Issued Date: <?= htmlspecialchars($dateFrom ?: 'Any') ?> &rarr; <?= htmlspecialchars($dateTo ?: 'Present') ?>
                </span>
            <?php elseif ($issuedYear): ?>
                <span class="px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 font-bold border border-indigo-200 dark:border-indigo-800 font-mono">
                    Issued Year: <?= htmlspecialchars($issuedYear) ?>
                </span>
            <?php else: ?>
                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-medium border border-slate-200 dark:border-slate-700">
                    All Historical Issued Dates
                </span>
            <?php endif; ?>

            <?php if (!empty($rawIds)): ?>
                <span class="px-2 py-0.5 rounded bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 font-bold border border-purple-200 dark:border-purple-800 font-mono">
                    Manual Selection: <?= count($records) ?> records
                </span>
            <?php endif; ?>
        </div>

        <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">
            Auditable Records in Scope: <strong class="text-slate-800 dark:text-white"><?= count($records) ?></strong>
        </div>
    </div>
</div>

<!-- Report Sheet Container (Dark Themed on Screen, Clean Paper on Print) -->
<div class="report-sheet bg-white dark:bg-[#111c36] rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm p-4 sm:p-6 md:p-9 space-y-6 mt-3 transition-colors">

    <!-- Official Institutional Letterhead (Matches template.docx) -->
    <div class="border-b-2 border-slate-900 dark:border-slate-700 pb-4 flex items-center justify-center gap-4 sm:gap-8">
        <div class="shrink-0">
            <img src="assets/images/template_image1.jpeg" alt="ISUFST Seal" class="h-14 sm:h-16 w-auto object-contain">
        </div>
        <div class="text-center min-w-0">
            <p class="text-[10pt] leading-tight text-slate-700 dark:text-slate-300" style="font-family: Calibri, sans-serif;">Republic of the Philippines</p>
            <h2 class="text-[10.5pt] leading-tight font-bold uppercase text-[#0070C0] dark:text-sky-400 tracking-tight mt-0.5 break-words" style="font-family: 'Arial Narrow', Arial, sans-serif;">
                ILOILO STATE UNIVERSITY OF FISHERIES SCIENCE AND TECHNOLOGY
            </h2>
            <h3 class="text-[8.5pt] leading-tight font-bold uppercase text-slate-900 dark:text-white break-words" style="font-family: Arial, sans-serif;">
                COLLEGE OF INFORMATICS AND COMPUTING INNOVATIONS
            </h3>
            <p class="text-[8pt] leading-tight text-slate-600 dark:text-slate-400 break-words" style="font-family: Calibri, sans-serif;">Main Campus-Poblacion Site, Barotac Nuevo, Iloilo|email: cict@isufst.edu.ph</p>
        </div>
        <div class="shrink-0">
            <img src="assets/images/template_image2.png" alt="Bagong Pilipinas Seal" class="h-14 sm:h-16 w-auto object-contain">
        </div>
    </div>

    <!-- Audit Metadata Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-600 dark:text-slate-300 border-b border-slate-100 dark:border-slate-800 pb-3">
        <div class="min-w-0 break-words">
            <h4 class="font-extrabold text-slate-900 dark:text-white uppercase">OFFICIAL CERTIFICATE &amp; ACCREDITATION LEDGER</h4>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 break-words">
                Category Scope: <strong class="text-slate-800 dark:text-slate-200"><?= htmlspecialchars($category) ?></strong> &bull;
                <?php if ($isDean && $targetFacultyId && !empty($targetFacultyName)): ?>
                    Faculty: <strong class="text-indigo-600 dark:text-indigo-400"><?= htmlspecialchars($targetFacultyName) ?></strong> &bull;
                <?php endif; ?>
                <?php if ($dateFrom || $dateTo): ?>
                    Issued Range: <?= htmlspecialchars($dateFrom ?: 'Beginning') ?> to <?= htmlspecialchars($dateTo ?: 'Current') ?>
                <?php elseif ($issuedYear): ?>
                    Issued Year: <?= htmlspecialchars($issuedYear) ?>
                <?php else: ?>
                    All Validated Issued Dates
                <?php endif; ?>
            </p>
            <p class="text-[10px] text-slate-400 dark:text-slate-500 italic mt-0.5">Note: Date filters strictly evaluate the authentic Issued Date printed on each document, not system upload timestamps.</p>
        </div>
        <div class="text-left sm:text-right text-[11px] mt-2 sm:mt-0 font-mono text-slate-600 dark:text-slate-400 min-w-0 break-words">
            <p><strong>Audited By:</strong> <?= htmlspecialchars($currentUser['full_name']) ?></p>
            <p><strong>Generated On:</strong> <?= date(DateHelper::DATETIME_FORMAT) ?></p>
            <p><strong>Total Records:</strong> <?= count($records) ?></p>
        </div>
    </div>

    <!-- Table with Repeating Headers Across Pages -->
    <div class="w-full">
        <table class="w-full table-fixed sm:table-auto print:table-auto text-left text-xs border border-slate-200 dark:border-slate-800">
            <thead>
                <tr class="bg-slate-100 dark:bg-slate-900 text-slate-800 dark:text-slate-200 font-bold border-b border-slate-200 dark:border-slate-800 text-[10px] uppercase tracking-wider">
                    <th class="p-2 border-r border-slate-200 dark:border-slate-800 w-8 text-center hidden sm:table-cell print:table-cell">#</th>
                    <th class="w-[56%] sm:w-auto p-2 border-r border-slate-200 dark:border-slate-800 whitespace-normal break-words">Document / Certificate Title</th>
                    <th class="w-[44%] sm:w-auto p-2 border-r border-slate-200 dark:border-slate-800 whitespace-normal break-words">Certificate Holder</th>
                    <th class="p-2 border-r border-slate-200 dark:border-slate-800 hidden xl:table-cell print:table-cell whitespace-normal break-words">Cert Ref</th>
                    <th class="p-2 border-r border-slate-200 dark:border-slate-800 hidden md:table-cell print:table-cell whitespace-normal break-words">Date Issued</th>
                    <th class="p-2 border-r border-slate-200 dark:border-slate-800 hidden lg:table-cell print:table-cell whitespace-normal break-words">Issuing Authority</th>
                    <th class="p-2 border-r border-slate-200 dark:border-slate-800 hidden md:table-cell print:table-cell whitespace-normal break-words">Category</th>
                    <th class="p-2 border-r border-slate-200 dark:border-slate-800 hidden xl:table-cell print:table-cell text-center whitespace-normal break-words">Scope / Level</th>
                    <th class="p-2 border-r border-slate-200 dark:border-slate-800 hidden xl:table-cell print:table-cell text-center whitespace-normal break-words">Indexing Status</th>
                    <th class="p-2 border-r border-slate-200 dark:border-slate-800 hidden xl:table-cell print:table-cell whitespace-normal break-words">Place Issued</th>
                    <th class="p-2 hidden lg:table-cell print:table-cell text-center whitespace-normal break-words">Integrity</th>
                </tr>
            </thead>
            <tbody id="exportTableBody" class="divide-y divide-slate-100 dark:divide-slate-800 text-[11px]">
                <?php if (empty($records)): ?>
                    <tr>
                        <td colspan="11" class="p-8 text-center text-slate-400 dark:text-slate-500">No institutional records match the selected scope criteria.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($records as $idx => $r): ?>
                        <?php $place = !empty($r['place_issued']) ? $r['place_issued'] : (!empty($r['venue']) ? $r['venue'] : ''); ?>
                        <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="p-2 border-r border-slate-100 dark:border-slate-800 text-slate-400 dark:text-slate-500 font-mono text-center hidden sm:table-cell print:table-cell"><?= $idx + 1 ?></td>
                            <td class="p-2 border-r border-slate-100 dark:border-slate-800 font-bold text-slate-900 dark:text-white whitespace-normal break-words [overflow-wrap:anywhere]">
                                <span><?= htmlspecialchars($r['title']) ?></span>
                                <span class="text-[9px] text-slate-400 dark:text-slate-500 font-mono block"><?= strtoupper(htmlspecialchars($r['file_type'])) ?></span>
                                <div class="xl:hidden print:hidden flex flex-wrap items-center gap-1.5 mt-1 font-normal text-[10px] text-slate-600 dark:text-slate-300">
                                    <span class="md:hidden px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 font-semibold border border-blue-200 dark:border-blue-800"><?= htmlspecialchars($r['category']) ?></span>
                                    <span class="md:hidden font-mono"><?= htmlspecialchars(DateHelper::formatDate($r['date_issued'] ?? null)) ?></span>
                                    <?php if (!empty($r['cert_number'])): ?>
                                        <span class="font-mono text-slate-500 dark:text-slate-400 break-all">Ref: <?= htmlspecialchars($r['cert_number']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($r['issuer'])): ?>
                                        <span class="lg:hidden break-words">Issuer: <?= htmlspecialchars($r['issuer']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($place): ?>
                                        <span class="break-words"><i class="fa-solid fa-location-dot text-rose-500 text-[9px] mr-0.5"></i><?= htmlspecialchars($place) ?></span>
                                    <?php endif; ?>
                                    <span><?= renderScopeBadge($r['scope'] ?? 'Institutional') ?></span>
                                    <span><?= renderIndexingBadge($r['indexing'] ?? '', $r['category'] ?? '') ?></span>
                                    <span class="lg:hidden inline-flex items-center gap-1 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 px-1.5 py-0.5 rounded-full border border-emerald-200 dark:border-emerald-800/60 font-semibold">
                                        <i class="fa-solid fa-lock text-[8px]"></i> AES-256
                                    </span>
                                </div>
                            </td>
                            <td class="p-2 border-r border-slate-100 dark:border-slate-800 text-slate-800 dark:text-slate-200 whitespace-normal break-words [overflow-wrap:anywhere]">
                                <?php
                                    $isLead = ((int)$r['faculty_id'] === (int)$currentUser['id']);
                                    $isCoAuth = !$isDean && !$isLead;
                                ?>
                                <strong><?= htmlspecialchars($r['faculty_name'] ?? $currentUser['full_name']) ?></strong>
                                <?php if ($isCoAuth): ?>
                                    <span class="text-[9px] text-purple-700 dark:text-purple-300 font-bold block">(Primary Uploader &bull; You are Co-Author)</span>
                                <?php elseif (!$isDean): ?>
                                    <span class="text-[9px] text-blue-700 dark:text-blue-300 font-bold block">(Lead Author &bull; You)</span>
                                <?php endif; ?>
                                <span class="text-[10px] text-slate-500 dark:text-slate-400 block"><?= htmlspecialchars($r['academic_rank'] ?? 'CICI Faculty') ?></span>
                                <?php if (!empty($r['co_authors'])): ?>
                                    <span class="text-[9.5px] text-purple-600 dark:text-purple-400 block mt-0.5 font-medium break-words">
                                        <i class="fa-solid fa-users text-[8.5px]"></i> Co-Authors: <?= htmlspecialchars($r['co_authors']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="p-2 border-r border-slate-100 dark:border-slate-800 hidden xl:table-cell print:table-cell font-mono text-slate-700 dark:text-slate-300 whitespace-normal break-all">
                                <?= !empty($r['cert_number']) ? htmlspecialchars($r['cert_number']) : '<span class="text-slate-400 dark:text-slate-600 italic">N/A</span>' ?>
                            </td>
                            <td class="p-2 border-r border-slate-100 dark:border-slate-800 hidden md:table-cell print:table-cell font-mono text-slate-800 dark:text-slate-200 font-semibold whitespace-normal break-words">
                                <?= htmlspecialchars(DateHelper::formatDate($r['date_issued'] ?? null)) ?>
                            </td>
                            <td class="p-2 border-r border-slate-100 dark:border-slate-800 hidden lg:table-cell print:table-cell text-slate-600 dark:text-slate-300 whitespace-normal break-words" title="<?= htmlspecialchars($r['issuer']) ?>">
                                <?= htmlspecialchars($r['issuer']) ?>
                            </td>
                            <td class="p-2 border-r border-slate-100 dark:border-slate-800 hidden md:table-cell print:table-cell whitespace-normal break-words">
                                <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                    <?= htmlspecialchars($r['category']) ?>
                                </span>
                            </td>
                            <td class="p-2 border-r border-slate-100 dark:border-slate-800 hidden xl:table-cell print:table-cell text-center whitespace-normal break-words">
                                <?= renderScopeBadge($r['scope'] ?? 'Institutional') ?>
                            </td>
                            <td class="p-2 border-r border-slate-100 dark:border-slate-800 hidden xl:table-cell print:table-cell text-center whitespace-normal break-words">
                                <?= renderIndexingBadge($r['indexing'] ?? '', $r['category'] ?? '') ?>
                            </td>
                            <td class="p-2 border-r border-slate-100 dark:border-slate-800 hidden xl:table-cell print:table-cell text-slate-600 dark:text-slate-300 whitespace-normal break-words" title="<?= htmlspecialchars($place) ?>">
                                <?php if ($place): ?>
                                    <span class="text-[10px] text-slate-700 dark:text-slate-300 inline-flex items-start gap-1 break-words">
                                        <i class="fa-solid fa-location-dot text-rose-500 text-[9px] flex-shrink-0 mt-0.5"></i>
                                        <span><?= htmlspecialchars($place) ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="text-slate-400 dark:text-slate-500 italic text-[10px]">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-2 hidden lg:table-cell print:table-cell text-center text-emerald-700 dark:text-emerald-300 font-semibold text-[10px] whitespace-normal break-words">
                                <span class="inline-flex items-center gap-1 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 px-2 py-0.5 rounded-full border border-emerald-200 dark:border-emerald-800/60">
                                    <i class="fa-solid fa-lock text-[8px]"></i>
                                    <span>AES-256</span>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Official Signatures Block (Page-break protected) -->
    <div class="print-signature-block mt-8 pt-6 grid grid-cols-1 sm:grid-cols-2 gap-6 sm:gap-8 text-xs text-slate-700 dark:text-slate-300">
        <div class="min-w-0 break-words">
            <p class="text-slate-400 dark:text-slate-500 mb-8">Prepared and Certified by:</p>
            <p class="font-bold border-t border-slate-300 dark:border-slate-700 pt-1 inline-block w-full sm:w-auto sm:min-w-[220px] text-slate-900 dark:text-white break-words">
                <?= htmlspecialchars($currentUser['full_name']) ?>
            </p>
            <p class="text-[10px] text-slate-400 dark:text-slate-500 font-mono">CICI Department Officer / Auditor</p>
        </div>
        <div class="sm:text-right min-w-0 break-words">
            <p class="text-slate-400 dark:text-slate-500 mb-8">Attested Compliance:</p>
            <p class="font-bold border-t border-slate-300 dark:border-slate-700 pt-1 inline-block w-full sm:w-auto sm:min-w-[220px] text-slate-900 dark:text-white break-words">
                REPUBLIC ACT NO. 10173
            </p>
            <p class="text-[10px] text-slate-400 dark:text-slate-500 font-mono">Data Privacy Act &amp; AACCUP Quality Standard</p>
        </div>
    </div>

    <!-- Official Document Control Footer (Screen & Print) -->
    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-2 text-[10px] text-slate-500 dark:text-slate-400 font-mono">
        <span>ISUFST &bull; College of Informatics and Computing Innovations (CICI)</span>
        <span>SecureFaculty Accreditation Ledger &bull; RA 10173 Compliant &bull; Generated <?= date('Y-m-d H:i') ?></span>
    </div>
    <div class="pt-3 flex justify-center">
        <img src="assets/images/template_footer.jpeg" alt="Official Institutional Footer" class="max-h-20 w-auto object-contain">
    </div>

    <!-- Bottom Standout Download Actions (Screen Only) -->
    <div class="pt-6 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between flex-wrap gap-3 print:hidden">
        <span class="text-xs text-slate-500 dark:text-slate-400">Ready to export official ledger with cryptographic verification?</span>
        <div class="flex flex-wrap items-center gap-2">
            <a href="export.php?format=pdf<?= $category !== 'All' ? '&category=' . urlencode($category) : '' ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $dateFrom ? '&date_from=' . urlencode($dateFrom) : '' ?><?= $dateTo ? '&date_to=' . urlencode($dateTo) : '' ?><?= $issuedYear ? '&issued_year=' . urlencode($issuedYear) : '' ?><?= ($scope && $scope !== 'All') ? '&scope=' . urlencode($scope) : '' ?><?= ($indexing && $indexing !== 'All') ? '&indexing=' . urlencode($indexing) : '' ?><?= ($isDean && $targetFacultyId) ? '&faculty_id=' . $targetFacultyId : '' ?><?= !empty($rawIds) ? '&ids=' . urlencode($rawIds) : '' ?>"
               class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 via-rose-500 to-red-600 hover:from-rose-500 hover:to-red-500 text-white font-extrabold text-sm flex items-center gap-2.5 shadow-lg shadow-rose-600/30 ring-2 ring-rose-400/40 hover:ring-rose-300 transition-all transform hover:-translate-y-0.5 active:translate-y-0 cursor-pointer">
                <i class="fa-solid fa-file-pdf text-base"></i>
                <span>Download PDF Report</span>
            </a>
        </div>
    </div>

</div>

<script>
function setExportDatePreset(type) {
    const fromInput = document.getElementById('date_from');
    const toInput = document.getElementById('date_to');
    if (!fromInput || !toInput) return;

    const curYear = new Date().getFullYear();

    if (type === 'nov-dec') {
        fromInput.value = `${curYear}-11-01`;
        toInput.value = `${curYear}-12-31`;
    } else if (type === 'q1') {
        fromInput.value = `${curYear}-01-01`;
        toInput.value = `${curYear}-03-31`;
    } else if (type === 'q2') {
        fromInput.value = `${curYear}-04-01`;
        toInput.value = `${curYear}-06-30`;
    } else if (type === 'q3') {
        fromInput.value = `${curYear}-07-01`;
        toInput.value = `${curYear}-09-30`;
    } else if (type === 'q4') {
        fromInput.value = `${curYear}-10-01`;
        toInput.value = `${curYear}-12-31`;
    } else if (type === 'this-year') {
        fromInput.value = `${curYear}-01-01`;
        toInput.value = `${curYear}-12-31`;
    } else if (type === 'clear') {
        fromInput.value = '';
        toInput.value = '';
    }

    const form = document.getElementById('exportFilterForm');
    if (form) form.submit();
}

function filterExportRowsLive(term) {
    const query = (term || '').toLowerCase().trim();
    const tbody = document.getElementById('exportTableBody');
    if (!tbody) return;
    tbody.querySelectorAll('tr').forEach(row => {
        const text = (row.textContent || '').toLowerCase();
        row.style.display = (!query || text.includes(query)) ? '' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/../layouts/layout_end.php'; ?>
