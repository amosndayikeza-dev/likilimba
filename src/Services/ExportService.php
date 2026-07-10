<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class ExportService
{
    private CotisationService $cotisationService;
    private RetributionService $retributionService;
    private AdhesionService $adhesionService;
    private GroupeService $groupeService;
    private UtilisateurService $utilisateurService;

    public function __construct()
    {
        $this->cotisationService = new CotisationService();
        $this->retributionService = new RetributionService();
        $this->adhesionService = new AdhesionService();
        $this->groupeService = new GroupeService();
        $this->utilisateurService = new UtilisateurService();
    }

    // =============================================
    // EXPORTS PDF
    // =============================================

    /**
     * Export PDF : Relevé individuel d'un membre
     */
    public function exportMembreReleve(int $adhesionId): void
    {
        $adhesion = $this->adhesionService->getAdhesionById($adhesionId);
        if (!$adhesion) {
            throw new \Exception("Adhésion introuvable.");
        }

        $groupe = $this->groupeService->getGroupeById($adhesion['groupe_id']);
        $utilisateur = $this->utilisateurService->getUserById($adhesion['utilisateur_id']);

        // Récupérer les cotisations du membre
        $cotisations = $this->cotisationService->getCotisationsByAdhesion($adhesionId);
        $retributions = $this->retributionService->getRetributionsByAdhesion($adhesionId);

        $totalCotisations = array_sum(array_column($cotisations, 'montant'));
        $totalRetributions = array_sum(array_column($retributions, 'montant'));
        $solde = $totalCotisations - $totalRetributions;

        $html = $this->renderRelevePdf($utilisateur, $groupe, $cotisations, $retributions, $totalCotisations, $totalRetributions, $solde);
        $this->generatePdf($html, "Releve_{$utilisateur['prenom']}_{$utilisateur['nom']}.pdf");
    }

    /**
     * Export PDF : Liste des cotisations d'un groupe
     */
    public function exportCotisationsPdf(int $groupeId, array $filtres = []): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            throw new \Exception("Groupe introuvable.");
        }

        $cotisations = $this->cotisationService->getCotisationsByGroupe($groupeId, $filtres);
        $total = array_sum(array_column($cotisations, 'montant'));

        $html = $this->renderCotisationsPdf($groupe, $cotisations, $total);
        $this->generatePdf($html, "Cotisations_{$groupe['nom']}.pdf");
    }

    /**
     * Export PDF : Liste des rétributions d'un groupe
     */
    public function exportRetributionsPdf(int $groupeId, array $filtres = []): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            throw new \Exception("Groupe introuvable.");
        }

        $retributions = $this->retributionService->getRetributionsByGroupe($groupeId, $filtres);
        $total = array_sum(array_column($retributions, 'montant'));

        $html = $this->renderRetributionsPdf($groupe, $retributions, $total);
        $this->generatePdf($html, "Retributions_{$groupe['nom']}.pdf");
    }

    /**
     * Export PDF : État des dettes (membres impayés)
     */
    public function exportDettesPdf(int $groupeId): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            throw new \Exception("Groupe introuvable.");
        }

        $dettes = $this->getDettesByGroupe($groupeId);
        $totalDettes = array_sum(array_column($dettes, 'montant_du'));

        $html = $this->renderDettesPdf($groupe, $dettes, $totalDettes);
        $this->generatePdf($html, "Dettes_{$groupe['nom']}.pdf");
    }

    // =============================================
    // EXPORTS EXCEL
    // =============================================

    /**
     * Export Excel : Liste des membres d'un groupe
     */
    public function exportMembresExcel(int $groupeId): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            throw new \Exception("Groupe introuvable.");
        }

        $membres = $this->adhesionService->getMembresByGroupe($groupeId);
        $this->generateExcelMembres($groupe, $membres);
    }

    /**
     * Export Excel : Liste des cotisations d'un groupe
     */
    public function exportCotisationsExcel(int $groupeId, array $filtres = []): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            throw new \Exception("Groupe introuvable.");
        }

        $cotisations = $this->cotisationService->getCotisationsByGroupe($groupeId, $filtres);
        $this->generateExcelCotisations($groupe, $cotisations);
    }

    /**
     * Export Excel : Liste des rétributions d'un groupe
     */
    public function exportRetributionsExcel(int $groupeId, array $filtres = []): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            throw new \Exception("Groupe introuvable.");
        }

        $retributions = $this->retributionService->getRetributionsByGroupe($groupeId, $filtres);
        $this->generateExcelRetributions($groupe, $retributions);
    }

    /**
     * Export Excel : Rapport de caisse (résumé)
     */
    public function exportCaisseExcel(int $groupeId, string $dateDebut = '', string $dateFin = ''): void
    {
        $groupe = $this->groupeService->getGroupeById($groupeId);
        if (!$groupe) {
            throw new \Exception("Groupe introuvable.");
        }

        $data = $this->getCaisseData($groupeId, $dateDebut, $dateFin);
        $this->generateExcelCaisse($groupe, $data);
    }

    // =============================================
    // MÉTHODES PRIVÉES
    // =============================================

    /**
     * Génère un fichier PDF à partir d'un HTML
     */
    private function generatePdf(string $html, string $filename): void
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        echo $dompdf->output();
        exit;
    }

    /**
     * Génère un fichier Excel (XLSX)
     */
    private function generateExcel(Spreadsheet $spreadsheet, string $filename): void
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    // =============================================
    // RENDU HTML POUR PDF
    // =============================================

    private function renderRelevePdf(array $utilisateur, array $groupe, array $cotisations, array $retributions, float $totalCotisations, float $totalRetributions, float $solde): string
    {
        $html = $this->getPdfHeader();
        $html .= <<<HTML
        <h1 style="text-align:center; color:#22543D; border-bottom:2px solid #38A169; padding-bottom:10px;">
            Relevé individuel
        </h1>
        <div style="margin-bottom:20px;">
            <p><strong>Membre :</strong> {$utilisateur['prenom']} {$utilisateur['nom']}</p>
            <p><strong>Groupe :</strong> {$groupe['nom']}</p>
            <p><strong>Email :</strong> {$utilisateur['email']}</p>
            <p><strong>Téléphone :</strong> {$utilisateur['telephone']}</p>
        </div>
        <table style="width:100%; border-collapse:collapse; margin-bottom:20px;">
            <thead>
                <tr style="background:#38A169; color:white;">
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Type</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Montant (F)</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Date</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Statut</th>
                </tr>
            </thead>
            <tbody>
        HTML;

        foreach ($cotisations as $c) {
            $html .= <<<HTML
            <tr>
                <td style="padding:6px; border:1px solid #ddd;">Cotisation</td>
                <td style="padding:6px; border:1px solid #ddd; text-align:right;">{$c['montant']}</td>
                <td style="padding:6px; border:1px solid #ddd;">{$c['date_transaction']}</td>
                <td style="padding:6px; border:1px solid #ddd;">{$c['statut']}</td>
            </tr>
            HTML;
        }

        foreach ($retributions as $r) {
            $html .= <<<HTML
            <tr>
                <td style="padding:6px; border:1px solid #ddd;">Rétribution</td>
                <td style="padding:6px; border:1px solid #ddd; text-align:right;">{$r['montant']}</td>
                <td style="padding:6px; border:1px solid #ddd;">{$r['date_transaction']}</td>
                <td style="padding:6px; border:1px solid #ddd;">{$r['statut']}</td>
            </tr>
            HTML;
        }

        $html .= <<<HTML
            </tbody>
            <tfoot>
                <tr style="background:#F0FFF4; font-weight:bold;">
                    <td style="padding:8px; border:1px solid #ddd;">TOTAL COTISATIONS</td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right;">{$totalCotisations} F</td>
                    <td style="padding:8px; border:1px solid #ddd;"></td>
                    <td style="padding:8px; border:1px solid #ddd;"></td>
                </tr>
                <tr style="background:#FCE4EC; font-weight:bold;">
                    <td style="padding:8px; border:1px solid #ddd;">TOTAL RÉTRIBUTIONS</td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right;">{$totalRetributions} F</td>
                    <td style="padding:8px; border:1px solid #ddd;"></td>
                    <td style="padding:8px; border:1px solid #ddd;"></td>
                </tr>
                <tr style="background:#E8F5E9; font-weight:bold; font-size:16px;">
                    <td style="padding:8px; border:1px solid #ddd;">SOLDE</td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right; color:#22543D;">{$solde} F</td>
                    <td style="padding:8px; border:1px solid #ddd;"></td>
                    <td style="padding:8px; border:1px solid #ddd;"></td>
                </tr>
            </tfoot>
        </table>
        <p style="text-align:center; color:#718096; font-size:12px; margin-top:30px;">
            Généré le " . date('d/m/Y H:i') . " - Likilimba
        </p>
        HTML;

        $html .= $this->getPdfFooter();
        return $html;
    }

    private function renderCotisationsPdf(array $groupe, array $cotisations, float $total): string
    {
        $html = $this->getPdfHeader();
        $html .= <<<HTML
        <h1 style="text-align:center; color:#22543D; border-bottom:2px solid #38A169; padding-bottom:10px;">
            Liste des cotisations
        </h1>
        <p style="margin-bottom:20px;"><strong>Groupe :</strong> {$groupe['nom']} - <strong>Total :</strong> {$total} F</p>
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:#38A169; color:white;">
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Membre</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Montant</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Date</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Cycle</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Statut</th>
                </tr>
            </thead>
            <tbody>
        HTML;

        foreach ($cotisations as $c) {
            $html .= <<<HTML
            <tr>
                <td style="padding:6px; border:1px solid #ddd;">{$c['prenom']} {$c['nom']}</td>
                <td style="padding:6px; border:1px solid #ddd; text-align:right;">{$c['montant']} F</td>
                <td style="padding:6px; border:1px solid #ddd;">{$c['date_transaction']}</td>
                <td style="padding:6px; border:1px solid #ddd;">{$c['cycle_cotisation']}</td>
                <td style="padding:6px; border:1px solid #ddd;">{$c['statut']}</td>
            </tr>
            HTML;
        }

        $html .= <<<HTML
            </tbody>
            <tfoot>
                <tr style="background:#F0FFF4; font-weight:bold;">
                    <td style="padding:8px; border:1px solid #ddd;">TOTAL</td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right;">{$total} F</td>
                    <td style="padding:8px; border:1px solid #ddd;" colspan="3"></td>
                </tr>
            </tfoot>
        </table>
        <p style="text-align:center; color:#718096; font-size:12px; margin-top:30px;">
            Généré le " . date('d/m/Y H:i') . " - Likilimba
        </p>
        HTML;

        $html .= $this->getPdfFooter();
        return $html;
    }

    private function renderRetributionsPdf(array $groupe, array $retributions, float $total): string
    {
        // Similaire à renderCotisationsPdf
        $html = $this->getPdfHeader();
        $html .= <<<HTML
        <h1 style="text-align:center; color:#22543D; border-bottom:2px solid #38A169; padding-bottom:10px;">
            Liste des rétributions
        </h1>
        <p style="margin-bottom:20px;"><strong>Groupe :</strong> {$groupe['nom']} - <strong>Total :</strong> {$total} F</p>
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:#38A169; color:white;">
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Membre</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Montant</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Date</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Échéance</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Statut</th>
                </tr>
            </thead>
            <tbody>
        HTML;

        foreach ($retributions as $r) {
            $html .= <<<HTML
            <tr>
                <td style="padding:6px; border:1px solid #ddd;">{$r['prenom']} {$r['nom']}</td>
                <td style="padding:6px; border:1px solid #ddd; text-align:right;">{$r['montant']} F</td>
                <td style="padding:6px; border:1px solid #ddd;">{$r['date_transaction']}</td>
                <td style="padding:6px; border:1px solid #ddd;">{$r['date_echeance']}</td>
                <td style="padding:6px; border:1px solid #ddd;">{$r['statut']}</td>
            </tr>
            HTML;
        }

        $html .= <<<HTML
            </tbody>
            <tfoot>
                <tr style="background:#F0FFF4; font-weight:bold;">
                    <td style="padding:8px; border:1px solid #ddd;">TOTAL</td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right;">{$total} F</td>
                    <td style="padding:8px; border:1px solid #ddd;" colspan="3"></td>
                </tr>
            </tfoot>
        </table>
        <p style="text-align:center; color:#718096; font-size:12px; margin-top:30px;">
            Généré le " . date('d/m/Y H:i') . " - Likilimba
        </p>
        HTML;

        $html .= $this->getPdfFooter();
        return $html;
    }

    private function renderDettesPdf(array $groupe, array $dettes, float $totalDettes): string
    {
        $html = $this->getPdfHeader();
        $html .= <<<HTML
        <h1 style="text-align:center; color:#22543D; border-bottom:2px solid #E53E3E; padding-bottom:10px;">
            État des dettes
        </h1>
        <p style="margin-bottom:20px;"><strong>Groupe :</strong> {$groupe['nom']} - <strong>Total des dettes :</strong> {$totalDettes} F</p>
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:#E53E3E; color:white;">
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Membre</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Cotisations manquantes</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:left;">Montant dû</th>
                </tr>
            </thead>
            <tbody>
        HTML;

        foreach ($dettes as $d) {
            $html .= <<<HTML
            <tr>
                <td style="padding:6px; border:1px solid #ddd;">{$d['prenom']} {$d['nom']}</td>
                <td style="padding:6px; border:1px solid #ddd; text-align:center;">{$d['nb_impayes']}</td>
                <td style="padding:6px; border:1px solid #ddd; text-align:right;">{$d['montant_du']} F</td>
            </tr>
            HTML;
        }

        $html .= <<<HTML
            </tbody>
            <tfoot>
                <tr style="background:#FCE4EC; font-weight:bold;">
                    <td style="padding:8px; border:1px solid #ddd;">TOTAL</td>
                    <td style="padding:8px; border:1px solid #ddd;"></td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right; color:#E53E3E;">{$totalDettes} F</td>
                </tr>
            </tfoot>
        </table>
        <p style="text-align:center; color:#718096; font-size:12px; margin-top:30px;">
            Généré le " . date('d/m/Y H:i') . " - Likilimba
        </p>
        HTML;

        $html .= $this->getPdfFooter();
        return $html;
    }

    // =============================================
    // MÉTHODES POUR EXCEL
    // =============================================

    private function generateExcelMembres(array $groupe, array $membres): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Titre
        $sheet->setCellValue('A1', 'Membres du groupe : ' . $groupe['nom']);
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // En-têtes
        $headers = ['ID', 'Prénom', 'Nom', 'Email', 'Téléphone', 'Statut', 'Rôle', 'Date adhésion'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '3', $header);
            $sheet->getStyle($col . '3')->getFont()->setBold(true);
            $sheet->getStyle($col . '3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('38A169');
            $sheet->getStyle($col . '3')->getFont()->getColor()->setARGB('FFFFFF');
            $col++;
        }

        // Données
        $row = 4;
        foreach ($membres as $m) {
            $sheet->setCellValue('A' . $row, $m['id']);
            $sheet->setCellValue('B' . $row, $m['prenom']);
            $sheet->setCellValue('C' . $row, $m['nom']);
            $sheet->setCellValue('D' . $row, $m['email']);
            $sheet->setCellValue('E' . $row, $m['telephone']);
            $sheet->setCellValue('F' . $row, $m['statut']);
            $sheet->setCellValue('G' . $row, $m['role']);
            $sheet->setCellValue('H' . $row, $m['date_adhesion']);
            $row++;
        }

        // Auto-size columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $this->generateExcel($spreadsheet, "Membres_{$groupe['nom']}.xlsx");
    }

    private function generateExcelCotisations(array $groupe, array $cotisations): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Cotisations du groupe : ' . $groupe['nom']);
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headers = ['ID', 'Membre', 'Montant (F)', 'Date', 'Cycle', 'Statut', 'Moyen paiement'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '3', $header);
            $sheet->getStyle($col . '3')->getFont()->setBold(true);
            $sheet->getStyle($col . '3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('38A169');
            $sheet->getStyle($col . '3')->getFont()->getColor()->setARGB('FFFFFF');
            $col++;
        }

        $row = 4;
        foreach ($cotisations as $c) {
            $sheet->setCellValue('A' . $row, $c['id']);
            $sheet->setCellValue('B' . $row, $c['prenom'] . ' ' . $c['nom']);
            $sheet->setCellValue('C' . $row, $c['montant']);
            $sheet->setCellValue('D' . $row, $c['date_transaction']);
            $sheet->setCellValue('E' . $row, $c['cycle_cotisation']);
            $sheet->setCellValue('F' . $row, $c['statut']);
            $sheet->setCellValue('G' . $row, $c['moyen_paiement'] ?? 'N/A');
            $row++;
        }

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $this->generateExcel($spreadsheet, "Cotisations_{$groupe['nom']}.xlsx");
    }

    private function generateExcelRetributions(array $groupe, array $retributions): void
    {
        // Similaire à generateExcelCotisations
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Rétributions du groupe : ' . $groupe['nom']);
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headers = ['ID', 'Membre', 'Montant (F)', 'Date', 'Échéance', 'Statut'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '3', $header);
            $sheet->getStyle($col . '3')->getFont()->setBold(true);
            $sheet->getStyle($col . '3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('38A169');
            $sheet->getStyle($col . '3')->getFont()->getColor()->setARGB('FFFFFF');
            $col++;
        }

        $row = 4;
        foreach ($retributions as $r) {
            $sheet->setCellValue('A' . $row, $r['id']);
            $sheet->setCellValue('B' . $row, $r['prenom'] . ' ' . $r['nom']);
            $sheet->setCellValue('C' . $row, $r['montant']);
            $sheet->setCellValue('D' . $row, $r['date_transaction']);
            $sheet->setCellValue('E' . $row, $r['date_echeance']);
            $sheet->setCellValue('F' . $row, $r['statut']);
            $row++;
        }

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $this->generateExcel($spreadsheet, "Retributions_{$groupe['nom']}.xlsx");
    }

    private function generateExcelCaisse(array $groupe, array $data): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Rapport de caisse - ' . $groupe['nom']);
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        if (!empty($data['date_debut']) && !empty($data['date_fin'])) {
            $sheet->setCellValue('A2', 'Période : ' . $data['date_debut'] . ' - ' . $data['date_fin']);
            $sheet->mergeCells('A2:F2');
        }

        $row = 4;

        // Entrées
        $sheet->setCellValue('A' . $row, 'ENTRÉES (Cotisations)');
        $sheet->mergeCells('A' . $row . ':F' . $row);
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('E8F5E9');
        $row++;

        $headers = ['Date', 'Membre', 'Montant', 'Cycle', 'Statut'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . $row, $header);
            $sheet->getStyle($col . $row)->getFont()->setBold(true);
            $col++;
        }
        $row++;

        foreach ($data['entrees'] as $e) {
            $sheet->setCellValue('A' . $row, $e['date_transaction']);
            $sheet->setCellValue('B' . $row, $e['membre']);
            $sheet->setCellValue('C' . $row, $e['montant']);
            $sheet->setCellValue('D' . $row, $e['cycle_cotisation']);
            $sheet->setCellValue('E' . $row, $e['statut']);
            $row++;
        }

        $row++;
        $sheet->setCellValue('A' . $row, 'Total entrées : ' . $data['total_entrees'] . ' F');
        $sheet->mergeCells('A' . $row . ':C' . $row);
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row += 2;

        // Sorties
        $sheet->setCellValue('A' . $row, 'SORTIES (Rétributions)');
        $sheet->mergeCells('A' . $row . ':F' . $row);
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FCE4EC');
        $row++;

        $headers = ['Date', 'Membre', 'Montant', 'Échéance', 'Statut'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . $row, $header);
            $sheet->getStyle($col . $row)->getFont()->setBold(true);
            $col++;
        }
        $row++;

        foreach ($data['sorties'] as $s) {
            $sheet->setCellValue('A' . $row, $s['date_transaction']);
            $sheet->setCellValue('B' . $row, $s['membre']);
            $sheet->setCellValue('C' . $row, $s['montant']);
            $sheet->setCellValue('D' . $row, $s['date_echeance']);
            $sheet->setCellValue('E' . $row, $s['statut']);
            $row++;
        }

        $row++;
        $sheet->setCellValue('A' . $row, 'Total sorties : ' . $data['total_sorties'] . ' F');
        $sheet->mergeCells('A' . $row . ':C' . $row);
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);

        $row += 2;
        $sheet->setCellValue('A' . $row, 'SOLDE : ' . ($data['total_entrees'] - $data['total_sorties']) . ' F');
        $sheet->mergeCells('A' . $row . ':F' . $row);
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A' . $row)->getFont()->getColor()->setARGB('22543D');

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $this->generateExcel($spreadsheet, "Caisse_{$groupe['nom']}.xlsx");
    }

    // =============================================
    // TEMPLATES PDF
    // =============================================

    private function getPdfHeader(): string
    {
        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: 'DejaVu Sans', sans-serif; padding: 20px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { padding: 6px 8px; border: 1px solid #ddd; }
                th { background-color: #38A169; color: white; }
                .text-center { text-align: center; }
                .text-right { text-align: right; }
            </style>
        </head>
        <body>
        HTML;
    }

    private function getPdfFooter(): string
    {
        return <<<HTML
        </body>
        </html>
        HTML;
    }

    // =============================================
    // MÉTHODES D'ACQUISITION DE DONNÉES
    // =============================================

    private function getDettesByGroupe(int $groupeId): array
    {
        $sql = "SELECT 
                    u.id,
                    u.prenom,
                    u.nom,
                    COUNT(c.id) as nb_impayes,
                    COALESCE(SUM(c.montant), 0) as montant_du
                FROM utilisateurs u
                JOIN adhesions a ON u.id = a.utilisateur_id
                LEFT JOIN cotisations c ON a.id = c.adhesion_id AND c.statut = 'EN_ATTENTE'
                WHERE a.groupe_id = :groupe_id AND a.statut = 'ACTIF'
                GROUP BY u.id
                HAVING nb_impayes > 0
                ORDER BY montant_du DESC";
        $pdo = \App\Core\Database::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId]);
        return $stmt->fetchAll();
    }

    private function getCaisseData(int $groupeId, string $dateDebut = '', string $dateFin = ''): array
    {
        $pdo = \App\Core\Database::getConnection();

        // Construire la clause WHERE pour la période
        $where = "groupe_id = :groupe_id AND statut = 'EFFECTUEE'";
        $params = ['groupe_id' => $groupeId];
        if (!empty($dateDebut)) {
            $where .= " AND date_transaction >= :date_debut";
            $params['date_debut'] = $dateDebut . ' 00:00:00';
        }
        if (!empty($dateFin)) {
            $where .= " AND date_transaction <= :date_fin";
            $params['date_fin'] = $dateFin . ' 23:59:59';
        }

        // Entrées (cotisations)
        $sqlEntrees = "SELECT 
                            c.*,
                            CONCAT(u.prenom, ' ', u.nom) as membre
                        FROM cotisations c
                        JOIN adhesions a ON c.adhesion_id = a.id
                        JOIN utilisateurs u ON a.utilisateur_id = u.id
                        WHERE $where
                        ORDER BY c.date_transaction DESC";
        $stmt = $pdo->prepare($sqlEntrees);
        $stmt->execute($params);
        $entrees = $stmt->fetchAll();

        // Sorties (rétributions)
        $sqlSorties = "SELECT 
                            r.*,
                            CONCAT(u.prenom, ' ', u.nom) as membre
                        FROM retributions r
                        JOIN adhesions a ON r.adhesion_id = a.id
                        JOIN utilisateurs u ON a.utilisateur_id = u.id
                        WHERE $where
                        ORDER BY r.date_transaction DESC";
        $stmt = $pdo->prepare($sqlSorties);
        $stmt->execute($params);
        $sorties = $stmt->fetchAll();

        return [
            'entrees' => $entrees,
            'sorties' => $sorties,
            'total_entrees' => array_sum(array_column($entrees, 'montant')),
            'total_sorties' => array_sum(array_column($sorties, 'montant')),
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin
        ];
    }
}
