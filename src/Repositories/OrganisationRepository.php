<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class OrganisationRepository extends BaseRepository
{
    protected string $table = 'organisations';
    protected array $searchableColumns = ['nom', 'email', 'telephone'];

    public function searchOrganisations(string $search = '', string $sort = 'id', string $order = 'DESC', int $page = 1, int $perPage = 10): array
    {
        $filters = ['search' => $search];
        return $this->search($filters, $sort, $order, $page, $perPage, $this->searchableColumns);
    }

   
}
