<?php

namespace App\Enums;

enum Role: string
{
    case SUPER_ADMIN = 'SUPER_ADMIN';
    case GERANT = 'GERANT';
    case MEMBRE = 'MEMBRE';
}
