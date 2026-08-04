@extends('layouts.app')

@section('title', __('اتصل بنا').' - Vacations Tours')

@section('content')
    <div class="max-w-4xl mx-auto px-6 py-16">
        <div class="text-center mb-12 space-y-3">
            <h1 class="text-4xl font-extrabold text-[#A0522D]">{{ __('اتصل بنا') }}</h1>
            <p class="text-gray-500">{{ __('هل لديك أسئلة عن باقاتنا أو تحتاج رحلة مخصصة؟ أرسل لنا رسالة!') }}</p>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-300 text-green-800 p-4 rounded-xl mb-6 text-center font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl p-8 shadow-sm border border-gray-100">
            <form action="{{ route('contact.store') }}" method="POST" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="name" class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('الاسم بالكامل') }} *</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required
                               class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-[#A0522D] outline-none">
                        @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('البريد الإلكتروني') }} *</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" required
                               class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-[#A0522D] outline-none">
                        @error('email') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="phone" class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('رقم الهاتف') }}</label>
                        <input type="tel" name="phone" id="phone" value="{{ old('phone') }}"
                               class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-[#A0522D] outline-none">
                        @error('phone') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="subject" class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('الموضوع') }}</label>
                        <input type="text" name="subject" id="subject" value="{{ old('subject') }}"
                               class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-[#A0522D] outline-none">
                        @error('subject') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label for="message" class="block text-xs font-bold text-gray-700 uppercase mb-2">{{ __('الرسالة') }} *</label>
                    <textarea name="message" id="message" rows="5" required
                              class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-[#A0522D] outline-none">{{ old('message') }}</textarea>
                    @error('message') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <button type="submit" class="w-full bg-[#A0522D] text-white font-bold py-3.5 rounded-xl hover:bg-[#7C3F22] transition shadow-md">
                    {{ __('إرسال الرسالة') }}
                </button>
            </form>
        </div>
    </div>
@endsection
