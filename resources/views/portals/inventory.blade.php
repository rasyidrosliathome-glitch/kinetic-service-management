<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Workshop Inventory — Parts, Stock & Requisitions
            </h2>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-purple-100 text-purple-800">
                Inventory Assistant
            </span>
        </div>
    </x-slot>

    <div id="inventory-overview" class="portal-page inventory-page workspace-anchor py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @php
            $inventoryValue = $parts->sum(fn ($part) => $part->stock_quantity * $part->unit_price);
            $pendingRequisitions = $requisitions->where('status', 'pending')->count();
        @endphp

        <section class="portal-hero portal-hero--inventory">
            <div class="portal-hero-copy">
                <span class="portal-hero-kicker">Parts &amp; supply overview</span>
                <h3>Right part. Right place. Right on time.</h3>
                <p>Stay ahead of stock needs, support the mechanics, and keep every repair moving with confidence.</p>
            </div>
            <div class="portal-hero-note">
                <span>Inventory at a glance</span>
                <strong>{{ $parts->count() }} parts across your shelves</strong>
            </div>
            <span class="portal-hero-mark" aria-hidden="true">K</span>
        </section>

        <div class="dashboard-metrics-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="portal-stat portal-stat--blue bg-white rounded-lg shadow-sm border border-gray-100">
                <p class="portal-stat-label">Catalog Items</p>
                <p class="portal-stat-value text-blue-700">{{ $parts->count() }}</p>
                <p class="portal-stat-hint">Parts in your catalog</p>
            </div>
            <div class="portal-stat portal-stat--teal bg-white rounded-lg shadow-sm border border-gray-100">
                <p class="portal-stat-label">Stock Valuation</p>
                <p class="portal-stat-value text-teal-800">RM {{ number_format($inventoryValue, 0) }}</p>
                <p class="portal-stat-hint">Current on-hand stock value</p>
            </div>
            <div class="portal-stat portal-stat--rose bg-white rounded-lg shadow-sm border border-gray-100">
                <p class="portal-stat-label">Low Stock Items</p>
                <p class="portal-stat-value text-rose-700">{{ $lowStockParts->count() }}</p>
                <p class="portal-stat-hint">Need attention or replenishment</p>
            </div>
            <div class="portal-stat portal-stat--orange bg-white rounded-lg shadow-sm border border-gray-100">
                <p class="portal-stat-label">Pending Requests</p>
                <p class="portal-stat-value text-orange-700">{{ $pendingRequisitions }}</p>
                <p class="portal-stat-hint">Waiting for inventory review</p>
            </div>
        </div>

        {{-- Low Stock Alert Banner --}}
        @if ($lowStockParts->isNotEmpty())
            <div class="p-4 bg-amber-50 border border-amber-300 text-amber-900 rounded-lg text-sm">
                <p class="font-bold text-base">Low stock · {{ $lowStockParts->count() }} {{ \Illuminate\Support\Str::plural('item', $lowStockParts->count()) }} need attention</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($lowStockParts as $part)
                        <span class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-white/80 px-3 py-2 text-sm text-amber-950">
                            <span class="font-semibold">{{ $part->name }}</span>
                            <span class="rounded-md bg-amber-100 px-2 py-0.5 font-bold tabular-nums">{{ $part->stock_quantity }} / {{ $part->reorder_threshold }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Spare Parts Inventory Table --}}
        <div id="inventory-parts" class="workspace-anchor bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Spare Parts Inventory</h3>
                    <p class="mt-1 text-xs text-gray-500">Search by item or filter by category and stock level.</p>
                </div>
            </div>
            <div x-data="{ partSearch: '', categoryFilter: 'all', stockFilter: 'all' }">
            <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_12rem_12rem]">
                <input type="search" x-model="partSearch" placeholder="Search part name, SKU or supplier"
                       aria-label="Search inventory parts">
                <select x-model="categoryFilter" aria-label="Filter inventory by category">
                    <option value="all">All categories</option>
                    @foreach ($parts->pluck('category')->unique()->sort() as $category)
                        <option value="{{ $category }}">{{ $category }}</option>
                    @endforeach
                </select>
                <select x-model="stockFilter" aria-label="Filter inventory by stock">
                    <option value="all">All stock levels</option>
                    <option value="low">At or below reorder point</option>
                    <option value="available">Above reorder point</option>
                </select>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="py-2.5 px-3">Photo</th>
                            <th class="py-2.5 px-3">SKU</th>
                            <th class="py-2.5 px-3">Part Name</th>
                            <th class="py-2.5 px-3">Preferred Supplier</th>
                            <th class="py-2.5 px-3">Stock</th>
                            <th class="py-2.5 px-3">Threshold</th>
                            <th class="py-2.5 px-3">Unit Price</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($parts as $part)
                            @php $isLow = $part->stock_quantity <= $part->reorder_threshold; @endphp
                            <tr x-show="@js(strtolower($part->sku.' '.$part->name.' '.($part->supplier?->name ?? ''))).includes(partSearch.trim().toLowerCase()) && (categoryFilter === 'all' || categoryFilter === @js($part->category)) && (stockFilter === 'all' || (stockFilter === 'low' && {{ $isLow ? 'true' : 'false' }}) || (stockFilter === 'available' && {{ $isLow ? 'false' : 'true' }}))"
                                class="{{ $isLow ? 'bg-amber-50/40' : '' }}">
                                <td class="py-2.5 px-3">
                                    @if ($part->photo_path)
                                <x-image-lightbox :src="route('inventory.parts.photo', $part)" :alt="$part->name" :caption="$part->name">
                                    <img src="{{ route('inventory.parts.photo', $part) }}" alt=""
                                         class="h-14 w-16 rounded-lg bg-slate-100 object-cover">
                                </x-image-lightbox>
                                    @else
                                        <div class="flex h-14 w-16 items-center justify-center rounded-lg bg-slate-100 text-slate-400" aria-label="No part photo uploaded">
                                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Zm0 9 8-4.5M12 12 4 7.5m8 4.5v9" />
                                            </svg>
                                        </div>
                                    @endif
                                    <form method="POST" action="{{ route('inventory.parts.photo.update', $part) }}" enctype="multipart/form-data" class="mt-2 space-y-1.5">
                                        @csrf
                                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
                                               aria-label="Choose a photo for {{ $part->name }}"
                                               class="block max-w-48 text-[11px] text-slate-600 file:rounded-md file:border-0 file:bg-slate-100 file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                                        <span class="block text-[10px] text-slate-400">JPG, PNG, WebP · 5 MB max</span>
                                        <button type="submit" class="rounded-md bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-slate-700">
                                            {{ $part->photo_path ? 'Replace photo' : 'Upload photo' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="py-2.5 px-3 font-mono text-xs">{{ $part->sku }}</td>
                                <td class="py-2.5 px-3 font-medium">{{ $part->name }}</td>
                                <td class="py-2.5 px-3 text-gray-600">{{ $part->supplier?->name ?? '—' }}</td>
                                <td class="py-2.5 px-3">
                                    <span class="inline-flex min-w-12 justify-center rounded-full px-3 py-1 text-sm font-bold tabular-nums {{ $isLow ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $part->stock_quantity }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3">{{ $part->reorder_threshold }}</td>
                                <td class="py-2.5 px-3">RM {{ number_format($part->unit_price, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            </div>
        </div>

        {{-- Mechanic Requisitions --}}
        <div id="inventory-requisitions" class="workspace-anchor bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <div class="mb-4">
                <h3 class="text-base font-semibold text-gray-900">Mechanic Part Requisitions</h3>
                <p class="mt-1 text-xs text-gray-500">Find requests by job, part, mechanic, or approval status.</p>
            </div>
            <div x-data="{ requisitionSearch: '', requisitionStatus: 'all' }">
            <div class="mb-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem]">
                <input type="search" x-model="requisitionSearch" placeholder="Search job, part or mechanic"
                       aria-label="Search requisitions">
                <select x-model="requisitionStatus" aria-label="Filter requisitions by status">
                    <option value="all">All request statuses</option>
                    @foreach (['pending', 'approved', 'fulfilled', 'rejected'] as $status)
                        <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            @if ($requisitions->isEmpty())
                <p class="text-sm text-gray-500">No part requisitions submitted yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left divide-y divide-gray-200">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="py-2.5 px-3">Job Card</th>
                                <th class="py-2.5 px-3">Part</th>
                                <th class="py-2.5 px-3">Qty Requested</th>
                                <th class="py-2.5 px-3">Requested By</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($requisitions as $req)
                                <tr x-show="@js(strtolower(($req->jobCard?->job_number ?? '').' '.($req->part?->name ?? '').' '.($req->requester?->name ?? ''))).includes(requisitionSearch.trim().toLowerCase()) && (requisitionStatus === 'all' || requisitionStatus === @js($req->status))">
                                    <td class="py-2.5 px-3 font-mono text-xs">{{ $req->jobCard?->job_number }}</td>
                                    <td class="py-2.5 px-3 font-medium">{{ $req->part?->name }}</td>
                                    <td class="py-2.5 px-3 text-base font-bold tabular-nums text-slate-900">{{ $req->quantity_requested }}</td>
                                    <td class="py-2.5 px-3">{{ $req->requester?->name }}</td>
                                    <td class="py-2.5 px-3 uppercase text-xs font-semibold">{{ $req->status }}</td>
                                    <td class="py-2.5 px-3">
                                        @if (! in_array($req->status, ['fulfilled', 'rejected']))
                                            <form method="POST" action="{{ route('inventory.requisitions.update', $req) }}" class="flex items-center gap-1.5">
                                                @csrf
                                                @method('PATCH')
                                                <select name="action" class="rounded border-gray-300 text-xs py-1">
                                                    <option value="approve">Approve</option>
                                                    <option value="fulfill" selected>Fulfill & Deduct</option>
                                                    <option value="reject">Reject</option>
                                                </select>
                                                <button type="submit" class="px-2.5 py-1 bg-gray-900 text-white rounded text-xs">Apply</button>
                                            </form>
                                        @else
                                            <span class="text-xs text-gray-400">Closed</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            </div>
        </div>

        @php
            $purchaseOrderPartOptions = $parts->map(fn ($part) => [
                'id' => $part->id,
                'preferredSupplierId' => $part->preferred_supplier_id,
                'quotes' => $part->supplierQuotes
                    ->sortBy(fn ($quote) => (float) $quote->unit_price)
                    ->values()
                    ->map(fn ($quote) => [
                        'supplierId' => $quote->supplier_id,
                        'supplierName' => $quote->supplier->name,
                        'unitPrice' => (float) $quote->unit_price,
                        'leadTimeDays' => $quote->lead_time_days,
                    ]),
            ])->values()->all();
            $initialPartId = old('part_id', $parts->first()?->id);
            $initialPart = $parts->firstWhere('id', (int) $initialPartId) ?? $parts->first();
            $initialSupplierId = old('supplier_id', $initialPart?->preferred_supplier_id);
        @endphp

        {{-- Supplier Management --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section id="inventory-vendors" class="workspace-anchor rounded-lg border border-gray-100 bg-white p-6 shadow-sm">
                <h3 class="text-base font-semibold text-gray-900">Add an Approved Vendor</h3>
                <p class="mt-1 text-xs text-gray-500">Register a vendor after your team has agreed to work with them.</p>
                <form method="POST" action="{{ route('inventory.suppliers.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="supplier-name" class="block text-xs font-medium text-gray-700">Vendor Name</label>
                        <input id="supplier-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255"
                               class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="supplier-contact" class="block text-xs font-medium text-gray-700">Contact Person</label>
                            <input id="supplier-contact" type="text" name="contact_person" value="{{ old('contact_person') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                        <div>
                            <label for="supplier-phone" class="block text-xs font-medium text-gray-700">Phone</label>
                            <input id="supplier-phone" type="text" name="phone" value="{{ old('phone') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                    </div>
                    <div>
                        <label for="supplier-email" class="block text-xs font-medium text-gray-700">Email</label>
                        <input id="supplier-email" type="email" name="email" value="{{ old('email') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    </div>
                    <div>
                        <label for="supplier-address" class="block text-xs font-medium text-gray-700">Address</label>
                        <textarea id="supplier-address" name="address" rows="2"
                                  class="mt-1 block w-full rounded-md border-gray-300 text-sm">{{ old('address') }}</textarea>
                    </div>
                    <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-700">
                        Add Vendor
                    </button>
                </form>
            </section>

            <section id="inventory-quotes" class="workspace-anchor rounded-lg border border-gray-100 bg-white p-6 shadow-sm">
                <h3 class="text-base font-semibold text-gray-900">Save or Update a Vendor Quote</h3>
                <p class="mt-1 text-xs text-gray-500">Record the agreed unit price and delivery lead time for a part.</p>
                <form method="POST" action="{{ route('inventory.supplier-quotes.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="quote-supplier" class="block text-xs font-medium text-gray-700">Vendor</label>
                        <select id="quote-supplier" name="supplier_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">Select an approved vendor</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="quote-part" class="block text-xs font-medium text-gray-700">Part</label>
                        <select id="quote-part" name="part_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">Select a part</option>
                            @foreach ($parts as $part)
                                <option value="{{ $part->id }}" @selected(old('part_id') == $part->id)>
                                    {{ $part->name }} ({{ $part->sku }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="quote-unit-price" class="block text-xs font-medium text-gray-700">Unit Price (RM)</label>
                            <input id="quote-unit-price" type="number" name="unit_price" value="{{ old('unit_price') }}"
                                   min="0.01" max="99999999.99" step="0.01" required
                                   class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                        <div>
                            <label for="quote-lead-time" class="block text-xs font-medium text-gray-700">Delivery (days)</label>
                            <input id="quote-lead-time" type="number" name="lead_time_days" value="{{ old('lead_time_days', 3) }}"
                                   min="0" max="365" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="rounded-md bg-teal-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-800">
                        Save Quote
                    </button>
                </form>
            </section>
        </div>

        {{-- Purchase Orders --}}
        <div id="inventory-purchase-orders" class="workspace-anchor grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-lg border border-gray-100 bg-white p-6 shadow-sm"
                     x-data="{
                        parts: @js($purchaseOrderPartOptions),
                        partId: @js($initialPart?->id),
                        supplierId: @js((int) $initialSupplierId),
                        quantity: @js((int) old('quantity_ordered', 10)),
                        preferredSupplierUrl: @js(route('inventory.parts.preferred-supplier.update', '__PART__')),
                        get currentPart() {
                            return this.parts.find(part => Number(part.id) === Number(this.partId));
                        },
                        get quotes() {
                            return this.currentPart ? this.currentPart.quotes : [];
                        },
                        get selectedQuote() {
                            return this.quotes.find(quote => Number(quote.supplierId) === Number(this.supplierId));
                        },
                        chooseSupplierForPart() {
                            if (!this.currentPart) {
                                this.supplierId = '';
                                return;
                            }
                            const preferred = this.quotes.find(quote => Number(quote.supplierId) === Number(this.currentPart.preferredSupplierId));
                            this.supplierId = preferred ? preferred.supplierId : (this.quotes.length ? this.quotes[0].supplierId : '');
                        }
                     }"
                     x-init="if (!selectedQuote) chooseSupplierForPart()">
                <h3 class="text-base font-semibold text-gray-900">Compare Quotes &amp; Create Purchase Order</h3>
                <p class="mt-1 text-xs text-gray-500">Quotes are ranked by unit price; compare delivery time and choose your supplier.</p>
                <form method="POST" action="{{ route('inventory.purchase-orders.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="purchase-order-part" class="block text-xs font-medium text-gray-700">Part</label>
                        <select id="purchase-order-part" name="part_id" x-model.number="partId" @change="chooseSupplierForPart()"
                                required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">Select a part</option>
                            @foreach ($parts as $part)
                                <option value="{{ $part->id }}" @selected($part->id === $initialPart?->id)>
                                    {{ $part->name }} (Stock: {{ $part->stock_quantity }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="purchase-order-supplier" class="block text-xs font-medium text-gray-700">Supplier</label>
                        <select id="purchase-order-supplier" name="supplier_id" x-model.number="supplierId" required
                                class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">Select a supplier with a saved quote</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((int) $initialSupplierId === $supplier->id)>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="quotes.length > 0" x-cloak class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="min-w-full text-left text-xs">
                            <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Supplier</th>
                                    <th class="px-3 py-2">Unit</th>
                                    <th class="px-3 py-2">Lead</th>
                                    <th class="px-3 py-2">Order Total</th>
                                    <th class="px-3 py-2">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="quote in quotes" :key="quote.supplierId">
                                    <tr :class="Number(quote.supplierId) === Number(currentPart.preferredSupplierId) ? 'bg-orange-50/60' : 'bg-white'">
                                        <td class="whitespace-nowrap px-3 py-2 font-medium text-slate-800">
                                            <span x-text="quote.supplierName"></span>
                                            <span x-show="Number(quote.supplierId) === Number(currentPart.preferredSupplierId)"
                                                  class="ml-1 rounded-full bg-orange-100 px-1.5 py-0.5 text-[9px] font-bold uppercase text-orange-800">Preferred</span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2">RM <span x-text="Number(quote.unitPrice).toFixed(2)"></span></td>
                                        <td class="whitespace-nowrap px-3 py-2"><span x-text="quote.leadTimeDays"></span> days</td>
                                        <td class="whitespace-nowrap px-3 py-2 font-semibold">RM <span x-text="(Number(quote.unitPrice) * Number(quantity || 0)).toFixed(2)"></span></td>
                                        <td class="whitespace-nowrap px-3 py-2">
                                            <button type="button" @click="supplierId = Number(quote.supplierId)"
                                                    class="font-semibold text-teal-700 hover:text-teal-900">Use quote</button>
                                            <form x-show="Number(quote.supplierId) !== Number(currentPart.preferredSupplierId)"
                                                  method="POST" :action="preferredSupplierUrl.replace('__PART__', currentPart.id)"
                                                  class="mt-1">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="supplier_id" :value="quote.supplierId">
                                                <button type="submit" class="text-[10px] font-medium text-slate-500 hover:text-orange-700">
                                                    Make preferred
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <p x-show="!quotes.length" x-cloak class="rounded-lg border border-dashed border-amber-300 bg-amber-50 p-3 text-xs text-amber-800">
                        No saved quotes for this part yet. Add vendor quotes above before ordering.
                    </p>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="purchase-order-quantity" class="block text-xs font-medium text-gray-700">Quantity Ordered</label>
                            <input id="purchase-order-quantity" type="number" min="1" name="quantity_ordered"
                                   x-model.number="quantity" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                        <div>
                            <label for="purchase-order-delivery" class="block text-xs font-medium text-gray-700">Expected Delivery</label>
                            <input id="purchase-order-delivery" type="date" name="expected_delivery_at"
                                   value="{{ old('expected_delivery_at') }}" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                    </div>
                    <p x-show="selectedQuote" x-cloak class="text-xs text-slate-600">
                        Selected quote: <strong x-text="selectedQuote ? selectedQuote.supplierName : ''"></strong>
                        · RM <span x-text="selectedQuote ? Number(selectedQuote.unitPrice).toFixed(2) : ''"></span> per unit
                    </p>
                    <button type="submit" :disabled="!selectedQuote"
                            class="rounded-md bg-purple-600 px-4 py-2 text-xs font-medium text-white transition hover:bg-purple-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Create Purchase Order
                    </button>
                </form>
            </section>

            <section class="rounded-lg border border-gray-100 bg-white p-6 shadow-sm">
                <h3 class="text-base font-semibold text-gray-900 mb-4">Purchase Orders</h3>
                @if ($purchaseOrders->isEmpty())
                    <p class="text-sm text-gray-500">No purchase orders created yet.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($purchaseOrders as $po)
                            <div class="p-3 rounded border border-gray-200 flex items-center justify-between gap-2 text-xs">
                                <div>
                                    <p class="font-semibold text-gray-900">{{ $po->po_number }} · {{ $po->part?->name }} (×{{ $po->quantity_ordered }})</p>
                                    <p class="text-gray-500">{{ $po->supplier?->name }} · RM {{ number_format($po->quoted_unit_price ?? $po->part?->unit_price ?? 0, 2) }}/unit · RM {{ number_format($po->total_cost, 2) }} total · <strong class="uppercase">{{ $po->status }}</strong></p>
                                </div>
                                @if ($po->status === 'approved')
                                    <form method="POST" action="{{ route('inventory.purchase-orders.receive', $po) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 bg-emerald-600 text-white rounded text-xs">
                                            Mark Received
                                        </button>
                                    </form>
                                @elseif ($po->status === 'pending_approval')
                                    <span class="rounded-full bg-purple-50 px-2.5 py-1 text-[10px] font-semibold uppercase text-purple-700">
                                        Awaiting approval
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold uppercase text-slate-600">
                                        {{ str_replace('_', ' ', $po->status) }}
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>