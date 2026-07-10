<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class ParametresGroupeRepository extends BaseRepository
{
    protected string $table = 'parametres_groupe';

    public function findByGroupe(int $groupeId): ?array
    {
        return $this->findBy('groupe_id', (string)$groupeId);
    }
}
