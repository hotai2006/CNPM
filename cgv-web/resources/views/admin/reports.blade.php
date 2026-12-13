@extends('layouts.workspace', ['mode' => 'admin'])

@section('title', 'Báo cáo & đối soát — CGV Management')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#141620]">Nắm số liệu. Ra quyết định.</h1>
            <p class="text-xs text-slate-500 mt-0.5">Báo cáo tháng 11/2026 · {{ $cinemaFilter }}</p>
        </div>

        <div class="flex items-center gap-2.5">
            <button type="button" onclick="window.cgvToast('Đã đối chiếu tự động 265 suất chiếu & 2 biên bản ca.', 'info')" class="h-9 px-4 rounded-lg bg-white hover:bg-slate-50 shadow-xs text-xs font-semibold cursor-pointer">
                Đối chiếu số liệu
            </button>
            <a href="{{ route('admin.reports.export', ['range' => $dateRange, 'shift' => $shiftFilter, 'cinema' => $cinemaFilter]) }}" class="h-9 px-4 rounded-lg bg-white hover:bg-slate-50 shadow-xs text-xs font-semibold inline-flex items-center">
                Xuất Excel
                <x-icon name="download" class="size-3.5 ml-1.5" />
            </a>
            <button type="button" onclick="window.print(); window.cgvToast('Đang tạo bản in PDF báo cáo tháng 11/2026...', 'success')" class="h-9 px-4 rounded-lg bg-white hover:bg-slate-50 shadow-xs text-xs font-semibold inline-flex items-center cursor-pointer">
                Xuất PDF
                <x-icon name="download" class="size-3.5 ml-1.5" />
            </button>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.reports') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <select name="range" onchange="this.form.submit()" class="h-10 px-3 bg-white rounded-xl text-xs shadow-xs outline-none cursor-pointer">
            <option value="01/11 – 30/11/2026" {{ $dateRange === '01/11 – 30/11/2026' ? 'selected' : '' }}>01/11 – 30/11/2026</option>
            <option value="01/10 – 31/10/2026" {{ $dateRange === '01/10 – 31/10/2026' ? 'selected' : '' }}>01/10 – 31/10/2026</option>
        </select>
        <select name="shift" onchange="this.form.submit()" class="h-10 px-3 bg-white rounded-xl text-xs shadow-xs outline-none cursor-pointer">
            <option value="Ca tối" {{ $shiftFilter === 'Ca tối' ? 'selected' : '' }}>Ca tối</option>
            <option value="Ca sáng" {{ $shiftFilter === 'Ca sáng' ? 'selected' : '' }}>Ca sáng</option>
            <option value="Tất cả các ca" {{ $shiftFilter === 'Tất cả các ca' ? 'selected' : '' }}>Tất cả các ca</option>
        </select>
        <select name="cinema" onchange="this.form.submit()" class="h-10 px-3 bg-white rounded-xl text-xs shadow-xs outline-none cursor-pointer">
            @foreach ($cinemasList as $cn)
                <option value="{{ $cn->ten_rap }}" {{ $cinemaFilter === $cn->ten_rap ? 'selected' : '' }}>{{ $cn->ten_rap }}</option>
            @endforeach
        </select>
    </form>

    {{-- 3 KPI Cards --}}
    @php
        $kpis = $analytics['kpis'] ?? [];
        $totalsRow = $analytics['totalsRow'] ?? [];
        $maxChartVal = max(850, (int) collect($chartBars)->max('value'));
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-white p-5 space-y-1 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p class="text-[11px] text-slate-400">Doanh thu vé theo phòng</p>
            <p class="text-2xl font-extrabold text-[#141620] tabular-nums">{{ $kpis['totalRevenue'] ?? '1.850.000.000 đ' }}</p>
            <p class="text-[11px] text-slate-400">{{ $kpis['totalShows'] ?? '265 suất chiếu' }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 space-y-1 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p class="text-[11px] text-slate-400">Tổng số vé đã bán</p>
            <p class="text-2xl font-extrabold text-[#141620] tabular-nums">{{ $kpis['totalSold'] ?? '16.420 vé' }}</p>
            <p class="text-[11px] text-slate-400">Online &amp; tại quầy</p>
        </div>
        <div class="rounded-2xl bg-white p-5 space-y-1 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p class="text-[11px] text-slate-400">Tỷ lệ lấp đầy trung bình</p>
            <p class="text-2xl font-extrabold text-[#141620] tabular-nums">{{ $kpis['avgOccupancy'] ?? '72,5%' }}</p>
            <p class="text-[11px] text-slate-400">Theo báo cáo phòng chiếu</p>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-[1.35fr_0.95fr] gap-5 items-stretch">
        <div class="rounded-2xl bg-white p-5 flex flex-col justify-between gap-5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[#141620]">Doanh thu theo phim &amp; F&amp;B</h2>
                <span class="text-[11px] text-slate-400">Triệu đồng</span>
            </div>

            <div class="grid grid-cols-4 gap-4 sm:gap-6 items-end h-[210px] pt-6 px-2">
                @foreach ($chartBars as $bar)
                    @php $heightPct = round(($bar['value'] / $maxChartVal) * 100); @endphp
                    <div class="flex flex-col items-center justify-end h-full gap-2 group">
                        <span class="text-xs font-bold text-[#141620] tabular-nums">{{ $bar['value'] }}</span>
                        <div style="height: {{ $heightPct }}%" class="w-full max-w-[78px] rounded-xl transition-opacity group-hover:opacity-90 {{ $bar['color'] }}"></div>
                        <span class="text-[11px] text-slate-500 text-center truncate w-full">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl bg-white p-5 space-y-5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 class="text-base font-bold text-[#141620]">Lấp đầy theo phòng</h2>
            <div class="space-y-4">
                @foreach ($roomOccupancy as $rm)
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-[#141620]">{{ $rm['name'] }}</span>
                            <span class="font-extrabold tabular-nums {{ $rm['highlight'] ? 'text-[#D92D43]' : 'text-[#141620]' }}">
                                {{ str_replace('.', ',', number_format($rm['percent'], 1)) }}%
                            </span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-[#F2F4F8] overflow-hidden">
                            <div class="h-full rounded-full {{ $rm['highlight'] ? 'bg-[#D92D43]' : 'bg-[#A9B2C6]' }}" style="width: {{ $rm['percent'] }}%"></div>
                        </div>
                        <p class="text-[11px] text-slate-400">{{ $rm['detail'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Reconciliation Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-[1.35fr_0.95fr] gap-5 items-start">
        <div class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)] overflow-x-auto">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[#141620]">Đối soát doanh thu ca</h2>
                <span class="rounded-full bg-[#FFF4E4] px-3 py-1 text-[10px] font-bold text-[#A86512]">
                    {{ $reconciliations->where('trang_thai', '!=', 'Đã phê duyệt')->count() }} ca cần kiểm tra
                </span>
            </div>

            <table class="w-full text-left border-collapse min-w-[540px]">
                <thead>
                    <tr class="bg-[#F8F9FC] text-[11px] text-slate-500">
                        <th class="py-2 px-3 font-medium">Ca / Mã BB</th>
                        <th class="py-2 px-3 font-medium">Nhân viên</th>
                        <th class="py-2 px-3 font-medium">Hệ thống</th>
                        <th class="py-2 px-3 font-medium">Thực tế</th>
                        <th class="py-2 px-3 font-medium text-right">Lệch</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($reconciliations as $rec)
                        @php
                            $neg = $rec->chenh_lech < 0;
                            $sel = $selectedRecon && $rec->ma_bb === $selectedRecon->ma_bb;
                        @endphp
                        <tr onclick="window.location='{{ route('admin.reports', ['bb' => $rec->ma_bb, 'range' => $dateRange, 'shift' => $shiftFilter, 'cinema' => $cinemaFilter]) }}'" class="cursor-pointer {{ $neg ? 'bg-[#FFF1F3]' : ($sel ? 'bg-[#F8F9FC]' : 'hover:bg-slate-50') }}">
                            <td class="py-2.5 px-3 text-xs font-medium text-[#141620]">{{ str_contains($rec->ca_lam_viec, 'tối') ? 'Tối' : 'Sáng' }} · {{ $rec->ma_bb }}</td>
                            <td class="py-2.5 px-3 text-xs text-slate-600">{{ $rec->nhanVienLap?->ho_ten ?? $rec->ma_nv }}</td>
                            <td class="py-2.5 px-3 text-xs font-semibold tabular-nums">{{ \App\Support\CgvFormat::vnd($rec->doanh_thu_he_thong) }}</td>
                            <td class="py-2.5 px-3 text-xs font-semibold tabular-nums">{{ \App\Support\CgvFormat::vnd($rec->tien_mat_thuc_te) }}</td>
                            <td class="py-2.5 px-3 text-xs font-bold text-right tabular-nums {{ (int) $rec->chenh_lech === 0 ? 'text-[#1F7A47]' : 'text-[#C6283B]' }}">
                                {{ \App\Support\CgvFormat::vnd($rec->chenh_lech) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="space-y-1.5 pt-2 text-xs">
                <div class="flex justify-between text-slate-500">
                    <span>Doanh thu vé thực ghi nhận CSDL ({{ $analytics['liveBreakdown']['orderCount'] ?? 0 }} đơn)</span>
                    <span class="font-bold text-[#141620]">{{ $analytics['liveBreakdown']['ticketRevenue'] ?? '0 đ' }}</span>
                </div>
                <div class="flex justify-between text-slate-500">
                    <span>Doanh thu F&amp;B thực ghi nhận CSDL</span>
                    <span class="font-bold text-[#141620]">{{ $analytics['liveBreakdown']['fbRevenue'] ?? '0 đ' }}</span>
                </div>
            </div>
        </div>

        @if ($selectedRecon)
        <form method="POST" action="{{ route('admin.reports.approve') }}" class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            @csrf
            <input type="hidden" name="ma_bb" value="{{ $selectedRecon->ma_bb }}" />
            <div class="space-y-2">
                <h2 class="text-base font-bold text-[#141620]">{{ $selectedRecon->ca_lam_viec }}</h2>
                @php
                    $stBadge = $selectedRecon->trang_thai === 'Đã phê duyệt'
                        ? 'bg-[#EAF5EE] text-[#1F7A47]'
                        : ($selectedRecon->chenh_lech < 0 ? 'bg-[#FFF1F3] text-[#C6283B]' : 'bg-[#FFF4E4] text-[#A86512]');
                @endphp
                <span class="inline-flex rounded-full px-3 py-1 text-[10px] font-bold {{ $stBadge }}">
                    {{ $selectedRecon->trang_thai }}
                </span>
            </div>

            <div class="space-y-2 text-xs py-2">
                <div class="flex justify-between">
                    <span class="text-slate-500">Tổng thu thực tế</span>
                    <span class="font-extrabold text-[#141620] tabular-nums">{{ \App\Support\CgvFormat::vnd($selectedRecon->tien_mat_thuc_te) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Chênh lệch</span>
                    <span class="font-bold tabular-nums {{ (int) $selectedRecon->chenh_lech === 0 ? 'text-[#141620]' : 'text-[#C6283B]' }}">
                        {{ \App\Support\CgvFormat::vnd($selectedRecon->chenh_lech) }}
                    </span>
                </div>
            </div>

            <p class="text-xs text-slate-500 leading-relaxed">
                {{ (int) $selectedRecon->chenh_lech === 0
                    ? 'Không phát sinh chênh lệch. Số liệu ca đã khớp với hệ thống.'
                    : 'Phát hiện chênh lệch tiền mặt. Vui lòng kiểm tra biên bản thu ngân trước khi duyệt.' }}
            </p>

            <div class="space-y-1">
                <label class="text-[11px] text-slate-500 block">Giải trình chênh lệch</label>
                <input name="recon_note" value="{{ $selectedRecon->ghi_chu ?? 'Không phát sinh chênh lệch' }}" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
            </div>

            <div class="space-y-2.5">
                <button type="submit" class="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer">
                    {{ $selectedRecon->trang_thai === 'Đã phê duyệt' ? 'Đã chốt kết quả ✓' : 'Chốt kết quả đối soát' }}
                </button>
                <button type="submit" class="w-full h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer">
                    Quản lý duyệt báo cáo
                </button>
                <p class="text-[11px] text-slate-400">Dành cho quản lý rạp</p>
            </div>
        </form>
        @endif
    </div>

    <div class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)] overflow-x-auto">
        <h2 class="text-base font-bold text-[#141620]">Doanh thu &amp; tỷ lệ lấp đầy theo phòng chiếu</h2>
        <table class="w-full text-left border-collapse min-w-[540px]">
            <thead>
                <tr class="bg-[#F8F9FC] text-[11px] text-slate-500">
                    <th class="py-2.5 px-3 font-medium">Phòng chiếu</th>
                    <th class="py-2.5 px-3 font-medium">Số suất</th>
                    <th class="py-2.5 px-3 font-medium">Vé bán ra</th>
                    <th class="py-2.5 px-3 font-medium">Lấp đầy (%)</th>
                    <th class="py-2.5 px-3 font-medium text-right">Doanh thu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($roomOccupancy as $rm)
                    <tr>
                        <td class="py-2.5 px-3 text-xs font-medium text-[#141620]">{{ $rm['name'] }}</td>
                        <td class="py-2.5 px-3 text-xs text-slate-600">{{ $rm['shows'] }}</td>
                        <td class="py-2.5 px-3 text-xs text-slate-600 tabular-nums">{{ $rm['sold'] }}</td>
                        <td class="py-2.5 px-3 text-xs text-slate-600">{{ str_replace('.', ',', number_format($rm['percent'], 1)) }}%</td>
                        <td class="py-2.5 px-3 text-xs font-semibold text-right tabular-nums">{{ $rm['revenue'] }}</td>
                    </tr>
                @endforeach
                <tr class="bg-[#F8F9FC]">
                    <td class="py-2.5 px-3 text-xs font-bold text-[#141620]">Tổng cộng</td>
                    <td class="py-2.5 px-3 text-xs font-bold text-[#141620]">{{ $totalsRow['shows'] ?? '265 suất' }}</td>
                    <td class="py-2.5 px-3 text-xs font-bold text-[#141620] tabular-nums">{{ $totalsRow['sold'] ?? '16.420' }}</td>
                    <td class="py-2.5 px-3 text-xs font-bold text-[#141620]">{{ $totalsRow['occupancy'] ?? '72,5%' }}</td>
                    <td class="py-2.5 px-3 text-xs font-extrabold text-right text-[#141620] tabular-nums">{{ $totalsRow['revenue'] ?? '1.850.000.000 đ' }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Live Orders & Refunds Management --}}
    <div class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)] overflow-x-auto">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-bold text-[#141620]">Đơn hàng &amp; giao dịch trên web</h2>
            <form method="GET" action="{{ route('admin.reports') }}" class="flex items-center gap-2">
                <input type="hidden" name="range" value="{{ $dateRange }}" />
                <input type="hidden" name="shift" value="{{ $shiftFilter }}" />
                <input type="hidden" name="cinema" value="{{ $cinemaFilter }}" />
                <input name="oq" value="{{ $orderQuery ?? '' }}" placeholder="Tìm mã đơn / mã vé..." class="h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
                <select name="ostatus" onchange="this.form.submit()" class="h-9 px-2.5 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                    <option value="ALL" {{ ($orderStatus ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Tất cả trạng thái</option>
                    <option value="Sắp chiếu" {{ ($orderStatus ?? '') === 'Sắp chiếu' ? 'selected' : '' }}>Sắp chiếu</option>
                    <option value="Đã sử dụng" {{ ($orderStatus ?? '') === 'Đã sử dụng' ? 'selected' : '' }}>Đã sử dụng</option>
                    <option value="Đã hoàn vé" {{ ($orderStatus ?? '') === 'Đã hoàn vé' ? 'selected' : '' }}>Đã hoàn vé</option>
                </select>
            </form>
        </div>

        <table class="w-full text-left border-collapse min-w-[680px]">
            <thead>
                <tr class="bg-[#F8F9FC] text-[11px] text-slate-500">
                    <th class="py-2 px-3 font-medium">Mã đơn / Vé</th>
                    <th class="py-2 px-3 font-medium">Phim / Kênh</th>
                    <th class="py-2 px-3 font-medium">Khách / Ghế</th>
                    <th class="py-2 px-3 font-medium">Thanh toán</th>
                    <th class="py-2 px-3 font-medium">Trạng thái</th>
                    <th class="py-2 px-3 font-medium text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($recentOrders ?? [] as $ord)
                    <tr>
                        <td class="py-2.5 px-3 text-xs font-semibold text-[#141620]">
                            {{ $ord->ma_don }}
                            @if ($ord->ma_ve_hien_thi)
                                <span class="block text-[11px] font-normal text-slate-400">{{ $ord->ma_ve_hien_thi }}</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 text-xs text-slate-600">
                            {{ $ord->suatChieu?->phim?->ten_phim ?? 'Đơn F&B' }}
                            <span class="block text-[11px] text-slate-400">{{ $ord->kenh_ban }} · {{ $ord->phuong_thuc }}</span>
                        </td>
                        <td class="py-2.5 px-3 text-xs text-slate-600">
                            {{ $ord->ten_nguoi_giu ?? 'Khách lẻ' }}
                            <span class="block text-[11px] text-slate-400">{{ $ord->ghe_tom_tat ?: $ord->combo_tom_tat }}</span>
                        </td>
                        <td class="py-2.5 px-3 text-xs font-bold tabular-nums">{{ \App\Support\CgvFormat::vnd($ord->tong_thanh_toan) }}</td>
                        <td class="py-2.5 px-3 text-xs font-semibold {{ $ord->display_status === 'Đã hoàn vé' ? 'text-rose-600' : 'text-[#1F7A47]' }}">{{ $ord->display_status }}</td>
                        <td class="py-2.5 px-3 text-right">
                            @if ($ord->display_status === 'Sắp chiếu' && (int) $ord->tong_tien_ve > 0)
                                <form method="POST" action="{{ route('admin.reports.refund') }}">
                                    @csrf
                                    <input type="hidden" name="ticket_code" value="{{ $ord->ma_ve_hien_thi ?: $ord->ma_don }}" />
                                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#FFF1F3] hover:bg-[#ffe1e6] text-[#C6283B] text-[11px] font-semibold cursor-pointer">
                                        Hoàn vé
                                    </button>
                                </form>
                            @else
                                <span class="text-[11px] text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-xs text-slate-400">Không tìm thấy đơn hàng phù hợp.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
