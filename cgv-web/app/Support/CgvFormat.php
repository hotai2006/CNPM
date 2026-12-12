<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Helpers dùng chung cho định dạng tiền tệ, nhãn phân loại tuổi, QR SVG và đặc tả hộp thoại hệ thống.
 */
class CgvFormat
{
    public static function vnd(int|float|string $amount): string
    {
        return number_format((float) $amount, 0, ',', '.').' đ';
    }

    public static function ageBadgeClass(string $rating): string
    {
        return match (strtoupper(trim($rating))) {
            'T18', 'C18' => 'bg-rose-500/25 text-rose-300 border-rose-400/40',
            'T16', 'C16' => 'bg-amber-500/20 text-amber-400 border-amber-500/30',
            'T13', 'C13' => 'bg-sky-500/25 text-sky-300 border-sky-400/40',
            'K' => 'bg-teal-500/20 text-teal-300 border-teal-400/35',
            'C' => 'bg-red-700/30 text-red-300 border-red-500/40',
            'P' => 'bg-emerald-500/25 text-emerald-300 border-emerald-400/45 shadow-sm',
            default => 'bg-amber-500/20 text-amber-400 border-amber-500/30',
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

    public static function requiredMinAge(string $rating): int
    {
        return match (strtoupper(trim($rating))) {
            'T18', 'C18' => 18,
            'T16', 'C16' => 16,
            'T13', 'C13' => 13,
            default => 0,
        };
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
     * Chuẩn hóa nguồn trailer thành iframe YouTube hoặc video HTML5 trực tiếp (PH03).
     *
     * @return array{type: ?string, src: ?string}
     */
    public static function embedTrailerUrl(?string $url): array
    {
        $clean = trim((string) $url);
        if ($clean === '') {
            return ['type' => null, 'src' => null];
        }

        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/', $clean, $m)) {
            return [
                'type' => 'iframe',
                'src' => 'https://www.youtube.com/embed/'.$m[1].'?autoplay=1&rel=0',
            ];
        }

        return [
            'type' => 'video',
            'src' => $clean,
        ];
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
                    'Giao dịch thanh toán của bạn đã được xác nhận.',
                    'Vé điện tử QR đã sẵn sàng trong mục Vé của tôi.',
                    'Điểm tích lũy đã được cập nhật vào thẻ hội viên.',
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
                    'Hệ thống đang đối soát giao dịch với cổng thanh toán.',
                    'Ghế bạn chọn vẫn đang được tạm giữ.',
                    'Nếu đã bị trừ tiền, vui lòng không thanh toán lại.',
                ],
                'primaryLabel' => 'Kiểm tra lại',
                'primaryUrl' => null,
                'secondaryLabel' => 'Hủy giữ ghế',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'payment-error',
                'title' => 'Thanh toán chưa thành công',
                'badge' => '! ERR-PAY-03',
                'tone' => 'error',
                'lines' => [
                    'Cổng thanh toán chưa xác nhận giao dịch.',
                    'Có thể do hết thời gian giữ ghế hoặc số dư không đủ.',
                    'Kiểm tra trạng thái trước khi thanh toán lại.',
                ],
                'primaryLabel' => 'Thử thanh toán lại',
                'primaryUrl' => null,
                'secondaryLabel' => 'Chọn lại ghế',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'cancel-confirm',
                'title' => 'Xác nhận hủy đơn',
                'badge' => '! CẦN XÁC NHẬN',
                'tone' => 'warning',
                'lines' => [
                    'Bạn muốn hủy giao dịch giữ chỗ hiện tại?',
                    'Các ghế đang chọn sẽ được mở bán lại.',
                    'Để hoàn vé đã thanh toán trước giờ chiếu ≥ 2 giờ, vui lòng liên hệ quầy rạp hoặc 1900 6017.',
                ],
                'primaryLabel' => 'Xác nhận quay lại',
                'primaryUrl' => route('home'),
                'secondaryLabel' => 'Giữ lại vé',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'age-denied',
                'title' => 'Không đủ điều kiện vào phòng',
                'badge' => '! KIỂM TRA ĐỘ TUỔI',
                'tone' => 'error',
                'lines' => [
                    'Vé VE-88410 · Lật Mặt 8 · Nhãn T16.',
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
                'secondaryLabel' => 'Hủy',
                'tertiaryLabel' => null,
            ],
            [
                'kind' => 'email-invalid',
                'title' => 'Email không đúng định dạng',
                'badge' => '! KIỂM TRA EMAIL',
                'tone' => 'error',
                'lines' => [
                    'Địa chỉ email bạn nhập chưa hợp lệ.',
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
