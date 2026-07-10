<?php

namespace App\Models;

use App\Enums\MoyenPaiement;

class Cotisation extends Transaction
{
    private int $adhesionId;
    private MoyenPaiement $moyenPaiement;
    private string $cycleCotisation; // ex: "Janvier 2026"

    public function getAdhesionId(): int { return $this->adhesionId; }
    public function setAdhesionId(int $adhesionId): void { $this->adhesionId = $adhesionId; }
    public function getMoyenPaiement(): MoyenPaiement { return $this->moyenPaiement; }
    public function setMoyenPaiement(MoyenPaiement $moyenPaiement): void { $this->moyenPaiement = $moyenPaiement; }
    public function getCycleCotisation(): string { return $this->cycleCotisation; }
    public function setCycleCotisation(string $cycleCotisation): void { $this->cycleCotisation = $cycleCotisation; }
}
