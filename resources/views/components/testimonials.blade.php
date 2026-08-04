@php
    $testimonials = [
        [
            'initial' => 'س',
            'name' => 'سارة أحمد',
            'title' => 'تنظيم ممتاز',
            'text' => 'من أول ما حجزت لحد ما رجعت، كل حاجة كانت متظبطة. الفريق متابع معايا خطوة بخطوة والفندق كان زي المتفق عليه بالظبط.',
        ],
        [
            'initial' => 'م',
            'name' => 'محمد علي',
            'title' => 'رحلة تستاهل',
            'text' => 'قضينا وقت جميل جدًا، البرنامج كان متنوع ومريح ومفيش أي تأخير أو مفاجآت. هرشح Vacations لأي حد عايز يسافر من غير قلق.',
        ],
        [
            'initial' => 'ي',
            'name' => 'ياسمين خالد',
            'title' => 'خدمة عملاء ممتازة',
            'text' => 'كل استفسار كان بيترد عليه بسرعة، والحجز كان سهل جدًا. الرحلة نفسها كانت أحلى من التوقعات.',
        ],
    ];
@endphp

<section class="py-20">
    <div class="max-w-6xl mx-auto px-6">
        <div class="bg-[#FAF6EC] rounded-3xl shadow-sm p-8 md:p-12">
            <h2 class="text-2xl md:text-3xl font-black text-center text-[#A0522D] mb-4">{{ __('ليه تختار Vacations؟') }}</h2>
            <p class="max-w-3xl mx-auto text-center text-gray-600 leading-relaxed mb-10">
                {{ __('بنؤمن إن الرحلة الحلوة مش بس وجهة، دي تجربة كاملة من لحظة الحجز لحد ما ترجع محمّل بالذكريات. فريقنا بيتابع كل تفصيلة، من اختيار الفنادق لحد التنظيم يوم بيوم، عشان تستمتع من غير أي هم.') }}
            </p>

            <div class="grid md:grid-cols-3 gap-6">
                @foreach($testimonials as $testimonial)
                    <div class="bg-white rounded-2xl shadow-sm p-6 flex flex-col">
                        <div class="flex items-center gap-1 text-amber-400 mb-3">
                            @for ($i = 0; $i < 5; $i++)
                                <x-heroicon-s-star class="w-4 h-4" />
                            @endfor
                        </div>

                        <h3 class="font-bold text-gray-800 mb-2">{{ __($testimonial['title']) }}</h3>
                        <p class="text-sm text-gray-500 leading-relaxed flex-grow">{{ __($testimonial['text']) }}</p>

                        <div class="flex items-center gap-3 mt-5 pt-5 border-t border-gray-100">
                            <span class="w-10 h-10 rounded-full bg-[#A0522D] text-white flex items-center justify-center font-bold shrink-0">
                                {{ $testimonial['initial'] }}
                            </span>
                            <span class="font-semibold text-gray-800 text-sm">{{ __($testimonial['name']) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
