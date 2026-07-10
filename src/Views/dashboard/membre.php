<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:#E8F5E9; color:var(--primary);">
            <i class="fas fa-coins"></i>
        </div>
        <div class="stat-info">
            <span class="stat-label">Total cotisé</span>
            <strong class="stat-value"><?= number_format($stats['total_cotisations'] ?? 0, 0, ',', ' ') ?> F</strong>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#FCE4EC; color:#D32F2F;">
            <i class="fas fa-hand-holding-usd"></i>
        </div>
        <div class="stat-info">
            <span class="stat-label">Total rétributions</span>
            <strong class="stat-value"><?= number_format($stats['total_retributions'] ?? 0, 0, ',', ' ') ?> F</strong>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#FEFCBF; color:var(--gold);">
            <i class="fas fa-wallet"></i>
        </div>
        <div class="stat-info">
            <span class="stat-label">Solde</span>
            <strong class="stat-value" style="color:<?= ($stats['solde'] ?? 0) >= 0 ? 'var(--primary-dark)' : 'var(--danger)' ?>;">
                <?= number_format($stats['solde'] ?? 0, 0, ',', ' ') ?> F
            </strong>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#E3F2FD; color:#0284C7;">
            <i class="fas fa-layer-group"></i>
        </div>
        <div class="stat-info">
            <span class="stat-label">Groupes</span>
            <strong class="stat-value"><?= number_format($stats['nb_groupes'] ?? 0) ?></strong>
        </div>
    </div>
</div>

<!-- Liste des groupes du membre (pour information) -->
<?php if (!empty($mesGroupes)): ?>
    <div style="margin-bottom:20px; display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
        <span style="font-weight:600; color:var(--gray-800);">Mes groupes :</span>
        <?php foreach ($mesGroupes as $g): ?>
            <span class="badge badge-success">
                <?= htmlspecialchars($g['nom']) ?> 
                (<?= $g['role'] === 'GERANT' ? 'Gérant' : 'Membre' ?>)
            </span>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Dernières opérations -->
<div class="row" style="margin-top:24px;">
    <div class="col" style="flex:2;">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-bar" style="color: var(--primary);"></i> Évolution de vos flux</h3>
            </div>
            <canvas id="fluxChart" height="250" style="max-height:300px; width:100%;"></canvas>
        </div>
    </div>
    <div class="col" style="flex:1;">
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clock" style="color: var(--gold);"></i> Dernières opérations</h3>
            </div>
            <div style="display:flex; flex-direction:column; gap:8px;">
                <?php if (empty($recentActivities)): ?>
                    <p style="color:var(--gray-600); text-align:center; padding:10px;">Aucune opération récente.</p>
                <?php else: ?>
                    <?php foreach ($recentActivities as $act): ?>
                        <div style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--gray-200);">
                            <div>
                                <span style="font-weight:500;"><?= htmlspecialchars($act['type']) ?></span>
                                <span style="font-size:12px; color:var(--gray-600); display:block;">
                                    <?= htmlspecialchars($act['groupe_nom'] ?? '') ?>
                                </span>
                            </div>
                            <div style="text-align:right;">
                                <span style="font-weight:600; color:<?= $act['type'] === 'Cotisation' ? 'var(--primary)' : 'var(--danger)' ?>;">
                                    <?= $act['type'] === 'Cotisation' ? '+' : '-' ?>
                                    <?= number_format($act['montant'], 0, ',', ' ') ?> F
                                </span>
                                <span style="font-size:11px; color:var(--gray-600); display:block;">
                                    <?= date('d/m/Y', strtotime($act['date'])) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div style="margin-top:12px; text-align:center;">
                <a href="/mon-releve" class="btn btn-primary" style="font-size:12px;">
                    <i class="fas fa-file-alt"></i> Voir mon relevé complet
                </a>
            </div>
        </div>
    </div>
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
