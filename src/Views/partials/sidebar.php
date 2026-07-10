<!-- SIDEBAR -->
<aside class="sidebar" id="mainSidebar">
    <div class="sidebar-header">
        <i class="fas fa-hand-holding-dollar"></i>
        <span><?= __t('app_name') ?></span>
    </div>
    <nav class="sidebar-nav">
        <a href="/dashboard" class="nav-link <?= (strpos($_SERVER['REQUEST_URI'], 'dashboard') !== false) ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i> <?= __t('dashboard') ?>
        </a>
        <?php if (isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'SUPER_ADMIN'): ?>
            <a href="/utilisateurs" class="nav-link <?= (strpos($_SERVER['REQUEST_URI'], 'utilisateurs') !== false) ? 'active' : '' ?>">
                <i class="fas fa-users"></i> <?= __t('users') ?>
            </a>
        <?php endif; ?>
        <a href="/groupes" class="nav-link <?= (strpos($_SERVER['REQUEST_URI'], 'groupes') !== false) ? 'active' : '' ?>">
            <i class="fas fa-layer-group"></i> <?= __t('groups') ?>
        </a>

         <?php if (isset($_SESSION['global_role']) && $_SESSION['global_role'] === 'SUPER_ADMIN'): ?>
            <a href="/organisations" class="nav-link <?= (strpos($_SERVER['REQUEST_URI'], 'organisations') !== false) ? 'active' : '' ?>">
                <i class="fas fa-building"></i> Organisations
            </a>
        <?php endif; ?>

        <!-- Sélecteur de langue -->
        <div style="margin-top: 20px; border-top: 1px solid #2d4a3e; padding-top: 16px;">
            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                <?php 
                $langs = \App\Services\TranslationService::getInstance()->getAvailableLangs();
                $currentLang = \App\Services\TranslationService::getInstance()->getCurrentLang();
                foreach ($langs as $code): 
                    $label = \App\Services\TranslationService::getInstance()->getLangLabel($code);
                ?>
                    <a href="/api/lang/switch/<?= $code ?>" 
                       class="btn <?= $code === $currentLang ? 'btn-primary' : 'btn-outline' ?>" 
                       style="font-size:11px; padding:4px 10px; text-decoration:none; color:<?= $code === $currentLang ? 'white' : 'var(--gray-600)' ?>;">
                        <?= $label ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <a href="/logout" class="nav-link" style="margin-top: auto; border-top: 1px solid #2d4a3e;">
            <i class="fas fa-sign-out-alt"></i> <?= __t('logout') ?>
        </a>
    </nav>
</aside>

<!-- CONTENU PRINCIPAL -->
<main class="main-content">
    <header class="main-header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebarBtn" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <h1><?= htmlspecialchars($pageTitle ?? __t('dashboard')) ?></h1>
        </div>
        <div class="header-right" style="display:flex;align-items:center;gap:12px;">
            <div class="notif-wrapper" style="position:relative; margin-right:4px;">
                <button id="notifBell" class="btn btn-outline" style="padding:6px 10px; border-radius:50%; position:relative; background:transparent; border:1px solid var(--gray-300); cursor:pointer;" title="<?= __t('notifications') ?>">
                    <i class="fas fa-bell" style="font-size:18px; color:var(--gray-700);"></i>
                    <span id="notifBadge" class="badge badge-danger" style="position:absolute; top:-8px; right:-8px; font-size:9px; padding:2px 5px; border-radius:50%; display:none; background:var(--danger); color:white;">0</span>
                </button>
                <div id="notifDropdown" style="display:none; position:absolute; right:0; top:40px; min-width:280px; max-width:360px; background:white; border-radius:12px; box-shadow:0 10px 40px rgba(0,0,0,0.12); border:1px solid var(--gray-200); z-index:1000; padding:0; max-height:400px; overflow-y:auto;">
                    <div style="padding:10px 16px; border-bottom:1px solid var(--gray-200); display:flex; justify-content:space-between; align-items:center;">
                        <strong style="color:var(--gray-800); font-size:14px;"><?= __t('notifications') ?></strong>
                        <button id="markAllReadBtn" class="btn btn-outline" style="font-size:11px; padding:3px 10px;"><?= __t('mark_all_read') ?></button>
                    </div>
                    <div id="notifList" style="padding:4px 0;">
                        <div style="text-align:center; padding:20px; color:var(--gray-600); font-size:13px;">
                            <i class="fas fa-spinner fa-spin"></i> <?= __t('loading') ?>
                        </div>
                    </div>
                    <div style="padding:8px 16px; border-top:1px solid var(--gray-200); text-align:center;">
                        <a href="/notifications" style="color:var(--primary); text-decoration:none; font-size:13px;"><?= __t('notifications') ?></a>
                    </div>
                </div>
            </div>
            <span class="user-badge">
                <i class="fas fa-user-circle"></i>
                <?= htmlspecialchars($_SESSION['user_prenom'] ?? 'Admin') ?>
                <span style="font-size:10px; color:var(--gray-600); margin-left:8px;">
                    (<?= $_SESSION['global_role'] ?? 'USER' ?>)
                </span>
            </span>
        </div>
    </header>

    <div class="page-content">
