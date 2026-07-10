<?php

namespace App\Services;

use App\Repositories\GroupeRepository;
use App\Repositories\ParametresGroupeRepository;

class GroupeService
{
    private GroupeRepository $groupeRepo;
    private ParametresGroupeRepository $parametresRepo;

    public function __construct()
    {
        $this->groupeRepo = new GroupeRepository();
        $this->parametresRepo = new ParametresGroupeRepository();
    }

    public function getAllGroupes(): array
    {
        return $this->groupeRepo->findAll();
    }

    public function getGroupeById(int $id): ?array
    {
        $groupe = $this->groupeRepo->findById($id);
        if (!$groupe) return null;
        // Récupérer les paramètres associés
        $parametres = $this->parametresRepo->findByGroupe($id);
        if ($parametres) {
            $groupe['parametres'] = $parametres;
        }
        return $groupe;
    }

    public function searchGroupes(string $search, string $sort, string $order, int $page, int $perPage, array $filters = []): array
    {
        return $this->groupeRepo->searchGroupes($search, $sort, $order, $page, $perPage, $filters);
    }

    public function createGroupe(array $data, int $organisationId): int
{
    // 1. Création du groupe avec l'organisation_id fourni
    $groupeData = [
        'nom' => $data['nom'],
        'organisation_id' => $organisationId, // Plus de valeur par défaut
        'statut' => 'ACTIF'
    ];
    $groupeId = $this->groupeRepo->create($groupeData);

    // 2. Création des paramètres
    $paramData = [
        'groupe_id' => $groupeId,
        'montant_cotisation' => $data['montant_cotisation'],
        'frequence_cotisation' => $data['frequence'],
        'politique_retribution' => $data['politique_retribution'],
        'duree_cycle_retribution' => $data['duree_cycle']
    ];
    $this->parametresRepo->create($paramData);

    return $groupeId;
}

    public function updateGroupe(int $id, array $data): bool
    {
        // 1. Mise à jour du groupe
        $groupeData = [
            'nom' => $data['nom'],
            'statut' => $data['statut'] ?? 'ACTIF'
        ];
        $this->groupeRepo->update($id, $groupeData);

        // 2. Mise à jour des paramètres (on suppose qu'ils existent déjà)
        $paramData = [
            'montant_cotisation' => $data['montant_cotisation'],
            'frequence_cotisation' => $data['frequence'],
            'politique_retribution' => $data['politique_retribution'],
            'duree_cycle_retribution' => $data['duree_cycle']
        ];
        // On récupère l'ID des paramètres associés
        $param = $this->parametresRepo->findByGroupe($id);
        if ($param) {
            $this->parametresRepo->update($param['id'], $paramData);
        } else {
            // Si les paramètres n'existent pas encore (cas rare), on les crée
            $paramData['groupe_id'] = $id;
            $this->parametresRepo->create($paramData);
        }

        return true;
    }

    public function deleteGroupe(int $id): bool
    {
        // Supprimer d'abord les paramètres associés
        $param = $this->parametresRepo->findByGroupe($id);
        if ($param) {
            $this->parametresRepo->delete($param['id']);
        }
        // Puis supprimer le groupe
        return $this->groupeRepo->delete($id);
    }
}
