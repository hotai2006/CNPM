@extends('layouts.workspace', ['mode' => 'admin'])

@section('title', 'Phim & lịch chiếu — CGV Management')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#141620]">Phim hay. Lịch chiếu tối ưu.</h1>
            <p class="text-xs text-slate-500 mt-0.5">Quản lý danh mục phim và kiểm tra xung đột trước khi công bố.</p>
        </div>

        <form method="POST" action="{{ route('admin.movies.post') }}">
            @csrf
            <input type="hidden" name="action" value="add_movie" />
            <button type="submit" class="h-10 px-5 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer">
                + Thêm phim mới
            </button>
        </form>
    </div>

    <div class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)] overflow-x-auto">
        <form method="GET" action="{{ route('admin.movies') }}" class="grid grid-cols-1 md:grid-cols-[1.6fr_0.7fr_0.7fr] gap-3">
            <div class="relative">
                <input name="q" value="{{ $search }}" placeholder="Tìm tên phim hoặc mã phim..." class="w-full h-10 px-3.5 pr-9 bg-[#F3F5F9] rounded-xl text-xs outline-none" />
                <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 cursor-pointer"><x-icon name="search" class="size-3.5" /></button>
            </div>
            <select name="status" onchange="this.form.submit()" class="h-10 px-3 bg-[#F3F5F9] rounded-xl text-xs outline-none cursor-pointer">
                <option value="Đang chiếu" {{ $statusFilter === 'Đang chiếu' ? 'selected' : '' }}>Đang chiếu</option>
                <option value="Sắp chiếu" {{ $statusFilter === 'Sắp chiếu' ? 'selected' : '' }}>Sắp chiếu</option>
                <option value="Tất cả" {{ $statusFilter === 'Tất cả' ? 'selected' : '' }}>Tất cả trạng thái</option>
            </select>
            <select name="format" onchange="this.form.submit()" class="h-10 px-3 bg-[#F3F5F9] rounded-xl text-xs outline-none cursor-pointer">
                <option value="Tất cả định dạng" {{ $formatFilter === 'Tất cả định dạng' ? 'selected' : '' }}>Tất cả định dạng</option>
                <option value="2D" {{ $formatFilter === '2D' ? 'selected' : '' }}>2D</option>
                <option value="3D" {{ $formatFilter === '3D' ? 'selected' : '' }}>3D</option>
                <option value="IMAX" {{ $formatFilter === 'IMAX' ? 'selected' : '' }}>IMAX</option>
                <option value="4DX" {{ $formatFilter === '4DX' ? 'selected' : '' }}>4DX</option>
            </select>
        </form>

        <table class="w-full text-left border-collapse min-w-[650px]">
            <thead>
                <tr class="bg-[#F8F9FC] text-[11px] text-slate-500">
                    <th class="py-2.5 px-3 font-medium">Mã phim</th>
                    <th class="py-2.5 px-3 font-medium">Tên phim</th>
                    <th class="py-2.5 px-3 font-medium">Thể loại</th>
                    <th class="py-2.5 px-3 font-medium">Thời lượng</th>
                    <th class="py-2.5 px-3 font-medium">Nhãn tuổi</th>
                    <th class="py-2.5 px-3 font-medium">Khởi chiếu</th>
                    <th class="py-2.5 px-3 font-medium">Trạng thái</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($movies as $mv)
                    @php $active = $selectedMovie && $mv->ma_phim === $selectedMovie->ma_phim; @endphp
                    <tr onclick="window.location='{{ route('admin.movies', ['movie' => $mv->ma_phim, 'q' => $search, 'status' => $statusFilter, 'format' => $formatFilter]) }}'" class="cursor-pointer {{ $active ? 'bg-[#FFF1F3]' : 'hover:bg-slate-50' }}">
                        <td class="py-2.5 px-3 text-xs text-slate-500">{{ $mv->ma_phim }}</td>
                        <td class="py-2.5 px-3 text-xs font-bold text-[#141620]">{{ $mv->ten_phim }}</td>
                        <td class="py-2.5 px-3 text-xs text-slate-600">{{ $mv->the_loai }}</td>
                        <td class="py-2.5 px-3 text-xs text-slate-600">{{ $mv->thoi_luong }} phút</td>
                        <td class="py-2.5 px-3 text-xs font-semibold text-slate-700">{{ $mv->nhan_do_tuoi }}</td>
                        <td class="py-2.5 px-3 text-xs text-slate-600">{{ $mv->ngay_khoi_chieu->format('d/m/Y') }}</td>
                        <td class="py-2.5 px-3 text-xs font-semibold text-[#1F7A47]">{{ $mv->trang_thai }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[1.35fr_0.95fr] gap-5 items-start">
        {{-- Lập lịch chiếu --}}
        <form method="POST" action="{{ route('admin.movies.post') }}" class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            @csrf
            <input type="hidden" name="sched_movie" value="{{ $selectedMovie?->ma_phim ?? 'PH01' }}" />
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[#141620]">Lập lịch chiếu</h2>
                <span class="text-xs text-slate-400">30/11/2026</span>
            </div>

            <div class="divide-y divide-black/[0.04]">
                @foreach ($scheduleRows as $st)
                    @php $sel = $st->ma_suat === $selectedScheduleId; @endphp
                    <a href="{{ route('admin.movies', ['movie' => $selectedMovie?->ma_phim, 'schedule' => $st->ma_suat]) }}" class="w-full text-left rounded-lg px-3 py-3 flex items-center justify-between gap-4 transition-colors {{ $sel ? 'bg-[#FFF1F3]' : 'hover:bg-[#F7F8FC]' }}">
                        <div class="flex items-center gap-4">
                            <div>
                                <p class="text-sm font-extrabold text-[#141620]">{{ $st->bat_dau->format('H:i') }}</p>
                                <p class="text-[11px] text-slate-400">{{ $st->ket_thuc->format('H:i') }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-[#141620]">{{ $st->phim?->ten_phim }}</p>
                                <p class="text-[11px] text-slate-500">{{ $st->phongChieu?->ten_phong }} · {{ $st->dinh_dang_chieu }}</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-bold {{ $sel ? 'text-[#D92D43]' : 'text-[#1F7A47]' }}">{{ $sel ? 'Đang chọn' : $st->trang_thai }}</span>
                    </a>
                @endforeach
            </div>

            <div class="grid grid-cols-3 gap-3 pt-1">
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Phòng chiếu</label>
                    <select name="sched_room" class="w-full h-9 px-2.5 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                        @foreach ($rooms as $r)
                            <option value="{{ $r->ma_phong }}" {{ old('sched_room', 'P03') === $r->ma_phong ? 'selected' : '' }}>{{ $r->ma_phong }} · {{ $r->dinh_dang_phong }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Ngày chiếu</label>
                    <input name="sched_date" value="{{ old('sched_date', '30/11/2026') }}" class="w-full h-9 px-2.5 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
                </div>
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Giờ bắt đầu</label>
                    <input name="sched_time" value="{{ old('sched_time', '22:15') }}" class="w-full h-9 px-2.5 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
                </div>
            </div>

            @php $okSched = $conflictStatus['ok'] ?? true; @endphp
            <div class="rounded-lg px-3 py-2 text-[11px] font-semibold {{ $okSched ? 'bg-[#EAF5EE] text-[#1F7A47]' : 'bg-[#FFF4E4] text-[#A86512]' }}">
                {{ $conflictStatus['message'] ?? '✓ Kiểm tra xung đột RB1 (+15 phút dọn phòng) & tương thích thiết bị' }}
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button type="submit" name="action" value="check_schedule" class="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer">
                    Kiểm tra xung đột
                </button>
                <button type="submit" name="action" value="publish_schedule" class="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer">
                    Công bố lịch chiếu
                </button>
            </div>
        </form>

        {{-- Hồ sơ phim --}}
        @if ($selectedMovie)
        <form method="POST" action="{{ route('admin.movies.post') }}" class="rounded-2xl bg-white p-5 space-y-3.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            @csrf
            <input type="hidden" name="ma_phim" value="{{ $selectedMovie->ma_phim }}" />
            <h2 class="text-base font-bold text-[#141620]">Hồ sơ phim</h2>

            <div class="space-y-1">
                <label class="text-[11px] text-slate-500 block">Tên phim</label>
                <input name="ten_phim" value="{{ $selectedMovie->ten_phim }}" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
            </div>

            <div class="space-y-1">
                <label class="text-[11px] text-slate-500 block">Thể loại</label>
                <select name="the_loai" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                    @foreach (['Tâm lý, Hành động', 'Hoạt hình, Gia đình', 'Khoa học viễn tưởng'] as $g)
                        <option value="{{ $g }}" {{ $selectedMovie->the_loai === $g ? 'selected' : '' }}>{{ $g }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Thời lượng</label>
                    <input name="thoi_luong" value="{{ $selectedMovie->thoi_luong }} phút" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
                </div>
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Nhãn tuổi</label>
                    <select name="nhan_do_tuoi" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                        @foreach (['P', 'K', 'T13', 'T16', 'T18', 'C'] as $age)
                            <option value="{{ $age }}" {{ $selectedMovie->nhan_do_tuoi === $age ? 'selected' : '' }}>{{ $age }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="space-y-1">
                <label class="text-[11px] text-slate-500 block">Ngày khởi chiếu</label>
                <input name="ngay_khoi_chieu" value="{{ $selectedMovie->ngay_khoi_chieu->format('d/m/Y') }}" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
            </div>

            <div class="space-y-1">
                <label class="text-[11px] text-slate-500 block">Trạng thái</label>
                <select name="trang_thai" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                    <option value="Đang chiếu (Mở bán)" {{ $selectedMovie->trang_thai === 'Đang chiếu' ? 'selected' : '' }}>Đang chiếu (Mở bán)</option>
                    <option value="Sắp chiếu" {{ $selectedMovie->trang_thai === 'Sắp chiếu' ? 'selected' : '' }}>Sắp chiếu</option>
                    <option value="Ngừng chiếu" {{ $selectedMovie->trang_thai === 'Ngừng chiếu' ? 'selected' : '' }}>Ngừng chiếu</option>
                </select>
            </div>

            <div class="grid grid-cols-[1.6fr_0.7fr] gap-2.5 pt-1">
                <button type="submit" name="action" value="save_movie" class="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer">
                    Lưu phim
                </button>
                <button type="submit" name="action" value="delete_movie" class="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer">
                    Xóa
                </button>
            </div>
        </form>
        @endif
    </div>
</div>
@endsection
