<?php
// includes/upload.php — EZS Bookkeeping Services

require_once __DIR__ . '/auth.php';

/**
 * Handle a file upload, validate it, and save the record to DB.
 */
function handleUpload(array $file, int $uploadedBy, ?int $requestId = null,
                      string $category = 'client_document'): array {

    // ── 1. Check PHP upload errors ────────────────────────────
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file upload request.'];
    }
    switch ($file['error']) {
        case UPLOAD_ERR_OK:        break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE: return ['success' => false, 'message' => 'File exceeds the allowed size limit.'];
        case UPLOAD_ERR_NO_FILE:   return ['success' => false, 'message' => 'No file was selected for upload.'];
        case UPLOAD_ERR_PARTIAL:   return ['success' => false, 'message' => 'File was only partially uploaded. Please try again.'];
        default:                   return ['success' => false, 'message' => 'Upload error (code ' . $file['error'] . '). Please try again.'];
    }

    // ── 2. File size check ────────────────────────────────────
    if ($file['size'] === 0) {
        return ['success' => false, 'message' => 'The uploaded file is empty.'];
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File size exceeds the 10 MB limit.'];
    }

    // ── 3. Extension check ────────────────────────────────────
    $originalName = basename($file['name']);
    $ext          = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_TYPES, true)) {
        return ['success' => false,
                'message' => 'File type ".' . htmlspecialchars($ext) . '" is not allowed. '
                           . 'Allowed types: ' . implode(', ', ALLOWED_TYPES)];
    }

    // ── 4. MIME type check (relaxed for XAMPP compatibility) ──
    // XAMPP's finfo sometimes returns unexpected MIME for Office files,
    // so we do a broad group check instead of an exact match.
    $mimeType    = 'application/octet-stream';
    $detectedMime = '';

    if (function_exists('finfo_open')) {
        $finfo        = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($file['tmp_name']);
    }

    // Allowed MIME groups per extension
    $mimeGroups = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                   'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                   'application/zip', 'application/octet-stream'],
        'csv'  => ['text/csv', 'text/plain', 'application/vnd.ms-excel', 'application/csv', 'application/octet-stream'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
    ];

    if ($detectedMime) {
        $allowed = $mimeGroups[$ext] ?? [];
        if (!empty($allowed) && !in_array($detectedMime, $allowed, true)) {
            return ['success' => false,
                    'message' => 'File content does not match its extension. Please upload a valid ' . strtoupper($ext) . ' file.'];
        }
        $mimeType = $detectedMime;
    }

    // ── Simple CSV Error Detection ────────────────────────────
    $performValidation = false;
    if ($ext === 'csv' && $requestId) {
        $reqData = db_query(
            "SELECT s.system_key AS service_key
             FROM service_requests sr
             LEFT JOIN services s ON s.id = sr.service_id
             WHERE sr.id = ?",
            'i', [$requestId], true
        );
        $st = $reqData ? ($reqData['service_key'] ?? '') : '';
        if ($st === 'financial_statement') {
            $performValidation = true;
        }
    }

    if ($performValidation) {
        $handle = @fopen($file['tmp_name'], 'r');
        if ($handle !== false) {
            $rowNum = 1;
            $hasErrors = false;
            $errorMsg = 'Error in CSV file: ';
            
            $debitCol = -1;
            $creditCol = -1;
            $totalDebit = 0.0;
            $totalCredit = 0.0;
            
            while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                // Skip empty lines
                if (empty($data) || (count($data) === 1 && trim($data[0]) === '')) {
                    $rowNum++;
                    continue;
                }
                
                // Detect Debit and Credit columns from the first row
                if ($rowNum === 1) {
                    foreach ($data as $colIndex => $header) {
                        $h = strtolower(trim($header));
                        if ($h === 'debit' || $h === 'dr' || strpos($h, 'debit') !== false) $debitCol = $colIndex;
                        if ($h === 'credit' || $h === 'cr' || strpos($h, 'credit') !== false) $creditCol = $colIndex;
                    }
                }
                
                // Simple check: flag missing data (empty cells)
                foreach ($data as $colIndex => $cell) {
                    if (trim($cell) === '') {
                        $colNum = $colIndex + 1;
                        $errorMsg .= "Missing data at Row $rowNum, Column $colNum. ";
                        $hasErrors = true;
                        break 2; // Stop at first missing data error
                    }
                }
                
                // Accumulate Debit and Credit totals (excluding the header row)
                if ($rowNum > 1) {
                    if ($debitCol !== -1 && isset($data[$debitCol])) {
                        $val = str_replace([',', ' '], '', $data[$debitCol]);
                        $totalDebit += (float)$val;
                    }
                    if ($creditCol !== -1 && isset($data[$creditCol])) {
                        $val = str_replace([',', ' '], '', $data[$creditCol]);
                        $totalCredit += (float)$val;
                    }
                }
                
                $rowNum++;
            }
            fclose($handle);
            
            // Check for unbalanced bookkeeping
            if (!$hasErrors && $debitCol !== -1 && $creditCol !== -1) {
                if (abs($totalDebit - $totalCredit) > 0.01) {
                    $hasErrors = true;
                    $errorMsg .= "Unbalanced bookkeeping detected! Total Debit (" . number_format($totalDebit, 2) . ") does not equal Total Credit (" . number_format($totalCredit, 2) . ").";
                }
            }
            
            if ($hasErrors) {
                return ['success' => false, 'message' => trim($errorMsg)];
            }
        }
    }

    // ── 5. Ensure upload directory exists ─────────────────────
    $destDir = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR;

    if (!is_dir($destDir)) {
        if (!mkdir($destDir, 0755, true)) {
            return ['success' => false,
                    'message' => 'Upload directory could not be created. Check folder permissions on: ' . $destDir];
        }
    }

    if (!is_writable($destDir)) {
        return ['success' => false,
                'message' => 'Upload directory is not writable. Please check folder permissions.'];
    }

    // ── 6. Move file to destination ───────────────────────────
    $storedName = 'ezs_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $destPath   = $destDir . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['success' => false,
                'message' => 'Failed to save the file. Please try again or contact support.'];
    }

    // ── 7. Save record to database ────────────────────────────
    // uploaded_by is INT UNSIGNED FK → users(id), store the user ID directly
    $filePath = 'uploads/documents/' . $storedName;

    $fileId = db_execute(
        "INSERT INTO files
            (request_id, uploaded_by, original_name, stored_name, file_path, file_size, category)
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        'iisssis',
        [$requestId, $uploadedBy, $originalName, $storedName, $filePath, $file['size'], $category],
        true
    );

    // If DB insert fails, roll back the file
    if (!$fileId) {
        if (file_exists($destPath)) unlink($destPath);
        return ['success' => false, 'message' => 'File saved but database record failed. Please try again.'];
    }

    // auditLog takes 4 args (userId, action, target, targetId) — no 5th details param
    auditLog($uploadedBy, 'file_upload', 'files', $fileId);

    return [
        'success'  => true,
        'message'  => 'File "' . htmlspecialchars($originalName) . '" uploaded successfully.',
        'file_id'  => $fileId,
        'filename' => $originalName,
    ];
}

/**
 * Safely delete a file record and its disk copy.
 */
function deleteFile(int $fileId, int $requestingUserId): array {
    $file = db_query("SELECT * FROM files WHERE id = ?", 'i', [$fileId], true);
    if (!$file) {
        return ['success' => false, 'message' => 'File not found.'];
    }

    // Permission check — uploaded_by is INT (user ID)
    $reqUser = db_query("SELECT name, role FROM users WHERE id = ?", 'i', [$requestingUserId], true);
    if (!$reqUser) {
        return ['success' => false, 'message' => 'Permission denied.'];
    }
    if ($reqUser['role'] !== 'admin' && (int)$file['uploaded_by'] !== $requestingUserId) {
        return ['success' => false, 'message' => 'You do not have permission to delete this file.'];
    }

    // Delete from disk
    $diskPath = rtrim(str_replace('/', DIRECTORY_SEPARATOR,
                  __DIR__ . '/../uploads/documents/' . $file['stored_name']), DIRECTORY_SEPARATOR);
    if (file_exists($diskPath)) {
        unlink($diskPath);
    }

    db_execute("DELETE FROM files WHERE id = ?", 'i', [$fileId]);
    auditLog($requestingUserId, 'file_delete', 'files', $fileId, "File: " . $file['original_name']);

    return ['success' => true, 'message' => 'File deleted successfully.'];
}

/**
 * Format bytes for display.
 */
function formatBytes(int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}

/**
 * Return icon class for a file extension.
 */
function fileIcon(string $ext): string {
    return match(strtolower($ext)) {
        'pdf'        => 'bi-file-earmark-pdf text-danger',
        'doc','docx' => 'bi-file-earmark-word text-primary',
        'xls','xlsx','csv' => 'bi-file-earmark-excel text-success',
        'jpg','jpeg','png' => 'bi-file-earmark-image text-info',
        default      => 'bi-file-earmark text-muted',
    };
}