<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use Throwable;

/**
 * Helpers dùng chung cho định dạng tiền tệ, nhãn phân loại tuổi, ngày tháng, QR SVG và đặc tả hộp thoại hệ thống.
 */
class CgvFormat
{
    public static function vnd(int|float|string $amount): string
    {
        return number_format((float) $amount, 0, ',', '.').' đ';
    }

    public static function parseDate(?string $input, ?string $fallback = null): ?string
    {
        $clean = trim((string) $input);
        if ($clean === '') {
            return $fallback;
        }

        try {
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $clean)) {
                return Carbon::createFromFormat('d/m/Y', $clean)->format('Y-m-d');
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean)) {
                return Carbon::createFromFormat('Y-m-d', $clean)->format('Y-m-d');
            }

            return Carbon::parse($clean)->format('Y-m-d');
        } catch (Throwable) {
            return $fallback;
        }
    }

    public static function tierShortLabel(?string $tier): string
    {
        $clean = trim((string) $tier);
        if (strcasecmp($clean, 'Gold Member') === 0) {
            return 'Gold';
        }

        return $clean !== '' ? $clean : 'Member';
    }

    public static function tierBadge(?string $tier): string
    {
        return strtoupper(self::tierShortLabel($tier));
    }

    public static function ageBadgeClass(string $rating): string
    {
        return match (strtoupper(trim($rating))) {
            'T18', 'C18' => 'bg-rose-500/20 text-rose-300',
            'T16', 'C16' => 'bg-amber-500/20 text-amber-300',
            'T13', 'C13' => 'bg-sky-500/20 text-sky-300',
            'K' => 'bg-teal-500/20 text-teal-300',
            'C' => 'bg-red-700/25 text-red-300',
            'P' => 'bg-emerald-500/20 text-emerald-300',
            default => 'bg-amber-500/20 text-amber-300',
        };
    }

    public static function ageDescription(string $rating): string
    {
        return match (strtoupper(trim($rating))) {
            'T18', 'C18' => 'TỪ ĐỦ 18 TUỔI',
            'T16', 'C16' => 'TỪ ĐỦ 16 TUỔI',
            'T13', 'C13' => 'TỪ ĐỦ 13 TUỔI',
            'K' => 'DƯỚI 13 TUỔI CẦN NGƯỜI BẢO HỘ',
            'C' => 'KHÔNG ĐƯỢC PHÉP PHỔ BIẾN',
            default => 'PHỔ BIẾN MỌI LỨA TUỔI',
        };
    }

    public static function ageAudienceSentence(string $rating): string
    {
        return match (strtoupper(trim($rating))) {
            'T18', 'C18' => 'Dành cho khán giả từ đủ 18 tuổi',
            'T16', 'C16' => 'Dành cho khán giả từ đủ 16 tuổi',
            'T13', 'C13' => 'Dành cho khán giả từ đủ 13 tuổi',
            'K' => 'Dành cho khán giả dưới 13 tuổi có người bảo hộ',
            'C' => 'Phim không được phép phổ biến',
            default => 'Phim dành cho mọi lứa tuổi',
        };
    }

    public static function requiredMinAge(string $rating): int
    {
        return match (strtoupper(trim($rating))) {
            'T18', 'C18' => 18,
            'T16', 'C16' => 16,
            'T13', 'C13' => 13,
            default => 0,
        };
    }

    /**
     * Kiểm tra đường dẫn video nền gốc (.mp4 / .webm / .ogg) và tìm ảnh thumbnail first-frame đi kèm.
     *
     * @return array{kind: string, videoUrl: ?string, posterUrl: ?string}
     */
    public static function trailerEmbed(?string $url): array
    {
        $clean = trim((string) $url);
        if ($clean !== '' && preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $clean)) {
            $poster = null;
            if (str_starts_with($clean, '/videos/')) {
                $candidate = preg_replace('/\.(mp4|webm|ogg)(\?.*)?$/i', '-poster.jpg', $clean);
                if ($candidate && is_file(public_path(ltrim($candidate, '/')))) {
                    $poster = $candidate;
                }
            }

            return [
                'kind' => 'video',
                'videoUrl' => $clean,
                'posterUrl' => $poster,
            ];
        }

        return ['kind' => 'none', 'videoUrl' => null, 'posterUrl' => null];
    }

    public static function qrSvg(string $value, int $size = 104, int $margin = 0): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, $margin),
            new SvgImageBackEnd()
        );
        $svg = (new Writer($renderer))->writeString($value !== '' ? $value : 'CGV-EMPTY');

        return preg_replace('/<\?xml[^>]*\?>\s*/', '', $svg) ?: $svg;
    }

    /**
     * 9 hộp thoại chuẩn tương ứng SystemModalsDialog (Chương 8 & mục 3.3.4).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function systemModals(): array
    {
        return [
            [
                'kind' => 'payment-success',
                'title' => 'Thanh toán thành công',
                'badge' => '✓ HOÀN TẤT',
                'tone' => 'success',
                'lines' => [
                    'Đơn DH20261130-01 đã thanh toán 309.000 đ.',
                    'Vé VE-88412 · Ghế D4, D5 · P03 IMAX · 19:45.',
                    'Đã cộng +30 điểm vào thẻ CGV-HV-009182.',
                ],
                'primaryLabel' => 'Xem vé QR',
                'primaryUrl' => route('tickets.index'),
                'secondaryLabel' => 'Đóng',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'payment-pending',
                'title' => 'Chờ xác nhận giao dịch',
                'badge' => '◷ ĐANG XỬ LÝ',
                'tone' => 'warning',
                'lines' => [
                    'Hệ thống đang kiểm tra GD-20261130-9012.',
                    'Ghế D4, D5 vẫn được tạm giữ.',
                    'Nếu đã bị trừ tiền, vui lòng không thanh toán lại.',
                ],
                'primaryLabel' => 'Kiểm tra lại',
                'primaryUrl' => null,
                'primaryOpensModal' => 'payment-success',
                'primaryToast' => 'Giao dịch GD-20261130-9012 đã được xác nhận!',
                'primaryToastType' => 'success',
                'secondaryLabel' => 'Hủy giữ ghế',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'payment-error',
                'title' => 'Thanh toán chưa thành công',
                'badge' => '! ERR-PAY-03',
                'tone' => 'error',
                'lines' => [
                    'Cổng thanh toán chưa xác nhận đơn DH20261130-01.',
                    'Có thể do hết thời gian giữ ghế hoặc số dư không đủ.',
                    'Kiểm tra trạng thái trước khi thanh toán lại.',
                ],
                'primaryLabel' => 'Thử thanh toán lại',
                'primaryUrl' => null,
                'primaryToast' => 'Đang kết nối lại cổng thanh toán...',
                'primaryToastType' => 'info',
                'secondaryLabel' => 'Chọn lại ghế',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'cancel-confirm',
                'title' => 'Xác nhận hủy đơn',
                'badge' => '! CẦN XÁC NHẬN',
                'tone' => 'warning',
                'lines' => [
                    'Bạn muốn hủy đơn DH20261130-01?',
                    'Ghế D4, D5 sẽ được mở bán lại và mã QR bị hủy.',
                    'Hoàn 309.000 đ về ví thanh toán trong 24 giờ.',
                ],
                'primaryLabel' => 'Xác nhận hủy',
                'primaryUrl' => null,
                'primaryToast' => 'Đã hủy đơn DH20261130-01 và hoàn tiền về ví.',
                'primaryToastType' => 'success',
                'secondaryLabel' => 'Giữ lại vé',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'age-denied',
                'title' => 'Không đủ điều kiện vào phòng',
                'badge' => '! KIỂM TRA ĐỘ TUỔI',
                'tone' => 'error',
                'lines' => [
                    'Vé VE-88410 · Lật Mặt 8 · Nhãn C16.',
                    'Khách chưa đủ 16 tuổi theo quy định.',
                    'Vui lòng hướng dẫn khách đến quầy hỗ trợ.',
                ],
                'primaryLabel' => 'Hướng dẫn đổi vé',
                'primaryUrl' => route('ops.refund'),
                'secondaryLabel' => 'Đóng',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'schedule-conflict',
                'title' => 'Xung đột lịch chiếu',
                'badge' => '! ERR-SCH-01',
                'tone' => 'warning',
                'lines' => [
                    'P03 IMAX · Suất 19:45 – 21:57 bị trùng với',
                    'Dune: Phần Hai · 19:00 – 21:46.',
                    'Chọn phòng khác hoặc dời giờ chiếu sau 22:00.',
                ],
                'primaryLabel' => 'Đổi phòng / giờ',
                'primaryUrl' => null,
                'primaryToast' => 'Vui lòng chọn khung giờ sau 22:00 hoặc phòng khác.',
                'primaryToastType' => 'info',
                'secondaryLabel' => 'Hủy thao tác',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'unsaved-changes',
                'title' => 'Bạn có thay đổi chưa lưu',
                'badge' => '! CHƯA LƯU DỮ LIỆU',
                'tone' => 'warning',
                'lines' => [
                    'Hồ sơ phim Lật Mặt 8 vừa được chỉnh sửa.',
                    'Lưu thay đổi trước khi chuyển sang mục khác',
                    'để không mất dữ liệu.',
                ],
                'primaryLabel' => 'Lưu thay đổi',
                'primaryUrl' => null,
                'primaryToast' => 'Đã lưu thay đổi hồ sơ phim.',
                'primaryToastType' => 'success',
                'secondaryLabel' => 'Không lưu',
                'tertiaryLabel' => 'Hủy',
            ],
            [
                'kind' => 'delete-room',
                'title' => 'Xác nhận xóa phòng chiếu',
                'badge' => '! KHÔNG THỂ HOÀN TÁC',
                'tone' => 'error',
                'lines' => [
                    'Bạn muốn xóa Phòng 04 (4DX)?',
                    'Chỉ có thể xóa khi không còn suất chiếu sắp tới.',
                    'Thao tác này không thể hoàn tác.',
                ],
                'primaryLabel' => 'Xóa phòng',
                'primaryUrl' => null,
                'primaryToast' => 'Đã gửi yêu cầu xóa Phòng 04 (4DX).',
                'primaryToastType' => 'success',
                'secondaryLabel' => 'Hủy',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'email-invalid',
                'title' => 'Email không đúng định dạng',
                'badge' => '! KIỂM TRA EMAIL',
                'tone' => 'error',
                'lines' => [
                    'Email vừa nhập: minhanh@gmail',
                    'Email không đúng định dạng (VD: ten@domain.com).',
                    'Nhập email hợp lệ trước khi gửi mã xác thực OTP.',
                ],
                'primaryLabel' => 'Sửa email',
                'primaryUrl' => route('auth.register'),
                'secondaryLabel' => 'Quay lại đăng ký',
                'tertiaryLabel' => null,
            ],
        ];
    }
}
