<?php
/**
 * Shared Legal & Compliance Modals (Terms of Use & RA 10173 Privacy Policy)
 * Included in both login.php and layout_end.php so users can inspect policies before and after sign-in.
 */
?>
<!-- Privacy Policy (RA 10173) Modal -->
<div id="privacy-policy-modal"
     class="fixed inset-0 z-[95] hidden bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4"
     role="dialog" aria-modal="true" aria-labelledby="privacy-policy-title"
     onclick="if (event.target === this) closeLegalModal('privacy')">
    <div class="w-full max-w-2xl max-h-[90dvh] flex flex-col rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111c36] shadow-2xl overflow-hidden text-slate-700 dark:text-slate-300">
        <div class="flex items-center justify-between gap-2 px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-[#0c1830] flex-shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-950/70 text-blue-600 dark:text-blue-400 flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-shield-halved text-sm"></i>
                </div>
                <div class="min-w-0">
                    <h3 id="privacy-policy-title" class="text-sm font-bold text-slate-900 dark:text-white break-words">Data Privacy Notice (RA 10173)</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 break-words">ISUFST CICI &bull; SecureFaculty Records Management</p>
                </div>
            </div>
            <button type="button" onclick="closeLegalModal('privacy')"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-800 transition cursor-pointer flex-shrink-0"
                    aria-label="Close Privacy Policy">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="p-4 sm:p-6 overflow-y-auto space-y-3 text-xs leading-relaxed flex-1 min-h-0 break-words">
            <p class="text-slate-600 dark:text-slate-300">
                Under <strong>RA 10173 (Data Privacy Act of 2012)</strong>, ISUFST &ndash; College of Informatics and Computing Innovations (CICI) protects your personal data and faculty records in <strong>SecureFaculty</strong>.
            </p>
            <ul class="list-disc pl-5 space-y-1.5">
                <li><strong>Data Collected:</strong> Account info (name, username, email, rank, ID), uploaded records &amp; metadata, and audit logs.</li>
                <li><strong>Purpose:</strong> Academic archiving, faculty portfolios, AACCUP accreditation reports, and security auditing.</li>
                <li><strong>Security:</strong> AES-256 encryption at rest, Bcrypt passwords, 100% local Tesseract OCR, and 10-minute auto-logout.</li>
                <li><strong>Access &amp; Consent:</strong> Only the owner and authorized Dean/Admin may view records; Dean downloads require faculty approval.</li>
                <li><strong>Your Rights:</strong> You may view, correct, or delete your records anytime under RA 10173.</li>
            </ul>
        </div>

        <div class="px-4 sm:px-6 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-[#0c1830] flex flex-wrap justify-end gap-2 flex-shrink-0">
            <button type="button" onclick="closeLegalModal('privacy')"
                    class="px-4 py-1.5 rounded-lg bg-[#0d2342] dark:bg-blue-600 hover:bg-[#14335e] dark:hover:bg-blue-500 text-white text-xs font-bold transition cursor-pointer">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Terms of Use Modal -->
<div id="terms-of-use-modal"
     class="fixed inset-0 z-[95] hidden bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4"
     role="dialog" aria-modal="true" aria-labelledby="terms-of-use-title"
     onclick="if (event.target === this) closeLegalModal('terms')">
    <div class="w-full max-w-2xl max-h-[90dvh] flex flex-col rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111c36] shadow-2xl overflow-hidden text-slate-700 dark:text-slate-300">
        <div class="flex items-center justify-between gap-2 px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-[#0c1830] flex-shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-950/70 text-emerald-600 dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-file-contract text-sm"></i>
                </div>
                <div class="min-w-0">
                    <h3 id="terms-of-use-title" class="text-sm font-bold text-slate-900 dark:text-white break-words">Terms of Use &amp; Acceptable Use Agreement</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 break-words">ISUFST CICI &bull; SecureFaculty Institutional Portal</p>
                </div>
            </div>
            <button type="button" onclick="closeLegalModal('terms')"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-800 transition cursor-pointer flex-shrink-0"
                    aria-label="Close Terms of Use">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="p-4 sm:p-6 overflow-y-auto space-y-3 text-xs leading-relaxed flex-1 min-h-0 break-words">
            <p class="text-slate-600 dark:text-slate-300">
                By using <strong>SecureFaculty</strong>, you agree to the following rules:
            </p>
            <ul class="list-disc pl-5 space-y-1.5">
                <li><strong>Authorized Access Only:</strong> For ISUFST CICI faculty, Dean officers, and admins. Do not share accounts or bypass permissions.</li>
                <li><strong>Authentic Records:</strong> Upload only genuine documents and verify OCR-extracted fields before saving.</li>
                <li><strong>Keep It Secure:</strong> Handle downloaded files responsibly and log out on shared devices (auto-logout after 10 minutes idle).</li>
                <li><strong>Audit Logging:</strong> Logins, uploads, views, downloads, deletions, and permission requests are logged under RA 10173.</li>
            </ul>
        </div>

        <div class="px-4 sm:px-6 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-[#0c1830] flex flex-wrap justify-end gap-2 flex-shrink-0">
            <button type="button" onclick="closeLegalModal('terms')"
                    class="px-4 py-1.5 rounded-lg bg-[#0d2342] dark:bg-blue-600 hover:bg-[#14335e] dark:hover:bg-blue-500 text-white text-xs font-bold transition cursor-pointer">
                I Understand
            </button>
        </div>
    </div>
</div>

<script>
    function openLegalModal(type) {
        const id = type === 'privacy' ? 'privacy-policy-modal' : 'terms-of-use-modal';
        const el = document.getElementById(id);
        if (el) el.classList.remove('hidden');
    }

    function closeLegalModal(type) {
        const id = type === 'privacy' ? 'privacy-policy-modal' : 'terms-of-use-modal';
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeLegalModal('privacy');
            closeLegalModal('terms');
        }
    });
</script>
