<?php

namespace App\Models;

class DoctorUser extends User
{
    public function __construct(
        int $id,
        string $name,
        string $email,
        ?string $phone,
        string $status,
        public readonly int $specialtyId,
        public readonly string $specialtyName,
        public readonly string $licenseNo,
        public readonly ?string $bio,
        public readonly float $consultationFee,
        public readonly array $availability,
        public readonly string $verificationStatus,
        public readonly float $ratingAvg,
    ) {
        parent::__construct($id, $name, $email, $phone, $status);
    }

    public function role(): string
    {
        return 'doctor';
    }

    public function dashboardPath(): string
    {
        return '/doctor/dashboard.php';
    }

    public function isVerified(): bool
    {
        return $this->verificationStatus === 'approved';
    }
}
