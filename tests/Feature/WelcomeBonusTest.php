<?php

namespace Tests\Feature;

use App\Models\Zasha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Welcome bonus lifecycle test (MASTER SPEC § 4.4).
 *
 * Cover scenario:
 *  - matureWelcomeBonus() flips flag tanpa menyentuh saldo
 *  - matureWelcomeBonus() idempotent — panggilan kedua = no-op
 *  - matureWelcomeBonus() no-op kalau bonus tidak pernah aktif
 *  - expireWelcomeBonus() withdraw sisa bonus yang belum kepakai
 *  - expireWelcomeBonus() tidak menarik dari saldo topup
 */
class WelcomeBonusTest extends TestCase
{
    use RefreshDatabase;

    /** Buat Zasha dengan welcome bonus aktif. */
    private function zashaWithActiveBonus(): Zasha
    {
        $zasha = Zasha::create([
            'nama'             => 'Test Zasha',
            'email'            => 'test'.uniqid().'@example.com',
            'hp'               => '8'.random_int(100000000, 999999999),
            'password'         => bcrypt('rahasia12345'),
            'ktp_nik'          => (string) random_int(1000000000000000, 9999999999999999),
            'status'           => 'active',
            'bonus_aktif'      => true,
            'bonus_expired_at' => now()->addDays(30),
        ]);

        $zasha->depositFloat(Zasha::WELCOME_BONUS_AMOUNT, ['type' => 'welcome_bonus']);

        return $zasha->refresh();
    }

    public function test_mature_flips_flag_without_touching_balance(): void
    {
        $zasha = $this->zashaWithActiveBonus();
        $balanceSebelum = (float) $zasha->balanceFloat;

        $result = $zasha->matureWelcomeBonus(Zasha::BONUS_MATURED_TOPUP_FIRST);

        $this->assertTrue($result);
        $zasha->refresh();
        $this->assertFalse($zasha->bonus_aktif);
        $this->assertNull($zasha->bonus_expired_at);
        $this->assertNotNull($zasha->bonus_matured_at);
        $this->assertSame(Zasha::BONUS_MATURED_TOPUP_FIRST, $zasha->bonus_matured_by);
        $this->assertSame($balanceSebelum, (float) $zasha->balanceFloat);
    }

    public function test_mature_is_idempotent(): void
    {
        $zasha = $this->zashaWithActiveBonus();
        $zasha->matureWelcomeBonus(Zasha::BONUS_MATURED_TOPUP_FIRST);
        $maturedAt = $zasha->fresh()->bonus_matured_at;

        $second = $zasha->fresh()->matureWelcomeBonus(Zasha::BONUS_MATURED_REFERRAL_FIRST);

        $this->assertFalse($second);
        $this->assertEquals($maturedAt, $zasha->fresh()->bonus_matured_at);
        $this->assertSame(Zasha::BONUS_MATURED_TOPUP_FIRST, $zasha->fresh()->bonus_matured_by);
    }

    public function test_mature_no_op_when_bonus_never_active(): void
    {
        $zasha = Zasha::create([
            'nama'        => 'No Bonus',
            'email'       => 'nobonus'.uniqid().'@example.com',
            'hp'          => '8'.random_int(100000000, 999999999),
            'password'    => bcrypt('rahasia12345'),
            'ktp_nik'     => (string) random_int(1000000000000000, 9999999999999999),
            'status'      => 'active',
            'bonus_aktif' => false,
        ]);

        $this->assertFalse($zasha->matureWelcomeBonus(Zasha::BONUS_MATURED_TOPUP_FIRST));
        $this->assertNull($zasha->fresh()->bonus_matured_at);
    }

    public function test_expire_withdraws_full_unused_bonus(): void
    {
        $zasha = $this->zashaWithActiveBonus();
        $this->assertSame((float) Zasha::WELCOME_BONUS_AMOUNT, (float) $zasha->balanceFloat);

        $ditarik = $zasha->expireWelcomeBonus();

        $this->assertSame((float) Zasha::WELCOME_BONUS_AMOUNT, $ditarik);
        $zasha->refresh();
        $this->assertSame(0.0, (float) $zasha->balanceFloat);
        $this->assertFalse($zasha->bonus_aktif);
        $this->assertSame(Zasha::BONUS_MATURED_EXPIRED, $zasha->bonus_matured_by);
    }

    public function test_expire_only_withdraws_unused_portion(): void
    {
        $zasha = $this->zashaWithActiveBonus();
        // Simulasi: Zasha sudah pakai komisi Rp 10.000 dari bonus
        $zasha->withdrawFloat(10000, ['type' => 'komisi_order']);
        $zasha->forceFill(['total_komisi_dibayar' => 10000])->save();
        $zasha->refresh();

        $ditarik = $zasha->expireWelcomeBonus();

        // Sisa bonus = 25000 - 10000 = 15000 → itu yang ditarik
        $this->assertSame(15000.0, $ditarik);
        $this->assertSame(0.0, (float) $zasha->fresh()->balanceFloat);
    }

    public function test_expire_does_not_touch_topup_balance(): void
    {
        $zasha = $this->zashaWithActiveBonus();
        // Zasha topup Rp 50.000 setelah dapat bonus (skenario teoritis;
        // di production topup auto-mature bonus, tapi expireWelcomeBonus
        // standalone harus tetap aman jika dipanggil manual).
        $zasha->depositFloat(50000, ['type' => 'topup']);
        $zasha->refresh();
        $this->assertSame(75000.0, (float) $zasha->balanceFloat);

        $ditarik = $zasha->expireWelcomeBonus();

        // Hanya bonus yang ditarik. Saldo topup Rp 50.000 aman.
        $this->assertSame((float) Zasha::WELCOME_BONUS_AMOUNT, $ditarik);
        $this->assertSame(50000.0, (float) $zasha->fresh()->balanceFloat);
    }
}
