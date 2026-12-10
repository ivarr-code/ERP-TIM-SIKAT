<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — PT Megah Abadi ERP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen relative bg-[#162231] overflow-hidden flex items-center justify-center p-4 font-['Inter',sans-serif] text-slate-900">
    {{-- Subtle Gold Jewelry Backdrop --}}
    <div class="absolute inset-0 pointer-events-none select-none overflow-hidden">
        <img src="{{ asset('images/branding/EMAS3.jpeg') }}" alt=""
             class="absolute inset-0 w-full h-full object-cover object-center opacity-15 pointer-events-none select-none">
        <div class="absolute inset-0 bg-gradient-to-br from-[#162231]/90 via-[#162231]/75 to-[#1b2a3b]/85 pointer-events-none"></div>
    </div>

    <div class="relative z-10 w-full max-w-md space-y-6">
        <div class="text-center">
            <div class="w-12 h-12 rounded-xl bg-amber-500 text-slate-900 mx-auto flex items-center justify-center shadow-lg">
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2L3 9l9 13 9-13-9-7zm0 3.2L17.4 9 12 16.8 6.6 9 12 5.2z"/>
                </svg>
            </div>
            <h1 class="mt-3 font-['Plus_Jakarta_Sans',sans-serif] text-xl font-bold text-white">PT Megah Abadi ERP</h1>
            <p class="text-xs text-sky-300/80 mt-1">Materials Management &amp; Sales Distribution</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl p-6 space-y-5">
            @if(session('success'))
                <div class="px-3.5 py-2.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="px-3.5 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email', 'admin@megahabadi.co.id') }}" required autofocus
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1.5">Password</label>
                    <input type="password" name="password" value="password" required
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100">
                </div>
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg text-sm shadow-sm transition">
                    Masuk ke ERP
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2.5">Demo Cepat (Pilih Role)</div>
                <div class="grid grid-cols-1 gap-1.5">
                    @foreach($demoUsers as $du)
                        @php
                            $dot = match($du->role) {
                                'admin' => 'bg-slate-800',
                                'purchasing' => 'bg-amber-500',
                                'manager' => 'bg-amber-600',
                                'warehouse' => 'bg-emerald-500',
                                'sales' => 'bg-blue-600',
                                default => 'bg-slate-400',
                            };
                        @endphp
                        <form action="{{ route('login.demo', $du) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="w-full text-left px-3 py-2 rounded-lg border border-slate-200 hover:border-blue-500 hover:bg-blue-50/50 transition flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-2 h-2 rounded-full {{ $dot }} shrink-0"></span>
                                    <div>
                                        <div class="text-xs font-semibold text-slate-800">{{ $du->roleLabel() }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $du->name }}</div>
                                    </div>
                                </div>
                                <span class="text-[11px] font-mono text-slate-400">{{ $du->location?->code }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</body>
</html>
