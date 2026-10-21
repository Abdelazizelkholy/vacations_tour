@extends('layouts.app')

@section('title', __('بيانات التحويل').' - Vacations Tours')

@section('content')

    <section class="max-w-2xl mx-auto px-6 py-12">

        <div class="bg-white rounded-2xl shadow-lg p-6 md:p-8">

            <div class="text-center mb-6">
                <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-4">
                    <x-heroicon-o-check-circle class="w-9 h-9" />
                </div>
                <h1 class="text-2xl font-black text-gray-800">{{ __('تم استلام حجزك رقم #:id', ['id' => $booking->id]) }}</h1>
                <p class="text-gray-500 mt-1">{{ t($booking->package->title) }}</p>
            </div>

            <div class="bg-[#F2F4F7] rounded-xl p-4 mb-6 text-sm space-y-1">
                @if($booking->hotel)
                    <div class="flex justify-between"><span class="text-gray-500">{{ __('الفندق') }}</span><span class="font-semibold">{{ t($booking->hotel->name) }}</span></div>
                @endif
                @if($booking->trip_date)
                    <div class="flex justify-between"><span class="text-gray-500">{{ __('موعد الرحلة') }}</span><span class="font-semibold">{{ $booking->trip_date->translatedFormat('d M Y') }}</span></div>
                @endif
                <div class="flex justify-between"><span class="text-gray-500">{{ __('طريقة الدفع') }}</span><span class="font-semibold">{{ \App\Support\PaymentOptions::label($booking->payment_method) }}</span></div>
                <div class="flex justify-between items-center border-t border-gray-300 pt-2 mt-2">
                    <span class="font-bold text-gray-700">{{ __('المبلغ المطلوب تحويله') }}</span>
                    <span class="text-2xl font-black text-[#0071C2]">{{ number_format($booking->estimated_total) }} EGP</span>
                </div>
            </div>

            @if($booking->payment_status === 'paid')
                <div class="bg-emerald-100 text-emerald-800 rounded-xl p-4 text-center font-bold">
                    {{ __('تم تأكيد الدفع، شكرًا لك! هنتواصل معاك قريبًا بتفاصيل الرحلة.') }}
                </div>
            @else
                @if(empty($details) && ! $instapayLink)
                    <div class="bg-[#F2F4F7] rounded-xl p-4 mb-4 text-sm text-gray-700">
                        {{ __('هنتواصل معاك على :phone ونبعتلك بيانات التحويل.', ['phone' => $booking->phone_number]) }}
                    </div>
                @else
                    <h2 class="font-bold text-lg mb-3">{{ __('حوّل المبلغ على:') }}</h2>
                @endif

                <div class="border rounded-xl divide-y mb-4 {{ empty($details) ? 'hidden' : '' }}">
                    @foreach($details as $label => $value)
                        <div class="flex items-center justify-between gap-3 p-3">
                            <div>
                                <div class="text-xs text-gray-500">{{ $label }}</div>
                                <div class="font-bold text-gray-800 break-all" dir="ltr">{{ $value }}</div>
                            </div>
                            <button type="button" onclick="copyValue(this, @js($value))"
                                    class="shrink-0 text-sm text-[#0071C2] border border-[#0071C2] rounded-lg px-3 py-1 hover:bg-[#F2F4F7]">
                                {{ __('نسخ') }}
                            </button>
                        </div>
                    @endforeach
                </div>

                @if($instapayLink)
                    <a href="{{ $instapayLink }}" target="_blank" rel="noopener"
                       class="block text-center bg-[#5B2D90] hover:bg-[#4A2475] text-white py-3 rounded-lg font-bold mb-4">
                        {{ __('ادفع بإنستاباي') }}
                    </a>
                @endif

                <ol class="list-decimal ps-5 text-sm text-gray-600 space-y-1 mb-4">
                    <li>{{ __('حوّل المبلغ المطلوب بالظبط.') }}</li>
                    <li>{{ __('اكتب رقم الحجز #:id في ملاحظات التحويل لو ينفع.', ['id' => $booking->id]) }}</li>
                    <li>{{ __('ارفع صورة إيصال التحويل هنا تحت، وهنأكد حجزك بعد المراجعة.') }}</li>
                </ol>

                @if($note)
                    <div class="bg-amber-50 text-amber-800 text-sm rounded-lg p-3 mb-6 whitespace-pre-line">{{ $note }}</div>
                @endif

                @if(session('receipt_uploaded') || $booking->payment_receipt)
                    <div class="bg-emerald-50 text-emerald-800 rounded-lg p-3 mb-4 text-sm">
                        <x-heroicon-o-check class="w-4 h-4 inline" />
                        {{ __('استلمنا إيصال التحويل وجاري مراجعته. تقدر ترفع إيصال تاني لو محتاج تغيّره.') }}
                    </div>
                @endif

                <form method="POST" action="{{ URL::signedRoute('bookings.payment.receipt', $booking) }}" enctype="multipart/form-data"
                      class="border-2 border-dashed rounded-xl p-4">
                    @csrf
                    <label class="block font-semibold mb-2">{{ __('إيصال التحويل') }}</label>
                    <input type="file" name="receipt" accept="image/*,application/pdf" required
                           class="w-full text-sm mb-3 file:me-3 file:border-0 file:rounded-lg file:bg-[#F2F4F7] file:px-4 file:py-2 file:font-semibold">
                    @error('receipt')
                        <p class="text-sm text-red-600 mb-3">{{ $message }}</p>
                    @enderror
                    <button class="bg-[#0071C2] hover:bg-[#00499D] text-white w-full py-3 rounded-lg font-bold">
                        {{ __('ارفع الإيصال') }}
                    </button>
                </form>

                <p class="text-xs text-gray-400 text-center mt-4">{{ __('احتفظ برابط الصفحة دي عشان ترجع ترفع الإيصال في أي وقت.') }}</p>
            @endif
        </div>
    </section>

    <script>
        function copyValue(button, value) {
            navigator.clipboard.writeText(value).then(() => {
                const original = button.textContent;
                button.textContent = @json(__('تم النسخ'));
                setTimeout(() => button.textContent = original, 1500);
            });
        }
    </script>

@endsection
