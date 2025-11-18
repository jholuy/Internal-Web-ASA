<?php
declare(strict_types=1);

use DateTime;
use DateTimeZone;
use PDO;

function ensureBirthdayThreadsTable(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS birthday_threads (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            birthday_user_id INT UNSIGNED NOT NULL,
            thread_date DATE NOT NULL,
            messages_json LONGTEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_birthday_thread (birthday_user_id, thread_date),
            KEY idx_thread_date (thread_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function purgeStaleBirthdayThreads(PDO $pdo): void
{
    $pdo->exec('DELETE FROM birthday_threads WHERE thread_date < CURDATE()');
}

function loadBirthdayThread(PDO $pdo, int $birthdayUserId, string $threadDate): array
{
    ensureBirthdayThreadsTable($pdo);
    purgeStaleBirthdayThreads($pdo);

    $stmt = $pdo->prepare('SELECT id, messages_json FROM birthday_threads WHERE birthday_user_id = ? AND thread_date = ? LIMIT 1');
    $stmt->execute([$birthdayUserId, $threadDate]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return [
            'id' => null,
            'birthday_user_id' => $birthdayUserId,
            'thread_date' => $threadDate,
            'messages' => []
        ];
    }

    $messages = [];
    if (!empty($row['messages_json'])) {
        $decoded = json_decode($row['messages_json'], true);
        if (is_array($decoded)) {
            $messages = $decoded;
        }
    }

    return [
        'id' => (int)$row['id'],
        'birthday_user_id' => $birthdayUserId,
        'thread_date' => $threadDate,
        'messages' => normalizeBirthdayMessages($messages)
    ];
}

function saveBirthdayThread(PDO $pdo, int $birthdayUserId, string $threadDate, array $messages): void
{
    ensureBirthdayThreadsTable($pdo);
    $stmt = $pdo->prepare(
        'INSERT INTO birthday_threads (birthday_user_id, thread_date, messages_json) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE messages_json = VALUES(messages_json), updated_at = CURRENT_TIMESTAMP'
    );
    $stmt->execute([
        $birthdayUserId,
        $threadDate,
        json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    ]);
}

function normalizeBirthdayMessages(array $messages): array
{
    return array_values(array_filter(array_map(static function ($item) {
        if (!is_array($item)) {
            return null;
        }

        $id = isset($item['id']) ? (string)$item['id'] : bin2hex(random_bytes(8));
        return [
            'id' => $id,
            'parent_id' => isset($item['parent_id']) && $item['parent_id'] !== '' ? (string)$item['parent_id'] : null,
            'sender_id' => isset($item['sender_id']) ? (int)$item['sender_id'] : 0,
            'sender_name' => isset($item['sender_name']) ? (string)$item['sender_name'] : 'Pengguna',
            'sender_username' => isset($item['sender_username']) ? (string)$item['sender_username'] : null,
            'sender_avatar' => isset($item['sender_avatar']) ? (string)$item['sender_avatar'] : null,
            'message' => isset($item['message']) ? (string)$item['message'] : '',
            'created_at' => isset($item['created_at']) ? (string)$item['created_at'] : date('Y-m-d H:i:s')
        ];
    }, $messages)));
}

function buildBirthdayThreadTree(array $messages): array
{
    $normalized = normalizeBirthdayMessages($messages);
    $byId = [];

    foreach ($normalized as $msg) {
        $msg['replies'] = [];
        $byId[$msg['id']] = $msg;
    }

    $roots = [];
    foreach ($byId as $id => &$message) {
        $parentId = $message['parent_id'];
        if ($parentId && isset($byId[$parentId])) {
            $byId[$parentId]['replies'][] = &$message;
        } else {
            $roots[] = &$message;
        }
    }
    unset($message);

    $sortFn = static function (&$list) use (&$sortFn) {
        usort($list, static function ($a, $b) {
            return strcmp($a['created_at'], $b['created_at']);
        });
        foreach ($list as &$item) {
            if (!empty($item['replies'])) {
                $sortFn($item['replies']);
            }
        }
        unset($item);
    };

    $sortFn($roots);

    return array_map(static function ($item) {
        $item['replies'] = array_map(static function ($reply) {
            return $reply;
        }, $item['replies']);
        return $item;
    }, $roots);
}

function appendBirthdayMessage(array $messages, array $newMessage): array
{
    $messages[] = [
        'id' => $newMessage['id'],
        'parent_id' => $newMessage['parent_id'],
        'sender_id' => $newMessage['sender_id'],
        'sender_name' => $newMessage['sender_name'],
        'sender_username' => $newMessage['sender_username'],
        'sender_avatar' => $newMessage['sender_avatar'],
        'message' => $newMessage['message'],
        'created_at' => $newMessage['created_at']
    ];
    return $messages;
}

function formatBirthdayMessage(array $message): array
{
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $message['created_at']);
    $human = $dt ? $dt->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d M Y H:i') : $message['created_at'];

    return [
        'id' => (string)$message['id'],
        'parent_id' => $message['parent_id'] ? (string)$message['parent_id'] : null,
        'message' => $message['message'],
        'created_at' => $message['created_at'],
        'created_at_label' => $human,
        'sender' => [
            'id' => (int)$message['sender_id'],
            'name' => $message['sender_name'],
            'username' => $message['sender_username'],
            'avatar_url' => $message['sender_avatar']
        ]
    ];
}