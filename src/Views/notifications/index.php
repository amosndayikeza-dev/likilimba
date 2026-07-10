<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-bell" style="color: var(--gold);"></i> Mes notifications</h2>
        <button onclick="markAllAsRead()" class="btn btn-primary">
            <i class="fas fa-check-double"></i> Tout marquer comme lu
        </button>
    </div>
    <div id="notificationsList">
        <div style="text-align:center; padding:40px; color:var(--gray-600);">
            <i class="fas fa-spinner fa-spin"></i> Chargement...
        </div>
    </div>
    <div class="pagination-container">
        <div class="pagination-links" id="paginationLinks"></div>
    </div>
</div>
<script>
let currentPage = 1;
const perPage = 20;

function loadNotificationsPage(page) {
    currentPage = page || 1;
    const container = document.getElementById('notificationsList');
    const pagination = document.getElementById('paginationLinks');
    fetch(`/api/notifications?page=${currentPage}&perPage=${perPage}`)
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            renderNotifications(data.data);
            renderPagination(data.pagination);
        } else {
            container.innerHTML = `<div style="text-align:center;padding:40px;color:var(--danger);">${data.error || 'Erreur'}</div>`;
        }
    })
    .catch(() => {
        container.innerHTML = '<div style="text-align:center;padding:40px;color:var(--danger);">Erreur réseau</div>';
    });
}

function renderNotifications(notifs) {
    const container = document.getElementById('notificationsList');
    if (!notifs || notifs.length === 0) {
        container.innerHTML = `<div style="text-align:center;padding:60px;color:var(--gray-600);">
            <i class="fas fa-inbox" style="font-size:48px;display:block;margin-bottom:16px;color:var(--gray-300);"></i>
            <p>Aucune notification</p>
        </div>`;
        return;
    }
    let html = '';
    notifs.forEach(n => {
        const isUnread = n.est_lu == 0;
        const bg = isUnread ? '#F0FFF4' : 'white';
        const icon = getIcon(n.type);
        const date = new Date(n.date_creation);
        const d = date.toLocaleDateString('fr-FR') + ' ' + date.toLocaleTimeString('fr-FR', {hour:'2-digit', minute:'2-digit'});
        html += `
            <div style="display:flex;align-items:flex-start;gap:16px;padding:16px;border-bottom:1px solid var(--gray-200);background:${bg};">
                <div style="font-size:24px;color:var(--primary);">${icon}</div>
                <div style="flex:1;">
                    <div style="font-size:14px;color:var(--gray-800);">${escapeHtml(n.message)}</div>
                    <div style="font-size:12px;color:var(--gray-600);margin-top:4px;">${d} ${isUnread ? '<span style="color:var(--primary);margin-left:10px;">● Non lu</span>' : ''}</div>
                    ${n.lien ? `<a href="${escapeHtml(n.lien)}" style="font-size:12px;color:var(--primary);text-decoration:none;">Voir</a>` : ''}
                </div>
                ${isUnread ? `<button onclick="markAsRead(${n.id})" class="btn btn-primary" style="padding:4px 12px;font-size:12px;">Marquer lu</button>` : ''}
            </div>
        `;
    });
    container.innerHTML = html;
}

function renderPagination(p) {
    const container = document.getElementById('paginationLinks');
    if (!p || p.total === 0) { container.innerHTML = ''; return; }
    let html = '';
    if (p.page > 1) html += `<button class="btn btn-outline" onclick="loadNotificationsPage(${p.page-1})">«</button>`;
    for (let i = 1; i <= p.lastPage; i++) {
        html += (i === p.page) ? `<button class="btn btn-primary">${i}</button>` : `<button class="btn btn-outline" onclick="loadNotificationsPage(${i})">${i}</button>`;
    }
    if (p.page < p.lastPage) html += `<button class="btn btn-outline" onclick="loadNotificationsPage(${p.page+1})">»</button>`;
    container.innerHTML = html;
}

function getIcon(type) {
    const map = {'RAPPEL_PAIEMENT':'🔔','ALERTE_IMPAYE':'⚠️','RETRIBUTION_DISPONIBLE':'💰','RETRIBUTION_RECUE':'💵','COTISATION_ENREGISTREE':'✅'};
    return map[type] || '📢';
}

function markAsRead(id) {
    fetch(`/api/notifications/${id}/read`, {method:'POST'})
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('success', 'Marquée comme lue.');
            loadNotificationsPage(currentPage);
            loadNotifications(); // met à jour le badge
        } else showToast('error', data.error || 'Erreur');
    })
    .catch(() => showToast('error', 'Erreur réseau'));
}

function markAllAsRead() {
    confirmAction('Marquer toutes comme lues ?', function() {
        fetch('/api/notifications/read-all', {method:'POST'})
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('success', 'Toutes marquées comme lues.');
                loadNotificationsPage(currentPage);
                loadNotifications();
            } else showToast('error', data.error || 'Erreur');
        })
        .catch(() => showToast('error', 'Erreur réseau'));
    });
}

document.addEventListener('DOMContentLoaded', function() { loadNotificationsPage(1); });
</script>
