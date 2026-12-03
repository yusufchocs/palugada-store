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

it('builds https links when a tunnel on this machine says the visitor used https', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->get('/', ['X-Forwarded-Proto' => 'https'])
        ->assertOk();

    expect(url('/products'))->toStartWith('https://');
});

it('lists ready and booked units, but not sold or hidden ones', function () {
    $ready = Product::factory()->create();
    $booked = Product::factory()->booking()->create();
    Product::factory()->sold()->create();
    Product::factory()->create(['is_hidden' => true]);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('products/index')
            ->has('products.data', 2)
            ->where('products.data', fn ($units) => collect($units)->pluck('status', 'id')->sortKeys()->all() === [
                $ready->id => 'AVAILABLE',
                $booked->id => 'BOOKING',
            ])
        );
});

it('filters the catalog by brand', function () {
    $apple = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
    $samsung = Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']);

    Product::factory()->for($apple)->create(['name' => 'iPhone 13 Pro']);
    Product::factory()->for($samsung)->create(['name' => 'Galaxy S22 Ultra']);

    $this->get(route('products.index', ['brand' => 'apple']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.name', 'iPhone 13 Pro')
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

it('filters the catalog by kind of device', function () {
    Product::factory()->create(['name' => 'Galaxy S22 Ultra']);
    $watch = Product::factory()->watch()->create();
    Product::factory()->tablet()->create();

    $this->get(route('products.index', ['category' => 'watch']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $watch->id)
            ->where('filters.category', 'watch')
            ->where('categories.1', ['value' => 'watch', 'label' => 'Smartwatch'])
        );
});

it('ignores an unknown kind of device', function () {
    Product::factory()->create();
    Product::factory()->watch()->create();

    $this->get(route('products.index', ['category' => 'laptop']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 2)
            ->where('filters.category', null)
        );
});

it('finds iPads as tablets from Apple', function () {
    $apple = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
    $samsung = Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']);

    $ipad = Product::factory()->tablet()->for($apple)->create(['name' => 'iPad Air (M2)']);
    Product::factory()->tablet()->for($samsung)->create();
    Product::factory()->for($apple)->create(['name' => 'iPhone 13 Pro']);

    $this->get(route('products.index', ['category' => 'tablet', 'brand' => 'apple']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $ipad->id)
        );
});

it('offers only the brands and storage sizes of the picked kind of device', function () {
    $apple = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
    $samsung = Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']);

    Product::factory()->for($apple)->create(['variant' => '256 GB · Black']);
    Product::factory()->tablet()->for($samsung)->create(['variant' => '8 GB / 128 GB · Graphite']);
    Product::factory()->watch()->for($samsung)->create(['variant' => '44 mm · Graphite']);

    $this->get(route('products.index', ['category' => 'tablet']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('brands', 1)
            ->where('brands.0.slug', 'samsung')
            ->where('storageOptions', ['8 GB / 128 GB'])
        );

    // A watch size in millimetres is not a storage size.
    $this->get(route('products.index', ['category' => 'watch']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('storageOptions', []));
});

it('searches the catalog by model name, whatever the letter case', function () {
    Product::factory()->create(['name' => 'iPhone 13 Pro']);
    Product::factory()->create(['name' => 'Galaxy S22 Ultra']);

    $this->get(route('products.index', ['search' => 'iphone 13']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.name', 'iPhone 13 Pro')
            ->where('filters.search', 'iphone 13')
        );
});

it('can leave out units that are not ready', function () {
    $ready = Product::factory()->create();
    Product::factory()->booking()->create();

    $this->get(route('products.index', ['ready' => 1]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.id', $ready->id)
            ->where('filters.ready', true)
        );
});

it('filters the catalog by storage', function () {
    Product::factory()->create(['variant' => '8GB / 256GB']);
    Product::factory()->create(['variant' => '4GB / 64GB']);

    $this->get(route('products.index', ['storage' => '4GB / 64GB']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.variant', '4GB / 64GB')
        );
});

it('shows the store\'s own not found page for a unit that is gone', function () {
    $product = Product::factory()->sold()->create();

    $this->get(route('products.show', $product))
        ->assertNotFound()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('error')
            ->where('status', 404)
        );
});

it('only offers brands and storage options that have stock', function () {
    $apple = Brand::factory()->create(['name' => 'Apple', 'slug' => 'apple']);
    $samsung = Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']);

    Product::factory()->for($apple)->create(['variant' => '6GB / 128GB']);
    Product::factory()->for($samsung)->sold()->create(['variant' => '12GB / 512GB']);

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
    $product = Product::factory()->for($brand)->create(['name' => 'iPhone 13 Pro']);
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

it('only suggests related units of the same kind of device', function () {
    $samsung = Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']);
    $phone = Product::factory()->for($samsung)->create();
    $otherPhone = Product::factory()->for($samsung)->create();
    Product::factory()->watch()->for($samsung)->create();

    $this->get(route('products.show', $phone))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('relatedProducts', 1)
            ->where('relatedProducts.0.id', $otherPhone->id)
            ->where('product.category', 'PHONE')
        );
});

it('keeps a booked unit page open but hides sold ones behind a 404', function () {
    $booked = Product::factory()->booking()->create();
    $sold = Product::factory()->sold()->create(['imei' => '356789102345656']);

    $this->get(route('products.show', $booked))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('product.status', 'BOOKING'));
    $this->get(route('products.show', $sold))->assertNotFound();
});

it('never sends the full imei to the storefront', function () {
    $product = Product::factory()->featured()->create(['imei' => '356789102345699']);

    foreach ([route('home'), route('products.index'), route('products.show', $product)] as $url) {
        expect($this->get($url)->content())->not->toContain('356789102345699');
    }

    $this->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page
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

it('does not mistake a smaller storage size for a larger one', function () {
    Product::factory()->create(['variant' => '8 GB · Black']);
    Product::factory()->create(['variant' => '128 GB · Black']);

    $this->get(route('products.index', ['storage' => '8 GB']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.variant', '8 GB · Black')
        );
});

it('lists each storage size once, without colors, smallest first', function () {
    foreach (['1 TB · Black', '128 GB · White', '128 GB · Black', '64 GB · Gold'] as $variant) {
        Product::factory()->create(['variant' => $variant]);
    }

    $this->get(route('products.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('storageOptions', ['64 GB', '128 GB', '1 TB'])
        );
});

it('sends each price to the storefront, empty when it is not set', function (?int $price) {
    $product = Product::factory()->create(['price' => $price]);

    $this->get(route('products.show', $product->slug))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('product.price', $price));
})->with([
    'priced' => [4_750_000],
    'not priced yet' => [null],
]);

it('gives photo addresses that work on any host and port', function () {
    $product = Product::factory()->create(['main_image' => 'products/1/depan.webp']);

    $this->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('product.image_urls.0', '/storage/products/1/depan.webp')
        );
});
