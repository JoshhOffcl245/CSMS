<?php
const TICKET_STATUSES = [
    'pending'    => 'Pending',
    'diagnosing' => 'Diagnosing',
    'in_repair'  => 'In Repair',
    'ready'      => 'Ready for Pickup',
    'released'   => 'Released',
    'cancelled'  => 'Cancelled',
];

const PRIORITIES = ['low' => 'Low', 'normal' => 'Normal', 'urgent' => 'Urgent'];

const DEVICE_TYPES = ['Laptop', 'Desktop', 'Printer', 'Monitor', 'Smartphone', 'Tablet', 'Other'];

const ROLES = ['admin' => 'Admin', 'technician' => 'Technician'];

const PROOF_TYPES = [
    'image/jpeg'      => ['photo', 'jpg', 'image/jpeg'],
    'image/png'       => ['photo', 'png', 'image/png'],
    'image/webp'      => ['photo', 'webp', 'image/webp'],
    'video/mp4'       => ['video', 'mp4', 'video/mp4'],
    'video/x-m4v'     => ['video', 'mp4', 'video/mp4'],
    'video/webm'      => ['video', 'webm', 'video/webm'],
    'video/quicktime' => ['video', 'mov', 'video/quicktime'],
];

const PROOF_REQUIRED_STATUSES = ['ready', 'released'];

const MAX_PROOFS_PER_UPLOAD = 5;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function format_money(float|string|null $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

function format_date(?string $date, string $format = 'M j, Y'): string
{
    return $date ? date($format, strtotime($date)) : '—';
}

function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(TICKET_STATUSES[$status] ?? $status) . '</span>';
}

function priority_badge(string $priority): string
{
    return '<span class="priority priority-' . e($priority) . '">' . e(PRIORITIES[$priority] ?? $priority) . '</span>';
}

function is_overdue(array $ticket): bool
{
    $open = in_array($ticket['status'], ['pending', 'diagnosing', 'in_repair'], true);
    return $open && !empty($ticket['due_date']) && $ticket['due_date'] < date('Y-m-d');
}

function avatar(array $user, string $class = 'avatar'): string
{
    if (!empty($user['profile_photo'])) {
        return '<img class="' . e($class) . '" src="' . e(url('uploads/' . $user['profile_photo'])) . '" alt="">';
    }
    $initials = '';
    foreach (array_slice(explode(' ', trim($user['full_name'])), 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
    return '<span class="' . e($class) . '">' . e($initials) . '</span>';
}

function icon(string $name): string
{
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'ticket'    => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 11v2M13 17v2"/>',
        'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'laptop'    => '<rect x="4" y="4" width="16" height="11" rx="1.5"/><path d="M2 19h20l-2-4H4Z"/>',
        'wrench'    => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'pulse'     => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>',
        'moon'      => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'camera'    => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3Z"/><circle cx="12" cy="13" r="3.5"/>',
        'lock'      => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'play'      => '<path d="m7 4 13 8-13 8Z"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? '') . '</svg>';
}

function current_theme(): string
{
    return ($_COOKIE['csms_theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
}

function show_error_page(string $message, int $code = 500): never
{
    http_response_code($code);
    echo '<!doctype html><html lang="en" data-theme="' . current_theme() . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>Something went wrong</title>'
        . '<link rel="stylesheet" href="' . e(url('assets/css/style.css')) . '"></head>'
        . '<body class="error-body"><main class="card error-card"><p class="eyebrow">Error ' . $code . '</p>'
        . '<h1>Something went wrong</h1><p>' . e($message) . '</p>'
        . '<a class="btn btn-primary" href="' . e(url('index.php')) . '">Back to home</a></main></body></html>';
    exit;
}

function clean_input(array $source, array $fields): array
{
    $clean = [];
    foreach ($fields as $field) {
        $value = $source[$field] ?? '';
        $clean[$field] = is_string($value) ? trim($value) : '';
    }
    return $clean;
}

function get_id(string $key = 'id'): int
{
    return (int) filter_var($_GET[$key] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 0]]);
}

function is_valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function validate(array $data, array $rules): array
{
    $errors = [];

    foreach ($rules as $field => $fieldRules) {
        $value = (string) ($data[$field] ?? '');
        $label = ucfirst(str_replace(['_id', '_'], ['', ' '], $field));

        foreach ($fieldRules as $rule) {
            [$name, $param] = array_pad(explode(':', $rule, 2), 2, '');

            if ($name !== 'required' && $value === '') {
                continue;
            }

            $error = match ($name) {
                'required' => $value === '' ? "$label is required." : null,
                'max'      => mb_strlen($value) > (int) $param ? "$label must be $param characters or less." : null,
                'min'      => mb_strlen($value) < (int) $param ? "$label must be at least $param characters." : null,
                'email'    => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.',
                'phone'    => preg_match('/^(09|\+639)\d{9}$/', $value) ? null : 'Use a PH mobile number like 09171234567.',
                'username' => preg_match('/^[A-Za-z0-9_]{4,30}$/', $value) ? null : 'Use 4-30 letters, numbers or underscores.',
                'password' => preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $value) ? null : 'Use at least 8 characters with letters and numbers.',
                'money'    => is_numeric($value) && $value >= 0 && $value <= 999999.99 ? null : "$label must be an amount from 0 to 999,999.99.",
                'date'     => is_valid_date($value) ? null : "$label must be a valid date.",
                'in'       => in_array($value, explode(',', $param), true) ? null : "Select a valid $label.",
                default    => null,
            };

            if ($error !== null) {
                $errors[$field] = $error;
                break;
            }
        }
    }

    return $errors;
}

function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<small class="field-error">' . e($errors[$field]) . '</small>' : '';
}

function form_input(string $name, string $label, array $data, array $errors, string $type = 'text', string $attrs = ''): string
{
    $invalid = isset($errors[$name]) ? ' is-invalid' : '';
    return '<label class="field' . $invalid . '"><span>' . e($label) . '</span>'
        . '<input type="' . e($type) . '" name="' . e($name) . '" value="' . e($data[$name] ?? '') . '" ' . $attrs . '>'
        . field_error($errors, $name) . '</label>';
}

function form_select(string $name, string $label, array $options, array $data, array $errors, string $placeholder = ''): string
{
    $invalid = isset($errors[$name]) ? ' is-invalid' : '';
    $html = '<label class="field' . $invalid . '"><span>' . e($label) . '</span><select name="' . e($name) . '">';
    if ($placeholder !== '') {
        $html .= '<option value="">' . e($placeholder) . '</option>';
    }
    foreach ($options as $value => $text) {
        $selected = (string) $value === (string) ($data[$name] ?? '') ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $selected . '>' . e($text) . '</option>';
    }
    return $html . '</select>' . field_error($errors, $name) . '</label>';
}

function form_textarea(string $name, string $label, array $data, array $errors, string $attrs = ''): string
{
    $invalid = isset($errors[$name]) ? ' is-invalid' : '';
    return '<label class="field field-wide' . $invalid . '"><span>' . e($label) . '</span>'
        . '<textarea name="' . e($name) . '" rows="4" ' . $attrs . '>' . e($data[$name] ?? '') . '</textarea>'
        . field_error($errors, $name) . '</label>';
}

function delete_button(string $action, int $id, string $confirmText): string
{
    return '<form method="post" action="' . e($action) . '" class="inline" data-confirm="' . e($confirmText) . '">'
        . csrf_field() . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button type="submit" class="btn btn-sm btn-danger-ghost">Delete</button></form>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string) ($_POST['csrf_token'] ?? ''))) {
        log_error('CSRF token mismatch on ' . ($_SERVER['REQUEST_URI'] ?? ''));
        flash('error', 'Your session expired. Please try again.');
        redirect('pages/dashboard.php');
    }
}

function log_error(string $message, ?Throwable $e = null): void
{
    $detail = $e ? ' | ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine() : '';
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . $detail . ' | ' . ($_SERVER['REQUEST_URI'] ?? 'cli') . PHP_EOL;
    file_put_contents(LOG_DIR . '/error.log', $line, FILE_APPEND | LOCK_EX);
}

function log_activity(string $action, ?string $actor = null): void
{
    $actor ??= isset($_SESSION['user']) ? $_SESSION['user']['username'] . ' (' . $_SESSION['user']['role'] . ')' : 'guest';
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $actor . ' | ' . $action . ' | ' . ($_SERVER['REMOTE_ADDR'] ?? '-') . PHP_EOL;
    file_put_contents(LOG_DIR . '/activity.log', $line, FILE_APPEND | LOCK_EX);
}

function read_log_lines(string $file, int $limit = 200): array
{
    if (!is_readable($file)) {
        return [];
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return array_slice(array_reverse($lines), 0, $limit);
}

function upload_image(array $file, string $prefix): array
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Please choose an image to upload.'];
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Image is too large. Maximum size is 2 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed. Please try again.'];
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !isset($allowed[$info['mime']])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG or WEBP images are allowed.'];
    }

    $filename = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $filename)) {
        log_error('move_uploaded_file failed for ' . $filename);
        return ['ok' => false, 'error' => 'Upload failed. Please try again.'];
    }

    return ['ok' => true, 'filename' => $filename];
}

function ini_bytes(string $key): int
{
    $value = trim((string) ini_get($key));
    $number = (int) $value;
    $bytes = match (strtolower(substr($value, -1))) {
        'g'     => $number * 1024 ** 3,
        'm'     => $number * 1024 ** 2,
        'k'     => $number * 1024,
        default => $number,
    };
    return $bytes > 0 ? $bytes : PHP_INT_MAX;
}

function proof_size_limit(string $mediaType): int
{
    $serverLimit = min(ini_bytes('upload_max_filesize'), ini_bytes('post_max_size'));
    return min($mediaType === 'video' ? MAX_VIDEO_BYTES : MAX_PHOTO_BYTES, $serverLimit);
}

function format_bytes(int $bytes): string
{
    return $bytes >= 1024 ** 2 ? round($bytes / 1024 ** 2, 1) . ' MB' : max(1, round($bytes / 1024)) . ' KB';
}

function uploaded_files(array $field): array
{
    if (!isset($field['name']) || !is_array($field['name'])) {
        return [];
    }
    $files = [];
    foreach (array_keys($field['name']) as $i) {
        $file = [];
        foreach ($field as $key => $values) {
            $file[$key] = $values[$i];
        }
        if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
            $files[] = $file;
        }
    }
    return $files;
}

function upload_proof(array $file): array
{
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return ['ok' => false, 'error' => 'file is larger than the server allows.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'upload failed.'];
    }

    $detected = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(PROOF_TYPES[$detected])) {
        return ['ok' => false, 'error' => 'only JPG, PNG, WEBP photos or MP4, WEBM, MOV videos are allowed.'];
    }
    [$mediaType, $extension, $mime] = PROOF_TYPES[$detected];

    $limit = proof_size_limit($mediaType);
    if ($file['size'] > $limit) {
        return ['ok' => false, 'error' => "$mediaType is too large (max " . format_bytes($limit) . ').'];
    }
    if ($mediaType === 'photo' && @getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'photo is damaged or not a real image.'];
    }

    if (!is_dir(PROOF_DIR) && !mkdir(PROOF_DIR, 0755, true)) {
        log_error('Could not create proof folder');
        return ['ok' => false, 'error' => 'upload failed.'];
    }
    $fileName = 'proof_' . bin2hex(random_bytes(12)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], PROOF_DIR . '/' . $fileName)) {
        log_error('move_uploaded_file failed for ' . $fileName);
        return ['ok' => false, 'error' => 'upload failed.'];
    }

    return ['ok' => true, 'file_name' => $fileName, 'media_type' => $mediaType, 'mime_type' => $mime, 'file_size' => (int) $file['size']];
}

function proof_count(int $ticketId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM ticket_proofs WHERE ticket_id = ?');
    $stmt->execute([$ticketId]);
    return (int) $stmt->fetchColumn();
}

function find_record(string $table, int $id): ?array
{
    $allowedTables = ['users', 'customers', 'devices', 'services', 'tickets'];
    if (!in_array($table, $allowedTables, true) || $id < 1) {
        return null;
    }
    $stmt = db()->prepare("SELECT * FROM {$table} WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function is_duplicate(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? null) === 1062;
}

function generate_ticket_code(): string
{
    return 'CS-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

function handle_delete(string $table, string $label, string $redirectTo, ?callable $filesFor = null): never
{
    require_admin();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($redirectTo);
    }
    verify_csrf();

    $id = (int) ($_POST['id'] ?? 0);
    if (!find_record($table, $id)) {
        flash('error', "$label not found or already deleted.");
        redirect($redirectTo);
    }

    try {
        $files = $filesFor ? $filesFor($id) : [];
        db()->prepare("DELETE FROM {$table} WHERE id = ?")->execute([$id]);
        foreach ($files as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        log_activity("Deleted $label #$id");
        flash('success', "$label deleted.");
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) === 1451) {
            flash('error', "This $label cannot be deleted because other records still use it.");
        } else {
            log_error("Deleting $label #$id failed", $e);
            flash('error', "Could not delete the $label. Please try again.");
        }
    }
    redirect($redirectTo);
}

function ticket_list_sql(): string
{
    return 'SELECT t.id, t.ticket_code, t.status, t.priority, t.total_cost, t.date_received, t.due_date,
                   c.id AS customer_id, c.full_name AS customer_name, c.phone AS customer_phone,
                   d.device_type, d.brand, d.model, s.service_name, u.full_name AS technician_name
            FROM tickets t
            INNER JOIN devices d   ON d.id = t.device_id
            INNER JOIN customers c ON c.id = d.customer_id
            INNER JOIN services s  ON s.id = t.service_id
            LEFT JOIN users u      ON u.id = t.technician_id';
}

function ticket_filters(array $input, array $user): array
{
    $where = [];
    $params = [];

    $q = trim((string) ($input['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(t.ticket_code LIKE ? OR c.full_name LIKE ? OR d.brand LIKE ? OR d.model LIKE ?)';
        array_push($params, ...array_fill(0, 4, "%$q%"));
    }
    if (isset(TICKET_STATUSES[$input['status'] ?? ''])) {
        $where[] = 't.status = ?';
        $params[] = $input['status'];
    }
    if (isset(PRIORITIES[$input['priority'] ?? ''])) {
        $where[] = 't.priority = ?';
        $params[] = $input['priority'];
    }
    if (!empty($input['mine'])) {
        $where[] = 't.technician_id = ?';
        $params[] = $user['id'];
    }

    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}
