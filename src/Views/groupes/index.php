<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-layer-group" style="color: var(--primary);"></i> Liste des groupes</h2>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="/groupes/creer" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Nouveau groupe
            </a>
        </div>
    </div>

    <div class="search-bar">
        <div class="search-input">
            <input type="text" id="searchInput" class="form-control" placeholder="Rechercher par nom...">
        </div>
        <div class="filters">
            <select id="statutFilter" class="form-control" style="min-width:120px;">
                <option value="">Tous les statuts</option>
                <option value="ACTIF">Actif</option>
                <option value="FERME">Fermé</option>
            </select>
            <select id="sortColumn" class="form-control" style="min-width:120px;">
                <option value="id">ID</option>
                <option value="nom">Nom</option>
                <option value="statut">Statut</option>
                <option value="created_at">Date</option>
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
                    <th>Nom</th>
                    <th>Statut</th>
                    <th>Date création</th>
                    <th style="text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody id="groupesTableBody">
                <tr>
                    <td colspan="5" style="text-align:center; padding:40px; color: var(--gray-600);">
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
// =============================================
// DÉCLARATION DES VARIABLES GLOBALES
// =============================================
const isSuperAdmin = <?= isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'SUPER_ADMIN' ? 'true' : 'false' ?>;

let currentPage = 1;
let currentSearch = '';
let currentSort = 'id';
let currentOrder = 'DESC';
let currentPerPage = 10;
let currentStatut = '';

function loadGroupes() {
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

    const url = `/api/groupes?search=${encodeURIComponent(search)}&statut=${encodeURIComponent(statut)}&sort=${sort}&order=${order}&page=${currentPage}&perPage=${perPage}`;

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
    .catch(err => {
        console.error(err);
        showToast('error', 'Erreur réseau');
    });
}

function renderTable(groupes) {
    const tbody = document.getElementById('groupesTableBody');
    if (!groupes || groupes.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:40px; color: var(--gray-600);">
            <i class="fas fa-inbox" style="font-size:24px; display:block; margin-bottom:10px;"></i>
            Aucun groupe trouvé.
        </td></tr>`;
        return;
    }

    let html = '';
    groupes.forEach(g => {
        const statutBadge = g.statut === 'ACTIF' 
            ? '<span class="badge badge-success">Actif</span>' 
            : '<span class="badge badge-danger">Fermé</span>';

        const userRole = g.user_role || null;
        const isGerant = (userRole === 'GERANT') || isSuperAdmin;

        let actionsHtml = '';
        if (isGerant) {
            actionsHtml = `
                <a href="/api/export/pdf/dettes/${g.id}" class="btn btn-danger" style="padding:4px 8px; font-size:11px;" title="État des dettes" target="_blank">
                    <i class="fas fa-file-pdf"></i>
                </a>
                <a href="/groupes/${g.id}/retributions" class="btn btn-primary" style="padding:4px 8px; font-size:11px;" title="Gérer les rétributions">
                    <i class="fas fa-hand-holding-usd"></i>
                </a>
                <a href="/groupes/${g.id}/cotisations" class="btn btn-primary" style="padding:4px 8px; font-size:11px;" title="Gérer les cotisations">
                    <i class="fas fa-coins"></i>
                </a>
                <a href="/groupes/${g.id}/membres" class="btn btn-gold" style="padding:4px 8px; font-size:11px;" title="Gérer les membres">
                    <i class="fas fa-users"></i>
                </a>
                <a href="/groupes/${g.id}/modifier" class="btn btn-gold" style="padding:4px 8px; font-size:11px;" title="Modifier le groupe">
                    <i class="fas fa-edit"></i>
                </a>
                <button onclick="deleteGroupe(${g.id})" class="btn btn-danger" style="padding:4px 8px; font-size:11px;" title="Supprimer le groupe">
                    <i class="fas fa-trash"></i>
                </button>
            `;
        } else {
            actionsHtml = `<span style="color:var(--gray-600); font-size:12px;">Consultation</span>`;
        }

        html += `
            <tr>
                <td><strong>#${g.id}</strong></td>
                <td>${escapeHtml(g.nom)}</td>
                <td>${statutBadge}</td>
                <td>${formatDate(g.created_at)}</td>
                <td style="text-align: center; white-space: nowrap;">
                    ${actionsHtml}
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
        html += `<button class="btn btn-outline" onclick="goToPage(${current - 1})" style="padding:4px 10px; font-size:12px;">«</button>`;
    }
    for (let i = 1; i <= totalPages; i++) {
        if (i === current) {
            html += `<button class="btn btn-primary" style="padding:4px 10px; font-size:12px;">${i}</button>`;
        } else {
            html += `<button class="btn btn-outline" onclick="goToPage(${i})" style="padding:4px 10px; font-size:12px;">${i}</button>`;
        }
    }
    if (current < totalPages) {
        html += `<button class="btn btn-outline" onclick="goToPage(${current + 1})" style="padding:4px 10px; font-size:12px;">»</button>`;
    }
    container.innerHTML = html;
}

function goToPage(page) {
    currentPage = page;
    loadGroupes();
}

function deleteGroupe(id) {
    confirmAction('Voulez-vous vraiment supprimer ce groupe ? Cette action est irréversible.', function() {
        fetch('/api/groupes/' + id, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message || 'Groupe supprimé.');
                loadGroupes();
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
    loadGroupes();

    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') { currentPage = 1; loadGroupes(); }
    });
    document.getElementById('searchBtn').addEventListener('click', function() {
        currentPage = 1; loadGroupes();
    });
    document.getElementById('statutFilter').addEventListener('change', function() {
        currentPage = 1; loadGroupes();
    });
    document.getElementById('sortColumn').addEventListener('change', function() {
        currentPage = 1; loadGroupes();
    });
    document.getElementById('sortOrder').addEventListener('change', function() {
        currentPage = 1; loadGroupes();
    });
    document.getElementById('perPage').addEventListener('change', function() {
        currentPage = 1; loadGroupes();
    });
});
</script>
