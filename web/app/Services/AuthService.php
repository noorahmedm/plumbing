<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\AuthenticationException;
use App\Core\AuthorizationException;
use App\Core\Database;
use App\Core\Env;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Session;
use App\Core\ValidationException;
use App\Models\ApiToken;
use App\Models\SyncDevice;
use App\Models\User;
use App\Models\UserSession;

final class AuthService
{
    private User $users;
    private ApiToken $tokens;
    private UserSession $sessions;
    private SyncDevice $devices;

    public function __construct()
    {
        $this->users = new User();
        $this->tokens = new ApiToken();
        $this->sessions = new UserSession();
        $this->devices = new SyncDevice();
    }

    public function loginWeb(string $identifier, string $password, Request $request): array
    {
        $maxAttempts = (int) Env::get('LOGIN_MAX_ATTEMPTS', 5);
        $lockMinutes = (int) Env::get('LOGIN_LOCKOUT_MINUTES', 15);
        $ip = $request->ip();

        RateLimiter::ensureNotBlocked($identifier, $ip, $maxAttempts, $lockMinutes);

        $user = $this->users->findByIdentifier($identifier);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            RateLimiter::record($identifier, $ip, 'web', false);
            throw new AuthenticationException('Invalid username/email or password.');
        }

        if ((int) $user['is_active'] !== 1) {
            RateLimiter::record($identifier, $ip, 'web', false);
            throw new AuthorizationException('Your user account has been deactivated. Contact the business owner.');
        }

        RateLimiter::record($identifier, $ip, 'web', true);

        Session::regenerate();
        Session::set('auth_user_id', (int) $user['id']);
        $this->users->recordLogin((int) $user['id'], $ip);
        $this->sessions->start((int) $user['id'], session_id(), $ip, $request->userAgent());

        $permissions = $this->users->getPermissions((int) $user['role_id']);
        unset($user['password_hash']);
        Auth::setUser($user, $permissions);

        AuditService::log(
            'auth',
            'login_web',
            "User {$user['username']} logged in via Web",
            'user',
            (int) $user['id'],
            null,
            null,
            (int) $user['id'],
            (int) $user['business_id']
        );

        return $user;
    }

    public function logoutWeb(): void
    {
        $user = Auth::user();
        $sid = session_id();
        if ($sid !== '') {
            $this->sessions->close($sid);
        }
        if ($user !== null) {
            AuditService::log('auth', 'logout_web', "User {$user['username']} logged out from Web", 'user', (int) $user['id']);
        }
        Auth::clear();
        Session::destroy();
    }

    public function loginApiOwner(array $payload, Request $request): array
    {
        $identifier = (string) ($payload['identifier'] ?? '');
        $password = (string) ($payload['password'] ?? '');
        $deviceUuid = (string) ($payload['device_uuid'] ?? '');
        $deviceName = (string) ($payload['device_name'] ?? 'Android Device');

        $maxAttempts = (int) Env::get('LOGIN_MAX_ATTEMPTS', 5);
        $lockMinutes = (int) Env::get('LOGIN_LOCKOUT_MINUTES', 15);
        $ip = $request->ip();

        RateLimiter::ensureNotBlocked($identifier, $ip, $maxAttempts, $lockMinutes);

        $user = $this->users->findByIdentifier($identifier);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            RateLimiter::record($identifier, $ip, 'api', false);
            throw new AuthenticationException('Invalid credentials.');
        }

        if ((int) $user['is_active'] !== 1) {
            RateLimiter::record($identifier, $ip, 'api', false);
            throw new AuthorizationException('Account is deactivated.');
        }

        // Android mobile access is restricted strictly to the Business Owner
        if ((int) $user['is_owner'] !== 1) {
            RateLimiter::record($identifier, $ip, 'api', false);
            throw new AuthorizationException('Android mobile access is restricted to the business owner only.');
        }

        RateLimiter::record($identifier, $ip, 'api', true);

        return Database::transaction(function () use ($user, $deviceUuid, $deviceName, $payload, $ip) {
            $deviceId = $this->devices->registerOrTouch((int) $user['business_id'], (int) $user['id'], [
                'device_uuid' => $deviceUuid,
                'device_name' => $deviceName,
                'device_model' => $payload['device_model'] ?? null,
                'app_version' => $payload['app_version'] ?? null,
            ]);

            $plainToken = bin2hex(random_bytes(32));
            $ttlHours = max(1, (int) Env::get('API_TOKEN_TTL_HOURS', 720));
            $expiresAt = date('Y-m-d H:i:s', time() + ($ttlHours * 3600));

            $this->tokens->createToken(
                (int) $user['id'],
                $deviceId,
                'android-' . $deviceName,
                $plainToken,
                $expiresAt,
                'owner'
            );

            $this->users->recordLogin((int) $user['id'], $ip);

            AuditService::log(
                'auth',
                'login_api',
                "Owner {$user['username']} authenticated from device {$deviceName}",
                'sync_device',
                $deviceId,
                null,
                ['device_uuid' => $deviceUuid],
                (int) $user['id'],
                (int) $user['business_id']
            );

            unset($user['password_hash']);
            return [
                'token' => $plainToken,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt,
                'device_id' => $deviceId,
                'user' => $user,
                'permissions' => $this->users->getPermissions((int) $user['role_id']),
            ];
        });
    }

    public function authenticateSession(): bool
    {
        $userId = Session::get('auth_user_id');
        if (!is_int($userId) && !is_numeric($userId)) {
            return false;
        }

        $user = $this->users->findWithRole((int) $userId);
        if ($user === null || (int) $user['is_active'] !== 1) {
            Session::destroy();
            return false;
        }

        unset($user['password_hash']);
        $permissions = $this->users->getPermissions((int) $user['role_id']);
        Auth::setUser($user, $permissions);
        $this->sessions->touch(session_id());
        return true;
    }

    public function authenticateBearer(string $plainToken): array
    {
        $tokenRow = $this->tokens->findValidByPlainToken($plainToken);
        if ($tokenRow === null) {
            throw new AuthenticationException('Invalid or expired API token.');
        }

        if ($tokenRow['device_id'] !== null && (int) ($tokenRow['device_authorized'] ?? 0) !== 1) {
            throw new AuthorizationException('This mobile device is no longer authorized.');
        }

        $user = $this->users->findWithRole((int) $tokenRow['user_id']);
        if ($user === null || (int) $user['is_active'] !== 1) {
            throw new AuthenticationException('User account is inactive.');
        }

        $this->tokens->touch((int) $tokenRow['id']);
        unset($user['password_hash']);
        $permissions = $this->users->getPermissions((int) $user['role_id']);
        Auth::setUser($user, $permissions, (int) $tokenRow['id'], $tokenRow['device_id'] ? (int) $tokenRow['device_id'] : null);

        return $user;
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): void
    {
        $user = $this->users->findWithRole($userId);
        if ($user === null) {
            throw new AuthenticationException('User not found.');
        }
        if (!password_verify($currentPassword, $user['password_hash'])) {
            throw new ValidationException(['current_password' => 'Current password is incorrect.']);
        }
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->users->updatePassword($userId, $hash);
        AuditService::log('auth', 'password_changed', "Password changed for user {$user['username']}", 'user', $userId);
    }

    public function createPasswordResetToken(string $identifier): ?string
    {
        $user = $this->users->findByIdentifier($identifier);
        if ($user === null || (int) $user['is_active'] !== 1) {
            return null;
        }

        $plainToken = bin2hex(random_bytes(24));
        $hash = hash('sha256', $plainToken);
        $expiresAt = date('Y-m-d H:i:s', time() + 1800);

        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            INSERT INTO password_resets (user_id, token_hash, expires_at)
            VALUES (:user_id, :token_hash, :expires_at)
        ");
        $stmt->execute([
            'user_id' => $user['id'],
            'token_hash' => $hash,
            'expires_at' => $expiresAt,
        ]);

        AuditService::log(
            'auth',
            'password_reset_requested',
            "Password recovery requested for {$user['username']}",
            'user',
            (int) $user['id'],
            null,
            null,
            (int) $user['id'],
            (int) $user['business_id']
        );

        return $plainToken;
    }

    public function resetPasswordWithToken(string $plainToken, string $newPassword): void
    {
        $hash = hash('sha256', $plainToken);
        $pdo = Database::connection();

        $stmt = $pdo->prepare("
            SELECT * FROM password_resets
            WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW()
            LIMIT 1
        ");
        $stmt->execute(['hash' => $hash]);
        $reset = $stmt->fetch();

        if (!$reset) {
            throw new ValidationException(['token' => 'Reset token is invalid or has expired.']);
        }

        Database::transaction(function () use ($pdo, $reset, $newPassword): void {
            $this->users->updatePassword((int) $reset['user_id'], password_hash($newPassword, PASSWORD_DEFAULT));
            $upd = $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = :id");
            $upd->execute(['id' => $reset['id']]);
            AuditService::log(
                'auth',
                'password_reset_completed',
                'Password reset completed via recovery token',
                'user',
                (int) $reset['user_id'],
                null,
                null,
                (int) $reset['user_id']
            );
        });
    }
}
