<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pid' => 'P'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
            'slug' => $this->faker->unique()->slug(3),
            'sku' => $this->faker->unique()->bothify('SKU-####-??'),
            'name' => $this->faker->word,
            'category' => $this->faker->word,
            'price' => $this->faker->numberBetween(200, 5000),
            'sale_price' => null,
            'images' => [],
            'description' => $this->faker->sentence,
            'details' => [],
            'sizes' => [],
            'colors' => [],
            'size_stock' => [],
            'size_guide_image' => '',
            'tags' => [],
            'rating' => 0,
            'review_count' => 0,
            'stock' => $this->faker->numberBetween(1, 100),
            'low_stock_threshold' => 10,
            'is_best_seller' => false,
            'is_new' => false,
            'featured' => false,
            'deleted' => false,
        ];
    }

    /**
     * Mark the product as low on stock.
     */
    public function lowStock(): static
    {
        return $this->state(fn () => ['stock' => 3]);
    }

    /**
     * Mark the product as out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn () => ['stock' => 0]);
    }
}
