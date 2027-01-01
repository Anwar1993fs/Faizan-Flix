<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Core/Bootstrap.php';

use App\Core\Database;
use App\Core\Request;
use App\Security\Csrf;
use App\Security\Headers;
use App\Services\InstallerService;

Headers::apply(true);

$installed = InstallerService::isInstalled();
$step = (int)($_GET['step'] ?? 1);
$error = '';
$reqs = InstallerService::requirements();

if ($installed && $step !== 3) {
    $step = 3;
}

if (!$installed && Request::isPost()) {
    if (!Csrf::validate()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $action = (string)Request::post('action', '');
        if ($action === 'test_db') {
            $host = trim((string)Request::post('db_host', '127.0.0.1'));
            $port = max(1, (int)Request::post('db_port', 3306));
            $name = trim((string)Request::post('db_name', ''));
            $user = trim((string)Request::post('db_user', ''));
            $pass = (string)Request::post('db_pass', '');

            if ($name === '' || $user === '') {
                $error = 'Database name and username are required.';
            } elseif (!$reqs['all_ok']) {
                $error = 'Server requirements check failed. PHP 8.2+, required extensions and writable folders are needed.';
            } else {
                $test = Database::testConnection($host, $name, $user, $pass, $port);
                if ($test['ok']) {
                    $_SESSION['ff_install_db'] = [
                        'host' => $host,
                        'port' => $port,
                        'database' => $name,
                        'username' => $user,
                        'password' => $pass,
                    ];
                    header('Location: ?step=2');
                    exit;
                }
                $error = 'Database connection failed: ' . $test['error'];
            }
        } elseif ($action === 'install_now') {
            $dbCfg = $_SESSION['ff_install_db'] ?? null;
            if (!$dbCfg) {
                header('Location: ?step=1');
                exit;
            }
            $siteName = trim((string)Request::post('site_name', 'Faizan Flix'));
            $siteUrl = trim((string)Request::post('site_url', Request::baseUrl()));
            $adminUser = trim((string)Request::post('admin_user', ''));
            $adminPass = (string)Request::post('admin_pass', '');
            $adminPass2 = (string)Request::post('admin_pass_confirm', '');

            if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $adminUser)) {
                $error = 'Admin username must be 3-40 alphanumeric characters.';
                $step = 2;
            } elseif (strlen($adminPass) < 10) {
                $error = 'Admin password must be at least 10 characters long.';
                $step = 2;
            } elseif ($adminPass !== $adminPass2) {
                $error = 'Passwords do not match.';
                $step = 2;
            } else {
                $res = InstallerService::install($dbCfg, $siteName, $siteUrl, $adminUser, $adminPass);
                if ($res['ok']) {
                    unset($_SESSION['ff_install_db']);
                    header('Location: ?step=3');
                    exit;
                }
                $error = 'Installation error: ' . $res['error'];
                $step = 2;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Faizan Flix — Installer</title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('icons/faizan-flix-icon.svg') ?>">
  <link rel="stylesheet" href="<?= asset('css/design-tokens.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/global.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/installer.css') ?>">
</head>
<body>
  <main class="inst-page">
    <section class="inst-card">
      <div class="inst-head">
        <img src="<?= asset('icons/faizan-flix-icon.svg') ?>" alt="Faizan Flix">
        <h1 style="font-size:1.55rem;">Faizan Flix Installer</h1>
        <p class="text-secondary" style="font-size:0.86rem;margin-top:4px;">Simple three-step setup</p>
      </div>

      <div class="inst-steps">
        <div class="inst-step<?= $step === 1 ? ' active' : ($step > 1 ? ' done' : '') ?>">1. Database</div>
        <div class="inst-step<?= $step === 2 ? ' active' : ($step > 2 ? ' done' : '') ?>">2. Setup</div>
        <div class="inst-step<?= $step === 3 ? ' active' : '' ?>">3. Complete</div>
      </div>

      <?php if ($error !== ''): ?>
        <div class="inst-alert"><?= e($error) ?></div>
      <?php endif; ?>

      <?php if ($step === 1): ?>
        <?php if (!$reqs['all_ok']): ?>
          <div class="inst-alert">
            <?php if (!$reqs['php_ok']): ?>PHP 8.2+ required (detected <?= e($reqs['php_version']) ?>).<br><?php endif; ?>
            <?php if ($reqs['missing_extensions']): ?>Missing extensions: <?= e(implode(', ', $reqs['missing_extensions'])) ?>.<br><?php endif; ?>
            <?php if ($reqs['unwritable_dirs']): ?>Unwritable folders: <?= e(implode(', ', $reqs['unwritable_dirs'])) ?>.<?php endif; ?>
          </div>
        <?php endif; ?>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="test_db">
          <div class="form-grid-2">
            <div class="form-group"><label class="form-label">Database Host</label><input type="text" name="db_host" class="form-control" value="127.0.0.1" required></div>
            <div class="form-group"><label class="form-label">Port</label><input type="number" name="db_port" class="form-control" value="3306" required></div>
          </div>
          <div class="form-group"><label class="form-label">Database Name</label><input type="text" name="db_name" class="form-control" required placeholder="faizan_flix"></div>
          <div class="form-group"><label class="form-label">Database Username</label><input type="text" name="db_user" class="form-control" required placeholder="root"></div>
          <div class="form-group"><label class="form-label">Database Password</label><input type="password" name="db_pass" class="form-control" placeholder="Leave blank if none"></div>
          <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:6px;">Test &amp; Continue</button>
        </form>

      <?php elseif ($step === 2): ?>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="install_now">
          <div class="form-group"><label class="form-label">Website Name</label><input type="text" name="site_name" class="form-control" value="Faizan Flix" required></div>
          <div class="form-group"><label class="form-label">Website URL</label><input type="url" name="site_url" class="form-control" value="<?= e(Request::baseUrl()) ?>" required></div>
          <div class="form-group"><label class="form-label">Admin Username</label><input type="text" name="admin_user" class="form-control" required autocomplete="username"></div>
          <div class="form-group"><label class="form-label">Admin Password (min 10 characters)</label><input type="password" name="admin_pass" class="form-control" required minlength="10" autocomplete="new-password"></div>
          <div class="form-group"><label class="form-label">Confirm Password</label><input type="password" name="admin_pass_confirm" class="form-control" required minlength="10" autocomplete="new-password"></div>
          <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:6px;">Install Now</button>
        </form>

      <?php else: ?>
        <div style="text-align:center;padding:12px 0;">
          <div style="width:60px;height:60px;border-radius:18px;margin:0 auto 14px;display:flex;align-items:center;justify-content:center;background:rgba(16,185,129,0.2);border:1px solid rgba(16,185,129,0.5);color:var(--ff-green);">
            <?= icon('check', 30) ?>
          </div>
          <h2 style="margin-bottom:8px;">Installation Successful</h2>
          <p class="text-secondary" style="font-size:0.9rem;margin-bottom:24px;">
            Faizan Flix has been configured and the installer is now permanently locked.
          </p>
          <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <a href="<?= admin_url() ?>" class="btn btn-primary">Open Admin Panel</a>
            <a href="<?= url('/') ?>" class="btn">Visit Website</a>
          </div>
        </div>
      <?php endif; ?>
    </section>
  </main>
  <div id="ff-toast-container"></div>
  <script src="<?= asset('js/components/toast.js') ?>" defer></script>
</body>
</html>
