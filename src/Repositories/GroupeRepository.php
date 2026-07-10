<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class GroupeRepository extends BaseRepository
{
    protected string $table = 'groupes';
    protected array $searchableColumns = ['nom'];

    public function countActifs(): int
    {
        return $this->countWhere("statut = 'ACTIF'");
    }

    /**
     * Recherche avancée avec filtres, tri et pagination
     */
    public function searchGroupes(string $search = '', string $sort = 'id', string $order = 'DESC', int $page = 1, int $perPage = 10, array $filters = []): array
    {
        $filters['search'] = $search;
        return $this->search($filters, $sort, $order, $page, $perPage, $this->searchableColumns);
    }
}
