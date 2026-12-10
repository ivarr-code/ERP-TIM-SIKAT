@props(['text', 'position' => 'bottom'])

<span x-data="{ open: false }"
      @mouseenter="open = true"
      @mouseleave="open = false"
      class="relative inline-flex items-center align-middle">
    <button type="button"
            @click.prevent="open = !open"
            @focus="open = true"
            @blur="open = false"
            aria-label="Info"
            class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-700 text-[10px] font-bold transition focus:outline-none">
        ?
    </button>
    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="absolute z-40 w-64 p-2.5 rounded-lg bg-slate-900 text-slate-100 text-[11.5px] leading-relaxed font-normal shadow-lg pointer-events-none {{ $position === 'top' ? 'bottom-full mb-2 left-1/2 -translate-x-1/2' : 'top-full mt-2 left-1/2 -translate-x-1/2' }}">
        {{ $text }}
    </div>
</span>
