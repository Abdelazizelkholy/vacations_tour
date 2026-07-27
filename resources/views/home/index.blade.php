@extends('layouts.app')

@section('title', 'Vacations Tours - اكتشف مصر')

@section('content')

    <x-hero />

    <section id="packages" class="max-w-7xl mx-auto px-6 py-20">
        <div class="grid md:grid-cols-4 gap-8">

            <x-category-section :categories="$categories" />

            <div class="md:col-span-3">
                <h2 id="packagesHeading" class="text-3xl md:text-4xl font-black mb-8">باقات مميزة</h2>

                <p id="noPackagesMessage" class="hidden text-center text-gray-500">لا توجد باقات تطابق البحث الحالي.</p>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-8">
                    @foreach($packages as $package)
                        <div class="package-item"
                             data-category="{{ $package->category->slug }}"
                             data-featured="{{ $package->is_featured ? '1' : '0' }}"
                             data-price="{{ $package->price }}"
                             data-destination="{{ Str::lower($package->destination) }}">
                            <x-package-card :package="$package" />
                        </div>
                    @endforeach
                </div>

                <div id="pagination" class="hidden items-center justify-center gap-4 mt-10">
                    <button id="prevPageBtn" onclick="goToPage(-1)"
                            class="px-4 py-2 rounded-lg border border-gray-300 font-semibold hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent">
                        السابق
                    </button>
                    <span id="pageIndicator" class="text-sm text-gray-600"></span>
                    <button id="nextPageBtn" onclick="goToPage(1)"
                            class="px-4 py-2 rounded-lg border border-gray-300 font-semibold hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent">
                        التالي
                    </button>
                </div>
            </div>

        </div>
    </section>

    <x-travel-memories :images="$memoryImages" />

    <section class="bg-white py-20">
        <div class="max-w-7xl mx-auto px-6">
            <h2 class="text-3xl md:text-4xl font-black text-center mb-12">لماذا تختارنا</h2>

            <div class="grid md:grid-cols-3 gap-8 text-center">
                <div>
                    <span class="text-4xl block mb-4">💰</span>
                    <h3 class="font-bold text-xl mb-2">أفضل الأسعار</h3>
                    <p class="text-gray-500">باقات مضمونة بأفضل قيمة مقابل السعر.</p>
                </div>
                <div>
                    <span class="text-4xl block mb-4">🛎️</span>
                    <h3 class="font-bold text-xl mb-2">دعم على مدار الساعة</h3>
                    <p class="text-gray-500">فريقنا جاهز لمساعدتك قبل وأثناء رحلتك.</p>
                </div>
                <div>
                    <span class="text-4xl block mb-4">✅</span>
                    <h3 class="font-bold text-xl mb-2">حجز موثوق</h3>
                    <p class="text-gray-500">تأكيد سريع ومتابعة شخصية لكل حجز.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-20">
        <div class="max-w-3xl mx-auto px-6 text-center">
            <h2 class="text-3xl md:text-4xl font-black mb-4">لديك استفسار؟</h2>
            <p class="text-gray-500 mb-8">تواصل معنا وسنساعدك في اختيار رحلتك القادمة.</p>
            <a href="{{ route('contact.index') }}"
               class="inline-block bg-[#283575] text-white px-8 py-3 rounded-xl font-bold hover:bg-blue-900 transition">
                اتصل بنا
            </a>
        </div>
    </section>

    <x-booking-modal />

    <script>
        const categoryNames = {
            @foreach($categories as $category)
                '{{ $category->slug }}': '{{ addslashes($category->name) }}',
            @endforeach
        };

        const PACKAGES_PER_PAGE = 6;

        let selectedCategory = new URLSearchParams(window.location.search).get('category') ?? '';
        let currentPage = 1;

        function updateActiveCategoryUI() {
            document.getElementById('packagesHeading').textContent = selectedCategory
                ? `${categoryNames[selectedCategory] ?? ''} - الباقات`
                : 'باقات مميزة';

            document.querySelectorAll('[data-category-card]').forEach((card) => {
                const isActive = card.dataset.categoryCard === selectedCategory;
                card.classList.toggle('border-[#283575]', isActive);
                card.classList.toggle('ring-2', isActive);
                card.classList.toggle('ring-[#283575]/30', isActive);
                card.classList.toggle('bg-[#283575]/5', isActive);
            });
        }

        function getFilteredItems() {
            const priceRange = document.getElementById('priceFilter').value;
            const destinationQuery = document.getElementById('destinationFilter').value.trim().toLowerCase();
            const anyFilterActive = selectedCategory !== '' || priceRange !== '' || destinationQuery !== '';

            return Array.from(document.querySelectorAll('.package-item')).filter((item) => {
                if (!anyFilterActive) {
                    return item.dataset.featured === '1';
                }

                const matchesCategory = selectedCategory === '' || item.dataset.category === selectedCategory;

                const price = parseFloat(item.dataset.price);
                let matchesPrice = true;
                if (priceRange === 'under-3000') matchesPrice = price < 3000;
                else if (priceRange === '3000-6000') matchesPrice = price >= 3000 && price <= 6000;
                else if (priceRange === 'over-6000') matchesPrice = price > 6000;

                const matchesDestination = destinationQuery === '' || item.dataset.destination.includes(destinationQuery);

                return matchesCategory && matchesPrice && matchesDestination;
            });
        }

        function renderPackages() {
            const allItems = Array.from(document.querySelectorAll('.package-item'));
            const filtered = getFilteredItems();
            const totalPages = Math.max(1, Math.ceil(filtered.length / PACKAGES_PER_PAGE));
            currentPage = Math.min(Math.max(currentPage, 1), totalPages);

            const pageStart = (currentPage - 1) * PACKAGES_PER_PAGE;
            const pageItems = filtered.slice(pageStart, pageStart + PACKAGES_PER_PAGE);

            allItems.forEach((item) => {
                item.classList.toggle('hidden', !pageItems.includes(item));
            });

            document.getElementById('noPackagesMessage').classList.toggle('hidden', filtered.length > 0);

            const pagination = document.getElementById('pagination');
            pagination.classList.toggle('hidden', totalPages <= 1);
            pagination.classList.toggle('flex', totalPages > 1);
            document.getElementById('pageIndicator').textContent = `صفحة ${currentPage} من ${totalPages}`;
            document.getElementById('prevPageBtn').disabled = currentPage <= 1;
            document.getElementById('nextPageBtn').disabled = currentPage >= totalPages;
        }

        function applyFilters() {
            currentPage = 1;
            renderPackages();
        }

        function goToPage(delta) {
            currentPage += delta;
            renderPackages();
        }

        function selectCategory(slug) {
            selectedCategory = slug;
            updateActiveCategoryUI();
            applyFilters();
            document.getElementById('packages').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        updateActiveCategoryUI();
        applyFilters();
    </script>

@endsection
