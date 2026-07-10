<?php

namespace App\Enums;

enum MoyenPaiement: string
{
    case ESPECES = 'ESPECES';
    case MTN = 'MTN';
    case ORANGE = 'ORANGE';
    case BANQUE = 'BANQUE';
}
