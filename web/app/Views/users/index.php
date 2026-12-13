<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$canManageUsers = Auth::can('users.manage');
$canManageDevices = Auth::can('devices.manage');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h4 fw-bold mb-1">Users, Roles &amp; Mobile Devices</h2>
        <p class="text-muted small mb-0">Manage staff access, granular role permissions, active sessions, and authorized mobile/API devices.</p>
    </div>
    <?php if ($canManageUsers): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="bi bi-person-plus me-1"></i> Add Staff User
        </button>
    <?php endif; ?>
</div>

<!-- Users Table -->
<div class="erp-card mb-4">
    <div class="erp-card-header">
        <span><i class="bi bi-people me-2 text-primary"></i>User Accounts</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <?php if ($canManageUsers): ?><th class="text-end">Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="fw-medium">
                        <?= View::e($u['full_name']) ?>
                        <?php if ((int) $u['is_owner'] === 1): ?>
                            <span class="badge text-bg-dark ms-1">Owner</span>
                        <?php endif; ?>
                    </td>
                    <td class="font-monospace small"><?= View::e($u['username']) ?></td>
                    <td class="small"><?= View::e($u['email']) ?></td>
                    <td><span class="badge text-bg-primary-subtle text-primary"><?= View::e($u['role_name']) ?></span></td>
                    <td>
                        <?php if ((int) $u['is_active'] === 1): ?>
                            <span class="badge text-bg-success">Active</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="small text-muted"><?= View::formatDate($u['last_login_at'], true) ?></td>
                    <?php if ($canManageUsers): ?>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal" data-bs-target="#editUserModal<?= (int) $u['id'] ?>">
                                Edit
                            </button>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Roles & Permissions -->
<div class="erp-card mb-4">
    <div class="erp-card-header">
        <span><i class="bi bi-shield-lock me-2 text-primary"></i>Roles &amp; Granular Permissions</span>
    </div>
    <div class="p-3">
        <div class="row g-3">
            <?php foreach ($roles as $role): ?>
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h3 class="h6 fw-bold mb-0"><?= View::e($role['name']) ?></h3>
                                <div class="small text-muted"><?= View::e($role['description'] ?? '') ?></div>
                            </div>
                            <span class="badge text-bg-light border"><?= (int) $role['permission_count'] ?> perms</span>
                        </div>
                        <?php if ($canManageUsers && $role['slug'] !== 'owner'): ?>
                            <form method="POST" action="<?= View::url('/users/roles/' . (int) $role['id'] . '/permissions') ?>">
                                <?= Csrf::field() ?>
                                <div class="row g-1 my-2" style="max-height:180px;overflow-y:auto;">
                                    <?php foreach ($permissions as $perm): ?>
                                        <div class="col-sm-6">
                                            <div class="form-check form-check-sm">
                                                <input class="form-check-input" type="checkbox"
                                                       name="permissions[]"
                                                       value="<?= (int) $perm['id'] ?>"
                                                       id="r<?= (int) $role['id'] ?>_p<?= (int) $perm['id'] ?>"
                                                       <?= in_array((int) $perm['id'], $role['permission_ids'], true) ? 'checked' : '' ?>>
                                                <label class="form-check-label small" for="r<?= (int) $role['id'] ?>_p<?= (int) $perm['id'] ?>">
                                                    <?= View::e($perm['name']) ?>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="submit" class="btn btn-sm btn-outline-primary mt-2">Update Permissions</button>
                            </form>
                        <?php else: ?>
                            <div class="small text-success mt-2"><i class="bi bi-check-circle me-1"></i>Full unrestricted access.</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Authorized Android Devices & Recent Sessions -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <span><i class="bi bi-phone me-2 text-primary"></i>Owner Android Devices</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Device</th>
                            <th>UUID</th>
                            <th>Status</th>
                            <th>Last Seen</th>
                            <?php if ($canManageDevices): ?><th></th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($devices)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No Android devices registered yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($devices as $dev): ?>
                            <tr>
                                <td class="small fw-medium"><?= View::e($dev['device_name']) ?></td>
                                <td class="small font-monospace text-muted"><?= View::e(substr($dev['device_uuid'], 0, 12)) ?>...</td>
                                <td>
                                    <?= (int) $dev['is_authorized'] === 1
                                        ? '<span class="badge text-bg-success">Authorized</span>'
                                        : '<span class="badge text-bg-danger">Revoked</span>' ?>
                                </td>
                                <td class="small text-muted"><?= View::formatDate($dev['last_seen_at'], true) ?></td>
                                <?php if ($canManageDevices): ?>
                                    <td class="text-end">
                                        <form method="POST" action="<?= View::url('/users/devices/' . (int) $dev['id'] . '/toggle') ?>">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="btn btn-sm <?= (int) $dev['is_authorized'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                                <?= (int) $dev['is_authorized'] === 1 ? 'Revoke' : 'Authorize' ?>
                                            </button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="erp-card-header">
                <span><i class="bi bi-activity me-2 text-primary"></i>Recent Login History</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>User</th>
                            <th>IP</th>
                            <th>Login Time</th>
                            <th>State</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($sessions as $sess): ?>
                        <tr>
                            <td class="small fw-medium"><?= View::e($sess['full_name']) ?></td>
                            <td class="small text-muted"><?= View::e($sess['ip_address']) ?></td>
                            <td class="small"><?= View::formatDate($sess['login_at'], true) ?></td>
                            <td>
                                <?= (int) $sess['is_active'] === 1
                                    ? '<span class="badge text-bg-success">Active</span>'
                                    : '<span class="badge text-bg-light border text-dark">Closed</span>' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if ($canManageUsers): ?>
<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= View::url('/users') ?>" class="modal-content needs-validation" novalidate>
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Add Staff User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Role *</label>
                        <select name="role_id" class="form-select" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?= (int) $role['id'] ?>"><?= View::e($role['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Initial Password (min 8 chars) *</label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modals -->
<?php foreach ($users as $u): ?>
<div class="modal fade" id="editUserModal<?= (int) $u['id'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="<?= View::url('/users/' . (int) $u['id'] . '/update') ?>" class="modal-content">
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Edit User: <?= View::e($u['username']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" class="form-control" value="<?= View::e($u['full_name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" value="<?= View::e($u['email']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= View::e($u['phone'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role_id" class="form-select" <?= (int) $u['is_owner'] === 1 ? 'disabled' : '' ?>>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= (int) $role['id'] ?>" <?= (int) $u['role_id'] === (int) $role['id'] ? 'selected' : '' ?>>
                                <?= View::e($role['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ((int) $u['is_owner'] === 1): ?>
                        <input type="hidden" name="role_id" value="<?= (int) $u['role_id'] ?>">
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label">Reset Password (optional)</label>
                    <input type="password" name="new_password" class="form-control" minlength="8" placeholder="Leave blank to keep current">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1"
                           id="active<?= (int) $u['id'] ?>" <?= (int) $u['is_active'] === 1 ? 'checked' : '' ?>
                           <?= (int) $u['is_owner'] === 1 ? 'disabled' : '' ?>>
                    <label class="form-check-label" for="active<?= (int) $u['id'] ?>">Active Account</label>
                    <?php if ((int) $u['is_owner'] === 1): ?>
                        <input type="hidden" name="is_active" value="1">
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
