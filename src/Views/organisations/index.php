<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-building" style="color: var(--primary);"></i> Gestion des organisations</h2>
        <a href="/organisations/creer" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Nouvelle organisation
        </a>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Adresse</th>
                    <th>Date de création</th>
                    <th style="text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($organisations)): ?>
                    <tr><td colspan="5" style="text-align:center; padding:40px; color: var(--gray-600);">
                        <i class="fas fa-inbox" style="font-size:24px; display:block; margin-bottom:10px;"></i>
                        Aucune organisation.
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($organisations as $org): ?>
                    <tr>
                        <td><strong>#<?= htmlspecialchars($org['id']) ?></strong></td>
                        <td><?= htmlspecialchars($org['nom']) ?></td>
                        <td><?= htmlspecialchars($org['adresse'] ?? '-') ?></td>
                        <td><?= date('d/m/Y', strtotime($org['created_at'])) ?></td>
                        <td style="text-align: center; white-space: nowrap;">
                            <a href="/organisations/<?= $org['id'] ?>/modifier" class="btn btn-gold" style="padding:4px 8px; font-size:11px;" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button onclick="deleteOrganisation(<?= $org['id'] ?>)" class="btn btn-danger" style="padding:4px 8px; font-size:11px;" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function deleteOrganisation(id) {
    confirmAction('Voulez-vous vraiment supprimer cette organisation ?', function() {
        fetch('/api/organisations/' + id, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message || 'Organisation supprimée.', '/organisations');
            } else {
                showToast('error', data.error || 'Erreur lors de la suppression.');
            }
        })
        .catch(err => showToast('error', 'Erreur réseau'));
    });
}
</script>
