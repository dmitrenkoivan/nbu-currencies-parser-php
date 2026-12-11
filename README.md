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

# Parse single language or export to CSV / JSON
php nbu_parse_currencies.php --lang=en
php nbu_parse_currencies.php --lang=ua
php nbu_parse_currencies.php --csv=nbu_currencies.csv
php nbu_parse_currencies.php --json
```

### Use as a PHP library

```php
<?php
require_once 'nbu_parse_currencies.php';

$currencies = nbu_fetch_currencies('both', 15);
foreach ($currencies as $c) {
    echo $c['letter_code'] . ' (' . $c['digital_code'] . '): ' . $c['name_en'] . "\n";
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

## License & Legal Notice / Ліцензія та правова інформація

- **Code License:** Released under the [Apache-2.0 License](./LICENSE) (see [NOTICE](./NOTICE) for required attribution to Ivan Dmytrenko and this repository).
- **Data Source:** Currency tables are parsed live from the [National Bank of Ukraine](https://bank.gov.ua/) website (`bank.gov.ua`).
