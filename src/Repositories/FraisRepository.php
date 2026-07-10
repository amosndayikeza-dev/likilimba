<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class FraisRepository extends BaseRepository
{
    protected string $table = 'frais';

    /**
     * Total des frais effectués
     */
    public function getTotal(): float
    {
        return $this->sum('montant', "statut = 'EFFECTUEE'");
    }

    /**
     * Total des frais par groupe
     */
    public function getTotalByGroupe(int $groupeId): float
    {
        return $this->sum('montant', "groupe_id = :groupe_id AND statut = 'EFFECTUEE'", [
            'groupe_id' => $groupeId
        ]);
    }
}
