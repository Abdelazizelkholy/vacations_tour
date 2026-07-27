<section class="relative overflow-hidden text-white bg-cover bg-center min-h-[55vh] md:min-h-[70vh] flex items-center pb-16"
         style="background-image: linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.45)), url('https://upload.wikimedia.org/wikipedia/commons/b/b0/Nuweiba%2C_Beach%2C_Red_Sea%2C_Sinai%2C_Egypt.jpg');">

    <svg class="absolute bottom-0 left-0 w-full text-white/5" viewBox="0 0 1440 120" fill="currentColor" preserveAspectRatio="none">
        <path d="M0,64 C240,120 480,0 720,32 C960,64 1200,120 1440,64 L1440,120 L0,120 Z"/>
    </svg>

    <div class="relative w-full max-w-7xl mx-auto px-6 text-center md:text-right">
        <h1 class="text-4xl md:text-5xl font-black drop-shadow">اكتشف مصر</h1>
        <p class="mt-4 text-xl md:text-2xl italic font-semibold text-amber-300 drop-shadow">مش بنبيع رحلة... بنصنع ذكريات</p>
        <p class="mt-3 text-lg text-blue-100 drop-shadow">استكشف أفضل الفنادق والباقات مع Vacations.</p>

        <div class="mt-10 max-w-3xl mx-auto md:mx-0 bg-white rounded-2xl shadow-2xl p-2 flex flex-col md:flex-row md:items-stretch gap-2 md:gap-0">
            <div class="flex-[2] flex items-center gap-2 px-3 py-2">
                <x-heroicon-o-map-pin class="w-5 h-5 text-gray-400 shrink-0" />
                <div class="flex-1 text-right">
                    <label for="heroSearch" class="block text-[10px] text-gray-400">الوجهة أو الفندق</label>
                    <input type="text" id="heroSearch" oninput="applyFilters()" placeholder="ابحث عن وجهة أو اسم فندق..."
                           class="w-full outline-none text-gray-800 text-right bg-transparent">
                </div>
            </div>

            <div class="hidden md:block w-px bg-gray-200 my-2"></div>
            <div class="md:hidden h-px bg-gray-200"></div>

            <div class="flex-1 flex items-center gap-2 px-3 py-2">
                <x-heroicon-o-calendar class="w-5 h-5 text-gray-400 shrink-0" />
                <div class="flex-1">
                    <label for="heroDateFrom" class="block text-[10px] text-gray-400">من</label>
                    <input type="date" id="heroDateFrom" onchange="syncHeroDates()"
                           class="w-full outline-none text-gray-800 bg-transparent">
                </div>
            </div>

            <div class="hidden md:block w-px bg-gray-200 my-2"></div>
            <div class="md:hidden h-px bg-gray-200"></div>

            <div class="flex-1 flex items-center gap-2 px-3 py-2">
                <div class="flex-1">
                    <label for="heroDateTo" class="block text-[10px] text-gray-400">إلى</label>
                    <input type="date" id="heroDateTo" onchange="syncHeroDates()"
                           class="w-full outline-none text-gray-800 bg-transparent">
                </div>
            </div>

            <button type="button" onclick="document.getElementById('packages').scrollIntoView({ behavior: 'smooth' })"
                    class="bg-[#283575] text-white px-6 py-3 rounded-xl font-bold hover:bg-blue-900 transition flex items-center justify-center gap-2">
                <x-heroicon-o-magnifying-glass class="w-5 h-5" />
                بحث
            </button>
        </div>
    </div>

    <a href="https://commons.wikimedia.org/wiki/File:Nuweiba,_Beach,_Red_Sea,_Sinai,_Egypt.jpg"
       target="_blank" rel="noopener"
       class="absolute bottom-2 left-3 text-[10px] text-white/60 hover:text-white/90 transition">
        Photo: Vyacheslav Argenberg (CC BY 4.0)
    </a>
</section>
