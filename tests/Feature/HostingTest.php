<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

/*
| Settings used when the store runs on Render with Supabase (see HOSTING.md).
*/

it('trusts the hosting proxy when TRUSTED_PROXIES is *', function () {
    putenv('TRUSTED_PROXIES=*');

    try {
        // The trusted proxies are read when the application starts.
        $this->refreshApplication();

        $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->get('/up', ['X-Forwarded-Proto' => 'https'])
            ->assertOk();

        expect(url('/products'))->toStartWith('https://');
    } finally {
        putenv('TRUSTED_PROXIES');
    }
});

it('ignores a forwarded https header from another machine by default', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
        ->get('/up', ['X-Forwarded-Proto' => 'https'])
        ->assertOk();

    expect(url('/products'))->toStartWith('http://');
});

it('shows unit photos from the public Supabase bucket', function () {
    config([
        'palugada.products.images_disk' => 'supabase',
        'filesystems.disks.supabase.region' => 'ap-southeast-1',
        'filesystems.disks.supabase.url' => 'https://abcd.supabase.co/storage/v1/object/public/produk',
    ]);
    $product = Product::factory()->create(['main_image' => 'products/1/depan.webp']);

    $this->get(route('products.show', $product))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('product.image_urls.0', 'https://abcd.supabase.co/storage/v1/object/public/produk/products/1/depan.webp')
        );
});

it('keeps payment proofs on the private disk chosen for the hosting', function () {
    config(['palugada.payment.proof_disk' => 'supabase_private']);
    Storage::fake('supabase_private');
    Storage::fake('local');

    $order = OrderItem::factory()
        ->for(Order::factory()->create())
        ->create(['product_id' => Product::factory()->booking()])
        ->order;

    $this->actingAs($order->user)
        ->post(route('orders.payment.store', $order), [
            'method' => 'QRIS',
            'proof' => UploadedFile::fake()->create('bukti.webp', 120, 'image/webp'),
        ])
        ->assertSessionHasNoErrors();

    $proof = (string) $order->refresh()->payment_proof;
    Storage::disk('supabase_private')->assertExists($proof);
    Storage::disk('local')->assertMissing($proof);

    $this->actingAs($order->user)
        ->get(route('orders.payment.show', $order))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');
});
