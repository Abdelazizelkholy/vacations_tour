<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Vacations Tours')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        window.currentLocale = '{{ app()->getLocale() }}';

        window.t = function (value) {
            if (value === null || typeof value !== 'object') {
                return value;
            }
            return value[window.currentLocale] ?? value.ar ?? Object.values(value)[0] ?? '';
        };
    </script>
</head>
<body class="bg-[#E0F2FE] text-gray-800 antialiased min-h-screen flex flex-col">

<header class="sticky top-0 z-50 bg-[#F0F9FF]/90 backdrop-blur-md border-b border-[#BAE6FD]">
    <div class="max-w-7xl mx-auto px-6 h-20 flex justify-between items-center gap-4">
        <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
            <span class="flex items-center justify-center w-10 h-10 rounded-full bg-[#0284C7] text-white">
                <x-heroicon-o-map class="w-5 h-5" />
            </span>
            <span class="leading-tight">
                <span class="block text-xl font-black text-[#0284C7] tracking-tight">VACATIONS</span>
                <span class="block text-[11px] font-medium italic text-[#4A6B85]">{{ __('Enjoy the journey') }}</span>
            </span>
        </a>

        <nav class="hidden md:flex items-center gap-1 font-semibold text-gray-600">
            <a href="{{ route('home') }}" class="relative px-4 py-2 rounded-full hover:text-[#0284C7] hover:bg-[#E0F2FE] transition">{{ __('الرئيسية') }}</a>
            <a href="{{ route('home') }}#packages" class="relative px-4 py-2 rounded-full hover:text-[#0284C7] hover:bg-[#E0F2FE] transition">{{ __('الباقات') }}</a>
            <a href="{{ route('contact.index') }}" class="relative px-4 py-2 rounded-full hover:text-[#0284C7] hover:bg-[#E0F2FE] transition">{{ __('اتصل بنا') }}</a>
        </nav>

        <div class="hidden md:flex items-center gap-3 shrink-0">
            <div class="flex items-center border border-[#BAE6FD] rounded-full overflow-hidden text-xs font-bold bg-white">
                <a href="{{ route('lang.switch', 'ar') }}"
                   class="px-3 py-1.5 transition {{ app()->getLocale() === 'ar' ? 'bg-[#0284C7] text-white' : 'text-gray-500 hover:bg-[#E0F2FE]' }}">
                    عربي
                </a>
                <a href="{{ route('lang.switch', 'en') }}"
                   class="px-3 py-1.5 transition {{ app()->getLocale() === 'en' ? 'bg-[#0284C7] text-white' : 'text-gray-500 hover:bg-[#E0F2FE]' }}">
                    EN
                </a>
            </div>

            <a href="https://wa.me/201000000000" target="_blank" rel="noopener"
               class="flex items-center gap-2 bg-[#0284C7] text-white px-5 py-2.5 rounded-full font-bold shadow hover:bg-[#0369A1] transition text-sm">
                <x-heroicon-o-chat-bubble-left-right class="w-4 h-4" />
                {{ __('تواصل معنا') }}
            </a>
        </div>

        <button type="button" onclick="document.getElementById('mobileMenu').classList.toggle('hidden')"
                class="md:hidden flex items-center justify-center w-10 h-10 rounded-full border border-[#BAE6FD] text-[#0284C7]">
            <x-heroicon-o-bars-3 class="w-6 h-6" />
        </button>
    </div>

    <div id="mobileMenu" class="hidden md:hidden border-t border-[#BAE6FD] bg-[#F0F9FF] px-6 py-4 space-y-3">
        <nav class="flex flex-col gap-1 font-semibold text-gray-700">
            <a href="{{ route('home') }}" class="px-3 py-2 rounded-lg hover:bg-[#E0F2FE] hover:text-[#0284C7] transition">{{ __('الرئيسية') }}</a>
            <a href="{{ route('home') }}#packages" class="px-3 py-2 rounded-lg hover:bg-[#E0F2FE] hover:text-[#0284C7] transition">{{ __('الباقات') }}</a>
            <a href="{{ route('contact.index') }}" class="px-3 py-2 rounded-lg hover:bg-[#E0F2FE] hover:text-[#0284C7] transition">{{ __('اتصل بنا') }}</a>
        </nav>

        <div class="flex items-center justify-between gap-3 pt-2 border-t border-[#BAE6FD]">
            <div class="flex items-center border border-[#BAE6FD] rounded-full overflow-hidden text-xs font-bold bg-white">
                <a href="{{ route('lang.switch', 'ar') }}"
                   class="px-3 py-1.5 transition {{ app()->getLocale() === 'ar' ? 'bg-[#0284C7] text-white' : 'text-gray-500' }}">
                    عربي
                </a>
                <a href="{{ route('lang.switch', 'en') }}"
                   class="px-3 py-1.5 transition {{ app()->getLocale() === 'en' ? 'bg-[#0284C7] text-white' : 'text-gray-500' }}">
                    EN
                </a>
            </div>

            <a href="https://wa.me/201000000000" target="_blank" rel="noopener"
               class="flex items-center gap-2 bg-[#0284C7] text-white px-4 py-2 rounded-full font-bold shadow text-sm">
                <x-heroicon-o-chat-bubble-left-right class="w-4 h-4" />
                {{ __('تواصل معنا') }}
            </a>
        </div>
    </div>
</header>

<main class="flex-grow">
    @yield('content')
</main>

<footer class="bg-[#0C4A6E] text-white py-8 border-t">
    <div class="max-w-7xl mx-auto px-6 text-center text-sm text-gray-300 space-y-2">
        <p>&copy; {{ date('Y') }} Vacations. {{ __('All rights reserved.') }}</p>
        <p class="text-xs text-gray-400">
            {{ __('Stock photos:') }} Vyacheslav Argenberg, Ahmed Elkastawy, HassanKamel52, Roland Unger, Amada44 —
            {{ __('via') }}
            <a href="https://commons.wikimedia.org" target="_blank" rel="noopener" class="underline hover:text-white">Wikimedia Commons</a>
            (CC BY 4.0 / CC BY-SA 3.0 / CC BY-SA 4.0)
        </p>
    </div>
</footer>

</body>
</html>
