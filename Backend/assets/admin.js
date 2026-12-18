(() => {
  'use strict';
  const $ = (s) => document.querySelector(s),
    $$ = (s) => [...document.querySelectorAll(s)];
  let globalSettings = (() => {
    try {
      return (
        JSON.parse(localStorage.getItem('pos-global-settings')) || {
          store: 'My Store',
          currency: '৳',
          accent: '#39ff14',
          theme: 'light',
          footer: 'POS Master · Admin Panel Demo · Local browser data only',
        }
      );
    } catch {
      return {
        store: 'My Store',
        currency: '৳',
        accent: '#39ff14',
        theme: 'light',
        footer: 'POS Master · Admin Panel Demo · Local browser data only',
      };
    }
  })();
  const money = (n) =>
    (globalSettings.currency || '৳') +
    Number(n || 0).toLocaleString('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const names = [
    'Premium Coffee',
    'Green Tea',
    'Mineral Water',
    'Chocolate Bar',
    'Notebook A5',
    'Ball Pen',
    'Orange Juice',
    'Black Tea',
    'Potato Chips',
    'Milk Powder',
    'USB Flash Drive 32GB',
    'Wireless Mouse',
    'Phone Charger',
    'A4 Paper Ream',
    'Marker Pen',
    'Biscuits Pack',
    'Energy Drink',
    'Instant Noodles',
    'Hand Sanitizer',
    'Tissue Box',
    'Coffee Mug',
    'Desk Organizer',
    'Stapler',
    'Pencil HB',
    'Eraser',
    'Ruler 30cm',
    'File Folder',
    'Sticky Notes',
    'Paper Clips',
    'Correction Pen',
    'Shampoo 200ml',
    'Bath Soap',
    'Toothpaste',
    'Toothbrush',
    'Laundry Detergent',
    'Dishwashing Liquid',
    'Cooking Oil 1L',
    'Sugar 1kg',
    'Rice 5kg',
    'Lentils 1kg',
    'Tomato Ketchup',
    'Mayonnaise',
    'Canned Corn',
    'Fruit Jam',
    'Oats Pack',
    'Breakfast Cereal',
    'Yogurt Cup',
    'Butter 200g',
    'Cheese Slice',
    'Brown Bread',
  ];
  const cats = [
    'Beverages',
    'Drinks',
    'Snacks',
    'Stationery',
    'Electronics',
    'Grocery',
    'Personal Care',
    'Household',
  ];
  const products = names.map((name, i) => ({
    id: i + 1,
    name,
    sku: `PRD-${String(i + 1).padStart(3, '0')}`,
    category: cats[i % 8],
    price: [
      280, 180, 25, 90, 120, 20, 85, 140, 35, 420, 650, 550, 320, 480, 45, 30, 65, 25, 110, 75, 180,
      95, 85, 12, 8, 25, 35, 40, 20, 30, 160, 35, 95, 45, 220, 90, 165, 130, 520, 145, 125, 180, 95,
      160, 210, 260, 45, 190, 230, 75,
    ][i],
    stock: [
      34, 22, 8, 4, 17, 3, 25, 16, 7, 12, 18, 9, 2, 28, 14, 0, 6, 21, 11, 5, 30, 13, 19, 42, 38, 24,
      9, 17, 31, 8, 14, 26, 7, 33, 4, 12, 20, 29, 15, 10, 5, 23, 18, 6, 27, 16, 8, 11, 3, 22,
    ][i],
  }));
  const customers = Array.from({ length: 50 }, (_, i) => ({
    id: i + 1,
    name:
      [
        'Rahim Ahmed',
        'Nusrat Jahan',
        'Karim Hossain',
        'Sumaiya Akter',
        'Tanvir Islam',
        'Mim Chowdhury',
        'Sabbir Rahman',
        'Jannat Khan',
        'Fahim Sarker',
        'Sadia Hasan',
      ][i % 10] + (i >= 10 ? ` ${Math.floor(i / 10) + 1}` : ''),
    phone: `01${String(700000000 + i).slice(-9)}`,
    email: `customer${i + 1}@example.com`,
    type: i % 5 === 0 ? 'Wholesale' : 'Regular',
    due: (i % 7) * 120,
  }));
  const suppliers = Array.from({ length: 50 }, (_, i) => ({
    id: i + 1,
    name:
      [
        'Apex Trading',
        'Fresh Foods Supply',
        'City Wholesale',
        'Metro Distributors',
        'Green Line Suppliers',
        'Prime Imports',
        'Daily Needs Ltd',
        'Eastern Traders',
        'Reliable Supply Co',
        'Universal Mart',
      ][i % 10] + (i >= 10 ? ` ${Math.floor(i / 10) + 1}` : ''),
    contact: `Contact ${i + 1}`,
    phone: `01${String(800000000 + i).slice(-9)}`,
    email: `supplier${i + 1}@example.com`,
    due: (i % 6) * 350,
  }));
  const employees = Array.from({ length: 50 }, (_, i) => ({
    id: i + 1,
    name:
      ['Admin User', 'Rafiq Hasan', 'Mitu Akter', 'Sohan Ahmed', 'Tania Islam'][i % 5] +
      (i >= 5 ? ` ${i + 1}` : ''),
    role: ['Administrator', 'Cashier', 'Sales Associate', 'Storekeeper', 'Supervisor'][i % 5],
    phone: `01${String(900000000 + i).slice(-9)}`,
    status: i % 9 === 0 ? 'Inactive' : 'Active',
  }));
  const categoryNames = [
    ...cats,
    'Mobile Accessories',
    'Computer Accessories',
    'Audio',
    'Lighting',
    'Cleaning Supplies',
    'Baby Care',
    'Pet Supplies',
    'Frozen Foods',
    'Dairy',
    'Bakery',
    'Meat & Fish',
    'Spices',
    'Canned Foods',
    'Baking',
    'Health & Wellness',
    'Cosmetics',
    'Skin Care',
    'Hair Care',
    'Footwear',
    'Apparel',
    'Bags',
    'Travel Goods',
    'Kitchenware',
    'Cookware',
    'Glassware',
    'Home Decor',
    'Tools',
    'Hardware',
    'Automotive',
    'Garden',
    'Outdoor',
    'Toys',
    'Games',
    'Books',
    'Art Supplies',
    'Craft Supplies',
    'Office Supplies',
    'Printing',
    'Packaging',
    'Safety Supplies',
    'Seasonal',
    'Gift Items',
    'Organic Foods',
    'Imported Goods',
    'Local Produce',
    'Personal Hygiene',
    'Laundry Care',
    'Home Storage',
    'Miscellaneous',
  ];
  const categories = categoryNames.map((name, i) => ({
    id: i + 1,
    name,
    products: products.filter((p) => p.category === name).length,
    description: `${name} catalogue`,
  }));
  const unitNames = [
    'Piece',
    'Box',
    'Pack',
    'Bottle',
    'Kilogram',
    'Gram',
    'Litre',
    'Dozen',
    'Ream',
    'Carton',
    'Millilitre',
    'Metre',
    'Centimetre',
    'Millimetre',
    'Pair',
    'Set',
    'Roll',
    'Sheet',
    'Bundle',
    'Bag',
    'Sack',
    'Can',
    'Jar',
    'Tube',
    'Cup',
    'Plate',
    'Packet',
    'Strip',
    'Bar',
    'Pouch',
    'Tin',
    'Drum',
    'Gallon',
    'Pound',
    'Ounce',
    'Foot',
    'Inch',
    'Square Metre',
    'Cubic Metre',
    'Tray',
    'Crate',
    'Case',
    'Pallet',
    'Serving',
    'Portion',
    'Unit',
    'Pair Set',
    'Bottle Case',
    'Roll Pack',
    'Bulk',
  ];
  const units = unitNames.map((name, i) => ({
    id: i + 1,
    name,
    short: [
      'pc',
      'box',
      'pk',
      'btl',
      'kg',
      'g',
      'L',
      'dz',
      'ream',
      'ctn',
      'ml',
      'm',
      'cm',
      'mm',
      'pair',
      'set',
      'roll',
      'sheet',
      'bdl',
      'bag',
      'sack',
      'can',
      'jar',
      'tube',
      'cup',
      'plate',
      'pkt',
      'strip',
      'bar',
      'pouch',
      'tin',
      'drum',
      'gal',
      'lb',
      'oz',
      'ft',
      'in',
      'm²',
      'm³',
      'tray',
      'crate',
      'case',
      'plt',
      'srv',
      'portion',
      'unit',
      'pair-set',
      'case-btl',
      'roll-pk',
      'bulk',
    ][i],
  }));
  const sales = Array.from({ length: 50 }, (_, i) => ({
    id: 10001 + i,
    date: new Date(Date.now() - i * 86400000).toISOString().slice(0, 10),
    customer: customers[i % 50].name,
    total: products[i % 50].price * ((i % 3) + 1),
    method: ['Cash', 'Card', 'Mobile Banking'][i % 3],
    status: i % 11 === 0 ? 'Due' : 'Paid',
  }));
  const purchases = Array.from({ length: 50 }, (_, i) => ({
    id: 5001 + i,
    date: new Date(Date.now() - i * 86400000).toISOString().slice(0, 10),
    supplier: suppliers[i % 50].name,
    total: products[(i + 4) % 50].price * ((i % 5) + 2),
    status: i % 8 === 0 ? 'Partial' : 'Received',
  }));
  const expenses = Array.from({ length: 50 }, (_, i) => ({
    id: 3001 + i,
    date: new Date(Date.now() - i * 86400000).toISOString().slice(0, 10),
    title: ['Shop Rent', 'Electricity Bill', 'Transport', 'Packaging', 'Internet Bill'][i % 5],
    category: ['Utilities', 'Rent', 'Logistics', 'Supplies'][i % 4],
    amount: 500 + ((i * 175) % 4500),
  }));
  const damaged = products
    .filter((p, i) => i % 9 === 0)
    .map((p, i) => ({
      id: i + 1,
      product: p.name,
      qty: i + 1,
      reason: ['Packaging damaged', 'Expired', 'Transit damage'][i % 3],
      date: new Date(Date.now() - i * 86400000).toISOString().slice(0, 10),
    }));
  const stockHistory = products
    .slice(0, 50)
    .map((p, i) => ({
      id: i + 1,
      date: new Date(Date.now() - i * 3600000).toLocaleString(),
      product: p.name,
      type: i % 2 ? 'Stock In' : 'Sale',
      qty: i % 2 ? 10 : -2,
      by: employees[i % 50].name,
    }));
  const roles = [
    { id: 1, name: 'Administrator', users: 2, description: 'Full system access' },
    { id: 2, name: 'Manager', users: 4, description: 'Manage store operations' },
    { id: 3, name: 'Cashier', users: 8, description: 'Sales and customer access' },
    { id: 4, name: 'Storekeeper', users: 3, description: 'Inventory and stock access' },
  ];
  let savedPerms = {};
  try {
    savedPerms = JSON.parse(localStorage.getItem('pos-admin-permissions') || '{}');
  } catch (e) {}
  let adminProfile = (() => {
    try {
      return (
        JSON.parse(localStorage.getItem('pos-admin-profile')) || {
          name: 'Admin User',
          email: 'admin@example.com',
          username: 'admin',
          role: 'Administrator',
          status: 'Active',
          photo: '',
        }
      );
    } catch {
      return {
        name: 'Admin User',
        email: 'admin@example.com',
        username: 'admin',
        role: 'Administrator',
        status: 'Active',
        photo: '',
      };
    }
  })();
  let activeRoleId = Number(localStorage.getItem('pos-admin-active-role') || 1);
  let page = 'Dashboard',
    search = '',
    activeModal = null,
    stockSort = 'name';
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
  };
  for (const [key, arr] of Object.entries(allCollections)) {
    try {
      const shared = ['products', 'customers', 'suppliers'].includes(key)
        ? localStorage.getItem('pos-' + key)
        : null;
      const saved = JSON.parse(shared || localStorage.getItem('pos-admin-' + key) || 'null');
      if (Array.isArray(saved)) arr.splice(0, arr.length, ...saved);
    } catch (e) {}
  }
  products.forEach((p) => {
    p.minStock = Number.isFinite(Number(p.minStock)) ? Number(p.minStock) : 5;
    p.maxStock = Math.max(p.minStock + 1, Number(p.maxStock) || 50);
  });
  for (const [k, a] of Object.entries({ products, customers, suppliers }))
    if (!localStorage.getItem('pos-' + k)) localStorage.setItem('pos-' + k, JSON.stringify(a));
  const persist = () => {
    for (const [key, arr] of Object.entries(allCollections)) {
      localStorage.setItem('pos-admin-' + key, JSON.stringify(arr));
      if (['products', 'customers', 'suppliers'].includes(key))
        localStorage.setItem('pos-' + key, JSON.stringify(arr));
    }
  };
  const permissionModule = {
    product: 'Products',
    customer: 'Customers',
    supplier: 'Suppliers',
    employee: 'Employees',
    category: 'Categories',
    unit: 'Units',
    role: 'Roles & Permissions',
    expense: 'Expenses',
    purchase: 'Purchases',
    sale: 'Sales',
    damaged: 'Damaged Products',
  };
  function canAccess(module, action = 'View') {
    let key = activeRoleId + '-' + module + '-' + action;
    if (savedPerms[key] !== undefined) return !!savedPerms[key];
    if (activeRoleId === 1) return true;
    let ri = Math.max(
        0,
        roles.findIndex((r) => r.id === activeRoleId),
      ),
      mi = [
        'Dashboard',
        'Products',
        'Categories',
        'Units',
        'Barcode',
        'In Stock',
        'Low Stock',
        'Out of Stock',
        'Stock History',
        'Stock In',
        'Stock Out',
        'Damaged Products',
        'Stock Adjustment',
        'Sales',
        'Purchases',
        'Customers',
        'Suppliers',
        'Payments',
        'Expenses',
        'Reports',
        'Employees',
        'Settings',
        'Activity Logs',
        'Notifications',
      ].indexOf(module);
    return action === 'View' && (mi + ri) % 5 !== 0;
  }
  const head = (title, sub, action = '') =>
    `<div class="page-head"><div><div class="eyebrow">POS MASTER / ADMINISTRATION</div><h1>${title}</h1><p>${sub}</p></div><div class="actions">${action}</div></div>`;
  const btn = (label, action, primary = false) =>
    `<button class="btn ${primary ? 'primary' : ''}" data-action="${action}">${label}</button>`;
  const panel = (title, body, tools = '') =>
    `<section class="panel"><div class="admin-toolbar"><h3>${title}</h3>${tools}</div>${body}</section>`;
  const stat = (label, value, ico, note) =>
    `<article class="stat-card"><div class="stat-top"><span>${label}</span><span class="stat-icon"><img src="../Frontend/assets/icons/${ico}.svg" alt=""></span></div><div class="stat-value">${value}</div><div class="stat-note">${note}</div></article>`;
  const pill = (v, kind = '') => `<span class="pill ${kind}">${v}</span>`;
  function table(headers, rows) {
    return `<div class="table-wrap"><table class="admin-table"><thead><tr>${headers.map((h) => `<th>${h}</th>`).join('')}</tr></thead><tbody>${rows || `<tr><td colspan="${headers.length}" class="empty-state">No matching records</td></tr>`}</tbody></table></div>`;
  }
  function actions(type, id) {
    let m = permissionModule[type] || type;
    return `<div class="admin-actions">${canAccess(m, 'Edit') ? `<button class="btn small" data-edit="${type}:${id}">Edit</button>` : ''}${canAccess(m, 'Delete') ? `<button class="btn small danger" data-delete="${type}:${id}">Delete</button>` : ''}</div>`;
  }
  function listPage(title, sub, data, cols, type, addLabel) {
    let rows = data
      .filter((x) => JSON.stringify(x).toLowerCase().includes(search.toLowerCase()))
      .map(
        (x) =>
          `<tr>${cols.map((c) => `<td>${c.render ? c.render(x) : (x[c.key] ?? '—')}</td>`).join('')}<td>${actions(type, x.id)}</td></tr>`,
      )
      .join('');
    return `${head(title, sub, canAccess(title, 'Add') ? btn(`＋ ${addLabel}`, 'add:' + type, true) : '')}${panel(`${title} (${data.length})`, table([...cols.map((c) => c.label), 'Actions'], rows), `<input class="field-search" id="tableSearch" placeholder="Search ${title.toLowerCase()}..." value="${search}">`)}`;
  }
  function dashboard() {
    let low = products.filter((p) => p.stock > 0 && p.stock <= p.minStock),
      out = products.filter((p) => p.stock === 0),
      revenue = sales.reduce((a, x) => a + x.total, 0);
    let recent = sales
      .slice(0, 5)
      .map(
        (x) =>
          `<tr><td>#${x.id}</td><td>${x.customer}</td><td>${x.date}</td><td>${money(x.total)}</td><td>${pill(x.status, x.status === 'Due' ? 'warn' : '')}</td></tr>`,
      )
      .join('');
    let restock = low
      .slice(0, 5)
      .map(
        (x) =>
          `<tr><td>${x.name}</td><td>${x.sku}</td><td>${pill(x.stock + ' left', 'warn')}</td></tr>`,
      )
      .join('');
    return `${head('Dashboard', 'Store performance and operational overview.', btn('Export Report', 'export', true))}<section class="admin-kpis">${stat('Total Sales', money(revenue), 'banknote', '50 demo transactions')}${stat('Total Products', products.length, 'package', 'Across all categories')}${stat('Total Customers', customers.length, 'users', 'Registered customers')}${stat('Low Stock Items', low.length, 'alert-triangle', 'Requires replenishment')}</section><div class="admin-grid"><section class="panel"><div class="admin-toolbar"><h3>Sales Performance</h3><span class="pill">Last 7 days</span></div><div class="mini-chart">${[48, 70, 55, 82, 64, 92, 76].map((v, i) => `<i style="height:${v}%" data-day="${['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][i]}"></i>`).join('')}</div></section><section class="panel"><div class="admin-toolbar"><h3>Inventory Status</h3><span class="pill">50 products</span></div><div class="metric-list" style="padding:5px 17px 12px"><div class="metric-row"><span>In Stock</span><b>${products.filter((p) => p.stock > 10).length}</b></div><div class="metric-row"><span>Low Stock</span><b>${low.length}</b></div><div class="metric-row"><span>Out of Stock</span><b>${out.length}</b></div></div></section></div><div class="admin-grid equal">${panel('Recent Sales', table(['Invoice', 'Customer', 'Date', 'Total', 'Status'], recent))}${panel('Restock Attention', table(['Product', 'SKU', 'Available'], restock))}</div>`;
  }
  function inventoryPage(kind) {
    let data =
      kind === 'In Stock'
        ? products.filter((p) => p.stock > p.minStock)
        : kind === 'Low Stock'
          ? products.filter((p) => p.stock > 0 && p.stock <= p.minStock)
          : kind === 'Out of Stock'
            ? products.filter((p) => p.stock <= 0)
            : products;
    let desc =
      kind === 'In Stock'
        ? 'Products above their individual minimum-stock thresholds.'
        : kind === 'Low Stock'
          ? 'Only products at or below their own minimum-stock threshold.'
          : 'Products with zero available quantity.';
    data = [...data].sort((a, b) =>
      stockSort === 'stock'
        ? a.stock - b.stock
        : stockSort === 'price'
          ? a.price - b.price
          : stockSort === 'status'
            ? (a.stock <= 0 ? 0 : a.stock <= a.minStock ? 1 : 2) -
              (b.stock <= 0 ? 0 : b.stock <= b.minStock ? 1 : 2)
            : a.name.localeCompare(b.name),
    );
    let rows = data
      .map((p) => {
        let pct = Math.min(100, Math.max(0, (p.stock / (p.maxStock || 50)) * 100)),
          status = p.stock <= 0 ? 'Out of Stock' : p.stock <= p.minStock ? 'Low Stock' : 'Normal';
        return `<tr><td><b>${p.name}</b><small class="muted-block">${p.sku}</small></td><td>${p.category}</td><td><div class="stock-bar"><span style="width:${pct}%"></span></div><small>${pct.toFixed(0)}% of ${p.maxStock}</small></td><td>${p.stock}</td><td>${p.minStock}</td><td>${p.maxStock}</td><td>${pill(status, status === 'Normal' ? '' : status === 'Low Stock' ? 'warn' : 'danger')}</td><td>${actions('product', p.id)} <button class="btn small" data-adjust="${p.id}">Adjust</button></td></tr>`;
      })
      .join('');
    return `${head(kind, desc, btn('＋ Stock Adjustment', 'adjust-stock', true))}${panel(`${kind} Products · ${data.length}`, table(['Product', 'Category', 'Stock Level', 'Quantity', 'Minimum', 'Maximum', 'Status', 'Actions'], rows), `<div class="actions"><input class="field-search" id="tableSearch" placeholder="Search product name, SKU or ID..." value="${search}"><select id="stockSort" class="select"><option value="name">Sort: Name</option><option value="stock">Sort: Stock</option><option value="price">Sort: Price</option><option value="status">Sort: Status</option></select><details class="columns-menu"><summary class="btn small">Visible Columns</summary><div class="columns-pop">${['Product', 'Category', 'Stock Level', 'Quantity', 'Minimum', 'Maximum', 'Status', 'Actions'].map((x, i) => `<label><input type="checkbox" data-admin-col="${i}" checked> ${x}</label>`).join('')}</div></details></div>`)}`;
  }
  function stockHistoryPage() {
    return `${head('Stock History', 'Audit trail of stock movements, sales deductions and receipts.')}${panel(
      `Recent Stock Movements (${stockHistory.length})`,
      table(
        ['Date', 'Product', 'Movement', 'Quantity', 'Updated By'],
        stockHistory
          .filter((x) => JSON.stringify(x).toLowerCase().includes(search.toLowerCase()))
          .map(
            (x) =>
              `<tr><td>${x.date}</td><td>${x.product}</td><td>${x.type}</td><td>${x.qty > 0 ? '+' : ''}${x.qty}</td><td>${x.by}</td></tr>`,
          )
          .join(''),
      ),
      `<input class="field-search" id="tableSearch" placeholder="Search history..." value="${search}">`,
    )}`;
  }
  function rolePage() {
    let modules = [
      'Dashboard',
      'Products',
      'Categories',
      'Units',
      'Barcode',
      'In Stock',
      'Low Stock',
      'Out of Stock',
      'Stock History',
      'Stock In',
      'Stock Out',
      'Damaged Products',
      'Stock Adjustment',
      'Sales',
      'Purchases',
      'Customers',
      'Suppliers',
      'Payments',
      'Expenses',
      'Reports',
      'Employees',
      'Settings',
      'Activity Logs',
      'Notifications',
    ];
    let ops = ['View', 'Add', 'Edit', 'Delete', 'Manage'];
    return `${head('Roles & Permissions', 'Control module access and individual actions for each staff role.', `<select id="activeDemoRole">${roles.map((r) => `<option value="${r.id}" ${r.id === activeRoleId ? 'selected' : ''}>Preview as ${r.name}</option>`).join('')}</select>${btn('＋ Add Role', 'add:role', true)}`)}${panel(
      'Role Directory',
      table(
        ['Role', 'Users', 'Description', 'Actions'],
        roles.map(
          (r) =>
            `<tr><td><b>${r.name}</b></td><td>${r.users}</td><td>${r.description}</td><td>${actions('role', r.id)}</td></tr>`,
        ),
      ),
    )}<section class="panel" style="margin-top:16px"><div class="admin-toolbar"><h3>Permission Matrix</h3><span class="form-hint">Set View / Add / Edit / Delete / Manage for each module</span></div><div class="table-wrap"><table class="permission-table"><thead><tr><th>Module / Action</th>${roles.map((r) => `<th>${r.name}</th>`).join('')}</tr></thead><tbody>${modules
      .flatMap((m) =>
        ops.map((op, i) => {
          let key = m + '-' + op;
          return `<tr><td>${m} · ${op}</td>${roles
            .map((r, j) => {
              let k = r.id + '-' + key,
                def = j === 0 || (op === 'View' && (i + j) % 5 !== 0);
              return `<td><input type="checkbox" data-permission="${k}" ${savedPerms[k] === undefined ? (def ? 'checked' : '') : savedPerms[k] ? 'checked' : ''} aria-label="${r.name} ${m} ${op}"></td>`;
            })
            .join('')}</tr>`;
        }),
      )
      .join(
        '',
      )}</tbody></table></div><div style="padding:14px 17px">${btn('Save Permissions', 'save-permissions', true)}</div></section>`;
  }
  function barcodePage() {
    let selected = products[0];
    return `${head('Barcode Management', 'Configure label dimensions, select products and preview scannable Code 128 labels.', btn('Print Barcodes', 'print-barcode', true))}<section class="panel"><div class="admin-toolbar"><h3>Label Configuration</h3><span class="pill">Code 128 · Live Preview</span></div><div style="padding:17px"><div class="admin-form-grid"><div class="field"><label>Sticker Width (mm)</label><input id="barcodeWidth" type="number" min="10" value="36"></div><div class="field"><label>Sticker Height (mm)</label><input id="barcodeHeight" type="number" min="10" value="17"></div><div class="field"><label>Orientation</label><select id="barcodeOrientation"><option>Portrait</option><option>Landscape</option></select></div><div class="field"><label>Horizontal / Vertical Gap (px)</label><input id="barcodeGap" type="number" min="0" value="8"></div><div class="field"><label>Label Quantity</label><input id="barcodeQty" type="number" min="1" max="500" value="12"></div><div class="field full"><label>Label Content</label><div class="actions">${['Product Name', 'Shop Name', 'Product ID', 'Barcode', 'Barcode Number', 'Price', 'Date'].map((x, i) => `<label><input type="checkbox" class="barcode-field" value="${x}" ${i < 5 ? 'checked' : ''}> ${x}</label>`).join('')}</div></div></div></div></section><section class="panel" style="margin-top:16px"><div class="admin-toolbar"><h3>Product Selection</h3></div><div style="padding:17px"><div class="field"><label>Search & Select Product</label><input id="barcodeSearch" placeholder="Search by product name, SKU, barcode or ID..."></div><div id="barcodeMatches" class="barcode-matches"></div></div></section><section class="panel" style="margin-top:16px"><div class="admin-toolbar"><h3>Live Print Preview</h3><span class="pill">Updates with selection</span></div><div class="barcode-preview" id="barcodePreview"><div class="label-sample"><b>${globalSettings.store || 'My Store'}</b><strong>${selected.name}</strong><svg id="adminLiveBarcode"></svg><small>${selected.sku}</small><b>${money(selected.price)}</b></div><div class="preview-note">Preview of the selected product label. Printing uses the same selected product and dimensions.</div></div></section>`;
  }
  function updateAdminBarcodePreview() {
    let p = products.find((x) => x.id === Number(window.selectedBarcodeId)) || products[0];
    if (!p) return;
    let box = $('#barcodePreview');
    if (!box) return;
    let sample = box.querySelector('.label-sample');
    if (!sample) return;
    sample.querySelector('b').textContent = globalSettings.store || 'My Store';
    sample.querySelector('strong').textContent = p.name;
    sample.querySelector('small').textContent = p.sku || p.id;
    let w = Math.max(10, Number($('#barcodeWidth')?.value || 36)),
      h = Math.max(10, Number($('#barcodeHeight')?.value || 17));
    if ($('#barcodeOrientation')?.value === 'Landscape') [w, h] = [h, w];
    sample.style.width = w + 'mm';
    sample.style.height = h + 'mm';
    let svg = sample.querySelector('svg');
    if (window.JsBarcode && svg) {
      try {
        JsBarcode(svg, String(p.sku || p.id), {
          format: 'CODE128',
          displayValue: false,
          margin: 0,
          height: 42,
          width: 1.5,
          lineColor: '#111',
          background: '#fff',
        });
      } catch (e) {
        svg.innerHTML = '';
      }
    }
    sample.querySelectorAll('b')[1] &&
      (sample.querySelectorAll('b')[1].textContent = money(p.price));
  }
  function settingsPage() {
    return `${head('Settings', 'Manage the store identity, currency, appearance and shared footer.')}<div class="admin-grid equal">${panel('Store Information', `<div style="padding:17px" class="admin-form-grid"><div class="field"><label>Store Name</label><input id="adminStoreName" value="${globalSettings.store || 'My Store'}"></div><div class="field"><label>Currency Symbol</label><select id="adminCurrency"><option ${globalSettings.currency === '৳' ? 'selected' : ''}>৳</option><option ${globalSettings.currency === '$' ? 'selected' : ''}>$</option><option ${globalSettings.currency === '€' ? 'selected' : ''}>€</option></select></div><div class="field full"><label>Accent Theme</label><div class="color-options"><button class="color-dot ${globalSettings.accent === '#39ff14' ? 'active' : ''}" style="background:#39ff14" data-global-color="#39ff14" title="Neon Green"></button><button class="color-dot ${globalSettings.accent === '#00ffb3' ? 'active' : ''}" style="background:#00ffb3" data-global-color="#00ffb3" title="Neon Mint"></button><button class="color-dot ${globalSettings.accent === '#635bdb' ? 'active' : ''}" style="background:#635bdb" data-global-color="#635bdb" title="Blue"></button><button class="color-dot ${globalSettings.accent === '#e63946' ? 'active' : ''}" style="background:#e63946" data-global-color="#e63946" title="Red"></button></div></div><div class="field full"><label>Footer Text</label><input id="adminFooter" value="${globalSettings.footer || ''}"></div><div class="field full"><button class="btn primary" data-action="save-settings">Save Store Settings</button></div></div>`)}${panel('Appearance', `<div style="padding:17px"><div class="settings-row"><div><b>Light / Dark Mode</b><small>Theme is shared with the Frontend workspace.</small></div><button class="btn" data-action="toggle-theme">${globalSettings.theme === 'dark' ? 'Switch to Light' : 'Switch to Dark'}</button></div></div>`)}${panel('Invoice & Receipt', `<div style="padding:17px" class="admin-form-grid"><label><input type="checkbox" checked> Show shop logo</label><label><input type="checkbox" checked> Show customer details</label><label><input type="checkbox" checked> Print payment method</label><label><input type="checkbox"> Show discount line</label><div class="field full"><label>Invoice Footer Note</label><textarea>Thank you for shopping with us.</textarea></div></div>`)}${panel('Backup & Security', `<div style="padding:17px"><p>Demo backup and reset controls are kept in the Backend workspace only.</p><div class="actions" style="margin-top:14px">${btn('Export Demo Data', 'export')}${btn('Reset Demo Data', 'reset-demo')}</div></div>`)}</div>`;
  }
  function reportsPage() {
    return `${head('Reports', 'Review business performance using sample reporting data.', `<select id="reportPeriod"><option>Last 7 days</option><option>This month</option><option>This year</option></select>${btn('Export CSV', 'export', true)}`)}<div class="admin-kpis">${stat('Gross Sales', money(sales.reduce((a, x) => a + x.total, 0)), 'banknote', '50 sample invoices')}${stat('Purchases', money(purchases.reduce((a, x) => a + x.total, 0)), 'shopping-bag', 'Supplier orders')}${stat('Expenses', money(expenses.reduce((a, x) => a + x.amount, 0)), 'receipt', 'Recorded expenses')}${stat('Customer Due', money(customers.reduce((a, x) => a + x.due, 0)), 'wallet', 'Outstanding balance')}</div><div class="admin-grid equal">${panel(
      'Daily Sales Report',
      table(
        ['Invoice', 'Date', 'Customer', 'Amount'],
        sales
          .slice(0, 10)
          .map(
            (x) =>
              `<tr><td>#${x.id}</td><td>${x.date}</td><td>${x.customer}</td><td>${money(x.total)}</td></tr>`,
          ),
      ),
    )}${panel(
      'Expense Summary',
      table(
        ['Expense', 'Category', 'Date', 'Amount'],
        expenses
          .slice(0, 10)
          .map(
            (x) =>
              `<tr><td>${x.title}</td><td>${x.category}</td><td>${x.date}</td><td>${money(x.amount)}</td></tr>`,
          ),
      ),
    )}</div>`;
  }
  function paymentPage() {
    let rows = sales
      .map(
        (x) =>
          `<tr><td>#${x.id}</td><td>${x.customer}</td><td>${x.method}</td><td>${money(x.total)}</td><td>${pill(x.status, x.status === 'Due' ? 'warn' : '')}</td><td>${btn('View', 'view:' + x.id)}</td></tr>`,
      )
      .join('');
    return `${head('Payment Management', 'Track cash, card, mobile banking, split and due payments.')}${panel('Payment History', table(['Reference', 'Customer', 'Method', 'Amount', 'Status', 'Action'], rows), `<input class="field-search" id="tableSearch" placeholder="Search payments..." value="${search}">`)}`;
  }
  function expensePage() {
    return listPage(
      'Expenses',
      'Track operating costs and expense categories.',
      expenses,
      [
        { key: 'id', label: 'ID' },
        { key: 'title', label: 'Expense' },
        { key: 'category', label: 'Category' },
        { key: 'date', label: 'Date' },
        { key: 'amount', label: 'Amount', render: (x) => money(x.amount) },
      ],
      'expense',
      'Add Expense',
    );
  }
  function notifications() {
    return `${head('Notification Center', 'Important inventory, payment and system updates.')}${panel(
      'Recent Notifications',
      `<div style="padding:8px 17px">${[
        ['Low stock alert', 'Mineral Water and Chocolate Bar are running low.', 'Today'],
        ['New sale recorded', 'Invoice #10001 has been completed.', 'Today'],
        ['Supplier payment due', 'A supplier balance needs review.', 'Yesterday'],
        ['Stock adjustment', 'A stock quantity was updated by admin.', 'Yesterday'],
      ]
        .map(
          (x) =>
            `<div class="notice-row"><span class="notice-dot"></span><div><b>${x[0]}</b><p>${x[1]}</p><small class="muted-block">${x[2]}</small></div></div>`,
        )
        .join('')}</div>`,
    )}`;
  }
  function activityLogs() {
    return `${head('Activity Logs', 'Review actions performed in the admin workspace.')}${panel(
      'Recent Activity',
      table(
        ['Time', 'User', 'Activity', 'Module', 'Result'],
        [
          ['09:42 AM', 'Admin User', 'Updated product stock', 'Inventory', 'Success'],
          ['09:18 AM', 'Rafiq Hasan', 'Created a sale', 'Sales', 'Success'],
          ['Yesterday', 'Mitu Akter', 'Added a customer', 'Customers', 'Success'],
          ['Yesterday', 'Admin User', 'Changed invoice settings', 'Settings', 'Success'],
          ['2 days ago', 'Sohan Ahmed', 'Received a purchase', 'Purchases', 'Success'],
        ]
          .map((x) => `<tr>${x.map((y) => `<td>${y}</td>`).join('')}</tr>`)
          .join(''),
      ),
    )}`;
  }
  const pages = {
    Dashboard: dashboard,
    Products: () =>
      listPage(
        'All Products',
        'Manage product details, pricing, categories and stock.',
        products,
        [
          { key: 'name', label: 'Product' },
          { key: 'sku', label: 'SKU' },
          { key: 'category', label: 'Category' },
          { key: 'price', label: 'Selling Price', render: (x) => money(x.price) },
          { key: 'stock', label: 'Stock' },
        ],
        'product',
        'Add Product',
      ),
    Categories: () =>
      listPage(
        'Categories',
        'Organize products into clear store categories.',
        categories,
        [
          { key: 'name', label: 'Category' },
          { key: 'products', label: 'Products' },
          { key: 'description', label: 'Description' },
        ],
        'category',
        'Add Category',
      ),
    Units: () =>
      listPage(
        'Units',
        'Manage measurement units used by products and purchases.',
        units,
        [
          { key: 'name', label: 'Unit Name' },
          { key: 'short', label: 'Short Code' },
        ],
        'unit',
        'Add Unit',
      ),
    Barcode: barcodePage,
    'In Stock': () => inventoryPage('In Stock'),
    'Low Stock': () => inventoryPage('Low Stock'),
    'Out of Stock': () => inventoryPage('Out of Stock'),
    'Stock History': stockHistoryPage,
    'Stock In': () =>
      `${head('Stock In', 'Record incoming quantities from suppliers and purchase receipts.', btn('＋ Receive Stock', 'adjust-stock', true))}${panel(
        'Recent Stock Receipts',
        table(
          ['Purchase Ref', 'Supplier', 'Date', 'Amount', 'Status'],
          purchases
            .slice(0, 20)
            .map(
              (x) =>
                `<tr><td>#${x.id}</td><td>${x.supplier}</td><td>${x.date}</td><td>${money(x.total)}</td><td>${pill('Received')}</td></tr>`,
            )
            .join(''),
        ),
      )} `,
    'Stock Out': () =>
      `${head('Stock Out', 'Review outgoing quantities from completed sales and manual issues.')}${panel(
        'Stock Out Records',
        table(
          ['Invoice', 'Customer', 'Date', 'Items', 'Total'],
          sales
            .slice(0, 20)
            .map(
              (x) =>
                `<tr><td>#${x.id}</td><td>${x.customer}</td><td>${x.date}</td><td>${(x.id % 4) + 1}</td><td>${money(x.total)}</td></tr>`,
            )
            .join(''),
        ),
      )} `,
    'Damaged Products': () =>
      listPage(
        'Damaged Products',
        'Track damaged, expired or unsellable inventory.',
        damaged,
        [
          { key: 'product', label: 'Product' },
          { key: 'qty', label: 'Quantity' },
          { key: 'reason', label: 'Reason' },
          { key: 'date', label: 'Date' },
        ],
        'damaged',
        'Record Damage',
      ),
    'Stock Adjustment': () =>
      `${head('Stock Adjustment', 'Increase or decrease product quantities with a reason.', btn('＋ New Adjustment', 'adjust-stock', true))}${panel(
        'Current Stock Levels',
        table(
          ['Product', 'SKU', 'Current Qty', 'Action'],
          products.map(
            (p) =>
              `<tr><td>${p.name}</td><td>${p.sku}</td><td>${p.stock}</td><td><button class="btn small" data-adjust="${p.id}">Adjust Quantity</button></td></tr>`,
          ),
        ),
      )}`,
    Sales: () =>
      listPage(
        'Sales',
        'Review completed invoices, payment methods and due amounts.',
        sales,
        [
          { key: 'id', label: 'Invoice', render: (x) => `#${x.id}` },
          { key: 'date', label: 'Date' },
          { key: 'customer', label: 'Customer' },
          { key: 'method', label: 'Payment' },
          { key: 'total', label: 'Total', render: (x) => money(x.total) },
          {
            key: 'status',
            label: 'Status',
            render: (x) => pill(x.status, x.status === 'Due' ? 'warn' : ''),
          },
        ],
        'sale',
        'New Sale',
      ),
    Purchases: () =>
      listPage(
        'Purchases',
        'Track supplier purchases and received stock.',
        purchases,
        [
          { key: 'id', label: 'Purchase', render: (x) => `#${x.id}` },
          { key: 'date', label: 'Date' },
          { key: 'supplier', label: 'Supplier' },
          { key: 'total', label: 'Total', render: (x) => money(x.total) },
          { key: 'status', label: 'Status' },
        ],
        'purchase',
        'New Purchase',
      ),
    Customers: () =>
      listPage(
        'Customers',
        'Manage customer profiles, contact details and outstanding dues.',
        customers,
        [
          { key: 'name', label: 'Customer' },
          { key: 'phone', label: 'Phone' },
          { key: 'email', label: 'Email' },
          { key: 'type', label: 'Type' },
          { key: 'due', label: 'Due', render: (x) => money(x.due) },
        ],
        'customer',
        'Add Customer',
      ),
    Suppliers: () =>
      listPage(
        'Suppliers',
        'Manage supplier contacts, balances and purchasing relationships.',
        suppliers,
        [
          { key: 'name', label: 'Supplier' },
          { key: 'contact', label: 'Contact Person' },
          { key: 'phone', label: 'Phone' },
          { key: 'email', label: 'Email' },
          { key: 'due', label: 'Due', render: (x) => money(x.due) },
        ],
        'supplier',
        'Add Supplier',
      ),
    Payments: paymentPage,
    Expenses: expensePage,
    Reports: reportsPage,
    Employees: () =>
      listPage(
        'Employees',
        'Manage staff accounts, job roles and employment status.',
        employees,
        [
          { key: 'name', label: 'Employee' },
          { key: 'role', label: 'Role' },
          { key: 'phone', label: 'Phone' },
          {
            key: 'status',
            label: 'Status',
            render: (x) => pill(x.status, x.status === 'Inactive' ? 'warn' : ''),
          },
        ],
        'employee',
        'Add Employee',
      ),
    'Roles & Permissions': rolePage,
    Settings: settingsPage,
    'Activity Logs': activityLogs,
    Notifications: notifications,
  };
  function applyAdminColumns() {
    if (!$$('[data-admin-col]').length) return;
    let t = $('#pageRoot .table-wrap table');
    if (!t) return;
    let saved;
    try {
      saved = JSON.parse(localStorage.getItem('pos-admin-visible-columns') || 'null');
    } catch {}
    let shown = Array.isArray(saved) ? saved : [0, 1, 2, 3, 4, 5, 6, 7];
    t.querySelectorAll('tr').forEach((tr) =>
      [...tr.children].forEach((c, i) => (c.style.display = shown.includes(i) ? '' : 'none')),
    );
    $$('[data-admin-col]').forEach((c) => (c.checked = shown.includes(Number(c.dataset.adminCol))));
  }
  function render() {
    let fn = pages[page] || dashboard;
    $('#pageRoot').innerHTML =
      page !== 'Roles & Permissions' && !canAccess(page, 'View')
        ? `${head('Access Restricted', 'Your active demo role does not have permission to view this module.')}${panel('Permission required', 'Ask an Administrator to grant View access in Roles & Permissions.')}`
        : fn();
    if (page === 'Barcode' && canAccess('Barcode', 'View')) updateAdminBarcodePreview();
    $('#currentTitle').textContent = page;
    applyAdminColumns();
    $$('.nav-link[data-page]').forEach((a) => {
      a.style.display =
        a.dataset.page === 'Roles & Permissions' || canAccess(a.dataset.page, 'View') ? '' : 'none';
      a.classList.toggle('active', a.dataset.page === page);
    });
    document.documentElement.style.setProperty('--primary', globalSettings.accent || '#39ff14');
    document.body.classList.toggle('dark', globalSettings.theme === 'dark');
    let sn = document.querySelector('.store-card strong');
    if (sn) sn.textContent = globalSettings.store || 'My Store';
    let ft = document.querySelector('.app-footer');
    if (ft)
      ft.textContent =
        globalSettings.footer || 'POS Master · Admin Panel Demo · Local browser data only';
    let tb = $('#themeButton');
    if (tb)
      tb.innerHTML = `<img src="../Frontend/assets/icons/${globalSettings.theme === 'dark' ? 'sun' : 'moon'}.svg" alt="">`;
    let pn = document.querySelector('.profile strong'),
      pr = document.querySelector('.profile small'),
      av = document.querySelector('.profile .avatar');
    if (pn) pn.textContent = adminProfile.name;
    if (pr) pr.textContent = adminProfile.role;
    if (av) {
      if (adminProfile.photo) {
        av.innerHTML = `<img src="${adminProfile.photo}" alt="Profile" style="width:100%;height:100%;object-fit:cover;border-radius:50%">`;
      } else
        av.textContent = (adminProfile.name || 'AD')
          .split(/\s+/)
          .map((x) => x[0])
          .join('')
          .slice(0, 2)
          .toUpperCase();
    }
  }
  function goto(p) {
    page = p;
    search = '';
    render();
    $('#sidebar').classList.remove('open');
    $('#sidebarOverlay').classList.remove('show');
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
  };
  function openForm(type, record) {
    let defs =
      {
        product: [
          ['name', 'Product Name'],
          ['sku', 'SKU / Barcode'],
          ['category', 'Category'],
          ['price', 'Selling Price', 'number'],
          ['stock', 'Opening Stock', 'number'],
          ['minStock', 'Minimum Stock Alert', 'number'],
          ['maxStock', 'Maximum Stock Capacity', 'number'],
        ],
        customer: [
          ['name', 'Customer Name'],
          ['phone', 'Phone'],
          ['email', 'Email', 'email'],
          ['type', 'Customer Type'],
          ['due', 'Opening Due', 'number'],
        ],
        supplier: [
          ['name', 'Supplier Name'],
          ['contact', 'Contact Person'],
          ['phone', 'Phone'],
          ['email', 'Email', 'email'],
          ['due', 'Opening Due', 'number'],
        ],
        employee: [
          ['name', 'Employee Name'],
          ['role', 'Role'],
          ['phone', 'Phone'],
          ['status', 'Status'],
        ],
        category: [
          ['name', 'Category Name'],
          ['description', 'Description'],
        ],
        unit: [
          ['name', 'Unit Name'],
          ['short', 'Short Code'],
        ],
        role: [
          ['name', 'Role Name'],
          ['users', 'Assigned Users', 'number'],
          ['description', 'Description'],
        ],
        expense: [
          ['title', 'Expense Title'],
          ['category', 'Category'],
          ['date', 'Date'],
          ['amount', 'Amount', 'number'],
        ],
        purchase: [
          ['supplier', 'Supplier'],
          ['date', 'Date'],
          ['total', 'Total', 'number'],
          ['status', 'Status'],
        ],
        sale: [
          ['customer', 'Customer'],
          ['date', 'Date'],
          ['total', 'Total', 'number'],
          ['method', 'Payment Method'],
          ['status', 'Status'],
        ],
      }[type] || [];
    let fields = defs
      .map(
        ([k, l, t]) =>
          `<div class="field"><label>${l}</label><input name="${k}" type="${t || 'text'}" value="${record?.[k] ?? ''}" ${['name', 'title'].includes(k) ? 'required' : ''}></div>`,
      )
      .join('');
    $('#modalRoot').innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="adminForm"><div class="modal-head"><h3>${record ? 'Edit' : 'Add'} ${type[0].toUpperCase() + type.slice(1)}</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><div class="admin-form-grid">${fields}<div class="full"><button class="btn primary" style="width:100%">Save ${type}</button></div></div></form></div>`;
    $('#adminForm').onsubmit = (e) => {
      e.preventDefault();
      let v = Object.fromEntries(new FormData(e.target));
      for (let k in v) {
        if (
          ['price', 'stock', 'minStock', 'maxStock', 'due', 'users', 'amount', 'total'].includes(k)
        )
          v[k] = Number(v[k] || 0);
      }
      if (type === 'product') {
        v.minStock = Number(v.minStock ?? 5);
        v.maxStock = Math.max(v.minStock + 1, Number(v.maxStock) || 50);
      }
      if (record) Object.assign(record, v);
      else {
        let arr = collections[type];
        arr.push({ id: Date.now(), ...v });
      }
      $('#modalRoot').innerHTML = '';
      persist();
      render();
      toast(`${type} ${record ? 'updated' : 'added'} successfully`);
    };
  }
  function adjustStock(id) {
    let chosen = products.find((x) => x.id === Number(id)) || null;
    $('#modalRoot').innerHTML =
      `<div class="modal-backdrop"><form class="modal" id="adjustForm"><div class="modal-head"><h3>Stock Adjustment</h3><button type="button" class="modal-close" data-action="close-modal">×</button></div><div class="field"><label>Find Product</label><input id="adjustSearch" placeholder="Search name, SKU, barcode or ID..." autocomplete="off" value="${chosen ? chosen.name : ''}"></div><div id="adjustResults" class="search-results">${chosen ? `<button type="button" class="btn stock-result" data-adjust-pick="${chosen.id}">${chosen.name} · ${chosen.sku}</button>` : '<small>Type at least one character to find a product.</small>'}</div><input type="hidden" name="productId" id="adjustProductId" value="${chosen?.id || ''}"><div class="field"><label>Adjustment Type</label><select name="type"><option value="add">Stock In (+)</option><option value="subtract">Stock Out (−)</option><option value="set">Set Exact Quantity</option></select></div><div class="field"><label>Quantity</label><input name="qty" type="number" min="0" required></div><div class="field"><label>Reason</label><input name="reason" placeholder="Purchase, damage, correction..." required></div><button class="btn primary" style="width:100%;margin-top:12px">Apply Adjustment</button></form></div>`;
    $('#adjustSearch').addEventListener('input', (e) => {
      let q = e.target.value.trim().toLowerCase(),
        found = q.length
          ? products
              .filter((p) => (p.name + ' ' + p.sku + ' ' + p.id).toLowerCase().includes(q))
              .slice(0, 10)
          : [];
      $('#adjustResults').innerHTML =
        found
          .map(
            (p) =>
              `<button type="button" class="btn stock-result" data-adjust-pick="${p.id}">${p.name} · ${p.sku} · Stock ${p.stock}</button>`,
          )
          .join('') || '<small>No matching products. Refine your search.</small>';
    });
    $('#adjustForm').onsubmit = (e) => {
      e.preventDefault();
      let f = new FormData(e.target),
        q = Number(f.get('qty')),
        t = f.get('type'),
        target = products.find((x) => x.id === Number(f.get('productId')));
      if (!target) return toast('Select a product from search results');
      let old = target.stock;
      target.stock = t === 'add' ? old + q : t === 'subtract' ? Math.max(0, old - q) : q;
      stockHistory.unshift({
        id: Date.now(),
        date: new Date().toLocaleString(),
        product: target.name,
        type: `Adjustment · ${f.get('reason')}`,
        qty: target.stock - old,
        by: 'Admin User',
      });
      $('#modalRoot').innerHTML = '';
      persist();
      render();
      toast('Stock updated successfully');
    };
  }
  function toast(msg) {
    $('#toastRoot').innerHTML = `<div class="toast">${msg}</div>`;
    setTimeout(() => ($('#toastRoot').innerHTML = ''), 2300);
  }
  document.addEventListener('click', (e) => {
    let nav = e.target.closest('[data-page]');
    if (nav) {
      if (nav.dataset.page !== 'Roles & Permissions' && !canAccess(nav.dataset.page, 'View'))
        return toast('Your active role cannot view this module');
      goto(nav.dataset.page);
      return;
    }
    let edit = e.target.closest('[data-edit]');
    if (edit) {
      let [t, id] = edit.dataset.edit.split(':'),
        mod = permissionModule[t] || t;
      if (!canAccess(mod, 'Edit')) return toast('Edit permission denied');
      let rec = collections[t]?.find((x) => x.id === Number(id));
      if (rec) openForm(t, rec);
      return;
    }
    let del = e.target.closest('[data-delete]');
    if (del) {
      let [t, id] = del.dataset.delete.split(':'),
        mod = permissionModule[t] || t;
      if (!canAccess(mod, 'Delete')) return toast('Delete permission denied');
      let arr = collections[t];
      if (arr && confirm('Delete this demo record?')) {
        let i = arr.findIndex((x) => x.id === Number(id));
        if (i >= 0) arr.splice(i, 1);
        persist();
        render();
        toast('Record deleted');
      }
      return;
    }
    let ap = e.target.closest('[data-adjust-pick]');
    if (ap) {
      let p = products.find((x) => x.id === Number(ap.dataset.adjustPick));
      $('#adjustProductId').value = p.id;
      $('#adjustSearch').value = `${p.name} · ${p.sku}`;
      $('#adjustResults').innerHTML = `<span class="pill">Selected: ${p.name}</span>`;
      return;
    }
    let gc = e.target.closest('[data-global-color]');
    if (gc) {
      globalSettings.accent = gc.dataset.globalColor;
      $$('[data-global-color]').forEach((x) => x.classList.toggle('active', x === gc));
      return;
    }
    let adj = e.target.closest('[data-adjust]');
    if (adj) {
      if (!canAccess('Stock Adjustment', 'Manage'))
        return toast('Stock management permission denied');
      adjustStock(adj.dataset.adjust);
      return;
    }
    let act = e.target.closest('[data-action]')?.dataset.action;
    if (!act) return;
    if (act.startsWith('add:')) {
      let t = act.split(':')[1],
        mod = permissionModule[t] || t;
      if (!canAccess(mod, 'Add')) return toast('Add permission denied');
      openForm(t);
      return;
    }
    if (act === 'adjust-stock') {
      if (!canAccess('Stock Adjustment', 'Manage'))
        return toast('Stock management permission denied');
      adjustStock(products[0].id);
      return;
    }
    if (act === 'close-modal') $('#modalRoot').innerHTML = '';
    if (act.startsWith('view:')) toast('Payment details are shown in this demo workspace.');
    if (act === 'checkout' && !canAccess('Sales', 'Add')) return toast('Sales permission denied');
    if (act === 'save-permissions') {
      if (activeRoleId !== 1) return toast('Only Administrator can manage permissions');
      savedPerms = {};
      $$('[data-permission]').forEach((x) => (savedPerms[x.dataset.permission] = x.checked));
      localStorage.setItem('pos-admin-permissions', JSON.stringify(savedPerms));
      toast('Role permissions saved in this demo');
    }
    if (act === 'save-settings') {
      if (!canAccess('Settings', 'Manage')) return toast('Settings permission denied');
      globalSettings.store = $('#adminStoreName').value.trim() || 'My Store';
      globalSettings.currency = $('#adminCurrency').value;
      globalSettings.footer = $('#adminFooter').value;
      localStorage.setItem('pos-global-settings', JSON.stringify(globalSettings));
      document.documentElement.style.setProperty('--primary', globalSettings.accent);
      render();
      toast('Store settings saved and shared with Frontend');
    }
    if (act === 'toggle-theme') {
      if (!canAccess('Settings', 'Manage')) return toast('Appearance permission denied');
      globalSettings.theme = globalSettings.theme === 'dark' ? 'light' : 'dark';
      localStorage.setItem('pos-global-settings', JSON.stringify(globalSettings));
      document.body.classList.toggle('dark', globalSettings.theme === 'dark');
      render();
    }
    if (act === 'export') {
      if (!canAccess('Reports', 'Manage') && activeRoleId !== 1)
        return toast('Report export permission denied');
      let blob = new Blob(
          [
            JSON.stringify(
              { products, customers, suppliers, employees, sales, purchases, expenses },
              null,
              2,
            ),
          ],
          { type: 'application/json' },
        ),
        a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = 'pos-admin-demo.json';
      a.click();
      URL.revokeObjectURL(a.href);
      toast('Demo report exported');
    }
    if (act === 'reset-demo' && activeRoleId !== 1)
      return toast('Only Administrator can reset demo data');
    if (act === 'reset-demo' && confirm('Reset admin demo data?')) {
      Object.keys(localStorage)
        .filter((k) => k.startsWith('pos-admin-'))
        .forEach((k) => localStorage.removeItem(k));
      location.reload();
    }
    if (act === 'print-barcode') {
      if (!canAccess('Barcode', 'Manage')) return toast('Barcode print permission denied');
      let qty = Math.max(1, Math.min(500, Number($('#barcodeQty').value || 1))),
        p = products.find((x) => x.id === window.selectedBarcodeId) || products[0],
        w = Number($('#barcodeWidth').value || 36),
        h = Number($('#barcodeHeight').value || 17),
        fields = $$('.barcode-field:checked').map((x) => x.value);
      if ($('#barcodeOrientation')?.value === 'Landscape') [w, h] = [h, w];
      let win = window.open('', '_blank');
      if (!win) return toast('Allow pop-ups to print');
      let label = Array.from(
        { length: qty },
        (_, i) =>
          `<div class="label">${fields.includes('Shop Name') ? `<b>${globalSettings.store || 'My Store'}</b>` : ''}${fields.includes('Product Name') ? `<strong>${p.name}</strong>` : ''}${
            fields.includes('Barcode')
              ? `<svg class="code128" data-code="${String(p.sku || p.id)
                  .replace(/&/g, '&amp;')
                  .replace(/"/g, '&quot;')}"></svg>`
              : ''
          }${fields.includes('Barcode Number') ? `<small>${p.sku || p.id}</small>` : ''}${fields.includes('Price') ? `<b>${money(p.price)}</b>` : ''}</div>`,
      ).join('');
      win.document.write(
        `<html><head><title>Barcode Labels</title><script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script><style>@page{margin:5mm}body{font:10px Arial}.sheet{display:grid;grid-template-columns:repeat(auto-fill,${w}mm);gap:${Number($('#barcodeGap')?.value || 2)}px}.label{width:${w}mm;height:${h}mm;border:1px dashed #bbb;display:flex;flex-direction:column;align-items:center;justify-content:center;overflow:hidden;box-sizing:border-box;page-break-inside:avoid}.code128{width:85%;height:9mm}strong{font-size:9px}small{font-size:8px}</style></head><body><div class="sheet">${label}</div><script>onload=()=>{document.querySelectorAll('.code128').forEach(s=>JsBarcode(s,s.dataset.code,{format:'CODE128',displayValue:false,margin:0,height:32,width:1}));setTimeout(()=>print(),200)};<\/script></body></html>`,
      );
      win.document.close();
    }
  });
  document.addEventListener('change', (e) => {
    if (e.target.id === 'stockSort') {
      stockSort = e.target.value;
      render();
    }
    if (e.target.id === 'activeDemoRole') {
      activeRoleId = Number(e.target.value);
      localStorage.setItem('pos-admin-active-role', String(activeRoleId));
      page = 'Dashboard';
      render();
      toast('Preview role changed');
    }
    if (e.target.matches('[data-admin-col]')) {
      let shown = $$('[data-admin-col]:checked').map((x) => Number(x.dataset.adminCol));
      localStorage.setItem('pos-admin-visible-columns', JSON.stringify(shown));
      applyAdminColumns();
    }
  });
  document.addEventListener('input', (e) => {
    if (e.target.id === 'tableSearch') {
      search = e.target.value;
      let y = scrollY;
      if (['In Stock', 'Low Stock', 'Out of Stock'].includes(page)) {
        let kind = page,
          data =
            kind === 'In Stock'
              ? products.filter((p) => p.stock > p.minStock)
              : kind === 'Low Stock'
                ? products.filter((p) => p.stock > 0 && p.stock <= p.minStock)
                : products.filter((p) => p.stock <= 0);
        let q = search.toLowerCase(),
          filtered = data.filter((p) =>
            (p.name + ' ' + p.sku + ' ' + p.id + ' ' + p.category).toLowerCase().includes(q),
          );
        $('#pageRoot').innerHTML = pages[page]();
        let tbl = $('#pageRoot .table-wrap tbody');
        if (tbl)
          tbl.innerHTML =
            filtered
              .map(
                (p) =>
                  `<tr><td><b>${p.name}</b><small class="muted-block">${p.sku}</small></td><td>${p.category}</td><td><div class="stock-bar"><span style="width:${Math.min(100, (p.stock / (p.maxStock || 50)) * 100)}%"></span></div></td><td>${p.stock}</td><td>${p.minStock}</td><td>${p.maxStock}</td><td>${pill(p.stock <= 0 ? 'Out of Stock' : p.stock <= p.minStock ? 'Low Stock' : 'Normal')}</td><td>${actions('product', p.id)} <button class="btn small" data-adjust="${p.id}">Adjust</button></td></tr>`,
              )
              .join('') || '<tr><td colspan="8">No matching products</td></tr>';
        applyAdminColumns();
      } else {
        render();
        let el = $('#tableSearch');
        if (el) {
          el.focus();
          el.setSelectionRange(search.length, search.length);
        }
      }
      scrollTo(0, y);
    }
    if (['barcodeWidth', 'barcodeHeight', 'barcodeOrientation', 'barcodeQty'].includes(e.target.id))
      updateAdminBarcodePreview();
    if (e.target.id === 'barcodeSearch') {
      let q = e.target.value.toLowerCase(),
        found = products
          .filter((p) => (p.name + p.sku + String(p.id)).toLowerCase().includes(q))
          .slice(0, 8);
      $('#barcodeMatches').innerHTML =
        found
          .map(
            (p) =>
              `<button class="btn" data-pick-barcode="${p.id}">${p.name} · ${p.sku} · ${money(p.price)}</button>`,
          )
          .join('') || '<small>No matching products</small>';
    }
  });
  document.addEventListener('click', (e) => {
    let p = e.target.closest('[data-pick-barcode]');
    if (p) {
      window.selectedBarcodeId = Number(p.dataset.pickBarcode);
      let x = products.find((y) => y.id === window.selectedBarcodeId);
      $('#barcodeMatches').innerHTML = `<span class="pill">Selected: ${x.name}</span>`;
      updateAdminBarcodePreview();
    }
  });
  $('#menuButton').addEventListener('click', () => {
    if (window.matchMedia('(max-width:760px)').matches) {
      $('#sidebar').classList.toggle('open');
      $('#sidebarOverlay').classList.toggle('show');
    } else {
      document.body.classList.toggle('sidebar-collapsed');
      localStorage.setItem(
        'pos-admin-sidebar-collapsed',
        document.body.classList.contains('sidebar-collapsed') ? '1' : '0',
      );
    }
  });
  if (localStorage.getItem('pos-admin-sidebar-collapsed') === '1')
    document.body.classList.add('sidebar-collapsed');
  $('#sidebarOverlay').addEventListener('click', () => {
    $('#sidebar').classList.remove('open');
    $('#sidebarOverlay').classList.remove('show');
  });
  $('#themeButton').addEventListener('click', () => {
    globalSettings.theme = globalSettings.theme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('pos-global-settings', JSON.stringify(globalSettings));
    render();
    $('#themeButton').innerHTML =
      `<img src="../Frontend/assets/icons/${globalSettings.theme === 'dark' ? 'sun' : 'moon'}.svg" alt="">`;
  });
  if (globalSettings.theme === 'dark') document.body.classList.add('dark');
  window.addEventListener('storage', (e) => {
    if (e.key === 'pos-global-settings' && e.newValue) {
      try {
        globalSettings = JSON.parse(e.newValue);
        render();
      } catch {}
    }
  });
  $('#notificationButton').addEventListener('click', () => goto('Notifications'));
  $$('.nav-link[data-page]').forEach((a) => (a.title = a.textContent.trim()));
  document.querySelector('.profile')?.addEventListener('click', (e) => {
    e.stopPropagation();
    let old = document.querySelector('.profile-card');
    if (old) {
      old.remove();
      return;
    }
    let card = document.createElement('div');
    card.className = 'profile-card';
    card.innerHTML = `<form id="profileAdminForm"><b>Manage Admin Profile</b><label>Name<input name="name" value="${adminProfile.name}" required></label><label>Email<input name="email" type="email" value="${adminProfile.email}"></label><label>Username<input name="username" value="${adminProfile.username}"></label><label>Role<input name="role" value="${adminProfile.role}"></label><label>Status<select name="status"><option ${adminProfile.status === 'Active' ? 'selected' : ''}>Active</option><option ${adminProfile.status === 'Inactive' ? 'selected' : ''}>Inactive</option></select></label><label>Photo URL<input name="photo" value="${adminProfile.photo || ''}" placeholder="Optional image URL"></label><button class="btn primary" type="submit">Save Profile</button></form>`;
    document.querySelector('.profile').appendChild(card);
    $('#profileAdminForm').onsubmit = (ev) => {
      ev.preventDefault();
      adminProfile = Object.fromEntries(new FormData(ev.target));
      localStorage.setItem('pos-admin-profile', JSON.stringify(adminProfile));
      card.remove();
      render();
      toast('Admin profile updated');
    };
  });
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.profile')) document.querySelector('.profile-card')?.remove();
  });
  $('#globalSearch').addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      let q = e.target.value.toLowerCase(),
        target = Object.keys(pages).find((p) => p.toLowerCase().includes(q));
      if (target) goto(target);
      else toast('No matching page found');
    }
  });
  render();
})();
