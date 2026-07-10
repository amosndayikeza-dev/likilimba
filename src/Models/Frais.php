<?php

namespace App\Models;

class Frais extends Transaction
{
    private ?int $adhesionId = null;
    private string $categorie; // FRAIS_GESTION, FRAIS_SYSTEME, etc.

    public function getAdhesionId(): ?int { return $this->adhesionId; }
    public function setAdhesionId(?int $adhesionId): void { $this->adhesionId = $adhesionId; }
    public function getCategorie(): string { return $this->categorie; }
    public function setCategorie(string $categorie): void { $this->categorie = $categorie; }
}
