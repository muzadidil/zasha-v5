<?php

namespace Tests\Feature\Pelanggan;

use App\Models\Kategori;
use App\Models\Order;
use App\Models\Pelanggan;
use App\Models\Rating;
use App\Models\Zasha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pelanggan order flow — happy + error paths.
 *
 * Spec sumber: pelanggan task spec § 9 + MASTER SPEC § 7.5 (no cancel after match).
 */
class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makePelanggan(array $overrides = []): Pelanggan
    {
        return Pelanggan::create(array_merge([
            'nama'           => 'Test Pelanggan',
            'email'          => 'test'.uniqid().'@example.com',
            'hp'             => '8'.random_int(1000000000, 9999999999),
            'password'       => bcrypt('rahasia12345'),
            'tier'           => 1,
            'status'         => 'active',
            'hp_verified_at' => now(),
        ], $overrides));
    }

    private function makeKategori(array $overrides = []): Kategori
    {
        $unique = uniqid();

        return Kategori::create(array_merge([
            'slug'        => 'jastip_'.$unique,
            'nama'        => 'Jastip Test',
            'deskripsi'   => 'Jastip beli barang',
            'icon'        => '🛍️',
            'is_sensitif' => false,
            'is_active'   => true,
            'urutan'      => 10,
        ], $overrides));
    }

    private function makeOrder(Pelanggan $pelanggan, array $overrides = []): Order
    {
        $kategori = $this->makeKategori();

        return Order::create(array_merge([
            'pelanggan_id' => $pelanggan->id,
            'kategori_id'  => $kategori->id,
            'kategori'     => $kategori->nama,
            'deskripsi'    => 'Order test description yang cukup panjang.',
            'budget'       => 50000,
            'alamat'       => 'Jl. Test no. 1, Bangsalsari, Jember',
            'metode_bayar' => 'cash',
            'timeout_type' => 'singkat',
            'timeout_at'   => now()->addHour(),
            'tier_required'=> '1',
            'status'       => 'pending',
            'is_fisik'     => true,
            'moderation_status' => 'clean',
        ], $overrides));
    }

    public function test_pelanggan_dashboard_accessible_when_logged_in(): void
    {
        $pelanggan = $this->makePelanggan();

        $response = $this->actingAs($pelanggan, 'pelanggan')->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee($pelanggan->nama);
    }

    public function test_dashboard_redirects_when_not_authenticated(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_pelanggan_can_post_order_successfully(): void
    {
        $pelanggan = $this->makePelanggan();
        $kategori = $this->makeKategori();

        // Form v3 wajib alamat_id (referensi ke pelanggan_alamats).
        $alamat = \App\Models\PelangganAlamat::create([
            'pelanggan_id' => $pelanggan->id,
            'label'        => 'Rumah',
            'alamat'       => 'Jl. Mawar no 12, Bangsalsari Jember',
            'is_default'   => true,
        ]);

        $payload = [
            'kategori_id'     => $kategori->id,
            'title'           => 'Beli rokok',
            'deskripsi'       => 'Tolong beli rokok surya 12 di warung pak Anton.',
            'budget'          => 50000,
            'alamat_id'       => $alamat->id,
            'timeout_type'    => 'singkat',
            'timeout_seconds' => 1800,   // 30 menit
        ];

        $response = $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('order.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'pelanggan_id' => $pelanggan->id,
            'budget'       => '50000.00',
            'status'       => 'pending',
        ]);
    }

    public function test_pelanggan_cannot_post_when_has_pending_rating(): void
    {
        $pelanggan = $this->makePelanggan();
        $kategori = $this->makeKategori();

        // Buat order selesai yang belum di-rating
        $this->makeOrder($pelanggan, ['status' => 'selesai']);

        $response = $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('order.create'));

        $response->assertRedirect(route('order.saya'));
        $response->assertSessionHas('error');
    }

    public function test_pelanggan_cannot_view_order_belonging_to_other(): void
    {
        $owner = $this->makePelanggan();
        $stranger = $this->makePelanggan();
        $order = $this->makeOrder($owner);

        $response = $this->actingAs($stranger, 'pelanggan')
            ->get(route('order.show', ['uuid' => $order->uuid]));

        $response->assertForbidden();
    }

    public function test_pelanggan_can_cancel_pending_order(): void
    {
        $pelanggan = $this->makePelanggan();
        $order = $this->makeOrder($pelanggan);

        $response = $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('order.cancel', ['uuid' => $order->uuid]));

        $response->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_pelanggan_cannot_cancel_diambil_order(): void
    {
        $pelanggan = $this->makePelanggan();
        $order = $this->makeOrder($pelanggan, ['status' => 'diambil']);

        $response = $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('order.cancel', ['uuid' => $order->uuid]));

        $response->assertForbidden();
        $this->assertSame('diambil', $order->fresh()->status);
    }

    public function test_pelanggan_can_rate_selesai_order(): void
    {
        $pelanggan = $this->makePelanggan();
        $zasha = Zasha::create([
            'nama'     => 'Zasha A',
            'email'    => 'zasha'.uniqid().'@example.com',
            'hp'       => '8'.random_int(1000000000, 9999999999),
            'password' => bcrypt('rahasia12345'),
            'ktp_nik'  => (string) random_int(1000000000000000, 9999999999999999),
            'status'   => 'active',
        ]);
        $order = $this->makeOrder($pelanggan, [
            'status'   => 'selesai',
            'zasha_id' => $zasha->id,
            'matched_at' => now()->subHour(),
        ]);

        $response = $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('order.rate', ['uuid' => $order->uuid]), [
                'bintang'  => 5,
                'komentar' => 'Mantap!',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('ratings', [
            'order_id'  => $order->id,
            'from_type' => Rating::FROM_PELANGGAN,
            'from_id'   => $pelanggan->id,
            'bintang'   => 5,
        ]);
    }

    public function test_pelanggan_cannot_rate_pending_order(): void
    {
        $pelanggan = $this->makePelanggan();
        $order = $this->makeOrder($pelanggan); // status=pending

        $response = $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('order.rate', ['uuid' => $order->uuid]), [
                'bintang' => 5,
            ]);

        // OrderRatingController stops at "order belum diambil zasha" karena no zasha_id
        $response->assertRedirect();
        $this->assertSame(0, Rating::count());
    }

    public function test_status_json_endpoint_returns_correct_shape(): void
    {
        $pelanggan = $this->makePelanggan();
        $order = $this->makeOrder($pelanggan);

        $response = $this->actingAs($pelanggan, 'pelanggan')
            ->getJson(route('order.status', ['uuid' => $order->uuid]));

        $response->assertOk();
        $response->assertJsonStructure([
            'status', 'matched_at', 'updated_at', 'zasha',
        ]);
        $response->assertJsonPath('status', 'pending');
        $response->assertJsonPath('zasha', null);
    }

    public function test_status_json_forbidden_for_other_pelanggan(): void
    {
        $owner = $this->makePelanggan();
        $stranger = $this->makePelanggan();
        $order = $this->makeOrder($owner);

        $response = $this->actingAs($stranger, 'pelanggan')
            ->getJson(route('order.status', ['uuid' => $order->uuid]));

        $response->assertForbidden();
    }
}
