@props(['flows', 'title' => 'Riwayat Dokumen'])

<div class="bg-white border border-slate-200/90 rounded-xl p-5 shadow-xs">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
        <span class="text-[11px] font-medium text-slate-400">{{ $flows->count() }} tahap</span>
    </div>

    @if($flows->isEmpty())
        <p class="text-xs text-slate-400 py-4 text-center">Belum ada riwayat dokumen.</p>
    @else
        <div class="relative pl-5 space-y-3.5">
            <div class="absolute left-[7px] top-2 bottom-2 w-px bg-slate-200"></div>
            @foreach($flows as $flow)
                @php
                    $mod = $flow->moduleBadge();
                    $dot = match($mod) {
                        'MM' => 'bg-emerald-500 ring-emerald-100',
                        'SD' => 'bg-blue-600 ring-blue-100',
                        default => 'bg-teal-500 ring-teal-100',
                    };
                    $url = $flow->url();
                @endphp
                <div class="relative flex items-start justify-between gap-2">
                    <span class="absolute -left-[18px] top-1.5 w-2.5 h-2.5 rounded-full {{ $dot }} ring-4"></span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            @if($url)
                                <a href="{{ $url }}" class="font-mono text-xs font-semibold text-blue-600 hover:underline">{{ $flow->doc_number }}</a>
                            @else
                                <span class="font-mono text-xs font-semibold text-slate-800">{{ $flow->doc_number }}</span>
                            @endif
                            <span class="text-xs text-slate-600">{{ $flow->doc_type }}</span>
                        </div>
                        @if($flow->notes)
                            <div class="text-[11.5px] text-slate-500 mt-0.5 leading-snug">{{ $flow->notes }}</div>
                        @endif
                        <div class="text-[10.5px] text-slate-400 mt-0.5">{{ $flow->created_at?->format('d M Y, H:i') }}</div>
                    </div>
                    <x-status-badge :status="$flow->status" class="shrink-0" />
                </div>
            @endforeach
        </div>
    @endif
</div>
