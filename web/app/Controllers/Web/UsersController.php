<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Core\Request;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\SyncDevice;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuditService;

final class UsersController extends Controller
{
    private User $users;
    private Role $roles;
    private SyncDevice $devices;

    public function __construct()
    {
        $this->users = new User();
        $this->roles = new Role();
        $this->devices = new SyncDevice();
    }

    public function index(Request $request): never
    {
        $bizId = Auth::businessId();
        $roles = $this->roles->listByBusiness($bizId);
        foreach ($roles as &$role) {
            $role['permission_ids'] = $this->roles->getRolePermissionIds((int) $role['id']);
        }
        unset($role);

        $this->view('users/index', [
            'title' => 'Users, Roles & Devices',
            'currentPath' => '/users',
            'users' => $this->users->listByBusiness($bizId),
            'roles' => $roles,
            'permissions' => $this->roles->allPermissions(),
            'sessions' => (new UserSession())->recentForBusiness($bizId, 15),
            'devices' => $this->devices->listByBusiness($bizId),
        ]);
    }

    public function store(Request $request): never
    {
        $data = Validator::make($request->all(), [
            'full_name' => 'required|min:2|max:120',
            'username' => 'required|alpha_dash|min:3|max:60',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|max:20',
            'role_id' => 'required|integer',
            'password' => 'required|min:8|max:120',
        ]);

        if ($this->users->existsUsernameOrEmail($data['username'], $data['email'])) {
            throw new ValidationException(['username' => 'Username or email is already registered.']);
        }

        $role = $this->roles->find((int) $data['role_id']);
        if ($role === null || (int) $role['business_id'] !== Auth::businessId()) {
            throw new ValidationException(['role_id' => 'Selected role is invalid.']);
        }

        $userId = $this->users->create([
            'business_id' => Auth::businessId(),
            'role_id' => (int) $data['role_id'],
            'full_name' => $data['full_name'],
            'username' => strtolower($data['username']),
            'email' => strtolower($data['email']),
            'phone' => $data['phone'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'is_owner' => $role['slug'] === 'owner' ? 1 : 0,
            'is_active' => 1,
        ]);

        AuditService::log(
            'users',
            'user_created',
            "Created user {$data['username']} ({$role['name']})",
            'user',
            $userId,
            null,
            ['username' => $data['username'], 'role' => $role['slug']]
        );

        Session::flash('success', "User '{$data['full_name']}' created successfully.");
        $this->redirect('/users');
    }

    public function update(Request $request, array $params): never
    {
        $id = (int) ($params['id'] ?? 0);
        $target = $this->users->findWithRole($id);
        if ($target === null || (int) $target['business_id'] !== Auth::businessId()) {
            Session::flash('danger', 'User not found.');
            $this->redirect('/users');
        }

        $data = Validator::make($request->all(), [
            'full_name' => 'required|min:2|max:120',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|max:20',
            'role_id' => 'required|integer',
        ]);

        $isActive = $request->input('is_active') ? 1 : 0;
        if ((int) $target['is_owner'] === 1 && $isActive === 0) {
            throw new ValidationException(['is_active' => 'Primary owner account cannot be deactivated.']);
        }

        if ($this->users->existsUsernameOrEmail($target['username'], $data['email'], $id)) {
            throw new ValidationException(['email' => 'Email address is already in use by another user.']);
        }

        $this->users->updateUser($id, [
            'role_id' => (int) $target['is_owner'] === 1 ? (int) $target['role_id'] : (int) $data['role_id'],
            'full_name' => $data['full_name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'],
            'is_active' => $isActive,
        ]);

        $newPass = trim((string) $request->input('new_password', ''));
        if ($newPass !== '') {
            if (strlen($newPass) < 8) {
                throw new ValidationException(['new_password' => 'New password must be at least 8 characters.']);
            }
            $this->users->updatePassword($id, password_hash($newPass, PASSWORD_DEFAULT));
        }

        AuditService::log(
            'users',
            'user_updated',
            "Updated user {$target['username']}",
            'user',
            $id,
            ['role_id' => $target['role_id'], 'is_active' => $target['is_active']],
            ['role_id' => (int) $data['role_id'], 'is_active' => $isActive]
        );

        Session::flash('success', "User '{$data['full_name']}' updated.");
        $this->redirect('/users');
    }

    public function updateRolePermissions(Request $request, array $params): never
    {
        $roleId = (int) ($params['id'] ?? 0);
        $role = $this->roles->find($roleId);
        if ($role === null || (int) $role['business_id'] !== Auth::businessId()) {
            Session::flash('danger', 'Role not found.');
            $this->redirect('/users');
        }
        if ($role['slug'] === 'owner') {
            Session::flash('warning', 'Owner role retains all permissions automatically.');
            $this->redirect('/users');
        }

        $permIds = $request->input('permissions', []);
        if (!is_array($permIds)) {
            $permIds = [];
        }

        Database::transaction(function () use ($roleId, $permIds, $role): void {
            $this->roles->syncPermissions($roleId, $permIds);
            AuditService::log(
                'users',
                'role_permissions_updated',
                "Updated permissions for role {$role['name']}",
                'role',
                $roleId,
                null,
                ['permission_count' => count($permIds)]
            );
        });

        Session::flash('success', "Permissions updated for {$role['name']}.");
        $this->redirect('/users');
    }

    public function toggleDevice(Request $request, array $params): never
    {
        $deviceId = (int) ($params['id'] ?? 0);
        $device = $this->devices->find($deviceId);
        if ($device === null || (int) $device['business_id'] !== Auth::businessId()) {
            Session::flash('danger', 'Device not found.');
            $this->redirect('/users');
        }

        $newAuth = ((int) $device['is_authorized']) === 1 ? false : true;
        Database::transaction(function () use ($deviceId, $newAuth, $device): void {
            $this->devices->setAuthorization($deviceId, $newAuth);
            if (!$newAuth) {
                (new \App\Models\ApiToken())->revokeAllForDevice($deviceId);
            }
            AuditService::log(
                'users',
                $newAuth ? 'device_authorized' : 'device_revoked',
                ($newAuth ? 'Authorized' : 'Revoked') . " Android device {$device['device_name']}",
                'sync_device',
                $deviceId
            );
        });

        Session::flash('success', 'Device authorization updated.');
        $this->redirect('/users');
    }

    public function auditLogs(Request $request): never
    {
        $module = $request->query('module');
        $logs = (new AuditLog())->latest(Auth::businessId(), 100, is_string($module) ? $module : null);

        $this->view('users/audit_logs', [
            'title' => 'System Audit Logs',
            'currentPath' => '/audit-logs',
            'logs' => $logs,
            'selectedModule' => $module,
        ]);
    }
}
