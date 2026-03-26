<?php
declare(strict_types=1);

/**
 * @return array<string, string>
 */
function hof_site_settings_load(PDO $pdo): array
{
    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        return is_array($rows) ? $rows : [];
    } catch (Throwable $e) {
        return [];
    }
}

function hof_site_setting(array $settings, string $key, string $default = ''): string
{
    if (!isset($settings[$key])) {
        return $default;
    }
    return (string) $settings[$key];
}

/** Split "082… / 073…" into clickable tel links (HTML). */
function hof_phone_links_html(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    $parts = preg_split('/\s*\/\s*|\s*,\s*|\s*\|\s*/', $raw);
    $out = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') {
            continue;
        }
        $digits = preg_replace('/\D/', '', $p);
        if ($digits === '') {
            $out[] = htmlspecialchars($p);
            continue;
        }
        if (strlen($digits) === 10 && $digits[0] === '0') {
            $tel = '+27' . substr($digits, 1);
        } elseif (strlen($digits) >= 11 && substr($digits, 0, 2) === '27') {
            $tel = '+' . $digits;
        } else {
            $tel = $digits;
        }
        $out[] = '<a href="tel:' . htmlspecialchars($tel, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($p) . '</a>';
    }
    return implode(' <span style="color:var(--hof-muted);">·</span> ', $out);
}

/**
 * Digits only (no +) for https://wa.me/{digits} — handles SA 0-prefix mobiles and 27… international.
 */
function hof_whatsapp_wa_me_digits(string $raw): string
{
    $d = preg_replace('/\D/', '', trim($raw));
    if ($d === '') {
        return '';
    }
    if (strlen($d) === 10 && $d[0] === '0') {
        return '27' . substr($d, 1);
    }
    if (strlen($d) >= 11 && str_starts_with($d, '27')) {
        return $d;
    }
    if (strlen($d) === 9) {
        return '27' . $d;
    }

    return $d;
}
