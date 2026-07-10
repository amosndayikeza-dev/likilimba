<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-users" style="color: var(--primary);"></i> Membres du groupe</h2>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="/groupes/<?= $groupe['id'] ?>/membres/ajouter" class="btn btn-primary">
                <i class="fas fa-user-plus"></i> Ajouter un membre
            </a>

            <div class="btn-group" style="display:flex; gap:5px;">
                <a href="/api/export/excel/membres/<?= $groupe['id'] ?>" class="btn btn-success" title="Exporter en Excel" target="_blank">
                    <i class="fas fa-file-excel"></i> Excel
                </a>
            </div>

            <a href="/groupes" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <!-- Barre de recherche et filtres -->
    <div class="search-bar">
        <div class="search-input">
            <input type="text" id="searchInput" class="form-control" placeholder="Rechercher par nom, prénom, email...">
        </div>
        <div class="filters">
            <select id="statutFilter" class="form-control" style="min-width:120px;">
                <option value="">Tous les statuts</option>
                <option value="ACTIF">Actif</option>
                <option value="SUSPENDU">Suspendu</option>
                <option value="SORTANT">Sortant</option>
            </select>
            <select id="roleFilter" class="form-control" style="min-width:120px;">
                <option value="">Tous les rôles</option>
                <option value="GERANT">Gérant</option>
                <option value="MEMBRE">Membre</option>
            </select>
            <select id="sortColumn" class="form-control" style="min-width:120px;">
                <option value="a.id">ID</option>
                <option value="u.nom">Nom</option>
                <option value="a.role">Rôle</option>
                <option value="a.statut">Statut</option>
                <option value="a.date_adhesion">Date d'adhésion</option>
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
                    <th>Email</th>
                    <th>Téléphone</th>
                    <th>Rôle</th>
                    <th>Statut</th>
                    <th>Date adhésion</th>
                    <th style="text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody id="membresTableBody">
                <tr>
                    <td colspan="8" style="text-align:center; padding:40px; color: var(--gray-600);">
                        <i class="fas fa-spinner fa-spin" style="font-size:24px; display:block; margin-bottom:10px;"></i>
                        Chargement...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination-container">
        <span class="pagination-info" id="paginationInfo">0 enregistrements</span>
        <div class="pagination-links" id="paginationLinks"></div>
    </div>
</div>

<script>
let currentPage = 1;
let currentSearch = '';
let currentStatut = '';
let currentRole = '';
let currentSort = 'a.id';
let currentOrder = 'DESC';
let currentPerPage = 10;
const groupeId = <?= $groupe['id'] ?>;

function loadMembres() {
    const search = document.getElementById('searchInput').value;
    const statut = document.getElementById('statutFilter').value;
    const role = document.getElementById('roleFilter').value;
    const sort = document.getElementById('sortColumn').value;
    const order = document.getElementById('sortOrder').value;
    const perPage = parseInt(document.getElementById('perPage').value);

    currentSearch = search;
    currentStatut = statut;
    currentRole = role;
    currentSort = sort;
    currentOrder = order;
    currentPerPage = perPage;

    const url = `/api/groupes/${groupeId}/membres?search=${encodeURIComponent(search)}&statut=${encodeURIComponent(statut)}&role=${encodeURIComponent(role)}&sort=${sort}&order=${order}&page=${currentPage}&perPage=${perPage}`;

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

function renderTable(membres) {
    const tbody = document.getElementById('membresTableBody');
    if (!membres || membres.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding:40px; color: var(--gray-600);">
            <i class="fas fa-inbox" style="font-size:24px; display:block; margin-bottom:10px;"></i>
            Aucun membre dans ce groupe.
        </td></tr>`;
        return;
    }

    let html = '';
    membres.forEach(m => {
        const roleBadge = m.role === 'GERANT' 
            ? '<span class="badge badge-warning">Gérant</span>' 
            : '<span class="badge" style="background:#E8F5E9;color:#22543D;">Membre</span>';
        
        let statutBadge = '';
        if (m.statut === 'ACTIF') statutBadge = '<span class="badge badge-success">Actif</span>';
        else if (m.statut === 'SUSPENDU') statutBadge = '<span class="badge badge-warning">Suspendu</span>';
        else statutBadge = '<span class="badge badge-danger">Sortant</span>';

        html += `
            <tr>
                <td><strong>#${m.id}</strong></td>
                <td>${escapeHtml(m.prenom)} ${escapeHtml(m.nom)}</td>
                <td>${escapeHtml(m.email)}</td>
                <td>${escapeHtml(m.telephone)}</td>
                <td>${roleBadge}</td>
                <td>${statutBadge}</td>
                <td>${formatDate(m.date_adhesion)}</td>
                <td style="text-align: center; white-space: nowrap;">
                    <a href="/groupes/${groupeId}/membres/${m.id}/modifier" class="btn btn-gold" style="padding:4px 8px; font-size:11px;">
                        <i class="fas fa-edit"></i>
                    </a>
                    <button onclick="deleteMembre(${m.id})" class="btn btn-danger" style="padding:4px 8px; font-size:11px;">
                        <i class="fas fa-user-minus"></i>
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
    loadMembres();
}

function deleteMembre(adhesionId) {
    confirmAction('Voulez-vous vraiment retirer ce membre du groupe ?', function() {
        fetch('/api/adhesions/' + adhesionId, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', 'Membre retiré du groupe.');
                loadMembres();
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
    loadMembres();

    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') { currentPage = 1; loadMembres(); }
    });
    document.getElementById('searchBtn').addEventListener('click', function() {
        currentPage = 1; loadMembres();
    });
    document.getElementById('statutFilter').addEventListener('change', function() {
        currentPage = 1; loadMembres();
    });
    document.getElementById('roleFilter').addEventListener('change', function() {
        currentPage = 1; loadMembres();
    });
    document.getElementById('sortColumn').addEventListener('change', function() {
        currentPage = 1; loadMembres();
    });
    document.getElementById('sortOrder').addEventListener('change', function() {
        currentPage = 1; loadMembres();
    });
    document.getElementById('perPage').addEventListener('change', function() {
        currentPage = 1; loadMembres();
    });
});
</script>
