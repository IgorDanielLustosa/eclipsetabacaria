<?php

namespace Database\Factories;

use App\Enums\LegalStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'legal_status' => LegalStatus::Pending,
            'published' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['legal_status' => LegalStatus::Approved, 'published' => true]);
    }
}
