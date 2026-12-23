<?php

declare(strict_types=1);

function is_prefetch_request(): bool
{
    $purpose = strtolower((string) ($_SERVER['HTTP_PURPOSE'] ?? ''));
    $secPurpose = strtolower((string) ($_SERVER['HTTP_SEC_PURPOSE'] ?? ''));
    $xPurpose = strtolower((string) ($_SERVER['HTTP_X_PURPOSE'] ?? ''));

    return str_contains($purpose, 'prefetch')
        || str_contains($secPurpose, 'prefetch')
        || $xPurpose === 'preview';
}

function parse_user_agent(string $ua): array
{
    if ($ua === '') {
        return [
            'os' => 'Diğer',
            'os_version' => 'Bilinmiyor',
            'browser' => 'Diğer',
            'browser_version' => 'Bilinmiyor',
            'device_type' => 'Masaüstü',
        ];
    }

    $lower = strtolower($ua);
    $os = 'Diğer';
    $osVersion = 'Bilinmiyor';
    $browser = 'Diğer';
    $browserVersion = 'Bilinmiyor';
    $device = 'Masaüstü';

    if (str_contains($lower, 'ipad') || str_contains($lower, 'tablet')) {
        $device = 'Tablet';
    } elseif (str_contains($lower, 'mobile') || str_contains($lower, 'iphone') || str_contains($lower, 'android')) {
        $device = 'Mobil';
    }

    // iOS & Android must be checked before macOS because iOS UAs contain "like Mac OS X"
    if (str_contains($lower, 'iphone') || str_contains($lower, 'ipad') || str_contains($lower, 'ipod')) {
        $os = 'iOS';
        if (preg_match('/OS ([\d_]+)/', $ua, $m)) {
            $osVersion = str_replace('_', '.', $m[1]);
        }
    } elseif (str_contains($lower, 'android')) {
        $os = 'Android';
        if (preg_match('/Android ([\d.]+)/', $ua, $m)) {
            $osVersion = $m[1];
        }
    } elseif (str_contains($lower, 'windows')) {
        $os = 'Windows';
        if (preg_match('/Windows NT ([\d.]+)/', $ua, $m)) {
            $osVersion = $m[1];
        }
    } elseif (str_contains($lower, 'macintosh') || str_contains($lower, 'mac os x')) {
        $os = 'macOS';
        if (preg_match('/Mac OS X ([\d_]+)/', $ua, $m)) {
            $osVersion = str_replace('_', '.', $m[1]);
        }
    } elseif (str_contains($lower, 'linux')) {
        $os = 'Linux';
    }

    if (str_contains($lower, 'edg/') || str_contains($lower, 'edga/') || str_contains($lower, 'edgios/')) {
        $browser = 'Edge';
        if (preg_match('/Edg(?:A|iOS)?\/([\d.]+)/', $ua, $m)) {
            $browserVersion = $m[1];
        }
    } elseif (str_contains($lower, 'opr/') || str_contains($lower, 'opera')) {
        $browser = 'Opera';
        if (preg_match('/(?:OPR|Opera)\/([\d.]+)/', $ua, $m)) {
            $browserVersion = $m[1];
        }
    } elseif (str_contains($lower, 'crios/')) {
        $browser = 'Chrome';
        if (preg_match('/CriOS\/([\d.]+)/', $ua, $m)) {
            $browserVersion = $m[1];
        }
    } elseif (str_contains($lower, 'fxios/')) {
        $browser = 'Firefox';
        if (preg_match('/FxiOS\/([\d.]+)/', $ua, $m)) {
            $browserVersion = $m[1];
        }
    } elseif (str_contains($lower, 'chrome') && !str_contains($lower, 'chromium')) {
        $browser = 'Chrome';
        if (preg_match('/Chrome\/([\d.]+)/', $ua, $m)) {
            $browserVersion = $m[1];
        }
    } elseif (str_contains($lower, 'firefox')) {
        $browser = 'Firefox';
        if (preg_match('/Firefox\/([\d.]+)/', $ua, $m)) {
            $browserVersion = $m[1];
        }
    } elseif (str_contains($lower, 'safari') && !str_contains($lower, 'chrome')) {
        $browser = 'Safari';
        if (preg_match('/Version\/([\d.]+)/', $ua, $m)) {
            $browserVersion = $m[1];
        }
    }

    return [
        'os' => $os,
        'os_version' => $osVersion,
        'browser' => $browser,
        'browser_version' => $browserVersion,
        'device_type' => $device,
    ];
}

function extract_request_analytics(array $config): array
{
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $parsed = parse_user_agent($ua);

    $rawIp = (string) (
        $_SERVER['HTTP_CF_CONNECTING_IP']
        ?? $_SERVER['HTTP_X_REAL_IP']
        ?? $_SERVER['HTTP_X_FORWARDED_FOR']
        ?? $_SERVER['REMOTE_ADDR']
        ?? '127.0.0.1'
    );
    $ip = trim(explode(',', $rawIp)[0]);

    if (!empty($config['privacy']['hash_ip']) && $ip !== '') {
        $ip = substr(hash('sha256', $ip), 0, 16);
    }

    $country = (string) (
        $_SERVER['HTTP_CF_IPCOUNTRY']
        ?? $_SERVER['HTTP_X_COUNTRY_CODE']
        ?? $_SERVER['HTTP_X_GEO_COUNTRY']
        ?? $_SERVER['HTTP_X_VERCEL_IP_COUNTRY']
        ?? 'Yerel Ağ'
    );

    $city = (string) (
        $_SERVER['HTTP_X_GEO_CITY']
        ?? $_SERVER['HTTP_X_VERCEL_IP_CITY']
        ?? $_SERVER['HTTP_X_VERCEL_IP_COUNTRY_REGION']
        ?? 'Yerel Ağ'
    );

    $isp = (string) (
        $_SERVER['HTTP_X_GEO_ISP']
        ?? $_SERVER['HTTP_X_VERCEL_IP_AS_DESCRIPTION']
        ?? 'Yerel Ağ'
    );

    $referrer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    if ($referrer !== '' && strlen($referrer) > 512) {
        $referrer = substr($referrer, 0, 512);
    }

    return [
        'os' => $parsed['os'],
        'os_version' => $parsed['os_version'],
        'browser' => $parsed['browser'],
        'browser_version' => $parsed['browser_version'],
        'device_type' => $parsed['device_type'],
        'referrer' => $referrer !== '' ? $referrer : null,
        'ip' => $ip,
        'country' => $country,
        'city' => $city,
        'isp' => $isp,
    ];
}
