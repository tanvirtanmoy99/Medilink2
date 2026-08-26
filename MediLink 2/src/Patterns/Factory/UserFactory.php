<?php

namespace App\Patterns\Factory;

use App\Models\AdminUser;
use App\Models\DoctorUser;
use App\Models\PatientUser;
use App\Models\User;
use InvalidArgumentException;

/**
 * FACTORY PATTERN
 *
 * Every place that turns a database row into a domain object (login,
 * dashboards, admin's user list, doctor search results) needs the exact
 * same role -> class decision. Centralising it here means adding a fourth
 * role later touches one file instead of every call site that does
 * `if ($row['role'] === 'doctor') { ... }`.
 *
 * $row is expected to be a `users` row LEFT JOINed with `patients` or
 * `doctors` (plus `specialties` for doctors) as appropriate — see
 * Services/AuthService and Services/DoctorService for the queries.
 */
class UserFactory
{
    public static function create(array $row): User
    {
        return match ($row['role']) {
            'patient' => new PatientUser(
                id: (int) $row['id'],
                name: $row['name'],
                email: $row['email'],
                phone: $row['phone'],
                status: $row['status'],
                dateOfBirth: $row['date_of_birth'] ?? null,
                gender: $row['gender'] ?? null,
                address: $row['address'] ?? null,
                bloodGroup: $row['blood_group'] ?? null,
            ),
            'doctor' => new DoctorUser(
                id: (int) $row['id'],
                name: $row['name'],
                email: $row['email'],
                phone: $row['phone'],
                status: $row['status'],
                specialtyId: (int) ($row['specialty_id'] ?? 0),
                specialtyName: $row['specialty_name'] ?? '',
                licenseNo: $row['license_no'] ?? '',
                bio: $row['bio'] ?? null,
                consultationFee: (float) ($row['consultation_fee'] ?? 0),
                availability: json_decode($row['availability_json'] ?? '[]', true) ?: [],
                verificationStatus: $row['verification_status'] ?? 'pending',
                ratingAvg: (float) ($row['rating_avg'] ?? 0),
            ),
            'admin' => new AdminUser(
                id: (int) $row['id'],
                name: $row['name'],
                email: $row['email'],
                phone: $row['phone'],
                status: $row['status'],
            ),
            default => throw new InvalidArgumentException("Unknown role: {$row['role']}"),
        };
    }
}
