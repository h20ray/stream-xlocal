<?php

namespace Database\Factories;

use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'contact',
            'status' => 'new',
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'message' => fake()->paragraph(),
        ];
    }

    /**
     * Indicate the inquiry is a Pro upgrade request.
     */
    public function proRequest(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'pro_request',
            'station_name' => fake()->company().' Radio',
        ]);
    }

    /**
     * Indicate the inquiry is a station submission from a radio owner.
     */
    public function stationSubmission(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'station_submission',
            'station_name' => fake()->company().' Radio',
            'stream_url' => 'https://stream.example.com/live',
            'meta' => [
                'reachable' => true,
                'server' => 'icecast',
                'provider_hint' => 'icecast',
                'stream_type' => 'icy',
                'codec' => 'aac',
                'bitrate' => 128,
                'detected_name' => 'Example Radio',
                'is_hls' => false,
            ],
        ]);
    }
}
