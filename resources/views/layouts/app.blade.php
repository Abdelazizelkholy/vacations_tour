<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Vacations Tours')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-800 antialiased min-h-screen flex flex-col">

<header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-gray-100 shadow-sm">
    <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
        <a href="{{ route('home') }}" class="text-2xl font-black text-[#283575] tracking-tight">
            VACATIONS
            <span class="block text-xs font-normal italic text-gray-500">Enjoy the journey</span>
        </a>

        <nav class="hidden md:flex gap-8 font-semibold text-gray-700">
            <a href="{{ route('home') }}" class="hover:text-[#283575] transition">الرئيسية</a>
            <a href="{{ route('home') }}#packages" class="hover:text-[#283575] transition">الباقات</a>
            <a href="{{ route('contact.index') }}" class="hover:text-[#283575] transition">اتصل بنا</a>
        </nav>

        <a href="https://wa.me/201000000000" target="_blank" rel="noopener"
           class="bg-[#283575] text-white px-5 py-2.5 rounded-full font-bold shadow hover:bg-blue-900 transition text-sm">
            تواصل معنا
        </a>
    </div>
</header>

<main class="flex-grow">
    @yield('content')
</main>

<footer class="bg-[#283575] text-white py-8 border-t">
    <div class="max-w-7xl mx-auto px-6 text-center text-sm text-gray-300 space-y-2">
        <p>&copy; {{ date('Y') }} Vacations. All rights reserved.</p>
        <p class="text-xs text-gray-400">
            Stock photos: Vyacheslav Argenberg, Ahmed Elkastawy — via
            <a href="https://commons.wikimedia.org" target="_blank" rel="noopener" class="underline hover:text-white">Wikimedia Commons</a>
            (CC BY 4.0 / CC BY-SA 3.0)
        </p>
    </div>
</footer>

</body>
</html>
