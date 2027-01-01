<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= (int)($errorCode ?? 404) ?> — <?= e($errorTitle ?? 'Error') ?> | Faizan Flix</title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('icons/faizan-flix-icon.svg') ?>">
  <link rel="stylesheet" href="<?= asset('css/design-tokens.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/global.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
</head>
<body>
  <main style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;">
    <section class="glass-panel" style="max-width:480px;width:100%;padding:40px 28px;text-align:center;">
      <div style="font-family:var(--ff-font-display);font-size:4.2rem;font-weight:900;background:var(--ff-grad-cinema);-webkit-background-clip:text;background-clip:text;color:transparent;line-height:1;">
        <?= (int)($errorCode ?? 404) ?>
      </div>
      <h1 style="font-size:1.5rem;margin:12px 0 8px;"><?= e($errorTitle ?? 'Page Not Found') ?></h1>
      <p class="text-secondary" style="margin-bottom:24px;"><?= e($errorMessage ?? 'The requested page could not be found.') ?></p>
      <a href="<?= url('/') ?>" class="btn btn-primary"><?= icon('home', 16) ?> Back to Home</a>
    </section>
  </main>
</body>
</html>
