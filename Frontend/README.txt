POS MASTER — COMPLETE FRONTEND

HOW TO RUN
1. Extract the ZIP file.
2. Open the POS-Master-Full folder.
3. Double-click index.html, or open the folder in VS Code and use Live Server.

PAGES INCLUDED
Dashboard, New Sale (POS), Orders, Products, Customers, Suppliers, Inventory, Reports, Barcode Labels, Employees, Settings, Help & Support.

FEATURES
- Responsive desktop/tablet/mobile layout.
- Light and dark themes; theme preference is saved.
- Neon Green default accent, plus Neon Mint, Blue and Red accent choices.
- Product, customer, supplier and employee forms.
- POS cart, quantity controls, customer selection, discount, payment method and checkout.
- Stock automatically decreases after checkout.
- Orders history, low-stock alerts, dashboard metrics and reports.
- Barcode label preview/print with editable size, quantity, orientation and included fields.
- Search, JSON data export, localStorage persistence.

IMPORTANT
This is a complete FRONTEND DEMO built with HTML, CSS and vanilla JavaScript. It does not include a server/database, login authentication, cloud sync or real payment gateway. Data is stored in the browser localStorage on this computer/browser. Clearing browser data may erase the demo records. For a production POS, a backend and database must be connected.

No CDN or internet dependency is required. Local SVG icons are included. Poppins font files are referenced from assets/fonts if you add your local font files; otherwise the system sans-serif fallback is used.

Phase 1 UI update:
- Frontend Preferences, Settings, Help & Support, and Admin Panel navigation were removed, including the frontend Settings/Help page functions and Local Data export/reset controls.
- Store name, currency, accent theme, dark/light appearance, and footer are read from Backend-managed shared browser settings.
- Product records support opening stock, individual minimum and maximum stock levels, stock percentage, and edit controls.
- Product and Inventory tables include search, sorting, visible-column controls, and horizontal overflow support.
- Stock Adjustment uses a short product-search result list.
- Barcode Labels has a live Code 128 preview and print sheet. JsBarcode is loaded from jsDelivr, so barcode rendering needs internet access.
