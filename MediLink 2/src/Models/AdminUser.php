<?php

namespace App\Models;

class AdminUser extends User
{
    public function role(): string
    {
        return 'admin';
    }

    public function dashboardPath(): string
    {
        return '/admin/dashboard.php';
    }
}
