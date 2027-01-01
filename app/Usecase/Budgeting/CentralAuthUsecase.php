<?php

namespace App\Usecase\Budgeting;

use App\Constants\UserConst;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class CentralAuthUsecase
{
    public function appCode(): string
    {
        return (string) env('CENTRAL_AUTH_APP_CODE', 'budgeting_rinonet');
    }

    public function isEnabled(): bool
    {
        return (bool) config('database.connections.central_auth.database');
    }

    /**
     * Authenticates against central_auth, verifies app access for budgeting_rinonet,
     * and syncs a local shadow row in budgeting_rino.users so all local foreign keys stay intact.
     */
    public function authenticateAndSyncShadow(string $login, string $password): ?User
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $identifier = mb_strtolower(trim($login));

        try {
            $central = DB::connection('central_auth');

            $centralUser = $central->table('users')
                ->whereNull('deleted_at')
                ->where('is_active', true)
                ->where(function ($q) use ($identifier) {
                    $q->whereRaw('LOWER(username) = ?', [$identifier])
                        ->orWhereRaw('LOWER(email) = ?', [$identifier]);
                })
                ->first();

            if (! $centralUser || ! Hash::check($password, (string) $centralUser->password)) {
                return null;
            }

            $appId = $central->table('apps')->where('code', $this->appCode())->value('id');
            $appAccess = $appId
                ? $central->table('user_app_access')
                    ->where('user_id', $centralUser->id)
                    ->where('app_id', $appId)
                    ->where('is_active', true)
                    ->first()
                : null;

            if (! $centralUser->is_superadmin && ! $appAccess) {
                return null;
            }

            $role = $appAccess->role ?? ($centralUser->is_superadmin ? 'superadmin' : 'admin');
            $roleDef = $appId
                ? $central->table('app_roles')
                    ->where('app_id', $appId)
                    ->where('role_code', $role)
                    ->first()
                : null;

            $roleLevel = $roleDef ? (int) $roleDef->access_level : (strtolower((string) $role) === 'superadmin' ? UserConst::SUPERADMIN : UserConst::ADMIN);
            $accessType = ($centralUser->is_superadmin || $roleLevel === UserConst::SUPERADMIN)
                ? UserConst::SUPERADMIN
                : UserConst::ADMIN;

            $permissions = $roleDef ? (json_decode((string) $roleDef->permissions, true) ?: []) : [];
            session([
                'central_role' => $role,
                'central_permissions' => $permissions,
            ]);

            $central->table('users')
                ->where('id', $centralUser->id)
                ->update(['last_login_at' => now()]);

            return $this->syncLocalShadow(
                username: (string) $centralUser->username,
                email: (string) $centralUser->email,
                passwordHash: (string) $centralUser->password,
                accessType: $accessType
            );
        } catch (\Throwable $e) {
            Log::error('CentralAuth authenticate failed: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Validasi ulang status aktif & muat ulang role/permissions dari central_auth
     * saat sesi baru bangun lewat cookie Remember-Me (auto-login).
     */
    public function refreshSessionFromCentral(User $localUser): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        try {
            $central = DB::connection('central_auth');
            $centralUser = $central->table('users')
                ->whereNull('deleted_at')
                ->where('is_active', true)
                ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $localUser->email)])
                ->first();

            if (! $centralUser) {
                return false;
            }

            $appId = $central->table('apps')->where('code', $this->appCode())->value('id');
            $appAccess = $appId
                ? $central->table('user_app_access')
                    ->where('user_id', $centralUser->id)
                    ->where('app_id', $appId)
                    ->where('is_active', true)
                    ->first()
                : null;

            if (! $centralUser->is_superadmin && ! $appAccess) {
                return false;
            }

            // Jika password di central_auth berubah (reset/ganti PW), putus sesi auto-login lama
            $expectedMarker = self::shadowPasswordMarker((string) $centralUser->password);
            $localPw = (string) $localUser->password;
            if (str_starts_with($localPw, '!central_auth_only!:') && ! hash_equals($expectedMarker, $localPw)) {
                return false;
            }

            $role = $appAccess->role ?? ($centralUser->is_superadmin ? 'superadmin' : 'admin');
            $roleDef = $appId
                ? $central->table('app_roles')
                    ->where('app_id', $appId)
                    ->where('role_code', $role)
                    ->first()
                : null;

            $permissions = $roleDef ? (json_decode((string) $roleDef->permissions, true) ?: []) : [];
            session([
                'central_role' => $role,
                'central_permissions' => $permissions,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Budgeting CentralAuth rehydrate warning: '.$e->getMessage());

            return true;
        }
    }

    /**
     * Verifikasi & konsumsi token impersonation sekali pakai dari Central Portal.
     */
    public function consumeImpersonationToken(string $plainToken): ?array
    {
        if (! $this->isEnabled() || strlen($plainToken) < 32) {
            return null;
        }

        try {
            $central = DB::connection('central_auth');
            $appId = $central->table('apps')->where('code', $this->appCode())->value('id');
            if (! $appId) {
                return null;
            }

            $tokenHash = hash('sha256', $plainToken);
            $now = now();

            $tokenRow = $central->table('impersonation_tokens')
                ->where('token_hash', $tokenHash)
                ->where('app_id', $appId)
                ->whereNull('used_at')
                ->where('expires_at', '>', $now)
                ->first();

            if (! $tokenRow) {
                return null;
            }

            $claimed = $central->table('impersonation_tokens')
                ->where('id', $tokenRow->id)
                ->whereNull('used_at')
                ->update(['used_at' => $now]);

            if ($claimed !== 1) {
                return null;
            }

            $centralUser = $central->table('users')
                ->where('id', $tokenRow->target_user_id)
                ->whereNull('deleted_at')
                ->where('is_active', true)
                ->first();

            if (! $centralUser) {
                return null;
            }

            $appAccess = $central->table('user_app_access')
                ->where('user_id', $centralUser->id)
                ->where('app_id', $appId)
                ->where('is_active', true)
                ->first();

            if (! $centralUser->is_superadmin && ! $appAccess) {
                return null;
            }

            $role = $appAccess->role ?? ($centralUser->is_superadmin ? 'superadmin' : 'admin');
            $roleDef = $central->table('app_roles')
                ->where('app_id', $appId)
                ->where('role_code', $role)
                ->first();

            $roleLevel = $roleDef ? (int) $roleDef->access_level : (strtolower((string) $role) === 'superadmin' ? UserConst::SUPERADMIN : UserConst::ADMIN);
            $accessType = ($centralUser->is_superadmin || $roleLevel === UserConst::SUPERADMIN)
                ? UserConst::SUPERADMIN
                : UserConst::ADMIN;

            $permissions = $roleDef ? (json_decode((string) $roleDef->permissions, true) ?: []) : [];

            $localUser = $this->syncLocalShadow(
                username: (string) $centralUser->username,
                email: (string) $centralUser->email,
                passwordHash: (string) $centralUser->password,
                accessType: $accessType
            );

            return [
                'user' => $localUser,
                'role' => $role,
                'permissions' => $permissions,
                'actor_username' => (string) $tokenRow->actor_username,
                'mode' => in_array($tokenRow->mode, ['readonly', 'write'], true) ? $tokenRow->mode : 'readonly',
            ];
        } catch (\Throwable $e) {
            Log::error('Budgeting impersonation consume failed: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Write-through from Budgeting RinoNet to central_auth:
     * - If username/email already exists in central_auth, attaches budgeting_rinonet access
     *   WITHOUT duplicating the account or overwriting their password.
     * - Otherwise creates the account in central_auth and grants budgeting_rinonet access.
     * Child apps NEVER grant global is_superadmin.
     */
    public function writeThroughUpsert(string $username, string $email, int $accessType, ?string $plainPassword = null): array
    {
        $cleanUser = trim($username);
        $cleanEmail = mb_strtolower(trim($email));
        $role = $accessType === UserConst::SUPERADMIN ? 'superadmin' : 'admin';
        $now = now();

        $central = DB::connection('central_auth');
        $appId = $central->table('apps')->where('code', $this->appCode())->value('id');

        if (! $appId) {
            throw new \RuntimeException("App code '{$this->appCode()}' belum terdaftar di central_auth.");
        }

        $existing = $central->table('users')
            ->whereNull('deleted_at')
            ->where(function ($q) use ($cleanUser, $cleanEmail) {
                $q->whereRaw('LOWER(username) = ?', [mb_strtolower($cleanUser)])
                    ->orWhereRaw('LOWER(email) = ?', [$cleanEmail]);
            })
            ->first();

        if ($existing) {
            $centralUserId = (int) $existing->id;
            $passwordHash = (string) $existing->password;
            $resolvedUsername = (string) $existing->username;
            $resolvedEmail = (string) $existing->email;
            $attached = true;
        } else {
            $passwordHash = Hash::make($plainPassword ?: UserConst::DEFAULT_PASSWORD);
            $centralUserId = (int) $central->table('users')->insertGetId([
                'username' => $cleanUser,
                'email' => $cleanEmail,
                'name' => $cleanUser,
                'password' => $passwordHash,
                'access_type' => UserConst::ADMIN,
                'is_superadmin' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $resolvedUsername = $cleanUser;
            $resolvedEmail = $cleanEmail;
            $attached = false;
        }

        $central->table('user_app_access')->updateOrInsert(
            ['user_id' => $centralUserId, 'app_id' => $appId],
            ['role' => $role, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]
        );

        return [
            'central_user_id' => $centralUserId,
            'username' => $resolvedUsername,
            'email' => $resolvedEmail,
            'password_hash' => $passwordHash,
            'attached_existing' => $attached,
        ];
    }

    public function revokeLocalAppAccess(string $email, string $username): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        try {
            $central = DB::connection('central_auth');
            $appId = $central->table('apps')->where('code', $this->appCode())->value('id');
            if (! $appId) {
                return;
            }

            $centralUserId = $central->table('users')
                ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])
                ->orWhereRaw('LOWER(username) = ?', [mb_strtolower(trim($username))])
                ->value('id');

            if ($centralUserId) {
                $central->table('user_app_access')
                    ->where('user_id', $centralUserId)
                    ->where('app_id', $appId)
                    ->update(['is_active' => false, 'updated_at' => now()]);
            }
        } catch (\Throwable $e) {
            Log::warning('CentralAuth revokeLocalAppAccess failed: '.$e->getMessage());
        }
    }

    public function syncPasswordToCentral(string $email, string $username, string $hashedPassword): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        try {
            DB::connection('central_auth')
                ->table('users')
                ->where(function ($q) use ($email, $username) {
                    $q->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])
                        ->orWhereRaw('LOWER(username) = ?', [mb_strtolower(trim($username))]);
                })
                ->update(['password' => $hashedPassword, 'updated_at' => now()]);
        } catch (\Throwable $e) {
            Log::warning('CentralAuth syncPasswordToCentral failed: '.$e->getMessage());
        }
    }

    public static function shadowPasswordMarker(string $centralPasswordHash): string
    {
        return '!central_auth_only!:'.substr(hash('sha256', $centralPasswordHash), 0, 16);
    }

    private function syncLocalShadow(string $username, string $email, string $passwordHash, int $accessType): User
    {
        $now = now();
        $shadowMarker = self::shadowPasswordMarker($passwordHash);
        $local = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($username)])
            ->first();

        if ($local) {
            DB::table('users')->where('id', $local->id)->update([
                'name' => $username,
                'email' => $email,
                'password' => $shadowMarker,
                'access_type' => $accessType,
                'is_active' => 1,
                'deleted_at' => null,
                'updated_at' => $now,
            ]);

            return User::findOrFail($local->id);
        }

        $newId = DB::table('users')->insertGetId([
            'name' => $username,
            'email' => $email,
            'password' => $shadowMarker,
            'access_type' => $accessType,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return User::findOrFail($newId);
    }
}
