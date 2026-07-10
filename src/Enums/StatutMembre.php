<?php

namespace App\Enums;

enum StatutMembre: string
{
    case ACTIF = 'ACTIF';
    case SUSPENDU = 'SUSPENDU';
    case SORTANT = 'SORTANT';
}
