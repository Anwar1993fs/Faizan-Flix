# Faizan Flix — Installation Guide

1. Upload `Faizan-Flix-v1.0-Production.zip` to your compatible PHP 8.2+ hosting (or XAMPP `htdocs/faizan-flix`).
2. Extract the website files into your document root.
3. Create a new MySQL / MariaDB database (`utf8mb4_unicode_ci`).
4. Ensure `config/`, `storage/`, and `uploads/` are writable by PHP.
5. Open `/installer/` in your browser.
6. **Step 1:** Enter your database host, name, username, and password, then click **Test & Continue**.
7. **Step 2:** Enter your website name, URL, admin username, and a strong password (10+ characters), then click **Install Now**.
8. **Step 3:** Confirm **Installation Successful**. The installer is now permanently locked.
9. Log in at `/admin/` and immediately enable **TOTP MFA** under **Admin Profile**.
10. Verify HTTPS is enabled on production hosting and review **Security & Health**.
11. Start adding your authorized, licensed, or public-domain content in **Post Manager**.
