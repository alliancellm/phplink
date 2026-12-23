<?php

declare(strict_types=1);

const RESERVED_SHORT_CODES = [
    'login',
    'register',
    'logout',
    'dashboard',
    'shorten',
    'delete',
    'api',
    'assets',
    'src',
    'views',
    'index.php',
    'config.php',
    'favicon.ico',
    'robots.txt',
    'sitemap.xml',
];

function generate_short_code(int $length = 8): string
{
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $maxIndex = strlen($chars) - 1;
    $result = '';

    for ($i = 0; $i < $length; $i++) {
        $result .= $chars[random_int(0, $maxIndex)];
    }

    return $result;
}

function get_link_by_code(PDO $pdo, string $shortCode): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM links WHERE short_code = :code LIMIT 1');
    $stmt->execute([':code' => $shortCode]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function create_short_link(PDO $pdo, string $rawUrl, ?string $userId): array
{
    $url = trim($rawUrl);

    if ($url === '') {
        return ['error' => 'URL alanı boş olamaz.'];
    }

    if (strlen($url) > 2048) {
        return ['error' => 'URL en fazla 2048 karakter olabilir.'];
    }

    if (!is_valid_http_url($url)) {
        return ['error' => 'Geçersiz URL. Sadece http:// veya https:// adresleri desteklenir.'];
    }

    $shortCode = '';
    $isUnique = false;

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $candidate = generate_short_code(8);
        if (!in_array(strtolower($candidate), RESERVED_SHORT_CODES, true) && get_link_by_code($pdo, $candidate) === null) {
            $shortCode = $candidate;
            $isUnique = true;
            break;
        }
    }

    if (!$isUnique) {
        return ['error' => 'Benzersiz kısa kod üretilemedi. Lütfen tekrar deneyin.'];
    }

    $id = generate_uuid();
    $stmt = $pdo->prepare(
        'INSERT INTO links (id, original_url, short_code, user_id) VALUES (:id, :url, :code, :user_id)'
    );
    $stmt->execute([
        ':id' => $id,
        ':url' => $url,
        ':code' => $shortCode,
        ':user_id' => $userId,
    ]);

    $created = $pdo->prepare('SELECT * FROM links WHERE id = :id LIMIT 1');
    $created->execute([':id' => $id]);

    return ['success' => true, 'data' => $created->fetch()];
}

function get_user_links(PDO $pdo, string $userId): array
{
    $stmt = $pdo->prepare('SELECT * FROM links WHERE user_id = :user_id ORDER BY created_at DESC');
    $stmt->execute([':user_id' => $userId]);
    return $stmt->fetchAll();
}

function get_user_analytics(PDO $pdo, string $userId, int $limit = 500): array
{
    $stmt = $pdo->prepare('
        SELECT a.*
        FROM analytics a
        INNER JOIN links l ON a.link_id = l.id
        WHERE l.user_id = :user_id
        ORDER BY a.created_at DESC
        LIMIT :limit
    ');
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function record_click(PDO $pdo, string $linkId, array $analytics): void
{
    $pdo->beginTransaction();
    try {
        $inc = $pdo->prepare('UPDATE links SET clicks = clicks + 1 WHERE id = :id');
        $inc->execute([':id' => $linkId]);

        $ins = $pdo->prepare('
            INSERT INTO analytics (
                id, link_id, os, os_version, browser, browser_version,
                device_type, referrer, ip, country, city, isp
            ) VALUES (
                :id, :link_id, :os, :os_version, :browser, :browser_version,
                :device_type, :referrer, :ip, :country, :city, :isp
            )
        ');
        $ins->execute([
            ':id' => generate_uuid(),
            ':link_id' => $linkId,
            ':os' => $analytics['os'] ?? null,
            ':os_version' => $analytics['os_version'] ?? null,
            ':browser' => $analytics['browser'] ?? null,
            ':browser_version' => $analytics['browser_version'] ?? null,
            ':device_type' => $analytics['device_type'] ?? null,
            ':referrer' => $analytics['referrer'] ?? null,
            ':ip' => $analytics['ip'] ?? null,
            ':country' => $analytics['country'] ?? null,
            ':city' => $analytics['city'] ?? null,
            ':isp' => $analytics['isp'] ?? null,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function delete_user_link(PDO $pdo, string $linkId, string $userId): array
{
    if ($linkId === '') {
        return ['error' => 'Geçersiz link kimliği.', 'status' => 400];
    }

    $stmt = $pdo->prepare('SELECT id, user_id FROM links WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $linkId]);
    $link = $stmt->fetch();

    if (!$link) {
        return ['error' => 'Link bulunamadı.', 'status' => 404];
    }

    if ((string) ($link['user_id'] ?? '') !== $userId) {
        return ['error' => 'Bu bağlantıyı silme yetkiniz yok.', 'status' => 403];
    }

    $pdo->beginTransaction();
    try {
        $delAnalytics = $pdo->prepare('DELETE FROM analytics WHERE link_id = :id');
        $delAnalytics->execute([':id' => $linkId]);

        $delLink = $pdo->prepare('DELETE FROM links WHERE id = :id AND user_id = :user_id');
        $delLink->execute([':id' => $linkId, ':user_id' => $userId]);

        $pdo->commit();
        return ['success' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['error' => 'Silme sırasında beklenmeyen bir hata oluştu.', 'status' => 500];
    }
}
