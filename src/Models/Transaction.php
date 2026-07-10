<?php

namespace App\Models;

use App\Enums\StatutTransaction;
use DateTime;

abstract class Transaction
{
    protected ?int $id;
    protected int $groupeId;
    protected float $montant;
    protected DateTime $dateTransaction;
    protected string $description;
    protected StatutTransaction $statut;
    protected int $enregistrePar;

    // Getters / Setters
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getGroupeId(): int { return $this->groupeId; }
    public function setGroupeId(int $groupeId): void { $this->groupeId = $groupeId; }
    public function getMontant(): float { return $this->montant; }
    public function setMontant(float $montant): void { $this->montant = $montant; }
    public function getDateTransaction(): DateTime { return $this->dateTransaction; }
    public function setDateTransaction(DateTime $dateTransaction): void { $this->dateTransaction = $dateTransaction; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function getStatut(): StatutTransaction { return $this->statut; }
    public function setStatut(StatutTransaction $statut): void { $this->statut = $statut; }
    public function getEnregistrePar(): int { return $this->enregistrePar; }
    public function setEnregistrePar(int $enregistrePar): void { $this->enregistrePar = $enregistrePar; }
}
