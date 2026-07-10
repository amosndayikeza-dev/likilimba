<?php

namespace App\Repositories;

use App\Core\BaseRepository;
use App\Models\Utilisateur;

class UtilisateurRepository extends BaseRepository
{
    protected string $table = 'utilisateurs';
    protected array $searchableColumns = ['prenom', 'nom', 'email', 'telephone'];

    public function searchUsers(string $search = '', string $sort = 'id', string $order = 'DESC', int $page = 1, int $perPage = 10): array
    {
        $filters = ['search' => $search];
        return $this->search($filters, $sort, $order, $page, $perPage, $this->searchableColumns);
    }

    public function findByIdObject(int $id): ?Utilisateur
    {
        $data = parent::findById($id);
        if (!$data) {
            return null;
        }
        return $this->hydrater($data);
    }

    public function findByEmail(string $email): ?Utilisateur
    {
        $data = $this->findBy('email', $email);
        if (!$data) {
            return null;
        }
        return $this->hydrater($data);
    }

    public function findByTelephone(string $telephone): ?Utilisateur
    {
        $data = $this->findBy('telephone', $telephone);
        if (!$data) {
            return null;
        }
        return $this->hydrater($data);
    }

    private function hydrater(array $data): Utilisateur
    {
        $utilisateur = new Utilisateur();
        $utilisateur->setId((int) $data['id']);
        $utilisateur->setPrenom($data['prenom']);
        $utilisateur->setNom($data['nom']);
        $utilisateur->setTelephone($data['telephone']);
        $utilisateur->setEmail($data['email']);
        $utilisateur->setMotDePasse($data['mot_de_passe']);
        $utilisateur->setGlobalRole($data['global_role'] ?? 'USER');
        $utilisateur->setCreatedAt($data['created_at']);
        return $utilisateur;
    }
}
