<?php
// Countries the site knows about: name, currency, currency symbol, IANA time zone (default for new groups).
// Countries not listed here still work: they get generic price-band labels and worldwide shop links.

const COUNTRIES = [
    'IN' => ['India', 'INR', '₹', 'Asia/Kolkata'],
    'US' => ['United States', 'USD', '$', 'America/New_York'],
    'GB' => ['United Kingdom', 'GBP', '£', 'Europe/London'],
    'CA' => ['Canada', 'CAD', 'CA$', 'America/Toronto'],
    'AU' => ['Australia', 'AUD', 'A$', 'Australia/Sydney'],
    'NZ' => ['New Zealand', 'NZD', 'NZ$', 'Pacific/Auckland'],
    'IE' => ['Ireland', 'EUR', '€', 'Europe/Dublin'],
    'DE' => ['Germany', 'EUR', '€', 'Europe/Berlin'],
    'FR' => ['France', 'EUR', '€', 'Europe/Paris'],
    'ES' => ['Spain', 'EUR', '€', 'Europe/Madrid'],
    'IT' => ['Italy', 'EUR', '€', 'Europe/Rome'],
    'NL' => ['Netherlands', 'EUR', '€', 'Europe/Amsterdam'],
    'BE' => ['Belgium', 'EUR', '€', 'Europe/Brussels'],
    'AT' => ['Austria', 'EUR', '€', 'Europe/Vienna'],
    'PT' => ['Portugal', 'EUR', '€', 'Europe/Lisbon'],
    'SE' => ['Sweden', 'SEK', 'kr', 'Europe/Stockholm'],
    'PL' => ['Poland', 'PLN', 'zł', 'Europe/Warsaw'],
    'CH' => ['Switzerland', 'CHF', 'CHF', 'Europe/Zurich'],
    'AE' => ['United Arab Emirates', 'AED', 'AED', 'Asia/Dubai'],
    'SA' => ['Saudi Arabia', 'SAR', 'SAR', 'Asia/Riyadh'],
    'SG' => ['Singapore', 'SGD', 'S$', 'Asia/Singapore'],
    'MY' => ['Malaysia', 'MYR', 'RM', 'Asia/Kuala_Lumpur'],
    'PH' => ['Philippines', 'PHP', '₱', 'Asia/Manila'],
    'JP' => ['Japan', 'JPY', '¥', 'Asia/Tokyo'],
    'BR' => ['Brazil', 'BRL', 'R$', 'America/Sao_Paulo'],
    'MX' => ['Mexico', 'MXN', 'MX$', 'America/Mexico_City'],
    'ZA' => ['South Africa', 'ZAR', 'R', 'Africa/Johannesburg'],
    'LK' => ['Sri Lanka', 'LKR', 'Rs', 'Asia/Colombo'],
];

/**
 * Price bands per currency: [top of "budget", top of "mid"]. Above that is "premium".
 * Products carry a band (budget / mid / premium), never a live price: shops forbid showing prices
 * that aren't kept up to date, and bands work in every currency.
 */
const PRICE_BANDS = [
    'INR' => [500, 2000], 'USD' => [15, 50], 'GBP' => [12, 40], 'EUR' => [15, 50], 'CAD' => [20, 70],
    'AUD' => [20, 75], 'NZD' => [25, 80], 'SEK' => [150, 500], 'PLN' => [60, 200], 'CHF' => [15, 50],
    'AED' => [50, 180], 'SAR' => [50, 180], 'SGD' => [20, 65], 'MYR' => [60, 200], 'PHP' => [800, 2500],
    'JPY' => [2000, 7000], 'BRL' => [80, 250], 'MXN' => [250, 900], 'ZAR' => [250, 900], 'LKR' => [3000, 10000],
];
const BANDS = ['budget', 'mid', 'premium'];

function country_code(?string $c): string {
    $c = strtoupper(trim((string)$c));
    return preg_match('/^[A-Z]{2}$/', $c) ? $c : '';
}
function country_name(string $c): string { return COUNTRIES[$c][0] ?? $c; }
function country_currency(string $c): string { return COUNTRIES[$c][1] ?? ''; }
function currency_symbol(string $cur): string {
    foreach (COUNTRIES as $row) if ($row[1] === $cur) return $row[2];
    return $cur;
}
function country_timezone(string $c): string { return COUNTRIES[$c][3] ?? 'UTC'; }

/** Band from an approximate INR price (used when seeding and for new products). */
function band_for_inr(int $inr): string { return $inr < 500 ? 'budget' : ($inr < 2000 ? 'mid' : 'premium'); }

/** Human label for a band in a currency, e.g. "Under ₹500", "₹500–2,000", "₹2,000+". */
function band_label(string $band, string $currency): string {
    if (!isset(PRICE_BANDS[$currency])) return t('band.' . $band);
    [$a, $b] = PRICE_BANDS[$currency]; $s = currency_symbol($currency);
    $n = fn($v) => number_format($v);
    return match ($band) {
        'budget' => t('band.under', ['price' => $s . $n($a)]),
        'mid' => $s . $n($a) . '–' . $n($b),
        default => $s . $n($b) . '+',
    };
}

/** <option> list for a country picker. */
function country_options(string $selected, bool $withWorldwide = false): string {
    $h = $withWorldwide ? '<option value=""' . ($selected === '' ? ' selected' : '') . '>' . e(t('country.worldwide')) . '</option>' : '';
    $list = COUNTRIES; uasort($list, fn($a, $b) => strcmp($a[0], $b[0]));
    foreach ($list as $code => $row) $h .= '<option value="' . $code . '"' . ($code === $selected ? ' selected' : '') . '>' . e($row[0]) . '</option>';
    return $h;
}
