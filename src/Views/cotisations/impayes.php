<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-exclamation-triangle" style="color: var(--gold);"></i> Suivi des impayés</h2>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="/groupes/<?= $groupe['id'] ?>/cotisations" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Retour aux cotisations
            </a>
            <a href="/groupes" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Retour aux groupes
            </a>
        </div>
    </div>

    <?php if (empty($impayes)): ?>
        <div style="text-align:center; padding:40px; color: var(--gray-600);">
            <i class="fas fa-check-circle" style="font-size:48px; color: var(--primary); display:block; margin-bottom:16px;"></i>
            <h3>Tous les membres sont à jour !</h3>
            <p>Aucun impayé n'a été détecté dans ce groupe.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Membre</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Total cotisé</th>
                        <th>Montant impayé</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($impayes as $impaye): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($impaye['prenom'] . ' ' . $impaye['nom']) ?></strong></td>
                        <td><?= htmlspecialchars($impaye['email']) ?></td>
                        <td><?= htmlspecialchars($impaye['telephone']) ?></td>
                        <td><?= number_format($impaye['total_cotise'], 0, ',', ' ') ?> F</td>
                        <td style="color: var(--danger); font-weight:600;">
                            <?= number_format($impaye['impaye'], 0, ',', ' ') ?> F
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            <a href="/groupes/<?= $groupe['id'] ?>/cotisations/creer" class="btn btn-primary" style="padding:4px 10px; font-size:11px;">
                                <i class="fas fa-hand-holding-usd"></i> Enregistrer paiement
                            </a>
                            <a href="/groupes/<?= $groupe['id'] ?>/membres/<?= $impaye['adhesion_id'] ?>/cotisations" class="btn btn-gold" style="padding:4px 10px; font-size:11px;">
                                <i class="fas fa-history"></i> Historique
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
