<?php

namespace App\Enums;

enum StatutTransaction: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case EFFECTUEE = 'EFFECTUEE';
    case ECHOUE = 'ECHOUE';
}
