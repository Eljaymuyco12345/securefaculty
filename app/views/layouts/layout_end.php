<?php
/**
 * Shared Master Layout End
 * Includes bottom caption, settings modal, system confirmation/alert modals, and scripts
 */
?>
            </main>

            <!-- Standard System Footer -->
            <footer class="py-3.5 px-4 sm:px-6 safe-area-bottom bg-white dark:bg-[#0c1830] border-t border-slate-200 dark:border-slate-800/80 flex flex-col sm:flex-row items-center justify-between text-sm text-slate-500 dark:text-slate-400 gap-2 flex-shrink-0 transition-colors">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-2.5 gap-y-1 text-center sm:text-left">
                    <img src="assets/images/isufst_logo.png" alt="ISUFST" class="w-6 h-5 object-contain inline-block">
                    <span class="font-extrabold text-slate-800 dark:text-slate-200">SecureFaculty</span>
                    <span class="text-slate-300 dark:text-slate-600">•</span>
                    <span class="font-medium">ISUFST CICI Systematic Records Management</span>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-3 text-xs text-slate-500 dark:text-slate-400 font-medium">
                    <span>RA 10173 (Data Privacy Act) Compliant</span>
                    <span class="text-slate-300 dark:text-slate-600">•</span>
                    <span>AES-256 Encrypted Vault</span>
                    <span class="text-slate-300 dark:text-slate-600">•</span>
                    <button type="button" onclick="openLegalModal('terms')" class="hover:text-blue-600 dark:hover:text-blue-400 underline-offset-2 hover:underline transition cursor-pointer">Terms of Use</button>
                    <span class="text-slate-300 dark:text-slate-600">•</span>
                    <button type="button" onclick="openLegalModal('privacy')" class="hover:text-blue-600 dark:hover:text-blue-400 underline-offset-2 hover:underline transition cursor-pointer">Privacy Policy</button>
                </div>
            </footer>

        </div>

    </div>

    <?php require_once __DIR__ . '/legal_modals.php'; ?>

    <!-- 1. System Preferences & Settings Modal -->
    <div id="settings-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-3 sm:p-4 hidden" onclick="if(event.target===this)closeSettingsModal()">
        <div class="modal-card-anim bg-white dark:bg-[#111c36] rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-4 sm:p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-gear text-slate-600 dark:text-slate-400 text-sm"></i>
                    <h3 class="modal-title text-sm font-bold text-slate-900 dark:text-slate-100">System Preferences & Theming</h3>
                </div>
                <button type="button" onclick="closeSettingsModal()" aria-label="Close Settings Modal" class="touch-target text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="space-y-3 text-xs">
                <!-- Editable Profile Display Name & Username (Dean / Faculty Self-Service) -->
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700/80 space-y-2">
                    <div class="space-y-1">
                        <label for="self_display_name_input" class="font-semibold text-slate-700 dark:text-slate-200 block">
                            My Profile Display Name (<?= ($isDean ?? false) ? 'Dean Signatory' : 'Faculty Holder' ?>):
                        </label>
                        <input type="text" id="self_display_name_input" maxlength="150"
                               value="<?= htmlspecialchars($currentUser['full_name'] ?? '') ?>"
                               placeholder="Enter your official name & honorifics..."
                               onkeydown="if(event.key==='Enter'){event.preventDefault();saveSelfDisplayName();}"
                               class="w-full px-2.5 py-1.5 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500">
                    </div>
                    <div class="space-y-1">
                        <label for="self_username_input" class="font-semibold text-slate-700 dark:text-slate-200 block">
                            My Username:
                        </label>
                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                            <input type="text" id="self_username_input" maxlength="32"
                                   value="<?= htmlspecialchars($currentUser['username'] ?? '') ?>"
                                   placeholder="3-32 chars (letters, numbers, . _ -)"
                                   onkeydown="if(event.key==='Enter'){event.preventDefault();saveSelfDisplayName();}"
                                   class="flex-1 min-w-0 px-2.5 py-1.5 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-xs font-mono text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:border-blue-500">
                            <button type="button" id="btn_save_self_name" onclick="saveSelfDisplayName()"
                                    class="px-3 py-1.5 rounded-lg bg-[#1da055] hover:bg-[#188c49] text-white font-bold text-xs shadow-sm transition-all flex items-center gap-1.5 cursor-pointer flex-shrink-0">
                                <i class="fa-solid fa-check text-[10px]"></i>
                                <span>Save Profile</span>
                            </button>
                        </div>
                    </div>
                    <p class="text-[10px] text-slate-400 dark:text-slate-500">Updates your display name and username across the header, vault, audit logs, and official PDF/Print signature blocks.</p>
                </div>

                <?php
                    $modalUser = $currentUser ?? (class_exists('AuthService') ? AuthService::user() : null);
                    $modalUserRow = (!empty($modalUser['id']) && class_exists('UserDAO')) ? UserDAO::find((int)$modalUser['id']) : null;
                    $modalProfile = (!empty($modalUser['id']) && class_exists('UserModel')) ? UserModel::getProfile((int)$modalUser['id']) : null;
                    $modalEmail = $modalUserRow['email'] ?? ($modalUser['email'] ?? '');
                    $modalAvatarUrl = (!empty($modalUserRow['avatar_path']) && is_file(BASE_DIR . '/public/' . $modalUserRow['avatar_path'])) ? $modalUserRow['avatar_path'] : '';
                    $isModalDean = (($modalUser['role'] ?? '') === 'dean');
                ?>
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700/80 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-200/80 dark:border-slate-700/60">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="relative flex-shrink-0 group">
                                <input type="file" id="avatarFileInput" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="uploadProfileAvatar(this)">
                                <button type="button" onclick="document.getElementById('avatarFileInput').click()" title="Upload Profile Picture"
                                        class="w-12 h-12 rounded-full overflow-hidden bg-blue-100 dark:bg-blue-950/70 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-base border-2 border-blue-300 dark:border-blue-700 hover:border-blue-500 transition-all cursor-pointer relative">
                                    <span id="modal-avatar-box" class="w-full h-full flex items-center justify-center">
                                        <?php if ($modalAvatarUrl): ?>
                                            <img src="<?= htmlspecialchars($modalAvatarUrl) ?>" alt="Avatar" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <i class="<?= $isModalDean ? 'fa-solid fa-user-shield' : 'fa-solid fa-user-graduate' ?>"></i>
                                        <?php endif; ?>
                                    </span>
                                    <span class="absolute inset-0 bg-slate-900/50 text-white opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-xs">
                                        <i class="fa-solid fa-camera"></i>
                                    </span>
                                </button>
                            </div>
                            <div class="min-w-0">
                                <span class="font-bold text-slate-900 dark:text-slate-100 block whitespace-normal break-words text-xs"><?= htmlspecialchars($modalUser['full_name'] ?? 'Faculty User') ?></span>
                                <span class="text-[10px] text-slate-500 dark:text-slate-400 font-mono block whitespace-normal break-words">@<?= htmlspecialchars($modalUser['username'] ?? 'user') ?></span>
                                <div class="flex flex-wrap items-center gap-2 mt-1">
                                    <button type="button" onclick="document.getElementById('avatarFileInput').click()" class="text-[10px] font-semibold text-blue-600 dark:text-blue-400 hover:underline cursor-pointer">
                                        <i class="fa-solid fa-camera mr-0.5"></i>Change Photo
                                    </button>
                                    <button type="button" id="removeAvatarBtn" onclick="removeProfileAvatar()" class="<?= $modalAvatarUrl ? '' : 'hidden' ?> text-[10px] font-semibold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                                        Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider flex-shrink-0 <?= $isModalDean ? 'bg-indigo-100 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800' : 'bg-emerald-100 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' ?>">
                            <?= $isModalDean ? 'Dean' : 'Faculty' ?>
                        </span>
                    </div>
                    <div id="avatar-status-msg" class="hidden text-[11px] p-2 rounded-lg"></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-3 gap-y-2 sm:gap-y-1.5 text-[11px]">
                        <div class="min-w-0">
                            <span class="text-slate-400 dark:text-slate-500 block text-[10px]">Employee ID</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200 font-mono break-words block"><?= htmlspecialchars($modalProfile['employee_id'] ?? 'N/A') ?></span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-slate-400 dark:text-slate-500 block text-[10px]">Department</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200 break-words block"><?= htmlspecialchars($modalUser['department'] ?? 'CICI') ?></span>
                        </div>
                        <div class="sm:col-span-2 min-w-0">
                            <span class="text-slate-400 dark:text-slate-500 block text-[10px]">Email Address</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200 break-all block"><?= htmlspecialchars($modalEmail !== '' ? $modalEmail : 'Not set') ?></span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-slate-400 dark:text-slate-500 block text-[10px]">Academic Rank</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200 break-words block"><?= htmlspecialchars($modalProfile['academic_rank'] ?? 'Faculty Member') ?></span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-slate-400 dark:text-slate-500 block text-[10px]">Specialization</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200 whitespace-normal break-words block"><?= htmlspecialchars($modalProfile['specialization'] ?? 'N/A') ?></span>
                        </div>
                    </div>
                    <div class="pt-2.5 mt-2 border-t border-slate-200/80 dark:border-slate-700/60 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">Account Security</span>
                        <button type="button" onclick="closeSettingsModal(); openChangePasswordModal();"
                                class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-key text-[10px]"></i>
                            <span>Change Password</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100 dark:border-slate-800 text-right">
                <button type="button" onclick="closeSettingsModal()" class="px-4 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- 2. System Universal Alert & Validation Modal (Replaces browser alert()) -->
    <div id="system-alert-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-3 sm:p-4 hidden" onclick="if(event.target===this){this.classList.add('hidden');if(typeof setBodyModalLock==='function')setBodyModalLock(false);}">
        <div class="modal-card-anim bg-white dark:bg-[#111c36] rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl max-w-sm w-full max-h-[90dvh] overflow-y-auto p-4 sm:p-6 text-center space-y-4">
            <div id="alert-icon-container" class="optical-center w-14 h-14 rounded-full mx-auto flex items-center justify-center text-2xl shadow-inner">
                <!-- Icon injected dynamically -->
            </div>

            <div class="min-w-0">
                <h3 id="alert-modal-title" class="modal-title text-sm font-bold text-slate-900 dark:text-slate-100 tracking-tight break-words"></h3>
                <p id="alert-modal-message" class="pretty-text prose-measure text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed break-words"></p>
            </div>

            <div class="pt-2">
                <button type="button" id="alert-modal-button"
                    class="w-full py-2 px-4 rounded-xl font-bold text-xs shadow-md transition-all">
                    OK
                </button>
            </div>
        </div>
    </div>

    <!-- 3. System Universal Confirmation Modal (Replaces browser confirm()) -->
    <div id="system-confirm-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-3 sm:p-4 hidden" onclick="if(event.target===this){this.classList.add('hidden');if(typeof setBodyModalLock==='function')setBodyModalLock(false);}">
        <div class="modal-card-anim bg-white dark:bg-[#111c36] rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-4 sm:p-6 space-y-4">
            <div class="flex items-start gap-3.5">
                <div id="confirm-icon-box" class="optical-center w-10 h-10 rounded-xl flex items-center justify-center text-lg flex-shrink-0">
                    <!-- Icon injected dynamically -->
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="confirm-modal-title" class="modal-title text-sm font-bold text-slate-900 dark:text-slate-100 break-words">Confirm Action</h3>
                    <p id="confirm-modal-message" class="pretty-text prose-measure text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed break-words"></p>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-end gap-2 text-xs">
                <button type="button" id="confirm-modal-cancel"
                    class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-semibold transition-all">
                    Cancel
                </button>
                <button type="button" id="confirm-modal-proceed"
                    class="px-4 py-2 rounded-xl font-bold text-white shadow-md transition-all">
                    Proceed
                </button>
            </div>
        </div>
    </div>

    <!-- 5. Interactive System Tutorial Modal Dialog -->
    <div id="system-tutorial-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-3 sm:p-4 hidden" onclick="if(event.target===this)closeSystemTutorial()">
        <div class="modal-card-anim bg-white dark:bg-[#111c36] rounded-2xl border border-slate-200 dark:border-slate-700 shadow-2xl max-w-3xl w-full max-h-[90dvh] flex flex-col overflow-hidden">
            <!-- Modal Header -->
            <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 bg-gradient-to-r from-[#0d2342] to-[#1e447b] text-white flex-shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-white p-1 flex items-center justify-center shadow-md flex-shrink-0 overflow-hidden">
                        <img src="assets/images/isufst_logo.png" alt="ISUFST Logo" class="max-w-full max-h-full object-contain">
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-extrabold tracking-tight break-words">SecureFaculty System Guide &amp; Walkthrough</h3>
                        <p class="text-xs text-blue-200 break-words">Interactive step-by-step tutorial for faculty &amp; administrators</p>
                    </div>
                </div>
                <button type="button" onclick="closeSystemTutorial()" aria-label="Close Tutorial" class="touch-target text-slate-300 hover:text-white p-1.5 rounded-lg hover:bg-white/10 transition-colors flex-shrink-0">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Tab Navigation Bar -->
            <div class="px-4 pt-3 pb-2 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 overflow-x-auto flex gap-2 flex-shrink-0 touch-pan-x scrollbar-thin scrollbar-thumb-slate-300 dark:scrollbar-thumb-slate-600" style="scrollbar-width: thin; -webkit-overflow-scrolling: touch;">
                <button type="button" onclick="switchTutorialTab('overview')" data-tab="overview"
                        class="tut-tab-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs sm:text-sm font-extrabold bg-[#0d2342] dark:bg-blue-600 text-white shadow-sm flex items-center gap-2 transition-all">
                    <i class="fa-solid fa-compass"></i>
                    <span>Quick Overview</span>
                </button>
                <button type="button" onclick="switchTutorialTab('upload')" data-tab="upload"
                        class="tut-tab-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center gap-2 transition-all">
                    <i class="fa-solid fa-cloud-arrow-up text-amber-500"></i>
                    <span>Upload &amp; OCR</span>
                </button>
                <button type="button" onclick="switchTutorialTab('vault')" data-tab="vault"
                        class="tut-tab-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center gap-2 transition-all">
                    <i class="fa-solid fa-layer-group text-blue-500"></i>
                    <span>Vault / Categories</span>
                </button>
                <button type="button" onclick="switchTutorialTab('export')" data-tab="export"
                        class="tut-tab-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center gap-2 transition-all">
                    <i class="fa-solid fa-file-pdf text-rose-500"></i>
                    <span>Accreditation &amp; PDF</span>
                </button>
                <button type="button" onclick="switchTutorialTab('security')" data-tab="security"
                        class="tut-tab-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center gap-2 transition-all">
                    <i class="fa-solid fa-shield-halved text-emerald-500"></i>
                    <span>Security &amp; Cloud Backup</span>
                </button>
            </div>

            <!-- Tab Content Scrollable Area -->
            <div class="p-4 sm:p-6 overflow-y-auto space-y-4 text-sm text-slate-700 dark:text-slate-300 flex-1 min-h-0">

                <!-- Tab 1: Overview -->
                <div id="tut-pane-overview" class="tut-content-pane space-y-4">
                    <div class="p-4 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-900/60 space-y-2">
                        <div class="flex items-center gap-2 font-bold text-blue-900 dark:text-blue-200 text-sm">
                            <i class="fa-solid fa-circle-info text-blue-600 dark:text-blue-400"></i>
                            <span>What is SecureFaculty?</span>
                        </div>
                        <ul class="text-xs space-y-1 text-slate-600 dark:text-slate-300 list-disc list-inside">
                            <li><strong>Local OCR:</strong> Tesseract 5 (images/scans) + direct parsing (PDF, Word, Excel).</li>
                            <li><strong>Encrypted Vault:</strong> AES-256 encryption at rest.</li>
                            <li><strong>Accreditation:</strong> One-click AACCUP/CHED PDF reports.</li>
                        </ul>
                    </div>

                    <h4 class="font-bold text-slate-900 dark:text-slate-100 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-users-gear text-indigo-500"></i>
                        <span>System Roles</span>
                    </h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-xl border border-indigo-200 dark:border-indigo-800/80 bg-indigo-50/60 dark:bg-indigo-950/30 space-y-1.5">
                            <div class="flex items-center gap-2 text-indigo-900 dark:text-indigo-200 font-bold text-xs">
                                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                <span>Dean / Administrator</span>
                            </div>
                            <ul class="text-xs space-y-1 text-slate-600 dark:text-slate-400 list-disc list-inside">
                                <li>Monitors repository &amp; local OCR status in <strong>Dashboard</strong></li>
                                <li>Manages accounts &amp; <strong>Personal History</strong> in <strong>Users</strong></li>
                                <li>Tracks all actions &amp; download requests in <strong>Audit Logs</strong></li>
                                <li>Requests faculty approval before downloading their files</li>
                                <li>Triggers encrypted <strong>Cloud Backup</strong> snapshots</li>
                            </ul>
                        </div>
                        <div class="p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800/80 bg-emerald-50/60 dark:bg-emerald-950/30 space-y-1.5">
                            <div class="flex items-center gap-2 text-emerald-900 dark:text-emerald-200 font-bold text-xs">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>Faculty Member</span>
                            </div>
                            <ul class="text-xs space-y-1 text-slate-600 dark:text-slate-400 list-disc list-inside">
                                <li>Uploads PDF, Word, Excel, and image records in <strong>Upload</strong></li>
                                <li>Organizes files with folders &amp; co-authors in <strong>My Vault</strong></li>
                                <li>Approves or denies Dean download requests in real time</li>
                                <li>Views personal records &amp; activity in <strong>My History</strong></li>
                                <li>Exports accreditation PDF reports in <strong>Accreditation</strong></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Upload & OCR -->
                <div id="tut-pane-upload" class="tut-content-pane hidden space-y-4">
                    <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/60 text-amber-900 dark:text-amber-200 text-xs">
                        <ul class="space-y-1 list-disc list-inside">
                            <li><strong>Supported Files:</strong> PDF, Word (<code>.docx</code>), Excel (<code>.xlsx</code>, <code>.xls</code>), Images (<code>.png</code>, <code>.jpg</code>), and <code>.zip</code> batches.</li>
                            <li><strong>Office Previews:</strong> Word &amp; Excel files convert to PDF via LibreOffice for preview while keeping the original file for download.</li>
                        </ul>
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40">
                            <span class="w-6 h-6 rounded-full bg-[#0d2342] dark:bg-blue-600 text-white font-bold text-xs flex items-center justify-center flex-shrink-0">1</span>
                            <div>
                                <strong class="text-slate-900 dark:text-slate-100 block text-xs sm:text-sm">Stage Document</strong>
                                <ul class="text-xs text-slate-500 dark:text-slate-400 mt-1 list-disc list-inside space-y-0.5">
                                    <li>Open <strong>Upload</strong> in the sidebar.</li>
                                    <li>Drag &amp; drop or browse files from your device.</li>
                                </ul>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40">
                            <span class="w-6 h-6 rounded-full bg-[#0d2342] dark:bg-blue-600 text-white font-bold text-xs flex items-center justify-center flex-shrink-0">2</span>
                            <div>
                                <strong class="text-slate-900 dark:text-slate-100 block text-xs sm:text-sm">Local OCR &amp; Parsing</strong>
                                <ul class="text-xs text-slate-500 dark:text-slate-400 mt-1 list-disc list-inside space-y-0.5">
                                    <li>Runs 100% locally (Tesseract 5 for scans/images; direct parsing for PDF/DOCX/XLSX).</li>
                                    <li>Auto-fills <em>Title, Issued Date, Issuing Authority,</em> and <em>Category</em>.</li>
                                </ul>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40">
                            <span class="w-6 h-6 rounded-full bg-[#0d2342] dark:bg-blue-600 text-white font-bold text-xs flex items-center justify-center flex-shrink-0">3</span>
                            <div>
                                <strong class="text-slate-900 dark:text-slate-100 block text-xs sm:text-sm">Verify &amp; Commit</strong>
                                <ul class="text-xs text-slate-500 dark:text-slate-400 mt-1 list-disc list-inside space-y-0.5">
                                    <li>Review extracted fields and select a category.</li>
                                    <li>Assign co-authors (optional) and click <strong>Commit to Vault</strong>.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <a href="upload.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0d2342] dark:bg-blue-600 hover:bg-[#14335e] dark:hover:bg-blue-500 text-white font-bold text-xs shadow-sm transition-all">
                            <span>Go to Upload</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                </div>

                <!-- Tab 3: Vault & Categories -->
                <div id="tut-pane-vault" class="tut-content-pane hidden space-y-4">
                    <ul class="text-xs sm:text-sm list-disc list-inside text-slate-600 dark:text-slate-300 space-y-1">
                        <li>Records are organized into <strong><?= count(CategoryService::CATEGORIES) ?> official categories</strong> for AACCUP &amp; CHED evaluation:</li>
                    </ul>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        <?php foreach (CategoryService::CATEGORIES as $k => $c): ?>
                            <div class="p-2.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg <?= $c['badge_bg'] ?> flex items-center justify-center flex-shrink-0">
                                    <i class="<?= $c['icon'] ?> text-xs"></i>
                                </span>
                                <div class="min-w-0">
                                    <strong class="text-slate-900 dark:text-slate-100 block break-words"><?= htmlspecialchars($c['short_label']) ?></strong>
                                    <span class="text-[10px] text-slate-400 font-mono break-words block"><?= htmlspecialchars($c['label']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="p-3.5 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-900/60 space-y-1.5">
                        <strong class="text-blue-900 dark:text-blue-200 text-xs font-bold block flex items-center gap-1.5">
                            <i class="fa-solid fa-eye text-blue-600 dark:text-blue-400"></i>
                            <span>Vault Actions</span>
                        </strong>
                        <ul class="text-xs text-slate-600 dark:text-slate-300 list-disc list-inside space-y-0.5">
                            <li>Click <strong>Decrypt &amp; View</strong> to preview any record inline without leaving the page.</li>
                            <li>Organize records into custom folders using <strong>+ New Folder</strong>.</li>
                            <li>Use the collapsible <strong>Filters</strong> bar to filter by date, year, scope, or keyword.</li>
                        </ul>
                    </div>

                    <div class="pt-2">
                        <a href="vault.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0d2342] dark:bg-blue-600 hover:bg-[#14335e] dark:hover:bg-blue-500 text-white font-bold text-xs shadow-sm transition-all">
                            <span>Open Vault</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                </div>

                <!-- Tab 4: Accreditation & PDF -->
                <div id="tut-pane-export" class="tut-content-pane hidden space-y-4">
                    <ul class="text-xs sm:text-sm list-disc list-inside text-slate-600 dark:text-slate-300">
                        <li>Generate official AACCUP &amp; CHED accreditation PDF reports in one click.</li>
                    </ul>

                    <div class="space-y-3">
                        <div class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40">
                            <span class="w-6 h-6 rounded-full bg-rose-600 text-white font-bold text-xs flex items-center justify-center flex-shrink-0">1</span>
                            <div>
                                <strong class="text-slate-900 dark:text-slate-100 block text-xs sm:text-sm">Filter Scope</strong>
                                <ul class="text-xs text-slate-500 dark:text-slate-400 mt-1 list-disc list-inside space-y-0.5">
                                    <li>Filter by category, date range, year, scope, or faculty member.</li>
                                    <li>Use the <strong>Hide / Show</strong> toggle on the Filters bar anytime.</li>
                                </ul>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/40">
                            <span class="w-6 h-6 rounded-full bg-rose-600 text-white font-bold text-xs flex items-center justify-center flex-shrink-0">2</span>
                            <div>
                                <strong class="text-slate-900 dark:text-slate-100 block text-xs sm:text-sm">Download PDF Report</strong>
                                <ul class="text-xs text-slate-500 dark:text-slate-400 mt-1 list-disc list-inside space-y-0.5">
                                    <li>Click <strong>Download PDF Report</strong> to export an A4 PDF ledger.</li>
                                    <li>Includes the official ISUFST CICI header, footer, and signatory block.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <a href="export.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs shadow-sm transition-all">
                            <span>Open Accreditation</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                </div>

                <!-- Tab 5: Security & Cloud Backup -->
                <div id="tut-pane-security" class="tut-content-pane hidden space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 space-y-1">
                            <strong class="text-slate-900 dark:text-slate-100 block font-bold flex items-center gap-1.5">
                                <i class="fa-solid fa-key text-blue-500"></i>
                                <span>AES-256-CBC Encryption</span>
                            </strong>
                            <ul class="text-slate-500 dark:text-slate-400 list-disc list-inside space-y-0.5">
                                <li>All vault files are encrypted at rest with randomized IVs.</li>
                                <li>No plaintext certificates are stored on disk.</li>
                            </ul>
                        </div>

                        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 space-y-1">
                            <strong class="text-slate-900 dark:text-slate-100 block font-bold flex items-center gap-1.5">
                                <i class="fa-solid fa-clipboard-check text-emerald-500"></i>
                                <span>RA 10173 Audit Logging</span>
                            </strong>
                            <ul class="text-slate-500 dark:text-slate-400 list-disc list-inside space-y-0.5">
                                <li>Logs logins, uploads, views, downloads, deletions, and permission requests.</li>
                                <li>Filterable by <strong>Requests</strong> in <strong>Audit Logs</strong>.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 space-y-1.5">
                        <strong class="text-emerald-900 dark:text-emerald-200 text-xs font-bold block flex items-center gap-1.5">
                            <i class="fa-solid fa-key text-emerald-600 dark:text-emerald-400"></i>
                            <span>Download Permission &amp; My History</span>
                        </strong>
                            <ul class="text-xs text-slate-600 dark:text-slate-300 list-disc list-inside space-y-0.5">
                            <li><strong>Dean:</strong> Clicks <strong>Request Download</strong> on faculty files.</li>
                            <li><strong>Faculty:</strong> Approves/denies requests live in <strong>My Vault</strong>.</li>
                            <li><strong>Alerts:</strong> Dean sees responses in the <strong>Notification Bell</strong>.</li>
                            <li><strong>My History:</strong> View your records &amp; activity anytime.</li>
                        </ul>
                    </div>

                        <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 space-y-1.5">
                        <strong class="text-emerald-900 dark:text-emerald-200 text-xs font-bold block flex items-center gap-1.5">
                            <i class="fa-solid fa-database text-emerald-600 dark:text-emerald-400"></i>
                            <span>Cloud Backup</span>
                        </strong>
                        <p class="text-xs text-slate-600 dark:text-slate-300">
                            The Dean can generate and upload an encrypted cloud backup snapshot at any time by clicking <strong>"Cloud Backup Now"</strong>. This ensures full disaster recovery with zero data loss.
                        </p>
                    </div>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/40 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400 flex-shrink-0">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>ISUFST CICI Faculty Records Management</span>
                </div>
                <button type="button" onclick="closeSystemTutorial()" class="px-4 py-2 rounded-xl bg-[#0d2342] dark:bg-slate-800 hover:bg-[#14335e] dark:hover:bg-slate-700 text-white font-bold cursor-pointer transition-all shadow-sm">
                    Got it, close guide
                </button>
            </div>
        </div>
    </div>
    <script>
        /**
         * #20 Shared Element / View Transition Helper
         */
        function runWithViewTransition(callback) {
            if (document.startViewTransition && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.startViewTransition(function() {
                    callback();
                });
            } else {
                callback();
            }
        }
        function toggleSidebar(open) {
            const sidebar = document.getElementById('main-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (!sidebar) return;
            const isCurrentlyHidden = sidebar.classList.contains('-translate-x-full');
            const shouldOpen = (open !== undefined) ? open : isCurrentlyHidden;

            if (shouldOpen) {
                sidebar.classList.remove('-translate-x-full');
                if (backdrop) backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                if (backdrop) backdrop.classList.add('hidden');
            }
        }

        function toggleNotifications() {
            const drop = document.getElementById('notifications-dropdown');
            const userDrop = document.getElementById('user-dropdown');
            if (userDrop) userDrop.classList.add('hidden');
            if (!drop) return;
            const willOpen = drop.classList.contains('hidden');
            drop.classList.toggle('hidden');
            if (willOpen && typeof markDeanNotificationsRead === 'function') {
                markDeanNotificationsRead();
            }
        }

        <?php if ($isDean ?? false): ?>
        (function() {
            function escapeNotifHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function updateDeanNotifBadge(unreadCount) {
                const count = Math.max(0, Number(unreadCount) || 0);
                const badge = document.getElementById('dean-notif-badge');
                const headerCount = document.getElementById('dean-notif-header-count');
                if (badge) {
                    if (count > 0) {
                        badge.textContent = count > 99 ? '99+' : String(count);
                        badge.classList.remove('hidden');
                    } else {
                        badge.textContent = '0';
                        badge.classList.add('hidden');
                    }
                }
                if (headerCount) {
                    if (count > 0) {
                        headerCount.textContent = `${count} new`;
                        headerCount.classList.remove('hidden');
                    } else {
                        headerCount.textContent = '0 new';
                        headerCount.classList.add('hidden');
                    }
                }
            }

            function renderDeanNotifications(notifications) {
                const list = document.getElementById('dean-notif-list');
                if (!list) return;
                if (!Array.isArray(notifications) || notifications.length === 0) {
                    list.innerHTML = '<div class="p-3 text-[11px] text-slate-400 dark:text-slate-500 text-center">No recent download request responses.</div>';
                    return;
                }
                list.innerHTML = notifications.slice(0, 3).map(item => {
                    const isApproved = item.status === 'approved';
                    const isUnread = Number(item.dean_notified) === 0;
                    const iconClass = isApproved
                        ? 'fa-circle-check text-emerald-600 dark:text-emerald-400'
                        : 'fa-circle-xmark text-rose-600 dark:text-rose-400';
                    const statusLabel = isApproved ? 'approved' : 'denied';
                    const facultyName = escapeNotifHtml(item.faculty_name || 'Faculty Member');
                    const certTitle = escapeNotifHtml(item.certificate_title || 'Document');
                    const respondedAt = escapeNotifHtml(item.responded_at || '');
                    const unreadBg = isUnread ? 'bg-blue-50/60 dark:bg-blue-950/20' : '';
                    return `
                        <a href="vault.php" class="p-3 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors flex gap-2.5 block ${unreadBg}">
                            <i class="fa-solid ${iconClass} mt-0.5 flex-shrink-0"></i>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-slate-800 dark:text-slate-200 text-[11px] break-words">
                                    ${facultyName} ${statusLabel} download
                                </p>
                                <p class="text-[10px] text-slate-500 dark:text-slate-400 break-words">${certTitle}</p>
                                ${respondedAt ? `<p class="text-[9px] text-slate-400 dark:text-slate-500 mt-0.5">${respondedAt}</p>` : ''}
                            </div>
                        </a>
                    `;
                }).join('');
            }

            window.fetchDeanNotifications = function() {
                fetch('api/download_requests.php?action=dean_notifications', {
                    method: 'GET',
                    credentials: 'same-origin'
                })
                .then(r => r.ok ? r.json() : null)
                .then(data => {
                    if (!data || data.status !== 'success') return;
                    updateDeanNotifBadge(data.unread_count ?? 0);
                    renderDeanNotifications(data.notifications || []);
                })
                .catch(() => {});
            };

            window.markDeanNotificationsRead = function() {
                updateDeanNotifBadge(0);
                fetch('api/download_requests.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': window.CSRF_TOKEN || ''
                    },
                    body: JSON.stringify({
                        action: 'mark_dean_notified',
                        csrf_token: window.CSRF_TOKEN || ''
                    })
                }).catch(() => {});
            };

            document.addEventListener('DOMContentLoaded', function() {
                window.fetchDeanNotifications();
                setInterval(window.fetchDeanNotifications, 10000);
            });
        })();
        <?php endif; ?>

        function toggleUserDropdown() {
            const userDrop = document.getElementById('user-dropdown');
            const notifDrop = document.getElementById('notifications-dropdown');
            if (notifDrop) notifDrop.classList.add('hidden');
            if (userDrop) userDrop.classList.toggle('hidden');
        }

        function showDeanRestrictedModal(featureName) {
            showSystemAlert({
                title: 'Dean Clearance Required',
                message: `Access to "${featureName}" is restricted to academic administrative officers (Dean). You are currently logged in with a Faculty profile. You can explore your Personal Vault or switch test profiles in Settings.`,
                type: 'warning',
                buttonText: 'Understood'
            });
        }

        function setBodyModalLock(isLocked) {
            if (isLocked) {
                document.body.classList.add('overflow-hidden');
            } else {
                setTimeout(() => {
                    const activeModals = document.querySelectorAll(
                        '#settings-modal:not(.hidden), #system-alert-modal:not(.hidden), #system-confirm-modal:not(.hidden), #stage-progress-modal:not(.hidden), #modal-create-user:not(.hidden), #modal-edit-user:not(.hidden), #modal-reset-pass:not(.hidden), #system-tutorial-modal:not(.hidden)'
                    );
                    if (activeModals.length === 0) {
                        document.body.classList.remove('overflow-hidden');
                    }
                }, 50);
            }
        }

        function openSystemTutorial(tabKey) {
            const modal = document.getElementById('system-tutorial-modal');
            if (!modal) return;
            if (tabKey) switchTutorialTab(tabKey);
            modal.classList.remove('hidden');
            if (typeof setBodyModalLock === 'function') setBodyModalLock(true);
        }

        function closeSystemTutorial() {
            const modal = document.getElementById('system-tutorial-modal');
            if (modal) modal.classList.add('hidden');
            if (typeof setBodyModalLock === 'function') setBodyModalLock(false);
        }

        function switchTutorialTab(tabKey) {
            document.querySelectorAll('.tut-tab-btn').forEach(btn => {
                if (btn.dataset.tab === tabKey) {
                    btn.className = 'tut-tab-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs sm:text-sm font-extrabold bg-[#0d2342] dark:bg-blue-600 text-white shadow-sm flex items-center gap-2 transition-all';
                } else {
                    btn.className = 'tut-tab-btn whitespace-nowrap px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center gap-2 transition-all';
                }
            });
            document.querySelectorAll('.tut-content-pane').forEach(pane => {
                if (pane.id === 'tut-pane-' + tabKey) {
                    pane.classList.remove('hidden');
                } else {
                    pane.classList.add('hidden');
                }
            });
        }

        function openSettingsModal() {
            setBodyModalLock(true);
            document.getElementById('settings-modal').classList.remove('hidden');
        }
        function closeSettingsModal() {
            document.getElementById('settings-modal').classList.add('hidden');
            setBodyModalLock(false);
        }

        function saveSelfDisplayName() {
            const input = document.getElementById('self_display_name_input');
            const usernameInput = document.getElementById('self_username_input');
            const btn = document.getElementById('btn_save_self_name');
            if (!input) return;
            const newName = input.value.trim();
            const newUsername = usernameInput ? usernameInput.value.trim() : '';
            if (!newName) {
                showSystemAlert({
                    title: 'Name Required',
                    message: 'Please enter a valid display name before saving.',
                    type: 'warning'
                });
                return;
            }
            if (usernameInput && !/^[a-zA-Z0-9._-]{3,32}$/.test(newUsername)) {
                showSystemAlert({
                    title: 'Invalid Username',
                    message: 'Username must be 3–32 characters using only letters, numbers, dots, underscores, or hyphens.',
                    type: 'warning'
                });
                return;
            }
            if (btn) btn.disabled = true;

            const payload = {
                action: 'update_self_name',
                full_name: newName,
                csrf_token: window.CSRF_TOKEN || ''
            };
            if (usernameInput) {
                payload.username = newUsername;
            }

            fetch('api/user_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.CSRF_TOKEN || ''
                },
                body: JSON.stringify(payload)
            })
            .then(async r => {
                const data = await r.json().catch(() => ({}));
                if (r.status === 403) {
                    throw new Error(data.message || 'Session or CSRF security token has expired. Please refresh the page or sign in again.');
                }
                if (!r.ok) {
                    throw new Error(data.message || `Request failed with status code ${r.status}`);
                }
                return data;
            })
            .then(data => {
                if (btn) btn.disabled = false;
                if (data.status === 'success') {
                    closeSettingsModal();
                    const updatedName = data.full_name || newName;
                    const updatedUsername = data.username || newUsername;
                    const userPart = updatedUsername ? ` (@${updatedUsername})` : '';
                    showSystemAlert({
                        title: 'Profile Updated',
                        message: `Your profile has been updated to "${updatedName}"${userPart}.`,
                        type: 'success',
                        onOk: () => location.reload()
                    });
                } else {
                    showSystemAlert({
                        title: 'Update Failed',
                        message: data.message || 'Unable to update profile.',
                        type: 'error'
                    });
                }
            })
            .catch(err => {
                if (btn) btn.disabled = false;
                showSystemAlert({
                    title: 'Security / Session Error',
                    message: err.message,
                    type: 'error'
                });
            });
        }

        function switchUser(u, p) {
            fetch('api/user_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.CSRF_TOKEN || ''
                },
                body: JSON.stringify({
                    action: 'switch_profile',
                    target_user: u,
                    csrf_token: window.CSRF_TOKEN || ''
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success' && data.redirect) {
                    window.location.href = data.redirect;
                } else {
                    fallbackFormSubmit(u, p);
                }
            })
            .catch(() => {
                fallbackFormSubmit(u, p);
            });
        }

        function fallbackFormSubmit(u, p) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'login.php';
            const userIn = document.createElement('input');
            userIn.name = 'username';
            userIn.value = u;
            form.appendChild(userIn);
            const passIn = document.createElement('input');
            passIn.name = 'password';
            passIn.value = p;
            form.appendChild(passIn);
            const csrfIn = document.createElement('input');
            csrfIn.name = 'csrf_token';
            csrfIn.value = window.CSRF_TOKEN || '';
            form.appendChild(csrfIn);
            document.body.appendChild(form);
            form.submit();
        }

        /**
         * Real-Time Offline System Monitor (Item 11 Option A)
         */
        function initNetworkMonitor() {
            const banner = document.getElementById('system-offline-banner');
            const msg = document.getElementById('offline-message');
            const icon = document.getElementById('offline-icon');
            if (!banner) return;

            function showOffline() {
                banner.className = 'fixed top-0 inset-x-0 z-[100] px-4 py-2 text-xs font-semibold shadow-md flex items-center justify-between bg-amber-500 text-slate-950 transition-all duration-300';
                if (icon) icon.className = 'fa-solid fa-wifi-slash text-sm mr-2';
                if (msg) msg.textContent = 'System Offline: Local AES-256 Vault & Document Viewing operational. Cloud OCR extraction paused.';
                banner.classList.remove('hidden');
            }

            function showOnline() {
                banner.className = 'fixed top-0 inset-x-0 z-[100] px-4 py-2 text-xs font-semibold shadow-md flex items-center justify-between bg-emerald-600 text-white transition-all duration-300';
                if (icon) icon.className = 'fa-solid fa-wifi text-sm mr-2';
                if (msg) msg.textContent = 'Network Restored: Online services and Cloud OCR reconnected.';
                banner.classList.remove('hidden');
                setTimeout(() => {
                    banner.classList.add('hidden');
                }, 3500);
            }

            window.addEventListener('offline', showOffline);
            window.addEventListener('online', showOnline);

            if (!navigator.onLine) {
                showOffline();
            }
        }
        initNetworkMonitor();

        /**
         * Show custom styled System Alert Modal
         */
        function showSystemAlert(opts = {}) {
            const modal = document.getElementById('system-alert-modal');
            const titleEl = document.getElementById('alert-modal-title');
            const msgEl = document.getElementById('alert-modal-message');
            const iconBox = document.getElementById('alert-icon-container');
            const btn = document.getElementById('alert-modal-button');

            const type = opts.type || 'info';
            titleEl.textContent = opts.title || (type === 'success' ? 'Operation Successful' : (type === 'error' ? 'Error Encountered' : 'System Validation'));
            msgEl.innerHTML = opts.message || '';

            if (type === 'success') {
                iconBox.className = 'w-14 h-14 rounded-full mx-auto flex items-center justify-center text-2xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400';
                iconBox.innerHTML = '<i class="fa-solid fa-circle-check"></i>';
                btn.className = 'w-full py-2 px-4 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-500 text-white shadow-md shadow-emerald-600/20';
            } else if (type === 'error') {
                iconBox.className = 'w-14 h-14 rounded-full mx-auto flex items-center justify-center text-2xl bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400';
                iconBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i>';
                btn.className = 'w-full py-2 px-4 rounded-xl font-bold text-xs bg-rose-600 hover:bg-rose-500 text-white shadow-md shadow-rose-600/20';
            } else if (type === 'warning') {
                iconBox.className = 'w-14 h-14 rounded-full mx-auto flex items-center justify-center text-2xl bg-amber-100 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400';
                iconBox.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i>';
                btn.className = 'w-full py-2 px-4 rounded-xl font-bold text-xs bg-amber-600 hover:bg-amber-500 text-white shadow-md shadow-amber-600/20';
            } else {
                iconBox.className = 'w-14 h-14 rounded-full mx-auto flex items-center justify-center text-2xl bg-blue-100 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400';
                iconBox.innerHTML = '<i class="fa-solid fa-circle-info"></i>';
                btn.className = 'w-full py-2 px-4 rounded-xl font-bold text-xs bg-blue-600 hover:bg-blue-500 text-white shadow-md shadow-blue-600/20';
            }

            btn.textContent = opts.buttonText || 'Understood';

            btn.onclick = function() {
                modal.classList.add('hidden');
                setBodyModalLock(false);
                if (typeof opts.onOk === 'function') {
                    opts.onOk();
                }
            };

            setBodyModalLock(true);
            modal.classList.remove('hidden');
        }

        /**
         * Show custom styled System Confirmation Modal
         */
        function showSystemConfirm(opts = {}) {
            const modal = document.getElementById('system-confirm-modal');
            const titleEl = document.getElementById('confirm-modal-title');
            const msgEl = document.getElementById('confirm-modal-message');
            const iconBox = document.getElementById('confirm-icon-box');
            const cancelBtn = document.getElementById('confirm-modal-cancel');
            const proceedBtn = document.getElementById('confirm-modal-proceed');

            titleEl.textContent = opts.title || 'Confirm Action';
            msgEl.innerHTML = opts.message || 'Are you sure you wish to proceed with this operation?';

            const type = opts.type || 'danger';
            if (type === 'danger') {
                iconBox.className = 'w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center text-lg';
                iconBox.innerHTML = '<i class="fa-regular fa-trash-can"></i>';
                proceedBtn.className = 'px-4 py-2 rounded-xl font-bold text-white bg-rose-600 hover:bg-rose-500 text-xs shadow-md shadow-rose-600/20';
            } else if (type === 'warning') {
                iconBox.className = 'w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center text-lg';
                iconBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i>';
                proceedBtn.className = 'px-4 py-2 rounded-xl font-bold text-white bg-amber-600 hover:bg-amber-500 text-xs shadow-md shadow-amber-600/20';
            } else {
                iconBox.className = 'w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center text-lg';
                iconBox.innerHTML = '<i class="fa-solid fa-shield-halved"></i>';
                proceedBtn.className = 'px-4 py-2 rounded-xl font-bold text-white bg-blue-600 hover:bg-blue-500 text-xs shadow-md shadow-blue-600/20';
            }

            cancelBtn.textContent = opts.cancelText || 'Cancel';
            proceedBtn.textContent = opts.confirmText || 'Proceed';

            cancelBtn.onclick = function() {
                modal.classList.add('hidden');
                setBodyModalLock(false);
                if (typeof opts.onCancel === 'function') opts.onCancel();
            };

            proceedBtn.onclick = function() {
                modal.classList.add('hidden');
                setBodyModalLock(false);
                if (typeof opts.onConfirm === 'function') opts.onConfirm();
            };

            setBodyModalLock(true);
            modal.classList.remove('hidden');
        }

        function confirmSignOut(e) {
            if (e) e.preventDefault();
            if (typeof toggleUserDropdown === 'function') toggleUserDropdown(false);
            showSystemConfirm({
                title: 'Sign Out?',
                message: 'Are you sure you want to sign out of SecureFaculty?',
                type: 'warning',
                confirmText: 'Sign Out',
                cancelText: 'Cancel',
                onConfirm: function () {
                    window.location.href = 'logout.php';
                }
            });
            return false;
        }

        // Global Uniform Theme Controller
        function toggleTheme() {
            const isDark = document.documentElement.classList.contains('dark');
            setTheme(isDark ? 'light' : 'dark');
        }

        // Global System Zoom Controller (+6% Ergonomic Default Scale)
        function setSystemZoom(scale) {
            document.documentElement.style.zoom = scale;
            localStorage.setItem('securefaculty_zoom', scale);
            updateZoomButtons(scale);
        }

        function updateZoomButtons(scale) {
            const s = String(scale || localStorage.getItem('securefaculty_zoom') || '1.07');
            const badge = document.getElementById('currentZoomBadge');
            if (badge) {
                if (s === '1.0' || s === '1') badge.textContent = '100% (Standard)';
                else if (s === '1.07') badge.textContent = '107% (Ergonomic)';
                else if (s === '1.15') badge.textContent = '115% (Presentation)';
                else badge.textContent = Math.round(parseFloat(s) * 100) + '%';
            }
            ['100', '107', '115'].forEach(val => {
                const btn = document.getElementById('zoomBtn_' + val);
                if (!btn) return;
                const target = val === '100' ? '1.0' : (val === '107' ? '1.07' : '1.15');
                const isSelected = (s === target) || (val === '100' && (s === '1' || s === '1.0'));
                if (isSelected) {
                    btn.className = 'py-2 px-2 rounded-lg border-2 border-blue-500 bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 font-bold flex flex-col items-center justify-center transition-all shadow-sm cursor-pointer';
                } else {
                    btn.className = 'py-2 px-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold flex flex-col items-center justify-center transition-all cursor-pointer';
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            var savedZoom = localStorage.getItem('securefaculty_zoom');
            if (!savedZoom || savedZoom === '1.12') {
                savedZoom = '1.07';
                localStorage.setItem('securefaculty_zoom', '1.07');
            }
            if (window.innerWidth >= 1024) {
                document.documentElement.style.zoom = savedZoom;
            } else {
                document.documentElement.style.zoom = '1.0';
            }
            updateZoomButtons(savedZoom);
        });

        function setTheme(theme) {
            const meta = document.querySelector('meta[name="color-scheme"]');
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
                localStorage.setItem('securefaculty_theme', 'dark');
                if (meta) meta.setAttribute('content', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('securefaculty_theme', 'light');
                if (meta) meta.setAttribute('content', 'light');
            }
            window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: theme } }));
        }

        // Listen for OS theme preference changes dynamically if no explicit user override
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function(e) {
                if (!localStorage.getItem('securefaculty_theme')) {
                    setTheme(e.matches ? 'dark' : 'light');
                }
            });
        }

        // Seamless Polyfill: Intercept any standard browser alert() and render our styled modal
        window.alert = function(message) {
            showSystemAlert({ message: message });
        };

        // Close dropdowns on outside click
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#notifications-dropdown') && !e.target.closest('[onclick="toggleNotifications()"]')) {
                const drop = document.getElementById('notifications-dropdown');
                if (drop) drop.classList.add('hidden');
            }
            if (!e.target.closest('#user-dropdown') && !e.target.closest('[onclick="toggleUserDropdown()"]')) {
                const drop = document.getElementById('user-dropdown');
                if (drop) drop.classList.add('hidden');
            }
        });

        // Close on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeSettingsModal();
                closeChangePasswordModal();
                document.getElementById('system-alert-modal')?.classList.add('hidden');
                document.getElementById('system-confirm-modal')?.classList.add('hidden');
                document.getElementById('notifications-dropdown')?.classList.add('hidden');
                document.getElementById('user-dropdown')?.classList.add('hidden');
                toggleSidebar(false);
            }
        });

        // Automatic check for unauthorized_role parameter
        <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized_role'): ?>
        document.addEventListener('DOMContentLoaded', function() {
            showSystemAlert({
                title: 'Access Clearance Required',
                message: 'You attempted to access an administrative screen (Dean Dashboard / Audit Ledger) which requires Dean privileges. You have been safely returned to your Personal Vault.',
                type: 'warning',
                buttonText: 'Continue to My Vault'
            });
        });
        <?php endif; ?>
    </script>

    <!-- Change Password Modal (Self-Service for Faculty & Dean) -->
    <div id="change-password-modal" class="hidden fixed inset-0 z-[80] flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-sm">
        <div class="bg-white dark:bg-[#111c36] border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl w-full max-w-md max-h-[90dvh] overflow-y-auto">
            <div class="px-4 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-key text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white break-words">Change Password</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 break-words">Update your personal account credentials</p>
                    </div>
                </div>
                <button type="button" onclick="closeChangePasswordModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1 cursor-pointer flex-shrink-0">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form id="changePasswordForm" onsubmit="submitChangePassword(event)" class="p-4 sm:p-6 space-y-3.5 text-xs">
                <div id="cp-error-box" class="hidden p-2.5 rounded-lg bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs break-words"></div>
                <div id="cp-success-box" class="hidden p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs break-words"></div>

                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Current Password</label>
                    <input type="password" id="cp_current" required autocomplete="current-password"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">New Password (min. 6 characters)</label>
                    <input type="password" id="cp_new" required minlength="6" autocomplete="new-password"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Confirm New Password</label>
                    <input type="password" id="cp_confirm" required minlength="6" autocomplete="new-password"
                           class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-blue-500">
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-end gap-2">
                    <button type="button" onclick="closeChangePasswordModal()"
                            class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" id="cp-submit-btn"
                            class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-bold shadow-sm cursor-pointer flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i>
                        <span>Update Password</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Initialize consistent YYYY-MM-DD Flatpickr datepickers across all views
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof flatpickr === 'function') {
                document.querySelectorAll('.sf-datepicker').forEach(function(el) {
                    flatpickr(el, {
                        dateFormat: 'Y-m-d',
                        allowInput: false,
                        disableMobile: true
                    });
                });
            }
        });

        function openChangePasswordModal() {
            const modal = document.getElementById('change-password-modal');
            const form = document.getElementById('changePasswordForm');
            const errBox = document.getElementById('cp-error-box');
            const okBox = document.getElementById('cp-success-box');
            if (form) form.reset();
            if (errBox) errBox.classList.add('hidden');
            if (okBox) okBox.classList.add('hidden');
            if (modal) modal.classList.remove('hidden');
        }

        function closeChangePasswordModal() {
            document.getElementById('change-password-modal')?.classList.add('hidden');
        }

        function setAvatarStatus(msg, isOk) {
            const box = document.getElementById('avatar-status-msg');
            if (!box) return;
            box.textContent = msg;
            box.className = 'text-[11px] p-2 rounded-lg border ' + (isOk
                ? 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300'
                : 'bg-rose-50 dark:bg-rose-950/50 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300');
            box.classList.remove('hidden');
        }

        function updateAvatarDom(avatarPath) {
            const headerBox = document.getElementById('header-avatar-box');
            const modalBox = document.getElementById('modal-avatar-box');
            const removeBtn = document.getElementById('removeAvatarBtn');
            const fallbackIcon = <?= json_encode((($modalUser['role'] ?? '') === 'dean') ? 'fa-solid fa-user-shield' : 'fa-solid fa-user-graduate') ?>;

            if (avatarPath) {
                const bust = avatarPath + '?t=' + Date.now();
                const imgHtml = `<img src="${bust}" alt="Profile Picture" class="w-full h-full object-cover">`;
                if (headerBox) headerBox.innerHTML = imgHtml;
                if (modalBox) modalBox.innerHTML = imgHtml;
                if (removeBtn) removeBtn.classList.remove('hidden');
            } else {
                const iconHtml = `<i class="${fallbackIcon}"></i>`;
                if (headerBox) headerBox.innerHTML = iconHtml;
                if (modalBox) modalBox.innerHTML = iconHtml;
                if (removeBtn) removeBtn.classList.add('hidden');
            }
        }

        async function uploadProfileAvatar(input) {
            if (!input || !input.files || !input.files[0]) return;
            const file = input.files[0];
            if (file.size > 5 * 1024 * 1024) {
                setAvatarStatus('Profile picture must be under 5 MB.', false);
                input.value = '';
                return;
            }
            const fd = new FormData();
            fd.append('action', 'upload');
            fd.append('avatar', file);
            fd.append('csrf_token', window.CSRF_TOKEN || '');

            try {
                const res = await fetch('api/upload_avatar.php', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': window.CSRF_TOKEN || '' },
                    body: fd
                });
                const data = await res.json();
                if (data.status === 'success') {
                    updateAvatarDom(data.avatar_path);
                    setAvatarStatus(data.message, true);
                } else {
                    setAvatarStatus(data.message || 'Upload failed.', false);
                }
            } catch (err) {
                setAvatarStatus('Network error while uploading profile picture.', false);
            } finally {
                input.value = '';
            }
        }

        async function removeProfileAvatar() {
            const fd = new FormData();
            fd.append('action', 'remove');
            fd.append('csrf_token', window.CSRF_TOKEN || '');

            try {
                const res = await fetch('api/upload_avatar.php', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': window.CSRF_TOKEN || '' },
                    body: fd
                });
                const data = await res.json();
                if (data.status === 'success') {
                    updateAvatarDom(null);
                    setAvatarStatus(data.message, true);
                } else {
                    setAvatarStatus(data.message || 'Unable to remove photo.', false);
                }
            } catch (err) {
                setAvatarStatus('Network error while removing profile picture.', false);
            }
        }

        async function submitChangePassword(e) {
            e.preventDefault();
            const errBox = document.getElementById('cp-error-box');
            const okBox = document.getElementById('cp-success-box');
            const btn = document.getElementById('cp-submit-btn');
            errBox?.classList.add('hidden');
            okBox?.classList.add('hidden');

            const currentPassword = document.getElementById('cp_current').value;
            const newPassword = document.getElementById('cp_new').value;
            const confirmPassword = document.getElementById('cp_confirm').value;

            if (newPassword !== confirmPassword) {
                errBox.textContent = 'New password and confirmation do not match.';
                errBox.classList.remove('hidden');
                return;
            }

            if (btn) btn.disabled = true;
            try {
                const res = await fetch('api/change_password.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': window.CSRF_TOKEN || ''
                    },
                    body: JSON.stringify({
                        current_password: currentPassword,
                        new_password: newPassword,
                        confirm_password: confirmPassword,
                        csrf_token: window.CSRF_TOKEN || ''
                    })
                });
                const data = await res.json();
                if (data.status === 'success') {
                    okBox.textContent = data.message || 'Password updated successfully.';
                    okBox.classList.remove('hidden');
                    document.getElementById('changePasswordForm')?.reset();
                    setTimeout(() => closeChangePasswordModal(), 1400);
                } else {
                    errBox.textContent = data.message || 'Failed to update password.';
                    errBox.classList.remove('hidden');
                }
            } catch (err) {
                errBox.textContent = 'Network error while updating password.';
                errBox.classList.remove('hidden');
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        // -----------------------------------------------------------------
        // 10-Minute Inactivity Session Guard & Warning Modal
        // -----------------------------------------------------------------
        (function initSessionInactivityGuard() {
            const TIMEOUT_SECONDS = <?= (int)AuthService::getTimeoutSeconds() ?>;
            if (!TIMEOUT_SECONDS || TIMEOUT_SECONDS <= 0) return;

            const WARNING_SECONDS = Math.min(60, Math.max(15, Math.floor(TIMEOUT_SECONDS / 5)));
            const PING_THROTTLE_MS = 60000;

            let lastActivityAt = Date.now();
            let lastPingAt = Date.now();
            let warningShown = false;
            let expiring = false;

            const modal = document.getElementById('session-timeout-modal');
            const countdownEl = document.getElementById('session-timeout-countdown');

            function formatRemaining(sec) {
                const s = Math.max(0, Math.ceil(sec));
                const mins = Math.floor(s / 60);
                const rem = s % 60;
                return mins > 0 ? `${mins}:${String(rem).padStart(2, '0')}` : `${rem}s`;
            }

            function showWarning(remainingSec) {
                if (!modal) return;
                warningShown = true;
                if (countdownEl) countdownEl.textContent = formatRemaining(remainingSec);
                modal.classList.remove('hidden');
            }

            function hideWarning() {
                if (!modal) return;
                warningShown = false;
                modal.classList.add('hidden');
            }

            function forceTimeoutLogout() {
                if (expiring) return;
                expiring = true;
                window.location.href = 'logout.php?reason=timeout';
            }

            async function pingServerSession(force = false) {
                const now = Date.now();
                if (!force && (now - lastPingAt) < PING_THROTTLE_MS) return true;
                lastPingAt = now;
                try {
                    const res = await fetch('api/session_ping.php', {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.status === 401) {
                        forceTimeoutLogout();
                        return false;
                    }
                    return res.ok;
                } catch (e) {
                    return true;
                }
            }

            window.extendActiveSession = async function () {
                const ok = await pingServerSession(true);
                if (ok) {
                    lastActivityAt = Date.now();
                    hideWarning();
                }
            };

            function onUserActivity() {
                if (expiring || warningShown) return;
                lastActivityAt = Date.now();
                if ((Date.now() - lastPingAt) >= PING_THROTTLE_MS) {
                    pingServerSession(false);
                }
            }

            ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach((evt) => {
                document.addEventListener(evt, onUserActivity, { passive: true });
            });

            setInterval(() => {
                if (expiring) return;
                const elapsedSec = (Date.now() - lastActivityAt) / 1000;
                const remainingSec = TIMEOUT_SECONDS - elapsedSec;

                if (remainingSec <= 0) {
                    forceTimeoutLogout();
                    return;
                }

                if (remainingSec <= WARNING_SECONDS) {
                    showWarning(remainingSec);
                } else if (warningShown) {
                    hideWarning();
                }
            }, 1000);
        })();
    </script>

    <!-- Session Inactivity Warning Modal -->
    <div id="session-timeout-modal" class="fixed inset-0 z-[90] hidden bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="session-timeout-title">
        <div class="w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border border-amber-500/30 bg-slate-900 p-4 sm:p-6 shadow-2xl text-slate-100">
            <div class="flex items-start gap-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-400 border border-amber-500/30">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="session-timeout-title" class="text-base font-bold text-white break-words">Session Expiring Soon</h3>
                    <p class="mt-1 text-xs leading-relaxed text-slate-300 break-words">
                        For your security, you will be automatically signed out due to inactivity in
                        <span id="session-timeout-countdown" class="font-mono font-bold text-amber-300">60s</span>.
                    </p>
                </div>
            </div>
            <div class="mt-5 flex flex-wrap items-center justify-end gap-2.5">
                <a href="logout.php?reason=timeout" class="rounded-lg border border-slate-700 bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-700 hover:text-white transition">
                    Sign Out Now
                </a>
                <button type="button" onclick="extendActiveSession()" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-500 transition shadow-sm">
                    Stay Signed In
                </button>
            </div>
        </div>
    </div>
    <?php if (AuthService::isDean()): ?>
    <?php
        require_once __DIR__ . '/../../Services/CloudBackupService.php';
        $__cbState = CloudBackupService::getState();
    ?>
    <!-- Dean Cloud Backup & Daily Reminder Modal -->
    <div id="cloud-backup-modal" class="fixed inset-0 z-[92] hidden bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="cloud-backup-modal-title" onclick="if (event.target === this) closeCloudBackupModal()">
        <div class="w-full max-w-lg max-h-[90dvh] overflow-y-auto rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111c36] p-4 sm:p-6 shadow-2xl text-slate-800 dark:text-slate-100 space-y-4">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-800">
                <div class="flex items-center gap-3 min-w-0">
                    <div id="cb-modal-icon" class="w-10 h-10 rounded-xl bg-sky-100 dark:bg-sky-950/70 text-sky-600 dark:text-sky-400 flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 id="cloud-backup-modal-title" class="text-base font-bold text-slate-900 dark:text-white break-words">Google Drive Cloud Backup</h3>
                        <p id="cb-modal-subtitle" class="text-xs text-slate-500 dark:text-slate-400 break-words">Encrypts MySQL/SQLite + syncs Vault &amp; Avatars to Google Drive.</p>
                    </div>
                </div>
                <button type="button" onclick="closeCloudBackupModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex-shrink-0" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Reminder Banner (shown when triggered by schedule) -->
            <div id="cb-reminder-banner" class="hidden p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-amber-800 dark:text-amber-200 text-xs flex items-center gap-2.5">
                <i class="fa-solid fa-bell text-amber-500 shrink-0"></i>
                <span>Daily reminder: It is past <strong id="cb-reminder-time-label">12:00</strong> and today's backup has not been uploaded to Google Drive yet.</span>
            </div>

            <!-- Last Backup Status -->
            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 text-xs space-y-1">
                <div class="flex flex-wrap items-center justify-between gap-1">
                    <span class="font-semibold text-slate-500 dark:text-slate-400">Last Cloud Backup</span>
                    <span id="cb-last-at" class="font-mono font-semibold text-slate-800 dark:text-slate-200 break-words"><?= !empty($__cbState['last_backup_at']) ? htmlspecialchars($__cbState['last_backup_at'], ENT_QUOTES, 'UTF-8') : 'Never' ?></span>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold text-slate-500 dark:text-slate-400">Latest File</span>
                    <span id="cb-last-file" class="font-mono text-[11px] text-slate-600 dark:text-slate-300 break-all text-left sm:text-right"><?= !empty($__cbState['last_backup_file']) ? htmlspecialchars($__cbState['last_backup_file'], ENT_QUOTES, 'UTF-8') : '—' ?></span>
                </div>
            </div>

            <!-- Daily Reminder Time Settings -->
            <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <label for="cb-reminder-enabled" class="text-xs font-bold text-slate-700 dark:text-slate-200">Daily Backup Reminder</label>
                    <input type="checkbox" id="cb-reminder-enabled" <?= !empty($__cbState['reminder_enabled']) ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300 dark:border-slate-600 text-sky-600 cursor-pointer">
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <label for="cb-reminder-time" class="text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">Remind me daily at:</label>
                    <input type="time" id="cb-reminder-time" value="<?= htmlspecialchars($__cbState['reminder_time'] ?? '12:00', ENT_QUOTES, 'UTF-8') ?>" class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono text-slate-800 dark:text-slate-100">
                    <button type="button" onclick="saveCloudBackupSettings()" id="cb-save-settings-btn" class="ml-auto px-3 py-1.5 rounded-lg bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition cursor-pointer">
                        Save Time
                    </button>
                </div>
                <p id="cb-settings-feedback" class="hidden text-[11px] font-medium"></p>
            </div>

            <!-- Live Progress Bar & Result -->
            <div id="cb-progress-wrap" class="hidden space-y-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/70 p-3.5">
                <div class="flex items-center justify-between text-xs">
                    <span id="cb-progress-label" class="font-semibold text-slate-700 dark:text-slate-200">Preparing backup...</span>
                    <span id="cb-progress-pct" class="font-mono font-bold text-sky-600 dark:text-sky-400">0%</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                    <div id="cb-progress-bar" class="h-full rounded-full bg-sky-600 transition-all duration-300" style="width: 0%"></div>
                </div>
            </div>

            <div id="cb-run-result" class="hidden rounded-xl border p-3.5 text-xs space-y-2">
                <div class="flex items-center gap-2">
                    <i id="cb-run-icon" class="fa-solid fa-circle-check text-base"></i>
                    <p id="cb-run-status" class="font-bold text-sm"></p>
                </div>
                <p id="cb-run-message" class="leading-relaxed opacity-90 break-words"></p>
                <details id="cb-run-details" class="hidden pt-1">
                    <summary class="cursor-pointer text-[11px] font-semibold opacity-75 hover:opacity-100">Technical details</summary>
                    <pre id="cb-run-log" class="mt-2 max-h-28 overflow-y-auto text-[10.5px] font-mono whitespace-pre-wrap break-words opacity-80"></pre>
                </details>
            </div>

            <!-- Actions -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <div id="cb-snooze-actions" class="hidden flex flex-wrap items-center gap-2">
                    <button type="button" onclick="snoozeCloudBackupReminder(60)" class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        Remind in 1 hr
                    </button>
                    <button type="button" onclick="dismissCloudBackupToday()" class="px-3 py-2 rounded-lg text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition cursor-pointer">
                        Dismiss today
                    </button>
                </div>
                <div id="cb-default-actions" class="flex flex-wrap items-center justify-end gap-2 ml-auto">
                    <button type="button" onclick="closeCloudBackupModal()" class="px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        Close
                    </button>
                    <button type="button" onclick="runCloudBackupNow()" id="cb-run-now-btn" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold shadow-sm flex items-center gap-2 transition cursor-pointer">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span>Backup to Google Drive Now</span>
                    </button>
                </div>
                <div id="cb-done-actions" class="hidden flex flex-wrap items-center justify-end gap-2 ml-auto">
                    <button type="button" onclick="closeCloudBackupModal()" class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function initCloudBackupReminder() {
            let cbState = <?= json_encode($__cbState, JSON_UNESCAPED_SLASHES) ?>;

            function getLocalDateStr() {
                const d = new Date();
                const y = d.getFullYear();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${y}-${m}-${day}`;
            }

            function getLocalTimeStr() {
                const d = new Date();
                return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
            }

            function format12Hour(hhmm) {
                if (!hhmm || !hhmm.includes(':')) return hhmm || '12:00';
                const [hStr, mStr] = hhmm.split(':');
                let h = parseInt(hStr, 10);
                const ampm = h >= 12 ? 'PM' : 'AM';
                h = h % 12 || 12;
                return `${h}:${mStr} ${ampm}`;
            }

            window.openCloudBackupModal = function (isReminder = false) {
                const modal = document.getElementById('cloud-backup-modal');
                const banner = document.getElementById('cb-reminder-banner');
                const snooze = document.getElementById('cb-snooze-actions');
                const timeLbl = document.getElementById('cb-reminder-time-label');
                if (!modal) return;
                if (timeLbl) timeLbl.textContent = format12Hour(cbState.reminder_time || '12:00');
                if (banner) banner.classList.toggle('hidden', !isReminder);
                if (snooze) snooze.classList.toggle('hidden', !isReminder);
                document.getElementById('cb-progress-wrap')?.classList.add('hidden');
                document.getElementById('cb-run-result')?.classList.add('hidden');
                document.getElementById('cb-default-actions')?.classList.remove('hidden');
                document.getElementById('cb-done-actions')?.classList.add('hidden');
                modal.classList.remove('hidden');
            };

            window.closeCloudBackupModal = function () {
                document.getElementById('cloud-backup-modal')?.classList.add('hidden');
            };

            window.snoozeCloudBackupReminder = function (minutes) {
                localStorage.setItem('sf_cb_snooze_until', String(Date.now() + minutes * 60000));
                closeCloudBackupModal();
            };

            window.dismissCloudBackupToday = function () {
                localStorage.setItem('sf_cb_dismissed_date', getLocalDateStr());
                closeCloudBackupModal();
            };

            window.saveCloudBackupSettings = async function () {
                const btn = document.getElementById('cb-save-settings-btn');
                const fb = document.getElementById('cb-settings-feedback');
                const timeVal = document.getElementById('cb-reminder-time')?.value || '12:00';
                const enabledVal = !!document.getElementById('cb-reminder-enabled')?.checked;
                if (btn) btn.disabled = true;
                try {
                    const res = await fetch('api/cloud_backup.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN || '' },
                        body: JSON.stringify({
                            action: 'save_settings',
                            reminder_time: timeVal,
                            reminder_enabled: enabledVal,
                            csrf_token: window.CSRF_TOKEN || ''
                        })
                    });
                    const data = await res.json();
                    if (data.status === 'success') {
                        cbState = data.state;
                        localStorage.removeItem('sf_cb_dismissed_date');
                        localStorage.removeItem('sf_cb_snooze_until');
                        if (fb) {
                            fb.textContent = 'Saved! Reminder set for ' + format12Hour(cbState.reminder_time) + (cbState.reminder_enabled ? '.' : ' (paused).');
                            fb.className = 'text-[11px] font-medium text-emerald-600 dark:text-emerald-400';
                            fb.classList.remove('hidden');
                        }
                        setTimeout(checkBackupReminder, 100);
                    } else if (fb) {
                        fb.textContent = data.message || 'Could not save settings.';
                        fb.className = 'text-[11px] font-medium text-rose-600 dark:text-rose-400';
                        fb.classList.remove('hidden');
                    }
                } catch (e) {
                    if (fb) {
                        fb.textContent = 'Network error saving reminder settings.';
                        fb.className = 'text-[11px] font-medium text-rose-600 dark:text-rose-400';
                        fb.classList.remove('hidden');
                    }
                } finally {
                    if (btn) btn.disabled = false;
                }
            };

            function setCbProgress(pct, label) {
                const wrap = document.getElementById('cb-progress-wrap');
                const bar = document.getElementById('cb-progress-bar');
                const pctEl = document.getElementById('cb-progress-pct');
                const lblEl = document.getElementById('cb-progress-label');
                if (wrap) wrap.classList.remove('hidden');
                if (bar) bar.style.width = `${pct}%`;
                if (pctEl) pctEl.textContent = `${pct}%`;
                if (lblEl) lblEl.textContent = label;
            }

            async function callCbStep(payload) {
                const res = await fetch('api/cloud_backup.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.CSRF_TOKEN || '' },
                    body: JSON.stringify(Object.assign({ csrf_token: window.CSRF_TOKEN || '' }, payload))
                });
                const data = await res.json();
                if (!res.ok || data.status !== 'success') {
                    const err = new Error(data.message || 'Cloud backup step failed.');
                    err.details = data.output || '';
                    throw err;
                }
                return data;
            }

            window.runCloudBackupNow = async function () {
                const btn = document.getElementById('cb-run-now-btn');
                const box = document.getElementById('cb-run-result');
                const iconEl = document.getElementById('cb-run-icon');
                const statusEl = document.getElementById('cb-run-status');
                const msgEl = document.getElementById('cb-run-message');
                const detailsEl = document.getElementById('cb-run-details');
                const logEl = document.getElementById('cb-run-log');
                const lastAtEl = document.getElementById('cb-last-at');
                const lastFileEl = document.getElementById('cb-last-file');

                if (btn) {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Backing up...</span>';
                }
                if (box) box.classList.add('hidden');
                document.getElementById('cb-done-actions')?.classList.add('hidden');
                document.getElementById('cb-default-actions')?.classList.remove('hidden');

                const logs = [];
                try {
                    setCbProgress(10, 'Creating and encrypting database backup...');
                    const s1 = await callCbStep({ action: 'step_db_snapshot' });
                    const backupFilename = s1.filename || '';
                    logs.push(`[DB] Encrypted ${backupFilename} (${s1.size_kb || 0} KB)`);

                    setCbProgress(35, 'Uploading database backup to Google Drive...');
                    const s2 = await callCbStep({ action: 'step_sync_db', filename: backupFilename });
                    if (s2.output) logs.push(s2.output);

                    setCbProgress(65, 'Uploading encrypted faculty documents...');
                    const s3 = await callCbStep({ action: 'step_sync_vault', filename: backupFilename });
                    if (s3.output) logs.push(s3.output);

                    setCbProgress(90, 'Uploading profile photos & finalizing...');
                    const s4 = await callCbStep({ action: 'step_sync_avatars', filename: backupFilename });
                    if (s4.output) logs.push(s4.output);
                    if (s4.state) cbState = s4.state;

                    setCbProgress(100, 'All files safely backed up to Google Drive.');

                    if (box) {
                        box.className = 'rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 p-3.5 text-xs text-emerald-800 dark:text-emerald-200 space-y-2';
                        box.classList.remove('hidden');
                    }
                    if (iconEl) iconEl.className = 'fa-solid fa-circle-check text-emerald-600 dark:text-emerald-400 text-base';
                    if (statusEl) statusEl.textContent = 'Backup Successful!';
                    if (msgEl) msgEl.textContent = 'Your database, encrypted faculty documents, and profile photos are safely backed up to Google Drive.';
                    if (lastAtEl && cbState.last_backup_at) lastAtEl.textContent = cbState.last_backup_at;
                    if (lastFileEl && cbState.last_backup_file) lastFileEl.textContent = cbState.last_backup_file;

                    const techText = logs.filter(Boolean).join('\n').trim();
                    if (detailsEl && logEl) {
                        logEl.textContent = techText;
                        detailsEl.classList.toggle('hidden', !techText);
                    }

                    document.getElementById('cb-reminder-banner')?.classList.add('hidden');
                    document.getElementById('cb-snooze-actions')?.classList.add('hidden');
                    document.getElementById('cb-default-actions')?.classList.add('hidden');
                    document.getElementById('cb-done-actions')?.classList.remove('hidden');
                } catch (e) {
                    setCbProgress(100, 'Backup stopped with an error.');
                    if (box) {
                        box.className = 'rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 p-3.5 text-xs text-rose-800 dark:text-rose-200 space-y-2';
                        box.classList.remove('hidden');
                    }
                    if (iconEl) iconEl.className = 'fa-solid fa-triangle-exclamation text-rose-600 dark:text-rose-400 text-base';
                    if (statusEl) statusEl.textContent = 'Backup Failed';
                    if (msgEl) msgEl.textContent = e.message || 'Unable to complete Google Drive backup.';
                    if (detailsEl && logEl) {
                        logEl.textContent = e.details || '';
                        detailsEl.classList.toggle('hidden', !e.details);
                    }
                } finally {
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i><span>Backup to Google Drive Now</span>';
                    }
                }
            };

            function checkBackupReminder() {
                if (!cbState || !cbState.reminder_enabled) return;
                const today = getLocalDateStr();
                if (cbState.last_backup_date === today) return;
                if (localStorage.getItem('sf_cb_dismissed_date') === today) return;

                const snoozeUntil = parseInt(localStorage.getItem('sf_cb_snooze_until') || '0', 10);
                if (snoozeUntil > Date.now()) return;

                const reminderTime = cbState.reminder_time || '12:00';
                if (getLocalTimeStr() >= reminderTime) {
                    const modal = document.getElementById('cloud-backup-modal');
                    if (modal && modal.classList.contains('hidden')) {
                        openCloudBackupModal(true);
                    }
                }
            }

            document.addEventListener('DOMContentLoaded', checkBackupReminder);
            setInterval(checkBackupReminder, 5000);
        })();
    </script>
    <?php endif; ?>

    <dialog id="myHistoryModal" class="m-auto w-[calc(100%-1.5rem)] max-w-3xl rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111c36] text-slate-900 dark:text-slate-100 shadow-2xl p-0 backdrop:bg-slate-950/70">
        <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold">My Personal History</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400" id="myHistSub">Loading your records &amp; activity...</p>
            </div>
            <button type="button" onclick="document.getElementById('myHistoryModal').close()" class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="myHistBody" class="p-4 sm:p-5 max-h-[70vh] overflow-y-auto space-y-4 text-xs"></div>
    </dialog>
    <script>
    async function openMyPersonalHistory() {
        const dlg = document.getElementById('myHistoryModal');
        const sub = document.getElementById('myHistSub');
        const body = document.getElementById('myHistBody');
        if (!dlg || !body) return;
        sub.textContent = 'Loading your records and activity...';
        body.innerHTML = '<div class="py-8 text-center text-slate-400">Loading...</div>';
        dlg.showModal();
        try {
            const res = await fetch('api/faculty_history.php');
            const data = await res.json();
            if (data.status !== 'success') {
                body.innerHTML = '<div class="p-4 text-rose-500">' + (data.message || 'Failed to load history.') + '</div>';
                return;
            }
            const u = data.user || {};
            sub.textContent = (u.full_name || '') + ' • ' + (u.academic_rank || u.role || 'Faculty') + ' • ' + (u.department || 'CICT');
            const certs = data.certificates || [];
            const acts = data.activities || [];
            const esc = s => String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

            let html = '<div><h4 class="font-bold text-slate-800 dark:text-slate-200 mb-2">My Uploaded Records (' + certs.length + ')</h4>';
            if (!certs.length) {
                html += '<p class="text-slate-400 italic">No records uploaded yet.</p>';
            } else {
                html += '<div class="space-y-1.5">' + certs.map(c =>
                    '<div class="p-2.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60 flex items-center justify-between gap-2">' +
                    '<div class="min-w-0"><div class="font-semibold truncate">' + esc(c.title) + '</div><div class="text-[11px] text-slate-500">' + esc(c.category) + ' • ' + esc(c.issuer) + '</div></div>' +
                    '<div class="text-[11px] text-slate-500 shrink-0">' + esc(c.date_issued || c.created_at) + '</div></div>'
                ).join('') + '</div>';
            }
            html += '</div><div><h4 class="font-bold text-slate-800 dark:text-slate-200 mb-2">My Activity Timeline (' + acts.length + ')</h4>';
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
    <script>
    function applyFilterPanelState(bodyId, iconId, labelId, collapsed) {
        const body = document.getElementById(bodyId);
        const icon = document.getElementById(iconId);
        const label = document.getElementById(labelId);
        if (!body) return;
        body.classList.toggle('hidden', collapsed);
        if (icon) icon.className = collapsed ? 'fa-solid fa-chevron-down text-[10px]' : 'fa-solid fa-chevron-up text-[10px]';
        if (label) label.textContent = collapsed ? 'Show' : 'Hide';
    }
    function toggleFilterPanel(bodyId, iconId, storageKey, labelId) {
        const body = document.getElementById(bodyId);
        if (!body) return;
        const nextCollapsed = !body.classList.contains('hidden');
        applyFilterPanelState(bodyId, iconId, labelId, nextCollapsed);
        try { localStorage.setItem(storageKey, nextCollapsed ? '1' : '0'); } catch (e) {}
    }
    document.addEventListener('DOMContentLoaded', function () {
        try {
            if (localStorage.getItem('sf_vault_filter_collapsed') === '1') {
                applyFilterPanelState('vaultFilterBody', 'vaultFilterToggleIcon', 'vaultFilterToggleLabel', true);
            }
            if (localStorage.getItem('sf_export_filter_collapsed') === '1') {
                applyFilterPanelState('exportFilterBody', 'exportFilterToggleIcon', 'exportFilterToggleLabel', true);
            }
            if (localStorage.getItem('sf_dash_overview_collapsed') === '1') {
                applyFilterPanelState('dashOverviewBody', 'dashOverviewIcon', 'dashOverviewLabel', true);
            }
        } catch (e) {}
    });
    </script>
</body>
</html>
