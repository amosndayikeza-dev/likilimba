<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-users" style="color: var(--primary);"></i> Liste des utilisateurs</h2>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="/utilisateurs/creer" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Nouvel utilisateur
            </a>
        </div>
    </div>

    <div class="search-bar">
        <div class="search-input">
            <input type="text" id="searchInput" class="form-control" placeholder="Rechercher par nom, prénom, email...">
        </div>
        <div class="filters">
            <select id="sortColumn" class="form-control" style="min-width:120px;">
                <option value="id">ID</option>
                <option value="prenom">Prénom</option>
                <option value="nom">Nom</option>
                <option value="email">Email</option>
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
                    <th>Prénom</th>
                    <th>Nom</th>
                    <th>Email</th>
                    <th>Téléphone</th>
                    <th>Date</th>
                    <th style="text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody id="usersTableBody">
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
let currentPage = 1;
let currentSearch = '';
let currentSort = 'id';
let currentOrder = 'DESC';
let currentPerPage = 10;

function loadUsers() {
    const search = document.getElementById('searchInput').value;
    const sort = document.getElementById('sortColumn').value;
    const order = document.getElementById('sortOrder').value;
    const perPage = parseInt(document.getElementById('perPage').value);

    currentSearch = search;
    currentSort = sort;
    currentOrder = order;
    currentPerPage = perPage;

    const url = `/api/utilisateurs?search=${encodeURIComponent(search)}&sort=${sort}&order=${order}&page=${currentPage}&perPage=${perPage}`;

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

function renderTable(users) {
    const tbody = document.getElementById('usersTableBody');
    if (!users || users.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; padding:40px; color: var(--gray-600);">
            <i class="fas fa-inbox" style="font-size:24px; display:block; margin-bottom:10px;"></i>
            Aucun utilisateur trouvé.
        </td></tr>`;
        return;
    }

    let html = '';
    users.forEach(user => {
        html += `
            <tr>
                <td><strong>#${user.id}</strong></td>
                <td>${escapeHtml(user.prenom)}</td>
                <td>${escapeHtml(user.nom)}</td>
                <td>${escapeHtml(user.email)}</td>
                <td>${escapeHtml(user.telephone)}</td>
                <td>${formatDate(user.created_at)}</td>
                <td style="text-align: center; white-space: nowrap;">
                    <a href="/utilisateurs/${user.id}/modifier" class="btn btn-gold" style="padding:4px 8px; font-size:11px;">
                        <i class="fas fa-edit"></i>
                    </a>
                    <button onclick="deleteUser(${user.id})" class="btn btn-danger" style="padding:4px 8px; font-size:11px;">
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
    loadUsers();
}

function deleteUser(id) {
    confirmAction('Voulez-vous vraiment supprimer cet utilisateur ?', function() {
        fetch('/api/utilisateurs/' + id, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message || 'Utilisateur supprimé.', '/utilisateurs');
            } else {
                showToast('error', data.error || 'Erreur lors de la suppression.');
            }
        })
        .catch(err => showToast('error', 'Erreur réseau'));
    });
}

document.addEventListener('DOMContentLoaded', function() {
    loadUsers();

    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') { currentPage = 1; loadUsers(); }
    });
    document.getElementById('searchBtn').addEventListener('click', function() {
        currentPage = 1; loadUsers();
    });
    document.getElementById('sortColumn').addEventListener('change', function() {
        currentPage = 1; loadUsers();
    });
    document.getElementById('sortOrder').addEventListener('change', function() {
        currentPage = 1; loadUsers();
    });
    document.getElementById('perPage').addEventListener('change', function() {
        currentPage = 1; loadUsers();
    });
});
</script>
