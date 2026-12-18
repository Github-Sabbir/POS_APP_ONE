(() => {
  "use strict";
  const $ = (s) => document.querySelector(s),
    $$ = (s) => [...document.querySelectorAll(s)],
    money = (n) =>
      (settings.currency || "৳") + Number(n || 0).toLocaleString("en-BD", { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
    today = () => POSDate.today();
  let barcodeSettings = {
    width: 36,
    height: 17,
    orientation: "Portrait",
    gap: 2,
    quantity: 12,
    fields: { shop: true, name: true, barcode: true, price: true, expiry: false },
  };
  let page = "Dashboard",
    cart = [],
    filter = "",
    sortBy = "name";
  let apiData = window.POS_API_DATA || {},
    products = apiData.products || [],
    customers = apiData.customers || [],
    suppliers = apiData.suppliers || [],
    paymentMethods = apiData.paymentMethods || [],
    employees = [],
    orders = apiData.sales || [],
    settings = { store: "My Store", currency: "৳", accent: "#218a48", theme: "dark", footer: "POS Master", ...(apiData.settings || {}) };
  products.forEach((p) => {
    p.minStock = Number.isFinite(Number(p.minStock)) ? Number(p.minStock) : 5;
    p.maxStock = Math.max(p.minStock + 1, Number(p.maxStock) || 50);
  });
  const persist = () => {};
  const escapeHTML = (s) =>
    String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
  const currentUser = window.POS_CURRENT_USER || { roles: [], role_permissions: [], permissions: [] };
  function hasPermission(key) {
    const roles = currentUser.roles || [];
    if (roles.includes("Super Admin") || roles.includes("Administrator")) return true;
    const direct = (currentUser.permissions || []).find((p) => p.key === key);
    if (direct) return !!direct.allowed;
    return (currentUser.role_permissions || []).includes(key);
  }
  const permissionMap = {
    Dashboard: "reports.view",
    Sales: "sales.view",
    Orders: "sales.view",
    Products: "products.view",
    Customers: "directories.view",
    Suppliers: "directories.view",
    Inventory: "products.view",
    Reports: "reports.view",
    "Barcode Labels": "products.view",
    Employees: "users.manage",
  };
  function canAccessPage(name) {
    const roles = currentUser.roles || [];
    if (roles.includes("Super Admin") || roles.includes("Administrator")) return true;
    if (name === "Sales") return hasPermission("sales.view") || hasPermission("sales.create");
    if (name === "Dashboard") return hasPermission("reports.view") || hasPermission("sales.view") || hasPermission("sales.create");
    const key = permissionMap[name];
    if (!key) return false;
    return hasPermission(key);
  }
  const icon = (n) => `<img src="assets/icons/${n}.svg" alt="">`;
  function toast(t) {
    $("#toastRoot").innerHTML = `<div class="toast">${t}</div>`;
    setTimeout(() => ($("#toastRoot").innerHTML = ""), 2400);
  }
  async function showNotifications() {
    const root = $("#modalRoot");
    if (!root) return;
    let list = [];
    try {
      const r = await window.POSApi.notifications();
      list = r.data || [];
    } catch (error) {
      toast(`Notifications unavailable: ${error.message}`);
      return;
    }
    root.innerHTML = `<div class="pos-notice-backdrop"><section class="pos-notice-modal" role="dialog" aria-modal="true"><header><div><b>Notifications</b><small>${list.filter((n) => !n.read_at).length} unread · ${list.length} updates</small></div><button class="btn" data-notice-dismiss>Close</button></header><div class="pos-notice-list">${list.map((n) => `<article><span>●</span><div><b>${escapeHTML(n.title || "Update")}</b><p>${escapeHTML(n.body || "")}</p><small>${escapeHTML(n.created_at || "")}</small></div>${!n.read_at ? `<button class="btn small" data-pos-notice-read="${n.id}">Mark read</button>` : ""}</article>`).join("") || '<p class="empty-state">No notifications yet.</p>'}</div></section></div>`;
    root.querySelector("[data-notice-dismiss]")?.addEventListener("click", () => (root.innerHTML = ""));
    root.querySelector(".pos-notice-backdrop")?.addEventListener("click", (e) => {
      if (e.target.classList.contains("pos-notice-backdrop")) root.innerHTML = "";
    });
    root.querySelectorAll("[data-pos-notice-read]").forEach((button) =>
      button.addEventListener("click", async () => {
        try {
          await window.POSApi.readNotification(Number(button.dataset.posNoticeRead));
          await showNotifications();
        } catch (error) {
          toast(error.message);
        }
      }),
    );
  }
  function pageHead(title, sub, buttons = "") {
    return `<div class="page-head"><div><div class="eyebrow">POS MASTER / WORKSPACE</div><h1>${title}</h1><p>${sub}</p></div><div class="actions">${buttons}</div></div>`;
  }
  function btn(text, act, primary = false) {
    return `<button class="btn ${primary ? "primary" : ""}" data-action="${act}">${text}</button>`;
  }
  function stat(label, value, ico, note) {
    return `<article class="stat-card"><div class="stat-top"><span>${label}</span><span class="stat-icon">${icon(ico)}</span></div><div class="stat-value">${value}</div><div class="stat-note">${note}</div></article>`;
  }
  function table(headers, rows) {
    return `<div class="table-wrap"><table><thead><tr>${headers.map((x) => `<th>${x}</th>`).join("")}</tr></thead><tbody>${rows || `<tr><td colspan="${headers.length}" class="empty">No records found</td></tr>`}</tbody></table></div>`;
  }
  function dash() {
    let sales = orders.filter((o) => o.date === today()),
      revenue = sales.reduce((a, o) => a + o.total, 0),
      low = products.filter((p) => p.stock > 0 && p.stock <= p.minStock);
    return `${pageHead("Dashboard", "Here is what is happening with your store today.", `${hasPermission("sales.create") ? btn("＋ New Sale", "goto-sales", true) : ""}`)}<section class="stats-grid">${stat("Today's Revenue", money(revenue), "banknote", "<b>Live</b> · From completed sales")}${stat("Orders Today", sales.length, "receipt", "Completed transactions")}${stat("Total Products", products.length, "package", "In your catalogue")}${stat("Low Stock Items", low.length, "alert-triangle", low.length ? "<b>Needs attention</b>" : "Stock looks healthy")}</section><div class="dashboard-grid"><section class="panel"><div class="panel-head"><div><h3>Sales Overview</h3><p>Recent 7 days performance</p></div><span class="badge">This week</span></div><div class="chart-wrap"><div style="display:flex;align-items:flex-end;justify-content:space-around;gap:10px;height:170px;padding:10px 4px 0;border-bottom:1px solid var(--border)">${(() => {
      const days = Array.from({ length: 7 }, (_, i) => {
          const key = POSDate.daysAgo(6 - i);
          return {
            label: POSDate.weekday(key),
            value: orders.filter((o) => String(o.date).slice(0, 10) === key).reduce((sum, o) => sum + Number(o.total || 0), 0),
          };
        }),
        max = Math.max(1, ...days.map((d) => d.value));
      return days
        .map(
          (d) =>
            `<div title="${d.label}: ${money(d.value)}" style="flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;height:100%;gap:6px"><i style="display:block;width:65%;height:${Math.max(3, (d.value / max) * 125)}px;background:var(--primary);border-radius:5px 5px 0 0"></i><small>${d.label}</small></div>`,
        )
        .join("");
    })()}</div></div></section><section class="panel"><div class="panel-head"><div><h3>Low Stock Alerts</h3><p>Products that need restocking</p></div><span class="badge red">${low.length} items</span></div><div class="activity-list">${
      low.length
        ? low
            .slice(0, 5)
            .map(
              (p) =>
                `<div class="activity"><div class="activity-icon">${icon("package")}</div><div class="activity-main"><b>${p.name}</b><small>${p.sku || "No SKU"}</small></div><span class="badge red">${p.stock} left</span></div>`,
            )
            .join("")
        : '<div class="empty">All products are sufficiently stocked.</div>'
    }</div></section></div><section class="panel"><div class="panel-head"><div><h3>Recent Transactions</h3><p>Your latest completed orders</p></div>${btn("View all", "goto-orders")}</div>${table(
      ["Invoice", "Date", "Items", "Payment", "Total", "Status"],
      orders
        .slice(0, 6)
        .map(
          (o) =>
            `<tr><td><b>#${o.id}</b></td><td>${o.date}</td><td>${o.items.reduce((a, x) => a + x.qty, 0)} items</td><td>${o.method}</td><td><b>${money(o.total)}</b></td><td><span class="badge ${o.status === "Paid" ? "" : "red"}">${o.status || "Unknown"}</span></td></tr>`,
        )
        .join(""),
    )}</section>`;
  }
  function salesPage() {
    let filtered = products.filter(
      (p) =>
        p.name.toLowerCase().includes(filter.toLowerCase()) ||
        p.sku.toLowerCase().includes(filter.toLowerCase()) ||
        String(p.barcode || "")
          .toLowerCase()
          .includes(filter.toLowerCase()),
    );
    let subtotal = cart.reduce((a, x) => a + x.price * x.qty, 0),
      productDiscount = cart.reduce((a, x) => a + (x.price * x.qty * Number(x.discountRate || 0)) / 100, 0),
      taxTotal = cart.reduce(
        (a, x) => a + ((x.price * x.qty - (x.price * x.qty * Number(x.discountRate || 0)) / 100) * Number(x.taxRate || 0)) / 100,
        0,
      ),
      initialTotal = Math.max(0, subtotal - productDiscount + taxTotal);
    return `${pageHead("New Sale", "Select products and create a customer invoice.")}<div class="pos-layout"><section class="panel"><div class="toolbar"><h3>Product Catalogue</h3><input class="field-search" id="productSearch" placeholder="Search products..." value="${filter}"></div><div class="product-grid">${filtered.map((p) => `<button class="product-tile" data-add="${p.id}" ${p.stock < 1 ? "disabled" : ""}><span class="badge gray">${p.category}</span><b>${p.name}</b><span>${money(p.price)}</span><small>Available stock: ${p.stock}</small></button>`).join("") || '<div class="empty">No products match your search.</div>'}</div></section><section class="panel"><div class="panel-head"><div><h3>Current Order</h3><p>${cart.length} product types</p></div><button class="btn small danger" data-action="clear-cart">Clear</button></div>${cart.map((x) => `<div class="cart-line"><div><b>${x.name}</b><small>${money(x.price)} × ${x.qty} = ${money(x.price * x.qty)}</small></div><div class="qty-controls"><button data-qty="${x.id}" data-delta="-1">−</button><b>${x.qty}</b><button data-qty="${x.id}" data-delta="1">+</button></div></div>`).join("") || '<div class="empty">Your cart is empty. Select a product to begin.</div>'}<div style="margin-top:14px"><div class="field"><label>Customer</label><select id="saleCustomer"><option value="">Walk-in Customer</option>${customers.map((c) => `<option value="${c.id}">${c.name}</option>`).join("")}</select></div><div class="total-line"><span>Subtotal</span><b>${money(subtotal)}</b></div><div class="total-line"><span>Product Discount</span><b>${money(productDiscount)}</b></div><div class="total-line"><span>Additional Discount</span><input id="saleDiscount" type="number" min="0" value="0" class="input" style="width:90px;padding:6px"></div><div class="total-line"><span>Tax / VAT</span><b>${money(taxTotal)}</b></div><div class="total-line grand"><span>Total</span><b id="saleTotal">${money(initialTotal)}</b></div><div class="field"><label>Customer Paid</label><input id="saleReceived" type="number" min="0" step="0.01" value="${initialTotal}" class="input" placeholder="Amount received"></div><div class="total-line"><span>Return Amount</span><b id="saleChange">${money(0)}</b></div><div class="total-line"><span>Due Amount</span><b id="saleDue">${money(0)}</b></div><div class="field"><label>Payment Method</label><select id="saleMethod">${paymentMethods.map((m) => `<option value="${escapeHTML(m.name)}">${escapeHTML(m.name)}</option>`).join("") || "<option>Cash</option>"}</select></div><button class="btn primary" style="width:100%;margin-top:13px" data-action="checkout" ${!cart.length || !hasPermission("sales.create") ? "disabled" : ""}>Complete Sale · ${money(initialTotal)}</button></div></section></div>`;
  }
  function productsPage() {
    return `${pageHead("Products", "Manage your product catalogue and pricing.", "")}<section class="panel"><div class="toolbar"><h3>All Products (${products.length})</h3><div class="actions"><input class="field-search" id="tableSearch" placeholder="Search name or SKU..."><select id="tableSort" class="select"><option value="name">Sort: Name</option><option value="stock">Sort: Stock</option><option value="price">Sort: Price</option><option value="status">Sort: Status</option></select>${`<details class="columns-menu"><summary class="btn small">Columns</summary><div class="columns-pop">${["Product", "SKU", "Category", "Price", "Stock Level", "Quantity", "Status", "Actions"].map((x, i) => `<label><input type="checkbox" data-col-toggle="${i}" checked> ${x}</label>`).join("")}</div></details>`}</div></div><div id="dataTable">${productTable(sortProducts(products))}</div></section>`;
  }
  function sortProducts(list) {
    return [...list].sort((a, b) =>
      sortBy === "stock"
        ? a.stock - b.stock
        : sortBy === "price"
          ? a.price - b.price
          : sortBy === "status"
            ? (a.stock <= 0 ? 0 : a.stock <= a.minStock ? 1 : 2) - (b.stock <= 0 ? 0 : b.stock <= b.minStock ? 1 : 2)
            : a.name.localeCompare(b.name),
    );
  }
  function productTable(list) {
    const markup = table(
      ["Product", "SKU", "Category", "Price", "Stock Level", "Quantity", "Status", "Actions"],
      list
        .map((p) => {
          const qty = Number(p.stock ?? p.quantity ?? 0),
            max = Math.max(1, Number(p.maxStock) || 50),
            min = Number(p.minStock) || 0,
            pct = Math.min(100, Math.max(0, (qty / max) * 100)),
            status = qty <= 0 ? "Out of Stock" : qty <= min ? "Low Stock" : "Normal";
          return `<tr><td class="product-name-cell"><span class="product-name-text">${escapeHTML(p.name || "Unnamed product")}</span></td><td class="product-sku-cell">${escapeHTML(p.sku || "—")}</td><td>${escapeHTML(p.category || "—")}</td><td>${money(p.price)}</td><td><div class="stock-bar"><span style="width:${pct}%"></span></div><small>${pct.toFixed(0)}% of ${max}</small></td><td class="quantity-cell"><span class="quantity-value">${qty}</span></td><td><span class="badge ${status === "Normal" ? "" : "red"}">${status}</span></td><td><span class="muted-block">Managed in Admin</span></td></tr>`;
        })
        .join(""),
    );
    return markup.replace("<table>", '<table class=\"catalogue-data-table\">');
  }
  function customersPage() {
    return `${pageHead("Customers", "Keep track of your customer relationships.", "")}<section class="panel"><div class="toolbar"><h3>Customer Directory (${customers.length})</h3><input class="field-search" id="tableSearch" placeholder="Search customers..."></div><div id="dataTable">${customerTable(customers)}</div></section>`;
  }
  function customerTable(list) {
    return table(
      ["Customer", "Phone", "Email", "Actions"],
      list.map((c) => `<tr><td><b>${c.name}</b></td><td>${c.phone || "—"}</td><td>${c.email || "—"}</td><td>—</td></tr>`).join(""),
    );
  }
  function ordersPage() {
    return `${pageHead("Orders", "Review all completed transactions.", btn("Export CSV", "export", true))}<section class="panel"><div class="toolbar"><h3>Order History (${orders.length})</h3><input class="field-search" id="tableSearch" placeholder="Search invoice..."></div><div id="dataTable">${ordersTable(orders)}</div></section>`;
  }
  function ordersTable(list) {
    return table(
      ["Invoice", "Date", "Customer", "Items", "Payment", "Total", "Status", "Receipt"],
      list
        .map(
          (o) =>
            `<tr><td><b>#${o.id}</b></td><td>${o.date}</td><td>${o.customer || "Walk-in"}</td><td>${o.items.reduce((a, x) => a + x.qty, 0)}</td><td>${o.method}</td><td><b>${money(o.total)}</b></td><td><span class="badge">Completed</span></td><td><button class="btn small" data-invoice="${o.id}">View</button></td></tr>`,
        )
        .join(""),
    );
  }
  function orderToInvoice(o) {
    let c = customers.find((x) => x.name === o.customer),
      items = (o.items || []).map((x) => ({ name: x.name, sku: x.sku, qty: x.qty, price: x.price })),
      sub = o.subtotal !== undefined ? o.subtotal : items.reduce((a, x) => a + x.price * x.qty, 0);
    return {
      id: o.id,
      date: o.date,
      customer: o.customer || "Walk-in",
      customerPhone: c?.phone || "",
      items,
      subtotal: sub,
      discount: o.discount !== undefined ? o.discount : Math.max(0, sub - o.total),
      total: o.total,
      method: o.method,
      paid: o.received,
      change: o.change,
      due: o.due,
    };
  }
  function simpleTable(kind, list, headers, render) {
    return table(headers, list.map(render).join(""));
  }
  function stockOverviewTable(list) {
    const markup = table(
      ["Product", "Category", "Price", "Stock Level", "Quantity", "Status", "Actions"],
      list
        .map((p) => {
          const qty = Number(p.stock ?? p.quantity ?? 0),
            max = Math.max(1, Number(p.maxStock) || 50),
            min = Number(p.minStock) || 0,
            pct = Math.min(100, Math.max(0, (qty / max) * 100)),
            status = qty <= 0 ? "Out of Stock" : qty <= min ? "Low Stock" : "Normal";
          return `<tr><td class="product-name-cell"><span class="product-name-text">${escapeHTML(p.name || "Unnamed product")}</span></td><td>${escapeHTML(p.category || "—")}</td><td>${money(p.price)}</td><td><div class="stock-bar"><span style="width:${pct}%"></span></div><small>${pct.toFixed(0)}% of ${max}</small></td><td class="quantity-cell"><span class="quantity-value">${qty}</span></td><td><span class="badge ${status === "Normal" ? "" : "red"}">${status}</span></td><td><span class="muted-block">Managed in Admin</span></td></tr>`;
        })
        .join(""),
    );
    return markup.replace("<table>", '<table class=\"catalogue-data-table\">');
  }
  function inventoryPage() {
    let low = products.filter((p) => p.stock > 0 && p.stock <= p.minStock),
      out = products.filter((p) => p.stock <= 0),
      normal = products.filter((p) => p.stock > p.minStock);
    return `${pageHead("Inventory", "Stock status follows each product’s own minimum and maximum levels.", "")}<section class="stats-grid">${stat("Normal", normal.length, "package-check", "Above minimum")}${stat("Low Stock", low.length, "alert-triangle", "At or below minimum")}${stat("Out of Stock", out.length, "package-x", "Zero quantity")}${stat("Total Products", products.length, "package", "Catalogue")}</section><section class="panel"><div class="toolbar"><h3>Stock Overview</h3><div class="actions"><input class="field-search" id="tableSearch" placeholder="Search name, SKU or barcode..."><select id="tableSort" class="select"><option value="name">Sort: Name</option><option value="stock">Sort: Stock</option><option value="price">Sort: Price</option><option value="status">Sort: Status</option></select>${`<details class="columns-menu"><summary class="btn small">Columns</summary><div class="columns-pop">${["Product", "Category", "Price", "Stock Level", "Quantity", "Status", "Actions"].map((x, i) => `<label><input type="checkbox" data-col-toggle="${i}" checked> ${x}</label>`).join("")}</div></details>`}</div></div><div id="dataTable">${stockOverviewTable(sortProducts(products))}</div></section>`;
  }
  function reportsPage() {
    let rev = orders.reduce((a, o) => a + o.total, 0);
    return `${pageHead("Reports & Analytics", "A quick summary of your store performance.", btn("Export Report", "export", true))}<section class="stats-grid">${stat("Total Revenue", money(rev), "banknote", "All recorded sales")}${stat("Total Orders", orders.length, "receipt", "Completed orders")}${stat("Products", products.length, "package", "Active catalogue")}${stat("Customers", customers.length, "users", "Customer records")}</section><section class="panel"><div class="panel-head"><h3>Sales Report</h3><span class="badge">All time</span></div>${ordersTable(orders)}</section>`;
  }
  function suppliersPage() {
    return `${pageHead("Suppliers", "Manage your supplier contacts.", "")}<section class="panel"><div class="toolbar"><h3>Supplier Directory (${suppliers.length})</h3><input class="field-search" id="tableSearch" placeholder="Search suppliers..."></div><div id="dataTable">${table(["Supplier", "Phone", "Email"], suppliers.map((s) => `<tr><td><b>${escapeHTML(s.name)}</b></td><td>${escapeHTML(s.phone || "—")}</td><td>${escapeHTML(s.email || "—")}</td></tr>`).join(""))}</div></section>`;
  }
  function employeesPage() {
    return `${pageHead("Employees", "Manage staff information and roles.", "")}<section class="panel"><h3 style="margin-bottom:15px">Team Members</h3>${table(["Employee", "Role", "Phone", "Actions"], employees.map((e) => `<tr><td><b>${e.name}</b></td><td>${e.role}</td><td>${e.phone || "—"}</td><td>${e.id === 1 ? '<span class="badge">Owner</span>' : `<button class="btn small danger" data-delete="employee:${e.id}">Delete</button>`}</td></tr>`).join(""))}</section>`;
  }
  function barcodePage() {
    const b = barcodeSettings,
      f = b.fields || {};
    return `${pageHead("Barcode Labels", "Configure database-backed label settings, choose a product and preview Code 128 labels.", btn("Print Labels", "print-labels", true))}<section class="panel"><div class="panel-head"><h3>Label Configuration</h3></div><div class="form-grid"><div class="field"><label>Label Width (mm)</label><input id="labelWidth" type="number" min="10" max="100" value="${b.width}" ${hasPermission("settings.manage") ? "" : "disabled"}></div><div class="field"><label>Label Height (mm)</label><input id="labelHeight" type="number" min="10" max="100" value="${b.height}" ${hasPermission("settings.manage") ? "" : "disabled"}></div><div class="field"><label>Orientation</label><select id="labelOrientation" ${hasPermission("settings.manage") ? "" : "disabled"}><option ${b.orientation === "Portrait" ? "selected" : ""}>Portrait</option><option ${b.orientation === "Landscape" ? "selected" : ""}>Landscape</option></select></div><div class="field"><label>Print Gap (mm)</label><input id="labelGap" type="number" min="0" max="20" value="${b.gap}" ${hasPermission("settings.manage") ? "" : "disabled"}></div><div class="field"><label>Quantity</label><input id="labelQty" type="number" min="1" max="500" value="${b.quantity}" ${hasPermission("settings.manage") ? "" : "disabled"}></div><div class="field"><label>Include on label</label><div class="actions"><label><input type="checkbox" id="labelShop" ${f.shop ? "checked" : ""} ${hasPermission("settings.manage") ? "" : "disabled"}> Shop Name</label><label><input type="checkbox" id="labelName" ${f.name ? "checked" : ""} ${hasPermission("settings.manage") ? "" : "disabled"}> Product Name</label><label><input type="checkbox" id="labelBarcode" ${f.barcode ? "checked" : ""} ${hasPermission("settings.manage") ? "" : "disabled"}> Barcode</label><label><input type="checkbox" id="labelPrice" ${f.price ? "checked" : ""} ${hasPermission("settings.manage") ? "" : "disabled"}> Price</label><label><input type="checkbox" id="labelExpiry" ${f.expiry ? "checked" : ""} ${hasPermission("settings.manage") ? "" : "disabled"}> Expiry Date</label></div></div></div><div class="actions" style="padding:0 17px 17px"><button class="btn primary" data-action="save-barcode-settings" ${hasPermission("settings.manage") ? "" : "disabled"}>Save Barcode Settings</button></div></section><section class="panel" style="margin-top:16px"><div class="panel-head"><h3>Product Selection</h3></div><div class="field"><label>Search by product name, SKU, barcode or ID</label><input id="labelSearch" placeholder="Search product..."></div><div class="field"><label>Selected Product</label><select id="labelProduct">${products.map((p) => `<option value="${p.id}">${escapeHTML(p.name)} · ${escapeHTML(p.sku || p.id)}</option>`).join("")}</select></div></section><section class="panel" style="margin-top:16px"><div class="panel-head"><h3>Live Print Preview</h3></div><div class="barcode-preview-panel"><div class="label-sample" id="labelPreview"><em class="label-shop"></em><strong>${escapeHTML(products[0]?.name || "Product")}</strong><svg id="liveBarcode"></svg><small>${escapeHTML(products[0]?.sku || products[0]?.id || "")}</small><b>${money(products[0]?.price || 0)}</b><small class="label-expiry"></small></div></div><p class="barcode-note">Preview updates when product, size, quantity or label options change.</p></section>`;
  }
  function savePOSBarcodeSettings() {
    if (!hasPermission("settings.manage")) return toast("Barcode settings permission denied");
    const payload = {
      width: Number($("#labelWidth").value),
      height: Number($("#labelHeight").value),
      orientation: $("#labelOrientation").value,
      gap: Number($("#labelGap").value),
      quantity: Number($("#labelQty").value),
      fields: {
        shop: $("#labelShop").checked,
        name: $("#labelName").checked,
        barcode: $("#labelBarcode").checked,
        price: $("#labelPrice").checked,
        expiry: $("#labelExpiry").checked,
      },
    };
    window.POSApi.saveBarcodeSettings(payload)
      .then((r) => {
        barcodeSettings = r.data;
        toast("Barcode settings saved in MySQL.");
      })
      .catch((e) => toast(`Barcode settings save failed: ${e.message}`));
  }
  function applyVisibleColumns() {
    const toggles = $$("[data-col-toggle]");
    if (!toggles.length) return;
    const box = $("#dataTable table");
    if (!box) return;
    let saved;
    try {
      saved = JSON.parse(localStorage.getItem("pos-visible-columns-v3") || "null");
    } catch {}
    const count = box.tHead?.rows?.[0]?.cells?.length || 8;
    const shown = Array.isArray(saved)
      ? saved.filter((i) => Number.isInteger(i) && i >= 0 && i < count)
      : Array.from({ length: count }, (_, i) => i);
    box.querySelectorAll("tr").forEach((tr) =>
      [...tr.children].forEach((cell, i) => {
        cell.hidden = !shown.includes(i);
        cell.style.display = shown.includes(i) ? "" : "none";
      }),
    );
    toggles.forEach((c) => (c.checked = shown.includes(Number(c.dataset.colToggle))));
  }
  function mountWorkspaceParallax() {
    const root = $("#pageRoot");
    if (!root) return;
    root.querySelectorAll(".page-parallax-layer").forEach((n) => n.remove());
    if (
      settings.animationsEnabled === false ||
      settings.scrollEffectsEnabled === false ||
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    )
      return;
    [
      ["0.075", "one"],
      ["-0.045", "two"],
      ["0.025", "three"],
    ].forEach(([speed, kind]) => {
      const el = document.createElement("div");
      el.className = `page-parallax-layer ${kind}`;
      el.dataset.parallax = speed;
      el.setAttribute("aria-hidden", "true");
      root.appendChild(el);
    });
    if (window.__posWorkspaceParallaxUpdate) window.__posWorkspaceParallaxUpdate();
  }
  if (!window.__posWorkspaceParallaxBound) {
    window.__posWorkspaceParallaxBound = true;
    let ticking = false;
    const update = () => {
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
    window.__posWorkspaceParallaxUpdate = update;
    window.addEventListener("scroll", update, { passive: true });
    window.addEventListener("resize", update, { passive: true });
  }
  function render() {
    const profileName = document.querySelector(".profile strong"),
      profileRole = document.querySelector(".profile small"),
      profileAvatar = document.querySelector(".profile .avatar");
    if (profileName) profileName.textContent = currentUser.name || "User";
    if (profileRole) profileRole.textContent = (currentUser.roles || []).join(", ") || "User";
    if (profileAvatar) {
      if (currentUser.profile_image)
        profileAvatar.innerHTML = `<img src="${escapeHTML(currentUser.profile_image)}" alt="Profile" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;
      else
        profileAvatar.textContent = (currentUser.name || "U")
          .split(/\s+/)
          .map((x) => x[0])
          .join("")
          .slice(0, 2)
          .toUpperCase();
    }
    let favicon = document.querySelector("link[rel~=icon]");
    if (!favicon) {
      favicon = document.createElement("link");
      favicon.rel = "icon";
      document.head.appendChild(favicon);
    }
    favicon.href = settings.favicon_url || "assets/icons/package.svg";
    let pages = {
      Dashboard: dash,
      Sales: salesPage,
      Orders: ordersPage,
      Products: productsPage,
      Customers: customersPage,
      Suppliers: suppliersPage,
      Inventory: inventoryPage,
      Reports: reportsPage,
      "Barcode Labels": barcodePage,
      Employees: employeesPage,
    };
    const pageRoot = $("#pageRoot"),
      shouldTransition = window.__posPageNavigation === true;
    window.__posPageNavigation = false;
    pageRoot.classList.remove("page-cube-enter");
    pageRoot.innerHTML = (pages[page] || dash)();
    mountWorkspaceParallax();
    if (shouldTransition && settings.animationsEnabled !== false && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      void pageRoot.offsetWidth;
      pageRoot.classList.add("page-cube-enter");
    }
    $$(".nav-link[data-page]").forEach((a) => {
      a.classList.toggle("active", a.dataset.page === page);
      a.style.display = canAccessPage(a.dataset.page) ? "" : "none";
    });
    $("#storeNameSide").textContent = settings.store;
    const brandName = document.querySelector(".brand-name");
    if (brandName)
      brandName.innerHTML = `${escapeHTML(settings.brandName || "POS Master")}<small>${escapeHTML(settings.brandSubtitle || "Retail management")}</small>`;
    const brandLogo = document.querySelector(".brand-logo");
    if (brandLogo)
      brandLogo.innerHTML = settings.logo_upload_url
        ? `<img src="${escapeHTML(settings.logo_upload_url)}" alt="Brand" style="width:100%;height:100%;object-fit:contain">`
        : "P";
    document.documentElement.style.setProperty("--primary", settings.accent);
    document.body.classList.toggle("dark", settings.theme === "dark");
    $("#appFooter").textContent = settings.footer || "POS Master";
    applyVisibleColumns();
    if (page === "Barcode Labels") updateBarcodePreview();
    if (page === "Sales") {
      setTimeout(() => $("#productSearch")?.focus(), 0);
      const updatePayment = () => {
        let sub = cart.reduce((a, x) => a + x.price * x.qty, 0),
          lineDiscount = cart.reduce((a, x) => a + (x.price * x.qty * Number(x.discountRate || 0)) / 100, 0),
          tax = cart.reduce(
            (a, x) => a + ((x.price * x.qty - (x.price * x.qty * Number(x.discountRate || 0)) / 100) * Number(x.taxRate || 0)) / 100,
            0,
          ),
          disc = Number($("#saleDiscount")?.value || 0),
          total = Math.max(0, sub - lineDiscount - disc + tax),
          bkash = String($("#saleMethod")?.value || "").toLowerCase() === "bkash";
        if ($("#saleReceived")) {
          if (bkash) $("#saleReceived").value = total.toFixed(2);
          $("#saleReceived").disabled = bkash;
        }
        let paid = Number($("#saleReceived")?.value || 0);
        $("#saleTotal").textContent = money(total);
        $("#saleChange").textContent = money(Math.max(0, paid - total));
        $("#saleDue").textContent = money(Math.max(0, total - paid));
        let checkoutButton = document.querySelector("[data-action=checkout]");
        if (checkoutButton) checkoutButton.textContent = `Complete Sale · ${money(total)}`;
      };
      $("#saleDiscount")?.addEventListener("input", updatePayment);
      $("#saleReceived")?.addEventListener("input", updatePayment);
      $("#saleMethod")?.addEventListener("change", updatePayment);
      updatePayment();
    }
  }
  function goto(p) {
    if (!canAccessPage(p)) return toast("You do not have permission to open this workspace.");
    window.__posPageNavigation = true;
    page = p;
    filter = "";
    render();
    $("#sidebar").classList.remove("open");
    $("#sidebarOverlay").classList.remove("show");
  }
  function openModal(title, fields, submit) {
    $("#modalRoot").innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="entryForm"><div class="modal-head"><h3>${title}</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><div class="form-grid">${fields.map((f) => `<div class="field ${f.full ? "full" : ""}"><label>${f.label}</label><input name="${f.name}" type="${f.type || "text"}" placeholder="${f.placeholder || ""}" value="${f.value ?? ""}" ${f.required ? "required" : ""} ${f.min !== undefined ? `min="${f.min}"` : ""}></div>`).join("")}<div class="field full"><button class="btn primary" style="width:100%">Save Record</button></div></div></form></div>`;
    $("#entryForm").onsubmit = (e) => {
      e.preventDefault();
      submit(Object.fromEntries(new FormData(e.target)));
      $("#modalRoot").innerHTML = "";
      persist();
      render();
      toast("Record saved successfully");
    };
  }
  function addProduct() {
    openModal(
      "Add New Product",
      [
        { label: "Product Name", name: "name", required: true },
        { label: "SKU / Barcode", name: "sku" },
        { label: "Category", name: "category", required: true },
        { label: "Selling Price", name: "price", type: "number", min: 0, required: true },
        { label: "Opening Stock", name: "stock", type: "number", min: 0, required: true },
        { label: "Minimum Stock Alert", name: "minStock", type: "number", min: 0, required: true },
        { label: "Maximum Stock Capacity", name: "maxStock", type: "number", min: 1, required: true },
        { label: "Expiry Date (optional)", name: "expiryDate", type: "date" },
      ],
      (v) =>
        products.push({
          id: Date.now(),
          name: v.name,
          sku: v.sku,
          category: v.category,
          price: +v.price,
          stock: +v.stock,
          minStock: +v.minStock,
          maxStock: Math.max(+v.maxStock, +v.minStock + 1),
          expiryDate: v.expiryDate || "",
        }),
    );
  }
  function editProduct(id) {
    let p = products.find((x) => x.id === Number(id));
    if (!p) return;
    openModal(
      "Edit Product",
      [
        { label: "Product Name", name: "name", required: true, value: p.name },
        { label: "SKU / Barcode", name: "sku", value: p.sku },
        { label: "Category", name: "category", required: true, value: p.category },
        { label: "Selling Price", name: "price", type: "number", min: 0, required: true, value: p.price },
        { label: "Current Stock", name: "stock", type: "number", min: 0, required: true, value: p.stock },
        { label: "Minimum Stock Alert", name: "minStock", type: "number", min: 0, required: true, value: p.minStock },
        { label: "Maximum Stock Capacity", name: "maxStock", type: "number", min: 1, required: true, value: p.maxStock },
        { label: "Expiry Date (optional)", name: "expiryDate", type: "date", value: p.expiryDate || "" },
      ],
      (v) =>
        Object.assign(p, {
          ...v,
          price: +v.price,
          stock: +v.stock,
          minStock: +v.minStock,
          maxStock: Math.max(+v.maxStock, +v.minStock + 1),
        }),
    );
  }
  function exportReportCSV() {
    let rows = [
      ["Invoice", "Date", "Customer", "Items", "Payment Method", "Total", "Paid", "Return", "Due"],
      ...orders.map((o) => [
        o.id,
        o.date,
        o.customer || "Walk-in",
        o.items.reduce((a, x) => a + x.qty, 0),
        o.method,
        o.total,
        o.received || 0,
        o.change || 0,
        o.due || 0,
      ]),
    ];
    let csv = rows.map((r) => r.map((v) => '"' + String(v ?? "").replace(/"/g, '""') + '"').join(",")).join("\r\n"),
      blob = new Blob([csv], { type: "text/csv;charset=utf-8" }),
      url = URL.createObjectURL(blob),
      a = document.createElement("a");
    a.href = url;
    a.download = "pos-sales-report.csv";
    a.click();
    URL.revokeObjectURL(url);
    toast("Sales report exported");
  }
  async function checkout() {
    if (!cart.length) return;
    const subtotal = cart.reduce((a, x) => a + x.price * x.qty, 0),
      productDiscount = cart.reduce((a, x) => a + (x.price * x.qty * Number(x.discountRate || 0)) / 100, 0),
      discount = Number($("#saleDiscount")?.value || 0),
      received = Number($("#saleReceived")?.value || 0);
    if (discount < 0 || discount > subtotal - productDiscount) return toast("Discount must be between zero and subtotal");
    if (received < 0) return toast("Received amount cannot be negative");
    const button = document.querySelector("[data-action=checkout]");
    if (button) {
      button.disabled = true;
      button.textContent = "Processing…";
    }
    try {
      const paymentMethod = $("#saleMethod")?.value || "Cash";
      const pendingKey =
        checkout.pendingKey ||
        (checkout.pendingKey = crypto.randomUUID ? crypto.randomUUID() : "sale-" + Date.now() + "-" + Math.random().toString(16).slice(2));
      const payload = {
        idempotency_key: pendingKey,
        customer_id: $("#saleCustomer")?.value ? Number($("#saleCustomer").value) : null,
        items: cart.map((x) => ({ product_id: Number(x.id), quantity: Number(x.qty) })),
        discount_total: discount,
        payments: paymentMethod.toLowerCase() === "bkash" ? [] : received > 0 ? [{ method: paymentMethod, amount: received }] : [],
      };
      const result = await window.POSApi.createSale(payload);
      const saved = result.data;
      if (!saved?.id) throw new Error("The server did not confirm the sale.");
      if (paymentMethod.toLowerCase() === "bkash") {
        const payment = await window.POSApi.initiateBkash({ sale_id: saved.id, idempotency_key: pendingKey + "-bkash" });
        if (!payment.data?.redirect_url)
          throw new Error("Sale saved, but bKash checkout URL was not returned. Open Orders and retry payment.");
        cart = [];
        checkout.pendingKey = null;
        window.location.assign(payment.data.redirect_url);
        return;
      }
      const fresh = await window.POSApi.loadCollections();
      products.splice(0, products.length, ...fresh.products);
      customers.splice(0, customers.length, ...fresh.customers);
      orders.splice(0, orders.length, ...fresh.sales);
      const completed = orders.find((o) => Number(o.id) === Number(saved.id)) || window.POSApi.mapSale(saved);
      checkout.pendingKey = null;
      cart = [];
      filter = "";
      goto("Sales");
      const customerField = $("#saleCustomer");
      if (customerField) customerField.value = "";
      const discountField = $("#saleDiscount");
      if (discountField) discountField.value = "0";
      const receivedField = $("#saleReceived");
      if (receivedField) receivedField.value = "0";
      toast("Sale saved successfully. Ready for the next customer.");
      setTimeout(() => $("#productSearch")?.focus(), 80);
      if (window.POSInvoice) POSInvoice.show(orderToInvoice(completed));
    } catch (error) {
      toast(error.message || "Sale could not be saved. Please retry.");
    } finally {
      if (button) {
        button.disabled = false;
        button.textContent = "Complete Sale";
      }
    }
  }
  function updateBarcodePreview() {
    let p = products.find((x) => x.id === Number($("#labelProduct")?.value)) || products[0];
    if (!p) return;
    let node = $("#labelPreview");
    if (!node) return;
    let shopNode = node.querySelector(".label-shop");
    if (!shopNode) {
      shopNode = document.createElement("em");
      shopNode.className = "label-shop";
      node.prepend(shopNode);
    }
    shopNode.textContent = $("#labelShop")?.checked === false ? "" : settings.store || "My Store";
    shopNode.style.display = $("#labelShop")?.checked === false ? "none" : "block";
    let expNode = node.querySelector(".label-expiry");
    if (!expNode) {
      expNode = document.createElement("small");
      expNode.className = "label-expiry";
      node.append(expNode);
    }
    expNode.textContent = $("#labelExpiry")?.checked && p.expiryDate ? "Exp: " + p.expiryDate : "";
    expNode.style.display = expNode.textContent ? "block" : "none";
    node.querySelector("strong").textContent = $("#labelName")?.checked === false ? "" : p.name;
    node.querySelector("small").textContent = p.sku || p.id;
    node.querySelector("b").textContent = $("#labelPrice")?.checked === false ? "" : money(p.price);
    let w = Math.max(10, Number($("#labelWidth")?.value || 36)),
      h = Math.max(10, Number($("#labelHeight")?.value || 17));
    if ($("#labelOrientation")?.value === "Landscape") [w, h] = [h, w];
    node.style.width = w + "mm";
    node.style.height = h + "mm";
    let note = document.querySelector(".barcode-note");
    if (note) note.textContent = `${Number($("#labelQty")?.value || 1)} labels · ${w} × ${h} mm · Code 128 preview`;
    let svg = node.querySelector("svg");
    svg.style.display = $("#labelBarcode")?.checked === false ? "none" : "block";
    if (window.JsBarcode && svg.style.display !== "none") {
      try {
        JsBarcode(svg, String(p.barcode || p.sku || p.id), {
          format: "CODE128",
          displayValue: false,
          margin: 0,
          height: 42,
          width: 1.5,
          lineColor: "#111",
          background: "#fff",
        });
      } catch (e) {
        svg.innerHTML = "";
      }
    }
  }
  function printLabels() {
    let p = products.find((x) => x.id === Number($("#labelProduct")?.value));
    if (!p) return toast("Add a product first");
    let qty = Math.min(500, Math.max(1, Number($("#labelQty")?.value || 1))),
      w = Math.max(10, Number($("#labelWidth")?.value || 36)),
      h = Math.max(10, Number($("#labelHeight")?.value || 17)),
      gap = Math.max(0, Number($("#labelGap")?.value || 0)),
      name = $("#labelName")?.checked,
      price = $("#labelPrice")?.checked,
      barcode = $("#labelBarcode")?.checked,
      shop = $("#labelShop")?.checked,
      expiry = $("#labelExpiry")?.checked;
    if ($("#labelOrientation")?.value === "Landscape") [w, h] = [h, w];
    let win = window.open("", "_blank");
    if (!win) return toast("Allow pop-ups to print labels");
    let labels = Array.from(
      { length: qty },
      () =>
        `<div class="label">${shop ? `<div class="name">${settings.store || "My Store"}</div>` : ""}${name ? `<div class="name">${p.name}</div>` : ""}${expiry && p.expiryDate ? `<div class="code">Exp: ${p.expiryDate}</div>` : ""}${
          barcode
            ? `<svg class="code128" data-code="${String(p.barcode || p.sku || p.id)
                .replace(/&/g, "&amp;")
                .replace(/"/g, "&quot;")}"></svg><div class="code">${p.barcode || p.sku || p.id}</div>`
            : ""
        }${price ? `<div class="price">${money(p.price)}</div>` : ""}</div>`,
    ).join("");
    win.document.write(
      `<html><head><title>Product Labels</title><script src="${new URL('assets/vendor/JsBarcode.all.min.js', document.baseURI).href}"></script><style>@page{margin:5mm}body{font:10px Arial;margin:0}.sheet{display:grid;grid-template-columns:repeat(auto-fill,${w}mm);gap:${gap}mm}.label{width:${w}mm;height:${h}mm;border:1px dashed #bbb;display:flex;flex-direction:column;align-items:center;justify-content:center;overflow:hidden;box-sizing:border-box;page-break-inside:avoid}.name{font-weight:bold;font-size:9px;text-align:center}.price{font-weight:bold;font-size:11px;margin:2px}.code128{height:7mm;width:85%}.code{font-size:8px;letter-spacing:1px}</style></head><body><div class="sheet">${labels}</div><script>window.onload=function(){document.querySelectorAll('.code128').forEach(s=>JsBarcode(s,s.dataset.code,{format:'CODE128',displayValue:false,margin:0,height:30,width:1}));setTimeout(()=>window.print(),200)};<\/script></body></html>`,
    );
    win.document.close();
  }
  document.addEventListener("click", (e) => {
    let nav = e.target.closest("[data-page]");
    if (nav) {
      goto(nav.dataset.page);
      return;
    }
    let add = e.target.closest("[data-add]");
    if (add) {
      let p = products.find((x) => x.id === Number(add.dataset.add)),
        c = cart.find((x) => x.id === p.id);
      if (c) {
        if (c.qty >= p.stock) return toast("Not enough stock");
        c.qty++;
      } else cart.push({ ...p, qty: 1 });
      render();
      return;
    }
    let qty = e.target.closest("[data-qty]");
    if (qty) {
      let id = Number(qty.dataset.qty),
        item = cart.find((x) => x.id === id),
        p = products.find((x) => x.id === id),
        delta = Number(qty.dataset.delta);
      if (delta > 0 && item.qty >= p.stock) return toast("Not enough stock");
      item.qty += delta;
      if (item.qty < 1) cart = cart.filter((x) => x.id !== id);
      render();
      return;
    }
    let inv = e.target.closest("[data-invoice]");
    if (inv) {
      let o = orders.find((x) => String(x.id) === inv.dataset.invoice);
      if (o && window.POSInvoice) POSInvoice.show(orderToInvoice(o));
      return;
    }
    let ep = e.target.closest("[data-edit-product]");
    if (ep) {
      editProduct(ep.dataset.editProduct);
      return;
    }
    let sp = e.target.closest("[data-stock-pick]");
    if (sp) {
      let p = products.find((x) => x.id === Number(sp.dataset.stockPick));
      $("#stockProductId").value = p.id;
      $("#stockProductSearch").value = `${p.name} · ${p.sku}`;
      $("#stockProductResults").innerHTML = `<span class="badge">Selected: ${p.name}</span>`;
      return;
    }
    let del = e.target.closest("[data-delete]");
    if (del) {
      let [type, id] = del.dataset.delete.split(":"),
        arr = { product: products, customer: customers, supplier: suppliers, employee: employees }[type];
      toast("Record deletion is available from the Admin workspace only.");
      return;
    }
    let color = e.target.closest("[data-color]");
    if (color) {
      toast("Global appearance is controlled from Admin Settings.");
      return;
    }
    let act = e.target.closest("[data-action]")?.dataset.action;
    if (!act) return;
    switch (act) {
      case "goto-sales":
        goto("Sales");
        break;
      case "goto-orders":
        goto("Orders");
        break;
      case "add-product":
      case "add-customer":
      case "add-supplier":
      case "add-employee":
        toast("Record management is available from the Admin workspace only.");
        break;
      case "adjust-stock":
        $("#modalRoot").innerHTML =
          `<div class="modal-backdrop"><form class="modal" id="stockForm"><div class="modal-head"><h3>Stock Adjustment</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><div class="field"><label>Search product by name, SKU, barcode or ID</label><input id="stockProductSearch" autocomplete="off" placeholder="Type to find a product..." required></div><div id="stockProductResults" class="search-results"></div><input type="hidden" id="stockProductId"><div class="field"><label>New Stock Quantity</label><input name="stock" type="number" min="0" required></div><button class="btn primary" style="width:100%;margin-top:12px">Save Stock</button></form></div>`;
        $("#stockProductSearch").addEventListener("input", (e) => {
          let q = e.target.value.toLowerCase(),
            found = products.filter((p) => (p.name + " " + p.sku + " " + p.id).toLowerCase().includes(q)).slice(0, 12);
          $("#stockProductResults").innerHTML =
            found
              .map(
                (p) =>
                  `<button type="button" class="btn stock-result" data-stock-pick="${p.id}">${p.name} · ${p.sku} · Stock ${p.stock}</button>`,
              )
              .join("") || "<small>No matching products</small>";
        });
        $("#stockForm").onsubmit = (e) => {
          e.preventDefault();
          toast("Stock adjustments must be completed from the Admin workspace using the server-side inventory API.");
        };
        break;
      case "checkout":
        if (!hasPermission("sales.create")) return toast("Sales permission denied");
        try {
          checkout();
        } catch (err) {
          toast(err.message);
        }
        break;
      case "clear-cart":
        cart = [];
        render();
        break;
      case "print-labels":
        printLabels();
        break;
      case "export":
        exportReportCSV();
        break;
      case "close-modal":
        $("#modalRoot").innerHTML = "";
        break;
    }
  });
  document.addEventListener("keydown", (e) => {
    if (e.target.id === "productSearch" && ["Enter", "Tab"].includes(e.key)) {
      const code = e.target.value.trim();
      if (!code) return;
      const product = products.find((p) => String(p.barcode || "").trim() === code || String(p.sku || "").trim() === code);
      if (product) {
        e.preventDefault();
        if (product.stock < 1) return toast("This product is out of stock.");
        const existing = cart.find((x) => Number(x.id) === Number(product.id));
        if (existing) {
          if (existing.qty >= product.stock) return toast("Not enough stock");
          existing.qty++;
        } else cart.push({ ...product, qty: 1 });
        filter = "";
        render();
        $("#productSearch")?.focus();
      } else if (e.key === "Enter") {
        e.preventDefault();
        toast("Barcode not found. Check the scanned code.");
        e.target.select();
      }
    }
  });
  document.addEventListener("input", (e) => {
    if (e.target.id === "productSearch") {
      filter = e.target.value;
      let pos = window.scrollY;
      render();
      let el = $("#productSearch");
      if (el) {
        el.focus();
        el.setSelectionRange(filter.length, filter.length);
      }
      window.scrollTo(0, pos);
    }
    if (e.target.id === "tableSearch") {
      let q = e.target.value.toLowerCase();
      if (page === "Products")
        $("#dataTable").innerHTML = productTable(
          sortProducts(products.filter((p) => (p.name + p.sku + p.category).toLowerCase().includes(q))),
        );
      if (page === "Customers")
        $("#dataTable").innerHTML = customerTable(customers.filter((c) => (c.name + c.phone + c.email).toLowerCase().includes(q)));
      if (page === "Orders")
        $("#dataTable").innerHTML = ordersTable(orders.filter((o) => (o.id + o.customer + o.date).toLowerCase().includes(q)));
      if (page === "Inventory")
        $("#dataTable").innerHTML = stockOverviewTable(
          sortProducts(products.filter((p) => (p.name + p.sku + p.id + p.category).toLowerCase().includes(q))),
        );
      applyVisibleColumns();
    }
  });
  $("#menuButton").addEventListener("click", () => {
    if (window.matchMedia("(max-width:760px)").matches) {
      $("#sidebar").classList.toggle("open");
      $("#sidebarOverlay").classList.toggle("show");
    } else {
      document.body.classList.toggle("sidebar-collapsed");
      localStorage.setItem("pos-sidebar-collapsed", document.body.classList.contains("sidebar-collapsed") ? "1" : "0");
    }
  });
  if (localStorage.getItem("pos-sidebar-collapsed") === "1") document.body.classList.add("sidebar-collapsed");
  $("#sidebarOverlay").addEventListener("click", () => {
    $("#sidebar").classList.remove("open");
    $("#sidebarOverlay").classList.remove("show");
  });
  $("#notificationButton").addEventListener("click", showNotifications);
  $$(".nav-link").forEach((a) => (a.title = a.textContent.trim()));
  document.querySelector(".profile")?.addEventListener("click", (e) => {
    e.stopPropagation();
    const old = document.querySelector(".profile-card");
    if (old) {
      old.remove();
      return;
    }
    const prof = {
      name: currentUser.name || "User",
      email: currentUser.email || "",
      phone: currentUser.phone || "",
      photo: currentUser.profile_image || "",
    };
    const card = document.createElement("section");
    card.className = "profile-card profile-card-portrait";
    const photo = prof.photo
      ? `<img class="profile-card-hero-image" src="${escapeHTML(prof.photo)}" alt="${escapeHTML(prof.name)}">`
      : `<div class="profile-card-hero-image profile-card-hero-placeholder">${escapeHTML(
          prof.name
            .split(/\s+/)
            .map((x) => x[0])
            .join("")
            .slice(0, 2)
            .toUpperCase(),
        )}</div>`;
    card.innerHTML = `<div class="profile-card-hero">${photo}<div class="profile-card-hero-shade"></div><div class="profile-card-name"><b>${escapeHTML(prof.name)}</b><small>USER PROFILE</small></div></div><div class="profile-card-info">${prof.phone ? `<div class="profile-card-info-row"><span class="profile-card-info-icon">☎</span><span>${escapeHTML(prof.phone)}</span></div>` : ""}${prof.email ? `<div class="profile-card-info-row"><span class="profile-card-info-icon">✉</span><span>${escapeHTML(prof.email)}</span></div>` : ""}<button type="button" class="profile-card-logout" data-profile-logout>Logout <span>↗</span></button></div>`;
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
      let q = e.target.value.toLowerCase();
      let target = [
        ["Products", products.some((p) => p.name.toLowerCase().includes(q))],
        ["Customers", customers.some((c) => c.name.toLowerCase().includes(q))],
        ["Orders", orders.some((o) => String(o.id).includes(q))],
      ].find((x) => x[1]);
      if (target) {
        goto(target[0]);
        setTimeout(() => {
          let s = $("#tableSearch");
          if (s) {
            s.value = e.target.value;
            s.dispatchEvent(new Event("input"));
          }
        }, 0);
      } else toast("No matching records found");
    }
  });
  $("#logoutButton")?.addEventListener("click", () => document.getElementById("logout-form")?.submit());
  const startPOS = async () => {
    try {
      await window.POS_API_READY;
      apiData = window.POS_API_DATA || {};
      products = apiData.products || [];
      customers = apiData.customers || [];
      suppliers = apiData.suppliers || [];
      paymentMethods = apiData.paymentMethods || [];
      if (hasPermission("users.manage")) {
        try {
          const staff = await window.POSApi.users();
          employees.splice(
            0,
            employees.length,
            ...(staff.data || []).map((u) => ({ ...u, role: u.role || u.roles?.map((r) => r.name).join(", ") || "Unassigned" })),
          );
        } catch (error) {
          console.warn("Employee directory could not be loaded:", error.message);
        }
      }
      barcodeSettings = {
        ...barcodeSettings,
        ...(apiData.barcodeSettings || {}),
        fields: { ...barcodeSettings.fields, ...(apiData.barcodeSettings?.fields || {}) },
      };
      orders = apiData.sales || [];
      settings = { store: "My Store", currency: "৳", accent: "#218a48", theme: "dark", footer: "POS Master", ...(apiData.settings || {}) };
      if (settings.logo_upload_url) settings.logo = settings.logo_upload_url;
      const appearanceRoot = document.documentElement;
      appearanceRoot.style.setProperty("--primary", settings.accent || "#218a48");
      appearanceRoot.style.setProperty(
        "--pos-product-tile-font-size",
        `${Math.max(10, Math.min(28, Number(settings.productTileFontSize) || 14))}px`,
      );
      if (settings.textColor) appearanceRoot.style.setProperty("--text", settings.textColor);
      if (settings.backgroundColor) appearanceRoot.style.setProperty("--bg", settings.backgroundColor);
      if (settings.panelColor) appearanceRoot.style.setProperty("--surface", settings.panelColor);
      document.body.classList.toggle("dark", settings.theme === "dark");
      document.body.classList.toggle("motion-disabled", settings.animationsEnabled === false);
      document.body.classList.toggle("scroll-effects-disabled", settings.scrollEffectsEnabled === false);
      $("#storeNameSide").textContent = settings.store;
      persist();
      render();
      const paymentResult = new URLSearchParams(location.search).get("payment");
      if (paymentResult) {
        const messages = {
          success: "bKash payment verified and recorded.",
          failed: "bKash payment failed. Invoice remains unpaid.",
          cancelled: "bKash payment was cancelled. Invoice remains unpaid.",
          pending: "Payment status is pending verification. Do not collect again until reconciled.",
          invalid: "Payment callback could not be verified.",
        };
        toast(messages[paymentResult] || "Payment status updated.");
        history.replaceState({}, "", location.pathname);
      }
      if (window.POS_API_LOAD_ERRORS?.length)
        toast("Some database collections could not be loaded. Check account permissions and Laravel logs.");
    } catch (error) {
      toast(`Database data could not be loaded: ${error.message}`);
      render();
    }
  };
  startPOS();
})();
