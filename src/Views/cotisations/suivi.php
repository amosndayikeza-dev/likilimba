<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-chart-line" style="color: var(--danger);"></i> Suivi des impayés</h2>
        <a href="/groupes/<?= $groupe['id'] ?>/cotisations" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <?php if (empty($suivi)): ?>
        <div style="text-align:center; padding:40px; color: var(--gray-600);">
            <i class="fas fa-check-circle" style="font-size:48px; color: var(--primary); display:block; margin-bottom:16px;"></i>
            <p>Aucun membre actif dans ce groupe.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Membre</th>
                        <th>Email</th>
                        <th>Total cotisé</th>
                        <th>Montant attendu</th>
                        <th>Dernier paiement</th>
                        <th>Retard (mois)</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($suivi as $m): ?>
                        <?php
                            $statutBadge = '';
                            switch ($m['statut']) {
                                case 'A_JOUR':
                                    $statutBadge = '<span class="badge badge-success">À jour</span>';
                                    break;
                                case 'RETARD':
                                    $statutBadge = '<span class="badge badge-warning">En retard</span>';
                                    break;
                                case 'IMPAYE_CRITIQUE':
                                    $statutBadge = '<span class="badge badge-danger">Imp. critique</span>';
                                    break;
                                case 'NON_PAYE':
                                    $statutBadge = '<span class="badge badge-danger">Jamais payé</span>';
                                    break;
                                default:
                                    $statutBadge = '<span class="badge badge-secondary">Inconnu</span>';
                            }
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($m['prenom'] . ' ' . $m['nom']) ?></strong></td>
                            <td><?= htmlspecialchars($m['email']) ?></td>
                            <td><?= number_format($m['total_cotise'], 0, ',', ' ') ?> F</td>
                            <td><?= number_format($m['montant_attendu'], 0, ',', ' ') ?> F</td>
                            <td><?= $m['derniere_cotisation'] ? date('d/m/Y', strtotime($m['derniere_cotisation'])) : 'Jamais' ?></td>
                            <td><?= $m['retard_mois'] >= 999 ? '∞' : $m['retard_mois'] ?></td>
                            <td><?= $statutBadge ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
