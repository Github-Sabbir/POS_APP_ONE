 @extends('layouts.erp')

@section('title', 'Edit Product')
@section('page-heading', 'Edit Product')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div>
        <a href="{{ route('products.index') }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400">
            <span>←</span> Back to Products
        </a>

        <h2 class="mt-3 text-xl font-bold text-slate-900 dark:text-white">Edit Product</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Update your product information.</p>
    </div>

    <form method="POST"
          action="{{ route('products.update', $product->id) }}"
          x-data="{
              purchasePrice: @js(old('purchase_price', $product->purchase_price)),
              sellingPrice: @js(old('selling_price', $product->selling_price)),
              animatedDifference: 0,
              animationFrame: null,

              get purchase() {
                  return this.purchasePrice === '' ? null : Number(this.purchasePrice);
              },

              get selling() {
                  return this.sellingPrice === '' ? null : Number(this.sellingPrice);
              },

              get ready() {
                  return this.purchase !== null &&
                      this.selling !== null &&
                      Number.isFinite(this.purchase) &&
                      Number.isFinite(this.selling) &&
                      this.purchase >= 0 && this.selling >= 0;
              },

              get difference() {
                  return this.ready ? this.selling - this.purchase : 0;
              },

              get isProfit() {
                  return this.difference > 0;
              },

              get isLoss() {
                  return this.difference < 0;
              },

              get isBreakEven() {
                  return this.ready && this.difference === 0;
              },

              get percentage() {
                  if (!this.ready || this.purchase <= 0) return null;
                  return Math.abs(this.difference) / this.purchase * 100;
              },

              get margin() {
                  if (!this.ready || this.selling <= 0) return null;
                  return this.difference / this.selling * 100;
              },

              get indicatorWidth() {
                  if (!this.ready) return 0;
                  if (this.isBreakEven) return 100;
                  if (this.purchase <= 0) return 100;
                  return Math.max(4, Math.min(this.percentage, 100));
              },

              formatMoney(value) {
                  return new Intl.NumberFormat('en-BD', {
                      minimumFractionDigits: 2,
                      maximumFractionDigits: 2
                  }).format(Math.abs(value));
              },

              formatPercentage(value) {
                  return value === null ? 'N/A' : Math.abs(value).toFixed(2) + '%';
              },

              animateAmount() {
                  const target = this.difference;
                  const start = this.animatedDifference;
                  const duration = 450;
                  const startTime = performance.now();

                  if (this.animationFrame) {
                      cancelAnimationFrame(this.animationFrame);
                  }

                  const animate = (now) => {
                      const progress = Math.min((now - startTime) / duration, 1);
                      const eased = 1 - Math.pow(1 - progress, 3);

                      this.animatedDifference = start + (target - start) * eased;

                      if (progress < 1) {
                          this.animationFrame = requestAnimationFrame(animate);
                      } else {
                          this.animatedDifference = target;
                          this.animationFrame = null;
                      }
                  };

                  this.animationFrame = requestAnimationFrame(animate);
              },

              init() {
                  this.$watch('purchasePrice', () => this.animateAmount());
                  this.$watch('sellingPrice', () => this.animateAmount());
                  this.animateAmount();
              }
          }"
          class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">

        @csrf
        @method('PUT')

        <div class="space-y-6 p-6 sm:p-8">

            {{-- PRODUCT INFORMATION --}}
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">

                <div class="sm:col-span-2">
                    <label for="name" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Product Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name"
                           value="{{ old('name', $product->name) }}"
                           required maxlength="255"
                           placeholder="e.g. Miniket Rice"
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('name') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="category_id" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Category <span class="text-red-500">*</span>
                    </label>
                    <select id="category_id" name="category_id" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}"
                                {{ (string) old('category_id', $product->category_id) === (string) $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="brand_id" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Brand</label>
                    <select id="brand_id" name="brand_id"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="">No Brand</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}"
                                {{ (string) old('brand_id', $product->brand_id) === (string) $brand->id ? 'selected' : '' }}>
                                {{ $brand->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('brand_id') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="unit_id" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Unit <span class="text-red-500">*</span>
                    </label>
                    <select id="unit_id" name="unit_id" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="">Select Unit</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}"
                                {{ (string) old('unit_id', $product->unit_id) === (string) $unit->id ? 'selected' : '' }}>
                                {{ $unit->name }} ({{ $unit->short_name }})
                            </option>
                        @endforeach
                    </select>
                    @error('unit_id') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="purchase_price" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Purchase Price (৳) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="purchase_price" name="purchase_price"
                           x-model="purchasePrice"
                           required min="0" step="0.01" placeholder="100.00"
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('purchase_price') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="selling_price" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Selling Price (৳) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="selling_price" name="selling_price"
                           x-model="sellingPrice"
                           required min="0" step="0.01" placeholder="120.00"
                           class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    @error('selling_price') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>

            </div>

            {{-- LIVE PROFIT LOSS CALCULATOR --}}
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">

                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-700">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-white">Live Profit & Loss Preview</h3>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Instant calculation while editing prices</p>
                    </div>
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300">
                        ● LIVE
                    </span>
                </div>

                <div class="space-y-5 p-5">

                    <div x-show="!ready"
                         class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-7 text-center dark:border-slate-600 dark:bg-slate-900">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Enter both prices to see your profit or loss</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Your calculation will appear automatically.</p>
                    </div>

                    <div x-cloak x-show="ready" x-transition.opacity.duration.300ms class="space-y-5">

                        <div class="rounded-xl border p-5 transition-colors duration-300"
                             :class="{
                                'border-emerald-300 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-950': isProfit,
                                'border-red-300 bg-red-50 dark:border-red-800 dark:bg-red-950': isLoss,
                                'border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-900': isBreakEven
                             }">

                            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"
                                       x-text="isProfit ? 'Profit per unit' : (isLoss ? 'Loss per unit' : 'Break-even')"></p>

                                    <p class="mt-2 text-3xl font-extrabold tabular-nums transition-colors duration-300"
                                       :class="{
                                          'text-emerald-600 dark:text-emerald-400': isProfit,
                                          'text-red-600 dark:text-red-400': isLoss,
                                          'text-slate-700 dark:text-slate-200': isBreakEven
                                       }">
                                        <span x-text="(animatedDifference > 0 ? '+' : (animatedDifference < 0 ? '−' : '')) + '৳' + formatMoney(animatedDifference)"></span>
                                    </p>
                                </div>

                                <span class="inline-flex w-fit items-center rounded-full px-4 py-2 text-xs font-extrabold transition-colors duration-300"
                                      :class="{
                                         'bg-emerald-200 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200': isProfit,
                                         'bg-red-200 text-red-800 dark:bg-red-900 dark:text-red-200': isLoss,
                                         'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200': isBreakEven
                                      }"
                                      x-text="isProfit ? '▲ PROFIT' : (isLoss ? '▼ LOSS' : '● BREAK EVEN')">
                                </span>
                            </div>

                            <div class="mt-6">
                                <div class="mb-2 flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300"
                                          x-text="isProfit ? 'Profit percentage' : (isLoss ? 'Loss percentage' : 'Price difference')"></span>
                                    <span class="text-sm font-bold tabular-nums"
                                          :class="{
                                             'text-emerald-600 dark:text-emerald-400': isProfit,
                                             'text-red-600 dark:text-red-400': isLoss,
                                             'text-slate-600 dark:text-slate-300': isBreakEven
                                          }"
                                          x-text="formatPercentage(percentage)"></span>
                                </div>

                                <div class="h-3 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                    <div class="h-full rounded-full transition-all duration-700 ease-in-out"
                                         :class="{
                                            'bg-emerald-500': isProfit,
                                            'bg-red-500': isLoss,
                                            'bg-slate-400': isBreakEven
                                         }"
                                         :style="'width:' + indicatorWidth + '%'">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">

                            <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Profit Margin</p>
                                <p class="mt-2 text-xl font-bold tabular-nums"
                                   :class="margin > 0 ? 'text-emerald-600 dark:text-emerald-400' : (margin < 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-700 dark:text-slate-200')"
                                   x-text="margin === null ? 'N/A' : (margin > 0 ? '+' : '') + margin.toFixed(2) + '%'"></p>
                                <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Of selling price</p>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Break-even Price</p>
                                <p class="mt-2 text-xl font-bold text-slate-800 dark:text-white tabular-nums"
                                   x-text="'৳' + formatMoney(purchase)"></p>
                                <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">No profit, no loss</p>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Selling Price</p>
                                <p class="mt-2 text-xl font-bold text-slate-800 dark:text-white tabular-nums"
                                   x-text="'৳' + formatMoney(selling)"></p>
                                <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Per unit revenue</p>
                            </div>

                        </div>
                    </div>

                    <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        Note: Calculation uses only Purchase Price and Selling Price. Additional expenses, taxes and discounts are excluded.
                    </p>
                </div>
            </section>

            {{-- EXISTING SKU AND BARCODE --}}
            <div class="rounded-xl border border-slate-200 bg-slate-100 p-4 dark:border-slate-700 dark:bg-slate-800">
                <div class="mb-3">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Product Identification</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        SKU and Barcode are automatically generated and cannot be changed here.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">SKU</p>
                        <p class="mt-1 break-all text-sm font-bold text-slate-800 dark:text-white">{{ $product->sku }}</p>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Barcode</p>
                        <p class="mt-1 break-all text-sm font-bold text-slate-800 dark:text-white">{{ $product->barcode }}</p>
                    </div>
                </div>
            </div>

            {{-- STATUS --}}
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div>
                    <label for="is_active" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select id="is_active" name="is_active" required
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                        <option value="1" {{ (string) old('is_active', (string) $product->is_active) === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ (string) old('is_active', (string) $product->is_active) === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('is_active') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- DESCRIPTION --}}
            <div>
                <label for="description" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-300">Description</label>
                <textarea id="description" name="description" rows="4" maxlength="2000"
                          placeholder="Write a short product description..."
                          class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-white">{{ old('description', $product->description) }}</textarea>
                @error('description') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

        </div>

        {{-- FORM BUTTONS --}}
        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-100 px-6 py-4 sm:flex-row sm:justify-end dark:border-slate-800 dark:bg-slate-950">
            <a href="{{ route('products.index') }}"
               class="rounded-xl border border-slate-300 px-5 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-200 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                Update Product
            </button>
        </div>

    </form>
</div>
@endsection
