<?php

namespace Database\Factories;

use App\Enums\ContactCategory;
use App\Enums\ContactChannel;
use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContactMessage> */
class ContactMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'category' => ContactCategory::Parent,
            'subject' => fake()->sentence(4),
            'message' => fake()->paragraph(),
            'channel' => ContactChannel::Email,
        ];
    }
}
