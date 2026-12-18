<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_core_public_pages_return_success(): void
    {
        foreach ([
            '/', '/products', '/about', '/services', '/contact', '/faq', '/blog', '/support',
            '/feedback', '/on-site-service', '/track', '/cart', '/login', '/register',
            '/forgot-password', '/sitemap.xml', '/robots.txt',
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_product_and_blog_detail_pages_render(): void
    {
        $product = Product::published()->firstOrFail();
        $this->get(route('products.show', $product))->assertOk()->assertSee($product->name);

        $post = BlogPost::where('status', 'published')->first();
        if ($post) {
            $this->get(route('blog.show', $post))->assertOk();
        }
    }

    public function test_unknown_product_returns_404(): void
    {
        $this->get('/products/does-not-exist')->assertNotFound();
    }

    public function test_health_endpoint_is_ok(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJson(['ok' => true]);
    }

    public function test_pages_use_persian_rtl_layout(): void
    {
        $this->get('/')->assertOk()->assertSee('dir="rtl"', false)->assertSee('lang="fa"', false);
    }
}
