<?php
/** @var bool $mfaStep */
/** @var string $error */
$initialView = !empty($mfaStep) ? 'mfa' : 'login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive">
  <title>Sign In — Faizan Flix Studio</title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('icons/faizan-flix-icon.svg') ?>">
  <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/auth-glass.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/auth-animations.css') ?>">
</head>
<body class="ff-auth-page"<?= !empty($error) ? ' data-flash-msg="' . e($error) . '" data-flash-type="error"' : '' ?>>
  <main class="ff-auth-stage">
    <section class="ff-auth-card" data-auth-card>
      <!-- Angular Cut-Corner Glass Surface -->
      <div class="ff-auth-card-surface" aria-hidden="true"></div>

      <!-- Continuous Reflective SVG Outline tracing diagonal corners -->
      <svg class="ff-auth-card-border" viewBox="0 0 420 500" preserveAspectRatio="none" aria-hidden="true">
        <defs>
          <linearGradient id="ffAuthBorderGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#ff5964" stop-opacity="0.88"/>
            <stop offset="45%" stop-color="#e50914" stop-opacity="0.32"/>
            <stop offset="100%" stop-color="#b20710" stop-opacity="0.78"/>
          </linearGradient>
        </defs>
        <polygon points="32,1 419,1 419,468 388,499 1,499 1,32" fill="none" stroke="url(#ffAuthBorderGrad)" stroke-width="1.6"/>
      </svg>

      <!-- Decorative Diagonal Glass Fragments -->
      <span class="ff-auth-fragment ff-auth-fragment--tl" aria-hidden="true"></span>
      <span class="ff-auth-fragment ff-auth-fragment--br" aria-hidden="true"></span>

      <!-- Circular Red Energy Ring -->
      <span class="ff-auth-energy-ring" data-auth-ring aria-hidden="true"></span>

      <!-- View 1: Admin Login -->
      <div class="ff-auth-view<?= $initialView === 'login' ? ' is-active' : '' ?>" data-view="login" aria-hidden="<?= $initialView === 'login' ? 'false' : 'true' ?>">
        <div class="ff-auth-brand"><?= icon('shield', 14) ?> Faizan Flix Studio</div>
        <h1 class="ff-auth-title">Welcome <span>Back</span></h1>
        <p class="ff-auth-sub">Sign in to Faizan Flix Studio</p>

        <?php if (!empty($error) && $initialView === 'login'): ?>
          <div class="ff-auth-alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= admin_url('login') ?>">
          <?= csrf_field() ?>
          <div class="ff-auth-field">
            <label class="ff-auth-label" for="auth_user">Username</label>
            <input type="text" id="auth_user" name="username" class="ff-auth-input" placeholder="Username" required autocomplete="username">
          </div>
          <div class="ff-auth-field">
            <label class="ff-auth-label" for="auth_pass">Password</label>
            <div class="ff-auth-input-wrap">
              <input type="password" id="auth_pass" name="password" class="ff-auth-input" placeholder="Password" required autocomplete="current-password" style="padding-right:42px;">
              <button type="button" class="ff-auth-pw-toggle" data-auth-pw-toggle aria-label="Show or hide password"><?= icon('eye', 17) ?></button>
            </div>
          </div>
          <div class="ff-auth-meta">
            <label class="ff-auth-check">
              <input type="checkbox" name="remember" value="1">
              <span>Remember Me</span>
            </label>
            <button type="button" class="ff-auth-link" data-auth-switch="forgot">Forgot Password?</button>
          </div>
          <button type="submit" class="ff-auth-submit">Sign In &rarr;</button>
        </form>

        <div class="ff-auth-footer">
          <?= icon('lock', 13) ?>
          <span>Secure Admin Access</span>
        </div>
      </div>

      <!-- View 2: Forgot Password Guidance (No fake email claim) -->
      <div class="ff-auth-view" data-view="forgot" aria-hidden="true">
        <div class="ff-auth-brand"><?= icon('lock', 14) ?> Account Recovery</div>
        <h1 class="ff-auth-title">Reset <span>Access</span></h1>
        <p class="ff-auth-sub">Use your one-time recovery code or hosting CLI reset.</p>

        <div class="ff-auth-field" style="font-size:0.82rem;color:var(--auth-muted);line-height:1.65;background:rgba(10,10,10,0.55);border:1px solid rgba(255,100,110,0.18);border-radius:6px;padding:12px 14px;">
          Outbound email recovery is not configured on this server. To protect your admin account, reset credentials directly through your authorized server/database access or sign in with an enrolled MFA recovery code.
        </div>

        <button type="button" class="ff-auth-submit" data-auth-switch="login">&larr; Back to Sign In</button>

        <div class="ff-auth-footer">
          <?= icon('shield', 13) ?>
          <span>Protected Admin Recovery</span>
        </div>
      </div>

      <!-- View 3: MFA Verification -->
      <div class="ff-auth-view<?= $initialView === 'mfa' ? ' is-active' : '' ?>" data-view="mfa" aria-hidden="<?= $initialView === 'mfa' ? 'false' : 'true' ?>">
        <div class="ff-auth-brand"><?= icon('shield', 14) ?> Two-Factor Security</div>
        <h1 class="ff-auth-title">Security <span>Verification</span></h1>
        <p class="ff-auth-sub">Enter the 6-digit code from your authenticator app.</p>

        <?php if (!empty($error) && $initialView === 'mfa'): ?>
          <div class="ff-auth-alert" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= admin_url('mfa-verify') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="code" data-mfa-combined value="">
          <div class="ff-mfa-grid" aria-label="6-digit authenticator code">
            <?php for ($i = 1; $i <= 6; $i++): ?>
              <input type="text" inputmode="numeric" maxlength="1" class="ff-auth-input ff-mfa-digit" aria-label="Digit <?= $i ?>" autocomplete="one-time-code">
            <?php endfor; ?>
          </div>
          <button type="submit" class="ff-auth-submit">Verify &amp; Continue</button>
          <div style="text-align:center;margin-top:14px;">
            <button type="button" class="ff-auth-link" data-auth-switch="recovery">Use Recovery Code</button>
          </div>
        </form>
      </div>

      <!-- View 4: Recovery Code -->
      <div class="ff-auth-view" data-view="recovery" aria-hidden="true">
        <div class="ff-auth-brand"><?= icon('lock', 14) ?> Backup Access</div>
        <h1 class="ff-auth-title">Recovery <span>Code</span></h1>
        <p class="ff-auth-sub">Enter one of your single-use recovery codes.</p>

        <form method="POST" action="<?= admin_url('mfa-verify') ?>">
          <?= csrf_field() ?>
          <div class="ff-auth-field">
            <label class="ff-auth-label" for="auth_recovery">Recovery Code</label>
            <input type="text" id="auth_recovery" name="code" class="ff-auth-input" placeholder="XXXXX-XXXXX" required autocomplete="off">
          </div>
          <button type="submit" class="ff-auth-submit">Verify Recovery Code</button>
          <div style="text-align:center;margin-top:14px;">
            <button type="button" class="ff-auth-link" data-auth-switch="mfa">&larr; Back to 6-Digit Code</button>
          </div>
        </form>
      </div>
    </section>
  </main>

  <div id="ff-toast-container" aria-live="polite" aria-atomic="true"></div>
  <script src="<?= asset('js/components/toast.js') ?>" defer></script>
  <script src="<?= asset('js/auth-controller.js') ?>" defer></script>
</body>
</html>
