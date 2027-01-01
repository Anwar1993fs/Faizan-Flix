<?php
/** @var string $formType */
/** @var string $heading */
?>
<section class="section-container" style="max-width:740px;margin:0 auto;">
  <div class="section-head"><h1 class="section-title"><?= icon('message', 22) ?> <?= e($heading) ?></h1></div>

  <?php if ($formType === 'request'): ?>
    <form method="POST" action="<?= url('request') ?>">
      <?= csrf_field() ?>
      <div class="form-group"><label class="form-label">Movie / Series Name *</label><input type="text" name="title" class="form-control" required maxlength="200"></div>
      <div class="form-grid-2">
        <div class="form-group"><label class="form-label">Release Year</label><input type="text" name="release_year" class="form-control" maxlength="10"></div>
        <div class="form-group"><label class="form-label">Language</label><input type="text" name="language" class="form-control" maxlength="60"></div>
      </div>
      <div class="form-group"><label class="form-label">Additional Details</label><textarea name="details" class="form-control" maxlength="1000"></textarea></div>
      <div class="form-group"><label class="form-label">Optional Contact Info</label><input type="text" name="contact_info" class="form-control" maxlength="180"></div>
      <button type="submit" class="btn btn-primary">Submit Request</button>
    </form>

  <?php elseif ($formType === 'report'): ?>
    <form method="POST" action="<?= url('report') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="post_id" value="<?= (int)($_GET['post_id'] ?? 0) ?>">
      <div class="form-group"><label class="form-label">Episode (if applicable)</label><input type="text" name="episode_label" class="form-control" placeholder="e.g. S01E02"></div>
      <div class="form-group"><label class="form-label">Link / Server Name</label><input type="text" name="link_info" class="form-control" maxlength="500"></div>
      <div class="form-group"><label class="form-label">Issue Type *</label>
        <select name="error_type" class="form-control" required>
          <option value="Broken / Dead Link">Broken / Dead Link</option>
          <option value="Video Not Playing">Video Not Playing</option>
          <option value="Wrong Audio / Language">Wrong Audio / Language</option>
          <option value="Download Error">Download Error</option>
          <option value="Other">Other</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" maxlength="1000"></textarea></div>
      <button type="submit" class="btn btn-watch">Submit Report</button>
    </form>

  <?php elseif ($formType === 'contact'): ?>
    <form method="POST" action="<?= url('contact') ?>">
      <?= csrf_field() ?>
      <div class="form-group"><label class="form-label">Category</label>
        <select name="category" class="form-control">
          <option>General Feedback</option>
          <option>Technical Support</option>
          <option>Copyright / Takedown</option>
          <option>Business Inquiry</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Message *</label><textarea name="message" class="form-control" required maxlength="2000"></textarea></div>
      <div class="form-group"><label class="form-label">Optional Contact Info</label><input type="text" name="contact_info" class="form-control" maxlength="180"></div>
      <button type="submit" class="btn btn-primary">Send Message</button>
    </form>

  <?php elseif ($formType === 'settings'): ?>
    <p class="text-secondary" style="margin-bottom:18px;">
      Manage your local browser library data. Faizan Flix uses a single permanent Liquid Glass design with no account required.
    </p>
    <div style="display:grid;gap:12px;">
      <div class="glass-panel" style="padding:14px;display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div><strong>Continue Watching</strong><div class="text-muted" style="font-size:0.8rem;">Playback progress stored in this browser</div></div>
        <button type="button" class="btn btn-sm btn-danger" onclick="FFLibrary.clear('progress')">Clear</button>
      </div>
      <div class="glass-panel" style="padding:14px;display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div><strong>Watch History</strong><div class="text-muted" style="font-size:0.8rem;">Titles you viewed locally</div></div>
        <button type="button" class="btn btn-sm btn-danger" onclick="FFLibrary.clear('history')">Clear</button>
      </div>
      <div class="glass-panel" style="padding:14px;display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div><strong>Watch Later &amp; Favourites</strong><div class="text-muted" style="font-size:0.8rem;">Your bookmarked titles</div></div>
        <button type="button" class="btn btn-sm btn-danger" onclick="FFLibrary.clear('fav');FFLibrary.clear('later')">Clear</button>
      </div>
      <div class="glass-panel" style="padding:14px;display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div><strong>Recent Searches</strong><div class="text-muted" style="font-size:0.8rem;">Search suggestions history</div></div>
        <button type="button" class="btn btn-sm btn-danger" onclick="FFLibrary.clear('searches')">Clear</button>
      </div>
      <button type="button" class="btn btn-danger" onclick="FFLibrary.clear('all')">Clear All Local Data</button>
    </div>

  <?php else: ?>
    <div class="text-secondary" style="line-height:1.8;font-size:0.95rem;">
      <?= $pageBody ?? '<p>Information for this page can be managed directly from the Faizan Flix Studio Page Manager.</p>' ?>
    </div>
  <?php endif; ?>
</section>
