<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Inventory & Parts Manager — Stock, Requisitions & Purchase Orders
            </h2>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-purple-100 text-purple-800">
                Layer 3: Inventory Manager
            </span>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-sm">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Low Stock Alert Banner --}}
        @if ($lowStockParts->isNotEmpty())
            <div class="p-4 bg-amber-50 border border-amber-300 text-amber-900 rounded-lg text-sm">
                <p class="font-semibold">Low Stock Alert ({{ $lowStockParts->count() }} {{ \Illuminate\Support\Str::plural('item', $lowStockParts->count()) }} at or below reorder threshold):</p>
                <p class="text-xs mt-1">
                    {{ $lowStockParts->map(fn ($p) => "{$p->name} ({$p->stock_quantity}/{$p->reorder_threshold})")->implode(' · ') }}
                </p>
            </div>
        @endif

        {{-- Spare Parts Inventory Table --}}
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Spare Parts Inventory</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm text-left divide-y divide-gray-200">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                        <tr>
                            <th class="py-2.5 px-3">SKU</th>
                            <th class="py-2.5 px-3">Part Name</th>
                            <th class="py-2.5 px-3">Supplier</th>
                            <th class="py-2.5 px-3">Stock</th>
                            <th class="py-2.5 px-3">Threshold</th>
                            <th class="py-2.5 px-3">Unit Price</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($parts as $part)
                            @php $isLow = $part->stock_quantity <= $part->reorder_threshold; @endphp
                            <tr class="{{ $isLow ? 'bg-amber-50/40' : '' }}">
                                <td class="py-2.5 px-3 font-mono text-xs">{{ $part->sku }}</td>
                                <td class="py-2.5 px-3 font-medium">{{ $part->name }}</td>
                                <td class="py-2.5 px-3 text-gray-600">{{ $part->supplier?->name ?? '—' }}</td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $isLow ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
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

        {{-- Technician Requisitions --}}
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Technician Part Requisitions</h3>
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
                                <tr>
                                    <td class="py-2.5 px-3 font-mono text-xs">{{ $req->jobCard?->job_number }}</td>
                                    <td class="py-2.5 px-3 font-medium">{{ $req->part?->name }}</td>
                                    <td class="py-2.5 px-3">{{ $req->quantity_requested }}</td>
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

        {{-- Purchase Orders --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-900 mb-4">Create Purchase Order</h3>
                <form method="POST" action="{{ route('inventory.purchase-orders.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Supplier</label>
                        <select name="supplier_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Part</label>
                        <select name="part_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            @foreach ($parts as $part)
                                <option value="{{ $part->id }}">{{ $part->name }} (Stock: {{ $part->stock_quantity }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Quantity Ordered</label>
                            <input type="number" min="1" name="quantity_ordered" value="10" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700">Expected Delivery</label>
                            <input type="date" name="expected_delivery_at" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-md text-xs font-medium">
                        Create Purchase Order
                    </button>
                </form>
            </div>

            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-900 mb-4">Purchase Orders</h3>
                @if ($purchaseOrders->isEmpty())
                    <p class="text-sm text-gray-500">No purchase orders created yet.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($purchaseOrders as $po)
                            <div class="p-3 rounded border border-gray-200 flex items-center justify-between gap-2 text-xs">
                                <div>
                                    <p class="font-semibold text-gray-900">{{ $po->po_number }} · {{ $po->part?->name }} (×{{ $po->quantity_ordered }})</p>
                                    <p class="text-gray-500">{{ $po->supplier?->name }} · RM {{ number_format($po->total_cost, 2) }} · <strong class="uppercase">{{ $po->status }}</strong></p>
                                </div>
                                @if ($po->status !== 'received')
                                    <form method="POST" action="{{ route('inventory.purchase-orders.receive', $po) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 bg-emerald-600 text-white rounded text-xs">
                                            Mark Received
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>