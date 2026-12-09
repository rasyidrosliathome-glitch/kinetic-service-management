<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center rounded-xl border border-transparent bg-gradient-to-r from-rose-600 to-red-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-widest text-white shadow-lg shadow-rose-600/20 transition duration-200 hover:-translate-y-0.5 hover:from-rose-500 hover:to-red-500 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2']) }}>
    {{ $slot }}
</button>
