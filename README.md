# NBU Currencies HTML Parser — PHP (5.0 – 8.4)

## English

A zero-dependency **PHP (5.0 through 8.4)** script that parses **all official currency codes (digital `r030` + 3-letter ISO 4217) and currency names** directly from the **National Bank of Ukraine website** (`bank.gov.ua/en/markets/exchangerates` and `bank.gov.ua/ua/markets/exchangerates`).

### Requirements
- **PHP `5.0 – 8.4`**
- **Extensions:** `curl` (recommended) or `allow_url_fopen` + `openssl` for HTTPS.
- **Ubuntu / Kubuntu install:**
  ```bash
  sudo apt update && sudo apt install -y php-cli php-curl
  ```

### Quickstart
```bash
# Parse both English and Ukrainian currency names (default)
php nbu_parse_currencies.php

# Parse single language, past date, historical non-active currencies, or export to CSV / JSON
php nbu_parse_currencies.php --lang=en
php nbu_parse_currencies.php --lang=ua
php nbu_parse_currencies.php --date=2010-01-15
php nbu_parse_currencies.php --include-historical --csv=nbu_all_currencies.csv
php nbu_parse_currencies.php --json
```

### Use as a PHP library

```php
<?php
require_once 'nbu_parse_currencies.php';

$currencies = nbu_fetch_currencies('both', 15);
$past = nbu_fetch_currencies('both', 15, '2010-01-15');
$all = nbu_fetch_with_historical('both', array('2005-01-15', '2010-01-15', '2016-01-15'), 15);
foreach ($all as $c) {
    echo $c['letter_code'] . ' (' . $c['digital_code'] . ') [' . $c['status'] . ']: ' . $c['name_en'] . "\n";
}
```

---

## Українською

Скрипт на **PHP (від 5.0 до 8.4)** без сторонніх бібліотек для парсингу **усіх офіційних кодів валют (цифрових та літерних ISO 4217) і назв** безпосередньо зі сторінок **сайту Національного банку України** (`bank.gov.ua/en/markets/exchangerates` та `bank.gov.ua/ua/markets/exchangerates`).

### Вимоги
- **PHP `5.0 – 8.4`**
- **Розширення:** `curl` (рекомендовано) або `allow_url_fopen` + `openssl` для HTTPS.

### Швидкий старт
```bash
php nbu_parse_currencies.php
php nbu_parse_currencies.php --lang=ua --csv=nbu_currencies.csv
```

---

## Current Active NBU Currencies / Поточні активні валюти НБУ (41 currencies)

| Code (`cc`) | Numeric (`r030`) | English Name | Назва українською |
|---|---|---|---|
| `AED` | `784` | UAE Dirham | Дирхам ОАЕ |
| `AUD` | `036` | Australian Dollar | Австралійський долар |
| `AZN` | `944` | Azerbaijan Manat | Азербайджанський манат |
| `BDT` | `050` | Taka | Така |
| `CAD` | `124` | Canadian Dollar | Канадський долар |
| `CHF` | `756` | Swiss Franc | Швейцарський франк |
| `CNY` | `156` | Yuan Renminbi | Юань Женьміньбі |
| `CZK` | `203` | Czech Koruna | Чеська крона |
| `DKK` | `208` | Danish Krone | Данська крона |
| `DZD` | `012` | Algerian Dinar | Алжирський динар |
| `EGP` | `818` | Egyptian Pound | Єгипетський фунт |
| `EUR` | `978` | Euro | Євро |
| `GBP` | `826` | Pound Sterling | Фунт стерлінгів |
| `GEL` | `981` | Lari | Ларі |
| `HKD` | `344` | Hong Kong Dollar | Гонконгівський долар |
| `HUF` | `348` | Forint | Форинт |
| `IDR` | `360` | Rupiah | Рупія |
| `ILS` | `376` | New Israeli Sheqel | Новий ізраїльський шекель |
| `INR` | `356` | Indian Rupee | Індійська рупія |
| `JPY` | `392` | Yen | Єна |
| `KRW` | `410` | Won | Вона |
| `KZT` | `398` | Tenge | Теньге |
| `LBP` | `422` | Lebanese Pound | Ліванський фунт |
| `MDL` | `498` | Moldovan Leu | Молдовський лей |
| `MXN` | `484` | Mexican Peso | Мексиканське песо |
| `MYR` | `458` | Malaysian Ringgit | Малайзійський ринггіт |
| `NOK` | `578` | Norwegian Krone | Норвезька крона |
| `NZD` | `554` | New Zealand Dollar | Новозеландський долар |
| `PLN` | `985` | Zloty | Злотий |
| `RON` | `946` | Romanian Leu | Румунський лей |
| `RSD` | `941` | Serbian Dinar | Сербський динар |
| `SAR` | `682` | Saudi Riyal | Саудівський ріял |
| `SEK` | `752` | Swedish Krona | Шведська крона |
| `SGD` | `702` | Singapore Dollar | Сінгапурський долар |
| `THB` | `764` | Baht | Бат |
| `TND` | `788` | Tunisian Dinar | Туніський динар |
| `TRY` | `949` | Turkish Lira | Турецька ліра |
| `USD` | `840` | US Dollar | Долар США |
| `VND` | `704` | Dong | Донг |
| `XDR` | `960` | SDR (Special Drawing Right) | СПЗ (спеціальні права запозичення) |
| `ZAR` | `710` | Rand | Ренд |

## Non-Active / Historical NBU Currencies (Observed in 2005, 2010, 2016 Snapshots)

Currencies that appeared on `bank.gov.ua` in the past (`2005-01-15`, `2010-01-15`, `2016-01-15`) and are no longer in the current active list (`45` active + `35` historical = `80` total):

| Code (`cc`) | Numeric (`r030`) | Historical Name (UA) | English Name | Snapshot Seen |
|---|---|---|---|---|
| `AMD` | `051` | Вiрменський драм | Armenian Dram | `2016` |
| `AZM` | `031` | Азербайджанський манат | Azerbaijani Manat (old, replaced by AZN) | `2010` |
| `BGL` | `100` | Болгарські леви | Bulgarian Lev (old, replaced by BGN) | `2010` |
| `BGN` | `975` | Болгарський лев | Bulgarian Lev | `2016` |
| `BRL` | `986` | Бразильський реал | Brazilian Real | `2016` |
| `BYR` | `974` | Бiлоруський рубль | Belarusian Ruble (old, replaced by BYN) | `2016` |
| `CLP` | `152` | Чілійські песо | Chilean Peso | `2016` |
| `CYP` | `196` | Кипрский фунт | Cypriot Pound | `2005` |
| `EEK` | `233` | Крони Естонії | Estonian Kroon | `2010` |
| `HRK` | `191` | Куна | Croatian Kuna | `2016` |
| `IQD` | `368` | Іракський динар | Iraqi Dinar | `2016` |
| `IRR` | `364` | Іранський ріал | Iranian Rial | `2016` |
| `ISK` | `352` | Ісландські крони | Icelandic Króna | `2016` |
| `KGS` | `417` | Сом | Kyrgyzstani Som | `2016` |
| `KWD` | `414` | Кувейтські динари | Kuwaiti Dinar | `2016` |
| `LTL` | `440` | Литовські лити | Lithuanian Litas | `2010` |
| `LVL` | `428` | Лати Латвії | Latvian Lats | `2010` |
| `LYD` | `434` | Лівійський динар | Libyan Dinar | `2016` |
| `MNT` | `496` | Монгольский тугрик | Mongolian Tögrög | `2016` |
| `MTL` | `470` | Мальтійські ліри | Maltese Lira | `2005` |
| `PEN` | `604` | Перуанский соль | Peruvian Sol | `2016` |
| `PKR` | `586` | Пакистанська рупія | Pakistani Rupee | `2016` |
| `ROL` | `642` | Новий румунські леї | Romanian Leu (old, replaced by RON) | `2010` |
| `RUB` | `643` | Російський рубль | Russian Ruble | `2016` |
| `SIT` | `705` | Словенські толари | Slovenian Tolar | `2005` |
| `SKK` | `703` | Словацькі крони | Slovak Koruna | `2005` |
| `SYP` | `760` | Сирійский фунт | Syrian Pound | `2016` |
| `TJS` | `972` | Сомонi | Tajikistani Somoni | `2016` |
| `TMM` | `795` | Манати Туркменії | Turkmenistani Manat (old, replaced by TMT) | `2010` |
| `TMT` | `934` | Туркменський манат | Turkmenistani Manat | `2016` |
| `TRL` | `792` | Турецькі ліри | Turkish Lira (old, replaced by TRY) | `2010` |
| `TWD` | `901` | Новий тайванський долар | New Taiwan Dollar | `2016` |
| `UZS` | `860` | Узбецький сум | Uzbekistani Som | `2016` |
| `XOF` | `952` | Франки CFA-BCEAO | West African CFA Franc (BCEAO) | `2016` |
| `___` | `255` | Долари США по розр. з Індією | US Dollar (settlements with India) | `2016` |

---

## License & Legal Notice / Ліцензія та правова інформація

- **Code License:** Released under the [Apache-2.0 License](./LICENSE) (see [NOTICE](./NOTICE) for required attribution to Ivan Dmytrenko and this repository).
- **Data Source:** Currency tables are parsed live from the [National Bank of Ukraine](https://bank.gov.ua/) website (`bank.gov.ua`).
