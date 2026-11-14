<?php

const LANGUAGES = ['id' => 'Bahasa Indonesia', 'en' => 'English'];

function detect_language(): string
{
    if (IS_ADMIN_AREA) {
        return 'id';
    }
    $requested = $_GET['lang'] ?? null;
    if ($requested && isset(LANGUAGES[$requested])) {
        $_SESSION['lang'] = $requested;
        setcookie('lang', $requested, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        return $requested;
    }
    foreach ([$_SESSION['lang'] ?? null, $_COOKIE['lang'] ?? null] as $saved) {
        if ($saved && isset(LANGUAGES[$saved])) {
            return $saved;
        }
    }
    return 'id';
}

define('LANG', detect_language());
$GLOBALS['translations'] = require __DIR__ . '/lang/' . LANG . '.php';

function t(string $key, ...$args): string
{
    $text = $GLOBALS['translations'][$key] ?? $key;
    return $args ? vsprintf($text, $args) : $text;
}

function tr(array $row, string $field): string
{
    if (LANG === 'en' && trim((string) ($row[$field . '_en'] ?? '')) !== '') {
        return (string) $row[$field . '_en'];
    }
    return (string) ($row[$field] ?? '');
}

function setting_tr(string $key): string
{
    $english = LANG === 'en' ? trim(setting($key . '_en')) : '';
    return $english !== '' ? $english : setting($key);
}

function lang_url(string $lang): string
{
    $params = array_merge($_GET, ['lang' => $lang]);
    return strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($params);
}

function month_short(int $month): string
{
    return explode(',', t('date.months'))[$month - 1] ?? '';
}

function format_date(string $date): string
{
    $time = strtotime($date);
    return LANG === 'en'
        ? month_short((int) date('n', $time)) . ' ' . date('j, Y', $time)
        : date('j', $time) . ' ' . month_short((int) date('n', $time)) . ' ' . date('Y', $time);
}

function category_label(string $key): string
{
    return t('category.' . $key);
}

function event_category_label(string $key): string
{
    return in_array($key, KATEGORI_EVENT, true) ? t('event.category_' . $key) : $key;
}
