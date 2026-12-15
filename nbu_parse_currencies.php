<?php
// Copyright (c) 2026 Ivan Dmytrenko (https://github.com/dmitrenkoivan/nbu-currencies-parser-php)
// SPDX-License-Identifier: Apache-2.0

/**
 * EN: Parse all official currency codes (digital + letter) and names from the NBU website
 *     (bank.gov.ua/en/markets/exchangerates and bank.gov.ua/ua/markets/exchangerates),
 *     supporting both current active currencies and historical dates in the past.
 *     Strictly compatible with PHP 5.0 through PHP 8.4 (CLI and library include).
 *
 * UA: Парсинг усіх офіційних кодів валют (цифрових та літерних) і назв із сайту НБУ
 *     (bank.gov.ua/en/markets/exchangerates та bank.gov.ua/ua/markets/exchangerates)
 *     із підтримкою як поточних, так і історичних дат у минулому.
 *     Повністю сумісний з PHP від 5.0 до 8.4 (CLI та підключення як бібліотека).
 */

define('NBU_HTML_EN_URL', 'https://bank.gov.ua/en/markets/exchangerates');
define('NBU_HTML_UA_URL', 'https://bank.gov.ua/ua/markets/exchangerates');

/**
 * EN: Normalize a date string ('YYYY-MM-DD' or 'YYYYMMDD') to 'YYYY-MM-DD' for NBU HTML URLs.
 * UA: Нормалізує дату ('YYYY-MM-DD' або 'YYYYMMDD') у формат 'YYYY-MM-DD' для URL сторінок НБУ.
 *
 * @param string $dateStr
 * @return string Empty string if $dateStr is empty
 * @throws Exception
 */
function nbu_normalize_date($dateStr)
{
    $clean = trim((string)$dateStr);
    if ($clean === '') {
        return '';
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $clean)) {
        return $clean;
    }
    if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $clean, $m)) {
        return $m[1] . '-' . $m[2] . '-' . $m[3];
    }
    throw new Exception('Invalid date format (expected YYYY-MM-DD or YYYYMMDD): ' . $clean);
}

/**
 * EN: Build the NBU HTML URL for 'en' or 'ua', optionally for a past date.
 * UA: Формує URL сторінки НБУ ('en' або 'ua'), опціонально для минулої дати.
 *
 * @param string $lang 'en' or 'ua'
 * @param string $date Normalized 'YYYY-MM-DD' or empty
 * @return string
 */
function nbu_build_html_url($lang, $date)
{
    $base = ($lang === 'ua') ? NBU_HTML_UA_URL : NBU_HTML_EN_URL;
    if ($date === '') {
        return $base;
    }
    return $base . '?date=' . rawurlencode($date) . '&period=daily';
}

/**
 * EN: Fetch raw HTML from a URL using cURL or file_get_contents() fallback.
 * UA: Завантажує сирий HTML за URL через cURL або file_get_contents().
 *
 * @param string $url
 * @param int    $timeout
 * @return string
 * @throws Exception
 */
function nbu_html_get($url, $timeout)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, (int)$timeout);
        curl_setopt($ch, CURLOPT_USERAGENT, 'nbu-currencies-parser-php/0.2');
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $code >= 400) {
            throw new Exception('HTTP request failed: ' . ($err ? $err : 'status ' . $code));
        }
        return $body;
    }

    $ctx = stream_context_create(array(
        'http' => array(
            'method' => 'GET',
            'timeout' => (int)$timeout,
            'header' => "User-Agent: nbu-currencies-parser-php/0.2\r\n"
        )
    ));
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        throw new Exception('HTTP request failed via file_get_contents');
    }
    return $body;
}

/**
 * EN: Clean HTML cell text (strip tags, decode entities, collapse whitespace).
 * UA: Очищає текст HTML-комірки (видаляє теги, декодує сутності, стискає пробіли).
 *
 * @param string $cellHtml
 * @return string
 */
function nbu_clean_cell($cellHtml)
{
    $text = strip_tags($cellHtml);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim($text);
}

/**
 * EN: Parse <table id="exchangeRates"> rows from an NBU exchange-rates HTML page.
 *     Keeps rows even when currency name is blank on older historical HTML pages.
 * UA: Розбирає рядки таблиці <table id="exchangeRates"> зі сторінки курсів НБУ.
 *     Зберігає рядки навіть якщо назва валюти порожня на старих історичних сторінках.
 *
 * @param string $html
 * @return array List of associative arrays with keys: digital_code, letter_code, unit, name
 * @throws Exception
 */
function nbu_parse_exchange_table($html)
{
    if (!preg_match('/<table[^>]*id=["\']exchangeRates["\'][^>]*>(.*?)<\/table>/si', $html, $tableMatch)) {
        throw new Exception('Could not find <table id="exchangeRates"> on NBU page');
    }

    $tableHtml = $tableMatch[1];
    $tbodyHtml = $tableHtml;
    if (preg_match('/<tbody[^>]*>(.*?)<\/tbody>/si', $tableHtml, $tbodyMatch)) {
        $tbodyHtml = $tbodyMatch[1];
    }

    $rows = array();
    if (!preg_match_all('/<tr[^>]*>(.*?)<\/tr>/si', $tbodyHtml, $trMatches)) {
        return $rows;
    }

    foreach ($trMatches[1] as $trHtml) {
        if (!preg_match_all('/<td[^>]*>(.*?)<\/td>/si', $trHtml, $tdMatches)) {
            continue;
        }
        $cells = $tdMatches[1];
        if (count($cells) < 4) {
            continue;
        }
        $digital = nbu_clean_cell($cells[0]);
        $letter = strtoupper(nbu_clean_cell($cells[1]));
        $unit = nbu_clean_cell($cells[2]);
        $name = nbu_clean_cell($cells[3]);

        if ($letter === '') {
            continue;
        }
        $rows[] = array(
            'digital_code' => $digital,
            'letter_code' => $letter,
            'unit' => $unit,
            'name' => $name
        );
    }

    return $rows;
}

/**
 * EN: Fetch and parse NBU currencies for a specific date (or latest when $date is empty).
 * UA: Завантажує та парсить валюти НБУ на конкретну дату (або поточні, якщо $date порожній).
 *
 * @param string $lang    'en', 'ua', or 'both'
 * @param int    $timeout
 * @param string $date    Optional 'YYYY-MM-DD' or 'YYYYMMDD'
 * @return array
 * @throws Exception
 */
function nbu_fetch_currencies($lang = 'both', $timeout = 15, $date = '')
{
    $mode = strtolower(trim($lang));
    $normDate = nbu_normalize_date($date);

    if ($mode === 'en') {
        return nbu_parse_exchange_table(nbu_html_get(nbu_build_html_url('en', $normDate), $timeout));
    }
    if ($mode === 'ua') {
        return nbu_parse_exchange_table(nbu_html_get(nbu_build_html_url('ua', $normDate), $timeout));
    }

    $enRows = nbu_parse_exchange_table(nbu_html_get(nbu_build_html_url('en', $normDate), $timeout));
    $uaRows = nbu_parse_exchange_table(nbu_html_get(nbu_build_html_url('ua', $normDate), $timeout));

    $uaByCode = array();
    foreach ($uaRows as $r) {
        $uaByCode[$r['letter_code']] = $r['name'];
    }

    $merged = array();
    foreach ($enRows as $r) {
        $code = $r['letter_code'];
        $merged[] = array(
            'digital_code' => $r['digital_code'],
            'letter_code' => $code,
            'unit' => $r['unit'],
            'name_en' => $r['name'],
            'name_ua' => isset($uaByCode[$code]) ? $uaByCode[$code] : ''
        );
    }
    return $merged;
}

/**
 * EN: Fetch current active currencies plus non-active currencies from past snapshot dates.
 * UA: Завантажує поточні активні валюти та неактивні валюти з історичних дат.
 *
 * @param string $lang
 * @param array  $historicalDates List of 'YYYY-MM-DD' dates
 * @param int    $timeout
 * @return array
 * @throws Exception
 */
function nbu_fetch_with_historical($lang = 'both', $historicalDates = array(), $timeout = 15)
{
    $current = nbu_fetch_currencies($lang, $timeout, '');
    $byCode = array();
    foreach ($current as $row) {
        $row['status'] = 'active';
        $row['seen_date'] = 'current';
        $byCode[$row['letter_code']] = $row;
    }

    foreach ($historicalDates as $hDate) {
        $norm = nbu_normalize_date($hDate);
        if ($norm === '') {
            continue;
        }
        $histRows = nbu_fetch_currencies($lang, $timeout, $norm);
        foreach ($histRows as $row) {
            $code = $row['letter_code'];
            if (!isset($byCode[$code])) {
                $row['status'] = 'historical';
                $row['seen_date'] = $norm;
                $byCode[$code] = $row;
            }
        }
    }

    ksort($byCode);
    return array_values($byCode);
}

/**
 * EN: Export parsed currency list to a UTF-8 CSV file.
 * UA: Експортує список валют у CSV-файл (UTF-8).
 *
 * @param array  $currencies
 * @param string $filePath
 * @throws Exception
 */
function nbu_export_csv($currencies, $filePath)
{
    $fp = @fopen($filePath, 'wb');
    if ($fp === false) {
        throw new Exception('Cannot open file for writing: ' . $filePath);
    }
    if (count($currencies) > 0) {
        fputcsv($fp, array_keys($currencies[0]));
        foreach ($currencies as $row) {
            fputcsv($fp, $row);
        }
    }
    fclose($fp);
}

/**
 * EN: CLI entry point (--lang=both|en|ua, --date=YYYY-MM-DD, --include-historical, --dates=..., --csv=..., --json).
 * UA: Точка входу CLI (--lang=both|en|ua, --date=YYYY-MM-DD, --include-historical, --dates=..., --csv=..., --json).
 *
 * @param array $argv
 * @return int
 */
function nbu_parser_cli($argv)
{
    $lang = 'both';
    $date = '';
    $includeHist = false;
    $histDates = array('2005-01-15', '2010-01-15', '2016-01-15');
    $csvPath = '';
    $asJson = false;

    $args = array_slice($argv, 1);
    $n = count($args);
    for ($i = 0; $i < $n; $i++) {
        $arg = $args[$i];
        if (strpos($arg, '--lang=') === 0) {
            $lang = substr($arg, 7);
        } elseif ($arg === '--lang' && $i + 1 < $n) {
            $lang = $args[++$i];
        } elseif (strpos($arg, '--date=') === 0) {
            $date = substr($arg, 7);
        } elseif ($arg === '--date' && $i + 1 < $n) {
            $date = $args[++$i];
        } elseif ($arg === '--include-historical') {
            $includeHist = true;
        } elseif (strpos($arg, '--dates=') === 0) {
            $includeHist = true;
            $histDates = explode(',', substr($arg, 8));
        } elseif ($arg === '--dates' && $i + 1 < $n) {
            $includeHist = true;
            $histDates = explode(',', $args[++$i]);
        } elseif (strpos($arg, '--csv=') === 0) {
            $csvPath = substr($arg, 6);
        } elseif ($arg === '--csv' && $i + 1 < $n) {
            $csvPath = $args[++$i];
        } elseif ($arg === '--json') {
            $asJson = true;
        }
    }

    try {
        if ($includeHist && $date === '') {
            $currencies = nbu_fetch_with_historical($lang, $histDates, 15);
        } else {
            $currencies = nbu_fetch_currencies($lang, 15, $date);
        }
        if ($csvPath !== '') {
            nbu_export_csv($currencies, $csvPath);
            if (!$asJson) {
                echo "Saved " . count($currencies) . " currencies to " . $csvPath . "\n";
            }
        }
    } catch (Exception $e) {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
        return 1;
    }

    if ($asJson && function_exists('json_encode')) {
        echo json_encode($currencies) . "\n";
        return 0;
    }

    echo "Parsed " . count($currencies) . " NBU currencies:\n";
    foreach ($currencies as $c) {
        $statusTag = isset($c['status']) ? (' [' . $c['status'] . ']') : '';
        if (isset($c['name_en'])) {
            echo sprintf("  %-3s | %-3s | %-30s | %s%s\n", $c['letter_code'], $c['digital_code'], $c['name_en'], $c['name_ua'], $statusTag);
        } else {
            echo sprintf("  %-3s | %-3s | %s%s\n", $c['letter_code'], $c['digital_code'], $c['name'], $statusTag);
        }
    }
    return 0;
}

if (php_sapi_name() === 'cli' && isset($argv) && isset($argv[0]) && realpath($argv[0]) === realpath(__FILE__)) {
    exit(nbu_parser_cli($argv));
}
