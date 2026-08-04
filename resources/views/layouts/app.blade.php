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
<body class="bg-gray-50 text-gray-800 antialiased min-h-screen flex flex-col">

<header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-gray-100 shadow-sm">
    <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
        <a href="{{ route('home') }}" class="text-2xl font-black text-[#283575] tracking-tight">
            VACATIONS
            <span class="block text-xs font-normal italic text-gray-500">{{ __('Enjoy the journey') }}</span>
        </a>

        <nav class="hidden md:flex gap-8 font-semibold text-gray-700">
            <a href="{{ route('home') }}" class="hover:text-[#283575] transition">{{ __('الرئيسية') }}</a>
            <a href="{{ route('home') }}#packages" class="hover:text-[#283575] transition">{{ __('الباقات') }}</a>
            <a href="{{ route('contact.index') }}" class="hover:text-[#283575] transition">{{ __('اتصل بنا') }}</a>
        </nav>

        <div class="flex items-center gap-3">
            <div class="flex items-center border border-gray-200 rounded-full overflow-hidden text-xs font-bold">
                <a href="{{ route('lang.switch', 'ar') }}"
                   class="px-3 py-1.5 transition {{ app()->getLocale() === 'ar' ? 'bg-[#283575] text-white' : 'text-gray-500 hover:bg-gray-50' }}">
                    عربي
                </a>
                <a href="{{ route('lang.switch', 'en') }}"
                   class="px-3 py-1.5 transition {{ app()->getLocale() === 'en' ? 'bg-[#283575] text-white' : 'text-gray-500 hover:bg-gray-50' }}">
                    EN
                </a>
            </div>

            <a href="https://wa.me/201000000000" target="_blank" rel="noopener"
               class="bg-[#283575] text-white px-5 py-2.5 rounded-full font-bold shadow hover:bg-blue-900 transition text-sm">
                {{ __('تواصل معنا') }}
            </a>
        </div>
    </div>
</header>

<main class="flex-grow">
    @yield('content')
</main>

<footer class="bg-[#283575] text-white py-8 border-t">
    <div class="max-w-7xl mx-auto px-6 text-center text-sm text-gray-300 space-y-2">
        <p>&copy; {{ date('Y') }} Vacations. {{ __('All rights reserved.') }}</p>
        <p class="text-xs text-gray-400">
            {{ __('Stock photos:') }} Vyacheslav Argenberg, Ahmed Elkastawy —
            {{ __('via') }}
            <a href="https://commons.wikimedia.org" target="_blank" rel="noopener" class="underline hover:text-white">Wikimedia Commons</a>
            (CC BY 4.0 / CC BY-SA 3.0)
        </p>
    </div>
</footer>

</body>
</html>
