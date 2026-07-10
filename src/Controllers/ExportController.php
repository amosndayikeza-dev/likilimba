<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\AuthMiddleware;
use App\Services\ExportService;

class ExportController extends BaseController
{
    private ExportService $exportService;

    public function __construct()
    {
        AuthMiddleware::verifier();
        $this->exportService = new ExportService();
    }

    // =============================================
    // PDF EXPORTS
    // =============================================

    public function exportMembreReleve(int $id): void
    {
        try {
            $this->exportService->exportMembreReleve($id);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function exportCotisationsPdf(int $groupeId): void
    {
        try {
            $filtres = [];
            if (!empty($_GET['statut'])) {
                $filtres['statut'] = $_GET['statut'];
            }
            if (!empty($_GET['cycle'])) {
                $filtres['cycle'] = $_GET['cycle'];
            }
            $this->exportService->exportCotisationsPdf($groupeId, $filtres);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function exportRetributionsPdf(int $groupeId): void
    {
        try {
            $filtres = [];
            if (!empty($_GET['statut'])) {
                $filtres['statut'] = $_GET['statut'];
            }
            $this->exportService->exportRetributionsPdf($groupeId, $filtres);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function exportDettesPdf(int $groupeId): void
    {
        try {
            $this->exportService->exportDettesPdf($groupeId);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    // =============================================
    // EXCEL EXPORTS
    // =============================================

    public function exportMembresExcel(int $groupeId): void
    {
        try {
            $this->exportService->exportMembresExcel($groupeId);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function exportCotisationsExcel(int $groupeId): void
    {
        try {
            $filtres = [];
            if (!empty($_GET['statut'])) {
                $filtres['statut'] = $_GET['statut'];
            }
            if (!empty($_GET['cycle'])) {
                $filtres['cycle'] = $_GET['cycle'];
            }
            $this->exportService->exportCotisationsExcel($groupeId, $filtres);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function exportRetributionsExcel(int $groupeId): void
    {
        try {
            $filtres = [];
            if (!empty($_GET['statut'])) {
                $filtres['statut'] = $_GET['statut'];
            }
            $this->exportService->exportRetributionsExcel($groupeId, $filtres);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function exportCaisseExcel(int $groupeId): void
    {
        try {
            $dateDebut = $_GET['date_debut'] ?? '';
            $dateFin = $_GET['date_fin'] ?? '';
            $this->exportService->exportCaisseExcel($groupeId, $dateDebut, $dateFin);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }
}
