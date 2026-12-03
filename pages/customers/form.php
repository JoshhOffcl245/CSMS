<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();

// One form for both actions: no ?id creates a customer, ?id=5 edits customer 5.
$id = get_id();
$isEdit = $id > 0;
$errors = [];
$data = ['full_name' => '', 'phone' => '', 'email' => '', 'address' => ''];

if ($isEdit) {
    $customer = find_record('customers', $id);
    if (!$customer) {
        flash('error', 'Customer not found.');
        redirect('pages/customers/index.php');
    }
    foreach ($data as $field => $value) {
        $data[$field] = (string) $customer[$field];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = clean_input($_POST, array_keys($data));
    $errors = validate($data, [
        'full_name' => ['required', 'min:2', 'max:100'],
        'phone'     => ['required', 'phone'],
        'email'     => ['email', 'max:120'],
        'address'   => ['max:255'],
    ]);

    if (!$errors) {
        $params = [$data['full_name'], $data['phone'], $data['email'] ?: null, $data['address'] ?: null];
        try {
            if ($isEdit) {
                $params[] = $id;
                db()->prepare('UPDATE customers SET full_name = ?, phone = ?, email = ?, address = ? WHERE id = ?')->execute($params);
                log_activity("Updated customer #$id");
            } else {
                db()->prepare('INSERT INTO customers (full_name, phone, email, address) VALUES (?, ?, ?, ?)')->execute($params);
                $id = (int) db()->lastInsertId();
                log_activity("Added customer #$id ({$data['full_name']})");
            }
            flash('success', 'Customer saved.');
            redirect("pages/customers/view.php?id=$id");
        } catch (PDOException $e) {
            if (is_duplicate($e)) {
                $errors['email'] = 'Another customer already uses this email.';
            } else {
                log_error('Saving customer failed', $e);
                $errors['form'] = 'Could not save the customer. Please try again.';
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit customer' : 'New customer';
$activeNav = 'customers';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><a href="index.php">Customers</a> <?= icon('chevron-right') ?> <?= $isEdit ? 'Edit' : 'New' ?></p>
        <h1><?= e($pageTitle) ?></h1>
    </div>
</div>

<form method="post" class="card form-card" novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>

    <div class="form-grid">
        <?= form_input('full_name', 'Full name', $data, $errors, 'text', 'maxlength="100" placeholder="e.g. Maria Santos" autocomplete="name"') ?>
        <?= form_input('phone', 'Mobile number', $data, $errors, 'tel', 'maxlength="13" placeholder="09171234567"') ?>
        <?= form_input('email', 'Email (optional)', $data, $errors, 'email', 'maxlength="120" placeholder="name@example.com"') ?>
        <?= form_input('address', 'Address (optional)', $data, $errors, 'text', 'maxlength="255" placeholder="Street, barangay, city"') ?>
    </div>

    <div class="form-actions">
        <a class="btn btn-ghost" href="<?= $isEdit ? 'view.php?id=' . $id : 'index.php' ?>">Cancel</a>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Add customer' ?></button>
    </div>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
