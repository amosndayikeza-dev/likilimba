<?php

namespace App\Services;

use App\Repositories\UtilisateurRepository;

class UtilisateurService
{
    private UtilisateurRepository $repository;

    public function __construct()
    {
        $this->repository = new UtilisateurRepository();
    }

    public function getAllUsers(): array
    {
        return $this->repository->findAll();
    }

    public function getUserById(int $id): ?array
    {
        return $this->repository->findById($id);
    }

    /**
     * Recherche avancée avec pagination
     */
    public function searchUsers(string $search, string $sort, string $order, int $page, int $perPage): array
    {
        return $this->repository->searchUsers($search, $sort, $order, $page, $perPage);
    }

    public function createUser(array $data): int
    {
        if ($this->repository->findByEmail($data['email'])) {
            throw new \Exception("Un utilisateur avec cet email existe déjà.");
        }
        if ($this->repository->findByTelephone($data['telephone'])) {
            throw new \Exception("Un utilisateur avec ce téléphone existe déjà.");
        }
        $data['mot_de_passe'] = password_hash($data['mot_de_passe'], PASSWORD_BCRYPT);
        return $this->repository->create($data);
    }

    public function updateUser(int $id, array $data): bool
    {
        $current = $this->repository->findById($id);
        if (!$current) {
            throw new \Exception("Utilisateur introuvable.");
        }
        if (!empty($data['mot_de_passe'])) {
            $data['mot_de_passe'] = password_hash($data['mot_de_passe'], PASSWORD_BCRYPT);
        } else {
            unset($data['mot_de_passe']);
        }
        return $this->repository->update($id, $data);
    }

    public function deleteUser(int $id): bool
    {
        return $this->repository->delete($id);
    }
}
