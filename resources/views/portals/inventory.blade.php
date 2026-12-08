<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">Inventory Portal — Stock, Requisitions & Suppliers</h2></x-slot>
    <div class="p-6">Welcome, {{ auth()->user()->name }} (Inventory & Parts Manager).</div>
</x-app-layout>