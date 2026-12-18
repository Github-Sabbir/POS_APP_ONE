POS MASTER - PHASE 1 FRONTEND + ADMIN PANEL

START HERE
1. Extract the ZIP.
2. Open Frontend/index.html for the POS cashier/front counter interface.
3. Open Backend/admin.html for the Admin Panel.
4. Use the Admin Panel link in the Frontend sidebar to switch to administration.

WHAT IS INCLUDED
- Frontend POS workspace with shared Poppins typography, theme-aware icons, sales cart, customer selection, discount, payment received, Return Amount and due calculation.
- Admin Panel with a matching design system and dedicated pages for Dashboard, Products, Categories, Units, Barcode Management, In Stock, Low Stock, Out of Stock, Stock In, Stock Out, Damaged Products, Stock History, Stock Adjustment, Sales, Purchases, Customers, Suppliers, Payments, Expenses, Reports, Employees, Roles & Permissions, Settings, Activity Logs and Notifications.
- 50 demo products, customers, suppliers, employees, sales, purchases and expense records; category and unit catalogues are also populated for demonstration.
- Demo Add/Edit/Delete forms, stock adjustment, search, role permission matrix, barcode product search/preview and print action.

IMPORTANT PHASE 1 LIMITS
This is HTML/CSS/Vanilla JavaScript only. There is no Laravel, PHP, MySQL, real API, server-side database, real authentication, multi-user synchronization, or production persistence. Some data is local browser demo state. Phase 2 will require Laravel for server-side authentication, database CRUD, permissions enforcement, stock transaction integrity, invoice/order persistence, supplier/customer balances, payment records, audit logs, backup/restore and multi-device synchronization.

The UI is designed to work locally/offline using bundled fonts, icons, CSS and JavaScript. Browser print may open a new tab/window; allow pop-ups for barcode printing.


PHASE 1 UPDATE NOTES (December 2026)
-----------------------------------
- Frontend navigation no longer contains Preferences, Settings, Help & Support, or Admin Panel. Frontend no longer contains the Local Data export/reset panel or its standalone handlers.
- Store name, currency symbol, accent color, appearance theme, and footer text are managed in Backend Settings and shared between the two browser workspaces.
- Product records support opening stock, per-product minimum stock alerts, per-product maximum stock capacity, and stock-level percentage.
- Inventory statuses use each product's own threshold: Normal above minimum, Low Stock at/below minimum while quantity is positive, and Out of Stock at zero.
- Stock Adjustment uses product search and displays a short matching result list rather than rendering the entire catalogue in the selector.
- Product tables include a Visible Columns control. Scrollbars are visually hidden while scroll interaction remains enabled. Sidebar hamburger supports desktop collapse and mobile drawer behavior.
- Barcode preview/print uses Code 128 through JsBarcode loaded from jsDelivr CDN; internet access is required for barcode rendering in the browser.
- Frontend profile is view-only; editable demo profile fields are in Backend. Role permissions are stored in browser demo data.

IMPORTANT PHASE 1 LIMITATIONS
-----------------------------
This remains a static HTML/CSS/JavaScript demonstration using browser localStorage. It is not a secure multi-user system: role permissions, profile data, and shared settings are demo-side controls, not server-enforced authorization. True authentication, permission enforcement, persistent centralized settings, audit-grade stock history, and indexed search at very large catalogue sizes (for example 100 million products) require the planned Laravel backend, database indexes, and server-side pagination/search. The Phase 1 stock search is only a small-catalogue demonstration and must not be represented as a 100-million-row production implementation.
- Backend role preview now applies demo page visibility and Add/Edit/Delete/Manage action checks using the saved permission matrix. This is UI-level demonstration only, not security enforcement.


PHASE 1 UPDATE NOTES (v5)
-------------------------
- Admin > Settings > Backup & Restore: download all store data as one .json backup file and restore it later from that file (Administrator only).
- Admin > Settings > Factory Reset: erases all records, settings, roles and permissions and returns the app to its original state (type RESET to confirm).
- The old "Export Demo Data / Reset Demo Data" panel was removed from Settings.
- Admin > Settings > Invoice & Receipt: 12 on/off options for the printed invoice (shop logo, shop name, invoice number, date, customer details, item SKU, unit price, subtotal, discount line, payment method, paid/return/due, footer note) plus an editable footer note and a preview button. Settings are shared with the Frontend.
- Invoices: Admin > Payments > View opens the invoice with a Print button. Frontend opens the invoice after each sale and from Orders > Receipt > View. Shared code: Frontend/assets/js/invoice.js.
- New "Shop Owner" role between Administrator and Manager (full operations access; no Activity Logs changes, no Settings delete, no role management).
- The "Preview as ..." role selector was removed from Roles & Permissions. The Administrator permission column is locked on.
- Suppliers no longer have Due / Opening Due.
- Notifications can be deleted one by one or all at once.
- Barcode Management: the gap setting now updates the live preview (shown as several labels) and is applied to both horizontal and vertical spacing when printing; a gap of 0 is respected. Product ID and Date label options now print.
- Admin tables use larger text; text that does not fit a column slides automatically (pauses on hover). Edit / Delete / Adjust buttons are grouped together.
- Fixed stray "," characters that appeared between table rows (for example on Stock Adjustment and Reports).
- Backup/restore and factory reset work on browser localStorage in Phase 1. Close the Frontend tab (or reload it) after a restore or reset.
