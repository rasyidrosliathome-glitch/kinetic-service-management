<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">Customer Portal — Vehicles, Bookings & Service Log</h2></x-slot>
    <div class="p-6">Welcome, {{ auth()->user()->name }} (Customer / Vehicle Owner).</div>
</x-app-layout>