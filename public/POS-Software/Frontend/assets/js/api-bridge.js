(() => {
  "use strict";
  /* Timezone-safe date helpers. The server stores Asia/Dhaka wall-clock time but Laravel sends ISO strings in UTC,
   so all "YYYY-MM-DD" keys and displayed dates must be built in the store timezone, never with toISOString(). */
  const tz = document.querySelector('meta[name="app-timezone"]')?.content || "Asia/Dhaka";
  const ymdFmt = new Intl.DateTimeFormat("en-CA", { timeZone: tz, year: "numeric", month: "2-digit", day: "2-digit" });
  const stampFmt = new Intl.DateTimeFormat("en-GB", {
    timeZone: tz,
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    hour12: true,
  });
  const wdayFmt = new Intl.DateTimeFormat("en", { timeZone: tz, weekday: "short" });
  const toDate = (v) => {
    if (!v) return null;
    if (v instanceof Date) return isNaN(v) ? null : v;
    const s = String(v);
    const d = new Date(/^\d{4}-\d{2}-\d{2}$/.test(s) ? s + "T12:00:00Z" : s);
    return isNaN(d) ? null : d;
  };
  window.POSDate = {
    tz,
    ymd(v) {
      const d = toDate(v);
      return d ? ymdFmt.format(d) : "";
    },
    today() {
      return ymdFmt.format(new Date());
    },
    daysAgo(n) {
      return ymdFmt.format(new Date(Date.now() - n * 86400000));
    },
    weekday(v) {
      const d = toDate(v);
      return d ? wdayFmt.format(d) : "";
    },
    format(v) {
      const d = toDate(v);
      return d ? stampFmt.format(d) : "";
    },
  };
})();
/* POS Master API bridge. Business records are fetched from Laravel/MySQL. */
(() => {
  "use strict";
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";
  const appRoot = (document.querySelector('meta[name="app-url"]')?.content || window.location.origin).replace(/\/+$/, "");
  const apiUrl = (path) => (/^https?:\/\//i.test(String(path)) ? String(path) : `${appRoot}/${String(path).replace(/^\/+/, "")}`);
  async function request(url, options = {}) {
    const response = await fetch(apiUrl(url), {
      credentials: "same-origin",
      headers: {
        Accept: "application/json",
        ...(options.body instanceof FormData ? {} : { "Content-Type": "application/json" }),
        "X-CSRF-TOKEN": csrf,
        ...(options.headers || {}),
      },
      ...options,
    });
    const body = await response.json().catch(() => ({ message: "The server returned an invalid response." }));
    if (!response.ok) {
      const errors = body.errors ? Object.values(body.errors).flat().join(" ") : body.message;
      throw new Error(errors || `Request failed (${response.status})`);
    }
    return body;
  }
  const list = async (url) => {
    const first = await request(url);
    if (Array.isArray(first.data)) return first.data;
    const pageData = first.data?.data;
    if (!Array.isArray(pageData)) return [];
    const rows = [...pageData],
      last = Math.min(Number(first.data.last_page || 1), 10000);
    for (let page = 2; page <= last; page++) {
      const separator = url.includes("?") ? "&" : "?";
      const next = await request(`${url}${separator}page=${page}`);
      rows.push(...(next.data?.data || []));
    }
    return rows;
  };
  const mapProduct = (p) => ({
    id: p.id,
    name: p.name,
    sku: p.sku || "",
    barcode: p.barcode || "",
    category: p.category?.name || "",
    category_id: p.category_id,
    brand_id: p.brand_id,
    unit_id: p.unit_id,
    price: Number(p.selling_price || 0),
    purchasePrice: Number(p.purchase_price || 0),
    wholesalePrice: Number(p.wholesale_price || 0),
    stock: Number(p.quantity || 0),
    minStock: Number(p.min_stock || 0),
    maxStock: Number(p.max_stock || 50),
    taxRate: Number(p.tax_rate || 0),
    discountRate: Number(p.discount_rate || 0),
    expiryDate: p.expiry_date || "",
    image: p.image_path || "",
  });
  const mapSale = (s) => ({
    id: s.id,
    invoice: s.invoice_number,
    date: POSDate.ymd(s.created_at),
    customer: s.customer?.name || "Walk-in",
    customer_id: s.customer_id,
    items: (s.items || []).map((i) => ({
      id: i.product_id,
      name: i.product_name,
      sku: i.sku || "",
      qty: Number(i.quantity),
      price: Number(i.unit_price),
    })),
    subtotal: Number(s.subtotal),
    discount: Number(s.discount_total),
    total: Number(s.grand_total),
    received: Number(s.paid_total),
    due: Math.max(0, Number(s.grand_total) - Number(s.paid_total)),
    method: (s.payments || []).map((p) => p.method_name).join(", ") || "Unpaid",
    payment_status: s.payment_status,
    status: s.payment_status === "paid" ? "Paid" : s.payment_status === "partial" ? "Partial" : "Due",
  });
  async function loadCollections() {
    const endpoints = [
      ["products", "/api/products?per_page=100"],
      ["customers", "/api/directories/customers?per_page=100"],
      ["suppliers", "/api/directories/suppliers?per_page=100"],
      ["sales", "/api/sales?per_page=100"],
      ["categories", "/api/directories/product_categories?per_page=100"],
      ["units", "/api/directories/units?per_page=100"],
      ["expenses", "/api/expenses?per_page=100"],
      ["purchases", "/api/purchases?per_page=100"],
      ["paymentMethods", "/api/payment-methods"],
    ];
    const results = await Promise.all(
      endpoints.map(async ([key, url]) => {
        try {
          return [key, await list(url), null];
        } catch (error) {
          return [key, [], error];
        }
      }),
    );
    const data = Object.fromEntries(results.map(([key, value]) => [key, value]));
    const errors = results.filter(([, , error]) => error).map(([key, , error]) => `${key}: ${error.message}`);
    const mappedProducts = data.products.map(mapProduct),
      mappedSales = data.sales.map(mapSale),
      mappedExpenses = data.expenses.map((e) => ({ ...e, date: e.expense_date })),
      mappedPurchases = data.purchases.map((p) => ({
        id: p.id,
        reference: p.reference_number,
        date: POSDate.ymd(p.created_at),
        supplier: p.supplier_name || "—",
        supplier_id: p.supplier_id,
        total: Number(p.grand_total || 0),
        paid: Number(p.paid_total || 0),
        due: Math.max(0, Number(p.grand_total || 0) - Number(p.paid_total || 0)),
        status: p.status,
      }));
    let settings = {},
      barcodeSettings = {};
    try {
      const sr = await request("/api/settings");
      for (const row of sr.data || []) {
        try {
          settings[row.setting_key] = JSON.parse(row.setting_value);
        } catch {
          settings[row.setting_key] = row.setting_value;
        }
      }
    } catch (error) {
      errors.push(`settings: ${error.message}`);
    }
    try {
      const br = await request("/api/barcode-settings");
      barcodeSettings = br.data || {};
    } catch (error) {
      errors.push(`barcodeSettings: ${error.message}`);
    }
    const mappedCustomers = data.customers.map((c) => ({
        ...c,
        due: Number(c.outstanding_due ?? c.opening_balance ?? 0),
        openingBalance: Number(c.opening_balance || 0),
        creditLimit: Number(c.credit_limit || 0),
      })),
      mappedCategories = data.categories.map((c) => ({ ...c, products: Number(c.products_count || 0) })),
      mappedUnits = data.units.map((u) => ({ ...u, short: u.short_name || "" })),
      mappedSuppliers = data.suppliers.map((s) => ({
        ...s,
        contact: s.contact_person || "",
        due: Number(s.outstanding_due ?? s.opening_balance ?? 0),
        openingBalance: Number(s.opening_balance || 0),
      }));
    const customerById = new Map(mappedCustomers.map((c) => [Number(c.id), c.name]));
    mappedSales.forEach((s) => {
      s.customer = customerById.get(Number(s.customer_id)) || s.customer;
    });
    window.POS_API_DATA = {
      products: mappedProducts,
      customers: mappedCustomers,
      suppliers: mappedSuppliers,
      sales: mappedSales,
      categories: mappedCategories,
      units: mappedUnits,
      expenses: mappedExpenses,
      purchases: mappedPurchases,
      settings,
      barcodeSettings,
      paymentMethods: data.paymentMethods,
      errors,
    };
    window.POS_API_LOAD_ERRORS = errors;
    return window.POS_API_DATA;
  }
  window.POSApi = {
    request,
    loadCollections,
    mapProduct,
    mapSale,
    createSale: (payload) => request("/api/sales", { method: "POST", body: JSON.stringify(payload) }),
    addSalePayment: (saleId, payload) => request(`/api/sales/${saleId}/payments`, { method: "POST", body: JSON.stringify(payload) }),
    createPurchase: (payload) => request("/api/purchases", { method: "POST", body: JSON.stringify(payload) }),
    addPurchasePayment: (id, payload) => request(`/api/purchases/${id}/payments`, { method: "POST", body: JSON.stringify(payload) }),
    reload: loadCollections,
    upsert: async (type, id, payload) => {
      const path =
        type === "product"
          ? "/api/products"
          : type === "expense"
            ? "/api/expenses"
            : `/api/directories/${{ customer: "customers", supplier: "suppliers", category: "product_categories", unit: "units" }[type]}`;
      const result = await request(id ? `${path}/${id}` : path, { method: id ? "PUT" : "POST", body: JSON.stringify(payload) });
      await loadCollections();
      return result;
    },
    remove: async (type, id) => {
      const path =
        type === "product"
          ? `/api/products/${id}`
          : type === "expense"
            ? `/api/expenses/${id}`
            : `/api/directories/${{ customer: "customers", supplier: "suppliers", category: "product_categories", unit: "units" }[type]}/${id}`;
      const result = await request(path, { method: "DELETE" });
      await loadCollections();
      return result;
    },
    adjustStock: async (payload) => {
      const result = await request("/api/stock-adjustments", { method: "POST", body: JSON.stringify(payload) });
      await loadCollections();
      return result;
    },
    dashboard: () => request("/api/dashboard"),
    analytics: (from, to, extra = {}) => {
      const q = new URLSearchParams({ from, to, ...extra });
      return request(`/api/reports/analytics?${q.toString()}`);
    },
    notifications: () => request("/api/notifications"),
    sendNotification: (payload) => request("/api/notifications", { method: "POST", body: JSON.stringify(payload) }),
    readNotification: (id) => request(`/api/notifications/${id}/read`, { method: "PATCH", body: JSON.stringify({}) }),
    deleteNotification: (id) => request(`/api/notifications/${id}`, { method: "DELETE" }),
    activityLogs: () => request("/api/activity-logs"),
    backupHistory: () => request("/api/backups/history"),
    downloadBackup: (id) => {
      window.location.assign(apiUrl(id ? `/api/backups/${id}/download` : "/api/backups/download"));
    },
    restoreBackup: async (file, database) => {
      const form = new FormData();
      form.append("backup", file);
      form.append("confirm_database", database);
      const response = await fetch(apiUrl("/api/backups/restore"), {
        method: "POST",
        credentials: "same-origin",
        headers: { Accept: "application/json", "X-CSRF-TOKEN": csrf },
        body: form,
      });
      const body = await response.json().catch(() => ({ message: "Invalid server response" }));
      if (!response.ok) throw new Error(body.message || "Restore failed");
      return body;
    },
    factoryReset: (payload = {}) => request("/api/factory-reset", { method: "POST", body: JSON.stringify(payload) }),
    profile: () => request("/api/profile"),
    updateProfile: (payload) => {
      if (payload instanceof FormData) {
        payload.append("_method", "PUT");
        return request("/api/profile", { method: "POST", body: payload });
      }
      return request("/api/profile", { method: "PUT", body: JSON.stringify(payload) });
    },
    users: () => request("/api/users"),
    saveUser: (id, payload) => {
      if (payload instanceof FormData) {
        if (id) payload.append("_method", "PUT");
        return request(id ? `/api/users/${id}` : "/api/users", { method: "POST", body: payload });
      }
      return request(id ? `/api/users/${id}` : "/api/users", { method: id ? "PUT" : "POST", body: JSON.stringify(payload) });
    },
    deactivateUser: (id) => request(`/api/users/${id}`, { method: "DELETE" }),
    saveUserPermissions: (id, permissions) =>
      request(`/api/users/${id}/permissions`, { method: "PUT", body: JSON.stringify({ permissions }) }),
    roles: () => request("/api/roles"),
    permissions: () => request("/api/permissions"),
    saveRole: (id, payload) =>
      request(id ? `/api/roles/${id}` : "/api/roles", { method: id ? "PUT" : "POST", body: JSON.stringify(payload) }),
    deleteRole: (id) => request(`/api/roles/${id}`, { method: "DELETE" }),
    syncRolePermissions: (id, permissions) =>
      request(`/api/roles/${id}/permissions`, { method: "PUT", body: JSON.stringify({ permissions }) }),
    managePaymentMethods: () => request("/api/payment-methods/manage"),
    savePaymentMethod: (id, payload) =>
      request(id ? `/api/payment-methods/${id}` : "/api/payment-methods", { method: id ? "PUT" : "POST", body: JSON.stringify(payload) }),
    deletePaymentMethod: (id) => request(`/api/payment-methods/${id}`, { method: "DELETE" }),
    barcodeSettings: () => request("/api/barcode-settings"),
    saveBarcodeSettings: (payload) => request("/api/barcode-settings", { method: "PUT", body: JSON.stringify(payload) }),
    uploadLogo: (file) => {
      const fd = new FormData();
      fd.append("logo_file", file);
      return request("/api/settings/logo", { method: "POST", body: fd });
    },
    uploadFavicon: (file) => {
      const fd = new FormData();
      fd.append("favicon", file);
      return request("/api/settings/favicon", { method: "POST", body: fd });
    },
    resetFavicon: () => request("/api/settings/favicon", { method: "DELETE" }),
    saveSettings: async (settings) => {
      const payload = {};
      for (const [k, v] of Object.entries(settings)) {
        if (["favicon_url", "logo_upload_url"].includes(k)) continue;
        payload[k] = typeof v === "string" ? v : JSON.stringify(v);
      }
      const result = await request("/api/settings", { method: "PUT", body: JSON.stringify({ settings: payload }) });
      await loadCollections();
      return result;
    },
    bkashConfig: () => request("/api/payments/bkash/config"),
    saveBkashConfig: (payload) => request("/api/payments/bkash/config", { method: "PUT", body: JSON.stringify(payload) }),
    testBkash: () => request("/api/payments/bkash/test", { method: "POST", body: JSON.stringify({}) }),
    initiateBkash: (payload) => request("/api/payments/bkash/initiate", { method: "POST", body: JSON.stringify(payload) }),
    bkashHistory: () => request("/api/payments/bkash/history"),
    reconcileBkash: (id) => request(`/api/payments/bkash/${id}/reconcile`, { method: "POST", body: JSON.stringify({}) }),
    hardwareDevices: () => request("/api/hardware/devices"),
    saveHardwareDevice: (id, payload) =>
      request(id ? `/api/hardware/devices/${id}` : "/api/hardware/devices", { method: id ? "PUT" : "POST", body: JSON.stringify(payload) }),
    deleteHardwareDevice: (id) => request(`/api/hardware/devices/${id}`, { method: "DELETE" }),
  };
  window.POS_API_READY = loadCollections().catch((error) => {
    console.error("POS data load failed:", error);
    window.POS_API_LOAD_ERROR = error;
    return null;
  });
})();
