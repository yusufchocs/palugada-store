<?php

use App\Enums\ProductCategory;
use App\Enums\UnitStatus;
use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->admin = User::factory()->owner()->create();
    Storage::fake(Product::imagesDisk());
});

function productPayload(array $overrides = []): array
{
    return array_merge([
        // A brand other than Apple: Apple units are checked against the
        // official iPhone list, which this generic payload is not.
        'brand_id' => Brand::factory()->create(['name' => 'Samsung'])->id,
        'category' => ProductCategory::Phone->value,
        'name' => 'iPhone 12',
        'imei' => '356789102345699',
        'variant' => '4GB / 128GB · Purple',
        'price' => 4500000,
        'battery_health' => 88,
        'completeness' => 'Fullset Original',
        'qc_passed' => true,
        'qc_notes' => 'Semua fungsi normal.',
        'warranty_days' => 30,
        'is_featured' => false,
        'status' => UnitStatus::Available->value,
    ], $overrides);
}

it('keeps guests out of every product route', function () {
    $product = Product::factory()->create();

    $this->get('/admin/products')->assertRedirect(route('login'));
    $this->get('/admin/products/create')->assertRedirect(route('login'));
    $this->get("/admin/products/{$product->id}/edit")->assertRedirect(route('login'));
    $this->post('/admin/products', productPayload())->assertRedirect(route('login'));
    $this->delete("/admin/products/{$product->id}")->assertRedirect(route('login'));

    expect($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('lists the catalog for an admin', function () {
    $product = Product::factory()->create(['name' => 'Galaxy S22 Ultra']);

    $this->actingAs($this->admin)
        ->get('/admin/products')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/products/index')
            ->has('products.data', 1)
            ->where('products.data.0.name', $product->name)
            ->has('statuses')
        );
});

it('filters the catalog by search term and status', function () {
    Product::factory()->create(['name' => 'iPhone 13 Pro', 'imei' => '356789102345601']);
    Product::factory()->sold()->create(['name' => 'Galaxy S22 Ultra', 'imei' => '356789102345602']);

    $this->actingAs($this->admin)
        ->get('/admin/products?search=galaxy')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Galaxy S22 Ultra')
        );

    $this->actingAs($this->admin)
        ->get('/admin/products?search=356789102345601')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.name', 'iPhone 13 Pro')
        );

    $this->actingAs($this->admin)
        ->get('/admin/products?status=sold')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Galaxy S22 Ultra')
        );
});

it('stores a new unit with its photos and derived slug', function () {
    $payload = productPayload([
        'images' => [
            UploadedFile::fake()->create('front.webp', 120, 'image/webp'),
            UploadedFile::fake()->create('back.webp', 120, 'image/webp'),
        ],
    ]);

    $this->actingAs($this->admin)
        ->post('/admin/products', $payload)
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('status');

    $product = Product::sole();

    expect($product->name)->toBe('iPhone 12')
        ->and($product->slug)->toBe('iphone-12-4gb-128gb-purple-5699')
        ->and($product->created_by_admin)->toBe($this->admin->id)
        ->and($product->images)->toHaveCount(2)
        ->and($product->status)->toBe(UnitStatus::Available);

    foreach ($product->images as $path) {
        Storage::disk(Product::imagesDisk())->assertExists($path);
    }
});

it('rejects a duplicate imei', function () {
    Product::factory()->create(['imei' => '356789102345699']);

    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertSessionHasErrors('imei');

    expect(Product::count())->toBe(1);
});

it('requires at least one photo on create', function () {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload())
        ->assertSessionHasErrors('images');

    expect(Product::count())->toBe(0);
});

it('rejects a battery health outside 0 to 100', function () {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'battery_health' => 140,
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertSessionHasErrors('battery_health');
});

it('updates a unit, keeps chosen photos and deletes the rest', function () {
    $disk = Storage::disk(Product::imagesDisk());
    $disk->put('products/keep.webp', 'keep');
    $disk->put('products/drop.webp', 'drop');

    $product = Product::factory()->create([
        'images' => ['products/keep.webp', 'products/drop.webp'],
        'name' => 'iPhone 12',
        'imei' => '356789102345699',
    ]);

    $this->actingAs($this->admin)
        ->post("/admin/products/{$product->id}", productPayload([
            'name' => 'iPhone 12 Mini',
            'variant' => '4GB / 128GB · Green',
            'kept_images' => ['products/keep.webp'],
            'images' => [UploadedFile::fake()->create('extra.webp', 120, 'image/webp')],
        ]))
        ->assertRedirect(route('admin.products.index'));

    $product->refresh();

    expect($product->name)->toBe('iPhone 12 Mini')
        ->and($product->slug)->toBe('iphone-12-mini-4gb-128gb-green-5699')
        ->and($product->images)->toHaveCount(2)
        ->and($product->images[0])->toBe('products/keep.webp');

    $disk->assertExists('products/keep.webp');
    $disk->assertMissing('products/drop.webp');
});

it('refuses an update that would leave a unit without photos', function () {
    $product = Product::factory()->create(['images' => ['products/only.webp']]);

    $this->actingAs($this->admin)
        ->post("/admin/products/{$product->id}", productPayload([
            'imei' => $product->imei,
            'kept_images' => [],
        ]))
        ->assertSessionHasErrors('images');

    expect($product->refresh()->images)->toBe(['products/only.webp']);
});

it('refuses to keep a photo that belongs to another unit', function () {
    $product = Product::factory()->create(['images' => ['products/mine.webp']]);
    Product::factory()->create(['images' => ['products/theirs.webp'], 'imei' => '356789102345610']);

    $this->actingAs($this->admin)
        ->post("/admin/products/{$product->id}", productPayload([
            'imei' => $product->imei,
            'kept_images' => ['products/theirs.webp'],
        ]))
        ->assertSessionHasErrors('kept_images.0');
});

it('lets the same unit keep its own imei while editing', function () {
    $product = Product::factory()->create([
        'imei' => '356789102345699',
        'images' => ['products/only.webp'],
    ]);

    $this->actingAs($this->admin)
        ->post("/admin/products/{$product->id}", productPayload([
            'imei' => '356789102345699',
            'kept_images' => ['products/only.webp'],
        ]))
        ->assertSessionHasNoErrors();
});

it('toggles the featured flag both ways', function () {
    $product = Product::factory()->create(['is_featured' => false]);

    $this->actingAs($this->admin)
        ->patch("/admin/products/{$product->id}/featured")
        ->assertRedirect();

    expect($product->refresh()->is_featured)->toBeTrue();

    $this->actingAs($this->admin)
        ->patch("/admin/products/{$product->id}/featured");

    expect($product->refresh()->is_featured)->toBeFalse();
});

it('archives a unit instead of deleting it', function () {
    $product = Product::factory()->featured()->create();

    $this->actingAs($this->admin)
        ->patch("/admin/products/{$product->id}/archive")
        ->assertRedirect(route('admin.products.index'));

    $product->refresh();

    expect($product->exists)->toBeTrue()
        ->and($product->status)->toBe(UnitStatus::Sold)
        ->and($product->is_featured)->toBeFalse();
});

it('deletes a unit and its photos for good once the word is typed', function () {
    $disk = Storage::disk(Product::imagesDisk());
    $product = Product::factory()->create();
    $photo = $product->imagesDirectory().'/depan.webp';
    $disk->put($photo, 'x');
    $product->update(['images' => [$photo]]);

    $this->actingAs($this->admin)
        ->delete("/admin/products/{$product->id}", ['confirmation' => ' HAPUS '])
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('status');

    expect(Product::find($product->id))->toBeNull();
    $disk->assertMissing($photo);
});

it('keeps the unit when the confirmation word is missing or wrong', function (array $payload) {
    $product = Product::factory()->create();

    $this->actingAs($this->admin)
        ->delete("/admin/products/{$product->id}", $payload)
        ->assertInvalid(['confirmation' => 'Ketik "hapus" untuk menghapus unit ini.']);

    expect(Product::find($product->id))->not->toBeNull();
})->with([
    'nothing typed' => [[]],
    'another word' => [['confirmation' => 'ya']],
]);

it('does not let a guest delete a unit', function () {
    $product = Product::factory()->create();

    $this->delete("/admin/products/{$product->id}", ['confirmation' => 'hapus'])
        ->assertRedirect(route('login'));

    expect(Product::find($product->id))->not->toBeNull();
});

it('still gives the admin the full imei it needs', function () {
    $product = Product::factory()->create(['imei' => '356789102345699']);

    $this->actingAs($this->admin)
        ->get('/admin/products')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('products.data.0.imei', '356789102345699')
        );

    $this->actingAs($this->admin)
        ->get("/admin/products/{$product->id}/edit")
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('product.imei', '356789102345699')
        );
});

it('shows the create and edit forms', function () {
    Brand::factory()->create();
    $product = Product::factory()->create();

    $this->actingAs($this->admin)
        ->get('/admin/products/create')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/products/form')
            ->where('product', null)
            ->has('brands')
        );

    $this->actingAs($this->admin)
        ->get("/admin/products/{$product->id}/edit")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/products/form')
            ->where('product.id', $product->id)
            ->has('product.image_urls')
        );
});

it('saves the QC checklist and shows the passed components to shoppers', function () {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'qc_checklist' => ['screen', 'signal'],
            'true_tone' => 'Tidak Ada',
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertSessionHasNoErrors();

    $product = Product::sole();

    expect($product->qc_checklist)->toBe(['screen', 'signal'])
        ->and($product->true_tone)->toBe('Tidak Ada');

    $this->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('product.qc_checklist_labels', ['Layar & Touchscreen', 'Sinyal, Wi-Fi & Bluetooth'])
        );
});

it('rejects a QC checklist component the store does not check', function () {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'qc_checklist' => ['screen', 'teleporter'],
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertSessionHasErrors('qc_checklist.1');

    expect(Product::count())->toBe(0);
});

it('clears the QC checklist when every component is unchecked', function () {
    $product = Product::factory()->create(['images' => ['products/only.webp']]);

    $this->actingAs($this->admin)
        ->post("/admin/products/{$product->id}", productPayload([
            'imei' => $product->imei,
            'kept_images' => ['products/only.webp'],
        ]))
        ->assertSessionHasNoErrors();

    expect($product->refresh()->qc_checklist)->toBe([]);
});

it('gives the form the official iPhone list and which brand is Apple', function () {
    $apple = Brand::factory()->create(['name' => 'Apple']);
    Brand::factory()->create(['name' => 'Samsung']);

    $this->actingAs($this->admin)
        ->get('/admin/products/create')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('appleBrandIds', [$apple->id])
            ->where('appleSeries.0.name', 'iPhone 18 Series')
            ->where('maxPhotoKilobytes', Product::maxPhotoKilobytes())
        );
});

it('stores an iPhone picked from the official list', function () {
    $apple = Brand::factory()->create(['name' => 'Apple']);

    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'brand_id' => $apple->id,
            'name' => 'iPhone 15 Pro',
            'variant' => '256 GB · Blue Titanium',
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products.index'));

    expect(Product::sole())
        ->name->toBe('iPhone 15 Pro')
        ->variant->toBe('256 GB · Blue Titanium');
});

it('rejects an iPhone model that is not on the official list', function () {
    $apple = Brand::factory()->create(['name' => 'Apple']);

    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'brand_id' => $apple->id,
            'name' => 'iPhone 15 Ultra',
            'variant' => '256 GB · Black',
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertInvalid(['name' => 'Pilih model iPhone dari daftar.']);

    expect(Product::count())->toBe(0);
});

it('rejects a storage size or color that model was never sold in', function (string $variant) {
    $apple = Brand::factory()->create(['name' => 'Apple']);

    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'brand_id' => $apple->id,
            'name' => 'iPhone 15 Pro',
            'variant' => $variant,
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertInvalid(['variant' => 'Pilih storage dan warna resmi yang tersedia untuk iPhone 15 Pro.']);

    expect(Product::count())->toBe(0);
})->with([
    'color from another model' => '256 GB · Pink',
    'storage never offered' => '64 GB · Blue Titanium',
    'color in Indonesian' => '256 GB · Hitam',
]);

it('gives the form every kind of device to choose from', function () {
    $this->actingAs($this->admin)
        ->get('/admin/products/create')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('categories', [
                ['value' => 'PHONE', 'label' => 'HP'],
                ['value' => 'WATCH', 'label' => 'Smartwatch'],
                ['value' => 'TABLET', 'label' => 'Tablet / iPad'],
            ])
        );
});

it('stores a smartwatch identified by its serial number', function () {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'category' => ProductCategory::Watch->value,
            'name' => 'Galaxy Watch 6',
            'imei' => 'R2AW301XYZ',
            'variant' => '44 mm · Graphite',
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertSessionHasNoErrors();

    expect(Product::sole())
        ->category->toBe(ProductCategory::Watch)
        ->imei->toBe('R2AW301XYZ');
});

it('still asks a phone for a numeric imei', function () {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'imei' => 'R2AW301XYZ',
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertSessionHasErrors('imei');

    expect(Product::count())->toBe(0);
});

it('rejects a serial number with spaces or symbols', function () {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'category' => ProductCategory::Tablet->value,
            'imei' => 'R2AW 301-XYZ',
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertInvalid(['imei' => 'Isi IMEI atau nomor seri: 8-20 huruf dan angka, tanpa spasi.']);
});

it('stores an iPad without checking it against the iPhone list', function () {
    $apple = Brand::factory()->create(['name' => 'Apple']);

    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'brand_id' => $apple->id,
            'category' => ProductCategory::Tablet->value,
            'name' => 'iPad Air (M2) Wi-Fi',
            'imei' => 'DMPXK2ABCD12',
            'variant' => '128 GB · Space Gray',
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertSessionHasNoErrors();

    expect(Product::sole())
        ->category->toBe(ProductCategory::Tablet)
        ->name->toBe('iPad Air (M2) Wi-Fi');
});

it('requires a known kind of device', function (?string $category) {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'category' => $category,
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertSessionHasErrors('category');

    expect(Product::count())->toBe(0);
})->with([
    'missing' => null,
    'unknown' => 'LAPTOP',
]);

it('explains in Indonesian when a photo is too large', function () {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'images' => [UploadedFile::fake()->create('besar.webp', Product::maxPhotoKilobytes() + 1, 'image/webp')],
        ]))
        ->assertInvalid(['images.0' => 'Foto terlalu besar']);

    expect(Product::count())->toBe(0);
});

it('saves an edit to a unit that was entered without photos', function () {
    $product = Product::factory()->create(['images' => [], 'imei' => '356789102345699']);

    $this->actingAs($this->admin)
        ->post("/admin/products/{$product->id}", productPayload([
            'imei' => '356789102345699',
            'warranty_days' => 60,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.products.index'));

    expect($product->refresh()->warranty_days)->toBe(60);
});

it('names missing fields in Indonesian on the unit form', function () {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'name' => null,
            'name' => '',
            'imei' => '',
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertInvalid([
            'name' => 'Kolom model wajib diisi.',
            'imei' => 'Kolom IMEI wajib diisi.',
        ]);
});

it('lets the admin book a unit, which shows it as not ready, and release it again', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->admin)
        ->patch(route('admin.products.status', $product->id), ['status' => UnitStatus::Booking->value])
        ->assertSessionHas('status');

    expect($product->refresh()->status)->toBe(UnitStatus::Booking);
    $this->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('product.status', 'BOOKING'));

    $this->actingAs($this->admin)
        ->patch(route('admin.products.status', $product->id), ['status' => UnitStatus::Available->value]);

    $this->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('product.status', 'AVAILABLE'));
});

it('does not let a guest change the status of a unit', function () {
    $product = Product::factory()->create();

    $this->patch(route('admin.products.status', $product->id), ['status' => UnitStatus::Booking->value])
        ->assertRedirect(route('login'));

    expect($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('rejects an unknown unit status', function () {
    $product = Product::factory()->create();

    $this->actingAs($this->admin)
        ->patch(route('admin.products.status', $product->id), ['status' => 'RESERVED'])
        ->assertSessionHasErrors('status');

    expect($product->refresh()->status)->toBe(UnitStatus::Available);
});

it('lists booked units on the dashboard with their full IMEI', function () {
    $booked = Product::factory()->booking()->create();
    Product::factory()->create();
    Product::factory()->sold()->create();

    $this->actingAs($this->admin)
        ->get('/admin/dashboard')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('stats.available_units', 1)
            ->where('stats.booked_units', 1)
            ->where('stats.sold_units', 1)
            ->has('bookedUnits', 1)
            ->where('bookedUnits.0.imei', $booked->imei)
        );
});

it('gives a second alike unit its own address instead of failing', function () {
    $first = ['name' => 'Galaxy A54', 'variant' => '128 GB · Black'];

    foreach (['356789102340001', '356789102350001'] as $imei) {
        $this->actingAs($this->admin)
            ->post('/admin/products', productPayload([
                ...$first,
                'imei' => $imei,
                'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
            ]))
            ->assertSessionHasNoErrors();
    }

    expect(Product::orderBy('id')->pluck('slug')->all())->toBe([
        'galaxy-a54-128-gb-black-0001',
        'galaxy-a54-128-gb-black-0001-2',
    ]);
});

it('asks for both the storage size and the color', function (string $variant) {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'variant' => $variant,
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertInvalid(['variant' => 'Isi penyimpanan dan warna unit.']);
})->with(['storage only' => ['128 GB'], 'color only' => ['Black']]);

it('leaves a hidden unit hidden after an edit', function () {
    $product = Product::factory()->create(['is_hidden' => true, 'imei' => '356789102345699']);

    $this->actingAs($this->admin)
        ->post("/admin/products/{$product->id}", productPayload())
        ->assertSessionHasNoErrors();

    expect($product->refresh()->is_hidden)->toBeTrue();
});

it('stops featuring a unit once it is sold', function () {
    $product = Product::factory()->featured()->create();

    $this->actingAs($this->admin)
        ->patch("/admin/products/{$product->id}/status", ['status' => UnitStatus::Sold->value]);

    expect($product->refresh()->is_featured)->toBeFalse();

    $this->patch("/admin/products/{$product->id}/featured");

    expect($product->refresh()->is_featured)->toBeFalse();
});

it('returns to the same filtered list after archiving', function () {
    $product = Product::factory()->create();
    $list = route('admin.products.index', ['status' => 'AVAILABLE']);

    $this->actingAs($this->admin)
        ->from($list)
        ->patch("/admin/products/{$product->id}/archive")
        ->assertRedirect($list);
});

it('moves back to the last page when the requested one is empty', function () {
    Product::factory()->create();

    $this->actingAs($this->admin)
        ->get('/admin/products?page=3')
        ->assertRedirect(url('/admin/products?page=1'));
});

it('saves the price in whole rupiah when a unit is added', function () {
    Storage::fake(Product::imagesDisk());

    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload([
            'price' => '5250000',
            'images' => [UploadedFile::fake()->create('front.webp', 120, 'image/webp')],
        ]))
        ->assertSessionHasNoErrors();

    expect(Product::sole()->price)->toBe(5_250_000);
});

it('rejects an unusable price', function (mixed $price, string $message) {
    $this->actingAs($this->admin)
        ->post('/admin/products', productPayload(['price' => $price]))
        ->assertInvalid(['price' => $message]);

    expect(Product::count())->toBe(0);
})->with([
    'empty' => ['', 'Isi harga unit.'],
    'with dots' => ['5.250.000', 'Harga harus berupa angka bulat dalam rupiah.'],
    'too small' => [9999, 'Harga minimal Rp 10.000.'],
    'negative' => [-5000000, 'Harga minimal Rp 10.000.'],
    'too large' => [1000000001, 'Harga maksimal Rp 1.000.000.000.'],
]);

it('requires a price when a unit entered earlier is edited, then changes it', function () {
    $product = Product::factory()->create([
        'brand_id' => Brand::factory()->create(['name' => 'Samsung'])->id,
        'price' => null,
    ]);
    $form = productPayload([
        'brand_id' => $product->brand_id,
        'imei' => $product->imei,
    ]);

    $this->actingAs($this->admin)
        ->post("/admin/products/{$product->id}", [...$form, 'price' => null])
        ->assertInvalid(['price' => 'Isi harga unit.']);

    $this->actingAs($this->admin)
        ->post("/admin/products/{$product->id}", [...$form, 'price' => 6100000])
        ->assertSessionHasNoErrors();

    expect($product->refresh()->price)->toBe(6_100_000);
});
