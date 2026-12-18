<?php
/**
 * DocumentController
 * Just-in-Time Cryptographic Decryption & Secure File Streaming
 * Controller Layer
 */

require_once __DIR__ . '/BaseController.php';

class DocumentController extends BaseController {
    public function view(): void {
        AuthService::requireLogin();

        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $currentUser = AuthService::user();
        $isDean = AuthService::isDean();

        $result = CertificateService::retrieveDocument($id, $currentUser['id'], $isDean);
        if (!$result['success']) {
            if (!headers_sent()) {
                http_response_code($result['code']);
                header('Content-Type: text/html; charset=UTF-8');
            }
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Error | SecureFaculty</title></head><body style="font-family:sans-serif;padding:2rem;background:#081225;color:#e2e8f0;"><div style="max-width:32rem;margin:auto;background:#111c36;padding:2rem;border-radius:0.75rem;border:1px solid #1e293b;"><h2 style="color:#f43f5e;">Access Error</h2><p>' . htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8') . '</p><p><a href="vault.php" style="color:#38bdf8;">Return to Vault</a></p></div></body></html>';
            exit;
        }

        $cert = $result['cert'];
        $decryptedBytes = $result['bytes'];

        $isDownload = isset($_GET['download']) && $_GET['download'] == '1';
        $requestedFormat = strtolower(trim((string)($_GET['format'] ?? '')));
        $needsDeanApproval = $isDean && (int)($cert['faculty_id'] ?? $cert['user_id'] ?? 0) !== (int)$currentUser['id'] && !DownloadRequestDAO::isApproved($id, (int)$currentUser['id']);

        if ($isDownload && $needsDeanApproval) {
            if (!headers_sent()) {
                http_response_code(403);
                header('Content-Type: text/html; charset=UTF-8');
            }
            AuditLogger::log('DOWNLOAD_PERMISSION_REQUIRED', "Blocked unapproved Dean download for certificate #{$id}: '{$cert['title']}'");
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Permission Required | SecureFaculty</title></head><body style="font-family:sans-serif;padding:2rem;background:#081225;color:#e2e8f0;"><div style="max-width:32rem;margin:auto;background:#111c36;padding:2rem;border-radius:0.75rem;border:1px solid #1e293b;"><h2 style="color:#f59e0b;">Faculty Permission Required</h2><p>You need approval from the faculty owner before downloading this file. Please open the record in Vault and click <strong>Request Download</strong>.</p><p><a href="vault.php" style="color:#38bdf8;">Return to Vault</a></p></div></body></html>';
            exit;
        }

        $delivery = $this->resolveDeliveryPayload($cert, $decryptedBytes, $isDownload, $requestedFormat);
        if (!$delivery['success']) {
            if (!headers_sent()) {
                http_response_code($delivery['code']);
                header('Content-Type: text/html; charset=UTF-8');
            }
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Error | SecureFaculty</title></head><body style="font-family:sans-serif;padding:2rem;background:#081225;color:#e2e8f0;"><div style="max-width:32rem;margin:auto;background:#111c36;padding:2rem;border-radius:0.75rem;border:1px solid #1e293b;"><h2 style="color:#f43f5e;">Unsupported Format</h2><p>' . htmlspecialchars($delivery['message'], ENT_QUOTES, 'UTF-8') . '</p><p><a href="vault.php" style="color:#38bdf8;">Return to Vault</a></p></div></body></html>';
            exit;
        }

        $action = $isDownload ? 'DOWNLOAD_DOCUMENT' : 'VIEW_DOCUMENT';
        AuditLogger::log($action, "Just-in-Time Decryption ({$delivery['format_label']}) executed for certificate #{$id}: '{$cert['title']}'", (int)($cert['faculty_id'] ?? $id));

        // View-Only Protected Mode for unapproved Dean previews (never expose raw PDF/DOCX bytes)
        if ($needsDeanApproval && !$isDownload) {
            $this->renderViewOnlyProtectedPreview($delivery['bytes'], $cert['title'] ?? 'Document');
            exit;
        }

        // Clean any active output buffers to guarantee binary stream integrity
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . $delivery['mime_type']);
        header('Content-Length: ' . strlen($delivery['bytes']));
        header("Content-Disposition: {$delivery['disposition']}; filename=\"{$delivery['ascii_filename']}\"; filename*=UTF-8''" . rawurlencode($delivery['filename']));
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');

        echo $delivery['bytes'];
        exit;
    }

    /**
     * Resolves the output bytes, MIME type, disposition, and sanitized filename
     * for PDF preview/download or original DOCX download.
     */
    public function resolveDeliveryPayload(array $cert, string $decryptedBytes, bool $isDownload, string $requestedFormat = ''): array {
        $id = (int)($cert['id'] ?? 0);
        $ext = strtolower(ltrim((string)($cert['file_type'] ?? ''), '.'));
        $requestedFormat = strtolower(trim($requestedFormat));

        if ($requestedFormat === 'docx' && $ext !== 'docx') {
            return [
                'success' => false,
                'code'    => 400,
                'message' => 'DOCX download is only available for records originally uploaded as Word (.docx) documents.'
            ];
        }

        if (in_array($requestedFormat, ['xlsx', 'xls'], true) && $ext !== $requestedFormat) {
            return [
                'success' => false,
                'code'    => 400,
                'message' => strtoupper($requestedFormat) . ' download is only available for records originally uploaded as .' . $requestedFormat . ' spreadsheets.'
            ];
        }

        $serveOriginal = ($requestedFormat !== '' && $requestedFormat === $ext && in_array($ext, ['docx', 'xlsx', 'xls'], true));
        $bytes = $decryptedBytes;

        if (!$serveOriginal && $ext !== 'pdf') {
            $pythonBin = $this->getPythonBinary();
            $tempIn = TEMP_DIR . DIRECTORY_SEPARATOR . 'jit_in_' . bin2hex(random_bytes(8)) . '.' . ($ext ?: 'tmp');
            $tempOut = TEMP_DIR . DIRECTORY_SEPARATOR . 'jit_out_' . bin2hex(random_bytes(8)) . '.pdf';

            try {
                file_put_contents($tempIn, $decryptedBytes);
                $cmd = sprintf(
                    '%s %s --convert-to-pdf %s --out %s 2>&1',
                    escapeshellcmd($pythonBin),
                    escapeshellarg(PYTHON_ENGINE_PATH),
                    escapeshellarg($tempIn),
                    escapeshellarg($tempOut)
                );
                shell_exec($cmd);

                if (file_exists($tempOut) && filesize($tempOut) > 0) {
                    $bytes = file_get_contents($tempOut);
                }
            } finally {
                if (file_exists($tempIn)) @unlink($tempIn);
                if (file_exists($tempOut)) @unlink($tempOut);
            }
        }

        $targetExt = $serveOriginal ? $ext : 'pdf';
        $mimeMap = [
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'  => 'application/vnd.ms-excel',
            'pdf'  => 'application/pdf',
        ];
        $mimeType = $mimeMap[$targetExt] ?? 'application/pdf';
        $disposition = ($isDownload || $serveOriginal) ? 'attachment' : 'inline';

        $rawFilename = basename(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $cert['original_filename'] ?? 'document'));
        $safeBase = pathinfo($rawFilename, PATHINFO_FILENAME);
        $safeFilename = preg_replace('/[\x00-\x1F\x7F"\';\\\]/', '_', $safeBase) . '.' . $targetExt;
        $safeFilename = trim($safeFilename, " .");
        if ($safeFilename === '' || $safeFilename === '.' . $targetExt) {
            $safeFilename = "certificate_{$id}.{$targetExt}";
        }
        $asciiFilename = preg_replace('/[^\x20-\x7E]/', '_', $safeFilename);
        if ($asciiFilename === '' || $asciiFilename === '.' . $targetExt) {
            $asciiFilename = "certificate_{$id}.{$targetExt}";
        }

        return [
            'success'        => true,
            'bytes'          => $bytes,
            'mime_type'      => $mimeType,
            'filename'       => $safeFilename,
            'ascii_filename' => $asciiFilename,
            'disposition'    => $disposition,
            'format_label'   => $serveOriginal ? strtoupper($ext) : 'PDF',
        ];
    }

    private function renderViewOnlyProtectedPreview(string $pdfBytes, string $title): void {
        $pythonBin = $this->getPythonBinary();
        $token = bin2hex(random_bytes(8));
        $tmpDir = TEMP_DIR . DIRECTORY_SEPARATOR . 'pv_' . $token;
        @mkdir($tmpDir, 0755, true);
        $tmpPdf = $tmpDir . DIRECTORY_SEPARATOR . 'source.pdf';
        file_put_contents($tmpPdf, $pdfBytes);

        $cmd = sprintf(
            '%s %s --render-preview %s --out %s 2>&1',
            escapeshellcmd($pythonBin),
            escapeshellarg(PYTHON_ENGINE_PATH),
            escapeshellarg($tmpPdf),
            escapeshellarg($tmpDir)
        );
        $out = shell_exec($cmd);
        $res = json_decode((string)$out, true);

        $imagesHtml = '';
        if (!empty($res['status']) && $res['status'] === 'success' && !empty($res['pages'])) {
            foreach ($res['pages'] as $pg) {
                $pgPath = $tmpDir . DIRECTORY_SEPARATOR . basename((string)$pg);
                if (is_file($pgPath)) {
                    $b64 = base64_encode((string)file_get_contents($pgPath));
                    $imagesHtml .= '<div class="page-wrap"><img src="data:image/png;base64,' . $b64 . '" draggable="false" alt="Protected Preview"></div>';
                    @unlink($pgPath);
                }
            }
        }
        @unlink($tmpPdf);
        @rmdir($tmpDir);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . ' (View Only)</title>'
            . '<style>html,body{margin:0;padding:0;background:#0f172a;color:#e2e8f0;font-family:system-ui,sans-serif;-webkit-user-select:none;user-select:none;}'
            . '.bar{position:sticky;top:0;z-index:10;background:#1e293b;border-bottom:1px solid #334155;padding:8px 14px;font-size:12px;display:flex;align-items:center;justify-content:center;gap:8px;color:#fcd34d;font-weight:600;}'
            . '.pages{padding:16px;display:flex;flex-direction:column;align-items:center;gap:14px;}'
            . '.page-wrap{max-width:860px;width:100%;background:#fff;box-shadow:0 10px 25px rgba(0,0,0,.45);border-radius:6px;overflow:hidden;}'
            . 'img{display:block;width:100%;height:auto;pointer-events:none;-webkit-user-drag:none;}'
            . '@media print{body{display:none !important;}}'
            . '</style></head><body oncontextmenu="return false;">'
            . '<div class="bar">View-Only Protected Preview &mdash; Faculty approval is required to download or print.</div>'
            . '<div class="pages">' . ($imagesHtml ?: '<p style="padding:2rem;color:#f87171;">Unable to render protected preview.</p>') . '</div>'
            . '<script>document.addEventListener("keydown",function(e){if((e.ctrlKey||e.metaKey)&&["s","p","S","P"].includes(e.key)){e.preventDefault();}});</script>'
            . '</body></html>';
    }
}
