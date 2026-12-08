<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl">Admin Portal — Users, Bays, Purchase Orders & Reports</h2></x-slot>
    <div class="p-6">Welcome, {{ auth()->user()->name }} (System Administrator / Workshop Manager).</div>
</x-app-layout>