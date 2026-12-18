POS Master - Admin Panel (Phase 1 UI Demo)

Open admin.html in a modern browser. The Admin Panel shares the Frontend's local Poppins font, core design tokens and responsive layout.

This is a frontend-only Phase 1 demo. Data is sample data held in JavaScript memory/local browser storage where indicated. No PHP, Laravel, MySQL, API, real authentication, or server-side persistence is included.

Implemented demo areas: Dashboard, Products, Categories, Units, Barcode Management, In Stock, Low Stock, Out of Stock, Stock History, Stock Adjustment, Sales, Purchases, Customers, Suppliers, Payments, Expenses, Reports, Employees, Roles & Permissions, Settings, Activity Logs, and Notifications.

Add/Edit/Delete forms and stock adjustment are demo interactions. Role permission checkboxes are UI demo only.

Phase 1 UI update:
- Backend Settings now manages Store Name, Currency Symbol, Accent Theme, Appearance, and Footer Text for both workspaces.
- Backend profile details can be edited from the top-right profile card; Frontend profile details remain view-only.
- Role & Permissions includes View/Add/Edit/Delete/Manage permission rows and a demo-role preview that applies page/action visibility in this browser prototype.
- Inventory uses each product's own minimum/maximum levels and stock adjustment searches by name, SKU, barcode, or ID with limited results.
- Barcode Management has a Code 128 live preview and print sheet using JsBarcode from jsDelivr.

Security/scale note: This is still a browser-local Phase 1 demo. Demo role gating is not secure authorization. Laravel authentication, server-enforced permissions, persistent shared settings, indexed database search, and server-side pagination are required for production and very large catalogues.
