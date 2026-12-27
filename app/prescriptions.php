<?php
/** Prescription upload, private storage and staff review. */

function prescription_dir(): string
{
    $dir = config('storage') . '/prescriptions';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    return $dir;
}

/**
 * Check an upload without saving it, so a bad file is caught before an order is made.
 * @return array{0:string,1:string} the real MIME type and an error message
 */
function prescription_upload_problem(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['', 'No file was received.'];
    }
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['', 'Choose a prescription file to upload.'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['', 'That file is too large. The limit is 5 MB.'];
        default:
            return ['', 'The upload failed. Please try again.'];
    }

    if ($file['size'] > (int)config('uploads.max_bytes')) {
        return ['', 'That file is ' . round($file['size'] / 1048576, 1) . ' MB. The limit is 5 MB.'];
    }
    if ($file['size'] === 0) {
        return ['', 'That file is empty.'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['', 'The upload could not be verified.'];
    }

    // Trust the file's real contents, not its name or the type the browser claims.
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = (string)$finfo->file($file['tmp_name']);
    if (!isset(config('uploads.mime_types')[$mimeType])) {
        return ['', 'Only JPG, PNG or PDF files are accepted.'];
    }
    return [$mimeType, ''];
}

/**
 * Save a checked upload under a new random name, outside public/.
 * @return array{0:?int,1:string} prescription id and an error message
 */
function store_prescription(array $file, int $orderId, int $customerId): array
{
    [$mimeType, $problem] = prescription_upload_problem($file);
    if ($problem !== '') {
        return [null, $problem];
    }

    $extension  = config('uploads.mime_types')[$mimeType];
    $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
    $target     = prescription_dir() . '/' . $storedName;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return [null, 'The file could not be saved. Please try again.'];
    }
    @chmod($target, 0640);

    q('INSERT INTO prescriptions (order_id, customer_id, file_name, original_name, mime_type, file_size)
       VALUES (?,?,?,?,?,?)',
        [$orderId, $customerId, $storedName,
         mb_substr(basename((string)$file['name']), 0, 200), $mimeType, (int)$file['size']]);

    $id = (int)db()->lastInsertId();
    notify_staff('A prescription was uploaded for order #' . $orderId . '.', '/staff/prescriptions.php');
    return [$id, ''];
}

function get_prescription(int $id): ?array
{
    return fetch_one(
        'SELECT p.*, o.status AS order_status, u.name AS customer_name
           FROM prescriptions p
           JOIN orders o ON o.id = p.order_id
           JOIN users  u ON u.id = p.customer_id
          WHERE p.id = ?',
        [$id]
    );
}

function order_prescriptions(int $orderId): array
{
    return fetch_all('SELECT * FROM prescriptions WHERE order_id = ? ORDER BY created_at DESC', [$orderId]);
}

function customer_prescriptions(int $customerId): array
{
    return fetch_all(
        'SELECT p.*, o.status AS order_status FROM prescriptions p JOIN orders o ON o.id = p.order_id
          WHERE p.customer_id = ? ORDER BY p.created_at DESC',
        [$customerId]
    );
}

function pending_prescriptions(): array
{
    return fetch_all(
        "SELECT p.*, o.total, o.status AS order_status, u.name AS customer_name
           FROM prescriptions p JOIN orders o ON o.id = p.order_id JOIN users u ON u.id = p.customer_id
          WHERE p.status = 'pending' ORDER BY p.created_at"
    );
}

/** Only the owner, staff and admin may open the file. */
function may_open_prescription(array $prescription, ?array $user): bool
{
    if (!$user) {
        return false;
    }
    if ((int)$prescription['customer_id'] === (int)$user['id']) {
        return true;
    }
    return has_permission('verify_prescriptions');
}

function review_prescription(int $prescriptionId, bool $approved, int $staffId, string $note): bool
{
    $prescription = get_prescription($prescriptionId);
    if (!$prescription || $prescription['status'] !== 'pending') {
        return false;
    }
    q('UPDATE prescriptions SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW()
        WHERE id = ? AND status = \'pending\'',
        [$approved ? 'approved' : 'rejected', $note ?: null, $staffId, $prescriptionId]);

    $orderId = (int)$prescription['order_id'];
    if ($approved) {
        set_order_status($orderId, 'awaiting_payment', $staffId, 'Prescription approved');
    } else {
        set_order_status($orderId, 'rejected', $staffId, $note ?: 'Prescription rejected');
    }
    return true;
}
