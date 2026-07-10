// ==============================================
// TOGGLE SIDEBAR
// ==============================================
function toggleSidebar() {
    const sidebar = document.getElementById('mainSidebar');
    if (sidebar) {
        sidebar.classList.toggle('open');
    }
}

// ==============================================
// CONFIRM ACTION (Modale personnalisée)
// ==============================================
function confirmAction(message, callback) {
    // Vérifier si la modale existe déjà
    let overlay = document.getElementById('confirmModal');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'confirmModal';
        overlay.className = 'modal-overlay';
        overlay.innerHTML = `
            <div class="modal-box">
                <h3>Confirmation</h3>
                <p id="confirmMessage">${message}</p>
                <div class="modal-actions">
                    <button class="btn btn-outline" onclick="closeModal()">Annuler</button>
                    <button class="btn btn-danger" id="confirmBtn">Confirmer</button>
                </div>
            </div>
        `;
        document.body.appendChild(overlay);
    } else {
        document.getElementById('confirmMessage').textContent = message;
    }

    // Afficher la modale
    overlay.classList.add('active');

    // Gérer le clic sur Confirmer
    const confirmBtn = document.getElementById('confirmBtn');
    // Supprimer les anciens écouteurs pour éviter les doublons
    confirmBtn.replaceWith(confirmBtn.cloneNode(true));
    const newBtn = document.getElementById('confirmBtn');
    newBtn.addEventListener('click', function() {
        closeModal();
        if (typeof callback === 'function') callback();
    });
}

function closeModal() {
    const overlay = document.getElementById('confirmModal');
    if (overlay) {
        overlay.classList.remove('active');
    }
}

// ==============================================
// TOAST PERSONNALISÉ
// ==============================================
function showToast(type, message, redirectUrl = null) {
    const overlay = document.getElementById('customToast');
    const icon = document.getElementById('toastIcon');
    const msg = document.getElementById('toastMessage');

    if (!overlay) {
        console.error('Toast overlay not found');
        return;
    }

    icon.className = 'toast-icon';
    if (type === 'success') {
        icon.classList.add('success');
        icon.innerHTML = '<i class="fas fa-check-circle"></i>';
    } else if (type === 'error') {
        icon.classList.add('error');
        icon.innerHTML = '<i class="fas fa-times-circle"></i>';
    } else {
        icon.classList.add('success');
        icon.innerHTML = '<i class="fas fa-check-circle"></i>';
    }

    msg.textContent = message;
    overlay.classList.add('active');

    setTimeout(() => {
        overlay.classList.remove('active');
        if (redirectUrl) {
            window.location.href = redirectUrl;
        }
    }, 2000);
}

// ==============================================
// UTILITAIRES
// ==============================================
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    return d.toLocaleDateString('fr-FR') + ' ' + d.toLocaleTimeString('fr-FR', {hour:'2-digit', minute:'2-digit'});
}

// ==============================================
// INITIALISATION
// ==============================================
document.addEventListener('DOMContentLoaded', function() {
    // Fermer la modale en cliquant à l'extérieur
    const overlay = document.getElementById('confirmModal');
    if (overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                closeModal();
            }
        });
    }

    // Fermer le toast en cliquant dessus
    const toast = document.getElementById('customToast');
    if (toast) {
        toast.addEventListener('click', function() {
            toast.classList.remove('active');
        });
    }
});

// ==============================================
// NOTIFICATIONS (Cloche)
// ==============================================
let notifDropdownOpen = false;

function loadNotifications() {
    const list = document.getElementById('notifList');
    const badge = document.getElementById('notifBadge');
    if (!list) return;

    fetch('/api/notifications/latest?_=' + new Date().getTime())
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const count = data.unread_count || 0;
            if (badge) {
                if (count > 0) {
                    badge.style.display = 'inline';
                    badge.textContent = count > 99 ? '99+' : count;
                } else {
                    badge.style.display = 'none';
                }
            }
            if (data.data.length === 0) {
                list.innerHTML = '<div style="text-align:center;padding:16px;color:var(--gray-600);font-size:13px;">Aucune notification</div>';
                return;
            }
            let html = '';
            data.data.forEach(n => {
                const isUnread = n.est_lu == 0;
                const bg = isUnread ? '#F0FFF4' : 'transparent';
                const icon = getNotifIcon(n.type);
                html += `
                    <div class="notif-item" data-id="${n.id}" data-link="${n.lien || ''}" style="padding:10px 16px;border-bottom:1px solid var(--gray-200);background:${bg};cursor:pointer;display:flex;align-items:flex-start;gap:10px;">
                        <div style="font-size:18px;color:var(--primary);">${icon}</div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:13px;color:var(--gray-800);">${escapeHtml(n.message)}</div>
                            <div style="font-size:11px;color:var(--gray-600);margin-top:2px;">
                                ${formatDate(n.date_creation)}
                                ${isUnread ? '<span style="color:var(--primary);margin-left:8px;">● Non lu</span>' : ''}
                            </div>
                        </div>
                        ${isUnread ? `<button class="mark-read-btn" data-id="${n.id}" style="background:none;border:none;color:var(--primary);cursor:pointer;font-size:13px;">✓</button>` : ''}
                    </div>
                `;
            });
            list.innerHTML = html;

            list.querySelectorAll('.mark-read-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const id = this.dataset.id;
                    markAsRead(id);
                });
            });
            list.querySelectorAll('.notif-item').forEach(item => {
                item.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const link = this.dataset.link;
                    markAsRead(id, true);
                    if (link) window.location.href = link;
                });
            });
        } else {
            list.innerHTML = '<div style="text-align:center;padding:16px;color:var(--danger);font-size:13px;">Erreur de chargement</div>';
        }
    })
    .catch(() => {
        list.innerHTML = '<div style="text-align:center;padding:16px;color:var(--danger);font-size:13px;">Erreur réseau</div>';
    });
}

function getNotifIcon(type) {
    const map = {'RAPPEL_PAIEMENT':'🔔','ALERTE_IMPAYE':'⚠️','RETRIBUTION_DISPONIBLE':'💰','RETRIBUTION_RECUE':'💵','COTISATION_ENREGISTREE':'✅'};
    return map[type] || '📢';
}

function markAsRead(id, silent = false) {
    fetch(`/api/notifications/${id}/read`, { method: 'POST' })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (!silent) showToast('success', 'Notification lue.');
            loadNotifications();
        } else {
            if (!silent) showToast('error', data.error || 'Erreur');
        }
    })
    .catch(() => { if (!silent) showToast('error', 'Erreur réseau'); });
}

function markAllAsRead() {
    confirmAction('Marquer toutes les notifications comme lues ?', function() {
        fetch('/api/notifications/read-all', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', 'Toutes marquées comme lues.');
                loadNotifications();
                document.getElementById('notifDropdown').style.display = 'none';
                notifDropdownOpen = false;
            } else {
                showToast('error', data.error || 'Erreur');
            }
        })
        .catch(() => showToast('error', 'Erreur réseau'));
    });
}

// Gestion du dropdown
document.addEventListener('DOMContentLoaded', function() {
    const bell = document.getElementById('notifBell');
    const dropdown = document.getElementById('notifDropdown');
    const markAllBtn = document.getElementById('markAllReadBtn');

    if (bell) {
        bell.addEventListener('click', function(e) {
            e.stopPropagation();
            if (notifDropdownOpen) {
                dropdown.style.display = 'none';
                notifDropdownOpen = false;
            } else {
                dropdown.style.display = 'block';
                notifDropdownOpen = true;
                loadNotifications();
            }
        });
    }

    document.addEventListener('click', function(e) {
        if (notifDropdownOpen && !e.target.closest('.notif-wrapper')) {
            dropdown.style.display = 'none';
            notifDropdownOpen = false;
        }
    });

    if (markAllBtn) {
        markAllBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            markAllAsRead();
        });
    }

    // Mise à jour périodique du badge
    setInterval(() => {
        if (notifDropdownOpen) {
            loadNotifications();
        } else {
            fetch('/api/notifications/count?_=' + new Date().getTime())
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const badge = document.getElementById('notifBadge');
                    const count = data.count || 0;
                    if (badge) {
                        if (count > 0) {
                            badge.style.display = 'inline';
                            badge.textContent = count > 99 ? '99+' : count;
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                }
            })
            .catch(() => {});
        }
    }, 30000);

    // Chargement initial
    loadNotifications();
});

// ==============================================
// FORMULAIRES AJAX (pour les pages qui en ont)
// ==============================================
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('.ajax-form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const jsonData = {};
            formData.forEach((val, key) => { jsonData[key] = val; });

            fetch(this.action, {
                method: this.method || 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(jsonData)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('success', data.message || 'Succès !', '/utilisateurs');
                } else {
                    showToast('error', data.error || 'Erreur');
                }
            })
            .catch(err => showToast('error', 'Erreur réseau'));
        });
    });
});
