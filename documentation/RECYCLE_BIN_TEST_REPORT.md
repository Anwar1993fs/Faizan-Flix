# Recycle Bin Test Report

Executed via `tests/verify_recycle_bin.php` against live XAMPP MariaDB (`10.4.32-MariaDB`, database `faizan_flix`).

- **Total Assertions:** 17
- **Passed:** 17
- **Failed:** 0

Verified workflow:
1. Created test Movie, Watch Link, Download Link, Screenshot, and Category.
2. Verified Movie visible via public lookup (`PostModel::findBySlug`).
3. Soft-deleted all 5 records with `deleted_by = 1` and batch ID.
4. Verified deleted Movie hidden from public lookup.
5. Verified Recycle Bin summary counters (`movies`, `other`), search (`Audit`), type filter (`movie`), and `deleted_by_name`.
6. Restored all 5 records in one transaction; verified Movie visible publicly again.
7. Verified retention policy save (`30`) and invalid value rejection (`999`), then restored original retention setting.
8. Re-deleted test Movie & Category, permanently deleted them, and verified **0 orphan** watch links, download links, or screenshots remained.
