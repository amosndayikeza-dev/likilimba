<?php

namespace App\Models;

class Utilisateur
{
    private ?int $id;
    private string $prenom;
    private string $nom;
    private string $telephone;
    private string $email;
    private string $motDePasse; // Hashé
    private string $createdAt;
    private String $globalRole; // Ajouté pour le rôle global

    // Getters et Setters
    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getPrenom(): string { return $this->prenom; }
    public function setPrenom(string $prenom): void { $this->prenom = $prenom; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }

    public function getTelephone(): string { return $this->telephone; }
    public function setTelephone(string $telephone): void { $this->telephone = $telephone; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }

    public function getMotDePasse(): string { return $this->motDePasse; }
    public function setMotDePasse(string $motDePasse): void { $this->motDePasse = $motDePasse; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    // Méthode pour hasher le mot de passe avant de le stocker
    public function hasherMotDePasse(string $motDePasse): void
    {
        $this->motDePasse = password_hash($motDePasse, PASSWORD_BCRYPT);
    }

    // Vérifier un mot de passe en clair contre le hash stocké
    public function verifierMotDePasse(string $motDePasse): bool
    {
        return password_verify($motDePasse, $this->motDePasse);
    }

    public function getGlobalRole(): string { return $this->globalRole; }
    public function setGlobalRole(string $globalRole): void { $this->globalRole = $globalRole; }
}
