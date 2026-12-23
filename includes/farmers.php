<?php
/**
 * includes/farmers.php
 * Farmer accounts and route assignment (FR-05, FR-06, FR-07).
 * Used by pages/accountant/farmers.php.
 *
 * A farmer is TWO rows that always go together:
 *   users    -> the login (name, username, password, phone, is_active)
 *   farmers  -> the profile (farmer code, NIC, address, bank details, route)
 * so every write that touches both runs inside one transaction: both rows are saved or neither.
 *
 * Rules this file follows:
 *  - Every query is a prepared statement (NFR-02). Passwords are stored with password_hash() (NFR-01).
 *  - Nothing is deleted: a farmer is archived (farmers.is_active = 0 AND users.is_active = 0),
 *    which also stops that farmer from signing in. Restoring turns both back on.
 *  - The farmer code (HL-1042 ...) is created by the system, never typed.
 *  - Validation happens here in PHP (NFR-04); the JavaScript checks are only a convenience.
 */
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../config/database.php';

// ---------- Reading ----------

/** Active routes for the route drop-down. */
function list_routes(): array
{
    return db()->query('SELECT id, name FROM routes WHERE is_active = 1 ORDER BY name')->fetchAll();
}

/**
 * Farmers for the table. $filters: q (text), route ('' = all, 'none' = no route, or a route id),
 * status ('all' | 'active' | 'archived').
 */
function list_farmers(array $filters = []): array
{
    $sql = 'SELECT f.id, f.farmer_code, f.nic, f.phone, f.is_active, f.route_id,
                   u.name, u.username, r.name AS route_name
            FROM farmers f
            JOIN users u ON u.id = f.user_id
            LEFT JOIN routes r ON r.id = f.route_id
            WHERE 1 = 1';
    $args = [];

    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $sql .= ' AND (u.name LIKE ? OR u.username LIKE ? OR f.farmer_code LIKE ? OR f.nic LIKE ? OR f.phone LIKE ?)';
        $like = '%' . $q . '%';
        array_push($args, $like, $like, $like, $like, $like);
    }
    $route = (string)($filters['route'] ?? '');
    if ($route === 'none') {
        $sql .= ' AND f.route_id IS NULL';
    } elseif ($route !== '' && ctype_digit($route)) {
        $sql .= ' AND f.route_id = ?';
        $args[] = (int)$route;
    }
    $status = (string)($filters['status'] ?? 'all');
    if ($status === 'active') {
        $sql .= ' AND f.is_active = 1';
    } elseif ($status === 'archived') {
        $sql .= ' AND f.is_active = 0';
    }
    $sql .= ' ORDER BY f.farmer_code';

    $stmt = db()->prepare($sql);
    $stmt->execute($args);
    return $stmt->fetchAll();
}

/** One farmer with everything the edit form needs, or null. */
function get_farmer(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT f.id, f.user_id, f.route_id, f.farmer_code, f.nic, f.phone, f.address, f.bank_name,
                f.bank_account, f.is_active, u.name, u.username
         FROM farmers f JOIN users u ON u.id = f.user_id WHERE f.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Number of farmers: total, active (for the line above the table). */
function farmer_counts(): array
{
    $row = db()->query('SELECT COUNT(*) AS total, COALESCE(SUM(is_active), 0) AS active FROM farmers')->fetch();
    return ['total' => (int)$row['total'], 'active' => (int)$row['active']];
}

/** The code the next new farmer will get: HL-<highest number so far + 1>. */
function next_farmer_code(): string
{
    $max = 1041;                                   // first code is HL-1042
    foreach (db()->query('SELECT farmer_code FROM farmers')->fetchAll() as $row) {
        if (preg_match('/^HL-(\d+)$/', $row['farmer_code'], $m) && (int)$m[1] > $max) {
            $max = (int)$m[1];
        }
    }
    return 'HL-' . ($max + 1);
}

// ---------- Validation ----------

/** Old NIC (9 digits + V or X) or new NIC (12 digits), upper-cased. Null if invalid. */
function parse_nic($raw): ?string
{
    $nic = strtoupper(trim((string)$raw));
    return preg_match('/^(\d{9}[VX]|\d{12})$/', $nic) ? $nic : null;
}

/** Sri Lankan phone: 0 + 9 digits (spaces and dashes are allowed when typing). Empty is allowed. */
function parse_phone($raw): ?string
{
    $phone = preg_replace('/[\s-]/', '', trim((string)$raw));
    return preg_match('/^0\d{9}$/', $phone) ? $phone : null;
}

/** A password needs 8+ characters with at least one letter and one digit. */
function password_ok(string $password): bool
{
    return strlen($password) >= 8 && strlen($password) <= 72
        && preg_match('/[A-Za-z]/', $password) && preg_match('/\d/', $password);
}

/**
 * Check the farmer form. Returns [$errors, $clean]; $errors is empty when everything is fine.
 * $editId = null for a new farmer (username and password are required),
 * or the farmer's id when editing (username cannot change; a blank password keeps the old one).
 */
function check_farmer_input(array $in, ?int $editId = null): array
{
    $errors = [];
    $clean  = [];
    $existing = $editId ? get_farmer($editId) : null;

    $clean['name'] = trim((string)($in['name'] ?? ''));
    $len = mb_strlen($clean['name']);
    if ($len < 2 || $len > 100) {
        $errors['name'] = t('farmers.err_name');
    }

    if ($existing) {
        $clean['username'] = $existing['username'];
    } else {
        $clean['username'] = strtolower(trim((string)($in['username'] ?? '')));
        if (!preg_match('/^[a-z0-9._]{4,30}$/', $clean['username'])) {
            $errors['username'] = t('farmers.err_username');
        } else {
            $stmt = db()->prepare('SELECT id FROM users WHERE username = ?');
            $stmt->execute([$clean['username']]);
            if ($stmt->fetch()) {
                $errors['username'] = t('farmers.err_username_taken');
            }
        }
    }

    $password = (string)($in['password'] ?? '');
    if (!$existing || $password !== '') {
        if (!password_ok($password)) {
            $errors['password'] = t('farmers.err_password');
        }
    }
    $clean['password'] = $password;

    $nic = parse_nic($in['nic'] ?? '');
    if ($nic === null) {
        $errors['nic'] = t('farmers.err_nic');
    } else {
        $stmt = db()->prepare('SELECT id FROM farmers WHERE nic = ? AND id <> ?');
        $stmt->execute([$nic, (int)$editId]);
        if ($stmt->fetch()) {
            $errors['nic'] = t('farmers.err_nic_taken');
        }
    }
    $clean['nic'] = $nic ?? '';

    $phoneRaw = trim((string)($in['phone'] ?? ''));
    $clean['phone'] = null;
    if ($phoneRaw !== '') {
        $phone = parse_phone($phoneRaw);
        if ($phone === null) {
            $errors['phone'] = t('farmers.err_phone');
        } else {
            $clean['phone'] = $phone;
        }
    }

    $clean['address'] = trim((string)($in['address'] ?? ''));
    if (mb_strlen($clean['address']) > 255) {
        $errors['address'] = t('farmers.err_address');
    }
    if ($clean['address'] === '') {
        $clean['address'] = null;
    }

    $bank = trim((string)($in['bank_name'] ?? ''));
    $acct = preg_replace('/\s/', '', trim((string)($in['bank_account'] ?? '')));
    if (mb_strlen($bank) > 100) {
        $errors['bank_name'] = t('farmers.err_bank_name');
    }
    if ($acct !== '' && !preg_match('/^\d{6,20}$/', $acct)) {
        $errors['bank_account'] = t('farmers.err_bank_account');
    }
    if ($acct !== '' && $bank === '' && !isset($errors['bank_name'])) {
        $errors['bank_name'] = t('farmers.err_bank_needed');
    }
    $clean['bank_name']    = $bank === '' ? null : $bank;
    $clean['bank_account'] = $acct === '' ? null : $acct;

    $route = (string)($in['route_id'] ?? '');
    $clean['route_id'] = null;
    if ($route !== '') {
        $stmt = db()->prepare('SELECT id FROM routes WHERE id = ? AND is_active = 1');
        $stmt->execute([(int)$route]);
        if (ctype_digit($route) && $stmt->fetch()) {
            $clean['route_id'] = (int)$route;
        } else {
            $errors['route_id'] = t('farmers.err_route');
        }
    }

    return [$errors, $clean];
}

// ---------- Writing ----------

/** Create the login and the profile together. Returns the new farmer's code. */
function add_farmer(array $c): string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO users (name, username, password_hash, role, phone, is_active) VALUES (?, ?, ?, ?, ?, 1)');
        $stmt->execute([$c['name'], $c['username'], password_hash($c['password'], PASSWORD_DEFAULT), 'farmer', $c['phone']]);
        $userId = (int)$pdo->lastInsertId();

        $code = next_farmer_code();
        $stmt = $pdo->prepare('INSERT INTO farmers (user_id, route_id, farmer_code, nic, phone, address, bank_name, bank_account, is_active)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');
        $stmt->execute([$userId, $c['route_id'], $code, $c['nic'], $c['phone'], $c['address'], $c['bank_name'], $c['bank_account']]);
        $pdo->commit();
        return $code;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Save changes to an existing farmer (login name and farmer code never change). */
function update_farmer(int $id, array $c): void
{
    $farmer = get_farmer($id);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
        $stmt->execute([$c['name'], $c['phone'], $farmer['user_id']]);
        if ($c['password'] !== '') {
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($c['password'], PASSWORD_DEFAULT), $farmer['user_id']]);
        }
        $stmt = $pdo->prepare('UPDATE farmers SET route_id = ?, nic = ?, phone = ?, address = ?, bank_name = ?, bank_account = ? WHERE id = ?');
        $stmt->execute([$c['route_id'], $c['nic'], $c['phone'], $c['address'], $c['bank_name'], $c['bank_account'], $id]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Archive (0) or restore (1) a farmer. Archiving also blocks their login. */
function set_farmer_active(int $id, int $active): void
{
    $farmer = get_farmer($id);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE farmers SET is_active = ? WHERE id = ?')->execute([$active, $id]);
        $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$active, $farmer['user_id']]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}
