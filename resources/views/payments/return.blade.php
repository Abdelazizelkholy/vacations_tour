@extends('layouts.app')

@section('title', __('نتيجة الدفع').' - Vacations Tours')

@section('content')

    <section class="max-w-lg mx-auto px-6 py-20 text-center">
        @if($checkoutUnavailable ?? false)
            <div class="w-16 h-16 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto mb-6">
                <x-heroicon-o-exclamation-triangle class="w-10 h-10" />
            </div>
            <h1 class="text-2xl font-black text-gray-800 mb-3">{{ __('الدفع الأونلاين مش متاح دلوقتي') }}</h1>
            <p class="text-gray-500">{{ __('متقلقش، حجزك رقم #:id اتسجل عندنا. هنتواصل معاك على :phone عشان نكمل الدفع.', ['id' => $booking->id, 'phone' => $booking->phone_number]) }}</p>
            <a href="{{ route('payments.initiate', $booking) }}" class="inline-block mt-6 text-[#0071C2] font-bold hover:underline">
                {{ __('حاول تاني') }}
            </a>
        @elseif($booking->payment_status === 'paid')
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-6">
                <x-heroicon-o-check-circle class="w-10 h-10" />
            </div>
            <h1 class="text-2xl font-black text-gray-800 mb-3">{{ __('تم الدفع بنجاح!') }}</h1>
            <p class="text-gray-500">{{ __('شكرًا لك، تم استلام دفعتك وسيتواصل معك فريقنا قريبًا لتأكيد الحجز.') }}</p>
        @elseif($booking->payment_status === 'failed')
            <div class="w-16 h-16 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-6">
                <x-heroicon-o-x-circle class="w-10 h-10" />
            </div>
            <h1 class="text-2xl font-black text-gray-800 mb-3">{{ __('لم تكتمل عملية الدفع') }}</h1>
            <p class="text-gray-500">{{ __('حدث خطأ أثناء الدفع، ممكن تحاول تاني أو تتواصل معنا وهنساعدك تكمل الحجز.') }}</p>
        @else
            <div class="w-16 h-16 rounded-full bg-[#F2F4F7] text-[#0071C2] flex items-center justify-center mx-auto mb-6">
                <x-heroicon-o-clock class="w-10 h-10" />
            </div>
            <h1 class="text-2xl font-black text-gray-800 mb-3">{{ __('جاري تأكيد الدفع') }}</h1>
            <p class="text-gray-500">{{ __('استلمنا طلبك وبنتأكد من عملية الدفع، هيوصلك تأكيد قريبًا.') }}</p>
        @endif

        <a href="{{ route('home') }}" class="inline-block mt-8 bg-[#0071C2] text-white px-8 py-3 rounded-xl font-bold hover:bg-[#00499D] transition">
            {{ __('الرئيسية') }}
        </a>
    </section>

@endsection
