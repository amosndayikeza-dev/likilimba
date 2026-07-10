<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-coins" style="color: var(--gold);"></i> Cotisations du groupe</h2>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="/groupes/<?= $groupe['id'] ?>/cotisations/ajouter" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Nouvelle cotisation
            </a>
            <div class="btn-group" style="display:flex; gap:5px;">
                <a href="/api/export/pdf/cotisations/<?= $groupe['id'] ?>" class="btn btn-primary" title="Exporter en PDF" target="_blank">
                    <i class="fas fa-file-pdf"></i> PDF
                </a>
                <a href="/api/export/excel/cotisations/<?= $groupe['id'] ?>" class="btn btn-success" title="Exporter en Excel" target="_blank">
                    <i class="fas fa-file-excel"></i> Excel
                </a>
            </div>
            <a href="/groupes/<?= $groupe['id'] ?>/cotisations/suivi" class="btn btn-gold">
                <i class="fas fa-chart-line"></i> Suivi des impayés
            </a>
            <a href="/groupes" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Retour aux groupes
            </a>
        </div>
    </div>

    <!-- Statistiques rapides -->
    <div class="stats-grid" id="statsContainer">
        <div class="stat-card">
            <div class="stat-icon" style="background: #E8F5E9; color: var(--primary);">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-info">
                <span class="stat-label">Total cotisations</span>
                <strong class="stat-value" id="totalCotisations">0 F</strong>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #E3F2FD; color: #0284C7;">
                <i class="fas fa-receipt"></i>
            </div>
            <div class="stat-info">
                <span class="stat-label">Nombre de paiements</span>
                <strong class="stat-value" id="nombreCotisations">0</strong>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #FEFCBF; color: var(--gold);">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-info">
                <span class="stat-label">Membres actifs</span>
                <strong class="stat-value" id="membresActifs">0</strong>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: #FCE4EC; color: #D32F2F;">
                <i class="fas fa-calculator"></i>
            </div>
            <div class="stat-info">
                <span class="stat-label">Moyenne par membre</span>
                <strong class="stat-value" id="moyenneMembre">0 F</strong>
            </div>
        </div>
    </div>

    <!-- Barre de recherche et filtres -->
    <div class="search-bar">
        <div class="search-input">
            <input type="text" id="searchInput" class="form-control" placeholder="Rechercher par nom...">
        </div>
        <div class="filters">
            <select id="statutFilter" class="form-control" style="min-width:120px;">
                <option value="">Tous les statuts</option>
                <option value="EFFECTUEE">Effectuée</option>
                <option value="EN_ATTENTE">En attente</option>
                <option value="ECHOUE">Échoué</option>
            </select>
            <select id="cycleFilter" class="form-control" style="min-width:120px;">
                <option value="">Tous les cycles</option>
            </select>
            <select id="sortColumn" class="form-control" style="min-width:120px;">
                <option value="date_transaction">Date</option>
                <option value="montant">Montant</option>
                <option value="cycle_cotisation">Cycle</option>
                <option value="moyen_paiement">Moyen de paiement</option>
                <option value="statut">Statut</option>
            </select>
            <select id="sortOrder" class="form-control" style="min-width:100px;">
                <option value="DESC">↓ Décroissant</option>
                <option value="ASC">↑ Croissant</option>
            </select>
            <select id="perPage" class="form-control" style="min-width:80px;">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            <button id="searchBtn" class="btn btn-primary"><i class="fas fa-search"></i> Filtrer</button>
        </div>
    </div>

    <!-- Tableau -->
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Membre</th>
                    <th>Montant</th>
                    <th>Moyen paiement</th>
                    <th>Cycle</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th style="text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody id="cotisationsTableBody">
                <tr>
                    <td colspan="8" style="text-align:center; padding:40px; color: var(--gray-600);">
                        <i class="fas fa-spinner fa-spin" style="font-size:24px; display:block; margin-bottom:10px;"></i>
                        Chargement...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="pagination-container">
        <span class="pagination-info" id="paginationInfo">0 enregistrements</span>
        <div class="pagination-links" id="paginationLinks"></div>
    </div>
</div>

<script>
let currentPage = 1;
let currentSearch = '';
let currentStatut = '';
let currentCycle = '';
let currentSort = 'date_transaction';
let currentOrder = 'DESC';
let currentPerPage = 10;
const groupeId = <?= $groupe['id'] ?>;

function loadCycles() {
    fetch(`/api/groupes/${groupeId}/cotisations/cycles`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const select = document.getElementById('cycleFilter');
            data.data.forEach(cycle => {
                const option = document.createElement('option');
                option.value = cycle.cycle_cotisation;
                option.textContent = cycle.cycle_cotisation;
                select.appendChild(option);
            });
        }
    })
    .catch(err => console.error('Erreur chargement cycles', err));
}

function loadCotisations() {
    const search = document.getElementById('searchInput').value;
    const statut = document.getElementById('statutFilter').value;
    const cycle = document.getElementById('cycleFilter').value;
    const sort = document.getElementById('sortColumn').value;
    const order = document.getElementById('sortOrder').value;
    const perPage = parseInt(document.getElementById('perPage').value);

    currentSearch = search;
    currentStatut = statut;
    currentCycle = cycle;
    currentSort = sort;
    currentOrder = order;
    currentPerPage = perPage;

    const url = `/api/groupes/${groupeId}/cotisations?search=${encodeURIComponent(search)}&statut=${encodeURIComponent(statut)}&cycle=${encodeURIComponent(cycle)}&sort=${sort}&order=${order}&page=${currentPage}&perPage=${perPage}`;

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            renderTable(data.data);
            renderPagination(data.pagination);
            renderStats(data.stats);
        } else {
            showToast('error', data.error || 'Erreur de chargement');
        }
    })
    .catch(err => {
        console.error(err);
        showToast('error', 'Erreur réseau');
    });
}

function renderStats(stats) {
    if (!stats) return;
    document.getElementById('totalCotisations').textContent = stats.total_cotisations.toLocaleString('fr-FR') + ' F';
    document.getElementById('nombreCotisations').textContent = stats.nombre_cotisations;
    document.getElementById('membresActifs').textContent = stats.membres_actifs;
    document.getElementById('moyenneMembre').textContent = stats.moyenne_par_membre.toLocaleString('fr-FR') + ' F';
}

function renderTable(cotisations) {
    const tbody = document.getElementById('cotisationsTableBody');
    if (!cotisations || cotisations.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding:40px; color: var(--gray-600);">
            <i class="fas fa-inbox" style="font-size:24px; display:block; margin-bottom:10px;"></i>
            Aucune cotisation enregistrée.
        </td></tr>`;
        return;
    }

    let html = '';
    cotisations.forEach(c => {
        const statutBadge = c.statut === 'EFFECTUEE' ? '<span class="badge badge-success">Effectuée</span>' :
                           c.statut === 'EN_ATTENTE' ? '<span class="badge badge-warning">En attente</span>' :
                           '<span class="badge badge-danger">Échoué</span>';
        const moyenBadge = c.moyen_paiement === 'ESPECES' ? '💰 Espèces' :
                          c.moyen_paiement === 'MTN' ? '📱 MTN' :
                          c.moyen_paiement === 'ORANGE' ? '📱 Orange' : '🏦 Banque';
        html += `
            <tr>
                <td><strong>#${c.id}</strong></td>
                <td>${escapeHtml(c.prenom)} ${escapeHtml(c.nom)}</td>
                <td>${c.montant.toLocaleString('fr-FR')} F</td>
                <td>${moyenBadge}</td>
                <td>${escapeHtml(c.cycle_cotisation)}</td>
                <td>${statutBadge}</td>
                <td>${formatDate(c.date_transaction)}</td>
                <td style="text-align: center; white-space: nowrap;">
                    <a href="/groupes/${groupeId}/cotisations/${c.id}/modifier" class="btn btn-gold" style="padding:4px 8px; font-size:11px;" title="Modifier">
                        <i class="fas fa-edit"></i>
                    </a>
                    <button onclick="deleteCotisation(${c.id})" class="btn btn-danger" style="padding:4px 8px; font-size:11px;" title="Supprimer">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    });
    tbody.innerHTML = html;
}

function renderPagination(pagination) {
    const info = document.getElementById('paginationInfo');
    const container = document.getElementById('paginationLinks');

    if (pagination.total === 0) {
        info.textContent = '0 enregistrement';
        container.innerHTML = '';
        return;
    }

    const start = (pagination.page - 1) * pagination.perPage + 1;
    const end = Math.min(pagination.page * pagination.perPage, pagination.total);
    info.textContent = `${start} - ${end} sur ${pagination.total}`;

    let html = '';
    const totalPages = pagination.lastPage;
    const current = pagination.page;

    if (current > 1) {
        html += `<button class="btn btn-outline" onclick="goToPage(${current - 1})">«</button>`;
    }
    for (let i = 1; i <= totalPages; i++) {
        if (i === current) {
            html += `<button class="btn btn-primary">${i}</button>`;
        } else {
            html += `<button class="btn btn-outline" onclick="goToPage(${i})">${i}</button>`;
        }
    }
    if (current < totalPages) {
        html += `<button class="btn btn-outline" onclick="goToPage(${current + 1})">»</button>`;
    }
    container.innerHTML = html;
}

function goToPage(page) {
    currentPage = page;
    loadCotisations();
}

function deleteCotisation(id) {
    confirmAction('Voulez-vous vraiment supprimer cette cotisation ?', function() {
        fetch('/api/cotisations/' + id, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', 'Cotisation supprimée.');
                loadCotisations();
            } else {
                showToast('error', data.error || 'Erreur lors de la suppression.');
            }
        })
        .catch(err => showToast('error', 'Erreur réseau'));
    });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    return d.toLocaleDateString('fr-FR') + ' ' + d.toLocaleTimeString('fr-FR', {hour: '2-digit', minute:'2-digit'});
}

document.addEventListener('DOMContentLoaded', function() {
    loadCycles();
    loadCotisations();

    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') { currentPage = 1; loadCotisations(); }
    });
    document.getElementById('searchBtn').addEventListener('click', function() {
        currentPage = 1; loadCotisations();
    });
    document.getElementById('statutFilter').addEventListener('change', function() {
        currentPage = 1; loadCotisations();
    });
    document.getElementById('cycleFilter').addEventListener('change', function() {
        currentPage = 1; loadCotisations();
    });
    document.getElementById('sortColumn').addEventListener('change', function() {
        currentPage = 1; loadCotisations();
    });
    document.getElementById('sortOrder').addEventListener('change', function() {
        currentPage = 1; loadCotisations();
    });
    document.getElementById('perPage').addEventListener('change', function() {
        currentPage = 1; loadCotisations();
    });
});
</script>
