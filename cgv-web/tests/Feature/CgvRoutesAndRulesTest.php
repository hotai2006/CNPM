<?php

namespace Tests\Feature;

use Database\Seeders\CgvDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
        // Các trang xác thực mở cho khách chưa đăng nhập
        foreach (['/auth/login', '/auth/register', '/auth/forgot-password'] as $url) {
            $this->get($url)->assertStatus(200);
        }

        // Khu vực khách hàng yêu cầu đăng nhập khách hàng
        $this->post('/auth/login', ['identifier' => 'minhanh@gmail.com', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('home'));
        foreach (['/', '/schedule', '/movie/PH01', '/booking/SC-101/seats', '/booking/SC-101/payment', '/tickets', '/promotions'] as $url) {
            $this->get($url)->assertStatus(200);
        }

        // Khu vực vận hành & quản trị theo quyền nhân viên / quản lý
        $this->post('/auth/login', ['identifier' => 'QL01', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('admin.movies'));
        foreach ([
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
        ] as $url) {
            $this->get($url)->assertStatus(200);
        }
    }

    public function test_booking_and_refund_update_seat_inventory_atomically(): void
    {
        $this->post('/auth/login', ['identifier' => 'minhanh@gmail.com', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('home'));

        $post = $this->post('/booking/SC-101/complete', [
            'seats' => 'A1,A2',
            'payment_method' => 'VietQR / Ngân hàng (payOS)',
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
            'payment_method' => 'VietQR / Ngân hàng (payOS)',
        ]);
        $dup->assertRedirect();
        $dup->assertSessionHas('toast_error');

        // Đăng nhập nhân viên POS để thực hiện hoàn vé mẫu VE-88412 (RB3)
        $this->post('/auth/login', ['identifier' => 'NV01', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('ops.overview'));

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
        $this->post('/auth/login', ['identifier' => 'QL01', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('admin.movies'));

        // SC-101 chiếu 19:45 - 21:57 ngày mai tại P03, dọn phòng 15p -> 22:00 xung đột, 22:20 hợp lệ
        $tomorrowDmy = now('Asia/Ho_Chi_Minh')->addDay()->format('d/m/Y');
        $conflict = $this->post('/admin/movies', [
            'action' => 'publish_schedule',
            'sched_movie' => 'PH01',
            'sched_room' => 'P03',
            'sched_date' => $tomorrowDmy,
            'sched_time' => '22:00',
        ]);
        $conflict->assertSessionHas('active_modal', 'schedule-conflict');

        $valid = $this->post('/admin/movies', [
            'action' => 'publish_schedule',
            'sched_movie' => 'PH01',
            'sched_room' => 'P03',
            'sched_date' => $tomorrowDmy,
            'sched_time' => '22:20',
        ]);
        $valid->assertSessionHas('toast_success');

        $csv = $this->get('/admin/reports/export-csv');
        $csv->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
    }

    public function test_auth_pos_concessions_checkin_and_admin_actions_persist_to_db(): void
    {
        // Login Staff NV01 để bán vé POS & F&B
        $this->post('/auth/login', ['identifier' => 'NV01', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('ops.overview'));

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

        // Soát vé QR (NV02 có quyền SOAT_VE)
        $this->post('/auth/login', ['identifier' => 'NV02', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('ops.overview'));
        $this->post('/ops/checkin', ['action' => 'inspect', 'scan_code' => 'VE-88410'])
            ->assertSessionHas('active_modal', 'age-denied');
        $this->post('/ops/checkin', ['action' => 'admit', 'scan_code' => 'VE-88412'])
            ->assertSessionHas('toast_success');
        $this->assertDatabaseHas('ve', ['ma_suat' => 'SC-101', 'ma_ghe' => 'P03-D4', 'trang_thai' => 'Đã sử dụng']);

        // Đăng nhập Quản lý QL01 để sửa phòng & duyệt đối soát
        $this->post('/auth/login', ['identifier' => 'QL01', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('admin.movies'));
        $this->post('/admin/rooms', ['action' => 'paint_seat', 'ma_phong' => 'P03', 'seat_code' => 'A5', 'brush' => 'maintenance'])
            ->assertRedirect();
        $this->assertDatabaseHas('ghe', ['ma_ghe' => 'P03-A5', 'trang_thai' => 'Bảo trì']);

        $this->post('/admin/reports/approve', ['ma_bb' => 'BB-3011-C2', 'recon_note' => 'Đã kiểm tra khớp'])
            ->assertRedirect();
        $this->assertDatabaseHas('bien_ban_ban_giao_ca', ['ma_bb' => 'BB-3011-C2', 'trang_thai' => 'Đã phê duyệt']);
    }

    public function test_payos_vietqr_checkout_and_polling_finalize_order_idempotently(): void
    {
        $checksumKey = str_repeat('a', 64);
        config([
            'services.payos.client_id' => 'test-client-id',
            'services.payos.api_key' => 'test-api-key',
            'services.payos.checksum_key' => $checksumKey,
            'services.payos.base_url' => 'https://api-merchant.payos.vn',
        ]);

        $sampleQr = '00020101021238570010A0000007270127000697042201130399998888770208QRIBFTTA530370454063090005802VN62130809CGV1234566304ABCD';

        Http::fake([
            'https://api-merchant.payos.vn/v2/payment-requests' => function ($request) use ($checksumKey, $sampleQr) {
                $body = $request->data();
                $expectedSig = hash_hmac(
                    'sha256',
                    "amount={$body['amount']}&cancelUrl={$body['cancelUrl']}&description={$body['description']}&orderCode={$body['orderCode']}&returnUrl={$body['returnUrl']}",
                    $checksumKey
                );
                $this->assertSame($expectedSig, $body['signature']);
                $this->assertLessThanOrEqual(9, strlen($body['description']));

                return Http::response([
                    'code' => '00',
                    'desc' => 'success',
                    'data' => [
                        'bin' => '970422',
                        'accountNumber' => '039999888877',
                        'accountName' => 'VAN TAI',
                        'amount' => $body['amount'],
                        'description' => $body['description'],
                        'orderCode' => 987654321,
                        'currency' => 'VND',
                        'paymentLinkId' => 'link-payos-987654321',
                        'status' => 'PENDING',
                        'qrCode' => $sampleQr,
                        'checkoutUrl' => 'https://pay.payos.vn/web/link-payos-987654321',
                    ],
                ], 200);
            },
            'https://api-merchant.payos.vn/v2/payment-requests/987654321' => Http::response([
                'code' => '00',
                'desc' => 'success',
                'data' => [
                    'orderCode' => 987654321,
                    'status' => 'PAID',
                    'amount' => 309000,
                ],
            ], 200),
        ]);

        // Đăng nhập khách hàng trước khi mở trang thanh toán
        $this->post('/auth/login', ['identifier' => 'minhanh@gmail.com', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('home'));

        $this->withSession([
            'booking_draft' => [
                'showtimeId' => 'SC-101',
                'selectedSeats' => ['A1', 'A2'],
                'comboQuantities' => ['CB01' => 1, 'CB02' => 0],
                'voucherCode' => 'CGV-GOLD-50K',
                'redeemPoints' => false,
                'paymentMethod' => 'VietQR / Ngân hàng (payOS)',
            ],
        ])->get('/booking/SC-101/payment')
            ->assertStatus(200)
            ->assertSee('MB Bank')
            ->assertSee('039999888877')
            ->assertSee('VAN TAI')
            ->assertSee('https://pay.payos.vn/web/link-payos-987654321');

        // Polling xác nhận PAID -> xuất vé và ghi giao dịch PAYOS-987654321
        $status1 = $this->getJson('/payos/status/987654321');
        $status1->assertStatus(200)->assertJson([
            'ok' => true,
            'paid' => true,
            'status' => 'PAID',
        ]);
        $orderId = $status1->json('orderId');
        $this->assertNotEmpty($orderId);

        $this->assertDatabaseHas('giao_dich_thanh_toan', [
            'ma_don' => $orderId,
            'ma_tham_chieu' => 'PAYOS-987654321',
            'trang_thai' => 'Thành công',
        ]);
        $this->assertDatabaseHas('ve', [
            'ma_suat' => 'SC-101',
            'ma_ghe' => 'P03-A1',
            'trang_thai' => 'Đã bán',
        ]);

        // Gọi lại lần 2 phải idempotent
        $this->getJson('/payos/status/987654321')
            ->assertStatus(200)
            ->assertJson([
                'paid' => true,
                'orderId' => $orderId,
            ]);
    }

    public function test_payos_webhook_signature_validation_and_pos_concessions_qr(): void
    {
        $checksumKey = str_repeat('b', 64);
        config([
            'services.payos.client_id' => 'test-client-id',
            'services.payos.api_key' => 'test-api-key',
            'services.payos.checksum_key' => $checksumKey,
            'services.payos.base_url' => 'https://api-merchant.payos.vn',
        ]);

        Http::fake([
            'https://api-merchant.payos.vn/v2/payment-requests' => fn ($req) => Http::response([
                'code' => '00',
                'desc' => 'success',
                'data' => [
                    'bin' => '970436',
                    'accountNumber' => '1012345678',
                    'accountName' => 'VAN TAI',
                    'amount' => $req->data()['amount'],
                    'description' => $req->data()['description'],
                    'orderCode' => 777888999,
                    'status' => 'PENDING',
                    'qrCode' => '00020101021238570010A000000727012700069704360110101234567853037045802VN63041234',
                    'checkoutUrl' => 'https://pay.payos.vn/web/pos-fb-777888999',
                ],
            ], 200),
        ]);

        $this->post('/auth/login', ['identifier' => 'NV01', 'password' => 'cgv2026demo'])
            ->assertRedirect(route('ops.overview'));

        // Tạo QR payOS cho quầy F&B
        $this->postJson('/payos/create', [
            'flow' => 'concessions',
            'combo_quantities' => ['CB01' => 1, 'CB04' => 1],
            'payment_method' => 'QR / Ví điện tử',
        ])->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.bankName', 'Vietcombank');

        // Webhook chữ ký sai phải bị từ chối (400)
        $webhookData = [
            'accountNumber' => '1012345678',
            'amount' => 158000,
            'code' => '00',
            'currency' => 'VND',
            'desc' => 'success',
            'description' => 'CGV888999',
            'orderCode' => 777888999,
            'paymentLinkId' => 'link-777888999',
        ];
        $this->postJson('/payos/webhook', [
            'code' => '00',
            'success' => true,
            'data' => $webhookData,
            'signature' => 'invalid-signature',
        ])->assertStatus(400);

        // Webhook chữ ký chuẩn HMAC-SHA256 hợp lệ -> xác nhận đơn F&B thành công (200)
        $sorted = $webhookData;
        ksort($sorted);
        $sigStr = implode('&', array_map(fn ($k, $v) => $k.'='.$v, array_keys($sorted), $sorted));
        $validSig = hash_hmac('sha256', $sigStr, $checksumKey);

        $this->postJson('/payos/webhook', [
            'code' => '00',
            'desc' => 'success',
            'success' => true,
            'data' => $webhookData,
            'signature' => $validSig,
        ])->assertStatus(200)->assertJson(['error' => 0]);

        $this->assertDatabaseHas('giao_dich_thanh_toan', [
            'ma_tham_chieu' => 'PAYOS-777888999',
            'so_tien' => 158000,
            'trang_thai' => 'Thành công',
        ]);
    }
}
