<?php

namespace App\Enums;

enum RoleName: string
{
    case Owner = 'owner';
    case Dispatcher = 'dispatcher';
    case Technician = 'technician';
}
