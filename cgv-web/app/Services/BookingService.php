<?php

namespace App\Services;

use App\Models\Combo;
use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\SuatChieu;
use App\Models\ThamSo;
use App\Models\TheHoiVien;
use App\Models\Ve;
use App\Models\Voucher;
use App\Repositories\BangGiaKhuyenMaiRepository;
use App\Repositories\DonHangVeRepository;
use App\Repositories\KhachHangRepository;
use App\Repositories\SuatChieuRepository;
use App\Support\CgvFormat;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Tầng nghiệp vụ (BLL / BUS): DatVeBUS, VeBUS, ThanhToanBUS.
 */
class BookingService
{
    public function __construct(
        private SuatChieuRepository $showtimeRepo,
        private DonHangVeRepository $orderRepo,
        private KhachHangRepository $customerRepo,
        private BangGiaKhuyenMaiRepository $pricingRepo,
    ) {}

    /**
     * Xây dựng bản đồ ghế + đơn giá từng ghế cho một suất chiếu (dùng chung cho Đặt vé & POS).
     *
     * @return array<string, array{type: string, status: string, roomMaintenance: bool, price: int}>
     */
    public function buildSeatInventory(SuatChieu $showtime): array
    {
        $tickets = $this->orderRepo->ticketsForShowtime($showtime->ma_suat);
        $inventory = [];

        foreach ($tickets as $ve) {
            if (! $ve->ghe) {
                continue;
            }
            $code = $ve->ghe->hang_ghe.$ve->ghe->so_thu_tu;
            $inventory[$code] = [
                'type' => $ve->ghe->loai_ghe,
                'status' => $ve->trang_thai,
                'roomMaintenance' => $ve->ghe->trang_thai === 'Bảo trì',
                'price' => $this->pricingRepo->resolveSeatPrice(
                    $ve->ghe->loai_ghe,
                    $showtime->dinh_dang_chieu,
                    'Cuối tuần',
                    'Sau 17:00',
                    (int) $showtime->gia_co_ban
                ),
            ];
        }

        return $inventory;
    }

    /**
     * Chọn mặc định tối đa 2 ghế trống hợp lệ (ưu tiên D4/D5 hoặc hàng D, không bao giờ trả về ghế đã bán).
     *
     * @param  array<string, array{type: string, status: string, roomMaintenance: bool, price: int}>  $seatInventory
     * @return string[]
     */
    public function pickDefaultAvailableSeats(array $seatInventory): array
    {
        $isAvailable = fn (string $code): bool => isset($seatInventory[$code])
            && $seatInventory[$code]['status'] === 'Trống'
            && ! $seatInventory[$code]['roomMaintenance'];

        foreach ([['D4', 'D5'], ['D6', 'D7'], ['C3', 'C4']] as $pair) {
            if ($isAvailable($pair[0]) && $isAvailable($pair[1])) {
                return $pair;
            }
        }

        $picked = [];
        foreach ($seatInventory as $code => $info) {
            if ($info['status'] === 'Trống' && ! $info['roomMaintenance']) {
                $picked[] = $code;
                if (count($picked) >= 2) {
                    break;
                }
            }
        }

        return $picked;
    }

    /**
     * Tính chi tiết giá vé theo bảng giá động, combo, voucher và đổi điểm (RB2, RB4, RB6).
     *
     * @param  string[]  $seatCodes
     * @param  array<string, int>  $comboQuantities
     * @return array<string, mixed>
     */
    public function calculateSummary(
        SuatChieu $showtime,
        array $seatCodes,
        array $comboQuantities,
        string $voucherCode = '',
        bool $redeemPoints = false,
        ?KhachHang $customer = null
    ): array {
        $seatCodes = array_values(array_unique(array_filter(array_map('strtoupper', $seatCodes))));
        $seatsByCode = [];
        if ($showtime->phongChieu) {
            foreach ($showtime->phongChieu->ghes as $ghe) {
                $seatsByCode[$ghe->hang_ghe.$ghe->so_thu_tu] = $ghe;
            }
        }

        $ticketSubtotal = 0;
        $seatPrices = [];
        $hasVip = false;
        $hasSweetbox = false;

        foreach ($seatCodes as $code) {
            $ghe = $seatsByCode[$code] ?? null;
            $loaiGhe = $ghe?->loai_ghe ?? (
                str_starts_with($code, 'C') || str_starts_with($code, 'D')
                    ? 'VIP'
                    : (str_starts_with($code, 'E') ? 'Sweetbox' : 'Thường')
            );
            if ($loaiGhe === 'VIP') {
                $hasVip = true;
            }
            if ($loaiGhe === 'Sweetbox') {
                $hasSweetbox = true;
            }

            $price = $this->pricingRepo->resolveSeatPrice(
                $loaiGhe,
                $showtime->dinh_dang_chieu,
                'Cuối tuần',
                'Sau 17:00',
                (int) $showtime->gia_co_ban
            );
            $seatPrices[$code] = $price;
            $ticketSubtotal += $price;
        }

        $combos = $this->pricingRepo->allCombos()->keyBy('ma_combo');
        $comboLines = [];
        $comboSubtotal = 0;
        $comboCount = 0;
        $comboNames = [];

        foreach ($comboQuantities as $comboId => $qty) {
            $qty = max(0, (int) $qty);
            if ($qty === 0 || ! isset($combos[$comboId])) {
                continue;
            }
            /** @var Combo $c */
            $c = $combos[$comboId];
            $lineTotal = (int) $c->don_gia * $qty;
            $comboSubtotal += $lineTotal;
            $comboCount += $qty;
            $comboNames[] = $qty.' × '.$c->ten_combo;
            $comboLines[] = [
                'ma_combo' => $c->ma_combo,
                'ten_combo' => $c->ten_combo,
                'so_luong' => $qty,
                'don_gia' => (int) $c->don_gia,
                'thanh_tien' => $lineTotal,
            ];
        }

        $discount = 0;
        $appliedVoucher = null;
        if (trim($voucherCode) !== '') {
            $v = $this->pricingRepo->findVoucher($voucherCode);
            if ($v && $v->trang_thai === 'Còn hiệu lực' && $v->so_luot_con_lai > 0 && $ticketSubtotal >= (int) $v->don_toi_thieu) {
                $appliedVoucher = $v;
                $discount += $v->loai_giam === 'fixed'
                    ? (int) $v->gia_tri_giam
                    : (int) round(($ticketSubtotal * (int) $v->gia_tri_giam) / 100);
            }
        }

        $card = $customer?->theHoiVien;
        $redeemCost = ThamSo::intValue('REDEEM_POINTS_COST', 500);
        $redeemDiscount = ThamSo::intValue('REDEEM_DISCOUNT_AMOUNT', 50000);
        if ($redeemPoints && $card && $card->diem_tich_luy >= $redeemCost) {
            $discount += $redeemDiscount;
        }
        $discount = min($discount, $ticketSubtotal);
        $totalPayable = max(0, $ticketSubtotal + $comboSubtotal - $discount);

        $uniquePrices = array_values(array_unique(array_values($seatPrices)));
        $seatCount = count($seatCodes);
        $unitPriceLabel = $seatCount === 0
            ? '0 vé'
            : (count($uniquePrices) === 1
                ? $seatCount.' vé × '.CgvFormat::vnd($uniquePrices[0])
                : $seatCount.' vé');

        return [
            'seats' => $seatCodes,
            'seatPrices' => $seatPrices,
            'seatTierLabel' => $hasSweetbox ? 'Ghế Sweetbox' : ($hasVip ? 'Ghế VIP' : 'Ghế Thường'),
            'seatTierTicketBadge' => $hasSweetbox ? 'SWEETBOX' : ($hasVip ? 'GHẾ VIP' : 'GHẾ THƯỜNG'),
            'unitPriceLabel' => $unitPriceLabel,
            'ticketSubtotal' => $ticketSubtotal,
            'comboLines' => $comboLines,
            'comboSubtotal' => $comboSubtotal,
            'comboCount' => $comboCount,
            'comboSummary' => $comboNames ? implode(', ', $comboNames) : 'Không kèm combo',
            'appliedVoucher' => $appliedVoucher,
            'discount' => $discount,
            'totalPayable' => $totalPayable,
        ];
    }

    /**
     * Khóa ghế và hoàn tất đặt vé (hoặc bán tại quầy) trong 1 giao dịch nguyên tử (RB2, RB4, RB5, RB6, RB7, RB8).
     *
     * @param  string[]  $seatCodes
     * @param  array<string, int>  $comboQuantities
     */
    public function completeOrder(array $params): DonHang
    {
        $maxSeats = ThamSo::intValue('SO_GHE_TOI_DA', 8);
        $seatCodes = array_values(array_unique(array_filter(array_map('strtoupper', $params['seats'] ?? []))));

        if (count($seatCodes) === 0 || count($seatCodes) > $maxSeats) {
            throw new RuntimeException("Vui lòng chọn từ 1 đến tối đa {$maxSeats} ghế cho mỗi đơn.");
        }

        return DB::transaction(function () use ($params, $seatCodes) {
            $showtime = $this->showtimeRepo->findDetailed($params['ma_suat']);
            $customer = ! empty($params['ma_kh'])
                ? $this->customerRepo->findCustomerWithCard($params['ma_kh'])
                : (! empty($params['member_phone']) ? $this->customerRepo->findByPhoneOrEmail($params['member_phone']) : null);

            $summary = $this->calculateSummary(
                $showtime,
                $seatCodes,
                $params['combo_quantities'] ?? [],
                $params['voucher_code'] ?? '',
                (bool) ($params['redeem_points'] ?? false),
                $customer
            );

            // Kiểm tra từng ghế thuộc đúng phòng của suất chiếu & còn Trống (RB2 + chống trùng ghế)
            $seatIds = [];
            foreach ($seatCodes as $code) {
                $seatIds[$code] = $showtime->ma_phong.'-'.$code;
            }

            $tickets = Ve::where('ma_suat', $showtime->ma_suat)
                ->whereIn('ma_ghe', array_values($seatIds))
                ->lockForUpdate()
                ->get()
                ->keyBy('ma_ghe');

            foreach ($seatCodes as $code) {
                $maGhe = $seatIds[$code];
                /** @var Ve|null $ve */
                $ve = $tickets[$maGhe] ?? null;
                if (! $ve || $ve->trang_thai !== 'Trống') {
                    throw new RuntimeException("Ghế {$code} vừa được người khác giữ hoặc đã bán. Vui lòng chọn ghế khác.");
                }
            }

            $orderCode = 'DH'.now()->format('Ymd').'-'.str_pad((string) (DonHang::count() + 10), 2, '0', STR_PAD_LEFT).random_int(10, 99);
            $ticketSuffix = (string) random_int(10000, 99999);
            $ticketCode = 'VE-'.$ticketSuffix;
            $fbCode = $summary['comboSubtotal'] > 0 ? '#FB'.substr($ticketSuffix, 0, 3) : null;

            $don = $this->orderRepo->createOrderRecord([
                'ma_don' => $orderCode,
                'ma_kh' => $customer?->ma_kh,
                'ma_nv' => $params['ma_nv'] ?? null,
                'ma_voucher' => $summary['appliedVoucher']?->ma_voucher,
                'kenh_ban' => ($params['is_pos'] ?? false) ? 'Quầy' : 'Trực tuyến',
                'thoi_gian_tao' => now(),
                'tong_tien_ve' => $summary['ticketSubtotal'],
                'tong_tien_combo' => $summary['comboSubtotal'],
                'tien_giam_gia' => $summary['discount'],
                'tong_thanh_toan' => $summary['totalPayable'],
                'phuong_thuc' => $params['payment_method'] ?? 'MoMo / ZaloPay',
                'ma_suat' => $showtime->ma_suat,
                'ma_ve_hien_thi' => $ticketCode,
                'ma_fb_hien_thi' => $fbCode,
                'ghe_tom_tat' => implode(', ', $seatCodes),
                'hang_ghe_label' => $summary['seatTierTicketBadge'] ?? 'GHẾ VIP',
                'combo_tom_tat' => $summary['comboSummary'],
                'so_luong_combo' => $summary['comboCount'],
                'ten_nguoi_giu' => $customer?->ho_ten ?? 'Khách vãng lai',
                'nam_sinh_nguoi_giu' => $customer?->ngay_sinh ? (int) $customer->ngay_sinh->format('Y') : 2000,
                'trang_thai' => 'Đã thanh toán',
            ], $summary['comboLines']);

            // Cập nhật trạng thái từng vé sang Đã bán & sinh mã QR duy nhất (RB3)
            foreach ($seatCodes as $idx => $code) {
                $maGhe = $seatIds[$code];
                $ve = $tickets[$maGhe];
                $ve->update([
                    'ma_don' => $don->ma_don,
                    'trang_thai' => 'Đã bán',
                    'gia_ban' => $summary['seatPrices'][$code] ?? (int) $showtime->gia_co_ban,
                    'ma_qr' => $idx === 0 ? $ticketCode : $ticketCode.'-'.$code,
                    'thoi_gian_giu_cho' => null,
                ]);
            }

            // Trừ lượt voucher nguyên tử (RB6)
            if ($summary['appliedVoucher']) {
                /** @var Voucher $v */
                $v = $summary['appliedVoucher'];
                $v->decrement('so_luot_con_lai');
            }

            // Ghi nhận duy nhất 1 giao dịch thành công (RB7)
            $this->orderRepo->recordPaymentTransaction([
                'ma_giao_dich' => 'GD-'.now()->format('Ymd').'-'.random_int(1000, 9999),
                'ma_don' => $don->ma_don,
                'loai_giao_dich' => 'Thanh toán',
                'phuong_thuc' => $don->phuong_thuc,
                'so_tien' => $don->tong_thanh_toan,
                'thoi_gian' => now(),
                'ma_tham_chieu' => $params['payment_reference'] ?? ('REF-'.$orderCode.'-'.random_int(100, 999)),
                'trang_thai' => 'Thành công',
            ]);

            // Tích điểm & xét nâng hạng hội viên (Bảng 2.19, RB8)
            if ($customer && $customer->theHoiVien) {
                $redeemCost = ThamSo::intValue('REDEEM_POINTS_COST', 500);
                $this->applyLoyaltyChange(
                    $customer->theHoiVien,
                    $don->tong_thanh_toan,
                    ! empty($params['redeem_points']) ? -$redeemCost : 0,
                    ($params['is_pos'] ?? false) ? 'Tích điểm mua vé tại quầy' : 'Tích điểm đặt vé'
                );
            }

            return $don->fresh(['suatChieu.phim', 'suatChieu.phongChieu']);
        });
    }

    /**
     * Bán combo bắp nước riêng tại quầy (0 vé, ≥ 1 combo theo RB5).
     *
     * @param  array<string, int>  $comboQuantities
     */
    public function createConcessionOrder(array $comboQuantities, string $paymentMethod, string $maNv = 'NV01', ?string $paymentReference = null): DonHang
    {
        $combos = $this->pricingRepo->allCombos()->keyBy('ma_combo');
        $lines = [];
        $total = 0;
        $count = 0;
        $names = [];

        foreach ($comboQuantities as $id => $qty) {
            $qty = max(0, (int) $qty);
            if ($qty === 0 || ! isset($combos[$id])) {
                continue;
            }
            $c = $combos[$id];
            $sub = (int) $c->don_gia * $qty;
            $total += $sub;
            $count += $qty;
            $names[] = $qty.' × '.$c->ten_combo;
            $lines[] = [
                'ma_combo' => $c->ma_combo,
                'so_luong' => $qty,
                'don_gia' => (int) $c->don_gia,
                'thanh_tien' => $sub,
            ];
        }

        if ($count === 0) {
            throw new RuntimeException('Vui lòng chọn ít nhất 1 combo trước khi lập hóa đơn.');
        }

        return DB::transaction(function () use ($lines, $total, $count, $names, $paymentMethod, $maNv, $paymentReference) {
            $orderCode = 'HD-FB-'.random_int(2100, 9999);
            $don = $this->orderRepo->createOrderRecord([
                'ma_don' => $orderCode,
                'ma_nv' => $maNv,
                'kenh_ban' => 'Quầy',
                'thoi_gian_tao' => now(),
                'tong_tien_ve' => 0,
                'tong_tien_combo' => $total,
                'tien_giam_gia' => 0,
                'tong_thanh_toan' => $total,
                'phuong_thuc' => $paymentMethod,
                'ma_fb_hien_thi' => '#FB'.random_int(100, 999),
                'combo_tom_tat' => implode(', ', $names),
                'so_luong_combo' => $count,
                'ten_nguoi_giu' => 'Khách mua F&B tại quầy',
                'trang_thai' => 'Đã thanh toán',
            ], $lines);

            $this->orderRepo->recordPaymentTransaction([
                'ma_giao_dich' => 'GD-FB-'.random_int(10000, 99999),
                'ma_don' => $don->ma_don,
                'loai_giao_dich' => 'Thanh toán',
                'phuong_thuc' => $paymentMethod,
                'so_tien' => $total,
                'thoi_gian' => now(),
                'ma_tham_chieu' => $paymentReference ?? ('FB-'.$orderCode),
                'trang_thai' => 'Thành công',
            ]);

            return $don;
        });
    }

    public function applyLoyaltyChange(TheHoiVien $card, int $spendDelta, int $redeemDelta, string $title): void
    {
        $vndPerPoint = max(1000, ThamSo::intValue('LOYALTY_VND_PER_POINT', 10000));
        $earned = $spendDelta >= 0 ? (int) round($spendDelta / $vndPerPoint) : -(int) round(abs($spendDelta) / $vndPerPoint);
        $newPoints = max(0, $card->diem_tich_luy + $earned + $redeemDelta);
        $newSpend = max(0, (int) $card->tong_chi_tieu_nam + $spendDelta);

        $goldMin = ThamSo::intValue('NGUONG_GOLD', 4000000);
        $vipMin = ThamSo::intValue('NGUONG_VIP', 10000000);
        $tier = $card->hang_the;
        if ($newSpend >= $vipMin) {
            $tier = 'VIP';
        } elseif ($newSpend >= $goldMin) {
            $tier = 'Gold Member';
        }

        $card->update([
            'diem_tich_luy' => $newPoints,
            'tong_chi_tieu_nam' => $newSpend,
            'hang_the' => $tier,
        ]);

        if ($redeemDelta !== 0) {
            $this->customerRepo->addPointActivity($card->ma_the, 'Đổi điểm giảm giá đơn', $redeemDelta);
        }
        if ($earned !== 0) {
            $this->customerRepo->addPointActivity($card->ma_the, $title, $earned);
        }
    }
}
