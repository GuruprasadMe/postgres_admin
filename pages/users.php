<?php
$pageTitle = 'Users & Roles';
$activeNav = 'users';
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/middleware.php';


if (!$auth->isLoggedIn()) {
    redirect('/phppgadmin/pages/dashboard.php');
}

$pg = getPgConnection();
if (!$pg) {
    flash('danger', 'Could not connect.');
    redirect('/phppgadmin/pages/dashboard.php');
}

$error = '';
$success = '';

// Handle role operations
if (isPost()) {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create_role') {
            $roleName = trim($_POST['role_name'] ?? '');
            $rolePassword = $_POST['role_password'] ?? '';
            $canLogin = !empty($_POST['can_login']);
            $isSuperuser = !empty($_POST['is_superuser']);
            $canCreateDb = !empty($_POST['can_createdb']);
            $canCreateRole = !empty($_POST['can_createrole']);

            if (empty($roleName)) {
                $error = 'Role name is required.';
            } else {
                $sql = "CREATE ROLE " . $pg->quoteIdentifier($roleName);
                $options = [];
                if ($canLogin) {
                    $options[] = 'LOGIN';
                    if ($rolePassword) {
                        $options[] = "PASSWORD " . $pg->getPdo()->quote($rolePassword);
                    }
                }
                if ($isSuperuser) $options[] = 'SUPERUSER';
                if ($canCreateDb) $options[] = 'CREATEDB';
                if ($canCreateRole) $options[] = 'CREATEROLE';

                if (!empty($options)) $sql .= ' ' . implode(' ', $options);
                $pg->query($sql);
                $success = "Role '$roleName' created successfully!";
            }
        } elseif ($action === 'drop_role') {
            $roleName = $_POST['role_name'] ?? '';
            $pg->query("DROP ROLE " . $pg->quoteIdentifier($roleName));
            $success = "Role '$roleName' dropped!";
        } elseif ($action === 'alter_password') {
            $roleName = $_POST['role_name'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            if ($newPassword) {
                $pg->query("ALTER ROLE " . $pg->quoteIdentifier($roleName) . " PASSWORD " . $pg->getPdo()->quote($newPassword));
                $success = "Password changed for '$roleName'!";
            }
        } elseif ($action === 'grant') {
            $roleName = $_POST['role_name'] ?? '';
            $privilege = $_POST['privilege'] ?? '';
            $onObject = $_POST['on_object'] ?? '';
            $objectName = trim($_POST['object_name'] ?? '');

            if ($privilege && $objectName) {
                $sql = "GRANT $privilege ON $onObject " . $pg->quoteIdentifier($objectName) . " TO " . $pg->quoteIdentifier($roleName);
                $pg->query($sql);
                $success = "Granted $privilege to '$roleName'!";
            }
        } elseif ($action === 'revoke') {
            $roleName = $_POST['role_name'] ?? '';
            $privilege = $_POST['privilege'] ?? '';
            $onObject = $_POST['on_object'] ?? '';
            $objectName = trim($_POST['object_name'] ?? '');

            if ($privilege && $objectName) {
                $sql = "REVOKE $privilege ON $onObject " . $pg->quoteIdentifier($objectName) . " FROM " . $pg->quoteIdentifier($roleName);
                $pg->query($sql);
                $success = "Revoked $privilege from '$roleName'!";
            }
        }
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}

// Get roles list
try {
    $roles = $pg->fetchAll(
        "SELECT r.rolname AS name,
                r.rolsuper AS is_superuser,
                r.rolcreatedb AS can_createdb,
                r.rolcreaterole AS can_createrole,
                r.rolcanlogin AS can_login,
                r.rolconnlimit AS conn_limit,
                r.rolvaliduntil AS valid_until,
                ARRAY(SELECT b.rolname FROM pg_catalog.pg_auth_members m
                      JOIN pg_catalog.pg_roles b ON m.roleid = b.oid
                      WHERE m.member = r.oid) AS member_of
         FROM pg_catalog.pg_roles r
         WHERE r.rolname !~ '^pg_'
         ORDER BY r.rolcanlogin DESC, r.rolname"
    );
} catch (Exception $e) {
    $roles = [];
    $error = $e->getMessage();
}

require_once APP_ROOT . '/includes/header.php';
?>

<div class="content-title d-flex justify-content-between align-items-center">
    <h5 class="mb-0"><i class="bi bi-people me-2"></i>PostgreSQL Users & Roles</h5>
    <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#createRoleForm">
        <i class="bi bi-plus-circle me-1"></i> Create Role
    </button>
</div>

<?php if ($error): ?>
<div class="alert alert-danger mt-3"><i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success mt-3"><i class="bi bi-check-circle me-1"></i> <?= e($success) ?></div>
<?php endif; ?>

<!-- Create Role Form -->
<div class="collapse mt-3" id="createRoleForm">
    <div class="card">
        <div class="card-header bg-light">
            <h6 class="mb-0">Create New Role</h6>
        </div>
        <div class="card-body">
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_role">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Role Name *</label>
                        <input type="text" class="form-control form-control-sm" name="role_name" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" class="form-control form-control-sm" name="role_password">
                    </div>
                    <div class="col-md-4 pt-4">
                        <div class="form-check form-check-inline">
                            <input type="checkbox" class="form-check-input" name="can_login" id="canLogin" checked>
                            <label class="form-check-label small" for="canLogin">Login</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="checkbox" class="form-check-input" name="is_superuser" id="isSuperuser">
                            <label class="form-check-label small" for="isSuperuser">Superuser</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="checkbox" class="form-check-input" name="can_createdb" id="canCreatedb">
                            <label class="form-check-label small" for="canCreatedb">CreateDB</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input type="checkbox" class="form-check-input" name="can_createrole" id="canCreaterole">
                            <label class="form-check-label small" for="canCreaterole">CreateRole</label>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> Create
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Roles Table -->
<div class="card mt-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 data-table">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Login</th>
                        <th>Superuser</th>
                        <th>CreateDB</th>
                        <th>CreateRole</th>
                        <th>Conn Limit</th>
                        <th>Valid Until</th>
                        <th>Member Of</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roles as $role): ?>
                    <tr>
                        <td class="fw-semibold">
                            <i class="bi bi-<?= $role['can_login'] ? 'person-fill text-primary' : 'people-fill text-secondary' ?> me-1"></i>
                            <?= e($role['name']) ?>
                        </td>
                        <td><?= $role['can_login'] ? '<i class="bi bi-check-circle text-success"></i>' : '<i class="bi bi-x-circle text-muted"></i>' ?></td>
                        <td><?= $role['is_superuser'] ? '<span class="badge bg-danger">Yes</span>' : '-' ?></td>
                        <td><?= $role['can_createdb'] ? '<i class="bi bi-check text-success"></i>' : '-' ?></td>
                        <td><?= $role['can_createrole'] ? '<i class="bi bi-check text-success"></i>' : '-' ?></td>
                        <td><?= $role['conn_limit'] == -1 ? 'Unlimited' : e($role['conn_limit']) ?></td>
                        <td class="small"><?= $role['valid_until'] ? e($role['valid_until']) : '-' ?></td>
                        <td class="small"><?= e(str_replace(['{', '}'], '', $role['member_of'])) ?: '-' ?></td>
                        <td class="text-end text-nowrap">
                            <!-- Change Password -->
                            <button class="btn btn-outline-warning btn-xs" data-bs-toggle="modal"
                                    data-bs-target="#passwordModal"
                                    onclick="document.getElementById('pw_role_name').value='<?= e($role['name']) ?>'">
                                <i class="bi bi-key"></i>
                            </button>
                            <!-- Drop -->
                            <?php if ($role['name'] !== 'postgres'): ?>
                            <form method="POST" class="d-inline"
                                  onsubmit="return confirm('Drop role <?= e($role['name']) ?>?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="drop_role">
                                <input type="hidden" name="role_name" value="<?= e($role['name']) ?>">
                                <button class="btn btn-outline-danger btn-xs"><i class="bi bi-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Password Modal -->
<div class="modal fade" id="passwordModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="alter_password">
                <input type="hidden" name="role_name" id="pw_role_name">
                <div class="modal-header">
                    <h6 class="modal-title">Change Password</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="password" class="form-control form-control-sm" name="new_password"
                           placeholder="New password" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Change</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once APP_ROOT . '/includes/footer.php'; ?>
