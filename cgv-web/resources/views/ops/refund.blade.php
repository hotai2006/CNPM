@extends('layouts.workspace', ['mode' => 'ops'])

@section('title', 'Hoàn vé có kiểm soát — CGV Workspace')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#141620]">Hoàn vé có kiểm soát</h1>
        <p class="text-xs text-slate-500 mt-0.5">Kiểm tra điều kiện, xác nhận số tiền và giải phóng ghế.</p>
    </div>

    {{-- Lookup Bar --}}
    <form method="GET" action="{{ route('ops.refund') }}" class="flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <input name="q" value="{{ $query }}" placeholder="Nhập mã đơn hoặc mã vé cần hoàn..." class="w-full h-10 px-3.5 pr-9 bg-white rounded-xl text-xs shadow-xs outline-none" />
            <x-icon name="search" class="size-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
        </div>
        <button type="submit" class="h-10 px-6 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer">
            Tra cứu vé
        </button>
    </form>

    @if ($ticket)
    <div class="grid grid-cols-1 lg:grid-cols-[1.5fr_0.95fr] gap-5 items-start">
        <div class="space-y-4">
            <div class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
                <span class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-[11px] font-bold {{ $eligible ? 'bg-[#EAF5EE] text-[#1F7A47]' : 'bg-[#FFF1F3] text-[#C6283B]' }}">
                    {{ $eligible ? '✓ Đủ điều kiện hoàn' : '✕ Không đủ điều kiện hoàn' }}
                </span>

                <div class="space-y-1">
                    <h2 class="text-xl font-extrabold text-[#141620]">{{ $ticket->suatChieu?->phim?->ten_phim ?? 'Vé xem phim' }}</h2>
                    <p class="text-xs font-medium text-slate-500">{{ $ticket->ma_don }} · {{ $ticket->ma_ve_hien_thi }}</p>
                    <p class="text-xs font-medium text-slate-700 pt-1">
                        {{ $ticket->suatChieu?->phongChieu?->rapChieu?->ten_rap ?? 'CGV Hùng Vương Plaza' }} · {{ $ticket->suatChieu?->ma_phong ?? 'P03' }} · {{ $ticket->suatChieu?->dinh_dang_chieu ?? 'IMAX' }}
                    </p>
                    <p class="text-xs text-slate-500">
                        {{ $ticket->suatChieu?->bat_dau?->format('H:i') }}, ngày {{ $ticket->suatChieu?->ngay_chieu?->format('d/m/Y') }} / Ghế {{ $ticket->ghe_tom_tat }}
                    </p>
                </div>

                <div class="pt-3 flex items-center justify-between text-xs">
                    <div>
                        <p class="text-slate-500">Trạng thái soát vé</p>
                        <p class="text-[11px] text-slate-400 mt-1">Trước giờ chiếu từ 2 giờ · Phí hoàn 0 đ</p>
                    </div>
                    <span class="font-bold {{ $eligible ? 'text-[#1F7A47]' : 'text-[#C6283B]' }}">
                        {{ $ticketStatus === 'Sắp chiếu' ? 'Chưa sử dụng' : $ticketStatus }}
                    </span>
                </div>
            </div>

            <div class="rounded-2xl bg-[#FAF7F2] p-5 space-y-3">
                <h3 class="text-sm font-bold text-[#141620]">Trước khi xác nhận</h3>
                <div class="space-y-2 text-xs text-slate-600">
                    <p class="flex items-center gap-2"><x-icon name="check" class="size-3.5 text-[#1F7A47]" />Ghế {{ $ticket->ghe_tom_tat }} sẽ được mở bán lại.</p>
                    <p class="flex items-center gap-2"><x-icon name="check" class="size-3.5 text-[#1F7A47]" />Mã QR {{ $ticket->ma_ve_hien_thi }} sẽ bị vô hiệu hóa.</p>
                    <p class="flex items-center gap-2"><x-icon name="check" class="size-3.5 text-[#1F7A47]" />Khách nhận phiếu hoàn sau khi xử lý thành công.</p>
                </div>
                <p class="pt-2 text-[11px] text-slate-400">Chỉ xác nhận sau khi đã đối chiếu thông tin với khách.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('ops.refund.post') }}" class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            @csrf
            <input type="hidden" name="ticket_code" value="{{ $ticket->ma_ve_hien_thi ?? $ticket->ma_don }}" />
            <h2 class="text-base font-bold text-[#141620]">Chi tiết hoàn tiền</h2>

            <div class="space-y-1.5">
                <span class="text-[11px] font-medium text-slate-500">Lý do hoàn vé</span>
                <select name="reason" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                    <option value="Khách đổi lịch / sai suất">Khách đổi lịch / sai suất</option>
                    <option value="Lỗi thanh toán trùng đơn">Lỗi thanh toán trùng đơn</option>
                    <option value="Sự cố phòng chiếu">Sự cố phòng chiếu</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <span class="text-[11px] font-medium text-slate-500">Hình thức hoàn</span>
                <select name="refund_method" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                    <option value="Tiền mặt tại quầy">Tiền mặt tại quầy</option>
                    <option value="Hoàn về ví MoMo / ZaloPay">Hoàn về ví MoMo / ZaloPay</option>
                </select>
            </div>

            <div class="space-y-2 py-3 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500">Tiền vé gốc</span>
                    <span class="font-bold text-[#141620]">{{ \App\Support\CgvFormat::vnd($ticket->tong_tien_ve) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Phí hoàn vé</span>
                    <span class="font-bold text-[#141620]">0 đ</span>
                </div>
            </div>

            <div class="space-y-1">
                <p class="text-xs font-medium text-slate-500">Số tiền hoàn trả</p>
                <p class="text-3xl font-extrabold text-[#1F7A47] tabular-nums">{{ \App\Support\CgvFormat::vnd($ticket->tong_tien_ve) }}</p>
                <p class="text-[11px] text-slate-400 leading-relaxed pt-1">Xác nhận sẽ hoàn tiền và trả ghế về sơ đồ còn trống.</p>
            </div>

            <button type="submit" {{ $eligible ? '' : 'disabled' }} class="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] disabled:opacity-50 text-white font-semibold text-xs cursor-pointer">
                Xác nhận hoàn vé
            </button>

            <button type="button" onclick="window.cgvToast(@js('Đang in phiếu hoàn vé '.$ticket->ma_ve_hien_thi), 'success')" class="w-full h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer">
                In phiếu hoàn
            </button>
        </form>
    </div>
    @else
        <div class="rounded-2xl bg-white p-8 text-center space-y-2 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p class="text-sm font-bold text-[#141620]">Không tìm thấy mã đơn hoặc mã vé phù hợp</p>
            <p class="text-xs text-slate-500">Vui lòng kiểm tra lại mã đơn (VD: DH20261130-01) hoặc mã vé (VD: VE-88412).</p>
        </div>
    @endif
</div>
@endsection
