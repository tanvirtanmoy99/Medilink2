<?php

namespace App\Models;

class PatientUser extends User
{
    public function __construct(
        int $id,
        string $name,
        string $email,
        ?string $phone,
        string $status,
        public readonly ?string $dateOfBirth,
        public readonly ?string $gender,
        public readonly ?string $address,
        public readonly ?string $bloodGroup,
    ) {
        parent::__construct($id, $name, $email, $phone, $status);
    }

    public function role(): string
    {
        return 'patient';
    }

    public function dashboardPath(): string
    {
        return '/patient/dashboard.php';
    }
}
