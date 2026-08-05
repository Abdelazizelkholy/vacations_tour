<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class TestimonialSeeder extends Seeder
{
    public function run(): void
    {
        $testimonials = [
            [
                'name' => 'سارة أحمد',
                'sort_order' => 1,
                'rating' => 5,
                'category' => Testimonial::CATEGORY_HOTEL,
                'review' => [
                    'ar' => 'من أول ما حجزت لحد ما رجعت، كل حاجة كانت متظبطة. الفريق متابع معايا خطوة بخطوة والفندق كان زي المتفق عليه بالظبط.',
                    'en' => 'From the moment I booked until I got back, everything was on point. The team followed up with me every step, and the hotel was exactly as agreed.',
                ],
            ],
            [
                'name' => 'محمد علي',
                'sort_order' => 2,
                'rating' => 5,
                'category' => Testimonial::CATEGORY_GROUP_TRIP,
                'review' => [
                    'ar' => 'قضينا وقت جميل جدًا، البرنامج كان متنوع ومريح ومفيش أي تأخير أو مفاجآت. هرشح Vacations لأي حد عايز يسافر من غير قلق.',
                    'en' => "We had a wonderful time, the itinerary was varied and comfortable with no delays or surprises. I'd recommend Vacations to anyone who wants to travel worry-free.",
                ],
            ],
            [
                'name' => 'ياسمين خالد',
                'sort_order' => 3,
                'rating' => 4,
                'category' => Testimonial::CATEGORY_HOTEL,
                'review' => [
                    'ar' => 'كل استفسار كان بيترد عليه بسرعة، والحجز كان سهل جدًا. الرحلة نفسها كانت أحلى من التوقعات.',
                    'en' => 'Every question was answered quickly, and booking was very easy. The trip itself was even better than expected.',
                ],
            ],
            [
                'name' => 'أحمد فتحي',
                'sort_order' => 4,
                'rating' => 5,
                'category' => Testimonial::CATEGORY_GROUP_TRIP,
                'review' => [
                    'ar' => 'أول رحلة ليا مع Vacations ومش هتكون الأخيرة، التنظيم كان احترافي والمرشدين كانوا متعاونين جدًا طول الرحلة.',
                    'en' => 'My first trip with Vacations and definitely not the last — the organization was professional and the guides were very helpful throughout.',
                ],
            ],
        ];

        foreach ($testimonials as $testimonial) {
            Testimonial::updateOrCreate(
                ['name' => $testimonial['name']],
                $testimonial + ['is_active' => true]
            );
        }
    }
}
