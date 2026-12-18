(() => {
  "use strict";
  const $ = (s) => document.querySelector(s),
    $$ = (s) => [...document.querySelectorAll(s)],
    esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
  let globalSettings = {
    store: "My Store",
    currency: "৳",
    accent: "#39ff14",
    theme: "light",
    footer: "POS Master",
    ...(window.POS_API_DATA?.settings || {}),
  };
  const money = (n) =>
    (globalSettings.currency || "৳") + Number(n || 0).toLocaleString("en-BD", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const products = window.POS_API_DATA?.products || [],
    customers = window.POS_API_DATA?.customers || [],
    suppliers = window.POS_API_DATA?.suppliers || [];
  const employees = [];
  const sales = window.POS_API_DATA?.sales || [],
    purchases = window.POS_API_DATA?.purchases || [],
    expenses = window.POS_API_DATA?.expenses || [];
  const damaged = [],
    stockHistory = [];
  const categories = window.POS_API_DATA?.categories || [],
    units = window.POS_API_DATA?.units || [];
  let barcodeSettings = {
      width: 36,
      height: 17,
      orientation: "Portrait",
      gap: 2,
      quantity: 12,
      fields: { shop: true, name: true, barcode: true, price: true, expiry: false },
    },
    barcodeLoaded = false,
    barcodeLoading = false;
  const roles = [],
    permissionList = [];
  let rolesLoaded = false,
    rolesLoading = false,
    usersLoaded = false,
    usersLoading = false,
    activityLoaded = false,
    activityLoading = false,
    notificationsLoaded = false,
    notificationsLoading = false;
  const notices = [],
    activityEntries = [];
  const currentUser = window.POS_CURRENT_USER || { roles: [], role_permissions: [], permissions: [] };
  let adminProfile = {
    name: currentUser.name || document.querySelector(".profile strong")?.textContent || "User",
    role: (currentUser.roles || []).join(", ") || document.querySelector(".profile small")?.textContent || "Authenticated User",
    photo: currentUser.profile_image || "",
    email: currentUser.email || "",
    phone: currentUser.phone || "",
    address: currentUser.address || "",
  };
  let page = "Dashboard",
    search = "",
    activeModal = null,
    stockSort = "name",
    reportPeriod = "Last 7 days",
    editingHardwareId = null,
    editingPaymentMethodId = null;
  const allCollections = {
    products,
    customers,
    suppliers,
    employees,
    categories,
    units,
    sales,
    purchases,
    expenses,
    roles,
    damaged,
    stockHistory,
    notifications: notices,
  };
  products.forEach((p) => {
    p.minStock = Number.isFinite(Number(p.minStock)) ? Number(p.minStock) : 5;
    p.maxStock = Math.max(p.minStock + 1, Number(p.maxStock) || 50);
  });
  const persist = () => {}; // Business records are persisted only through authenticated Laravel APIs.

  const permissionModule = {
    notification: "Notifications",
    product: "Products",
    customer: "Customers",
    supplier: "Suppliers",
    employee: "Employees",
    category: "Categories",
    unit: "Units",
    role: "Roles & Permissions",
    expense: "Expenses",
    purchase: "Purchases",
    sale: "Sales",
    damaged: "Damaged Products",
  };
  function permissionKey(module, action) {
    const maps = {
      Dashboard: { View: "reports.view" },
      Products: {
        View: "products.view",
        Add: "products.create",
        Edit: "products.update",
        Delete: "products.delete",
        Manage: "products.update",
      },
      Categories: {
        View: "directories.view",
        Add: "directories.manage",
        Edit: "directories.manage",
        Delete: "directories.manage",
        Manage: "directories.manage",
      },
      Units: {
        View: "directories.view",
        Add: "directories.manage",
        Edit: "directories.manage",
        Delete: "directories.manage",
        Manage: "directories.manage",
      },
      Barcode: { View: "products.view", Manage: "products.update" },
      "In Stock": { View: "products.view" },
      "Low Stock": { View: "products.view" },
      "Out of Stock": { View: "products.view" },
      "Stock In": { View: "purchases.view" },
      "Stock Out": { View: "sales.view" },
      "Stock Adjustment": { View: "products.view", Add: "inventory.adjust", Manage: "inventory.adjust" },
      Sales: { View: "sales.view" },
      Purchases: { View: "purchases.view", Add: "purchases.create" },
      Customers: {
        View: "directories.view",
        Add: "directories.manage",
        Edit: "directories.manage",
        Delete: "directories.manage",
        Manage: "directories.manage",
      },
      Suppliers: {
        View: "directories.view",
        Add: "directories.manage",
        Edit: "directories.manage",
        Delete: "directories.manage",
        Manage: "directories.manage",
      },
      Payments: { View: "reports.view", Add: "sales.create", Manage: "payments.manage" },
      Expenses: {
        View: "expenses.manage",
        Add: "expenses.manage",
        Edit: "expenses.manage",
        Delete: "expenses.manage",
        Manage: "expenses.manage",
      },
      Reports: { View: "reports.view" },
      Employees: { View: "users.manage", Add: "users.manage", Edit: "users.manage", Delete: "users.manage", Manage: "users.manage" },
      "Roles & Permissions": {
        View: "users.manage",
        Add: "users.manage",
        Edit: "users.manage",
        Delete: "users.manage",
        Manage: "users.manage",
      },
      Settings: { View: "settings.manage", Manage: "settings.manage" },
      "Activity Logs": { View: "reports.view" },
      "Backup & Restore": { View: "backups.manage", Manage: "backups.manage" },
      Hardware: {
        View: "hardware.manage",
        Add: "hardware.manage",
        Edit: "hardware.manage",
        Delete: "hardware.manage",
        Manage: "hardware.manage",
      },
    };
    return maps[module]?.[action] || null;
  }
  function canAccess(module, action = "View") {
    if (module === "Notifications" && (action === "View" || action === "Delete")) return true;
    const roles = currentUser.roles || [];
    if (roles.includes("Super Admin") || roles.includes("Administrator")) return true;
    const key = permissionKey(module, action);
    if (!key) return false;
    const direct = (currentUser.permissions || []).find((p) => p.key === key);
    if (direct) return !!direct.allowed;
    return (currentUser.role_permissions || []).includes(key);
  }
  const head = (title, sub, action = "") =>
    `<div class="page-head"><div><div class="eyebrow">POS MASTER / ADMINISTRATION</div><h1>${title}</h1><p>${sub}</p></div><div class="actions">${action}</div></div>`;
  const btn = (label, action, primary = false) =>
    `<button class="btn ${primary ? "primary" : ""}" data-action="${action}">${label}</button>`;
  const panel = (title, body, tools = "") =>
    `<section class="panel"><div class="admin-toolbar"><h3>${title}</h3>${tools}</div>${body}</section>`;
  const stat = (label, value, ico, note) =>
    `<article class="stat-card"><div class="stat-top"><span>${label}</span><span class="stat-icon"><img src="../Frontend/assets/icons/${ico}.svg" alt=""></span></div><div class="stat-value">${value}</div><div class="stat-note">${note}</div></article>`;
  const pill = (v, kind = "") => `<span class="pill ${kind}">${v}</span>`;
  function table(headers, rows) {
    if (Array.isArray(rows)) rows = rows.join("");
    return `<div class="table-wrap"><table class="admin-table"><thead><tr>${headers.map((h) => `<th>${h}</th>`).join("")}</tr></thead><tbody>${rows || `<tr><td colspan="${headers.length}" class="empty-state">No matching records</td></tr>`}</tbody></table></div>`;
  }
  function actions(type, id, extra = "") {
    let m = permissionModule[type] || type;
    return `<div class="admin-actions">${canAccess(m, "Edit") ? `<button class="btn small" data-edit="${type}:${id}">Edit</button>` : ""}${canAccess(m, "Delete") ? `<button class="btn small danger" data-delete="${type}:${id}">Delete</button>` : ""}${type === "employee" ? `<button class="btn small" data-user-permissions="${id}">Permissions</button>` : ""}${extra}</div>`;
  }
  function listPage(title, sub, data, cols, type, addLabel) {
    let rows = data
      .filter((x) => JSON.stringify(x).toLowerCase().includes(search.toLowerCase()))
      .map(
        (x) =>
          `<tr>${cols.map((c) => `<td>${c.render ? c.render(x) : (x[c.key] ?? "—")}</td>`).join("")}<td>${actions(type, x.id)}</td></tr>`,
      )
      .join("");
    return `${head(title, sub, canAccess(title, "Add") ? btn(`＋ ${addLabel}`, "add:" + type, true) : "")}${panel(`${title} (${data.length})`, table([...cols.map((c) => c.label), "Actions"], rows), `<input class="field-search" id="tableSearch" placeholder="Search ${title.toLowerCase()}..." value="${search}">`)}`;
  }
  function dashboard() {
    let low = products.filter((p) => p.stock > 0 && p.stock <= p.minStock),
      out = products.filter((p) => p.stock === 0),
      inStock = products.filter((p) => p.stock > p.minStock),
      revenue = sales.reduce((a, x) => a + Number(x.total || 0), 0);
    let recent = sales
      .slice(0, 8)
      .map(
        (x) =>
          `<tr><td>#${x.id}</td><td>${esc(x.customer || "Walk-in")}</td><td>${esc(x.date || "")}</td><td>${money(x.total)}</td><td>${pill(x.status || "Paid", x.status === "Due" ? "warn" : "")}</td></tr>`,
      )
      .join("");
    let restock = low
      .slice(0, 5)
      .map((x) => `<tr><td>${esc(x.name)}</td><td>${esc(x.sku)}</td><td>${pill(x.stock + " left", "warn")}</td></tr>`)
      .join("");
    let total = Math.max(1, products.length),
      a = (inStock.length / total) * 100,
      b = (low.length / total) * 100;
    return `${head("Dashboard", "Store performance and operational overview.", btn("Export Report", "export", true))}<section class="admin-kpis" id="dashboardKpis">${stat("Total Sales", money(revenue), "banknote", "Saved transactions")}${stat("Total Products", products.length, "package", "Database catalogue")}${stat("Total Customers", customers.length, "users", "Database customers")}${stat("Low Stock Items", low.length, "alert-triangle", "Below reorder level")}</section><div class="admin-grid"><section class="panel sales-performance"><div class="admin-toolbar"><h3>Sales Overview</h3><span class="pill">Last 7 days</span></div><div class="mini-chart">${(() => {
      const days = Array.from({ length: 7 }, (_, i) => {
        const key = POSDate.daysAgo(6 - i);
        return {
          label: POSDate.weekday(key),
          total: sales.filter((x) => String(x.date).slice(0, 10) === key).reduce((v, x) => v + Number(x.total || 0), 0),
        };
      });
      const max = Math.max(1, ...days.map((x) => x.total));
      return days
        .map(
          (x) =>
            `<i style="height:${Math.max(4, (x.total / max) * 100)}%" data-day="${x.label}" title="${x.label}: ${money(x.total)}"></i>`,
        )
        .join("");
    })()}</div></section><section class="panel inventory-status"><div class="admin-toolbar"><h3>Inventory Status</h3><span class="pill">${products.length} products</span></div><div class="inventory-donut-wrap"><div class="inventory-donut" style="background:conic-gradient(#20b66b 0 ${a}%,#f0a629 ${a}% ${a + b}%,#e45c65 ${a + b}% 100%)"><div><b>${products.length}</b><small>Products</small></div></div><div class="inventory-legend"><div><i class="in"></i>In Stock <b>${inStock.length}</b></div><div><i class="low"></i>Low Stock <b>${low.length}</b></div><div><i class="out"></i>Out of Stock <b>${out.length}</b></div></div></div></section></div><div class="dashboard-recent">${panel("Recent Sales", table(["Invoice", "Customer", "Date", "Total", "Status"], recent))}</div><div class="dashboard-restock">${panel("Restock Attention", table(["Product", "SKU", "Available"], restock))}</div>`;
  }
  function inventoryData(kind) {
    let data =
      kind === "In Stock"
        ? products.filter((p) => p.stock > p.minStock)
        : kind === "Low Stock"
          ? products.filter((p) => p.stock > 0 && p.stock <= p.minStock)
          : kind === "Out of Stock"
            ? products.filter((p) => p.stock <= 0)
            : products;
    const st = (p) => (p.stock <= 0 ? 0 : p.stock <= p.minStock ? 1 : 2);
    return [...data].sort((a, b) =>
      stockSort === "stock"
        ? a.stock - b.stock
        : stockSort === "price"
          ? a.price - b.price
          : stockSort === "status"
            ? st(a) - st(b)
            : a.name.localeCompare(b.name),
    );
  }
  function stockRow(p) {
    let pct = Math.min(100, Math.max(0, (p.stock / (p.maxStock || 50)) * 100)),
      status = p.stock <= 0 ? "Out of Stock" : p.stock <= p.minStock ? "Low Stock" : "Normal";
    return `<tr><td><b>${esc(p.name)}</b><small class="muted-block">${esc(p.sku)}</small></td><td>${esc(p.category)}</td><td>${money(p.price)}</td><td><div class="stock-bar"><span style="width:${pct}%"></span></div><small class="muted-block">${pct.toFixed(0)}% of ${p.maxStock}</small></td><td>${p.stock}</td><td>${pill(status, status === "Normal" ? "" : status === "Low Stock" ? "warn" : "danger")}</td><td>${actions("product", p.id, canAccess("Stock Adjustment", "Manage") ? `<button class="btn small" data-adjust="${p.id}">Adjust</button>` : "")}</td></tr>`;
  }
  function inventoryPage(kind) {
    let data = inventoryData(kind),
      desc =
        kind === "In Stock"
          ? "Products above their individual minimum-stock thresholds."
          : kind === "Low Stock"
            ? "Only products at or below their own minimum-stock threshold."
            : "Products with zero available quantity.";
    let rows = data.map(stockRow).join("");
    return `${head(kind, desc, btn("＋ Stock Adjustment", "adjust-stock", true))}${panel(
      `${kind} Products · ${data.length}`,
      table(["Product", "Category", "Price", "Stock Level", "Quantity", "Status", "Actions"], rows),
      `<div class="actions"><input class="field-search" id="tableSearch" placeholder="Search product name, SKU or ID..." value="${esc(search)}"><select id="stockSort" class="select">${[
        ["name", "Name"],
        ["stock", "Stock"],
        ["price", "Price"],
        ["status", "Status"],
      ]
        .map((o) => `<option value="${o[0]}" ${stockSort === o[0] ? "selected" : ""}>Sort: ${o[1]}</option>`)
        .join(
          "",
        )}</select><details class="columns-menu"><summary class="btn small">Columns</summary><div class="columns-pop">${["Product", "Category", "Price", "Stock Level", "Quantity", "Status", "Actions"].map((x, i) => `<label><input type="checkbox" data-admin-col="${i}" checked> ${x}</label>`).join("")}</div></details></div>`,
    )}`;
  }
  function stockHistoryPage() {
    return `${head("Stock History", "Audit trail of stock movements, sales deductions and receipts.")}${panel(
      `Recent Stock Movements (${stockHistory.length})`,
      table(
        ["Date", "Product", "Movement", "Quantity", "Updated By"],
        stockHistory
          .filter((x) => JSON.stringify(x).toLowerCase().includes(search.toLowerCase()))
          .map(
            (x) =>
              `<tr><td>${x.date}</td><td>${x.product}</td><td>${x.type}</td><td>${x.qty > 0 ? "+" : ""}${x.qty}</td><td>${x.by}</td></tr>`,
          )
          .join(""),
      ),
      `<input class="field-search" id="tableSearch" placeholder="Search history..." value="${search}">`,
    )}`;
  }
  function rolePage() {
    return `${head("Roles & Permissions", "Manage database-backed roles and the server-enforced permission matrix.", btn("＋ Add Role", "add:role", true))}${panel(
      "Role Directory",
      table(
        ["Role", "Users", "Description", "Actions"],
        roles.map(
          (r) =>
            `<tr><td><b>${esc(r.name)}</b>${r.is_system ? '<small class="muted-block">System role</small>' : ""}</td><td>${r.users}</td><td>${esc(r.description || "")}</td><td>${r.is_system ? '<span class="muted-block">Protected</span>' : actions("role", r.id)}</td></tr>`,
        ),
      ),
    )}<section class="panel" style="margin-top:16px"><div class="admin-toolbar"><h3>Permission Matrix</h3><span class="form-hint">Changes are saved to MySQL and enforced by Laravel middleware. System roles are protected.</span></div><div class="table-wrap"><table class="permission-table"><thead><tr><th>Module / Permission</th>${roles.map((r) => `<th>${esc(r.name)}</th>`).join("")}</tr></thead><tbody>${permissionList.map((p) => `<tr><td>${esc(p.module)} · ${esc(p.key)}</td>${roles.map((r) => `<td><input type="checkbox" data-role-permission="${r.id}:${p.id}" ${r.permissions.includes(p.key) ? "checked" : ""} ${r.is_system ? "disabled" : ""} aria-label="${esc(r.name)} ${esc(p.key)}"></td>`).join("")}</tr>`).join("") || `<tr><td colspan="${roles.length + 1}" class="empty-state">No permission records are configured. Run the Super Admin assignment command first.</td></tr>`}</tbody></table></div><div style="padding:14px 17px">${btn("Save Permissions", "save-permissions", true)}</div></section>`;
  }
  function barcodeCfg() {
    return {
      w: Number($("#barcodeWidth")?.value || barcodeSettings.width || 36),
      h: Number($("#barcodeHeight")?.value || barcodeSettings.height || 17),
      orientation: $("#barcodeOrientation")?.value || barcodeSettings.orientation || "Portrait",
      gap: Number($("#barcodeGap")?.value || barcodeSettings.gap || 2),
      qty: Number($("#barcodeQty")?.value || barcodeSettings.quantity || 12),
      fields: {
        shop: !!$("#barcodeShop")?.checked,
        name: !!$("#barcodeName")?.checked,
        barcode: !!$("#barcodeBarcode")?.checked,
        price: !!$("#barcodePrice")?.checked,
        expiry: !!$("#barcodeExpiry")?.checked,
      },
    };
  }
  function selectedBarcodeProduct() {
    const id = Number($("#barcodeProduct")?.value || window.selectedBarcodeId || 0);
    return products.find((p) => Number(p.id) === id) || products[0] || null;
  }
  function labelInner(p, fields) {
    const code = p.barcode || p.sku || String(p.id);
    return `${fields.shop ? `<small>${esc(globalSettings.store || "")}</small>` : ""}${fields.name ? `<strong>${esc(p.name)}</strong>` : ""}${fields.barcode ? `<svg class="code128" data-code="${esc(code)}"></svg><small>${esc(code)}</small>` : ""}${fields.price ? `<b>${money(p.price)}</b>` : ""}${fields.expiry && p.expiryDate ? `<small>Exp: ${esc(p.expiryDate)}</small>` : ""}`;
  }
  function updateAdminBarcodePreview() {
    const p = selectedBarcodeProduct(),
      cfg = barcodeCfg(),
      preview = $("#barcodePreview");
    if (!preview) return;
    if (!p) {
      preview.innerHTML = '<span class="empty-state">No products available.</span>';
      return;
    }
    preview.innerHTML = labelInner(p, cfg.fields);
    preview.style.width = `${cfg.w}mm`;
    preview.style.minHeight = `${cfg.h}mm`;
    preview.style.gap = `${cfg.gap}px`;
    if (window.JsBarcode && cfg.fields.barcode) {
      const svg = preview.querySelector(".code128");
      if (svg)
        try {
          JsBarcode(svg, p.barcode || p.sku || String(p.id), { format: "CODE128", displayValue: false, margin: 0, height: 28, width: 1 });
        } catch {
          svg.textContent = p.barcode || p.sku || String(p.id);
        }
    }
  }
  async function loadBarcodeSettings(force = false) {
    if (barcodeLoaded && !force) {
      applyBarcodeSettingsToForm();
      return;
    }
    if (barcodeLoading) return;
    barcodeLoading = true;
    try {
      const r = await POSApi.barcodeSettings();
      barcodeSettings = { ...barcodeSettings, ...(r.data || {}), fields: { ...barcodeSettings.fields, ...(r.data?.fields || {}) } };
      barcodeLoaded = true;
      applyBarcodeSettingsToForm();
    } catch (e) {
      toast(`Barcode settings could not be loaded: ${e.message}`);
    } finally {
      barcodeLoading = false;
    }
  }
  function applyBarcodeSettingsToForm() {
    if (!$("#barcodeWidth")) return;
    const s = barcodeSettings;
    $("#barcodeWidth").value = s.width;
    $("#barcodeHeight").value = s.height;
    $("#barcodeOrientation").value = s.orientation;
    $("#barcodeGap").value = s.gap;
    $("#barcodeQty").value = s.quantity;
    for (const key of ["shop", "name", "barcode", "price", "expiry"]) {
      const el = $("#barcode" + key[0].toUpperCase() + key.slice(1));
      if (el) el.checked = !!s.fields[key];
    }
    updateAdminBarcodePreview();
  }
  async function saveBarcodeSettings() {
    if (!canAccess("Settings", "Manage")) return toast("Settings permission denied");
    const c = barcodeCfg(),
      payload = { width: c.w, height: c.h, orientation: c.orientation, gap: c.gap, quantity: c.qty, fields: c.fields };
    try {
      const r = await POSApi.saveBarcodeSettings(payload);
      barcodeSettings = r.data;
      barcodeLoaded = true;
      toast("Barcode settings saved in MySQL.");
    } catch (e) {
      toast(`Barcode settings save failed: ${e.message}`);
    }
  }
  function barcodePage() {
    const c = barcodeSettings;
    return `${head("Barcode Labels", "Configure persistent label settings, select a database product and print Code 128 labels.", btn("Print Labels", "print-barcode", true))}${panel(
      "Label Configuration",
      `<div class="admin-form-grid" style="padding:17px"><div class="field"><label>Label Width (mm)</label><input id="barcodeWidth" type="number" min="10" max="100" value="${c.width}" ${canAccess("Settings", "Manage") ? "" : "disabled"}></div><div class="field"><label>Label Height (mm)</label><input id="barcodeHeight" type="number" min="10" max="100" value="${c.height}" ${canAccess("Settings", "Manage") ? "" : "disabled"}></div><div class="field"><label>Orientation</label><select id="barcodeOrientation" ${canAccess("Settings", "Manage") ? "" : "disabled"}><option>Portrait</option><option>Landscape</option></select></div><div class="field"><label>Print Gap (mm)</label><input id="barcodeGap" type="number" min="0" max="20" value="${c.gap}" ${canAccess("Settings", "Manage") ? "" : "disabled"}></div><div class="field"><label>Quantity</label><input id="barcodeQty" type="number" min="1" max="500" value="${c.quantity}" ${canAccess("Settings", "Manage") ? "" : "disabled"}></div><div class="field full"><label>Include on Label</label><div class="actions">${[
        ["shop", "Shop Name"],
        ["name", "Product Name"],
        ["barcode", "Barcode"],
        ["price", "Price"],
        ["expiry", "Expiry Date"],
      ]
        .map(
          ([k, l]) =>
            `<label class="inv-opt"><input type="checkbox" id="barcode${k[0].toUpperCase() + k.slice(1)}" ${c.fields[k] ? "checked" : ""} ${canAccess("Settings", "Manage") ? "" : "disabled"}> ${l}</label>`,
        )
        .join("")}</div></div><div class="field full">${btn("Save Barcode Settings", "save-barcode-settings", true)}</div></div>`,
    )}${panel("Product Selection", `<div style="padding:17px"><input id="barcodeSearch" class="field-search" placeholder="Search name, SKU or barcode"><div id="barcodeMatches" class="actions" style="margin:10px 0"></div><label class="field"><span>Selected Product</span><select id="barcodeProduct">${products.map((p) => `<option value="${p.id}">${esc(p.name)} · ${esc(p.sku || p.barcode || p.id)}</option>`).join("")}</select></label></div>`)}${panel("Live Print Preview", `<div style="padding:17px"><div class="barcode-preview-panel"><div id="barcodePreview" class="label-sample">Select a product to preview.</div></div></div>`)}`;
  }
  function settingsPage() {
    const inv = POSInvoice.read();
    return `${head("Settings", "Manage the store identity, currency, appearance, invoice, backup and reset.")}<div class="admin-grid equal">${panel("Store Information", `<div style="padding:17px" class="admin-form-grid"><div class="field"><label>Store Name</label><input id="adminStoreName" value="${esc(globalSettings.store || "My Store")}"></div><div class="field"><label>Currency Symbol</label><select id="adminCurrency"><option ${globalSettings.currency === "৳" ? "selected" : ""}>৳</option><option ${globalSettings.currency === "$" ? "selected" : ""}>$</option><option ${globalSettings.currency === "€" ? "selected" : ""}>€</option></select></div><div class="field full"><label>Accent Theme</label><div class="color-options"><button class="color-dot ${globalSettings.accent === "#39ff14" ? "active" : ""}" style="background:#39ff14" data-global-color="#39ff14" title="Neon Green"></button><button class="color-dot ${globalSettings.accent === "#00ffb3" ? "active" : ""}" style="background:#00ffb3" data-global-color="#00ffb3" title="Neon Mint"></button><button class="color-dot ${globalSettings.accent === "#635bdb" ? "active" : ""}" style="background:#635bdb" data-global-color="#635bdb" title="Blue"></button><button class="color-dot ${globalSettings.accent === "#e63946" ? "active" : ""}" style="background:#e63946" data-global-color="#e63946" title="Red"></button></div></div><div class="field"><label>Store Address</label><input id="adminAddress" value="${esc(globalSettings.address || "")}"></div><div class="field"><label>Phone Number</label><input id="adminPhone" value="${esc(globalSettings.phone || "")}"></div><div class="field"><label>Store Email (optional)</label><input id="adminEmail" type="email" value="${esc(globalSettings.email || "")}"></div><div class="field"><label>Logo URL</label><input id="adminLogo" type="url" placeholder="https://..." value="${esc(globalSettings.logo || "")}"></div><div class="field"><label>Favicon (PNG, ICO, SVG, WEBP)</label><input id="adminFaviconFile" type="file" accept=".png,.ico,.svg,.webp,.jpg,.jpeg"></div><div class="field"><label>Favicon Actions</label><div class="actions"><button type="button" class="btn small" data-action="upload-favicon">Upload Favicon</button><button type="button" class="btn small" data-action="reset-favicon">Reset Default</button></div></div><div class="field"><label>Sidebar Brand Name</label><input id="adminBrandName" value="${esc(globalSettings.brandName || "POS Master")}"></div><div class="field"><label>Sidebar Subtitle</label><input id="adminBrandSubtitle" value="${esc(globalSettings.brandSubtitle || "Retail management")}"></div><div class="field"><label>Upload Store Logo</label><input id="adminLogoFile" type="file" accept=".png,.jpg,.jpeg,.webp,.svg"></div><div class="field"><label>Logo Actions</label><button type="button" class="btn small" data-action="upload-logo">Upload / Replace Logo</button></div><div class="field full"><label>Footer Text</label><input id="adminFooter" value="${esc(globalSettings.footer || "")}"></div><div class="field"><label>Invoice Paper Size</label><select id="adminInvoiceSize">${["Thermal 58mm", "Thermal 80mm", "A5", "A4"].map((x) => `<option ${(globalSettings.invoiceSize || "Thermal 80mm") === x ? "selected" : ""}>${x}</option>`).join("")}</select></div><div class="field"><label>Tax / VAT (%)</label><input id="adminTax" type="number" min="0" max="100" step="0.01" value="${Number(globalSettings.tax || 0)}"></div><div class="field full"><button class="btn primary" data-action="save-settings">Save Store Settings</button></div></div>`)}${panel("Appearance", `<div style="padding:17px"><div class="settings-row"><div><b>Light / Dark Mode</b><small>Theme is shared with the Frontend workspace.</small></div><button class="btn" data-action="toggle-theme">${globalSettings.theme === "dark" ? "Switch to Light" : "Switch to Dark"}</button></div><div class="admin-form-grid appearance-grid"><div class="field"><label>Font size of product tiles (px)</label><input id="appearanceTileFont" type="number" min=10 max=28 value="${Number(globalSettings.productTileFontSize || 14)}"></div><div class="field"><label>Text color</label><input id="appearanceTextColor" type="color" value="${esc(globalSettings.textColor || "#263238")}"></div><div class="field"><label>Background color</label><input id="appearanceBackground" type="color" value="${esc(globalSettings.backgroundColor || "#f5f7fb")}"></div><div class="field"><label>Panel color</label><input id="appearancePanel" type="color" value="${esc(globalSettings.panelColor || "#ffffff")}"></div><div class="field"><label>Animation</label><select id="appearanceMotion"><option value="1" ${globalSettings.animationsEnabled !== false ? "selected" : ""}>Enabled</option><option value="0" ${globalSettings.animationsEnabled === false ? "selected" : ""}>Disabled</option></select></div><div class="field"><label>Scroll reveal / parallax</label><select id="appearanceScroll"><option value="1" ${globalSettings.scrollEffectsEnabled !== false ? "selected" : ""}>Enabled</option><option value="0" ${globalSettings.scrollEffectsEnabled === false ? "selected" : ""}>Disabled</option></select></div><div class="field full"><button class="btn primary" data-action="save-appearance">Save Appearance</button><button class="btn" data-action="fps-check">Run 5-second FPS Performance Check</button><small id="fpsResult" class="muted-block">Performance check runs only when requested.</small></div></div></div>`)}${panel("Invoice & Receipt", `<div style="padding:17px"><p class="form-hint" style="margin-bottom:12px">Turn each part of the printed invoice on or off. Changes save instantly and apply to every invoice.</p><div class="inv-opts">${POSInvoice.options.map((o) => `<label class="inv-opt"><input type="checkbox" data-inv-opt="${o.key}" ${inv[o.key] ? "checked" : ""}> ${o.label}</label>`).join("")}</div><div class="field" style="margin-top:14px"><label>Invoice Footer Note</label><textarea data-inv-note rows="2">${esc(inv.note)}</textarea></div><div class="actions" style="margin-top:14px">${btn("Preview Invoice", "preview-invoice")}</div></div>`)}${panel("Backup & Restore", `<div style="padding:17px"><p>Download a real MySQL .sql dump. Restore first creates an automatic safety backup; confirm the exact DB_DATABASE value from your .env before importing.</p><div class="actions" style="margin-top:14px"><button class="btn primary" data-action="backup-download" ${canAccess("Backup & Restore", "Manage") ? "" : "disabled"}>Download SQL Backup</button><label class="btn" for="sqlRestoreFile">Choose SQL Restore File</label><input id="sqlRestoreFile" type="file" accept=".sql,.txt" hidden><input id="restoreDatabaseConfirm" placeholder="Type exact DB_DATABASE" aria-label="Confirm database name"></div><div id="backupHistory" class="form-hint" style="margin-top:12px">Backup history loads when this page opens.</div><small class="form-hint" style="display:block;margin-top:10px">Restore is destructive. The automatic pre-restore SQL backup must succeed before import proceeds.</small></div>`)}${panel("bKash Payment Gateway", `<div style="padding:17px" class="admin-form-grid"><label class="inv-opt"><input id="bkashEnabled" type="checkbox"> Enable bKash checkout</label><div class="field"><label>Mode</label><select id="bkashMode"><option value="sandbox">Sandbox</option><option value="live">Live</option></select></div><div class="field"><label>Merchant Account</label><input id="bkashMerchant" autocomplete="off"></div><div class="field"><label>Payment Number</label><input id="bkashNumber" autocomplete="off"></div><div class="field"><label>API Base URL (optional)</label><input id="bkashBaseUrl" type="url" placeholder="Default selected by mode"></div><div class="field"><label>Timeout (seconds)</label><input id="bkashTimeout" type="number" min="5" max="60" value="30"></div><div class="field"><label>App Key</label><input id="bkashAppKey" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved credential"></div><div class="field"><label>App Secret</label><input id="bkashAppSecret" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved credential"></div><div class="field"><label>Username</label><input id="bkashUsername" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved credential"></div><div class="field"><label>Password</label><input id="bkashPassword" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved credential"></div><div class="field full"><small id="bkashConfigStatus">Configuration status loads from server.</small><div class="actions"><button class="btn primary" data-action="bkash-save" ${canAccess("Settings", "Manage") ? "" : "disabled"}>Save Encrypted Configuration</button><button class="btn" data-action="bkash-test" ${canAccess("Settings", "Manage") ? "" : "disabled"}>Test Connection</button></div></div><div class="field full"><b>Recent bKash Transactions</b><div id="bkashHistory" class="form-hint">Loading transactions…</div></div></div>`)}${panel("Configurable Payment Methods", `<div style="padding:17px"><div class="field"><label>Payment Method Name</label><input id="paymentMethodName" placeholder="e.g. Bank Transfer"></div><button class="btn primary" data-action="payment-method-save" ${canAccess("Payments", "Manage") ? "" : "disabled"}>Save Payment Method</button><div id="paymentMethodList" class="form-hint" style="margin-top:14px">Loading configured methods…</div></div>`)}${panel("Hardware Devices", `<div style="padding:17px"><p class="form-hint">Connection tests require browser permission and a real peripheral. Driver/manual and network devices are never marked connected by a browser-only check.</p><div class="admin-form-grid"><div class="field"><label>Device Name</label><input id="hwName" placeholder="Receipt Printer"></div><div class="field"><label>Device ID</label><input id="hwCode" placeholder="STORE-PRINTER-01"></div><div class="field"><label>Device Type</label><select id="hwType"><option value="receipt_printer">Receipt Printer</option><option value="barcode_scanner">Barcode Scanner</option><option value="cash_drawer">Cash Drawer</option><option value="card_reader">Card Reader</option><option value="weighing_scale">Weighing Scale</option><option value="customer_display">Customer Display</option><option value="pos_terminal">POS Terminal</option><option value="label_printer">Label Printer</option><option value="other">Other</option></select></div><div class="field"><label>Location</label><input id="hwLocation" placeholder="Checkout 1"></div><div class="field"><label>Connection Type</label><select id="hwConnection"><option value="usb">USB / WebUSB</option><option value="serial">Serial / Web Serial</option><option value="bluetooth">Bluetooth / Web Bluetooth</option><option value="keyboard_wedge">Keyboard Wedge Scanner</option><option value="driver">Installed OS Driver</option><option value="network">Network</option><option value="manual">Manual</option></select></div><div class="field"><label>Printer Type</label><select id="hwPrinter"><option value="">Not applicable</option><option value="escpos">ESC/POS</option><option value="windows_driver">Windows Driver</option><option value="raw">Raw</option></select></div><div class="field"><label>Paper Size</label><select id="hwPaper"><option value="">Not applicable</option><option value="58mm">58mm</option><option value="80mm">80mm</option><option value="a4">A4</option></select></div><div class="field"><label>Baud Rate (serial)</label><input id="hwBaud" type="number" value="9600"></div><div class="field"><label>USB Vendor ID (optional)</label><input id="hwVendor" type="number"></div><div class="field"><label>USB Product ID (optional)</label><input id="hwProduct" type="number"></div><div class="field"><label>Network Address (optional)</label><input id="hwAddress" placeholder="192.168.1.50"></div><div class="field"><label>Network Port (optional)</label><input id="hwPort" type="number" placeholder="9100"></div><div class="field"><label>Scanner Prefix</label><input id="hwScannerPrefix" placeholder="Optional prefix"></div><div class="field"><label>Scanner Suffix</label><input id="hwScannerSuffix" placeholder="Enter / Tab"></div><div class="field"><label>Scale Protocol / Unit</label><input id="hwScaleProtocol" placeholder="e.g. serial-line / kg"></div><div class="field"><label>Customer Display Protocol</label><input id="hwDisplayProtocol" placeholder="Vendor protocol"></div><div class="field"><label>Print Mode</label><select id="hwPrintMode"><option value="browser">Browser / OS dialog</option><option value="serial">Direct Serial ESC/POS</option><option value="driver">Installed Driver</option></select></div><label class="inv-opt"><input id="hwCashDrawer" type="checkbox"> Cash drawer pulse enabled</label><label class="inv-opt"><input id="hwDefault" type="checkbox"> Default device</label><label class="inv-opt"><input id="hwEnabled" type="checkbox" checked> Device enabled</label><div class="field full"><button class="btn primary" data-action="hardware-save" ${canAccess("Hardware", "Manage") ? "" : "disabled"}>Save Device Configuration</button></div></div><div id="hardwareDeviceList" class="form-hint" style="margin-top:16px">Loading saved devices…</div></div>`)}${panel("Factory Reset", `<div style="padding:17px"><p>All application data will be permanently cleared. Only the currently logged-in Super Admin account, its role assignments and permissions will remain unchanged. No backup will be created.</p><div class="actions" style="margin-top:14px"><button class="btn danger" data-action="factory-reset" ${(currentUser.roles || []).includes("Super Admin") ? "" : "disabled"}>Factory Reset</button></div></div>`)}</div>`;
  }
  async function loadHardwareDevices() {
    const host = $("#hardwareDeviceList");
    if (!host) return;
    host.textContent = "Loading saved devices…";
    try {
      const response = await POSApi.hardwareDevices();
      const devices = response.data || [];
      if (!devices.length) {
        host.innerHTML = '<div class="empty-state">No hardware devices configured yet.</div>';
        return;
      }
      host.innerHTML = devices
        .map((device) => {
          const enabled = [true, 1, "1"].includes(device.is_enabled);
          const type = String(device.device_type || "other")
            .replaceAll("_", " ")
            .replace(/\b\w/g, (c) => c.toUpperCase());
          return `<div class="settings-row hardware-device-row" style="gap:12px;align-items:center;border:1px solid var(--border);border-radius:10px;padding:12px;margin:8px 0"><div style="min-width:0;flex:1"><b>${esc(device.name || "Unnamed device")}</b><small style="display:block">${esc(type)} · ${esc(device.device_code || "")} · ${esc(device.location || "No location")}</small><small style="display:block;color:${enabled ? "#16834a" : "#b54747"}">${enabled ? "Enabled" : "Disabled"}</small></div><div class="actions" style="display:flex;gap:6px;flex-wrap:wrap"><button class="btn small" data-hw-edit="${Number(device.id)}">Edit</button><button class="btn small ${enabled ? "danger" : "primary"}" data-hw-enabled-toggle="${Number(device.id)}" data-enabled="${enabled ? "1" : "0"}" ${canAccess("Hardware", "Manage") ? "" : "disabled"}>${enabled ? "Turn OFF" : "Turn ON"}</button><button class="btn small" data-hw-test="${Number(device.id)}">Test</button><button class="btn small danger" data-hw-delete="${Number(device.id)}">Delete</button></div></div>`;
        })
        .join("");
    } catch (error) {
      host.textContent = `Could not load hardware devices: ${error.message}`;
    }
  }
  async function loadPaymentMethods() {
    const host = $("#paymentMethodList");
    if (!host) return;
    host.textContent = "Loading configured methods…";
    try {
      const response = await POSApi.managePaymentMethods();
      const methods = response.data || [];
      host.innerHTML = methods.length
        ? methods
            .map(
              (method) =>
                `<div class="settings-row" style="gap:10px;padding:9px 0"><span><b>${esc(method.name)}</b> · ${[true, 1, "1"].includes(method.is_active) ? "Active" : "Inactive"}</span><span class="actions"><button class="btn small" data-pm-edit="${Number(method.id)}">Edit</button><button class="btn small" data-pm-toggle="${Number(method.id)}" data-active="${[true, 1, "1"].includes(method.is_active) ? "0" : "1"}">${[true, 1, "1"].includes(method.is_active) ? "Disable" : "Enable"}</button></span></div>`,
            )
            .join("")
        : "No configurable payment methods found.";
    } catch (error) {
      host.textContent = `Could not load payment methods: ${error.message}`;
    }
  }
  function svgLineChart(rows, labelKey, valueKey, formatValue = (v) => money(v)) {
    const data = (rows || []).map((x) => ({ label: String(x[labelKey] ?? ""), value: Number(x[valueKey] || 0) }));
    if (!data.length) return '<div class="empty-state">No database records available for this chart.</div>';
    const W = 640,
      H = 220,
      L = 42,
      R = 12,
      T = 16,
      B = 38,
      max = Math.max(1, ...data.map((x) => x.value)),
      step = (W - L - R) / Math.max(1, data.length - 1);
    const pts = data.map((x, i) => `${L + i * step},${T + (H - T - B) * (1 - x.value / max)}`).join(" ");
    const dots = data
      .map((x, i) => {
        const cx = L + i * step,
          cy = T + (H - T - B) * (1 - x.value / max);
        return `<circle cx="${cx}" cy="${cy}" r="4"><title>${esc(x.label)}: ${esc(formatValue(x.value))}</title></circle>`;
      })
      .join("");
    const labels = data
      .map((x, i) => `<text x="${L + i * step}" y="${H - 12}" text-anchor="middle">${esc(x.label.slice(0, 10))}</text>`)
      .join("");
    return `<div class="chart-scroll"><svg class="data-chart" viewBox="0 0 ${W} ${H}" role="img" aria-label="${esc(labelKey)} line chart"><line x1="${L}" y1="${H - B}" x2="${W - R}" y2="${H - B}"/><line x1="${L}" y1="${T}" x2="${L}" y2="${H - B}"/><polyline points="${pts}" fill="none" stroke="var(--primary)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>${dots}${labels}</svg></div>`;
  }
  function svgBarChart(rows, labelKey, valueKey, formatValue = (v) => money(v)) {
    const data = (rows || []).map((x) => ({ label: String(x[labelKey] ?? ""), value: Number(x[valueKey] || 0) }));
    if (!data.length) return '<div class="empty-state">No database records available for this chart.</div>';
    const W = 640,
      H = 230,
      L = 12,
      R = 12,
      T = 18,
      B = 54,
      slot = (W - L - R) / data.length,
      bw = Math.min(48, slot * 0.62),
      max = Math.max(1, ...data.map((x) => x.value));
    const bars = data
      .map((x, i) => {
        const h = ((H - T - B) * x.value) / max,
          y = H - B - h,
          cx = L + i * slot + (slot - bw) / 2;
        return `<rect x="${cx}" y="${y}" width="${bw}" height="${h}" rx="5"><title>${esc(x.label)}: ${esc(formatValue(x.value))}</title></rect><text x="${cx + bw / 2}" y="${H - 30}" text-anchor="middle">${esc(x.label.slice(0, 11))}</text>`;
      })
      .join("");
    return `<div class="chart-scroll"><svg class="data-chart" viewBox="0 0 ${W} ${H}" role="img" aria-label="${esc(labelKey)} bar chart"><line x1="${L}" y1="${H - B}" x2="${W - R}" y2="${H - B}"/>${bars}</svg></div>`;
  }
  function svgStackedStaff(rows) {
    if (!rows?.length) return '<div class="empty-state">No staff sales found in this period.</div>';
    const max = Math.max(1, ...rows.map((x) => Number(x.revenue) || 0));
    return `<div class="staff-stack-list">${rows
      .map((x) => {
        const rev = Number(x.revenue) || 0,
          due = Number(x.due) || 0,
          paid = Math.max(0, rev - due);
        return `<div class="staff-stack-row"><div class="staff-stack-label"><b>${esc(x.staff)}</b><small>${Number(x.orders)} orders · ${money(rev)}</small></div><div class="staff-stack-track"><i class="staff-paid" style="width:${(paid / max) * 100}%"></i><i class="staff-due" style="width:${(due / max) * 100}%"></i></div></div>`;
      })
      .join(
        "",
      )}<div class="staff-stack-legend"><span><i class="staff-paid"></i>Collected</span><span><i class="staff-due"></i>Due</span></div></div>`;
  }
  function reportsPage() {
    const now = new Date();
    now.setHours(0, 0, 0, 0);
    const to = now.toISOString().slice(0, 10);
    const fromDate = new Date(now);
    if (reportPeriod === "Last 7 days") fromDate.setDate(fromDate.getDate() - 6);
    else if (reportPeriod === "This month") fromDate.setDate(1);
    else if (reportPeriod === "This year") fromDate.setMonth(0, 1);
    const from = fromDate.toISOString().slice(0, 10);
    return `${head("Reports", "Real database analytics for the selected period.", `<button class="btn primary" data-action="export-report">Export CSV</button><select id="reportPeriod"><option ${reportPeriod === "Last 7 days" ? "selected" : ""}>Last 7 days</option><option ${reportPeriod === "This month" ? "selected" : ""}>This month</option><option ${reportPeriod === "This year" ? "selected" : ""}>This year</option></select>`)}
 <div class="admin-kpis"><div id="reportGross">${stat("Gross Sales", "—", "banknote", "Loading MySQL analytics")}</div><div id="reportOrders">${stat("Completed Sales", "—", "shopping-cart", "Selected period")}</div><div id="reportExpenses">${stat("Expenses", "—", "receipt", "Selected period")}</div><div id="reportNet">${stat("Net After Expenses", "—", "wallet", "Gross sales less expenses")}</div></div>
 <div class="admin-grid equal"><section class="panel"><div class="admin-toolbar"><h3>Daily Sales</h3><span class="pill">${from} – ${to}</span></div><div id="reportDaily" style="padding:16px">Loading…</div></section><section class="panel"><div class="admin-toolbar"><h3>Top Products</h3></div><div id="reportProducts" style="padding:16px">Loading…</div></section></div>
 <div class="admin-grid equal"><section class="panel"><div class="admin-toolbar"><h3>Payment Methods</h3></div><div id="reportPayments" style="padding:16px">Loading…</div></section><section class="panel"><div class="admin-toolbar"><h3>Inventory Snapshot</h3></div><div id="reportInventory" style="padding:16px">Loading…</div></section></div><div class="admin-grid equal"><section class="panel"><div class="admin-toolbar"><h3>Revenue vs Expense</h3></div><div id="reportRevenueExpense" style="padding:16px">Loading…</div></section><section class="panel"><div class="admin-toolbar"><h3>Hourly Sales Trend</h3><input id="reportHourDate" type="date" value="${to}"></div><div id="reportHourly" style="padding:16px">Loading…</div></section></div>
 <div class="admin-grid equal"><section class="panel"><div class="admin-toolbar"><h3>Product-by-date Trend</h3><select id="reportTrendProduct"><option value="">All Products</option>${products.map((p) => `<option value="${Number(p.id)}">${esc(p.name)}</option>`).join("")}</select></div><div id="reportProductTrend" style="padding:16px">Loading…</div></section><section class="panel"><div class="admin-toolbar"><h3>Staff Sales Performance</h3></div><div id="reportStaff" style="padding:16px">Loading…</div></section></div>`;
  }
  function purchasesPage() {
    const rows = purchases
      .map(
        (x) =>
          `<tr><td>#${x.id}</td><td>${esc(x.reference)}</td><td>${esc(x.date)}</td><td>${esc(x.supplier)}</td><td>${money(x.total)}</td><td>${money(x.paid)}</td><td>${money(x.due)}</td><td>${pill(x.due > 0 ? "Due" : "Paid", x.due > 0 ? "warn" : "")}</td><td>${x.due > 0 && canAccess("Purchases", "Add") ? `<button class="btn small primary" data-collect-purchase="${x.id}">Pay Supplier</button>` : ""}</td></tr>`,
      )
      .join("");
    return `${head("Purchases", "Receive supplier stock and record supplier payments.", canAccess("Purchases", "Add") ? btn("＋ New Purchase", "add:purchase", true) : "")}${panel("Purchase Register", table(["ID", "Reference", "Date", "Supplier", "Total", "Paid", "Due", "Status", "Action"], rows))}`;
  }
  function openCollectPurchasePayment(purchase) {
    const due = Number(purchase.due || 0),
      methods = (window.POS_API_DATA?.paymentMethods || []).filter((m) => String(m.name).toLowerCase() !== "bkash");
    $("#modalRoot").innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="collectPurchasePaymentForm"><div class="modal-head"><h3>Supplier Payment · ${esc(purchase.reference)}</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><p>Outstanding supplier balance: <b>${money(due)}</b></p><div class="admin-form-grid"><div class="field"><label>Amount</label><input name="amount" type="number" min="0.01" max="${due}" step="0.01" value="${due.toFixed(2)}" required></div><div class="field"><label>Payment Method</label><select name="method">${methods.map((m) => `<option value="${esc(m.name)}">${esc(m.name)}</option>`).join("") || "<option>Cash</option>"}</select></div><div class="field"><label>Reference (optional)</label><input name="reference" maxlength="120"></div><div class="field full"><button class="btn primary" style="width:100%">Record Supplier Payment</button></div></div></form></div>`;
    $("#collectPurchasePaymentForm").onsubmit = async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target),
        amount = Number(fd.get("amount"));
      if (amount <= 0 || amount > due + 0.009) return toast("Payment amount must be within supplier due.");
      const key = crypto.randomUUID ? crypto.randomUUID() : `suppay-${purchase.id}-${Date.now()}`;
      try {
        await POSApi.addPurchasePayment(purchase.id, {
          idempotency_key: key,
          amount,
          method: fd.get("method"),
          reference: fd.get("reference") || null,
        });
        const fresh = await POSApi.reload();
        purchases.splice(0, purchases.length, ...fresh.purchases);
        suppliers.splice(0, suppliers.length, ...fresh.suppliers);
        $("#modalRoot").innerHTML = "";
        render();
        toast("Supplier payment recorded in MySQL.");
      } catch (err) {
        toast(`Supplier payment failed: ${err.message}`);
      }
    };
  }
  function paymentPage() {
    let rows = sales
      .map(
        (x) =>
          `<tr><td>#${x.id}</td><td>${esc(x.customer)}</td><td>${esc(x.method)}</td><td>${money(x.total)}</td><td>${pill(x.status, x.status === "Due" ? "warn" : "")}</td><td>${btn("View", "view:" + x.id)} ${Number(x.due) > 0 && canAccess("Payments", "Add") ? `<button class="btn small primary" data-collect-payment="${x.id}">Collect</button>` : ""}</td></tr>`,
      )
      .join("");
    return `${head("Payment Management", "Record customer payments, verify bKash checkout and track invoice balances.")}${panel("Payment History", table(["Reference", "Customer", "Method", "Invoice Total", "Status", "Action"], rows), `<input class="field-search" id="tableSearch" placeholder="Search payments..." value="${search}">`)}`;
  }
  function openCollectPayment(sale) {
    const due = Math.max(0, Number(sale.total) - Number(sale.received));
    const methods = window.POS_API_DATA?.paymentMethods || [];
    $("#modalRoot").innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="collectPaymentForm"><div class="modal-head"><h3>Collect Invoice Payment · #${sale.id}</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><p>Outstanding balance: <b>${money(due)}</b></p><div class="admin-form-grid"><div class="field"><label>Amount</label><input name="amount" type="number" min="0.01" max="${due}" step="0.01" value="${due.toFixed(2)}" required></div><div class="field"><label>Payment Method</label><select name="method">${methods.map((m) => `<option value="${esc(m.name)}">${esc(m.name)}</option>`).join("") || "<option>Cash</option>"}</select></div><div class="field"><label>Reference (optional)</label><input name="reference" maxlength="120"></div><div class="field full"><button class="btn primary" style="width:100%">Continue Payment</button></div></div></form></div>`;
    const collectForm = $("#collectPaymentForm"),
      amountInput = collectForm.querySelector("[name=amount]"),
      methodInput = collectForm.querySelector("[name=method]");
    const updateAmount = () => {
      const bkash = String(methodInput.value).toLowerCase() === "bkash";
      amountInput.disabled = bkash;
      if (bkash) amountInput.value = due.toFixed(2);
    };
    methodInput.addEventListener("change", updateAmount);
    updateAmount();
    collectForm.onsubmit = async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target),
        method = String(fd.get("method") || "Cash"),
        amount = method.toLowerCase() === "bkash" ? due : Number(fd.get("amount"));
      if (amount <= 0 || amount > due + 0.009) return toast("Payment amount must be within the outstanding balance.");
      if (method.toLowerCase() === "bkash" && Math.abs(amount - due) > 0.009)
        return toast("bKash checkout must settle the full outstanding invoice balance.");
      const key = crypto.randomUUID ? crypto.randomUUID() : `pay-${sale.id}-${Date.now()}`;
      try {
        if (method.toLowerCase() === "bkash") {
          const r = await POSApi.initiateBkash({ sale_id: sale.id, idempotency_key: key });
          if (!r.data?.redirect_url) throw new Error("bKash checkout URL was not returned.");
          $("#modalRoot").innerHTML = "";
          window.location.assign(r.data.redirect_url);
          return;
        }
        await POSApi.addSalePayment(sale.id, { idempotency_key: key, amount, method, reference: fd.get("reference") || null });
        const fresh = await POSApi.reload();
        sales.splice(0, sales.length, ...fresh.sales);
        customers.splice(0, customers.length, ...fresh.customers);
        $("#modalRoot").innerHTML = "";
        render();
        toast("Customer payment saved in MySQL.");
      } catch (err) {
        toast(`Payment could not be recorded: ${err.message}`);
      }
    };
  }
  function expensePage() {
    return listPage(
      "Expenses",
      "Track operating costs and expense categories.",
      expenses,
      [
        { key: "id", label: "ID" },
        { key: "title", label: "Expense" },
        { key: "category", label: "Category" },
        { key: "date", label: "Date" },
        { key: "amount", label: "Amount", render: (x) => money(x.amount) },
      ],
      "expense",
      "Add Expense",
    );
  }
  async function loadUsers(force = false) {
    if (usersLoaded && !force) return;
    if (usersLoading) return;
    usersLoading = true;
    try {
      const r = await POSApi.users();
      employees.splice(
        0,
        employees.length,
        ...(r.data || []).map((u) => ({
          ...u,
          status: u.is_active ? "Active" : "Inactive",
          role: u.role || u.roles?.map((x) => x.name).join(", ") || "Unassigned",
        })),
      );
      usersLoaded = true;
      if (page === "Employees") render();
    } catch (e) {
      toast(`Employees could not be loaded: ${e.message}`);
    } finally {
      usersLoading = false;
    }
  }
  async function loadRoles(force = false) {
    if (rolesLoaded && !force) return;
    if (rolesLoading) return;
    rolesLoading = true;
    try {
      const [rr, pr] = await Promise.all([POSApi.roles(), POSApi.permissions()]);
      roles.splice(
        0,
        roles.length,
        ...(rr.data || []).map((r) => ({ ...r, permissions: Array.isArray(r.permissions) ? r.permissions : [] })),
      );
      permissionList.splice(0, permissionList.length, ...(pr.data || []));
      rolesLoaded = true;
      if (page === "Roles & Permissions" || page === "Employees") render();
    } catch (e) {
      toast(`Roles & Permissions could not be loaded: ${e.message}`);
    } finally {
      rolesLoading = false;
    }
  }
  async function loadActivityLogs(force = false) {
    if (activityLoaded && !force) return;
    if (activityLoading) return;
    activityLoading = true;
    try {
      const r = await POSApi.activityLogs();
      const rows = Array.isArray(r.data) ? r.data : r.data?.data || [];
      activityEntries.splice(
        0,
        activityEntries.length,
        ...rows.map((x) => ({
          id: x.id,
          date: x.created_at ? POSDate.format(x.created_at) : "",
          user: x.user_name || x.user?.name || "System",
          role: x.user_role || "",
          activity: x.action || "",
          module: x.module || "",
          result: x.result || "success",
          details: x.details || {},
        })),
      );
      activityLoaded = true;
      if (page === "Activity Logs") render();
    } catch (e) {
      toast(`Activity Logs could not be loaded: ${e.message}`);
    } finally {
      activityLoading = false;
    }
  }
  async function loadNotifications(force = false) {
    if (notificationsLoaded && !force) return;
    if (notificationsLoading) return;
    notificationsLoading = true;
    try {
      const r = await POSApi.notifications();
      notices.splice(
        0,
        notices.length,
        ...(r.data || []).map((n) => ({
          id: n.id,
          title: n.title || "Notification",
          text: n.body || n.message || "",
          time: n.created_at ? POSDate.format(n.created_at) : "",
          read_at: n.read_at || null,
          created_at: n.created_at,
        })),
      );
      notificationsLoaded = true;
      if (page === "Notifications") render();
    } catch (e) {
      toast(`Notifications could not be loaded: ${e.message}`);
      throw e;
    } finally {
      notificationsLoading = false;
    }
  }

  async function openNotificationsPopup() {
    try {
      await loadNotifications(true);
    } catch {}
    const root = $("#modalRoot");
    if (!root) return;
    root.innerHTML = `<div class="notice-modal-backdrop" data-notice-close><section class="notice-modal" role="dialog" aria-modal="true" aria-label="Notifications"><header><div><strong>Notifications</strong><small>${notices.filter((n) => !n.read_at).length} unread · ${notices.length} total</small></div><button class="btn small" data-notice-close>Close</button></header><div class="notice-modal-body">${notices.map((n) => `<article class="notice-modal-item"><span class="notice-modal-icon">●</span><div><b>${esc(n.title || "Update")}</b><p>${esc(n.text || "")}</p><small>${esc(n.time || "")}</small></div>${!n.read_at ? `<button class="btn small" data-notification-read="${n.id}">Mark read</button>` : ""}</article>`).join("") || '<div class="empty-state">You are all caught up. No notifications yet.</div>'}</div><footer><button class="btn primary" data-notice-view>Open notification center</button></footer></section></div>`;
    root.querySelectorAll("[data-notice-close]").forEach((el) =>
      el.addEventListener("click", (e) => {
        if (e.target === el || el.tagName === "BUTTON") root.innerHTML = "";
      }),
    );
    root.querySelector("[data-notice-view]")?.addEventListener("click", () => {
      root.innerHTML = "";
      goto("Notifications");
    });
  }
  function notificationsPage() {
    return `${head("Notification Center", "Important store, inventory, payment and system updates.", canAccess("Employees", "Manage") ? btn("＋ Send Notification", "add:notification", true) : "")}${panel(`Recent Notifications (${notices.length})`, `<div style="padding:8px 17px">${notices.map((n) => `<div class="notice-row"><span class="notice-dot"></span><div class="notice-body"><b>${esc(n.title)}</b><p>${esc(n.text)}</p><small class="muted-block">${esc(n.time)} · ${n.read_at ? "Read" : "Unread"}</small></div><div class="actions">${!n.read_at ? `<button class="btn small" data-notification-read="${n.id}">Mark Read</button>` : ""}<button class="btn small danger" data-delete="notification:${n.id}">Delete</button></div></div>`).join("") || '<div class="empty-state">No notifications</div>'}</div>`)}`;
  }
  function openNotificationForm() {
    if (!canAccess("Employees", "Manage")) return toast("Notification sending permission denied");
    $("#modalRoot").innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="notificationForm"><div class="modal-head"><h3>Send Notification</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><div class="field"><label>Title</label><input name="title" maxlength="190" required></div><div class="field"><label>Message</label><textarea name="body" rows="4" maxlength="5000"></textarea></div><div class="field"><label>Recipient User ID (leave blank to send to yourself)</label><input name="user_id" type="number" min="1"></div><label class="inv-opt"><input name="broadcast" type="checkbox"> Send to all active users</label><button class="btn primary" style="width:100%;margin-top:14px">Send Notification</button></form></div>`;
    $("#notificationForm").onsubmit = async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target),
        payload = { title: fd.get("title"), body: fd.get("body") || null, broadcast: fd.get("broadcast") === "on" };
      if (fd.get("user_id")) payload.user_id = Number(fd.get("user_id"));
      try {
        const r = await POSApi.sendNotification(payload);
        $("#modalRoot").innerHTML = "";
        await loadNotifications(true);
        render();
        toast(`Notification sent to ${r.recipient_count} account(s).`);
      } catch (err) {
        toast(`Notification could not be sent: ${err.message}`);
      }
    };
  }

  function activityLogs() {
    return `${head("Activity Logs", "Review actions saved in the database.")}${panel("Recent Activity", table(["Time", "User", "Role", "Activity", "Module", "Result"], activityEntries.map((x) => `<tr><td>${esc(x.date || "")}</td><td>${esc(x.user || "")}</td><td>${esc(x.role || "")}</td><td>${esc(x.activity || "")}</td><td>${esc(x.module || "")}</td><td>${pill(x.result || "Success")}</td></tr>`).join("") || '<tr><td colspan="6" class="empty-state">No activity recorded</td></tr>'))}`;
  }
  const pages = {
    Dashboard: dashboard,
    Products: () =>
      listPage(
        "All Products",
        "Manage product details, pricing, categories and stock.",
        products,
        [
          { key: "name", label: "Product" },
          { key: "sku", label: "SKU" },
          { key: "category", label: "Category" },
          { key: "price", label: "Selling Price", render: (x) => money(x.price) },
          { key: "stock", label: "Stock" },
        ],
        "product",
        "Add Product",
      ),
    Categories: () =>
      listPage(
        "Categories",
        "Organize products into clear store categories.",
        categories,
        [
          { key: "name", label: "Category" },
          { key: "products", label: "Products" },
          { key: "description", label: "Description" },
        ],
        "category",
        "Add Category",
      ),
    Units: () =>
      listPage(
        "Units",
        "Manage measurement units used by products and purchases.",
        units,
        [
          { key: "name", label: "Unit Name" },
          { key: "short", label: "Short Code" },
        ],
        "unit",
        "Add Unit",
      ),
    Barcode: barcodePage,
    "In Stock": () => inventoryPage("In Stock"),
    "Low Stock": () => inventoryPage("Low Stock"),
    "Out of Stock": () => inventoryPage("Out of Stock"),
    "Stock History": stockHistoryPage,
    "Stock In": () =>
      `${head("Stock In", "Record incoming quantities from suppliers and purchase receipts.", "")}${panel(
        "Recent Stock Receipts",
        table(
          ["Purchase Ref", "Supplier", "Date", "Amount", "Status"],
          purchases
            .slice(0, 20)
            .map(
              (x) =>
                `<tr><td>#${x.id}</td><td>${x.supplier}</td><td>${x.date}</td><td>${money(x.total)}</td><td>${pill("Received")}</td></tr>`,
            )
            .join(""),
        ),
      )} `,
    "Stock Out": () =>
      `${head("Stock Out", "Review outgoing quantities from completed sales and manual issues.")}${panel(
        "Stock Out Records",
        table(
          ["Invoice", "Customer", "Date", "Items", "Total"],
          sales
            .slice(0, 20)
            .map(
              (x) =>
                `<tr><td>#${x.id}</td><td>${x.customer}</td><td>${x.date}</td><td>${(x.items || []).length}</td><td>${money(x.total)}</td></tr>`,
            )
            .join(""),
        ),
      )} `,
    "Damaged Products": () =>
      listPage(
        "Damaged Products",
        "Track damaged, expired or unsellable inventory.",
        damaged,
        [
          { key: "product", label: "Product" },
          { key: "qty", label: "Quantity" },
          { key: "reason", label: "Reason" },
          { key: "date", label: "Date" },
        ],
        "damaged",
        "Record Damage",
      ),
    "Stock Adjustment": () =>
      `${head("Stock Adjustment", "Increase or decrease product quantities with a reason.", btn("＋ New Adjustment", "adjust-stock", true))}${panel(
        "Current Stock Levels",
        table(
          ["Product", "SKU", "Current Qty", "Action"],
          products.map(
            (p) =>
              `<tr><td>${p.name}</td><td>${p.sku}</td><td>${p.stock}</td><td><button class="btn small" data-adjust="${p.id}">Adjust Quantity</button></td></tr>`,
          ),
        ),
      )}`,
    Sales: () =>
      listPage(
        "Sales",
        "Review completed invoices, payment methods and due amounts.",
        sales,
        [
          { key: "id", label: "Invoice", render: (x) => `#${x.id}` },
          { key: "date", label: "Date" },
          { key: "customer", label: "Customer" },
          { key: "method", label: "Payment" },
          { key: "total", label: "Total", render: (x) => money(x.total) },
          { key: "status", label: "Status", render: (x) => pill(x.status, x.status === "Due" ? "warn" : "") },
        ],
        "sale",
        "New Sale",
      ),
    Purchases: purchasesPage,
    Customers: () =>
      listPage(
        "Customers",
        "Manage customer profiles, contact details and outstanding dues.",
        customers,
        [
          { key: "name", label: "Customer" },
          { key: "phone", label: "Phone" },
          { key: "email", label: "Email" },
          { key: "due", label: "Outstanding Due", render: (x) => money(x.due) },
        ],
        "customer",
        "Add Customer",
      ),
    Suppliers: () =>
      listPage(
        "Suppliers",
        "Manage supplier contacts, balances and purchasing relationships.",
        suppliers,
        [
          { key: "name", label: "Supplier" },
          { key: "phone", label: "Phone" },
          { key: "email", label: "Email" },
          { key: "due", label: "Outstanding Due", render: (x) => money(x.due) },
        ],
        "supplier",
        "Add Supplier",
      ),
    Payments: paymentPage,
    Expenses: expensePage,
    Reports: reportsPage,
    Employees: () =>
      listPage(
        "Employees",
        "Manage staff accounts, job roles and employment status.",
        employees,
        [
          {
            key: "profile_image",
            label: "Photo",
            render: (x) =>
              x.profile_image
                ? `<img src="${esc(x.profile_image)}" alt="" style="width:34px;height:34px;object-fit:cover;border-radius:50%">`
                : '<span class="avatar">—</span>',
          },
          { key: "name", label: "Employee" },
          { key: "email", label: "Email" },
          { key: "role", label: "Role" },
          { key: "phone", label: "Phone" },
          { key: "status", label: "Status", render: (x) => pill(x.status, x.status === "Inactive" ? "warn" : "") },
        ],
        "employee",
        "Add Employee",
      ),
    "Roles & Permissions": rolePage,
    Settings: settingsPage,
    "Activity Logs": activityLogs,
    Notifications: notificationsPage,
  };
  function applyAdminColumns() {
    if (!$$("[data-admin-col]").length) return;
    let t = $("#pageRoot .table-wrap table");
    if (!t) return;
    let saved;
    try {
      saved = JSON.parse(localStorage.getItem("pos-admin-visible-columns") || "null");
    } catch {}
    let shown = Array.isArray(saved) ? saved : [0, 1, 2, 3, 4, 5, 6, 7, 8];
    t.querySelectorAll("tr").forEach((tr) => [...tr.children].forEach((c, i) => (c.style.display = shown.includes(i) ? "" : "none")));
    $$("[data-admin-col]").forEach((c) => (c.checked = shown.includes(Number(c.dataset.adminCol))));
  }
  function enableAutoSlide() {
    $$(".admin-table td").forEach((td) => {
      if (td.querySelector("button,input,select,.stock-bar,.pill,.admin-actions") || td.classList.contains("empty-state")) return;
      let box = td.querySelector(":scope>.slide-box");
      if (!box) {
        if (!td.textContent.trim()) return;
        box = document.createElement("div");
        box.className = "slide-box";
        let inner = document.createElement("span");
        inner.className = "slide-inner";
        while (td.firstChild) inner.appendChild(td.firstChild);
        box.appendChild(inner);
        td.appendChild(box);
      }
      let inner = box.firstElementChild;
      inner.classList.remove("sliding");
      inner.style.removeProperty("--slide-shift");
      let over = inner.scrollWidth - box.clientWidth;
      if (over > 2) {
        inner.style.setProperty("--slide-shift", "-" + over + "px");
        inner.style.setProperty("--slide-dur", Math.max(4, over / 25 + 3).toFixed(1) + "s");
        inner.classList.add("sliding");
      }
    });
  }
  let slideTimer;
  window.addEventListener("resize", () => {
    clearTimeout(slideTimer);
    slideTimer = setTimeout(enableAutoSlide, 200);
  });
  function saleInvoice(s) {
    let c = customers.find((x) => Number(x.id) === Number(s.customer_id)) || customers.find((x) => x.name === s.customer),
      total = Number(s.total) || 0,
      items = (s.items || []).map((i) => ({ name: i.name, sku: i.sku || "", qty: Number(i.qty || 0), price: Number(i.price || 0) })),
      due = Number(s.due || 0);
    return {
      id: s.invoice || s.id,
      date: s.date,
      customer: s.customer,
      customerPhone: c?.phone || "",
      items,
      subtotal: Number(s.subtotal || total),
      discount: Number(s.discount || 0),
      total,
      method: s.method,
      paid: Number(s.received || 0),
      change: 0,
      due,
    };
  }
  async function loadDashboardData() {
    if (page !== "Dashboard") return;
    try {
      const r = await POSApi.dashboard();
      if (page !== "Dashboard") return;
      const t = r.today || {},
        m = r.month || {},
        i = r.inventory || {};
      const host = $("#dashboardKpis");
      if (host)
        host.innerHTML = `${stat("Today Sales", money(t.sales_total), "banknote", `${Number(t.sales_count || 0)} invoices today`)}${stat("Month Sales", money(m.sales_total), "trending-up", `${Number(m.sales_count || 0)} invoices this month`)}${stat("Total Products", Number(i.products || 0), "package", "Active database products")}${stat("Low Stock Items", Number(i.low_stock || 0), "alert-triangle", `${Number(i.out_of_stock || 0)} out of stock`)}`;
    } catch (e) {
      toast(`Dashboard analytics failed: ${e.message}`);
    }
  }
  async function loadReportAnalytics() {
    const root = $("#pageRoot");
    if (!root || page !== "Reports") return;
    const now = new Date();
    now.setHours(0, 0, 0, 0);
    const to = now.toISOString().slice(0, 10);
    const fromDate = new Date(now);
    if (reportPeriod === "Last 7 days") fromDate.setDate(fromDate.getDate() - 6);
    else if (reportPeriod === "This month") fromDate.setDate(1);
    else if (reportPeriod === "This year") fromDate.setMonth(0, 1);
    const from = fromDate.toISOString().slice(0, 10);
    try {
      const productId = $("#reportTrendProduct")?.value || "";
      const hourDate = $("#reportHourDate")?.value || to;
      const r = await POSApi.analytics(from, to, { product_id: productId, hour_date: hourDate });
      if (page !== "Reports") return;
      const s = r.summary || {};
      const replace = (id, html) => {
        const el = document.getElementById(id);
        if (el) el.innerHTML = html;
      };
      replace("reportGross", stat("Gross Sales", money(s.gross_sales), "banknote", `${r.period.from} – ${r.period.to}`));
      replace("reportOrders", stat("Completed Sales", Number(s.sales_count || 0), "shopping-cart", "Completed invoices"));
      replace("reportExpenses", stat("Expenses", money(r.expenses), "receipt", "Saved expense records"));
      replace("reportNet", stat("Net After Expenses", money(r.net_after_expenses), "wallet", "Gross sales less expenses"));
      replace(
        "reportDaily",
        (r.daily || []).length
          ? svgLineChart(r.daily, "day", "total") +
              table(
                ["Date", "Orders", "Sales"],
                r.daily.map((x) => `<tr><td>${esc(x.day)}</td><td>${Number(x.orders)}</td><td>${money(x.total)}</td></tr>`).join(""),
              )
          : '<div class="empty-state">No sales for this period.</div>',
      );
      replace(
        "reportProducts",
        (r.top_products || []).length
          ? svgBarChart(r.top_products, "product_name", "quantity", (v) => `${v} units`) +
              table(
                ["Product", "Qty", "Revenue"],
                r.top_products
                  .map((x) => `<tr><td>${esc(x.product_name)}</td><td>${Number(x.quantity)}</td><td>${money(x.revenue)}</td></tr>`)
                  .join(""),
              )
          : '<div class="empty-state">No product sales.</div>',
      );
      replace(
        "reportPayments",
        (r.payment_methods || []).length
          ? svgBarChart(r.payment_methods, "method_name", "amount") +
              table(
                ["Method", "Transactions", "Amount"],
                r.payment_methods
                  .map((x) => `<tr><td>${esc(x.method_name)}</td><td>${Number(x.transactions)}</td><td>${money(x.amount)}</td></tr>`)
                  .join(""),
              )
          : '<div class="empty-state">No completed payments.</div>',
      );
      replace(
        "reportRevenueExpense",
        svgBarChart(
          [
            { name: "Revenue", amount: Number(s.gross_sales || 0) },
            { name: "Expense", amount: Number(r.expenses || 0) },
          ],
          "name",
          "amount",
        ),
      );
      replace(
        "reportHourly",
        (r.hourly || []).length
          ? svgLineChart(
              r.hourly.map((x) => ({ ...x, label: x.hour })),
              "label",
              "total",
            ) +
              table(
                ["Hour", "Orders", "Sales"],
                r.hourly.map((x) => `<tr><td>${esc(x.hour)}</td><td>${Number(x.orders)}</td><td>${money(x.total)}</td></tr>`).join(""),
              )
          : '<div class="empty-state">No hourly sales for selected date.</div>',
      );
      replace(
        "reportProductTrend",
        (r.product_trend || []).length
          ? svgLineChart(
              r.product_trend.map((x) => ({ ...x, label: x.day })),
              "label",
              "quantity",
              (v) => `${v} units`,
            ) +
              table(
                ["Date", "Quantity", "Revenue"],
                r.product_trend
                  .map((x) => `<tr><td>${esc(x.day)}</td><td>${Number(x.quantity)}</td><td>${money(x.revenue)}</td></tr>`)
                  .join(""),
              )
          : '<div class="empty-state">No product sales for this period/product.</div>',
      );
      replace("reportStaff", svgStackedStaff(r.staff_performance || []));
      const emptyHosts = $$("#pageRoot .empty-state");
      emptyHosts.forEach((el) => {
        if (!el.querySelector(".lottie-success"))
          el.insertAdjacentHTML("afterbegin", '<div class="lottie-success" aria-hidden="true" style="width:54px;height:54px"></div>');
      });
      initLottieStates();
      const inv = r.inventory || {};
      replace(
        "reportInventory",
        `<div class="metric-list"><div class="metric-row"><span>Active Products</span><b>${Number(inv.products || 0)}</b></div><div class="metric-row"><span>Low Stock</span><b>${Number(inv.low_stock || 0)}</b></div><div class="metric-row"><span>Out of Stock</span><b>${Number(inv.out_of_stock || 0)}</b></div><div class="metric-row"><span>Stock Cost Value</span><b>${money(inv.stock_cost)}</b></div></div>`,
      );
    } catch (e) {
      ["reportDaily", "reportProducts", "reportPayments", "reportInventory", "reportHourly", "reportProductTrend", "reportStaff"].forEach(
        (id) => {
          const el = document.getElementById(id);
          if (el) el.textContent = `Report load failed: ${e.message}`;
        },
      );
    }
  }
  function mountLottie(node, asset) {
    if (!node || !window.lottie || node.dataset.lottieReady) return;
    try {
      node.dataset.lottieReady = "1";
      window.lottie.loadAnimation({ container: node, renderer: "svg", loop: true, autoplay: true, path: asset });
    } catch (_) {
      node.setAttribute("aria-label", "Animation unavailable");
    }
  }
  function initLottieStates() {
    document.querySelectorAll("#pageRoot .lottie-success").forEach((n) => mountLottie(n, "assets/animations/success.json"));
  }
  function runFpsPerformanceCheck() {
    const out = $("#fpsResult");
    if (!out) return;
    const duration = 5000,
      targetHz = 60,
      budget = 1000 / targetHz,
      frames = [];
    out.setAttribute("aria-live", "polite");
    out.textContent = "Measuring frame pacing for 5 seconds… keep this tab visible.";
    let start = 0,
      last = 0;
    const tick = (now) => {
      if (!start) {
        start = now;
        last = now;
        requestAnimationFrame(tick);
        return;
      }
      const delta = now - last;
      frames.push(delta);
      last = now;
      if (now - start < duration) {
        requestAnimationFrame(tick);
        return;
      }
      const elapsed = now - start,
        avgFps = frames.length / (elapsed / 1000),
        sorted = [...frames].sort((a, b) => a - b),
        p95 = sorted[Math.min(sorted.length - 1, Math.floor(sorted.length * 0.95))] || 0,
        avgFrame = frames.reduce((a, b) => a + b, 0) / (frames.length || 1),
        dropped = frames.filter((x) => x > budget * 1.5).length,
        longFrames = frames.filter((x) => x > 50).length,
        score = avgFps >= 55 && dropped / Math.max(1, frames.length) < 0.05 ? "Good" : avgFps >= 40 ? "Fair" : "Needs attention";
      out.textContent = `${score} · Avg ${avgFps.toFixed(1)} FPS · Avg frame ${avgFrame.toFixed(1)} ms · P95 ${p95.toFixed(1)} ms · Dropped-frame estimates ${dropped} · Long frames (>50ms) ${longFrames}. Target: 60 FPS; results depend on display refresh rate and tab visibility.`;
    };
    requestAnimationFrame(tick);
  }
  function applyAppearanceSettings() {
    const root = document.documentElement;
    root.style.setProperty(
      "--pos-product-tile-font-size",
      `${Math.max(10, Math.min(28, Number(globalSettings.productTileFontSize) || 14))}px`,
    );
    if (globalSettings.textColor) root.style.setProperty("--pos-text-color", globalSettings.textColor);
    root.style.setProperty("--text", globalSettings.textColor);
    if (globalSettings.backgroundColor) root.style.setProperty("--pos-background-color", globalSettings.backgroundColor);
    root.style.setProperty("--bg", globalSettings.backgroundColor);
    if (globalSettings.panelColor) root.style.setProperty("--pos-panel-color", globalSettings.panelColor);
    root.style.setProperty("--surface", globalSettings.panelColor);
    document.body.classList.toggle("motion-disabled", globalSettings.animationsEnabled === false);
    document.body.classList.toggle("scroll-effects-disabled", globalSettings.scrollEffectsEnabled === false);
  }
  function mountPageParallax() {
    const root = $("#pageRoot");
    if (!root) return;
    root.querySelectorAll(".page-parallax-layer").forEach((n) => n.remove());
    if (
      globalSettings.animationsEnabled === false ||
      globalSettings.scrollEffectsEnabled === false ||
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    )
      return;
    const layers = [
      ["0.075", "one"],
      ["-0.045", "two"],
      ["0.025", "three"],
    ];
    layers.forEach(([speed, kind]) => {
      const el = document.createElement("div");
      el.className = `page-parallax-layer ${kind}`;
      el.dataset.parallax = speed;
      el.setAttribute("aria-hidden", "true");
      root.appendChild(el);
    });
  }
  function initScrollMotion() {
    if (window.__posRevealObserver) {
      window.__posRevealObserver.disconnect();
      window.__posRevealObserver = null;
    }
    const enabled =
      globalSettings.animationsEnabled !== false &&
      globalSettings.scrollEffectsEnabled !== false &&
      !window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const nodes = document.querySelectorAll("#pageRoot .panel,#pageRoot .stat-card,#pageRoot .page-head");
    if (enabled && "IntersectionObserver" in window) {
      nodes.forEach((n) => n.classList.add("scroll-reveal"));
      window.__posRevealObserver = new IntersectionObserver(
        (entries) =>
          entries.forEach((e) => {
            if (e.isIntersecting) {
              e.target.classList.add("is-visible");
              window.__posRevealObserver?.unobserve(e.target);
            }
          }),
        { threshold: 0.08 },
      );
      nodes.forEach((n) => window.__posRevealObserver.observe(n));
    } else
      nodes.forEach((n) => {
        n.classList.remove("scroll-reveal");
        n.classList.add("is-visible");
      });
    if (!window.__posParallaxBound) {
      window.__posParallaxBound = true;
      let ticking = false;
      const move = () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
          const y = window.scrollY || document.documentElement.scrollTop || 0;
          document.querySelectorAll("#pageRoot [data-parallax]").forEach((el) => {
            const speed = Math.max(-0.2, Math.min(0.2, Number(el.dataset.parallax) || 0.08));
            el.style.transform = `translate3d(0,${y * speed}px,0)`;
          });
          ticking = false;
        });
      };
      window.addEventListener("scroll", move, { passive: true });
      window.addEventListener("resize", move, { passive: true });
      window.__posParallaxUpdate = move;
    }
    if (window.__posParallaxUpdate) window.__posParallaxUpdate();
  }
  function applyFavicon(url) {
    let link = document.querySelector("link[rel~=icon]");
    if (!link) {
      link = document.createElement("link");
      link.rel = "icon";
      document.head.appendChild(link);
    }
    if (url) link.href = url;
    else link.href = "../Frontend/assets/icons/package.svg";
  }
  function render() {
    if (globalSettings.logo_upload_url) globalSettings.logo = globalSettings.logo_upload_url;
    applyFavicon(globalSettings.favicon_url || "");
    const brandName = document.querySelector(".brand-name");
    if (brandName)
      brandName.innerHTML = `${esc(globalSettings.brandName || "POS Master")}<small>${esc(globalSettings.brandSubtitle || "Retail management")}</small>`;
    const brandLogo = document.querySelector(".brand-logo");
    if (brandLogo)
      brandLogo.innerHTML = globalSettings.logo_upload_url
        ? `<img src="${esc(globalSettings.logo_upload_url)}" alt="Brand" style="width:100%;height:100%;object-fit:contain">`
        : "P";
    if (page === "Roles & Permissions") loadRoles();
    if (page === "Employees") loadUsers();
    if (page === "Activity Logs") loadActivityLogs();
    if (page === "Notifications") loadNotifications();
    let fn = pages[page] || dashboard;
    const pageRoot = $("#pageRoot"),
      shouldTransition = window.__posPageNavigation === true;
    window.__posPageNavigation = false;
    pageRoot.classList.remove("page-enter", "page-cube-enter");
    pageRoot.innerHTML = !canAccess(page, "View")
      ? `${head("Access Restricted", "Your current role does not have permission to view this module.")}${panel("Permission required", "Ask an Administrator to grant View access in Roles & Permissions.")}`
      : fn();
    mountPageParallax();
    if (shouldTransition && globalSettings.animationsEnabled !== false && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      void pageRoot.offsetWidth;
      pageRoot.classList.add("page-cube-enter");
    }
    if (page === "Barcode" && canAccess("Barcode", "View")) {
      updateAdminBarcodePreview();
      loadBarcodeSettings();
    }
    if (page === "Dashboard" && canAccess("Dashboard", "View")) loadDashboardData();
    if (page === "Reports" && canAccess("Reports", "View")) loadReportAnalytics();
    if (page === "Settings" && $("#backupHistory") && canAccess("Backup & Restore", "Manage"))
      POSApi.backupHistory()
        .then((r) => {
          const el = $("#backupHistory");
          if (el)
            el.innerHTML =
              (r.data || [])
                .map(
                  (x) =>
                    `<div class="settings-row"><span>${esc(x.filename)} · ${esc(x.backup_type)} · ${esc(x.status)} · ${Number(x.size_bytes || 0).toLocaleString()} bytes</span>${x.status === "completed" ? `<button class="btn small" data-backup-download="${x.id}">Download</button>` : ""}</div>`,
                )
                .join("") || "No backups recorded yet";
        })
        .catch((e) => {
          const el = $("#backupHistory");
          if (el) el.textContent = e.message;
        });
    if (page === "Settings") {
      if (canAccess("Settings", "Manage"))
        POSApi.bkashConfig()
          .then((r) => {
            const c = r.data || {};
            if ($("#bkashEnabled")) $("#bkashEnabled").checked = !!c.enabled;
            if ($("#bkashMode")) $("#bkashMode").value = c.mode || "sandbox";
            if ($("#bkashMerchant")) $("#bkashMerchant").value = c.merchant_account || "";
            if ($("#bkashNumber")) $("#bkashNumber").value = c.payment_number || "";
            if ($("#bkashBaseUrl")) $("#bkashBaseUrl").value = c.base_url || "";
            if ($("#bkashTimeout")) $("#bkashTimeout").value = c.timeout || 30;
            if ($("#bkashConfigStatus"))
              $("#bkashConfigStatus").textContent =
                `Credentials ${c.credentials_present ? "configured" : "missing"} · Callback: ${c.callback_url || "not available"}`;
          })
          .catch((e) => {
            if ($("#bkashConfigStatus")) $("#bkashConfigStatus").textContent = e.message;
          });
      if (canAccess("Reports", "View"))
        POSApi.bkashHistory()
          .then((r) => {
            if ($("#bkashHistory"))
              $("#bkashHistory").innerHTML =
                (r.data || [])
                  .map(
                    (x) =>
                      `<div class="settings-row"><span>#${x.id} · ${esc(x.status)} · ${money(x.amount)} · ${esc(x.gateway_reference || "Awaiting gateway")}</span>${["pending", "unknown", "failed", "cancelled", "expired"].includes(x.status) ? `<button class="btn small" data-bkash-reconcile="${x.id}">Reconcile</button>` : ""}</div>`,
                  )
                  .join("") || "No bKash transactions yet";
          })
          .catch((e) => {
            if ($("#bkashHistory")) $("#bkashHistory").textContent = e.message;
          });
      if (canAccess("Hardware", "Manage")) loadHardwareDevices();
      if (canAccess("Payments", "Manage")) loadPaymentMethods();
    }
    $("#currentTitle").textContent = page;
    applyAdminColumns();
    enableAutoSlide();
    $$(".nav-link[data-page]").forEach((a) => {
      a.style.display = canAccess(a.dataset.page, "View") ? "" : "none";
      a.classList.toggle("active", a.dataset.page === page);
    });
    document.documentElement.style.setProperty("--primary", globalSettings.accent || "#39ff14");
    document.body.classList.toggle("dark", globalSettings.theme === "dark");
    applyAppearanceSettings();
    initScrollMotion();
    let sn = document.querySelector(".store-card strong");
    if (sn) sn.textContent = globalSettings.store || "My Store";
    let ft = document.querySelector(".app-footer");
    if (ft) ft.textContent = globalSettings.footer || "POS Master";
    let tb = $("#themeButton");
    if (tb) tb.innerHTML = `<img src="../Frontend/assets/icons/${globalSettings.theme === "dark" ? "sun" : "moon"}.svg" alt="">`;
    let pn = document.querySelector(".profile strong"),
      pr = document.querySelector(".profile small"),
      av = document.querySelector(".profile .avatar");
    if (pn) pn.textContent = adminProfile.name;
    if (pr) pr.textContent = adminProfile.role;
    if (av) {
      if (adminProfile.photo) {
        av.innerHTML = `<img src="${adminProfile.photo}" alt="Profile" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;
      } else
        av.textContent = (adminProfile.name || "AD")
          .split(/\s+/)
          .map((x) => x[0])
          .join("")
          .slice(0, 2)
          .toUpperCase();
    }
  }
  function goto(p) {
    window.__posPageNavigation = true;
    page = p;
    search = "";
    render();
    $("#sidebar").classList.remove("open");
    $("#sidebarOverlay").classList.remove("show");
  }
  const collections = {
    product: products,
    customer: customers,
    supplier: suppliers,
    employee: employees,
    category: categories,
    unit: units,
    role: roles,
    expense: expenses,
    purchase: purchases,
    sale: sales,
    damaged,
    notification: notices,
  };
  function openProfileForm() {
    if (!canAccess("Employees", "Manage")) return toast("Only Super Admin or an authorized user can edit account information.");
    const u = currentUser;
    $("#modalRoot").innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="profileForm" enctype="multipart/form-data"><div class="modal-head"><h3>Edit Account Profile</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><div class="admin-form-grid"><div class="field full"><label>Profile Image</label><input name="profile_image" type="file" accept="image/png,image/jpeg,image/webp"></div><div class="field"><label>Name</label><input name="name" required value="${esc(u.name || "")}"></div><div class="field"><label>Email</label><input name="email" type="email" required value="${esc(u.email || "")}"></div><div class="field"><label>Phone</label><input name="phone" value="${esc(u.phone || "")}"></div><div class="field"><label>Address</label><input name="address" value="${esc(u.address || "")}"></div><div class="field"><label>Current Password (only to change password)</label><input name="current_password" type="password" autocomplete="current-password"></div><div class="field"><label>New Password (optional)</label><input name="password" type="password" minlength="12" autocomplete="new-password"></div><div class="field"><label>Confirm New Password</label><input name="password_confirmation" type="password" minlength="12" autocomplete="new-password"></div><div class="field full"><button class="btn primary" style="width:100%">Save Profile</button></div></div></form></div>`;
    $("#profileForm").onsubmit = async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      if (!fd.get("password")) {
        fd.delete("password");
        fd.delete("password_confirmation");
        fd.delete("current_password");
      }
      try {
        const r = await POSApi.updateProfile(fd);
        Object.assign(currentUser, r.data);
        Object.assign(adminProfile, {
          name: r.data.name,
          email: r.data.email,
          phone: r.data.phone,
          address: r.data.address,
          photo: r.data.profile_image || "",
        });
        $("#modalRoot").innerHTML = "";
        render();
        toast("Profile updated.");
      } catch (err) {
        toast(`Profile update failed: ${err.message}`);
      }
    };
  }
  function openUserPermissions(user) {
    const overrides = new Map((user.permissions || []).map((p) => [p.key, p.allowed]));
    $("#modalRoot").innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="userPermissionForm"><div class="modal-head"><h3>User Permission Overrides · ${esc(user.name)}</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><p class="form-hint">Choose Inherit to use the assigned role permission, Allow to explicitly grant, or Deny to explicitly block.</p><div class="table-wrap" style="max-height:55vh;overflow:auto"><table><thead><tr><th>Permission</th><th>Override</th></tr></thead><tbody>${permissionList.map((p) => `<tr><td>${esc(p.module)} · ${esc(p.key)}</td><td><select data-user-permission="${esc(p.key)}"><option value="inherit" ${!overrides.has(p.key) ? "selected" : ""}>Inherit</option><option value="allow" ${overrides.get(p.key) === true ? "selected" : ""}>Allow</option><option value="deny" ${overrides.get(p.key) === false ? "selected" : ""}>Deny</option></select></td></tr>`).join("")}</tbody></table></div><div style="padding-top:14px"><button class="btn primary" style="width:100%">Save User Permissions</button></div></form></div>`;
    $("#userPermissionForm").onsubmit = async (e) => {
      e.preventDefault();
      const permissions = [...e.target.querySelectorAll("[data-user-permission]")]
        .filter((x) => x.value !== "inherit")
        .map((x) => ({ key: x.dataset.userPermission, allowed: x.value === "allow" }));
      try {
        await POSApi.saveUserPermissions(user.id, permissions);
        $("#modalRoot").innerHTML = "";
        await loadUsers(true);
        toast("User permission overrides saved in MySQL.");
      } catch (err) {
        toast(`User permission save failed: ${err.message}`);
      }
    };
  }
  function openPurchaseForm() {
    const methods = (window.POS_API_DATA?.paymentMethods || []).filter((m) => String(m.name).toLowerCase() !== "bkash");
    let rowId = 0;
    const row = () => {
      const id = ++rowId;
      return `<tr data-purchase-line="${id}"><td><select data-purchase-product required><option value="">Select product</option>${products.map((p) => `<option value="${p.id}" data-cost="${p.purchasePrice || 0}">${esc(p.name)} · ${esc(p.sku)}</option>`).join("")}</select></td><td><input data-purchase-qty type="number" min="0.001" step="0.001" value="1" required></td><td><input data-purchase-cost type="number" min="0" step="0.01" value="0" required></td><td><button type="button" class="btn small danger" data-purchase-remove="${id}">Remove</button></td></tr>`;
    };
    $("#modalRoot").innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="purchaseForm"><div class="modal-head"><h3>Receive New Purchase</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><div class="admin-form-grid"><div class="field"><label>Reference Number</label><input name="reference_number" required value="PUR-${Date.now()}"></div><div class="field"><label>Supplier</label><select name="supplier_id"><option value="">Select supplier</option>${suppliers.map((s) => `<option value="${s.id}">${esc(s.name)}</option>`).join("")}</select></div><div class="field full"><label>Purchase Items</label><div class="table-wrap"><table><thead><tr><th>Product</th><th>Quantity</th><th>Unit Cost</th><th></th></tr></thead><tbody id="purchaseLines">${row()}</tbody></table></div><button type="button" class="btn small" data-purchase-add>Add Item</button></div><div class="field"><label>Discount</label><input name="discount_total" type="number" min="0" step="0.01" value="0"></div><div class="field"><label>Paid Amount</label><input name="paid_total" type="number" min="0" step="0.01" value="0"></div><div class="field"><label>Payment Method</label><select name="payment_method">${methods.map((m) => `<option>${esc(m.name)}</option>`).join("") || "<option>Cash</option>"}</select></div><div class="field full"><button class="btn primary" style="width:100%">Save Purchase & Receive Stock</button></div></div></form></div>`;
    const root = $("#purchaseLines");
    $("#purchaseForm").addEventListener("click", (e) => {
      if (e.target.closest("[data-purchase-add]")) root.insertAdjacentHTML("beforeend", row());
      const remove = e.target.closest("[data-purchase-remove]");
      if (remove) {
        if (root.querySelectorAll("tr").length <= 1) return toast("A purchase must contain at least one item.");
        remove.closest("tr").remove();
      }
    });
    root.addEventListener("change", (e) => {
      if (e.target.matches("[data-purchase-product]")) {
        const opt = e.target.selectedOptions[0],
          cost = e.target.closest("tr").querySelector("[data-purchase-cost]");
        cost.value = opt?.dataset.cost || 0;
      }
    });
    $("#purchaseForm").onsubmit = async (e) => {
      e.preventDefault();
      const f = e.target,
        fd = new FormData(f),
        items = [...root.querySelectorAll("tr")].map((tr) => ({
          product_id: Number(tr.querySelector("[data-purchase-product]").value),
          quantity: Number(tr.querySelector("[data-purchase-qty]").value),
          unit_cost: Number(tr.querySelector("[data-purchase-cost]").value),
        }));
      if (items.some((x) => !x.product_id || x.quantity <= 0 || x.unit_cost < 0)) return toast("Complete each purchase item correctly.");
      if (new Set(items.map((x) => x.product_id)).size !== items.length)
        return toast("Each product can appear only once in a purchase. Combine duplicate product lines.");
      const paid = Number(fd.get("paid_total") || 0),
        payload = {
          reference_number: fd.get("reference_number"),
          supplier_id: fd.get("supplier_id") ? Number(fd.get("supplier_id")) : null,
          discount_total: Number(fd.get("discount_total") || 0),
          paid_total: paid,
          status: "received",
          items,
          payments: paid > 0 ? [{ amount: paid, method: fd.get("payment_method") }] : [],
        };
      try {
        const result = await POSApi.createPurchase(payload);
        const fresh = await POSApi.reload();
        products.splice(0, products.length, ...fresh.products);
        suppliers.splice(0, suppliers.length, ...fresh.suppliers);
        purchases.splice(0, purchases.length, ...fresh.purchases);
        $("#modalRoot").innerHTML = "";
        render();
        toast(`Purchase ${result.data?.reference_number || payload.reference_number} received and stock updated in MySQL.`);
      } catch (err) {
        toast(`Purchase could not be saved: ${err.message}`);
      }
    };
  }
  function openUserForm(record) {
    const roleOptions = roles
      .filter((r) => !r.is_system || (currentUser.roles || []).includes("Super Admin"))
      .map(
        (r) =>
          `<option value="${r.id}" ${(record?.role_ids || []).map(Number).includes(Number(r.id)) ? "selected" : ""}>${esc(r.name)}</option>`,
      )
      .join("");
    $("#modalRoot").innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="adminUserForm"><div class="modal-head"><h3>${record ? "Edit" : "Create"} Staff Account</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><div class="admin-form-grid"><div class="field"><label>Full Name</label><input name="name" required value="${esc(record?.name || "")}"></div><div class="field"><label>Email</label><input name="email" type="email" required value="${esc(record?.email || "")}"></div><div class="field"><label>Phone</label><input name="phone" value="${esc(record?.phone || "")}"></div><div class="field"><label>Address</label><input name="address" value="${esc(record?.address || "")}"></div><div class="field"><label>Profile Image</label><input name="profile_image" type="file" accept="image/png,image/jpeg,image/webp"></div><div class="field"><label>${record ? "New Password (optional)" : "Password (minimum 12 characters)"}</label><input name="password" type="password" ${record ? "" : "required"} minlength="12" autocomplete="new-password"></div><div class="field"><label>Confirm Password</label><input name="password_confirmation" type="password" ${record ? "" : "required"} minlength="12" autocomplete="new-password"></div><div class="field"><label>Assigned Roles</label><select name="role_ids" multiple required style="min-height:110px">${roleOptions}</select><small class="muted-block">Hold Ctrl to select more than one role.</small></div>${record ? `<label class="inv-opt"><input type="checkbox" name="is_active" ${record.status === "Active" ? "checked" : ""}> Account active</label>` : ""}<div class="field full"><button class="btn primary" style="width:100%">Save Account</button></div></div></form></div>`;
    $("#adminUserForm").onsubmit = async (e) => {
      e.preventDefault();
      const f = e.target,
        fd = new FormData(f);
      fd.set("role_ids", JSON.stringify([...f.querySelector("[name=role_ids]").selectedOptions].map((x) => Number(x.value))));
      fd.set("is_active", record ? (f.querySelector("[name=is_active]").checked ? "1" : "0") : "1");
      if (!fd.get("password")) {
        fd.delete("password");
        fd.delete("password_confirmation");
      }
      try {
        await POSApi.saveUser(record?.id, fd);
        $("#modalRoot").innerHTML = "";
        await loadUsers(true);
        toast("Staff account saved in MySQL.");
      } catch (err) {
        toast(`Account save failed: ${err.message}`);
      }
    };
  }
  function openForm(type, record) {
    if (type === "purchase") {
      openPurchaseForm();
      return;
    }
    if (type === "notification") {
      openNotificationForm();
      return;
    }
    if (type === "employee") {
      if (!rolesLoaded) {
        loadRoles().then(() => openUserForm(record));
        return;
      }
      openUserForm(record);
      return;
    }
    let defs =
      {
        product: [
          ["name", "Product Name"],
          ["sku", "SKU"],
          ["category", "Category"],
          ["price", "Selling Price", "number"],
          ["purchasePrice", "Purchase Price", "number"],
          ["stock", "Opening Stock", "number"],
          ["minStock", "Minimum Stock Alert", "number"],
          ["maxStock", "Maximum Stock Capacity", "number"],
          ["expiryDate", "Expiry Date", "date"],
        ],
        customer: [
          ["name", "Customer Name"],
          ["phone", "Phone"],
          ["email", "Email", "email"],
          ["address", "Address"],
          ["openingBalance", "Opening Balance", "number"],
          ["creditLimit", "Credit Limit", "number"],
        ],
        supplier: [
          ["name", "Supplier Name"],
          ["phone", "Phone"],
          ["email", "Email", "email"],
          ["address", "Address"],
          ["openingBalance", "Opening Balance", "number"],
        ],
        employee: [
          ["name", "Employee Name"],
          ["role", "Role"],
          ["phone", "Phone"],
          ["status", "Status"],
        ],
        category: [
          ["name", "Category Name"],
          ["description", "Description"],
        ],
        unit: [
          ["name", "Unit Name"],
          ["short", "Short Code"],
        ],
        role: [
          ["name", "Role Name"],
          ["description", "Description"],
        ],
        expense: [
          ["title", "Expense Title"],
          ["category", "Category"],
          ["date", "Date"],
          ["amount", "Amount", "number"],
        ],
        purchase: [
          ["supplier", "Supplier"],
          ["date", "Date"],
          ["total", "Total", "number"],
          ["status", "Status"],
        ],
        sale: [
          ["customer", "Customer"],
          ["date", "Date"],
          ["total", "Total", "number"],
          ["method", "Payment Method"],
          ["status", "Status"],
        ],
      }[type] || [];
    let fields = defs
      .map(
        ([k, l, t]) =>
          `<div class="field"><label>${l}</label><input name="${k}" type="${t || "text"}" value="${record?.[k] ?? ""}" ${["name", "title"].includes(k) ? "required" : ""}></div>`,
      )
      .join("");
    $("#modalRoot").innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="adminForm"><div class="modal-head"><h3>${record ? "Edit" : "Add"} ${type[0].toUpperCase() + type.slice(1)}</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><div class="admin-form-grid">${fields}<div class="full"><button class="btn primary" style="width:100%">Save ${type}</button></div></div></form></div>`;
    $("#adminForm").onsubmit = async (e) => {
      e.preventDefault();
      let v = Object.fromEntries(new FormData(e.target));
      for (let k in v) {
        if (
          [
            "price",
            "purchasePrice",
            "stock",
            "minStock",
            "maxStock",
            "due",
            "openingBalance",
            "creditLimit",
            "users",
            "amount",
            "total",
          ].includes(k)
        )
          v[k] = Number(v[k] || 0);
      }
      try {
        if (["product", "customer", "supplier", "category", "unit", "expense"].includes(type)) {
          let payload;
          if (type === "product") {
            const cat = categories.find((c) => String(c.name).toLowerCase() === String(v.category || "").toLowerCase());
            payload = {
              name: v.name,
              sku: v.sku || null,
              purchase_price: v.purchasePrice || 0,
              selling_price: v.price || 0,
              quantity: record ? undefined : v.stock || 0,
              min_stock: v.minStock || 0,
              max_stock: v.maxStock || 0,
              expiry_date: v.expiryDate || null,
              category_id: cat?.id || null,
            };
            if (record && payload.quantity === undefined) delete payload.quantity;
          } else if (type === "expense") {
            payload = { title: v.title, category: v.category || null, amount: v.amount, expense_date: v.date, notes: null };
          } else if (type === "customer") {
            payload = {
              name: v.name,
              phone: v.phone || null,
              email: v.email || null,
              address: v.address || null,
              opening_balance: v.openingBalance || 0,
              credit_limit: v.creditLimit || 0,
            };
          } else if (type === "supplier") {
            payload = {
              name: v.name,
              phone: v.phone || null,
              email: v.email || null,
              address: v.address || null,
              opening_balance: v.openingBalance || 0,
            };
          } else if (type === "category") {
            payload = { name: v.name, description: v.description || null };
          } else {
            payload = { name: v.name, short_name: v.short || null };
          }
          await POSApi.upsert(type, record?.id, payload);
          const fresh = window.POS_API_DATA || {};
          for (const [key, arr] of [
            ["products", products],
            ["customers", customers],
            ["suppliers", suppliers],
            ["categories", categories],
            ["units", units],
            ["expenses", expenses],
          ]) {
            const incoming = fresh[key] || [];
            arr.splice(0, arr.length, ...incoming);
          }
        } else if (type === "role") {
          await POSApi.saveRole(record?.id, { name: v.name, description: v.description || null });
          const fresh = await POSApi.roles();
          roles.splice(0, roles.length, ...(fresh.data || []));
          rolesLoaded = true;
        } else {
          toast(`${type} CRUD is not yet connected to the database.`);
          return;
        }
        $("#modalRoot").innerHTML = "";
        render();
        toast(`${type} ${record ? "updated" : "added"} successfully in MySQL`);
      } catch (error) {
        toast(`Save failed: ${error.message}`);
      }
    };
  }
  function adjustStock(id) {
    let chosen = products.find((x) => x.id === Number(id)) || null;
    $("#modalRoot").innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="adjustForm"><div class="modal-head"><h3>Stock Adjustment</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><div class="field"><label>Find Product</label><input id="adjustSearch" placeholder="Search name, SKU, barcode or ID..." autocomplete="off" value="${chosen ? chosen.name : ""}"></div><div id="adjustResults" class="search-results">${chosen ? `<button type="button" class="btn stock-result" data-adjust-pick="${chosen.id}">${chosen.name} · ${chosen.sku}</button>` : "<small>Type at least one character to find a product.</small>"}</div><input type="hidden" name="productId" id="adjustProductId" value="${chosen?.id || ""}"><div class="field"><label>Adjustment Type</label><select name="type"><option value="add">Stock In (+)</option><option value="subtract">Stock Out (−)</option><option value="set">Set Exact Quantity</option></select></div><div class="field"><label>Quantity</label><input name="qty" type="number" min="0" required></div><div class="field"><label>Expiry Date (optional)</label><input name="expiryDate" type="date" value="${chosen?.expiryDate || ""}"></div><div class="field"><label>Reason</label><input name="reason" placeholder="Purchase, damage, correction..." required></div><button class="btn primary" style="width:100%;margin-top:12px">Apply Adjustment</button></form></div>`;
    $("#adjustSearch").addEventListener("input", (e) => {
      let q = e.target.value.trim().toLowerCase(),
        found = q.length ? products.filter((p) => (p.name + " " + p.sku + " " + p.id).toLowerCase().includes(q)).slice(0, 10) : [];
      $("#adjustResults").innerHTML =
        found
          .map(
            (p) =>
              `<button type="button" class="btn stock-result" data-adjust-pick="${p.id}">${p.name} · ${p.sku} · Stock ${p.stock}</button>`,
          )
          .join("") || "<small>No matching products. Refine your search.</small>";
    });
    $("#adjustForm").onsubmit = async (e) => {
      e.preventDefault();
      let f = new FormData(e.target),
        q = Number(f.get("qty")),
        t = f.get("type"),
        target = products.find((x) => x.id === Number(f.get("productId")));
      if (!target) return toast("Select a product from search results");
      let delta = t === "add" ? q : t === "subtract" ? -q : q - target.stock;
      if (!delta) return toast("No stock change to apply");
      try {
        await POSApi.adjustStock({ reason: String(f.get("reason")), items: [{ product_id: target.id, quantity_change: delta }] });
        let fresh = window.POS_API_DATA?.products || [];
        products.splice(0, products.length, ...fresh);
        $("#modalRoot").innerHTML = "";
        render();
        toast("Stock adjustment saved in MySQL");
      } catch (error) {
        toast(`Stock adjustment failed: ${error.message}`);
      }
    };
  }
  function toast(msg) {
    $("#toastRoot").innerHTML = `<div class="toast">${msg}</div>`;
    setTimeout(() => ($("#toastRoot").innerHTML = ""), 2300);
  }
  document.addEventListener("click", (e) => {
    let nav = e.target.closest("[data-page]");
    if (nav) {
      if (!canAccess(nav.dataset.page, "View")) return toast("Your active role cannot view this module");
      goto(nav.dataset.page);
      return;
    }
    let edit = e.target.closest("[data-edit]");
    if (edit) {
      let [t, id] = edit.dataset.edit.split(":"),
        mod = permissionModule[t] || t;
      if (!canAccess(mod, "Edit")) return toast("Edit permission denied");
      let rec = collections[t]?.find((x) => x.id === Number(id));
      if (rec) openForm(t, rec);
      return;
    }
    let del = e.target.closest("[data-delete]");
    if (del) {
      let [t, id] = del.dataset.delete.split(":"),
        mod = permissionModule[t] || t;
      if (!canAccess(mod, "Delete")) return toast("Delete permission denied");
      let arr = t === "notification" ? notices : collections[t];
      if (arr && confirm(t === "notification" ? "Delete this notification?" : "Delete this record?")) {
        if (t === "notification") {
          POSApi.deleteNotification(Number(id))
            .then(() => {
              notices.splice(0, notices.length, ...notices.filter((x) => Number(x.id) !== Number(id)));
              notificationsLoaded = true;
              render();
              toast("Notification deleted.");
            })
            .catch((error) => toast(`Notification delete failed: ${error.message}`));
        } else if (t === "employee") {
          POSApi.deactivateUser(Number(id))
            .then((result) => {
              loadUsers(true);
              toast(result.message || "Staff account deactivated.");
            })
            .catch((error) => toast(`Account deactivation failed: ${error.message}`));
        } else if (t === "role") {
          POSApi.deleteRole(Number(id))
            .then((result) => {
              roles.splice(0, roles.length, ...roles.filter((x) => Number(x.id) !== Number(id)));
              render();
              toast(result.message || "Role deleted in MySQL");
            })
            .catch((error) => toast(`Role delete failed: ${error.message}`));
        } else if (["product", "customer", "supplier", "category", "unit", "expense"].includes(t)) {
          POSApi.remove(t, Number(id))
            .then((result) => {
              let fresh = window.POS_API_DATA || {};
              const map = {
                product: ["products", products],
                customer: ["customers", customers],
                supplier: ["suppliers", suppliers],
                category: ["categories", categories],
                unit: ["units", units],
                expense: ["expenses", expenses],
              };
              let [key, target] = map[t];
              target.splice(0, target.length, ...(fresh[key] || []));
              render();
              toast(result.message || "Record deleted in MySQL");
            })
            .catch((error) => toast(`Delete failed: ${error.message}`));
        } else if (t === "notification") {
          let i = arr.findIndex((x) => x.id === Number(id));
          if (i >= 0) arr.splice(i, 1);
          persist();
          render();
          toast("Notification deleted");
        } else toast(`${t} delete is not yet connected to the database.`);
      }
      return;
    }
    let ap = e.target.closest("[data-adjust-pick]");
    if (ap) {
      let p = products.find((x) => x.id === Number(ap.dataset.adjustPick));
      $("#adjustProductId").value = p.id;
      $("#adjustSearch").value = `${p.name} · ${p.sku}`;
      $("#adjustResults").innerHTML = `<span class="pill">Selected: ${p.name}</span>`;
      return;
    }
    let gc = e.target.closest("[data-global-color]");
    if (gc) {
      globalSettings.accent = gc.dataset.globalColor;
      $$("[data-global-color]").forEach((x) => x.classList.toggle("active", x === gc));
      return;
    }
    let adj = e.target.closest("[data-adjust]");
    if (adj) {
      if (!canAccess("Stock Adjustment", "Manage")) return toast("Stock management permission denied");
      adjustStock(adj.dataset.adjust);
      return;
    }
    let act = e.target.closest("[data-action]")?.dataset.action;
    if (!act) return;
    if (act.startsWith("add:")) {
      let t = act.split(":")[1],
        mod = permissionModule[t] || t;
      if (!canAccess(mod, "Add")) return toast("Add permission denied");
      openForm(t);
      return;
    }
    if (act === "adjust-stock") {
      if (!canAccess("Stock Adjustment", "Manage")) return toast("Stock management permission denied");
      adjustStock(products[0].id);
      return;
    }
    if (act === "close-modal") $("#modalRoot").innerHTML = "";
    if (act.startsWith("view:")) {
      let sl = sales.find((x) => String(x.id) === act.slice(5));
      if (sl) POSInvoice.show(saleInvoice(sl));
      else toast("Invoice not found");
      return;
    }
    if (act === "checkout" && !canAccess("Sales", "Add")) return toast("Sales permission denied");
    if (act === "save-permissions") {
      if (!canAccess("Roles & Permissions", "Manage")) return toast("Role permission denied");
      if (!rolesLoaded || !permissionList.length) return toast("Roles and permissions have not loaded; refresh and try again.");
      Promise.all(
        roles
          .filter((r) => !r.is_system)
          .map((r) => {
            const keys = permissionList
              .filter((p) => document.querySelector(`[data-role-permission="${r.id}:${p.id}"]`)?.checked)
              .map((p) => p.key);
            return POSApi.syncRolePermissions(r.id, keys);
          }),
      )
        .then(() => {
          loadRoles();
          toast("Role permissions saved in MySQL and enforced by backend middleware.");
        })
        .catch((e) => toast(`Permission save failed: ${e.message}`));
    }
    if (act === "fps-check") {
      runFpsPerformanceCheck();
      return;
    }
    if (act === "save-appearance") {
      if (!canAccess("Settings", "Manage")) return toast("Appearance permission denied");
      globalSettings.productTileFontSize = Math.max(10, Math.min(28, Number($("#appearanceTileFont").value) || 14));
      globalSettings.textColor = $("#appearanceTextColor").value;
      globalSettings.backgroundColor = $("#appearanceBackground").value;
      globalSettings.panelColor = $("#appearancePanel").value;
      globalSettings.animationsEnabled = $("#appearanceMotion").value === "1";
      globalSettings.scrollEffectsEnabled = $("#appearanceScroll").value === "1";
      POSApi.saveSettings(globalSettings)
        .then(() => {
          applyAppearanceSettings();
          render();
          toast("Appearance settings saved in MySQL.");
        })
        .catch((e) => toast(`Appearance save failed: ${e.message}`));
      return;
    }
    if (act === "upload-logo") {
      if (!canAccess("Settings", "Manage")) return toast("Settings permission denied");
      const file = $("#adminLogoFile")?.files?.[0];
      if (!file) return toast("Choose a logo file first.");
      POSApi.uploadLogo(file)
        .then((r) => {
          globalSettings.logo_upload_url = r.data?.logo_upload_url || "";
          globalSettings.logo = globalSettings.logo_upload_url;
          render();
          toast(r.message || "Logo uploaded.");
        })
        .catch((e) => toast(`Logo upload failed: ${e.message}`));
      return;
    }
    if (act === "upload-favicon") {
      if (!canAccess("Settings", "Manage")) return toast("Settings permission denied");
      const file = $("#adminFaviconFile")?.files?.[0];
      if (!file) return toast("Choose a favicon file first.");
      POSApi.uploadFavicon(file)
        .then((r) => {
          globalSettings.favicon_url = r.data?.favicon_url || "";
          applyFavicon(globalSettings.favicon_url);
          toast(r.message || "Favicon uploaded.");
        })
        .catch((e) => toast(`Favicon upload failed: ${e.message}`));
      return;
    }
    if (act === "reset-favicon") {
      if (!canAccess("Settings", "Manage")) return toast("Settings permission denied");
      POSApi.resetFavicon()
        .then(() => {
          globalSettings.favicon_url = "";
          applyFavicon("");
          toast("Default favicon restored.");
        })
        .catch((e) => toast(`Favicon reset failed: ${e.message}`));
      return;
    }
    if (act === "save-settings") {
      if (!canAccess("Settings", "Manage")) return toast("Settings permission denied");
      globalSettings.store = $("#adminStoreName").value.trim() || "My Store";
      globalSettings.currency = $("#adminCurrency").value;
      globalSettings.footer = $("#adminFooter").value;
      globalSettings.address = $("#adminAddress").value.trim();
      globalSettings.phone = $("#adminPhone").value.trim();
      globalSettings.email = $("#adminEmail").value.trim();
      globalSettings.logo = $("#adminLogo").value.trim();
      globalSettings.brandName = $("#adminBrandName").value.trim() || "POS Master";
      globalSettings.brandSubtitle = $("#adminBrandSubtitle").value.trim() || "Retail management";
      globalSettings.invoiceSize = $("#adminInvoiceSize").value;
      globalSettings.tax = Math.max(0, Math.min(100, Number($("#adminTax").value) || 0));
      globalSettings.accent = document.querySelector("[data-global-color].active")?.dataset.globalColor || globalSettings.accent;
      POSApi.saveSettings(globalSettings)
        .then(() => {
          document.documentElement.style.setProperty("--primary", globalSettings.accent);
          render();
          toast("Store settings saved in MySQL");
        })
        .catch((error) => toast(`Settings save failed: ${error.message}`));
    }
    if (act === "toggle-theme") {
      if (!canAccess("Settings", "Manage")) return toast("Appearance permission denied");
      globalSettings.theme = globalSettings.theme === "dark" ? "light" : "dark";
      POSApi.saveSettings(globalSettings)
        .then(() => {
          document.body.classList.toggle("dark", globalSettings.theme === "dark");
          render();
        })
        .catch((error) => toast(`Theme save failed: ${error.message}`));
    }
    if (act === "export") {
      if (!canAccess("Reports", "View")) return toast("Report permission denied");
      let blob = new Blob([JSON.stringify({ products, customers, suppliers, employees, sales, purchases, expenses }, null, 2)], {
          type: "application/json",
        }),
        a = document.createElement("a");
      a.href = URL.createObjectURL(blob);
      a.download = "pos-admin-export.json";
      a.click();
      URL.revokeObjectURL(a.href);
      toast("Local export generated; it is not a database backup.");
    }
    if (act === "save-barcode-settings") {
      saveBarcodeSettings();
      return;
    }
    if (act === "backup-download") {
      if (!canAccess("Backup & Restore", "Manage")) return toast("Backup permission denied");
      POSApi.downloadBackup();
      return;
    }
    if (act === "bkash-save") {
      if (!canAccess("Settings", "Manage")) return toast("Settings permission denied");
      const payload = {
        enabled: $("#bkashEnabled").checked,
        mode: $("#bkashMode").value,
        merchant_account: $("#bkashMerchant").value,
        payment_number: $("#bkashNumber").value,
        base_url: $("#bkashBaseUrl").value || null,
        timeout: Number($("#bkashTimeout").value || 30),
        app_key: $("#bkashAppKey").value,
        app_secret: $("#bkashAppSecret").value,
        username: $("#bkashUsername").value,
        password: $("#bkashPassword").value,
      };
      POSApi.saveBkashConfig(payload)
        .then((r) => {
          ["bkashAppKey", "bkashAppSecret", "bkashUsername", "bkashPassword"].forEach((id) => ($("#" + id).value = ""));
          $("#bkashConfigStatus").textContent = `Saved. Credentials ${r.data?.credentials_present ? "configured" : "missing"}.`;
          toast("bKash settings encrypted and saved in MySQL.");
        })
        .catch((e) => toast(`bKash save failed: ${e.message}`));
      return;
    }
    if (act === "bkash-test") {
      if (!canAccess("Settings", "Manage")) return toast("Settings permission denied");
      POSApi.testBkash()
        .then((r) => toast(r.message || "bKash connection test completed."))
        .catch((e) => toast(`bKash connection test failed: ${e.message}`));
      return;
    }
    if (act === "payment-method-save") {
      if (!canAccess("Payments", "Manage")) return toast("Payment method permission denied");
      const name = $("#paymentMethodName").value.trim();
      if (!name) return toast("Enter a payment method name.");
      POSApi.savePaymentMethod(editingPaymentMethodId, { name, is_active: true })
        .then(() => {
          editingPaymentMethodId = null;
          $("#paymentMethodName").value = "";
          loadPaymentMethods();
          toast("Payment method saved in MySQL.");
        })
        .catch((e) => toast(`Payment method save failed: ${e.message}`));
      return;
    }
    if (act === "hardware-save") {
      if (!canAccess("Hardware", "Manage")) return toast("Hardware permission denied");
      const payload = {
        name: $("#hwName").value.trim(),
        device_code: $("#hwCode").value.trim(),
        device_type: $("#hwType").value,
        location: $("#hwLocation").value.trim(),
        connection_type: $("#hwConnection").value,
        connection_settings: {
          baud_rate: $("#hwBaud").value,
          vendor_id: $("#hwVendor").value,
          product_id: $("#hwProduct").value,
          address: $("#hwAddress").value,
          port: $("#hwPort").value,
          scanner_prefix: $("#hwScannerPrefix").value,
          scanner_suffix: $("#hwScannerSuffix").value,
          scale_protocol: $("#hwScaleProtocol").value,
          display_protocol: $("#hwDisplayProtocol").value,
        },
        printer_type: $("#hwPrinter").value || null,
        paper_size: $("#hwPaper").value || null,
        print_mode: $("#hwPrintMode").value,
        cash_drawer_enabled: $("#hwCashDrawer").checked,
        is_default: $("#hwDefault").checked,
        is_enabled: $("#hwEnabled").checked,
      };
      POSApi.saveHardwareDevice(editingHardwareId, payload)
        .then(() => {
          editingHardwareId = null;
          [
            "hwName",
            "hwCode",
            "hwLocation",
            "hwVendor",
            "hwProduct",
            "hwAddress",
            "hwPort",
            "hwScannerPrefix",
            "hwScannerSuffix",
            "hwScaleProtocol",
            "hwDisplayProtocol",
          ].forEach((id) => ($("#" + id).value = ""));
          $("#hwName").value = "";
          $("#hwCode").value = "";
          loadHardwareDevices();
          toast("Hardware configuration saved in MySQL.");
        })
        .catch((e) => toast(`Device save failed: ${e.message}`));
      return;
    }
    if (act === "export-report") {
      if (!canAccess("Reports", "View")) return toast("Report permission denied");
      const now = new Date();
      const to = POSDate.today(),
        start = new Date(now);
      if (reportPeriod === "Last 7 days") start.setDate(start.getDate() - 6);
      else if (reportPeriod === "This month") start.setDate(1);
      else if (reportPeriod === "This year") start.setMonth(0, 1);
      POSApi.analytics(POSDate.ymd(start), to)
        .then((r) => {
          const rows = [
            ["Date", "Orders", "Sales"],
            ...(r.daily || []).map((x) => [x.day, x.orders, x.total]),
            [],
            ["Product", "Quantity", "Revenue"],
            ...(r.top_products || []).map((x) => [x.product_name, x.quantity, x.revenue]),
            [],
            ["Payment Method", "Transactions", "Amount"],
            ...(r.payment_methods || []).map((x) => [x.method_name, x.transactions, x.amount]),
          ];
          const csv = rows.map((row) => row.map((v) => '"' + String(v ?? "").replace(/"/g, '""') + '"').join(",")).join("\r\n");
          const a = document.createElement("a"),
            u = URL.createObjectURL(new Blob([csv], { type: "text/csv;charset=utf-8" }));
          a.href = u;
          a.download = `pos-report-${POSDate.ymd(start)}-${to}.csv`;
          a.click();
          URL.revokeObjectURL(u);
        })
        .catch((e) => toast(`Report export failed: ${e.message}`));
      return;
    }
    if (act === "backup-restore") {
      return;
    }
    if (act === "factory-reset") {
      if (!(currentUser.roles || []).includes("Super Admin")) return toast("Only Super Admin can perform Factory Reset");
      $("#modalRoot").innerHTML =
        `<div class="modal-backdrop"><div class="modal"><div class="modal-head"><h3>Factory Reset Warning</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><p>This will permanently delete all products, sales, customers, suppliers, employees, settings, logs, notifications and other application data. Only your current Super Admin account and its permissions will be preserved. No backup will be created.</p><div class="field" style="margin-top:14px"><label>Type RESET to confirm</label><input id="factoryResetText" autocomplete="off"></div><div class="field" style="margin-top:10px"><label>Your password</label><input id="factoryResetPassword" type="password" autocomplete="current-password"></div><div class="actions" style="margin-top:18px;justify-content:flex-end"><button type="button" class="btn" data-action="close-modal">Cancel</button><button type="button" class="btn danger" id="factoryResetConfirm" disabled>Confirm (5)</button></div></div></div>`;
      let seconds = 5,
        confirmButton = $("#factoryResetConfirm");
      const tick = () => {
        seconds--;
        if (!confirmButton) return;
        if (seconds <= 0) {
          confirmButton.disabled = false;
          confirmButton.textContent = "Confirm Factory Reset";
        } else {
          confirmButton.textContent = `Confirm (${seconds})`;
          setTimeout(tick, 1000);
        }
      };
      setTimeout(tick, 1000);
      confirmButton?.addEventListener("click", async () => {
        const confirmText = ($("#factoryResetText")?.value || "").trim(),
          password = $("#factoryResetPassword")?.value || "";
        if (confirmText !== "RESET" || !password) return toast("Type RESET and enter your password first.");
        confirmButton.disabled = true;
        confirmButton.textContent = "Resetting…";
        try {
          const result = await POSApi.factoryReset({ confirm_text: confirmText, password });
          toast(result.message || "Factory Reset completed.");
          window.location.reload();
        } catch (error) {
          confirmButton.disabled = false;
          confirmButton.textContent = "Confirm Factory Reset";
          toast(`Factory Reset failed: ${error.message}`);
        }
      });
      return;
    }
    if (act === "clear-notifications") {
      if (!canAccess("Notifications", "Delete")) return toast("Delete permission denied");
      if (notices.length && confirm("Delete all notifications?")) {
        notices.splice(0, notices.length);
        persist();
        render();
        toast("All notifications deleted");
      }
    }
    if (act === "preview-invoice") {
      if (sales[0]) POSInvoice.show(saleInvoice(sales[0]));
      else toast("No sales available for a preview");
    }
    if (act === "print-barcode") {
      if (!canAccess("Barcode", "View")) return toast("Barcode print permission denied");
      let p = selectedBarcodeProduct(),
        c = barcodeCfg();
      if (!p) return toast("No product selected");
      if (c.orientation === "Landscape") [c.w, c.h] = [c.h, c.w];
      let win = window.open("", "_blank");
      if (!win) return toast("Allow pop-ups to print");
      let labels = Array.from({ length: c.qty }, () => `<div class="label">${labelInner(p, c.fields)}</div>`).join("");
      win.document.write(
        `<html><head><title>Barcode Labels</title><script src="${new URL('../Frontend/assets/vendor/JsBarcode.all.min.js', document.baseURI).href}"></script><style>@page{margin:5mm}body{font:10px Arial;margin:0}.sheet{display:flex;flex-wrap:wrap;gap:${c.gap}px}.label{flex:0 0 auto;width:${c.w}mm;height:${c.h}mm;border:1px dashed #bbb;display:flex;flex-direction:column;align-items:center;justify-content:center;overflow:hidden;box-sizing:border-box;page-break-inside:avoid;text-align:center}.code128{width:85%;height:8mm}.label strong{font-size:9px}.label b{font-size:9px}.label small{font-size:8px}</style></head><body><div class="sheet">${labels}</div><script>onload=()=>{document.querySelectorAll('.code128').forEach(s=>JsBarcode(s,s.dataset.code,{format:'CODE128',displayValue:false,margin:0,height:32,width:1}));setTimeout(()=>print(),200)};<\/script></body></html>`,
      );
      win.document.close();
    }
  });
  document.addEventListener("change", (e) => {
    if (["reportHourDate", "reportTrendProduct"].includes(e.target.id)) {
      loadReportAnalytics();
      return;
    }
    if (e.target.id === "barcodeProduct") updateAdminBarcodePreview();
    if (e.target.id === "reportPeriod") {
      reportPeriod = e.target.value;
      render();
    }
    if (e.target.id === "stockSort") {
      stockSort = e.target.value;
      render();
    }
    if (e.target.matches("[data-inv-opt]")) {
      if (!canAccess("Settings", "Manage")) {
        e.target.checked = !e.target.checked;
        return toast("Settings permission denied");
      }
      POSInvoice.write({ [e.target.dataset.invOpt]: e.target.checked }, globalSettings)
        .then(() => toast("Invoice option saved in MySQL"))
        .catch((error) => toast(`Invoice setting save failed: ${error.message}`));
    }
    if (e.target.matches("[data-inv-note]")) {
      if (!canAccess("Settings", "Manage")) return toast("Settings permission denied");
      POSInvoice.write({ note: e.target.value }, globalSettings)
        .then(() => toast("Invoice footer note saved in MySQL"))
        .catch((error) => toast(`Invoice note save failed: ${error.message}`));
    }
    if (
      e.target.closest("#pageRoot") &&
      [
        "barcodeWidth",
        "barcodeHeight",
        "barcodeOrientation",
        "barcodeQty",
        "barcodeGap",
        "barcodeShop",
        "barcodeName",
        "barcodeBarcode",
        "barcodePrice",
        "barcodeExpiry",
      ].includes(e.target.id)
    ) {
      updateAdminBarcodePreview();
      saveBarcodeSettings();
    }
    if (e.target.matches("[data-admin-col]")) {
      let shown = $$("[data-admin-col]:checked").map((x) => Number(x.dataset.adminCol));
      localStorage.setItem("pos-admin-visible-columns", JSON.stringify(shown));
      applyAdminColumns();
    }
  });
  document.addEventListener("input", (e) => {
    if (e.target.id === "tableSearch") {
      search = e.target.value;
      let y = scrollY;
      if (["In Stock", "Low Stock", "Out of Stock"].includes(page)) {
        let q = search.toLowerCase(),
          rows = inventoryData(page).filter((p) => (p.name + " " + p.sku + " " + p.id + " " + p.category).toLowerCase().includes(q)),
          tb = $("#pageRoot .table-wrap tbody");
        if (tb) tb.innerHTML = rows.map(stockRow).join("") || '<tr><td colspan="9" class="empty-state">No matching products</td></tr>';
        applyAdminColumns();
        enableAutoSlide();
      } else {
        render();
        let el = $("#tableSearch");
        if (el) {
          el.focus();
          el.setSelectionRange(search.length, search.length);
        }
      }
      scrollTo(0, y);
    }
    if (
      e.target.closest("#pageRoot") &&
      (["barcodeWidth", "barcodeHeight", "barcodeOrientation", "barcodeQty", "barcodeGap"].includes(e.target.id) ||
        e.target.classList?.contains("barcode-field"))
    )
      updateAdminBarcodePreview();
    if (e.target.id === "barcodeProduct") {
      window.selectedBarcodeId = Number(e.target.value);
      updateAdminBarcodePreview();
    }
    if (e.target.id === "barcodeSearch") {
      let q = e.target.value.toLowerCase(),
        found = products.filter((p) => (p.name + p.sku + String(p.id)).toLowerCase().includes(q)).slice(0, 8);
      $("#barcodeMatches").innerHTML =
        found.map((p) => `<button class="btn" data-pick-barcode="${p.id}">${p.name} · ${p.sku} · ${money(p.price)}</button>`).join("") ||
        "<small>No matching products</small>";
    }
  });
  document.addEventListener("click", (e) => {
    let p = e.target.closest("[data-pick-barcode]");
    if (p) {
      window.selectedBarcodeId = Number(p.dataset.pickBarcode);
      if ($("#barcodeProduct")) $("#barcodeProduct").value = String(window.selectedBarcodeId);
      let x = products.find((y) => y.id === window.selectedBarcodeId);
      $("#barcodeMatches").innerHTML = `<span class="pill">Selected: ${esc(x.name)}</span>`;
      updateAdminBarcodePreview();
    }
  });
  document.addEventListener("click", async (e) => {
    const collectPurchase = e.target.closest("[data-collect-purchase]");
    if (collectPurchase) {
      if (!canAccess("Purchases", "Add")) return toast("Purchase payment permission denied");
      const purchase = purchases.find((x) => Number(x.id) === Number(collectPurchase.dataset.collectPurchase));
      if (!purchase) return toast("Purchase not found.");
      openCollectPurchasePayment(purchase);
      return;
    }
    const collect = e.target.closest("[data-collect-payment]");
    if (collect) {
      if (!canAccess("Payments", "Add")) return toast("Payment collection permission denied");
      const sale = sales.find((x) => Number(x.id) === Number(collect.dataset.collectPayment));
      if (!sale) return toast("Invoice not found.");
      openCollectPayment(sale);
      return;
    }
    const userPerm = e.target.closest("[data-user-permissions]");
    if (userPerm) {
      try {
        if (!rolesLoaded) await loadRoles();
        const u = employees.find((x) => Number(x.id) === Number(userPerm.dataset.userPermissions));
        if (!u) throw new Error("User not found.");
        openUserPermissions(u);
      } catch (err) {
        toast(err.message);
      }
      return;
    }
    const pmEdit = e.target.closest("[data-pm-edit]");
    if (pmEdit) {
      try {
        const r = await POSApi.managePaymentMethods(),
          m = (r.data || []).find((x) => Number(x.id) === Number(pmEdit.dataset.pmEdit));
        if (!m) throw new Error("Payment method not found.");
        editingPaymentMethodId = m.id;
        $("#paymentMethodName").value = m.name;
        $("#paymentMethodName").scrollIntoView({ behavior: "smooth", block: "center" });
      } catch (err) {
        toast(err.message);
      }
      return;
    }
    const pmToggle = e.target.closest("[data-pm-toggle]");
    if (pmToggle) {
      if (!canAccess("Payments", "Manage")) return toast("Payment method permission denied");
      try {
        const r = await POSApi.managePaymentMethods(),
          m = (r.data || []).find((x) => Number(x.id) === Number(pmToggle.dataset.pmToggle));
        if (!m) throw new Error("Payment method not found.");
        await POSApi.savePaymentMethod(m.id, { name: m.name, is_active: pmToggle.dataset.active === "1" });
        loadPaymentMethods();
        toast("Payment method status updated.");
      } catch (err) {
        toast(err.message);
      }
      return;
    }
    const hwToggle = e.target.closest("[data-hw-enabled-toggle]");
    if (hwToggle) {
      if (!canAccess("Hardware", "Manage")) return toast("Hardware permission denied");
      const id = Number(hwToggle.dataset.hwEnabledToggle);
      hwToggle.disabled = true;
      try {
        const response = await POSApi.hardwareDevices();
        const device = (response.data || []).find((row) => Number(row.id) === id);
        if (!device) throw new Error("Device configuration not found.");
        let settings = device.connection_settings || {};
        if (typeof settings === "string") {
          try {
            settings = JSON.parse(settings || "{}");
          } catch (_) {
            settings = {};
          }
        }
        const nextEnabled = hwToggle.dataset.enabled !== "1";
        const payload = {
          name: device.name,
          device_code: device.device_code,
          device_type: device.device_type,
          location: device.location || null,
          connection_type: device.connection_type,
          connection_settings: settings,
          printer_type: device.printer_type || null,
          paper_size: device.paper_size || null,
          print_mode: device.print_mode || null,
          cash_drawer_enabled: [true, 1, "1"].includes(device.cash_drawer_enabled),
          is_default: [true, 1, "1"].includes(device.is_default),
          is_enabled: nextEnabled,
        };
        await POSApi.saveHardwareDevice(id, payload);
        await loadHardwareDevices();
        toast(`Device ${nextEnabled ? "enabled" : "disabled"} and saved in MySQL.`);
      } catch (error) {
        hwToggle.disabled = false;
        toast(`Hardware status update failed: ${error.message}`);
      }
      return;
    }
    const edit = e.target.closest("[data-hw-edit]");
    if (edit) {
      try {
        const r = await POSApi.hardwareDevices(),
          d = (r.data || []).find((x) => Number(x.id) === Number(edit.dataset.hwEdit));
        if (!d) throw new Error("Device configuration not found.");
        const cfg = typeof d.connection_settings === "string" ? JSON.parse(d.connection_settings || "{}") : d.connection_settings || {};
        editingHardwareId = Number(d.id);
        $("#hwName").value = d.name || "";
        $("#hwCode").value = d.device_code || "";
        $("#hwType").value = d.device_type;
        $("#hwLocation").value = d.location || "";
        $("#hwConnection").value = d.connection_type;
        $("#hwPrinter").value = d.printer_type || "";
        $("#hwPaper").value = d.paper_size || "";
        $("#hwBaud").value = cfg.baud_rate || 9600;
        $("#hwVendor").value = cfg.vendor_id || "";
        $("#hwProduct").value = cfg.product_id || "";
        $("#hwAddress").value = cfg.address || "";
        $("#hwPort").value = cfg.port || "";
        $("#hwScannerPrefix").value = cfg.scanner_prefix || "";
        $("#hwScannerSuffix").value = cfg.scanner_suffix || "";
        $("#hwScaleProtocol").value = cfg.scale_protocol || "";
        $("#hwDisplayProtocol").value = cfg.display_protocol || "";
        $("#hwPrintMode").value = d.print_mode || "browser";
        $("#hwCashDrawer").checked = !!d.cash_drawer_enabled;
        $("#hwDefault").checked = !!d.is_default;
        $("#hwEnabled").checked = !!d.is_enabled;
        $("#hwName").scrollIntoView({ behavior: "smooth", block: "center" });
        toast("Editing selected device. Save to apply changes.");
      } catch (err) {
        toast(err.message);
      }
      return;
    }
    const test = e.target.closest("[data-hw-test]");
    if (test) {
      if (!canAccess("Hardware", "Manage")) return toast("Hardware permission denied");
      const id = Number(test.dataset.hwTest);
      try {
        const r = await POSApi.hardwareDevices(),
          device = (r.data || []).find((x) => Number(x.id) === id);
        if (!device) throw new Error("Device configuration not found.");
        const result = await POSHardware.test(device);
        toast(result.connected ? `Connection confirmed via ${result.method}.` : `Not verified: ${result.method}.`);
      } catch (err) {
        toast(`Hardware test: ${err.message}`);
      }
      return;
    }
    const readNotice = e.target.closest("[data-notification-read]");
    if (readNotice) {
      try {
        await POSApi.readNotification(Number(readNotice.dataset.notificationRead));
        await loadNotifications(true);
        if (e.target.closest(".notice-modal")) openNotificationsPopup();
        else render();
      } catch (err) {
        toast(err.message);
      }
      return;
    }
    const backup = e.target.closest("[data-backup-download]");
    if (backup) {
      if (!canAccess("Backup & Restore", "Manage")) return toast("Backup permission denied");
      POSApi.downloadBackup(Number(backup.dataset.backupDownload));
      return;
    }
    const rec = e.target.closest("[data-bkash-reconcile]");
    if (rec) {
      if (!canAccess("Reports", "View")) return toast("Report permission denied");
      try {
        const r = await POSApi.reconcileBkash(Number(rec.dataset.bkashReconcile));
        toast(r.message || `Payment status: ${r.status}`);
        const h = await POSApi.bkashHistory();
        if ($("#bkashHistory"))
          $("#bkashHistory").innerHTML =
            (h.data || [])
              .map(
                (x) =>
                  `<div class="settings-row"><span>#${x.id} · ${esc(x.status)} · ${money(x.amount)} · ${esc(x.gateway_reference || "Awaiting gateway")}</span>${["pending", "unknown", "failed", "cancelled", "expired"].includes(x.status) ? `<button class="btn small" data-bkash-reconcile="${x.id}">Reconcile</button>` : ""}</div>`,
              )
              .join("") || "No bKash transactions yet";
      } catch (err) {
        toast(`Reconciliation failed: ${err.message}`);
      }
      return;
    }
    const del = e.target.closest("[data-hw-delete]");
    if (del) {
      if (!canAccess("Hardware", "Manage")) return toast("Hardware permission denied");
      if (!confirm("Delete this hardware configuration?")) return;
      try {
        await POSApi.deleteHardwareDevice(Number(del.dataset.hwDelete));
        loadHardwareDevices();
        toast("Device configuration deleted.");
      } catch (err) {
        toast(`Delete failed: ${err.message}`);
      }
    }
  });
  $("#menuButton").addEventListener("click", () => {
    if (window.matchMedia("(max-width:760px)").matches) {
      $("#sidebar").classList.toggle("open");
      $("#sidebarOverlay").classList.toggle("show");
    } else {
      document.body.classList.toggle("sidebar-collapsed");
      localStorage.setItem("pos-admin-sidebar-collapsed", document.body.classList.contains("sidebar-collapsed") ? "1" : "0");
    }
  });
  if (localStorage.getItem("pos-admin-sidebar-collapsed") === "1") document.body.classList.add("sidebar-collapsed");
  $("#sidebarOverlay").addEventListener("click", () => {
    $("#sidebar").classList.remove("open");
    $("#sidebarOverlay").classList.remove("show");
  });
  $("#themeButton").addEventListener("click", () => {
    if (!canAccess("Settings", "Manage")) return toast("Appearance permission denied");
    globalSettings.theme = globalSettings.theme === "dark" ? "light" : "dark";
    POSApi.saveSettings(globalSettings)
      .then(() => {
        render();
        $("#themeButton").innerHTML = `<img src="../Frontend/assets/icons/${globalSettings.theme === "dark" ? "sun" : "moon"}.svg" alt="">`;
      })
      .catch((error) => toast(`Theme save failed: ${error.message}`));
  });
  if (globalSettings.theme === "dark") document.body.classList.add("dark");
  $("#notificationButton").addEventListener("click", openNotificationsPopup);
  $$(".nav-link[data-page]").forEach((a) => (a.title = a.textContent.trim()));
  document.querySelector(".profile")?.addEventListener("click", (e) => {
    e.stopPropagation();
    const old = document.querySelector(".profile-card");
    if (old) {
      old.remove();
      return;
    }
    const card = document.createElement("section");
    card.className = "profile-card profile-card-portrait";
    const photo = adminProfile.photo
      ? `<img class="profile-card-hero-image" src="${esc(adminProfile.photo)}" alt="${esc(adminProfile.name)}">`
      : `<div class="profile-card-hero-image profile-card-hero-placeholder">${esc(
          (adminProfile.name || "U")
            .split(/\s+/)
            .map((x) => x[0])
            .join("")
            .slice(0, 2)
            .toUpperCase(),
        )}</div>`;
    card.innerHTML = `<div class="profile-card-hero">${photo}<div class="profile-card-hero-shade"></div><div class="profile-card-name"><b>${esc(adminProfile.name)}</b><small>USER PROFILE</small></div></div><div class="profile-card-info">${adminProfile.phone ? `<div class="profile-card-info-row"><span class="profile-card-info-icon">☎</span><span>${esc(adminProfile.phone)}</span></div>` : ""}${adminProfile.email ? `<div class="profile-card-info-row"><span class="profile-card-info-icon">✉</span><span>${esc(adminProfile.email)}</span></div>` : ""}<button type="button" class="profile-card-logout" data-profile-logout>Logout <span>↗</span></button></div>`;
    document.querySelector(".profile").appendChild(card);
  });
  document.addEventListener("click", (e) => {
    if (!e.target.closest(".profile")) document.querySelector(".profile-card")?.remove();
  });
  document.addEventListener("click", (e) => {
    if (e.target.closest("[data-profile-logout]")) document.getElementById("logout-form")?.submit();
  });
  $("#globalSearch")?.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
      let q = e.target.value.toLowerCase(),
        target = Object.keys(pages).find((p) => p.toLowerCase().includes(q));
      if (target) goto(target);
      else toast("No matching page found");
    }
  });
  const startAdmin = async () => {
    try {
      await window.POS_API_READY;
      const d = window.POS_API_DATA || {};
      for (const [target, key] of [
        [products, "products"],
        [customers, "customers"],
        [suppliers, "suppliers"],
        [sales, "sales"],
        [categories, "categories"],
        [units, "units"],
        [expenses, "expenses"],
        [purchases, "purchases"],
      ])
        target.splice(0, target.length, ...(d[key] || []));
      globalSettings = { ...globalSettings, ...(d.settings || {}) };
      render();
      if (window.POS_API_LOAD_ERRORS?.length)
        toast("Some database collections could not be loaded. Check account permissions and Laravel logs.");
    } catch (error) {
      toast(`Database data could not be loaded: ${error.message}`);
      render();
    }
  };
  startAdmin();
  document.addEventListener("change", async (e) => {
    if (e.target.id === "sqlRestoreFile" && e.target.files[0]) {
      if (!canAccess("Backup & Restore", "Manage")) return toast("Restore permission denied");
      const db = document.querySelector("#restoreDatabaseConfirm")?.value.trim();
      if (!db) return toast("Type the exact DB_DATABASE value first");
      if (!confirm(`WARNING: This imports SQL into ${db}. An automatic safety backup will be created first. Continue?`)) return;
      try {
        const r = await POSApi.restoreBackup(e.target.files[0], db);
        toast(r.message);
        await POSApi.reload();
      } catch (err) {
        toast(`Restore failed: ${err.message}`);
      } finally {
        e.target.value = "";
      }
    }
  });
})();
