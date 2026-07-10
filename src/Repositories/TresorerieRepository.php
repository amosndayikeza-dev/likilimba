<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class TresorerieRepository extends BaseRepository
{
    protected string $table = 'tresorerie';

    /**
     * Met à jour ou crée le solde d'un groupe
     */
    public function updateSolde(int $groupeId, float $montant): void
    {
        $sql = "INSERT INTO tresorerie (groupe_id, solde_actuel) 
                VALUES (:groupe_id, :solde) 
                ON DUPLICATE KEY UPDATE solde_actuel = :solde";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'groupe_id' => $groupeId,
            'solde' => $montant
        ]);
    }

    /**
     * Récupère le solde actuel d'un groupe
     */
    public function getSolde(int $groupeId): float
    {
        $sql = "SELECT solde_actuel FROM tresorerie WHERE groupe_id = :groupe_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId]);
        $row = $stmt->fetch();
        return $row ? (float) $row['solde_actuel'] : 0.0;
    }
}
