<?php

use App\Models\Brand;
use App\Models\Product;
use Inertia\Testing\AssertableInertia;

it('shows featured units and the store profile on the home page', function () {
    $featured = Product::factory()->featured()->create();
    Product::factory()->create();
    Product::factory()->featured()->sold()->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('home')
            ->has('featuredProducts', 1)
            ->where('featuredProducts.0.id', $featured->id)
            ->where('store.name', config('palugada.store.name'))
            ->has('store.whatsapp')
        );
});

it('lists only units that are still for sale', function () {
    $available = Product::factory()->create();
    Product::factory()->booked()->create();
    Product::factory()->sold()->create();
    Product::factory()->create(['status' => 'archived']);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('products/index')
            ->has('products.data', 1)
            ->where('products.data.0.id', $available->id)
        );
});

it('filters the catalog by brand', function () {
    $apple = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
    $samsung = Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']);

    Product::factory()->for($apple)->create(['model_name' => 'iPhone 13 Pro']);
    Product::factory()->for($samsung)->create(['model_name' => 'Galaxy S22 Ultra']);

    $this->get(route('products.index', ['brand' => 'apple']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.model_name', 'iPhone 13 Pro')
            ->where('filters.brand', 'apple')
        );
});

it('treats android as every brand except apple', function () {
    $apple = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
    $samsung = Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']);

    Product::factory()->for($apple)->create();
    $galaxy = Product::factory()->for($samsung)->create();

    $this->get(route('products.index', ['brand' => 'android']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $galaxy->id)
        );
});

it('filters the catalog by storage and price range', function () {
    Product::factory()->create([
        'ram_storage' => '8GB / 256GB',
        'price_min' => 3_000_000,
        'price_max' => 3_000_000,
        'cost_price' => 2_000_000,
    ]);
    Product::factory()->create([
        'ram_storage' => '8GB / 256GB',
        'price_min' => 9_000_000,
        'price_max' => 9_000_000,
        'cost_price' => 8_000_000,
    ]);
    Product::factory()->create([
        'ram_storage' => '4GB / 64GB',
        'price_min' => 3_200_000,
        'price_max' => 3_200_000,
        'cost_price' => 2_000_000,
    ]);

    $this->get(route('products.index', ['storage' => '8GB / 256GB']))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('products.data', 2));

    $this->get(route('products.index', ['min_price' => 3_100_000, 'max_price' => 8_000_000]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.ram_storage', '4GB / 64GB')
        );
});

it('matches a unit whose price range overlaps the budget', function () {
    Product::factory()->create(['price_min' => 4_000_000, 'price_max' => 4_500_000, 'cost_price' => 1_000_000]);

    foreach ([['min_price' => 4_300_000], ['max_price' => 4_100_000]] as $budget) {
        $this->get(route('products.index', $budget))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('products.data', 1));
    }

    foreach ([['min_price' => 4_600_000], ['max_price' => 3_900_000]] as $budget) {
        $this->get(route('products.index', $budget))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('products.data', 0));
    }
});

it('sorts the catalog by price in both directions', function () {
    Product::factory()->create(['price_min' => 5_000_000, 'price_max' => 5_000_000, 'cost_price' => 1_000_000]);
    Product::factory()->create(['price_min' => 2_000_000, 'price_max' => 2_000_000, 'cost_price' => 1_000_000]);
    Product::factory()->create(['price_min' => 8_000_000, 'price_max' => 8_000_000, 'cost_price' => 1_000_000]);

    $this->get(route('products.index', ['sort' => 'price_asc']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('products.data.0.price_min', '2000000.00')
        );

    $this->get(route('products.index', ['sort' => 'price_desc']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('products.data.0.price_min', '8000000.00')
        );
});

it('shows the store\'s own not found page for a unit that is gone', function () {
    $product = Product::factory()->booked()->create();

    $this->get(route('products.show', $product))
        ->assertNotFound()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('error')
            ->where('status', 404)
        );
});

it('ignores an unknown sort key instead of failing', function () {
    Product::factory()->create();

    $this->get(route('products.index', ['sort' => 'price_min; drop table products']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('filters.sort', 'newest'));
});

it('only offers brands and storage options that have stock', function () {
    $apple = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
    $samsung = Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']);

    Product::factory()->for($apple)->create(['ram_storage' => '6GB / 128GB']);
    Product::factory()->for($samsung)->sold()->create(['ram_storage' => '12GB / 512GB']);

    $this->get(route('products.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('brands', 1)
            ->where('brands.0.slug', 'apple')
            ->has('storageOptions', 1)
            ->where('storageOptions.0', '6GB / 128GB')
        );
});

it('shows a unit detail page by slug with related units', function () {
    $brand = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
    $product = Product::factory()->for($brand)->create(['model_name' => 'iPhone 13 Pro']);
    $sibling = Product::factory()->for($brand)->create(['imei' => '356789102345655']);
    Product::factory()->create();

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('products/show')
            ->where('product.id', $product->id)
            ->where('product.brand.name', 'Apple')
            ->has('product.image_urls')
            ->has('relatedProducts', 1)
            ->where('relatedProducts.0.id', $sibling->id)
            ->has('store.whatsapp')
        );
});

it('hides a booked or sold unit behind a 404', function () {
    $booked = Product::factory()->booked()->create();
    $sold = Product::factory()->sold()->create(['imei' => '356789102345656']);
    $archived = Product::factory()->create(['status' => 'archived', 'imei' => '356789102345657']);

    $this->get(route('products.show', $booked))->assertNotFound();
    $this->get(route('products.show', $sold))->assertNotFound();
    $this->get(route('products.show', $archived))->assertNotFound();
});

it('never leaks the cost price or full imei to the storefront', function () {
    $product = Product::factory()->featured()->create(['imei' => '356789102345699']);

    foreach ([route('home'), route('products.index'), route('products.show', $product)] as $url) {
        $response = $this->get($url);

        expect($response->content())->not->toContain('cost_price')
            ->and($response->content())->not->toContain('356789102345699');
    }

    $this->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('product.cost_price')
            ->missing('product.imei')
            ->where('product.masked_imei', '***********5699')
        );
});

it('returns 404 for an unknown slug', function () {
    $this->get('/products/tidak-ada-unit-ini')->assertNotFound();
});

it('gives the unit page every row of the inspection table', function () {
    $product = Product::factory()->create([
        'completeness' => 'Unit, kabel charger, box',
        'qc_checklist' => ['camera'],
    ]);

    $this->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('product.completeness', 'Unit, kabel charger, box')
            ->where('product.physical_condition', $product->physical_condition)
            ->where('product.service_history', $product->service_history)
            ->where('product.icloud_status', $product->icloud_status)
            ->where('product.qc_checklist_labels', ['Kamera Depan & Belakang'])
        );
});
