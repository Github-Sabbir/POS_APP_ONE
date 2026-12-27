<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Barcode Printing - {{ $product->name }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        if (localStorage.getItem('erp-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Figtree, sans-serif;
        }

        .panel {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, .04);
        }

        .dark .panel {
            background: #0f172a;
            border-color: #334155;
            box-shadow: none;
        }

        .field-label {
            display: block;
            margin-bottom: 7px;
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
        }

        .dark .field-label {
            color: #cbd5e1;
        }

        .form-control {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            outline: none;
            background: white;
            color: #0f172a;
            font-size: 13px;
        }

        .dark .form-control {
            background: #1e293b;
            border-color: #475569;
            color: white;
        }

        .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, .12);
        }

        .section-title {
            margin: 25px 0 14px;
            color: #64748b;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .dark .section-title {
            color: #94a3b8;
        }

        /* Preview Workspace */
        .preview-area {
            min-height: 480px;
            width: 100%;
            min-width: 0;
            padding: 25px;
            overflow-x: hidden;
            overflow-y: auto;
            background-color: #f8fafc;
            background-image: radial-gradient(#cbd5e1 .8px, transparent .8px);
            background-size: 17px 17px;
            border-radius: 0 0 16px 16px;
        }

        .dark .preview-area {
            background-color: #111827;
            background-image: radial-gradient(#475569 .8px, transparent .8px);
        }

        /* Stickers automatically move to next row */
        #stickerList {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            align-content: flex-start;
            justify-content: center;
            gap: 2mm;
            width: 100%;
            min-width: 0;
            max-width: 100%;
        }

        /* Physical Sticker */
        .sticker {
            width: 50mm;
            height: 30mm;
            flex: 0 0 auto;
            padding: 1mm;
            background: #fff !important;
            color: #000 !important;
            border: 1px dashed #cbd5e1;

            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;

            gap: 0;
            overflow: hidden;
            text-align: center;

            break-inside: avoid;
            page-break-inside: avoid;
        }

        /* Shop Name */
        .sticker-shop {
            width: 100%;
            flex: 0 0 auto;
            margin: 0;
            font-size: 8px;
            font-weight: 900;
            letter-spacing: .4px;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Product Name */
        .sticker-name {
            width: 100%;
            flex: 0 0 auto;
            margin: 0;
            font-size: 7px;
            font-weight: 700;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Price and SKU */
        .sticker-price,
        .sticker-sku {
            width: 100%;
            flex: 0 0 auto;
            margin: 0;
            font-size: 7px;
            font-weight: 700;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Keep barcode centered */
        .sticker-barcode {
            width: 100%;
            flex: 0 0 auto;
            min-width: 0;

            display: flex;
            justify-content: center;
            align-items: center;

            margin: 0 auto;
            overflow: hidden;
            text-align: center;
        }

        .sticker-barcode svg {
            display: block;
            width: 100% !important;
            max-width: 100% !important;
            height: 8mm !important;
            max-height: 8mm !important;
            margin: 0.3mm auto;
            overflow: visible;
        }

        .toggle-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .dark .toggle-row {
            border-color: #334155;
        }

        .toggle-row:last-child {
            border-bottom: 0;
        }

        .toggle-row input {
            width: 17px;
            height: 17px;
            accent-color: #2563eb;
        }

        @media(max-width: 640px) {
            .preview-area {
                padding: 12px 5px;
            }
        }

        @media print {
            @page {
                margin: 0;
            }

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
                background: white !important;
            }

            body * {
                visibility: hidden !important;
            }

            #printArea,
            #printArea * {
                visibility: visible !important;
            }

            #printArea {
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                width: 100% !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                background: white !important;
                background-image: none !important;
            }

            #stickerList {
                display: flex !important;
                flex-wrap: wrap !important;
                align-items: flex-start !important;
                align-content: flex-start !important;
                justify-content: center !important;
                gap: var(--sticker-gap, 2mm) !important;
                width: 100% !important;
                min-width: 0 !important;
                max-width: 100% !important;
                margin: 0 auto !important;
            }

            .sticker {
                border: none !important;
                margin: 0 !important;
                box-shadow: none !important;
                background: white !important;
                color: black !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .sticker-barcode,
            .sticker-barcode svg {
                visibility: visible !important;
                overflow: hidden !important;
            }
        }
    </style>
</head>

<body class="min-h-screen bg-slate-100 text-slate-800 dark:bg-slate-950 dark:text-slate-100">

    <div class="max-w-[1600px] mx-auto p-4 sm:p-6 lg:p-8">

        <!-- Header -->
        <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-7">

            <div class="flex items-center gap-3">

                <div
                    class="w-12 h-12 rounded-2xl bg-blue-600 text-white flex items-center justify-center shadow-lg shadow-blue-600/20">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M4 7V5a1 1 0 011-1h2m10 0h2a1 1 0 011 1v2m0 10v2a1 1 0 01-1 1h-2M7 20H5a1 1 0 01-1-1v-2M8 8v8m3-8v8m3-8v8m3-8v8" />
                    </svg>
                </div>

                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight">Barcode Printing</h1>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        Configure and print product stickers
                    </p>
                </div>

            </div>

            <div class="flex items-center gap-2">

                <a href="{{ route('products.index') }}"
                    class="px-4 h-11 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-700 text-sm font-bold hover:bg-slate-200 dark:hover:bg-slate-800 transition">
                    ← Products
                </a>

                <button onclick="printStickers()"
                    class="px-5 h-11 flex items-center gap-2 justify-center rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-lg shadow-blue-600/20 transition">

                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v7H6z" />
                    </svg>

                    Print Stickers
                </button>

            </div>

        </header>

        <!-- Main Layout -->
        <main class="grid grid-cols-1 lg:grid-cols-[340px_minmax(0,1fr)] gap-6 items-start">

            <!-- Settings Panel -->
            <section class="panel overflow-hidden">

                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700">
                    <h2 class="font-extrabold text-sm">Print Settings</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Customize your sticker layout
                    </p>
                </div>

                <div class="p-5">

                    <!-- Product Information -->
                    <div
                        class="p-4 rounded-xl border border-blue-200 dark:border-blue-900 bg-blue-50 dark:bg-blue-950/40">

                        <div
                            class="text-[10px] uppercase tracking-widest font-extrabold text-blue-600 dark:text-blue-400 mb-2">
                            Selected Product
                        </div>

                        <div class="font-extrabold text-base break-words mb-3">
                            {{ $product->name }}
                        </div>

                        <div class="flex justify-between text-xs mt-2 gap-3">
                            <span class="text-slate-500 dark:text-slate-400">SKU</span>
                            <strong>{{ $product->sku }}</strong>
                        </div>

                        <div class="flex justify-between text-xs mt-2 gap-3">
                            <span class="text-slate-500 dark:text-slate-400">Barcode</span>
                            <strong>{{ $product->barcode }}</strong>
                        </div>

                        <div class="flex justify-between text-xs mt-2 gap-3">
                            <span class="text-slate-500 dark:text-slate-400">Selling Price</span>
                            <strong>{{ number_format((float) $product->selling_price, 2) }}</strong>
                        </div>

                    </div>

                    <!-- Dimensions -->
                    <div class="section-title">Sticker Dimensions</div>

                    <div class="mb-4">
                        <label class="field-label" for="orientation">Orientation</label>

                        <select id="orientation" class="form-control">
                            <option value="landscape">Landscape</option>
                            <option value="portrait">Portrait</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3 mb-4">

                        <div>
                            <label class="field-label" for="stickerWidth">Width (mm)</label>
                            <input type="number" id="stickerWidth" class="form-control" value="50" min="10"
                                max="200" step="1">
                        </div>

                        <div>
                            <label class="field-label" for="stickerHeight">Height (mm)</label>
                            <input type="number" id="stickerHeight" class="form-control" value="30" min="10"
                                max="200" step="1">
                        </div>

                    </div>

                    <!-- Quantity -->
                    <div class="mb-4">
                        <label class="field-label" for="quantity">Sticker Quantity</label>

                        <input type="number" id="quantity" class="form-control" value="1" min="1"
                            max="500">
                    </div>

                    <!-- Gap -->
                    <div class="mb-4">
                        <label class="field-label" for="printGap">Gap Between Stickers (mm)</label>

                        <input type="number" id="printGap" class="form-control" value="2" min="0"
                            max="30" step="0.5">
                    </div>

                    <!-- Content -->
                    <div class="section-title">Sticker Content Order</div>

                    <label class="toggle-row">
                        <span>Shop Name</span>
                        <input type="checkbox" id="showShop" checked>
                    </label>

                    <label class="toggle-row">
                        <span>Product Name</span>
                        <input type="checkbox" id="showName" checked>
                    </label>

                    <label class="toggle-row">
                        <span>Selling Price</span>
                        <input type="checkbox" id="showPrice" checked>
                    </label>

                    <label class="toggle-row">
                        <span>SKU</span>
                        <input type="checkbox" id="showSku" checked>
                    </label>

                    <div
                        class="mt-5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">

                        <strong class="text-slate-700 dark:text-slate-200">Note:</strong>

                        Very small stickers may make barcodes difficult to scan. Always test one printed sticker with
                        your USB barcode scanner.

                    </div>

                </div>

            </section>

            <!-- Preview Panel -->
            <section class="panel overflow-hidden">

                <div
                    class="px-5 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3">

                    <div>
                        <h2 class="font-extrabold text-sm">Live Sticker Preview</h2>

                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Preview updates automatically
                        </p>
                    </div>

                    <span id="previewCount"
                        class="px-3 py-1.5 rounded-full bg-blue-50 dark:bg-blue-950 text-blue-600 dark:text-blue-400 text-xs font-extrabold">
                        1 Sticker
                    </span>

                </div>

                <div class="preview-area" id="printArea">

                    <div id="stickerList">

                        <!-- Sticker Template -->
                        <div class="sticker" id="stickerTemplate">

                            <!-- 1. Shop Name -->
                            <div class="sticker-shop" data-type="shop">
                                AROMART
                            </div>

                            <!-- 2. Product Name -->
                            <div class="sticker-name" data-type="name">
                                {{ $product->name }}
                            </div>

                            <!-- 3. Price -->
                            <div class="sticker-price" data-type="price">
                                Price: {{ number_format((float) $product->selling_price, 2) }}
                            </div>

                            <!-- 4. SKU -->
                            <div class="sticker-sku" data-type="sku">
                                {{ $product->sku }}
                            </div>

                            <!-- 5. Barcode -->
                            <div class="sticker-barcode">
                                {!! DNS1D::getBarcodeSVG($product->barcode, 'C128', 1, 45, 'black', false) !!}
                            </div>

                        </div>

                    </div>

                </div>

            </section>

        </main>

        <footer class="text-center text-xs text-slate-400 mt-7">
            ERP · Barcode Printing Workspace
        </footer>

    </div>

    <script>
        const stickerList = document.getElementById('stickerList');
        const stickerTemplate = document.getElementById('stickerTemplate');

        const quantityInput = document.getElementById('quantity');
        const widthInput = document.getElementById('stickerWidth');
        const heightInput = document.getElementById('stickerHeight');
        const gapInput = document.getElementById('printGap');
        const orientationInput = document.getElementById('orientation');

        const showShopInput = document.getElementById('showShop');
        const showNameInput = document.getElementById('showName');
        const showPriceInput = document.getElementById('showPrice');
        const showSkuInput = document.getElementById('showSku');

        // Sticker-এর Width ও Height Orientation অনুযায়ী ঠিক করে।
        function updateStickerSize(sticker) {

            let width = Math.max(10, Math.min(200, Number(widthInput.value) || 50));
            let height = Math.max(10, Math.min(200, Number(heightInput.value) || 30));

            if (orientationInput.value === 'portrait' && width > height) {
                [width, height] = [height, width];
            }

            if (orientationInput.value === 'landscape' && height > width) {
                [width, height] = [height, width];
            }

            sticker.style.width = width + 'mm';
            sticker.style.height = height + 'mm';
        }

        // Sticker-এর Content Show অথবা Hide করে।
        function updateStickerContent(sticker) {

            sticker.querySelector('[data-type="shop"]').style.display =
                showShopInput.checked ? 'block' : 'none';

            sticker.querySelector('[data-type="name"]').style.display =
                showNameInput.checked ? 'block' : 'none';

            sticker.querySelector('[data-type="price"]').style.display =
                showPriceInput.checked ? 'block' : 'none';

            sticker.querySelector('[data-type="sku"]').style.display =
                showSkuInput.checked ? 'block' : 'none';
        }

        // Preview এবং Print-এর Gap একই রাখে।
        function updateStickerGap() {

            const gap = Math.max(0, Math.min(30, Number(gapInput.value) || 0));

            stickerList.style.gap = gap + 'mm';
            stickerList.style.setProperty('--sticker-gap', gap + 'mm');
        }

        // Quantity অনুযায়ী Sticker তৈরি করে।
        function updatePreview() {

            const quantity = Math.max(1, Math.min(500, Number(quantityInput.value) || 1));

            stickerList.innerHTML = '';

            for (let i = 0; i < quantity; i++) {

                const sticker = stickerTemplate.cloneNode(true);

                sticker.removeAttribute('id');

                updateStickerSize(sticker);
                updateStickerContent(sticker);

                stickerList.appendChild(sticker);
            }

            updateStickerGap();

            document.getElementById('previewCount').textContent =
                quantity + (quantity === 1 ? ' Sticker' : ' Stickers');
        }

        // সব Input পরিবর্তন হলে Preview Update করে।
        function attachPreviewEvents() {

            [
                quantityInput,
                widthInput,
                heightInput,
                gapInput,
                orientationInput,
                showShopInput,
                showNameInput,
                showPriceInput,
                showSkuInput

            ].forEach(function(input) {

                input.addEventListener('input', updatePreview);
                input.addEventListener('change', updatePreview);

            });
        }

        // Print Dialog চালু করে।
        function printStickers() {

            updatePreview();

            window.print();
        }

        // Page Load হলে প্রথম Preview তৈরি করে।
        attachPreviewEvents();
        updatePreview();
    </script>

</body>

</html>
