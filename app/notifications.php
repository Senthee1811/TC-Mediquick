<?php
/** In-app notifications. */

function notify(int $userId, string $message, ?string $link = null): void
{
    q('INSERT INTO notifications (user_id, message, link) VALUES (?,?,?)',
        [$userId, mb_substr($message, 0, 300), $link]);
}

/** Tell every member of staff, used for new prescriptions and inquiries. */
function notify_staff(string $message, ?string $link = null): void
{
    $staff = fetch_all(
        "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id
          WHERE r.name IN ('staff','admin') AND u.is_active = 1"
    );
    foreach ($staff as $member) {
        notify((int)$member['id'], $message, $link);
    }
}

function unread_count(int $userId): int
{
    return (int)fetch_value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
}

function recent_notifications(int $userId, int $limit = 30): array
{
    return fetch_all(
        'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ' . (int)$limit,
        [$userId]
    );
}

function mark_notifications_read(int $userId): void
{
    q('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
}
