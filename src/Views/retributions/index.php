<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-hand-holding-usd" style="color: var(--gold);"></i> Rétributions du groupe</h2>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button onclick="calculerRetributions()" class="btn btn-primary">
                <i class="fas fa-calculator"></i> Calculer les rétributions
            </button>

            <!--Les boutons d'export-->
            <div class="btn-group" style="display:flex; gap:5px;">
                <a href="/api/export/pdf/retributions/<?= $groupe['id'] ?>" class="btn btn-primary" title="Exporter en PDF" target="_blank">
                    <i class="fas fa-file-pdf"></i> PDF
                </a>
                <a href="/api/export/excel/retributions/<?= $groupe['id'] ?>" class="btn btn-success" title="Exporter en Excel" target="_blank">
                    <i class="fas fa-file-excel"></i> Excel
                </a>
            </div>
            
            <a href="/groupes" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <div class="search-bar">
        <div class="search-input">
            <input type="text" id="searchInput" class="form-control" placeholder="Rechercher par membre...">
        </div>
        <div class="filters">
            <select id="statutFilter" class="form-control" style="min-width:120px;">
                <option value="">Tous les statuts</option>
                <option value="EN_ATTENTE">En attente</option>
                <option value="EFFECTUEE">Payée</option>
                <option value="ECHOUE">Échouée</option>
            </select>
            <select id="sortColumn" class="form-control" style="min-width:120px;">
                <option value="r.id">ID</option>
                <option value="u.nom">Membre</option>
                <option value="r.montant">Montant</option>
                <option value="r.statut">Statut</option>
                <option value="r.date_echeance">Échéance</option>
                <option value="r.date_transaction">Date</option>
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

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Membre</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th>Échéance</th>
                    <th>Date</th>
                    <th style="text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody id="retributionsTableBody">
                <tr>
                    <td colspan="7" style="text-align:center; padding:40px; color: var(--gray-600);">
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
const groupeId = <?= $groupe['id'] ?>;
let currentPage = 1;
let currentSearch = '';
let currentStatut = '';
let currentSort = 'r.id';
let currentOrder = 'DESC';
let currentPerPage = 10;

function loadRetributions() {
    const search = document.getElementById('searchInput').value;
    const statut = document.getElementById('statutFilter').value;
    const sort = document.getElementById('sortColumn').value;
    const order = document.getElementById('sortOrder').value;
    const perPage = parseInt(document.getElementById('perPage').value);

    currentSearch = search;
    currentStatut = statut;
    currentSort = sort;
    currentOrder = order;
    currentPerPage = perPage;

    // Ajout d'un paramètre _ pour éviter le cache du navigateur
    const cacheBuster = new Date().getTime();
    const url = `/api/groupes/${groupeId}/retributions?search=${encodeURIComponent(search)}&statut=${encodeURIComponent(statut)}&sort=${sort}&order=${order}&page=${currentPage}&perPage=${perPage}&_=${cacheBuster}`;

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            renderTable(data.data);
            renderPagination(data.pagination);
        } else {
            showToast('error', data.error || 'Erreur de chargement');
        }
    })
    .catch(err => showToast('error', 'Erreur réseau'));
}

function renderTable(retributions) {
    const tbody = document.getElementById('retributionsTableBody');
    if (!retributions || retributions.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding:40px; color: var(--gray-600);">
            <i class="fas fa-inbox" style="font-size:24px; display:block; margin-bottom:10px;"></i>
            Aucune rétribution pour ce groupe.
        </td></tr>`;
        return;
    }

    let html = '';
    retributions.forEach(r => {
        let statutBadge = '';
        if (r.statut === 'EN_ATTENTE') statutBadge = '<span class="badge badge-warning">En attente</span>';
        else if (r.statut === 'EFFECTUEE') statutBadge = '<span class="badge badge-success">Payée</span>';
        else statutBadge = '<span class="badge badge-danger">Échouée</span>';

        const actions = r.statut === 'EN_ATTENTE' 
            ? `<button onclick="payerRetribution(${r.id})" class="btn btn-primary" style="padding:4px 8px; font-size:11px;" title="Payer"><i class="fas fa-check-circle"></i></button>
               <button onclick="deleteRetribution(${r.id})" class="btn btn-danger" style="padding:4px 8px; font-size:11px;" title="Supprimer"><i class="fas fa-trash"></i></button>`
            : `<span style="color:var(--gray-600); font-size:12px;">-</span>`;

        html += `
            <tr>
                <td><strong>#${r.id}</strong></td>
                <td>${escapeHtml(r.prenom)} ${escapeHtml(r.nom)}</td>
                <td>${Number(r.montant).toLocaleString('fr-FR')} F</td>
                <td>${statutBadge}</td>
                <td>${formatDate(r.date_echeance)}</td>
                <td>${formatDate(r.date_transaction)}</td>
                <td style="text-align: center; white-space: nowrap;">
                    ${actions}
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

    if (current > 1) html += `<button class="btn btn-outline" onclick="goToPage(${current - 1})">«</button>`;
    for (let i = 1; i <= totalPages; i++) {
        if (i === current) html += `<button class="btn btn-primary">${i}</button>`;
        else html += `<button class="btn btn-outline" onclick="goToPage(${i})">${i}</button>`;
    }
    if (current < totalPages) html += `<button class="btn btn-outline" onclick="goToPage(${current + 1})">»</button>`;

    container.innerHTML = html;
}

function goToPage(page) {
    currentPage = page;
    loadRetributions();
}

function calculerRetributions() {
    confirmAction('Voulez-vous lancer le calcul automatique des rétributions ?', function() {
        fetch(`/api/groupes/${groupeId}/calculer-retributions?_=${new Date().getTime()}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message || 'Rétributions calculées.');
                // Réinitialiser la pagination et recharger
                currentPage = 1;
                loadRetributions();
            } else {
                showToast('error', data.error || 'Erreur lors du calcul.');
            }
        })
        .catch(err => showToast('error', 'Erreur réseau'));
    });
}

function payerRetribution(id) {
    confirmAction('Confirmer le paiement de cette rétribution ?', function() {
        fetch(`/api/retributions/${id}/payer`, { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message || 'Rétribution payée.');
                loadRetributions();
            } else {
                showToast('error', data.error || 'Erreur lors du paiement.');
            }
        })
        .catch(err => showToast('error', 'Erreur réseau'));
    });
}

function deleteRetribution(id) {
    confirmAction('Supprimer cette rétribution ?', function() {
        fetch(`/api/retributions/${id}`, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', 'Rétribution supprimée.');
                loadRetributions();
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
    loadRetributions();

    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') { currentPage = 1; loadRetributions(); }
    });
    document.getElementById('searchBtn').addEventListener('click', function() {
        currentPage = 1; loadRetributions();
    });
    document.getElementById('statutFilter').addEventListener('change', function() {
        currentPage = 1; loadRetributions();
    });
    document.getElementById('sortColumn').addEventListener('change', function() {
        currentPage = 1; loadRetributions();
    });
    document.getElementById('sortOrder').addEventListener('change', function() {
        currentPage = 1; loadRetributions();
    });
    document.getElementById('perPage').addEventListener('change', function() {
        currentPage = 1; loadRetributions();
    });
});
</script>
