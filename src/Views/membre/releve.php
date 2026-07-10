<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-file-alt" style="color: var(--gold);"></i> Mon relevé complet</h2>
        <a href="/dashboard" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <div class="stats-grid" style="margin-bottom:24px;">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Total cotisé</span>
                <strong class="stat-value"><?= number_format($total_cotisations, 0, ',', ' ') ?> F</strong>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Total rétributions</span>
                <strong class="stat-value"><?= number_format($total_retributions, 0, ',', ' ') ?> F</strong>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Solde</span>
                <strong class="stat-value" style="color:<?= $solde >= 0 ? 'var(--primary-dark)' : 'var(--danger)' ?>;">
                    <?= number_format($solde, 0, ',', ' ') ?> F
                </strong>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Groupes</span>
                <strong class="stat-value"><?= count($adhesions) ?></strong>
            </div>
        </div>
    </div>

    <div style="margin-bottom:16px; display:flex; flex-wrap:wrap; gap:8px;">
        <?php foreach ($adhesions as $a): ?>
            <span class="badge badge-success"><?= htmlspecialchars($a['groupe_nom']) ?></span>
        <?php endforeach; ?>
    </div>

    <div style="display:flex; gap:20px; flex-wrap:wrap;">
        <div style="flex:1; min-width:300px;">
            <h4 style="color:var(--primary-dark);"><i class="fas fa-coins"></i> Cotisations</h4>
            <?php if (empty($cotisations)): ?>
                <p style="color:var(--gray-600);">Aucune cotisation.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Groupe</th>
                                <th>Montant</th>
                                <th>Date</th>
                                <th>Cycle</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cotisations as $c): ?>
                                <tr>
                                    <td><?= htmlspecialchars($c['groupe_nom']) ?></td>
                                    <td><?= number_format($c['montant'], 0, ',', ' ') ?> F</td>
                                    <td><?= date('d/m/Y', strtotime($c['date_transaction'])) ?></td>
                                    <td><?= htmlspecialchars($c['cycle_cotisation'] ?? '-') ?></td>
                                    <td>
                                        <?php if ($c['statut'] === 'EFFECTUEE'): ?>
                                            <span class="badge badge-success">Payé</span>
                                        <?php elseif ($c['statut'] === 'EN_ATTENTE'): ?>
                                            <span class="badge badge-warning">En attente</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Échoué</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <div style="flex:1; min-width:300px;">
            <h4 style="color:var(--gold);"><i class="fas fa-hand-holding-usd"></i> Rétributions</h4>
            <?php if (empty($retributions)): ?>
                <p style="color:var(--gray-600);">Aucune rétribution.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Groupe</th>
                                <th>Montant</th>
                                <th>Date</th>
                                <th>Échéance</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($retributions as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['groupe_nom']) ?></td>
                                    <td><?= number_format($r['montant'], 0, ',', ' ') ?> F</td>
                                    <td><?= date('d/m/Y', strtotime($r['date_transaction'])) ?></td>
                                    <td><?= date('d/m/Y', strtotime($r['date_echeance'])) ?></td>
                                    <td>
                                        <?php if ($r['statut'] === 'EFFECTUEE'): ?>
                                            <span class="badge badge-success">Payé</span>
                                        <?php elseif ($r['statut'] === 'EN_ATTENTE'): ?>
                                            <span class="badge badge-warning">En attente</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Échoué</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
