StockMate – InfinityFree redeploy package
===========================================

This ZIP was prepared for redeploying StockMate to InfinityFree.

Folder contents:
- htdocs/   -> upload the CONTENTS of this folder into InfinityFree's htdocs folder
- database/ -> import stockmate_DB_infinityfree_redeploy.sql using InfinityFree phpMyAdmin
- docs/     -> reference notes only; do not need to upload

Before uploading:
1. Create a MySQL database in InfinityFree Control Panel.
2. Open htdocs/config.php.
3. Replace these 4 placeholder values:
   - sqlXXX.infinityfree.com
   - if0_XXXXXXXX_stockmate
   - if0_XXXXXXXX
   - PASTE_YOUR_INFINITYFREE_DATABASE_PASSWORD_HERE

Upload:
1. In FileZilla, connect to your InfinityFree FTP account.
2. Open the remote htdocs folder.
3. Upload the CONTENTS of this package's htdocs folder, not the htdocs folder itself.

Database:
1. Open InfinityFree phpMyAdmin.
2. Select your StockMate database.
3. Import database/stockmate_DB_infinityfree_redeploy.sql.

Test URLs after upload:
- https://YOUR-DOMAIN.infinityfreeapp.com/
- https://YOUR-DOMAIN.infinityfreeapp.com/top_page.php
- https://YOUR-DOMAIN.infinityfreeapp.com/login.php

Files changed for redeploy:
- config.php: added local/InfinityFree database switching and placeholders.
- index.php: added site-root redirect to top_page.php.
- .htaccess: added DirectoryIndex and disabled directory listing.
- update_quantity.php: added missing backend used by items.php quantity buttons/sliders.
- login.php: fixed broken EmailJS JavaScript after registration.
- goodbye.php: removed broken EmailJS JavaScript that used a destroyed session.
- my_page.php: fixed low-stock display variable and removed broken empty JavaScript block.
- stockmate_DB_infinityfree_redeploy.sql: added DROP TABLE IF EXISTS statements for redeploy/reset import.
