<?php
// Copyright (c) 2026 Ivan Dmytrenko (https://github.com/dmitrenkoivan/nbu-currencies-parser-php)
// SPDX-License-Identifier: Apache-2.0

/**
 * EN: Parse all official currency codes (digital + letter) and names from the NBU website
 *     (bank.gov.ua/en/markets/exchangerates and bank.gov.ua/ua/markets/exchangerates).
 *     Strictly compatible with PHP 5.0 through PHP 8.4 (CLI and Web).
 *
 * UA: Парсинг усіх офіційних кодів валют (цифрових та літерних) і назв із сайту НБУ
 *     (bank.gov.ua/en/markets/exchangerates та bank.gov.ua/ua/markets/exchangerates).
 *     Повністю сумісний з PHP від 5.0 до 8.4 (CLI та Веб).
 */

define('NBU_HTML_EN_URL', 'https://bank.gov.ua/en/markets/exchangerates');
define('NBU_HTML_UA_URL', 'https://bank.gov.ua/ua/markets/exchangerates');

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
        curl_setopt($ch, CURLOPT_USERAGENT, 'nbu-currencies-parser-php/0.1');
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
            'header' => "User-Agent: nbu-currencies-parser-php/0.1\r\n"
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
 *     Each row has 5 <td> cells: digital code, letter code, unit, currency name, rate.
 * UA: Розбирає рядки таблиці <table id="exchangeRates"> зі сторінки курсів НБУ.
 *     Кожен рядок містить 5 комірок <td>: цифровий код, літерний код, одиниця, назва, курс.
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

        if ($letter === '' || $name === '') {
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
 * EN: Fetch and parse NBU currencies in 'en', 'ua', or 'both' (merged EN + UA names).
 * UA: Завантажує та парсить валюти НБУ для 'en', 'ua' або 'both' (об'єднані EN + UA назви).
 *
 * @param string $lang 'en', 'ua', or 'both'
 * @param int    $timeout
 * @return array
 * @throws Exception
 */
function nbu_fetch_currencies($lang = 'both', $timeout = 15)
{
    $mode = strtolower(trim($lang));
    if ($mode === 'en') {
        return nbu_parse_exchange_table(nbu_html_get(NBU_HTML_EN_URL, $timeout));
    }
    if ($mode === 'ua') {
        return nbu_parse_exchange_table(nbu_html_get(NBU_HTML_UA_URL, $timeout));
    }

    $enRows = nbu_parse_exchange_table(nbu_html_get(NBU_HTML_EN_URL, $timeout));
    $uaRows = nbu_parse_exchange_table(nbu_html_get(NBU_HTML_UA_URL, $timeout));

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
 * EN: CLI entry point (--lang=both|en|ua, --csv=path.csv, --json).
 * UA: Точка входу CLI (--lang=both|en|ua, --csv=path.csv, --json).
 *
 * @param array $argv
 * @return int
 */
function nbu_parser_cli($argv)
{
    $lang = 'both';
    $csvPath = '';
    $asJson = false;

    foreach (array_slice($argv, 1) as $arg) {
        if (strpos($arg, '--lang=') === 0) {
            $lang = substr($arg, 7);
        } elseif (strpos($arg, '--csv=') === 0) {
            $csvPath = substr($arg, 6);
        } elseif ($arg === '--json') {
            $asJson = true;
        }
    }

    try {
        $currencies = nbu_fetch_currencies($lang, 15);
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
        if (isset($c['name_en'])) {
            echo sprintf("  %-3s | %-3s | %-30s | %s\n", $c['letter_code'], $c['digital_code'], $c['name_en'], $c['name_ua']);
        } else {
            echo sprintf("  %-3s | %-3s | %s\n", $c['letter_code'], $c['digital_code'], $c['name']);
        }
    }
    return 0;
}

if (php_sapi_name() === 'cli' && isset($argv) && realpath($argv[0]) === realpath(__FILE__)) {
    exit(nbu_parser_cli($argv));
}
