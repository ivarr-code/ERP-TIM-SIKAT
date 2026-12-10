@props(['steps' => []])

<div class="bg-white border border-slate-200/80 rounded-xl px-5 py-3.5 shadow-sm">
    <ol class="flex items-center justify-between gap-2 overflow-x-auto">
        @foreach($steps as $idx => $step)
            @php
                $state = $step['state'] ?? 'pending';
                $circleClass = match ($state) {
                    'done' => 'bg-emerald-500 text-white shadow-xs',
                    'current' => 'bg-blue-600 text-white ring-4 ring-blue-100',
                    'error' => 'bg-rose-600 text-white ring-4 ring-rose-100',
                    default => 'bg-slate-200 text-slate-500',
                };
                $labelClass = match ($state) {
                    'done' => 'text-emerald-700 font-semibold',
                    'current' => 'text-blue-700 font-semibold',
                    'error' => 'text-rose-700 font-semibold',
                    default => 'text-slate-400 font-medium',
                };
            @endphp
            <li class="flex items-center gap-2.5 shrink-0">
                <span class="w-6 h-6 rounded-full flex items-center justify-center text-[11px] font-bold {{ $circleClass }}">
                    @if($state === 'done')
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    @elseif($state === 'error')
                        !
                    @else
                        {{ $idx + 1 }}
                    @endif
                </span>
                <div class="leading-tight">
                    <div class="text-xs {{ $labelClass }}">{{ $step['label'] }}</div>
                    @if(! empty($step['meta']))
                        <div class="text-[10.5px] font-mono text-slate-400 mt-0.5">{{ $step['meta'] }}</div>
                    @endif
                </div>
            </li>
            @if(! $loop->last)
                <li class="flex-1 min-w-[24px] h-[2px] {{ $state === 'done' ? 'bg-emerald-400' : 'bg-slate-200' }} rounded-full"></li>
            @endif
        @endforeach
    </ol>
</div>
