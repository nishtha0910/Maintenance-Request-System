<?php
require_once __DIR__ . '/includes/security_headers.php';
require_once __DIR__ . '/includes/session_security.php';
startApplicationSession();
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/user_roles.php';
require_once __DIR__ . '/includes/request_pagination.php';
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
if (!canAccessRole($_SESSION, 'admin')) { http_response_code(403); exit('Access denied.'); }
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST'); http_response_code(405); exit('Method not allowed.');
}
require_once __DIR__ . '/config/database.php';
$conn->set_charset('utf8mb4');
if (empty($_SESSION['users_csrf_token'])) $_SESSION['users_csrf_token'] = bin2hex(random_bytes(32));
$error = '';
$success = $_SESSION['users_success'] ?? '';
unset($_SESSION['users_success']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $rawId = $_POST['user_id'] ?? null;
    $role = $_POST['role'] ?? null;
    $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
    if (!is_string($token) || !hash_equals($_SESSION['users_csrf_token'], $token)) {
        http_response_code(403); $error = 'Invalid security token. Reload the page and try again.';
    } elseif (!$id || !is_string($role) || !in_array($role, ['tenant', 'admin'], true)) {
        http_response_code(422); $error = 'Choose a valid user and role.';
    } else {
        try {
            changeUserRole($conn, (int) $_SESSION['user_id'], $id, $role);
            $_SESSION['users_success'] = 'User role saved. If the role changed, the user must log in again.';
            header('Location: admin_users.php', true, 303); exit;
        } catch (DomainException $exception) {
            http_response_code($exception->getCode()); $error = $exception->getMessage();
        }
    }
}
$total = (int) $conn->query('SELECT COUNT(*) FROM users')->fetch_row()[0];
$paging = requestPagination($total, $_GET['page'] ?? 1);
$query = $conn->prepare('SELECT user_id, name, email, role FROM users ORDER BY user_id LIMIT ? OFFSET ?');
$query->bind_param('ii', $paging['perPage'], $paging['offset']);
$query->execute();
$users = $query->get_result()->fetch_all(MYSQLI_ASSOC);
$query->close();
function userHtml(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users - Maintenance Request System</title><link rel="stylesheet" href="assets/css/app.css?v=2"></head>
<body class="request-list">
<?php require __DIR__ . '/includes/site_header.php'; ?>
<main id="main-content">
<h1>Manage Users</h1>
<p>View accounts and choose who can manage maintenance requests. Administrators can view and update all requests.</p>
<p>You cannot remove your own administrator role. Users whose role changes must log in again.</p>
<?php if ($error): ?><p role="alert"><?= userHtml($error) ?></p><?php endif; ?>
<?php if ($success): ?><p role="status"><?= userHtml($success) ?></p><?php endif; ?>
<div class="user-management-list">
<?php foreach ($users as $user): $id = (int) $user['user_id']; ?>
<section class="user-management-card" aria-labelledby="user-<?= $id ?>">
<h2 id="user-<?= $id ?>"><?= userHtml($user['name']) ?></h2>
<p><?= userHtml($user['email']) ?></p>
<p>Current role: <?= $user['role'] === 'admin' ? 'Administrator' : 'Tenant' ?></p>
<?php if ($id === (int) $_SESSION['user_id']): ?>
<p>Your account — administrator access is protected.</p>
<?php else: ?>
<form method="post" action="admin_users.php">
<input type="hidden" name="csrf_token" value="<?= userHtml($_SESSION['users_csrf_token']) ?>">
<input type="hidden" name="user_id" value="<?= $id ?>">
<label for="role-<?= $id ?>">Role for <?= userHtml($user['name']) ?></label>
<select name="role" id="role-<?= $id ?>">
<option value="tenant" <?= $user['role'] === 'tenant' ? 'selected' : '' ?>>Tenant</option>
<option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
</select>
<button type="submit">Save role<span class="sr-only"> for <?= userHtml($user['name']) ?></span></button>
</form>
<?php endif; ?>
</section>
<?php endforeach; ?>
</div>
<nav aria-label="User list pages">
<?php if ($paging['page'] > 1): ?><a href="?page=<?= $paging['page'] - 1 ?>">Previous</a><?php endif; ?>
<span>Page <?= $paging['page'] ?> of <?= $paging['pages'] ?></span>
<?php if ($paging['page'] < $paging['pages']): ?><a href="?page=<?= $paging['page'] + 1 ?>">Next</a><?php endif; ?>
</nav>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
</body></html>
