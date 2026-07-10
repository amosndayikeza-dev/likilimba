<!-- Filtre par groupe -->
<div class="card" style="margin-bottom:24px;">
    <form method="GET" action="/dashboard" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        <label for="groupe_id" style="font-weight:600; color:var(--gray-800);">Filtrer par groupe :</label>
        <select name="groupe_id" id="groupe_id" class="form-control" style="flex:1; min-width:150px;">
            <option value="0" <?= $groupeSelectionne == 0 ? 'selected' : '' ?>>Tous les groupes</option>
            <?php foreach ($groupes as $g): ?>
                <option value="<?= $g['id'] ?>" <?= $groupeSelectionne == $g['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($g['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filtrer</button>
        <?php if ($groupeSelectionne > 0): ?>
            <a href="/dashboard" class="btn btn-outline"><i class="fas fa-times"></i> Réinitialiser</a>
        <?php endif; ?>
    </form>
</div>

<!-- Cartes de statistiques -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background:#E8F5E9; color:var(--primary);">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-info">
            <span class="stat-label">Utilisateurs</span>
            <strong class="stat-value"><?= number_format($stats['total_users'] ?? 0) ?></strong>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#E3F2FD; color:#0284C7;">
            <i class="fas fa-user-check"></i>
        </div>
        <div class="stat-info">
            <span class="stat-label">Membres actifs</span>
            <strong class="stat-value"><?= number_format($stats['membres_actifs'] ?? 0) ?></strong>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#FEFCBF; color:var(--gold);">
            <i class="fas fa-layer-group"></i>
        </div>
        <div class="stat-info">
            <span class="stat-label">Groupes</span>
            <strong class="stat-value"><?= number_format($stats['total_groupes'] ?? 0) ?></strong>
            <span style="font-size:12px; color:var(--gray-600);">(<?= number_format($stats['total_groupes_actifs'] ?? 0) ?> actifs)</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#E0F2FE; color:#0284C7;">
            <i class="fas fa-coins"></i>
        </div>
        <div class="stat-info">
            <span class="stat-label">Cotisations (total)</span>
            <strong class="stat-value"><?= number_format($stats['total_cotisations'] ?? 0, 0, ',', ' ') ?> F</strong>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#FCE4EC; color:#D32F2F;">
            <i class="fas fa-hand-holding-usd"></i>
        </div>
        <div class="stat-info">
            <span class="stat-label">Rétributions versées</span>
            <strong class="stat-value"><?= number_format($stats['total_retributions'] ?? 0, 0, ',', ' ') ?> F</strong>
            <span style="font-size:12px; color:var(--gray-600);"><?= number_format($stats['retributions_en_attente'] ?? 0) ?> en attente</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#F3E8FF; color:#7C3AED;">
            <i class="fas fa-percent"></i>
        </div>
        <div class="stat-info">
            <span class="stat-label">Taux de recouvrement</span>
            <strong class="stat-value"><?= number_format($stats['taux_recouvrement'] ?? 0, 1) ?>%</strong>
        </div>
    </div>
</div>

<!-- Graphique + Résumé -->
<div class="row" style="margin-top:24px;">
    <div class="col" style="flex:2;">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-bar" style="color: var(--primary);"></i> Évolution des flux</h3>
            </div>
            <canvas id="fluxChart" height="250" style="max-height:300px; width:100%;"></canvas>
        </div>
    </div>
    <div class="col" style="flex:1;">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-wallet" style="color: var(--gold);"></i> Résumé</h3>
            </div>
            <div style="display:flex; flex-direction:column; gap:12px;">
                <div style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--gray-200);">
                    <span style="color:var(--gray-600);">Total cotisations</span>
                    <strong style="color:var(--primary-dark);"><?= number_format($stats['total_cotisations'] ?? 0, 0, ',', ' ') ?> F</strong>
                </div>
                <div style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--gray-200);">
                    <span style="color:var(--gray-600);">Total rétributions</span>
                    <strong style="color:var(--danger);"><?= number_format($stats['total_retributions'] ?? 0, 0, ',', ' ') ?> F</strong>
                </div>
                <div style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--gray-200);">
                    <span style="color:var(--gray-600);">Solde disponible</span>
                    <strong style="color:var(--primary); font-size:20px;"><?= number_format($stats['solde_caisse'] ?? 0, 0, ',', ' ') ?> F</strong>
                </div>
                <div style="display:flex; justify-content:space-between; padding:8px 0;">
                    <span style="color:var(--gray-600);">Taux de recouvrement</span>
                    <strong style="color:var(--gold);"><?= number_format($stats['taux_recouvrement'] ?? 0, 1) ?>%</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Activités récentes -->
<div class="card" style="margin-top:24px;">
    <div class="card-header">
        <h3><i class="fas fa-clock" style="color: var(--gold);"></i> Activités récentes</h3>
        <a href="#" class="btn btn-outline" style="font-size:12px;">Voir tout</a>
    </div>
    <?php if (empty($recentActivities)): ?>
        <p style="color: var(--gray-600); text-align: center; padding:20px;">
            <i class="fas fa-inbox" style="font-size:24px; display:block; margin-bottom:8px;"></i>
            Aucune activité récente.
        </p>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Membre</th>
                    <th>Action</th>
                    <th>Montant</th>
                    <th>Date</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentActivities as $act): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($act['membre']) ?></strong></td>
                    <td><?= htmlspecialchars($act['type']) ?></td>
                    <td><?= number_format($act['montant'], 0, ',', ' ') ?> F</td>
                    <td><?= date('d/m/Y', strtotime($act['date'])) ?></td>
                    <td>
                        <?php if ($act['statut'] === 'EFFECTUEE'): ?>
                            <span class="badge badge-success">Payé</span>
                        <?php elseif ($act['statut'] === 'EN_ATTENTE'): ?>
                            <span class="badge badge-warning">En attente</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Impayé</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('fluxChart').getContext('2d');
    const chartData = <?= json_encode($chartData) ?>;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartData.labels,
            datasets: [
                {
                    label: 'Cotisations',
                    data: chartData.cotisations,
                    backgroundColor: 'rgba(56, 161, 105, 0.7)',
                    borderColor: '#22543D',
                    borderWidth: 2,
                    borderRadius: 6
                },
                {
                    label: 'Rétributions',
                    data: chartData.retributions,
                    backgroundColor: 'rgba(214, 158, 46, 0.7)',
                    borderColor: '#B7791F',
                    borderWidth: 2,
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        font: { family: 'Inter', size: 12 },
                        boxWidth: 12
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#EDF2F7' },
                    ticks: {
                        font: { family: 'Inter', size: 11 },
                        callback: function(value) {
                            return value.toLocaleString('fr-FR') + ' F';
                        }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { family: 'Inter', size: 11 } }
                }
            }
        }
    });
});
</script>
