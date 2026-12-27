<?php
/** Customer inquiries and staff replies. */

function create_inquiry(int $customerId, string $subject, string $message): array
{
    $errors = [];
    if (strlen($subject) < 4)  $errors['subject'] = 'Give a short subject.';
    if (strlen($message) < 10) $errors['message'] = 'Tell us a little more.';
    if ($errors) {
        return [null, $errors];
    }
    q('INSERT INTO inquiries (customer_id, subject, message) VALUES (?,?,?)',
        [$customerId, mb_substr($subject, 0, 160), $message]);
    $id = (int)db()->lastInsertId();
    notify_staff('New inquiry: ' . mb_substr($subject, 0, 60), '/staff/inquiry.php?id=' . $id);
    return [$id, []];
}

function get_inquiry(int $id, ?int $customerId = null): ?array
{
    $sql    = 'SELECT i.*, u.name AS customer_name, u.email AS customer_email
                 FROM inquiries i JOIN users u ON u.id = i.customer_id WHERE i.id = ?';
    $params = [$id];
    if ($customerId !== null) {
        $sql     .= ' AND i.customer_id = ?';
        $params[] = $customerId;
    }
    return fetch_one($sql, $params);
}

function inquiry_replies(int $inquiryId): array
{
    return fetch_all(
        'SELECT r.*, u.name AS author_name, ro.name AS author_role
           FROM inquiry_replies r JOIN users u ON u.id = r.user_id JOIN roles ro ON ro.id = u.role_id
          WHERE r.inquiry_id = ? ORDER BY r.created_at, r.id',
        [$inquiryId]
    );
}

function customer_inquiries(int $customerId): array
{
    return fetch_all('SELECT * FROM inquiries WHERE customer_id = ? ORDER BY created_at DESC', [$customerId]);
}

function all_inquiries(?string $status = null): array
{
    if ($status && in_array($status, ['open', 'answered', 'closed'], true)) {
        return fetch_all(
            'SELECT i.*, u.name AS customer_name FROM inquiries i JOIN users u ON u.id = i.customer_id
              WHERE i.status = ? ORDER BY i.created_at DESC', [$status]);
    }
    return fetch_all(
        'SELECT i.*, u.name AS customer_name FROM inquiries i JOIN users u ON u.id = i.customer_id
          ORDER BY i.created_at DESC LIMIT 200');
}

function add_reply(int $inquiryId, int $userId, string $message, bool $fromStaff): bool
{
    if (strlen(trim($message)) < 2) {
        return false;
    }
    q('INSERT INTO inquiry_replies (inquiry_id, user_id, message) VALUES (?,?,?)',
        [$inquiryId, $userId, trim($message)]);
    q('UPDATE inquiries SET status = ? WHERE id = ?', [$fromStaff ? 'answered' : 'open', $inquiryId]);

    $inquiry = get_inquiry($inquiryId);
    if ($fromStaff && $inquiry) {
        notify((int)$inquiry['customer_id'], 'Staff replied to your inquiry: ' . mb_substr($inquiry['subject'], 0, 60),
            '/account/inquiry.php?id=' . $inquiryId);
    } elseif ($inquiry) {
        notify_staff('Customer replied on inquiry #' . $inquiryId, '/staff/inquiry.php?id=' . $inquiryId);
    }
    return true;
}
