<?php

namespace App\Services;

use App\Repositories\AdhesionRepository;
use App\Repositories\UtilisateurRepository;

class AdhesionService
{
    private AdhesionRepository $adhesionRepo;
    private UtilisateurRepository $utilisateurRepo;

    public function __construct()
    {
        $this->adhesionRepo = new AdhesionRepository();
        $this->utilisateurRepo = new UtilisateurRepository();
    }

    /**
     * Récupère tous les membres d'un groupe
     */
    public function getMembresByGroupe(int $groupeId): array
    {
        return $this->adhesionRepo->findMembresByGroupe($groupeId);
    }

    /**
     * Récupère une adhésion avec ses détails utilisateur
     */
    public function getAdhesionById(int $adhesionId): ?array
    {
        $sql = "SELECT a.*, u.prenom, u.nom, u.email, u.telephone 
                FROM adhesions a
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE a.id = :id";
        $db = \App\Core\Database::getConnection();
        $stmt = $db->prepare($sql);
        $stmt->execute(['id' => $adhesionId]);
        $data = $stmt->fetch();
        return $data ?: null;
    }

    /**
     * Recherche avancée des membres d'un groupe
     */
    public function searchMembres(int $groupeId, string $search, string $statut, string $role, string $sort, string $order, int $page, int $perPage): array
    {
        return $this->adhesionRepo->searchMembresByGroupe($groupeId, $search, $statut, $role, $sort, $order, $page, $perPage);
    }

    /**
     * Récupère les utilisateurs disponibles pour un groupe
     */
    public function getAvailableUsers(int $groupeId, string $search = ''): array
    {
        return $this->adhesionRepo->getAvailableUsers($groupeId, $search);
    }

    /**
     * Ajoute un membre à un groupe
     */
    public function addMembre(int $groupeId, int $utilisateurId, string $role = 'MEMBRE'): int
    {
        // Vérifier si l'utilisateur est déjà membre
        if ($this->adhesionRepo->isAlreadyMember($utilisateurId, $groupeId)) {
            throw new \Exception("Cet utilisateur est déjà membre de ce groupe.");
        }

        // Vérifier que l'utilisateur existe
        $utilisateur = $this->utilisateurRepo->findById($utilisateurId);
        if (!$utilisateur) {
            throw new \Exception("Utilisateur introuvable.");
        }

        // Créer l'adhésion
        $data = [
            'utilisateur_id' => $utilisateurId,
            'groupe_id' => $groupeId,
            'role' => $role,
            'statut' => 'ACTIF'
        ];
        return $this->adhesionRepo->create($data);
    }

    /**
     * Met à jour une adhésion (statut ou rôle)
     */
    public function updateAdhesion(int $adhesionId, array $data): bool
    {
        $adhesion = $this->getAdhesionById($adhesionId);
        if (!$adhesion) {
            throw new \Exception("Adhésion introuvable.");
        }

        // Si le statut passe à SORTANT, on enregistre la date de sortie
        if (isset($data['statut']) && $data['statut'] === 'SORTANT') {
            $data['date_sortie'] = date('Y-m-d H:i:s');
        }

        return $this->adhesionRepo->update($adhesionId, $data);
    }

    /**
     * Supprime une adhésion
     */
    public function deleteAdhesion(int $adhesionId): bool
    {
        return $this->adhesionRepo->delete($adhesionId);
    }

    /**
     * Compte le nombre de membres actifs d'un groupe
     */
    public function countActifsByGroupe(int $groupeId): int
    {
        return $this->adhesionRepo->countWhere("groupe_id = :groupe_id AND statut = 'ACTIF'", ['groupe_id' => $groupeId]);
    }


    public function isAlreadyMember(int $utilisateurId, int $groupeId): bool
    {
        return $this->adhesionRepo->isAlreadyMember($utilisateurId, $groupeId);
    }
}