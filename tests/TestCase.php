<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Create a user, optionally with a seeded role. */
    protected function makeUser(?string $role = null, array $attributes = []): User
    {
        $user = User::factory()->create($attributes + ['status' => 'active']);

        if ($role) {
            $roleModel = Role::where('name', $role)->firstOrFail();
            $user->roles()->attach($roleModel);
        }

        return $user->fresh(['roles.permissions']);
    }

    /** Build a purchasable published software product for commerce tests. */
    protected function makeProduct(array $attributes = []): \App\Models\Product
    {
        return \App\Models\Product::create(array_merge([
            'name' => 'محصول آزمایشی',
            'slug' => 'test-product-'.uniqid(),
            'type' => 'software',
            'price_type' => 'one_time',
            'price' => 1200000,
            'status' => 'published',
            'is_active' => true,
        ], $attributes));
    }
}
