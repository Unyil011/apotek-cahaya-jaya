<div class="flex flex-wrap gap-2 mt-2">
    {{-- Tombol Nominal Cepat --}}
    @foreach([20000, 50000, 100000] as $cash)
        <button 
            type="button" 
            wire:click="setQuickCash({{ $cash }})"
            class="px-3 py-1 text-sm font-semibold transition border rounded shadow-sm 
                   {{-- MODE TERANG (Light Mode) --}}
                   bg-white text-gray-800 border-gray-300 hover:bg-primary-50 hover:text-primary-600 hover:border-primary-400
                   {{-- MODE GELAP (Dark Mode) - INI YANG KURANG TADI --}}
                   dark:bg-gray-800 dark:text-white dark:border-gray-600 dark:hover:bg-gray-700"
        >
            Rp {{ number_format($cash, 0, ',', '.') }}
        </button>
    @endforeach

    {{-- Tombol Uang Pas --}}
    <button 
        type="button" 
        wire:click="setUangPas"
        class="px-3 py-1 text-sm font-bold text-white transition rounded shadow-sm 
               bg-primary-600 hover:bg-primary-700 
               {{-- Dark mode adjustment untuk tombol primary --}}
               dark:bg-primary-500 dark:hover:bg-primary-400"
    >
        Uang Pas
    </button>
</div>