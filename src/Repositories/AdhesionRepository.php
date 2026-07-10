<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class AdhesionRepository extends BaseRepository
{
    protected string $table = 'adhesions';
    protected array $searchableColumns = ['u.prenom', 'u.nom', 'u.email'];

    /**
     * Récupère les membres d'un groupe avec les informations utilisateur
     */
    public function findMembresByGroupe(int $groupeId): array
    {
        $sql = "SELECT a.*, 
                       u.prenom, u.nom, u.email, u.telephone,
                       u.created_at as user_created_at
                FROM {$this->table} a
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE a.groupe_id = :groupe_id
                ORDER BY a.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId]);
        return $stmt->fetchAll();
    }

    /**
     * Recherche avancée des membres d'un groupe
     */
    public function searchMembresByGroupe(int $groupeId, string $search = '', string $statut = '', string $role = '', string $sort = 'a.id', string $order = 'DESC', int $page = 1, int $perPage = 10): array
    {
        $whereClauses = ["a.groupe_id = :groupe_id"];
        $params = ['groupe_id' => $groupeId];

        // Recherche textuelle
        if (!empty($search)) {
            $searchTerm = '%' . $search . '%';
            $whereClauses[] = "(u.prenom LIKE :search OR u.nom LIKE :search OR u.email LIKE :search)";
            $params['search'] = $searchTerm;
        }

        // Filtre par statut
        if (!empty($statut)) {
            $whereClauses[] = "a.statut = :statut";
            $params['statut'] = $statut;
        }

        // Filtre par rôle
        if (!empty($role)) {
            $whereClauses[] = "a.role = :role";
            $params['role'] = $role;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $whereClauses);

        // Comptage total
        $countSql = "SELECT COUNT(*) as total 
                     FROM {$this->table} a
                     JOIN utilisateurs u ON a.utilisateur_id = u.id
                     $whereSql";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetch()['total'];

        // Pagination
        $offset = ($page - 1) * $perPage;
        $orderSql = "ORDER BY $sort $order";
        $limitSql = "LIMIT $offset, $perPage";

        $sql = "SELECT a.*, 
                       u.prenom, u.nom, u.email, u.telephone,
                       u.created_at as user_created_at
                FROM {$this->table} a
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                $whereSql
                $orderSql
                $limitSql";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'lastPage' => ceil($total / $perPage)
        ];
    }

    /**
     * Récupère les utilisateurs disponibles (non encore membres du groupe)
     */
    public function getAvailableUsers(int $groupeId, string $search = ''): array
    {
        $sql = "SELECT id, prenom, nom, email, telephone 
                FROM utilisateurs 
                WHERE id NOT IN (
                    SELECT utilisateur_id FROM adhesions WHERE groupe_id = :groupe_id AND statut != 'SORTANT'
                )";
        $params = ['groupe_id' => $groupeId];

        if (!empty($search)) {
            $sql .= " AND (prenom LIKE :search OR nom LIKE :search OR email LIKE :search)";
            $params['search'] = '%' . $search . '%';
        }

        $sql .= " ORDER BY nom, prenom LIMIT 20";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    

     public function findActifsByGroupe(int $groupeId): array
    {
        $sql = "SELECT a.*, u.prenom, u.nom, u.email, u.telephone, u.id as utilisateur_id
                FROM adhesions a
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE a.groupe_id = :groupe_id AND a.statut = 'ACTIF'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId]);
        return $stmt->fetchAll();
    }


    public function isAlreadyMember(int $utilisateurId, int $groupeId): bool
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} 
                WHERE utilisateur_id = :utilisateur_id 
                  AND groupe_id = :groupe_id 
                  AND statut != 'SORTANT'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'utilisateur_id' => $utilisateurId,
            'groupe_id' => $groupeId
        ]);
        return (int) $stmt->fetch()['total'] > 0;
    }
}