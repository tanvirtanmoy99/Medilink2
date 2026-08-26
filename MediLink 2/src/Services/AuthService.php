<?php

namespace App\Services;

use App\Patterns\Factory\UserFactory;
use App\Patterns\Singleton\Database;
use App\Models\User;
use PDO;

class AuthService
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->pdo();
    }

    /** @return array{success:bool,message:string} */
    public function registerPatient(string $name, string $email, string $password, string $phone): array
    {
        if ($this->emailExists($email)) {
            return ['success' => false, 'message' => 'An account with this email already exists.'];
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, phone) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'patient', $phone]);
            $userId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare('INSERT INTO patients (user_id) VALUES (?)')->execute([$userId]);
            $this->pdo->commit();

            return ['success' => true, 'message' => 'Account created. You can now log in.'];
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }

    /** @return array{success:bool,message:string} */
    public function registerDoctor(
        string $name,
        string $email,
        string $password,
        string $phone,
        int $specialtyId,
        string $licenseNo,
        string $bio,
        float $fee
    ): array {
        if ($this->emailExists($email)) {
            return ['success' => false, 'message' => 'An account with this email already exists.'];
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, phone) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'doctor', $phone]);
            $userId = (int) $this->pdo->lastInsertId();

            $this->pdo->prepare(
                'INSERT INTO doctors (user_id, specialty_id, license_no, bio, consultation_fee, availability_json, verification_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$userId, $specialtyId, $licenseNo, $bio, $fee, '{}', 'pending']);

            $this->pdo->prepare(
                'INSERT INTO doctor_verifications (doctor_id, status) VALUES (?, ?)'
            )->execute([$userId, 'pending']);

            $this->pdo->commit();

            return [
                'success' => true,
                'message' => 'Account created. An admin must verify your credentials before you can accept bookings.',
            ];
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }

    public function attemptLogin(string $email, string $password): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, $row['password_hash'])) {
            return null;
        }
        if ($row['status'] !== 'active') {
            return null;
        }

        $row = $this->attachRoleData($row);
        return UserFactory::create($row);
    }

    private function attachRoleData(array $row): array
    {
        if ($row['role'] === 'patient') {
            $stmt = $this->pdo->prepare('SELECT * FROM patients WHERE user_id = ?');
            $stmt->execute([$row['id']]);
            $profile = $stmt->fetch() ?: [];
            return array_merge($row, $profile);
        }

        if ($row['role'] === 'doctor') {
            $stmt = $this->pdo->prepare(
                'SELECT d.*, s.name AS specialty_name FROM doctors d
                 JOIN specialties s ON s.id = d.specialty_id WHERE d.user_id = ?'
            );
            $stmt->execute([$row['id']]);
            $profile = $stmt->fetch() ?: [];
            return array_merge($row, $profile);
        }

        return $row;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        return (bool) $stmt->fetch();
    }

    /** Serialisable form stored in $_SESSION['user'] — plain array, not the User object. */
    public function toSessionArray(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role(),
        ];
    }
}
