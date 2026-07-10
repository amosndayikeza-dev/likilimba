<?php

namespace App\Models;

class Groupe
{
    private ?int $id;
    private int $organisationId;
    private string $nom;
    private string $statut;
    private string $dateCreation;
    private ?ParametresGroupe $parametres = null;

    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getOrganisationId(): int { return $this->organisationId; }
    public function setOrganisationId(int $organisationId): void { $this->organisationId = $organisationId; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    public function getDateCreation(): string { return $this->dateCreation; }
    public function setDateCreation(string $dateCreation): void { $this->dateCreation = $dateCreation; }

    public function getParametres(): ?ParametresGroupe { return $this->parametres; }
    public function setParametres(ParametresGroupe $parametres): void { $this->parametres = $parametres; }
}
