@extends('layouts.app')

@section('title', __('Vacations Tours - اكتشف مصر'))

@section('content')

    <x-hero />

    <section id="packages" class="max-w-7xl mx-auto px-6 py-20">

        <div class="mb-10">
            <x-category-slider :categories="$categories" :featured-category="$featuredCategory" :day-use-category="$dayUseCategory" />
        </div>

        <h2 id="packagesHeading" class="text-3xl md:text-4xl font-black mb-6">{{ __('باقات مميزة') }}</h2>

        <x-category-section />

        <p id="noPackagesMessage" class="hidden text-center text-gray-500">{{ __('لا توجد باقات تطابق البحث الحالي.') }}</p>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($packages as $package)
                <div class="package-item"
                     data-category="{{ $package->category->slug }}"
                     data-featured="{{ $package->is_featured ? '1' : '0' }}"
                     data-price="{{ $package->price }}"
                     data-destination="{{ Str::lower(t($package->destination)) }}"
                     data-title="{{ Str::lower(t($package->title)) }}"
                     data-stars="{{ $package->stars ?? 0 }}"
                     data-aqua-park="{{ $package->has_aqua_park ? '1' : '0' }}"
                     data-all-inclusive="{{ $package->is_all_inclusive ? '1' : '0' }}"
                     data-beachfront="{{ $package->is_beachfront ? '1' : '0' }}"
                     data-kids-friendly="{{ $package->is_kids_friendly ? '1' : '0' }}"
                     data-day-use="{{ $package->is_day_use ? '1' : '0' }}"
                     data-schedule-dates="{{ collect($package->upcomingSchedules())->flatMap(fn ($s) => $s['dates'])->map(fn ($d) => $d->toDateString())->implode(',') }}">
                    <x-package-card :package="$package" />
                </div>
            @endforeach
        </div>

        <div id="pagination" class="hidden items-center justify-center gap-4 mt-10">
            <button id="prevPageBtn" onclick="goToPage(-1)"
                    class="px-4 py-2 rounded-lg border border-gray-300 font-semibold hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent">
                {{ __('السابق') }}
            </button>
            <span id="pageIndicator" class="text-sm text-gray-600"></span>
            <button id="nextPageBtn" onclick="goToPage(1)"
                    class="px-4 py-2 rounded-lg border border-gray-300 font-semibold hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent">
                {{ __('التالي') }}
            </button>
        </div>
    </section>

    <x-travel-memories :images="$memoryImages" />

    <x-past-trips :past-trips="$pastTrips" />

    <x-testimonials :testimonials="$testimonials" />

    <section class="bg-[#FFFFFF] py-20">
        <div class="max-w-7xl mx-auto px-6">
            <h2 class="text-3xl md:text-4xl font-black text-center mb-12">{{ __('لماذا تختارنا') }}</h2>

            <div class="grid md:grid-cols-3 gap-8 text-center">
                <div>
                    <span class="w-16 h-16 rounded-full bg-[#F2F4F7] flex items-center justify-center mx-auto mb-4">
                        <x-heroicon-o-banknotes class="w-8 h-8 text-[#0071C2]" />
                    </span>
                    <h3 class="font-bold text-xl mb-2">{{ __('أفضل الأسعار') }}</h3>
                    <p class="text-gray-500">{{ __('باقات مضمونة بأفضل قيمة مقابل السعر.') }}</p>
                </div>
                <div>
                    <span class="w-16 h-16 rounded-full bg-[#F2F4F7] flex items-center justify-center mx-auto mb-4">
                        <x-heroicon-o-chat-bubble-left-right class="w-8 h-8 text-[#0071C2]" />
                    </span>
                    <h3 class="font-bold text-xl mb-2">{{ __('دعم على مدار الساعة') }}</h3>
                    <p class="text-gray-500">{{ __('فريقنا جاهز لمساعدتك قبل وأثناء رحلتك.') }}</p>
                </div>
                <div>
                    <span class="w-16 h-16 rounded-full bg-[#F2F4F7] flex items-center justify-center mx-auto mb-4">
                        <x-heroicon-o-check-badge class="w-8 h-8 text-[#0071C2]" />
                    </span>
                    <h3 class="font-bold text-xl mb-2">{{ __('حجز موثوق') }}</h3>
                    <p class="text-gray-500">{{ __('تأكيد سريع ومتابعة شخصية لكل حجز.') }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-20">
        <div class="max-w-3xl mx-auto px-6 text-center">
            <h2 class="text-3xl md:text-4xl font-black mb-4">{{ __('لديك استفسار؟') }}</h2>
            <p class="text-gray-500 mb-8">{{ __('تواصل معنا وسنساعدك في اختيار رحلتك القادمة.') }}</p>
            <a href="{{ route('contact.index') }}"
               class="inline-block bg-[#0071C2] text-white px-8 py-3 rounded-xl font-bold hover:bg-[#00499D] transition">
                {{ __('اتصل بنا') }}
            </a>
        </div>
    </section>

    <x-booking-modal />

    <script>
        const categoryNames = {
            @foreach($categories as $category)
                '{{ $category->slug }}': '{{ addslashes(t($category->name)) }}',
            @endforeach
        };

        const PACKAGES_PER_PAGE = 6;
        const featuredHeading = @json($featuredCategory ? t($featuredCategory->name) : __('باقات مميزة'));
        const dayUseHeading = @json(($dayUseCategory ? t($dayUseCategory->name) : 'Day Use') . ' - ' . __('الباقات'));
        const pageIndicatorTemplate = @json(__('صفحة :current من :total'));
        const resultsCountTemplate = @json(__(':count باقة متاحة'));

        let selectedCategory = new URLSearchParams(window.location.search).get('category') ?? '';
        let currentPage = 1;

        function updateActiveCategoryUI() {
            document.getElementById('packagesHeading').textContent = selectedCategory === '__day_use__'
                ? dayUseHeading
                : (selectedCategory ? `${categoryNames[selectedCategory] ?? ''} - ${@json(__('الباقات'))}` : featuredHeading);

            document.querySelectorAll('[data-category-card]').forEach((card) => {
                const isActive = card.dataset.categoryCard === selectedCategory;
                card.classList.toggle('ring-2', isActive);
                card.classList.toggle('ring-[#0071C2]', isActive);
                card.classList.toggle('ring-offset-2', isActive);
                card.classList.toggle('bg-[#F2F4F7]', isActive);
            });
        }

        function syncHeroDates() {
            document.getElementById('dateFrom').value = document.getElementById('heroDateFrom').value;
            document.getElementById('dateTo').value = document.getElementById('heroDateTo').value;
            applyFilters();
        }

        function getFilteredItems() {
            const priceRange = document.getElementById('priceFilter').value;
            const minStars = parseInt(document.getElementById('starsFilter').value || '0', 10);
            const searchQuery = document.getElementById('heroSearch').value.trim().toLowerCase();
            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo = document.getElementById('dateTo').value;

            const amenities = {
                aquaPark: document.getElementById('amenity-aqua_park').checked,
                allInclusive: document.getElementById('amenity-all_inclusive').checked,
                beachfront: document.getElementById('amenity-beachfront').checked,
                kidsFriendly: document.getElementById('amenity-kids_friendly').checked,
            };

            const anyFilterActive = selectedCategory !== ''
                || priceRange !== ''
                || minStars > 0
                || searchQuery !== ''
                || dateFrom !== ''
                || dateTo !== ''
                || Object.values(amenities).some(Boolean);

            return Array.from(document.querySelectorAll('.package-item')).filter((item) => {
                if (!anyFilterActive) {
                    return item.dataset.featured === '1';
                }

                const matchesCategory = selectedCategory === '__day_use__'
                    ? item.dataset.dayUse === '1'
                    : (selectedCategory === '' || item.dataset.category === selectedCategory);

                const price = parseFloat(item.dataset.price);
                let matchesPrice = true;
                if (priceRange === 'under-3000') matchesPrice = price < 3000;
                else if (priceRange === '3000-6000') matchesPrice = price >= 3000 && price <= 6000;
                else if (priceRange === 'over-6000') matchesPrice = price > 6000;

                const matchesStars = minStars === 0 || parseInt(item.dataset.stars || '0', 10) >= minStars;

                const matchesSearch = searchQuery === ''
                    || item.dataset.destination.includes(searchQuery)
                    || item.dataset.title.includes(searchQuery);

                const matchesAmenities =
                    (!amenities.aquaPark || item.dataset.aquaPark === '1')
                    && (!amenities.allInclusive || item.dataset.allInclusive === '1')
                    && (!amenities.beachfront || item.dataset.beachfront === '1')
                    && (!amenities.kidsFriendly || item.dataset.kidsFriendly === '1');

                let matchesDate = true;
                if (dateFrom !== '' || dateTo !== '') {
                    const scheduleDates = item.dataset.scheduleDates ? item.dataset.scheduleDates.split(',') : [];
                    matchesDate = scheduleDates.some((date) => {
                        if (dateFrom !== '' && date < dateFrom) return false;
                        if (dateTo !== '' && date > dateTo) return false;
                        return true;
                    });
                }

                return matchesCategory && matchesPrice && matchesStars && matchesSearch && matchesAmenities && matchesDate;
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
            document.getElementById('resultsCount').textContent = resultsCountTemplate.replace(':count', filtered.length);

            const pagination = document.getElementById('pagination');
            pagination.classList.toggle('hidden', totalPages <= 1);
            pagination.classList.toggle('flex', totalPages > 1);
            document.getElementById('pageIndicator').textContent = pageIndicatorTemplate
                .replace(':current', currentPage)
                .replace(':total', totalPages);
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
