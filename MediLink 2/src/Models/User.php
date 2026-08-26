<?php

namespace App\Models;

/**
 * Base domain object shared by all three account types. Kept deliberately
 * thin — it mirrors the `users` table plus behaviour that every role needs
 * (e.g. "where does this person land after login").
 */
abstract class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
        public readonly string $status,
    ) {
    }

    abstract public function role(): string;

    abstract public function dashboardPath(): string;
}
