<?php

namespace App\Models;

use DateTime;

class Retribution extends Transaction
{
    private int $adhesionId;
    private DateTime $dateEcheance;
    private array $listeIdsCotisationsReference = [];

    public function getAdhesionId(): int { return $this->adhesionId; }
    public function setAdhesionId(int $adhesionId): void { $this->adhesionId = $adhesionId; }
    public function getDateEcheance(): DateTime { return $this->dateEcheance; }
    public function setDateEcheance(DateTime $dateEcheance): void { $this->dateEcheance = $dateEcheance; }
    public function getListeIdsCotisationsReference(): array { return $this->listeIdsCotisationsReference; }
    public function setListeIdsCotisationsReference(array $listeIds): void { $this->listeIdsCotisationsReference = $listeIds; }
}
