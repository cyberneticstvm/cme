<?php

namespace App\Auth;

use Illuminate\Auth\DatabaseUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use SensitiveParameter;

class DatabaseAdminProvider extends DatabaseUserProvider
{
    public const int MAX_PASSWORD_BYTES = 72;

    public static function supportsPassword(#[SensitiveParameter] string $password): bool
    {
        return strlen($password) <= self::MAX_PASSWORD_BYTES && ! str_contains($password, "\0");
    }

    public function retrieveById(mixed $identifier): ?Authenticatable
    {
        $adminId = filter_var($identifier, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $adminId === false ? null : parent::retrieveById($adminId);
    }

    /** @param array<string, mixed> $credentials */
    public function retrieveByCredentials(#[SensitiveParameter] array $credentials): ?Authenticatable
    {
        $user = parent::retrieveByCredentials($credentials);

        return $user !== null && $user->username === ($credentials['username'] ?? null) ? $user : null;
    }

    /** @param array<string, mixed> $credentials */
    public function validateCredentials(Authenticatable $user, #[SensitiveParameter] array $credentials): bool
    {
        $password = $credentials['password'] ?? null;

        return is_string($password) && self::supportsPassword($password) && parent::validateCredentials($user, $credentials);
    }

    /** @param array<string, mixed> $credentials */
    public function rehashPasswordIfRequired(Authenticatable $user, #[SensitiveParameter] array $credentials, bool $force = false): void
    {
        $previousHash = $user->getAuthPassword();
        if (! $force && ! $this->hasher->needsRehash($previousHash)) {
            return;
        }

        $password = $user->getAuthPasswordName();
        $replacementHash = $this->hasher->make($credentials['password']);
        $updated = $this->connection->table($this->table)
            ->where($user->getAuthIdentifierName(), $user->getAuthIdentifier())
            ->where($password, $previousHash)
            ->update([$password => $replacementHash]);

        if ($updated === 1) {
            $user->{$password} = $replacementHash;
        }
    }
}
