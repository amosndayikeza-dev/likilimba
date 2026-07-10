<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __t('login_title') ?></title>
    <link rel="stylesheet" href="/assets/css/inter-local.css">
    <link rel="stylesheet" href="/assets/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        body {
            background: #E8F5E9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            font-family: 'Inter', sans-serif;
        }
        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 20px;
        }
        .login-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(34, 84, 61, 0.15);
            padding: 40px 36px;
            border: 1px solid rgba(56, 161, 105, 0.1);
        }
        .login-logo {
            text-align: center;
            margin-bottom: 32px;
        }
        .login-logo i {
            font-size: 48px;
            color: var(--primary);
            background: var(--primary-bg);
            padding: 16px;
            border-radius: 50%;
        }
        .login-logo h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-dark);
            margin: 12px 0 4px;
        }
        .login-logo p {
            color: var(--gray-600);
            font-size: 14px;
            margin: 0;
        }
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        .form-group .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-600);
            font-size: 16px;
        }
        .form-group .form-control {
            padding-left: 44px;
            height: 48px;
            background: #F7FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            width: 100%;
            font-size: 14px;
            transition: 0.2s;
            font-family: 'Inter', sans-serif;
        }
        .form-group .form-control:focus {
            background: white;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(56, 161, 105, 0.12);
            outline: none;
        }
        .login-btn {
            width: 100%;
            padding: 14px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: 0.2s;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .login-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(56, 161, 105, 0.3);
        }
        .login-footer {
            text-align: center;
            margin-top: 24px;
            color: var(--gray-600);
            font-size: 13px;
        }
        .login-footer span {
            color: var(--gold);
            font-weight: 600;
        }
        .alert-danger {
            background: #FFF5F5;
            border: 1px solid #FED7D7;
            color: #9B2C2C;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .lang-selector {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 16px;
        }
        .lang-selector a {
            font-size: 12px;
            padding: 4px 12px;
            border-radius: 20px;
            text-decoration: none;
            color: var(--gray-600);
            border: 1px solid var(--gray-200);
            transition: 0.2s;
        }
        .lang-selector a:hover,
        .lang-selector a.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-logo">
                <i class="fas fa-hand-holding-dollar"></i>
                <h1><?= __t('app_name') ?></h1>
                <p><?= __t('welcome') ?></p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form action="/login" method="POST">
                <div class="form-group">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" name="email" class="form-control" placeholder="<?= __t('email') ?>" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="mot_de_passe" class="form-control" placeholder="<?= __t('password') ?>" required>
                </div>
                <button type="submit" class="login-btn">
                    <i class="fas fa-arrow-right-to-bracket"></i> <?= __t('login_button') ?>
                </button>
            </form>

            <div class="lang-selector">
                <?php 
                $langs = \App\Services\TranslationService::getInstance()->getAvailableLangs();
                $currentLang = \App\Services\TranslationService::getInstance()->getCurrentLang();
                foreach ($langs as $code): 
                    $label = \App\Services\TranslationService::getInstance()->getLangLabel($code);
                ?>
                    <a href="/api/lang/switch/<?= $code ?>" class="<?= $code === $currentLang ? 'active' : '' ?>">
                        <?= $label ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="login-footer">
                <i class="fas fa-shield-alt" style="margin-right: 6px;"></i> 
                <?= __t('login_title') ?>
            </div>
        </div>
    </div>
</body>
</html>
