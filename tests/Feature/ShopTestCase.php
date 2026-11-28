<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ShopTestCase extends TestCase
{
    use RefreshDatabase;

    protected function category(string $slug = 'centrale', ?Category $parent = null): Category
    {
        return Category::create(['slug' => $slug, 'name' => ['ro' => ucfirst($slug)], 'parent_id' => $parent?->id]);
    }

    protected function product(array $attrs = [], ?Category $category = null): Product
    {
        $p = Product::create(array_merge([
            'slug' => 'centrala-test-'.uniqid(),
            'name' => ['ro' => 'Centrala Test', 'ru' => 'Котёл Тест'],
            'regular_price' => 10000,
            'stock_status' => 'instock',
            'status' => 'published',
        ], $attrs));
        if ($category) {
            $p->categories()->attach($category);
            Category::flushTree();
        }

        return $p;
    }

    protected function user(Role $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }
}
