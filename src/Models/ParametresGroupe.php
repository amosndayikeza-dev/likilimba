<?php

namespace App\Models;

use App\Enums\PolitiqueRetribution;

class ParametresGroupe
{
    private ?int $id;
    private int $groupeId;
    private float $montantCotisation;
    private string $frequenceCotisation;
    private PolitiqueRetribution $politiqueRetribution;
    private int $dureeCycleRetribution;
    private string $dateModification;

    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getGroupeId(): int { return $this->groupeId; }
    public function setGroupeId(int $groupeId): void { $this->groupeId = $groupeId; }

    public function getMontantCotisation(): float { return $this->montantCotisation; }
    public function setMontantCotisation(float $montant): void { $this->montantCotisation = $montant; }

    public function getFrequenceCotisation(): string { return $this->frequenceCotisation; }
    public function setFrequenceCotisation(string $freq): void { $this->frequenceCotisation = $freq; }

    public function getPolitiqueRetribution(): PolitiqueRetribution { return $this->politiqueRetribution; }
    public function setPolitiqueRetribution(PolitiqueRetribution $politique): void { $this->politiqueRetribution = $politique; }

    public function getDureeCycleRetribution(): int { return $this->dureeCycleRetribution; }
    public function setDureeCycleRetribution(int $duree): void { $this->dureeCycleRetribution = $duree; }

    public function getDateModification(): string { return $this->dateModification; }
    public function setDateModification(string $date): void { $this->dateModification = $date; }
}
