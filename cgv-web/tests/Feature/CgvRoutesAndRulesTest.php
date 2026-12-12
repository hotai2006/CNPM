<?php

namespace Tests\Feature;

use Database\Seeders\CgvDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CgvRoutesAndRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CgvDatabaseSeeder::class);
    }

    public function test_all_21_screens_render_successfully(): void
    {
        $routes = [
            '/auth/login',
            '/auth/register',
            '/auth/forgot-password',
            '/',
            '/movie/PH01',
            '/booking/SC-101/seats',
            '/booking/SC-101/payment',
            '/tickets',
            '/promotions',
            '/ops',
            '/ops/pos',
            '/ops/concessions',
            '/ops/refund',
            '/ops/shift',
            '/ops/checkin',
            '/admin/movies',
            '/admin/rooms',
            '/admin/pricing',
            '/admin/people',
            '/admin/reports',
            '/admin/notifications',
        ];

        foreach ($routes as $url) {
            $resp = $this->get($url);
            $resp->assertStatus(200);
        }
    }

    public function test_booking_and_refund_update_seat_inventory_atomically(): void
    {
        $post = $this->post('/booking/SC-101/complete', [
            'seats' => 'A1,A2',
            'payment_method' => 'MoMo / ZaloPay',
            'voucher_code' => '',
        ]);
        $post->assertRedirect();

        $this->assertDatabaseHas('ve', [
            'ma_suat' => 'SC-101',
            'ma_ghe' => 'P03-A1',
            'trang_thai' => 'Đã bán',
        ]);

        // Thử đặt lại đúng ghế A1 phải bị từ chối
        $dup = $this->post('/booking/SC-101/complete', [
            'seats' => 'A1',
            'payment_method' => 'MoMo / ZaloPay',
        ]);
        $dup->assertRedirect();
        $dup->assertSessionHas('toast_error');

        // Hoàn vé mẫu VE-88412 phải trả D4, D5 về Trống (RB3)
        $refund = $this->post('/ops/refund', [
            'ticket_code' => 'VE-88412',
            'reason' => 'Khách đổi lịch / sai suất',
            'refund_method' => 'Tiền mặt tại quầy',
        ]);
        $refund->assertRedirect();
        $refund->assertSessionHas('toast_success');

        $this->assertDatabaseHas('ve', [
            'ma_suat' => 'SC-101',
            'ma_ghe' => 'P03-D4',
            'trang_thai' => 'Trống',
        ]);
        $this->assertDatabaseHas('don_hang', [
            'ma_don' => 'DH20261130-01',
            'trang_thai' => 'Đã hủy',
        ]);
    }

    public function test_schedule_conflict_rb1_rejects_overlap_and_csv_export_works(): void
    {
        // SC-101 chiếu 19:45 - 21:57 tại P03, dọn phòng 15p -> 22:00 xung đột, 22:20 hợp lệ
        $conflict = $this->post('/admin/movies', [
            'action' => 'publish_schedule',
            'sched_movie' => 'PH01',
            'sched_room' => 'P03',
            'sched_date' => '30/11/2026',
            'sched_time' => '22:00',
        ]);
        $conflict->assertSessionHas('active_modal', 'schedule-conflict');

        $valid = $this->post('/admin/movies', [
            'action' => 'publish_schedule',
            'sched_movie' => 'PH01',
            'sched_room' => 'P03',
            'sched_date' => '30/11/2026',
            'sched_time' => '22:20',
        ]);
        $valid->assertSessionHas('toast_success');

        $csv = $this->get('/admin/reports/export-csv');
        $csv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
    }

    public function test_auth_pos_concessions_checkin_and_admin_actions_persist_to_db(): void
    {
        // Login Staff & Manager
        $this->post('/auth/login', ['identifier' => 'NV01', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('ops.overview'));
        $this->post('/auth/login', ['identifier' => 'QL01', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('admin.movies'));

        // POS bán vé tại quầy
        $this->post('/ops/pos', [
            'ma_suat' => 'SC-101',
            'seats' => 'A3,A4',
            'combo_quantities' => ['CB01' => 1],
            'member_phone' => '0909123456',
            'payment_method' => 'Tiền mặt tại quầy',
        ])->assertSessionHas('toast_success');
        $this->assertDatabaseHas('ve', ['ma_suat' => 'SC-101', 'ma_ghe' => 'P03-A3', 'trang_thai' => 'Đã bán']);

        // Bán combo riêng 0 vé (RB5)
        $this->post('/ops/concessions', [
            'action' => 'create',
            'combo_quantities' => ['CB01' => 1, 'CB04' => 1],
            'payment_method' => 'Tiền mặt tại quầy F&B',
        ])->assertSessionHas('toast_success');

        // Soát vé QR từ chối nhãn tuổi VE-88410 và cho vào phòng VE-88412
        $this->post('/ops/checkin', ['action' => 'inspect', 'scan_code' => 'VE-88410'])
            ->assertSessionHas('active_modal', 'age-denied');
        $this->post('/ops/checkin', ['action' => 'admit', 'scan_code' => 'VE-88412'])
            ->assertSessionHas('toast_success');
        $this->assertDatabaseHas('ve', ['ma_suat' => 'SC-101', 'ma_ghe' => 'P03-D4', 'trang_thai' => 'Đã sử dụng']);

        // Cập nhật ghế bảo trì ở Admin Rooms + phê duyệt đối soát ca ở Reports
        $this->post('/admin/rooms', ['action' => 'paint_seat', 'ma_phong' => 'P03', 'seat_code' => 'A5', 'brush' => 'maintenance'])
            ->assertRedirect();
        $this->assertDatabaseHas('ghe', ['ma_ghe' => 'P03-A5', 'trang_thai' => 'Bảo trì']);

        $this->post('/admin/reports/approve', ['ma_bb' => 'BB-3011-C2', 'recon_note' => 'Đã kiểm tra khớp'])
            ->assertRedirect();
        $this->assertDatabaseHas('bien_ban_ban_giao_ca', ['ma_bb' => 'BB-3011-C2', 'trang_thai' => 'Đã phê duyệt']);
    }
}
