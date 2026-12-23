<?php
/**
 * includes/rates.php
 * Products and daily rates (FR-08, FR-09, FR-10, FR-26).
 * Used by pages/accountant/products.php, pages/farmer/rates.php and api/rates.php.
 *
 * Rules this file follows:
 *  - Every query is a prepared statement (NFR-02).
 *  - daily_rates is INSERT ONLY. We never UPDATE or DELETE a rate (FR-10).
 *  - "Today's rate" = the newest row for the product with rate_date <= today.
 *  - Nothing is deleted: a product is archived with is_active = 0.
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';

/** Category code => interface text key */
const PRODUCT_CATEGORIES = [
    'tea'             => 'cat.tea',
    'spice'           => 'cat.spice',
    'herbal_flower'   => 'cat.herbal_flower',
    'fragrant_flower' => 'cat.fragrant_flower',
];

/** Photo file for each known crop (assets/img/crops/<file>.jpg). A new product without a photo simply shows no picture. */
const CROP_PHOTOS = [
    'tea' => 'tea', 'cinnamon' => 'cinnamon', 'cardamom' => 'cardamom', 'cloves' => 'cloves',
    'butterfly pea' => 'butterfly-pea', 'hibiscus' => 'hibiscus', 'jasmine' => 'jasmine',
];

function crop_photo_url(string $name): ?string
{
    $key = strtolower(trim($name));
    return isset(CROP_PHOTOS[$key]) ? url('/assets/img/crops/' . CROP_PHOTOS[$key] . '.jpg') : null;
}

/** How many days ahead a rate may be scheduled. */
const RATE_MAX_DAYS_AHEAD = 30;

// ---------- Reading ----------

/**
 * Today's rate for every ACTIVE product, plus the change from the rate before it.
 * Returns a list of arrays: product_id, name, category, rate ('120.00' or null),
 * rate_date, photo (URL or null), change ('5.00', always positive), direction ('up' | 'down' | 'same' | 'none').
 */
function todays_rates(?string $today = null): array
{
    $today = $today ?? date('Y-m-d');
    $sql = 'SELECT p.id AS product_id, p.name, p.category, r.rate_per_kg, r.rate_date,
                   (SELECT r2.rate_per_kg FROM daily_rates r2
                     WHERE r2.product_id = p.id
                       AND (r2.rate_date < r.rate_date OR (r2.rate_date = r.rate_date AND r2.id < r.id))
                     ORDER BY r2.rate_date DESC, r2.id DESC LIMIT 1) AS prev_rate
            FROM products p
            LEFT JOIN daily_rates r ON r.id = (
                SELECT r3.id FROM daily_rates r3
                 WHERE r3.product_id = p.id AND r3.rate_date <= ?
                 ORDER BY r3.rate_date DESC, r3.id DESC LIMIT 1)
            WHERE p.is_active = 1
            ORDER BY p.id';
    $stmt = db()->prepare($sql);
    $stmt->execute([$today]);

    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $rate = $row['rate_per_kg'];
        $direction = 'none';
        $change = null;
        if ($rate !== null && $row['prev_rate'] !== null) {
            $diff = round((float)$rate - (float)$row['prev_rate'], 2);   // display only
            $direction = $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'same');
            $change = number_format(abs($diff), 2, '.', '');
        }
        $out[] = [
            'product_id' => (int)$row['product_id'],
            'name'       => $row['name'],
            'category'   => $row['category'],
            'rate'       => $rate === null ? null : number_format((float)$rate, 2, '.', ''),
            'rate_date'  => $row['rate_date'],
            'photo'      => crop_photo_url($row['name']),
            'change'     => $change,
            'direction'  => $direction,
        ];
    }
    return $out;
}

/** Every product (active and archived) with its current rate, for the accountant's table. */
function list_products(?string $today = null): array
{
    $today = $today ?? date('Y-m-d');
    $sql = 'SELECT p.id, p.name, p.category, p.moisture_fresh, p.moisture_dried, p.is_active,
                   r.rate_per_kg, r.rate_date
            FROM products p
            LEFT JOIN daily_rates r ON r.id = (
                SELECT r3.id FROM daily_rates r3
                 WHERE r3.product_id = p.id AND r3.rate_date <= ?
                 ORDER BY r3.rate_date DESC, r3.id DESC LIMIT 1)
            ORDER BY p.is_active DESC, p.id';
    $stmt = db()->prepare($sql);
    $stmt->execute([$today]);
    return $stmt->fetchAll();
}

function get_product(int $id): ?array
{
    $stmt = db()->prepare('SELECT id, name, category, moisture_fresh, moisture_dried, is_active
                           FROM products WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Newest first. The limit is cast to int and written into the SQL (LIMIT cannot be a safe placeholder everywhere). */
function rate_history(int $productId, int $limit = 30): array
{
    $sql = 'SELECT r.rate_date, r.rate_per_kg, r.created_at, u.name AS set_by_name
            FROM daily_rates r JOIN users u ON u.id = r.set_by
            WHERE r.product_id = ?
            ORDER BY r.rate_date DESC, r.id DESC
            LIMIT ' . (int)$limit;
    $stmt = db()->prepare($sql);
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

// ---------- Validation helpers (NFR-04: the server always checks) ----------

/** '125', '125.5', '125.50' -> '125.50'. Anything else, or 0, -> null. */
function parse_rate($raw): ?string
{
    $raw = trim((string)$raw);
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $raw)) {
        return null;
    }
    $value = number_format((float)$raw, 2, '.', '');
    return (float)$value > 0 ? $value : null;
}

/** Moisture percent between 0 and 100 with up to 2 decimals, else null. */
function parse_percent($raw): ?string
{
    $raw = trim((string)$raw);
    if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $raw) || (float)$raw > 100) {
        return null;
    }
    return number_format((float)$raw, 2, '.', '');
}

function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

function category_label(string $code): string
{
    return t(PRODUCT_CATEGORIES[$code] ?? 'cat.unknown');
}

// ---------- Writing ----------

/**
 * Save a new daily rate (INSERT only). Returns an array of errors keyed by field,
 * empty when the rate was saved.
 */
function save_daily_rate(int $productId, string $date, string $rate, int $userId): array
{
    $errors = [];
    $product = get_product($productId);
    if (!$product || !(int)$product['is_active']) {
        $errors['product'] = t('rates.err_product');
    }
    $amount = parse_rate($rate);
    if ($amount === null) {
        $errors['rate'] = t('rates.err_rate');
    }
    $latest = date('Y-m-d', strtotime('+' . RATE_MAX_DAYS_AHEAD . ' days'));
    if (!valid_date($date) || $date < date('Y-m-d') || $date > $latest) {
        $errors['date'] = t('rates.err_date');
    }
    if ($errors) {
        return $errors;
    }
    $stmt = db()->prepare('INSERT INTO daily_rates (product_id, rate_date, rate_per_kg, set_by) VALUES (?, ?, ?, ?)');
    $stmt->execute([$productId, $date, $amount, $userId]);
    return [];
}

/**
 * Check product form input. Returns [errors, clean]. $ignoreId lets an edit keep its own name.
 */
function check_product_input(array $in, int $ignoreId = 0): array
{
    $errors = [];
    $name = trim((string)($in['name'] ?? ''));
    $len  = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
    if ($len < 2 || $len > 60) {
        $errors['name'] = t('rates.err_name');
    } else {
        $stmt = db()->prepare('SELECT id FROM products WHERE name = ? AND id <> ?');
        $stmt->execute([$name, $ignoreId]);
        if ($stmt->fetch()) {
            $errors['name'] = t('rates.err_name_taken');
        }
    }
    $category = (string)($in['category'] ?? '');
    if (!isset(PRODUCT_CATEGORIES[$category])) {
        $errors['category'] = t('rates.err_category');
    }
    $fresh = parse_percent($in['moisture_fresh'] ?? '');
    if ($fresh === null) {
        $errors['moisture_fresh'] = t('rates.err_moisture');
    }
    $dried = parse_percent($in['moisture_dried'] ?? '');
    if ($dried === null) {
        $errors['moisture_dried'] = t('rates.err_moisture');
    }
    return [$errors, ['name' => $name, 'category' => $category, 'moisture_fresh' => $fresh, 'moisture_dried' => $dried]];
}

function add_product(array $clean): void
{
    $stmt = db()->prepare('INSERT INTO products (name, category, moisture_fresh, moisture_dried) VALUES (?, ?, ?, ?)');
    $stmt->execute([$clean['name'], $clean['category'], $clean['moisture_fresh'], $clean['moisture_dried']]);
}

function update_product(int $id, array $clean): void
{
    $stmt = db()->prepare('UPDATE products SET name = ?, category = ?, moisture_fresh = ?, moisture_dried = ? WHERE id = ?');
    $stmt->execute([$clean['name'], $clean['category'], $clean['moisture_fresh'], $clean['moisture_dried'], $id]);
}

/** Archive (0) or restore (1). Products are never deleted. */
function set_product_active(int $id, int $active): void
{
    $stmt = db()->prepare('UPDATE products SET is_active = ? WHERE id = ?');
    $stmt->execute([$active ? 1 : 0, $id]);
}

// ---------- Display ----------

/** Inline SVG arrow for a rate change. The same shapes are drawn again in assets/js/ticker.js. */
function rate_arrow_svg(string $direction): string
{
    $shape = ['up'   => '<path d="M6 2l4.5 7h-9z"/>',
              'down' => '<path d="M6 10L1.5 3h9z"/>',
              'same' => '<rect x="2" y="5" width="8" height="2" rx="1"/>'][$direction] ?? '';
    return '<svg class="arrow" viewBox="0 0 12 12" aria-hidden="true">' . $shape . '</svg>';
}

/**
 * The rate cards, as HTML. The server draws them first so the page works without JavaScript,
 * then assets/js/ticker.js redraws them every few seconds with fresh numbers from api/rates.php.
 */
function rate_cards_html(array $rates): string
{
    $html = '';
    foreach ($rates as $r) {
        $html .= '<article class="rate-card' . ($r['photo'] ? ' has-photo' : '') . '">';
        if ($r['photo']) {
            $html .= '<img class="rate-photo" src="' . e($r['photo']) . '" alt="" loading="lazy">';
        }
        $html .= '<div class="rate-body"><h3 class="rate-name">' . e($r['name']) . '</h3>';
        if ($r['rate'] === null) {
            $html .= '<p class="rate-value none">' . e(t('rates.no_rate')) . '</p>';
        } else {
            $html .= '<p class="rate-value">' . e(fmt_money($r['rate'])) . ' <small>' . e(t('rates.per_kg')) . '</small></p>';
            if ($r['direction'] !== 'none') {
                $text = $r['direction'] === 'same'
                    ? t('rates.change_same')
                    : sprintf(t('rates.change_' . $r['direction']), fmt_money($r['change']));
                $html .= '<p class="rate-change ' . e($r['direction']) . '">' . rate_arrow_svg($r['direction'])
                       . '<span>' . e($text) . '</span></p>';
            }
        }
        $html .= '</div></article>';
    }
    return $html;
}

/** The ticker box used on the farmer's rates page and the accountant's page. */
function rate_ticker_html(): string
{
    $seconds = 30;
    $attrs = [
        'data-url'      => url('/api/rates.php'),
        'data-interval' => (string)$seconds,
        'data-per-kg'   => t('rates.per_kg'),
        'data-no-rate'  => t('rates.no_rate'),
        'data-up'       => t('rates.change_up'),
        'data-down'     => t('rates.change_down'),
        'data-same'     => t('rates.change_same'),
        'data-updated'  => t('rates.updated'),
        'data-failed'   => t('rates.refresh_failed'),
        'data-signed-out' => t('rates.signed_out'),
    ];
    $attrHtml = '';
    foreach ($attrs as $k => $v) {
        $attrHtml .= ' ' . $k . '="' . e($v) . '"';
    }
    return '<div class="rate-grid" id="rateTicker"' . $attrHtml . '>' . rate_cards_html(todays_rates()) . '</div>'
         . '<p class="rate-updated" id="tickerStatus" aria-live="polite">'
         . e(sprintf(t('rates.refresh_note'), $seconds)) . '</p>';
}
