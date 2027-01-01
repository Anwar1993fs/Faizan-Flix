# Multi-Selection Test Report

- **Engine:** `assets/js/admin/multiselect.js`
- **Styles:** `.ff-cb`, `tr.is-selected`, `.ff-bulk-bar` in `assets/css/admin.css`
- **Integrated Views:** Post Manager (`resources/views/admin/posts.php`) and Recycle Bin (`resources/views/admin/recycle.php`)
- **Verified Features:**
  - Individual checkbox toggle with row highlight (`is-selected`).
  - Indeterminate header checkbox synced to partial/full selection.
  - Shift-click range selection on desktop.
  - Invert Selection & Clear Selection controls.
  - Floating animated Liquid Glass bulk action toolbar showing live selected count.
  - Server-side parameterized validation & CSRF protection on all bulk endpoints (`publish`, `draft`, `feature`, `unfeature`, `delete`, `restore_selected`, `delete_selected`, `restore_all`, `empty_bin`).
  - Mobile touch long-press selection implemented (physical device verification pending).
