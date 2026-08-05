<?php

namespace Tests\Feature;

use App\Models\PastTrip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_past_trip_pages_render_with_slug(): void
    {
        $user = User::factory()->create();

        $trip = PastTrip::create([
            'slug' => 'test-trip',
            'destination' => ['ar' => 'دهب', 'en' => 'Dahab'],
            'trip_date' => '2026-03-05',
            'participants_count' => 10,
            'image' => 'packages/sea.jpg',
            'is_active' => true,
        ]);

        $this->actingAs($user);

        $this->get('/admin/past-trips')->assertSuccessful();
        $this->get('/admin/past-trips/create')->assertSuccessful();
        $this->get("/admin/past-trips/{$trip->id}/edit")->assertSuccessful();

        $this->get(route('past-trips.show', $trip))->assertSuccessful();
    }
}
