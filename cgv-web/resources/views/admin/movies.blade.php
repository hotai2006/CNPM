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
                @forelse ($movies as $mv)
                    @php
                        $active = $selectedMovie && $mv->ma_phim === $selectedMovie->ma_phim;
                        $mvUrl = route('admin.movies', ['movie' => $mv->ma_phim, 'q' => $search, 'status' => $statusFilter, 'format' => $formatFilter]);
                    @endphp
                    <tr onclick="window.cgvSelectAdminMovie(@js($mvUrl))" class="cursor-pointer {{ $active ? 'bg-[#FFF1F3]' : 'hover:bg-slate-50' }}">
                        <td class="py-2.5 px-3 text-xs text-slate-500">{{ $mv->ma_phim }}</td>
                        <td class="py-2.5 px-3 text-xs font-bold text-[#141620]">
                            {{ $mv->ten_phim }}
                            @if (($pinnedHeroCode ?? 'AUTO') === strtoupper($mv->ma_phim))
                                <span class="ml-1 text-[10px] font-semibold text-[#D92D43]">· Hero #1</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 text-xs text-slate-600">{{ $mv->the_loai }}</td>
                        <td class="py-2.5 px-3 text-xs text-slate-600">{{ $mv->thoi_luong }} phút</td>
                        <td class="py-2.5 px-3 text-xs font-semibold text-slate-700">{{ $mv->nhan_do_tuoi }}</td>
                        <td class="py-2.5 px-3 text-xs text-slate-600">{{ $mv->ngay_khoi_chieu->format('d/m/Y') }}</td>
                        <td class="py-2.5 px-3 text-xs font-semibold text-[#1F7A47]">{{ $mv->trang_thai }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-xs text-slate-400">Không tìm thấy phim phù hợp bộ lọc.</td>
                    </tr>
                @endforelse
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
                @forelse ($scheduleRows as $st)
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
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">Chưa có suất chiếu nào.</p>
                @endforelse
            </div>

            <div class="grid grid-cols-3 gap-3 pt-1">
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Phòng chiếu</label>
                    <select name="sched_room" class="w-full h-9 px-2.5 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                        @foreach ($rooms as $r)
                            <option value="{{ $r->ma_phong }}" {{ old('sched_room', 'P03') === $r->ma_phong ? 'selected' : '' }}>{{ $r->ma_phong }} · {{ $r->dinh_dang_phong }} ({{ str_replace('CGV ', '', $r->rapChieu?->ten_rap ?? 'Hùng Vương') }})</option>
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
                {{ $conflictStatus['message'] ?? '✓ Kiểm tra xung đột RB1 (+'.($siteSettings['cleanupMinutes'] ?? 15).' phút dọn phòng) & tương thích thiết bị' }}
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button type="submit" name="action" value="check_schedule" class="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer">
                    Kiểm tra xung đột
                </button>
                <button type="submit" name="action" value="publish_schedule" class="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer">
                    Công bố lịch chiếu
                </button>
            </div>

            @if ($selectedSchedule)
                <div class="pt-3 mt-1 border-t border-black/[0.05] space-y-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-[#141620]">Điều chỉnh suất {{ $selectedSchedule->ma_suat }}</span>
                        <span class="text-[11px] text-slate-400">{{ $selectedSchedule->phim?->ten_phim }} · {{ $selectedSchedule->bat_dau->format('H:i d/m') }}</span>
                    </div>
                    <input type="hidden" name="ma_suat" value="{{ $selectedSchedule->ma_suat }}" />
                    <div class="grid grid-cols-3 gap-2.5">
                        <select name="sched_format" class="h-9 px-2.5 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                            @foreach (['2D Phụ đề', '3D', 'IMAX', '4DX'] as $sf)
                                <option value="{{ $sf }}" {{ $selectedSchedule->dinh_dang_chieu === $sf ? 'selected' : '' }}>{{ $sf }}</option>
                            @endforeach
                        </select>
                        <input name="sched_price" value="{{ (int) $selectedSchedule->gia_co_ban }}" placeholder="Giá vé cơ bản" class="h-9 px-2.5 bg-[#F3F5F9] rounded-lg text-xs outline-none tabular-nums" />
                        <select name="sched_status" class="h-9 px-2.5 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                            @foreach (['Mở bán', 'Tạm dừng', 'Hủy suất'] as $ss)
                                <option value="{{ $ss }}" {{ $selectedSchedule->trang_thai === $ss ? 'selected' : '' }}>{{ $ss }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-[1.5fr_0.75fr] gap-2.5">
                        <button type="submit" name="action" value="update_schedule" class="h-9 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer">
                            Lưu suất {{ $selectedSchedule->ma_suat }}
                        </button>
                        <button type="submit" name="action" value="delete_schedule" class="h-9 rounded-xl bg-[#FFF1F3] hover:bg-[#ffe1e6] text-[#C6283B] text-xs font-semibold cursor-pointer">
                            Xóa suất
                        </button>
                    </div>
                </div>
            @endif
        </form>

        {{-- Hồ sơ phim --}}
        @if ($selectedMovie)
        <form id="admin-movie-form" method="POST" action="{{ route('admin.movies.post') }}" enctype="multipart/form-data" class="rounded-2xl bg-white p-5 space-y-3.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            @csrf
            <input type="hidden" name="ma_phim" value="{{ $selectedMovie->ma_phim }}" />
            @php $isPinnedHero = ($pinnedHeroCode ?? 'AUTO') === strtoupper($selectedMovie->ma_phim); @endphp
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-[#141620]">Hồ sơ phim · {{ $selectedMovie->ma_phim }}</h2>
                <button
                    type="submit"
                    name="action"
                    value="{{ $isPinnedHero ? 'unpin_hero_movie' : 'pin_hero_movie' }}"
                    class="h-8 px-3 rounded-lg text-[11px] font-semibold transition-colors cursor-pointer {{ $isPinnedHero ? 'bg-[#FFF1F3] text-[#D92D43]' : 'bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620]' }}"
                >
                    {{ $isPinnedHero ? '★ Đang đứng đầu Hero (Bỏ ghim)' : 'Ghim lên đầu Hero' }}
                </button>
            </div>

            <div class="space-y-1">
                <label class="text-[11px] text-slate-500 block">Tên phim</label>
                <input name="ten_phim" value="{{ $selectedMovie->ten_phim }}" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
            </div>

            <div class="space-y-1">
                <label class="text-[11px] text-slate-500 block">Khẩu hiệu Hero (Tagline)</label>
                <input name="tagline" value="{{ $selectedMovie->tagline }}" placeholder="Câu giới thiệu ngắn trên banner..." class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
            </div>

            <div class="space-y-1">
                <label class="text-[11px] text-slate-500 block">Thể loại</label>
                <input name="the_loai" list="cgv-genre-suggestions" value="{{ $selectedMovie->the_loai }}" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
                <datalist id="cgv-genre-suggestions">
                    <option value="Tâm lý, Hành động" />
                    <option value="Hoạt hình, Gia đình" />
                    <option value="Khoa học viễn tưởng" />
                    <option value="Hài, Tình cảm" />
                    <option value="Kinh dị, Bí ẩn" />
                </datalist>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Thời lượng</label>
                    <input name="thoi_luong" value="{{ $selectedMovie->thoi_luong }} phút" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
                </div>
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Nhãn tuổi</label>
                    <select name="nhan_do_tuoi" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                        @foreach (['P', 'K', 'C13', 'C16', 'C18', 'C'] as $age)
                            <option value="{{ $age }}" {{ $selectedMovie->nhan_do_tuoi === $age ? 'selected' : '' }}>{{ $age }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Đạo diễn</label>
                    <input name="dao_dien" value="{{ $selectedMovie->dao_dien }}" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
                </div>
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Ngày khởi chiếu</label>
                    <input name="ngay_khoi_chieu" value="{{ $selectedMovie->ngay_khoi_chieu->format('d/m/Y') }}" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
                </div>
            </div>

            <div class="space-y-1">
                <label class="text-[11px] text-slate-500 block">Diễn viên</label>
                <input name="dien_vien" value="{{ $selectedMovie->dien_vien }}" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
            </div>

            <div class="space-y-1">
                <label class="text-[11px] text-slate-500 block">Tóm tắt nội dung</label>
                <textarea name="tom_tat" rows="2" class="w-full px-3 py-2 bg-[#F3F5F9] rounded-lg text-xs outline-none resize-none">{{ $selectedMovie->tom_tat }}</textarea>
            </div>

            <div class="space-y-1.5">
                <label class="text-[11px] text-slate-500 block">Định dạng hỗ trợ (ảnh hưởng RB1 &amp; hiển thị web)</label>
                @php $mvFmts = $selectedMovie->dinh_dang_ho_tro ?? []; @endphp
                <div class="flex flex-wrap gap-3 text-xs text-slate-700">
                    @foreach (['2D Phụ đề', '3D', 'IMAX', '4DX'] as $fmtOpt)
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="dinh_dang_ho_tro[]" value="{{ $fmtOpt }}" {{ in_array($fmtOpt, $mvFmts, true) ? 'checked' : '' }} class="size-3.5 rounded accent-[#D92D43] cursor-pointer" />
                            <span>{{ $fmtOpt }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl bg-[#F8F9FC] p-3">
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Ảnh Poster (URL / Tải lên)</label>
                    <input name="poster" value="{{ $selectedMovie->poster }}" class="w-full h-8 px-2.5 bg-white rounded-lg text-[11px] outline-none" />
                    <input type="file" name="poster_file" accept="image/*" class="w-full text-[11px] text-slate-500 file:mr-2 file:h-7 file:px-2.5 file:rounded-md file:border-0 file:bg-white file:text-[11px] file:font-semibold file:text-[#141620] cursor-pointer" />
                </div>
                <div class="space-y-1">
                    <label class="text-[11px] text-slate-500 block">Ảnh nền Hero (URL / Tải lên)</label>
                    <input name="hero" value="{{ $selectedMovie->hero }}" class="w-full h-8 px-2.5 bg-white rounded-lg text-[11px] outline-none" />
                    <input type="file" name="hero_file" accept="image/*" class="w-full text-[11px] text-slate-500 file:mr-2 file:h-7 file:px-2.5 file:rounded-md file:border-0 file:bg-white file:text-[11px] file:font-semibold file:text-[#141620] cursor-pointer" />
                </div>
            </div>

            @php
                $hasLocalVideo = \App\Support\CgvFormat::trailerEmbed($selectedMovie->trailer_url)['kind'] === 'video';
            @endphp
            <input type="hidden" name="trailer_poster_data" id="admin-trailer-poster-data" value="" />

            <div class="space-y-2 rounded-xl bg-[#F8F9FC] p-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                    <div class="space-y-1">
                        <label class="text-[11px] text-slate-500 block">Chế độ nền trang chủ</label>
                        <select name="hero_media_mode" class="w-full h-9 px-3 bg-white rounded-lg text-xs outline-none cursor-pointer">
                            <option value="image" {{ ($selectedMovie->hero_media_mode ?? 'image') === 'image' ? 'selected' : '' }}>Ảnh nền phim</option>
                            <option value="video" {{ ($selectedMovie->hero_media_mode ?? 'image') === 'video' ? 'selected' : '' }}>Video gốc (tải lên)</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[11px] text-slate-500 block">Tải video gốc (.mp4 / .webm)</label>
                        <input id="admin-trailer-file-input" type="file" name="trailer_file" accept="video/mp4,video/webm,video/ogg" class="w-full text-[11px] text-slate-600 file:mr-2 file:h-9 file:px-3 file:rounded-lg file:border-0 file:bg-white file:text-xs file:font-semibold file:text-[#141620] hover:file:bg-slate-100 cursor-pointer" />
                    </div>
                </div>

                @if ($hasLocalVideo)
                    <div class="flex items-center justify-between gap-2 pt-1 text-[11px]">
                        <span class="text-emerald-700 font-medium truncate">Đã có video: {{ basename((string) $selectedMovie->trailer_url) }}</span>
                        <button type="submit" name="action" value="remove_trailer_video" class="text-[#D92D43] hover:underline font-semibold shrink-0 cursor-pointer">
                            Xóa video
                        </button>
                    </div>
                @else
                    <p id="admin-trailer-file-hint" class="text-[10px] text-slate-400">Hỗ trợ tải video MP4/WebM trực tiếp; hệ thống tự lấy khung hình đầu tiên làm thumbnail.</p>
                @endif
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

@push('scripts')
<script>
    let movieDirty = false;
    const movieForm = document.getElementById('admin-movie-form');
    movieForm?.querySelectorAll('input, select, textarea').forEach((el) => {
        el.addEventListener('change', () => { movieDirty = true; });
        el.addEventListener('input', () => { movieDirty = true; });
    });

    // Chụp khung hình đầu tiên (first frame) của video tải lên làm thumbnail mượt mà
    document.getElementById('admin-trailer-file-input')?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        const hidden = document.getElementById('admin-trailer-poster-data');
        const hint = document.getElementById('admin-trailer-file-hint');
        if (!file || !hidden) return;
        hidden.value = '';

        const url = URL.createObjectURL(file);
        const probe = document.createElement('video');
        probe.muted = true;
        probe.playsInline = true;
        probe.preload = 'auto';
        probe.src = url;

        const finish = () => URL.revokeObjectURL(url);
        probe.addEventListener('loadeddata', () => {
            try {
                probe.currentTime = Math.min(0.05, (probe.duration || 1) * 0.05);
            } catch (_) {
                finish();
            }
        });
        probe.addEventListener('seeked', () => {
            try {
                const w = probe.videoWidth || 1280;
                const h = probe.videoHeight || 720;
                const canvas = document.createElement('canvas');
                canvas.width = Math.min(1280, w);
                canvas.height = Math.round(canvas.width * (h / Math.max(1, w)));
                const ctx = canvas.getContext('2d');
                if (ctx) {
                    ctx.drawImage(probe, 0, 0, canvas.width, canvas.height);
                    hidden.value = canvas.toDataURL('image/jpeg', 0.88);
                    if (hint) hint.textContent = `✓ Đã trích xuất first-frame từ "${file.name}" làm thumbnail.`;
                }
            } catch (_) {}
            finish();
        }, { once: true });
        probe.addEventListener('error', finish, { once: true });
    });

    window.cgvSelectAdminMovie = function (url) {
        if (!movieDirty) {
            window.location.href = url;
            return;
        }
        window.cgvOpenSystemModal('unsaved-changes', () => {
            if (!movieForm) {
                window.location.href = url;
                return;
            }
            const hiddenAction = document.createElement('input');
            hiddenAction.type = 'hidden';
            hiddenAction.name = 'action';
            hiddenAction.value = 'save_movie';
            movieForm.appendChild(hiddenAction);
            movieForm.submit();
        });
    };
</script>
@endpush
