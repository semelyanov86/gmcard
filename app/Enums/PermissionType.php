<?php

declare(strict_types=1);

namespace App\Enums;

enum PermissionType: string
{
    case ACCESS_ADMIN = 'access admin';
    case MODERATE_PROMOS = 'moderate promos';
}
