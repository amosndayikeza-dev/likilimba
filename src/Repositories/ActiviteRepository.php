<?php

namespace App\Repositories;

use App\Core\Database;

class ActiviteRepository
{
    public function getRecentActivities(int $limit = 5): array
    {
        $pdo = Database::getConnection();
        
        $sql = "(SELECT 
                    'Cotisation' as type,
                    CONCAT(u.prenom, ' ', u.nom) as membre,
                    c.montant,
                    c.date_transaction as date,
                    c.statut
                FROM cotisations c
                JOIN adhesions a ON c.adhesion_id = a.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE c.statut IN ('EFFECTUEE', 'EN_ATTENTE')
                )
                UNION ALL
                (SELECT 
                    'Rétribution' as type,
                    CONCAT(u.prenom, ' ', u.nom) as membre,
                    r.montant,
                    r.date_transaction as date,
                    r.statut
                FROM retributions r
                JOIN adhesions a ON r.adhesion_id = a.id
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE r.statut IN ('EFFECTUEE', 'EN_ATTENTE')
                )
                ORDER BY date DESC
                LIMIT :limit";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['limit' => $limit]);
        return $stmt->fetchAll();
    }
}
