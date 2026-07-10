<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-history" style="color: var(--gold);"></i> Historique des cotisations</h2>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="/groupes/<?= $groupe['id'] ?>/cotisations" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <div style="margin-bottom: 20px; padding: 16px; background: var(--gray-100); border-radius: 8px;">
        <div style="display: flex; flex-wrap: wrap; gap: 16px;">
            <div><strong>Membre :</strong> <?= htmlspecialchars($adhesion['prenom'] . ' ' . $adhesion['nom']) ?></div>
            <div><strong>Email :</strong> <?= htmlspecialchars($adhesion['email']) ?></div>
            <div><strong>Total cotisé :</strong> <strong style="color: var(--primary);"><?= number_format($total, 0, ',', ' ') ?> F</strong></div>
        </div>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Montant</th>
                    <th>Moyen paiement</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cotisations)): ?>
                    <tr>
                        <td colspan="4" style="text-align:center; padding:40px; color: var(--gray-600);">
                            <i class="fas fa-inbox" style="font-size:24px; display:block; margin-bottom:10px;"></i>
                            Aucune cotisation enregistrée pour ce membre.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($cotisations as $c): ?>
                    <tr>
                        <td><strong>#<?= $c['id'] ?></strong></td>
                        <td><strong><?= number_format($c['montant'], 0, ',', ' ') ?> F</strong></td>
                        <td><span class="badge" style="background:#E8F5E9;color:#22543D;">
                            <?= htmlspecialchars($c['moyen_paiement']) ?>
                        </span></td>
                        <td><?= date('d/m/Y H:i', strtotime($c['date_transaction'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
