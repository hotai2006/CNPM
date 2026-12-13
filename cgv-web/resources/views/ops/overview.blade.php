@extends('layouts.workspace', ['mode' => 'ops'])

@section('title', 'Tổng quan vận hành — CGV Workspace')

@php
    $portalModules = [
        ['code' => '01', 'title' => 'POS bán vé', 'desc' => 'Chọn ghế, tra cứu hội viên, thu tiền và in vé.', 'cta' => 'Mở POS bán vé', 'route' => 'ops.pos'],
        ['code' => '02', 'title' => 'Bắp nước & hoàn vé', 'desc' => 'Bán combo, đổi phiếu online và hoàn vé hợp lệ.', 'cta' => 'Mở F&B & hoàn vé', 'route' => 'ops.concessions'],
        ['code' => '03', 'title' => 'Mở / đóng & bàn giao ca', 'desc' => 'Kiểm đếm két và lập biên bản giao ca.', 'cta' => 'Lập biên bản giao ca', 'route' => 'ops.shift'],
        ['code' => '04', 'title' => 'Soát vé & kiểm tra tuổi', 'desc' => 'Quét QR, kiểm tra nhãn P / C13 / C16 / C18.', 'cta' => 'Mở soát vé QR', 'route' => 'ops.checkin'],
        ['code' => '05', 'title' => 'Quản lý rạp', 'desc' => 'Phim, lịch chiếu, phòng, giá và nhân sự.', 'cta' => 'Phim / Phòng / Giá / NS', 'route' => 'admin.movies'],
        ['code' => '06', 'title' => 'Báo cáo & đối soát', 'desc' => 'Duyệt biên bản ca, thống kê và xuất báo cáo.', 'cta' => 'Mở báo cáo & đối soát', 'route' => 'admin.reports'],
    ];
    $liveRooms = [
        ['room' => 'P01 · 2D', 'movie' => 'Kung Fu Panda 4 · P', 'time' => '18:45 – 20:19', 'sold' => '84 / 120 · 70,0%', 'checked' => '80 / 84', 'status' => 'Đang chiếu', 'ok' => true, 'action' => 'Soát QR · POS', 'route' => 'ops.checkin'],
        ['room' => 'P03 · IMAX', 'movie' => 'Lật Mặt 8 · C16', 'time' => '19:45 – 21:57', 'sold' => '98 / 120 · 81,7%', 'checked' => '62 / 98', 'status' => 'Đang mở cửa soát vé', 'ok' => true, 'action' => 'Soát QR · POS', 'route' => 'ops.checkin'],
        ['room' => 'P04 · 4DX', 'movie' => 'Dune: Phần Hai · C13', 'time' => '21:30 – 00:16', 'sold' => '55 / 80 · 68,8%', 'checked' => '0 / 55', 'status' => 'Mở bán vé · Sắp chiếu', 'ok' => true, 'action' => 'POS · Ghế', 'route' => 'ops.pos'],
        ['room' => 'P02 · 3D', 'movie' => 'Bảo trì thiết bị', 'time' => '20:30 – 21:15', 'sold' => '0 / 90 · 0,0%', 'checked' => '0 / 0', 'status' => 'Đang kiểm tra ghế', 'ok' => false, 'action' => 'Cấu hình phòng', 'route' => 'admin.rooms'],
    ];
    $quickAdmin = [
        ['label' => 'Phòng & sơ đồ ghế', 'route' => 'admin.rooms'],
        ['label' => 'Giá vé & combo', 'route' => 'admin.pricing'],
        ['label' => 'Hội viên & nhân sự', 'route' => 'admin.people'],
        ['label' => 'Hộp thoại & cảnh báo', 'route' => 'admin.notifications'],
    ];
@endphp

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl sm:text-[30px] font-bold tracking-tight text-[#141620]">Toàn cảnh rạp, ngay lúc này.</h1>
        <p class="text-xs text-slate-500 mt-1">30/11/2026 · CGV Hùng Vương Plaza · Ca tối</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white p-5 space-y-1.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p class="text-xs text-slate-500">Suất chiếu hôm nay</p>
            <p class="text-2xl font-extrabold text-[#141620] tabular-nums">24 suất</p>
            <p class="text-[11px] text-slate-400">4 phòng chiếu</p>
        </div>
        <div class="rounded-2xl bg-white p-5 space-y-1.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p class="text-xs text-slate-500">Vé đã bán hôm nay</p>
            <p class="text-2xl font-extrabold text-[#141620] tabular-nums">{{ number_format($metrics['totalTicketsToday'], 0, ',', '.') }} vé</p>
            <p class="text-[11px] text-slate-400">Online + quầy</p>
        </div>
        <div class="rounded-2xl bg-white p-5 space-y-1.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p class="text-xs text-slate-500">Đã soát vé QR</p>
            <p class="text-2xl font-extrabold text-[#141620] tabular-nums">1.185 / {{ number_format($metrics['totalTicketsToday'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-slate-400">83,5% đã vào phòng</p>
        </div>
        <div class="rounded-2xl bg-white p-5 space-y-1.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p class="text-xs text-slate-500">Doanh thu tạm tính ca</p>
            <p class="text-2xl font-extrabold text-[#141620] tabular-nums">{{ \App\Support\CgvFormat::vnd($metrics['systemRevenue']) }}</p>
            <p class="text-[11px] text-slate-400">Ca tối</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach ($portalModules as $mod)
            <div class="rounded-2xl bg-white p-5 flex flex-col justify-between gap-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2.5">
                        <span class="text-xs font-extrabold text-[#D92D43]">{{ $mod['code'] }}</span>
                        <h2 class="text-base font-bold text-[#141620]">{{ $mod['title'] }}</h2>
                    </div>
                    <p class="text-xs text-slate-500">{{ $mod['desc'] }}</p>
                </div>
                <a href="{{ route($mod['route']) }}" class="w-full h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs inline-flex items-center justify-center">
                    {{ $mod['cta'] }}
                </a>
            </div>
        @endforeach
    </div>

    <div class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)] overflow-x-auto">
        <h2 class="text-lg font-bold text-[#141620]">Trạng thái phòng &amp; suất chiếu hiện tại</h2>
        <table class="w-full text-left border-collapse min-w-[700px]">
            <thead>
                <tr class="bg-[#F8F9FC] text-[11px] text-slate-500">
                    <th class="py-2.5 px-3 font-medium">Phòng</th>
                    <th class="py-2.5 px-3 font-medium">Phim / Suất</th>
                    <th class="py-2.5 px-3 font-medium">Khung giờ</th>
                    <th class="py-2.5 px-3 font-medium">Vé đã bán</th>
                    <th class="py-2.5 px-3 font-medium">Đã soát QR</th>
                    <th class="py-2.5 px-3 font-medium">Trạng thái</th>
                    <th class="py-2.5 px-3 font-medium">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($liveRooms as $idx => $row)
                    <tr class="{{ $idx % 2 === 1 ? 'bg-[#F8F9FC]/70' : '' }}">
                        <td class="py-2.5 px-3 text-xs font-bold text-[#141620]">{{ $row['room'] }}</td>
                        <td class="py-2.5 px-3 text-xs text-[#141620]">{{ $row['movie'] }}</td>
                        <td class="py-2.5 px-3 text-xs text-[#141620]">{{ $row['time'] }}</td>
                        <td class="py-2.5 px-3 text-xs text-[#141620] tabular-nums">{{ $row['sold'] }}</td>
                        <td class="py-2.5 px-3 text-xs text-[#141620] tabular-nums">{{ $row['checked'] }}</td>
                        <td class="py-2.5 px-3 text-xs font-medium {{ $row['ok'] ? 'text-[#087B55]' : 'text-[#9A5A00]' }}">{{ $row['status'] }}</td>
                        <td class="py-2.5 px-3"><a href="{{ route($row['route']) }}" class="text-xs font-semibold text-[#C9243B] hover:underline">{{ $row['action'] }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="rounded-2xl bg-white p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
        @foreach ($quickAdmin as $btn)
            <a href="{{ route($btn['route']) }}" class="h-11 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs inline-flex items-center justify-center">
                {{ $btn['label'] }}
            </a>
        @endforeach
    </div>
</div>
@endsection
