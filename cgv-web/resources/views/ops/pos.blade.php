@extends('layouts.workspace', ['mode' => 'ops'])

@section('title', 'Bán vé tại quầy (POS) — CGV Workspace')

@php
    $room = $activeShowtime->phongChieu;
    $letters = str_split(substr('ABCDEFGHIJ', 0, $room?->so_hang ?? 8));
    $cols = range(1, $room?->so_cot ?? 12);
    $membersJson = $members->map(fn ($m) => [
        'phone' => $m->so_dien_thoai,
        'name' => $m->ho_ten,
        'tier' => \App\Support\CgvFormat::tierShortLabel($m->theHoiVien?->hang_the ?? 'Member'),
    ])->values();
    $posCombosJson = $combos->take(2)->mapWithKeys(fn ($c) => [
        $c->ma_combo => [
            'qty' => $c->ma_combo === 'CB01' ? 1 : 0,
            'price' => (int) $c->don_gia,
            'name' => $c->ten_combo,
        ],
    ]);
    $posVouchersJson = ($vouchers ?? collect())->mapWithKeys(fn ($v) => [
        strtoupper($v->ma_voucher) => [
            'code' => strtoupper($v->ma_voucher),
            'type' => $v->loai_giam,
            'value' => (int) $v->gia_tri_giam,
            'minOrder' => (int) $v->don_toi_thieu,
            'remaining' => (int) $v->so_luot_con_lai,
            'status' => $v->trang_thai,
        ],
    ]);
@endphp

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#141620]">Bán vé tại quầy</h1>
            <p class="text-xs text-slate-500 mt-0.5">Chọn suất chiếu, ghế ngồi và thu tiền trong một không gian.</p>
        </div>

        <form method="GET" action="{{ route('ops.pos') }}" class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
            <select name="date" onchange="this.form.submit()" class="h-10 w-44 px-3 bg-white rounded-xl text-xs shadow-xs outline-none cursor-pointer">
                <option value="30/11/2026" {{ $selectedDate === '30/11/2026' ? 'selected' : '' }}>Ngày: 30/11/2026</option>
                <option value="01/12/2026" {{ $selectedDate === '01/12/2026' ? 'selected' : '' }}>Ngày: 01/12/2026</option>
            </select>
            <div class="relative flex-1 sm:w-64">
                <input name="q" value="{{ $search }}" placeholder="Tìm tên phim / mã suất" class="w-full h-10 px-3 pr-9 bg-white rounded-xl text-xs shadow-xs outline-none" />
                <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#141620] cursor-pointer">
                    <x-icon name="search" class="size-3.5" />
                </button>
            </div>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[1.55fr_0.95fr] gap-5 items-start">
        <div class="space-y-4">
            {{-- Showtime Selector Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @forelse ($featuredShowtimes as $st)
                    @php $active = $st->ma_suat === $activeShowtime->ma_suat; @endphp
                    <a href="{{ route('ops.pos', ['showtime' => $st->ma_suat, 'q' => $search, 'date' => $selectedDate]) }}" class="rounded-2xl p-4 text-left transition-all block {{ $active ? 'bg-[#141620] text-white shadow-md' : 'bg-white text-[#141620]' }}">
                        <p class="text-sm font-bold truncate">{{ $st->phim?->ten_phim }}</p>
                        <p class="text-[11px] mt-1 {{ $active ? 'text-slate-300' : 'text-slate-500' }}">
                            {{ $st->bat_dau->format('H:i') }} · {{ $st->ma_phong }} · {{ $st->dinh_dang_chieu === '2D Phụ đề' ? '2D' : $st->dinh_dang_chieu }}
                        </p>
                        <p class="text-[11px] font-semibold mt-3 {{ $active ? 'text-white' : 'text-slate-600' }}">
                            {{ \App\Support\CgvFormat::vnd($st->gia_co_ban) }} · {{ $st->available_seats }} ghế
                        </p>
                    </a>
                @empty
                    <div class="sm:col-span-3 rounded-2xl bg-white p-4 text-xs text-slate-500 shadow-xs">
                        Không tìm thấy suất chiếu khớp từ khóa — đang hiển thị suất mặc định {{ $activeShowtime->phim?->ten_phim }}.
                    </div>
                @endforelse
            </div>

            {{-- Seat Picker Card --}}
            <div class="rounded-2xl bg-white p-5 space-y-5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-[#141620]">Chọn ghế · {{ $room?->ten_phong }}</span>
                    <span class="text-slate-400">{{ $activeShowtime->ma_suat }} / {{ $activeShowtime->phim?->nhan_do_tuoi }}</span>
                </div>

                <div class="text-center space-y-1 px-8">
                    <div class="h-[2px] w-full bg-slate-200 rounded-full"></div>
                    <p class="text-[10px] font-semibold tracking-[0.2em] text-slate-400 uppercase">MÀN HÌNH</p>
                </div>

                <div class="space-y-1.5 overflow-x-auto pb-1">
                    @foreach ($letters as $row)
                        <div class="flex items-center gap-2 min-w-[520px]">
                            <span class="w-5 text-[11px] font-bold text-slate-400 text-center">{{ $row }}</span>
                            <div class="grid gap-1.5 flex-1" style="grid-template-columns: repeat({{ count($cols) }}, minmax(0, 1fr));">
                                @foreach ($cols as $col)
                                    @php
                                        $code = $row.$col;
                                        $info = $seatInventory[$code] ?? ['type' => 'Thường', 'status' => 'Trống', 'roomMaintenance' => false, 'price' => (int) $activeShowtime->gia_co_ban];
                                        $sold = $info['status'] !== 'Trống' || $info['roomMaintenance'];
                                        $seatPrice = (int) ($info['price'] ?? $activeShowtime->gia_co_ban);
                                        $seatType = $info['type'] ?? 'Thường';
                                    @endphp
                                    <button type="button" data-pos-seat="{{ $code }}" data-price="{{ $seatPrice }}" data-type="{{ $seatType }}" title="{{ $code }} · {{ $seatType }} · {{ \App\Support\CgvFormat::vnd($seatPrice) }}" {{ $sold ? 'disabled' : '' }} class="h-7 rounded-md text-[10px] font-semibold transition-all {{ $sold ? 'bg-[#F2F4F8] text-slate-400 cursor-not-allowed' : 'bg-[#F8FAFC] text-slate-600 hover:bg-slate-100 cursor-pointer' }}">
                                        {{ $sold ? '×' : $code }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-center gap-6 text-[11px] text-slate-500 pt-1">
                    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-[#E6E9F2]"></span>Còn trống</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-[#D92D43]"></span>Đang chọn</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-[#F2F4F8] inline-flex items-center justify-center text-[9px]">×</span>Đã bán</span>
                </div>
            </div>

            {{-- Quick Combo Row --}}
            <div class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
                <h2 class="text-sm font-bold text-[#141620]">Thêm combo cho khách</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 sm:divide-x sm:divide-black/[0.05]">
                    @foreach ($combos->take(2) as $idx => $combo)
                        <div class="flex flex-col justify-between gap-3 {{ $idx > 0 ? 'sm:pl-5' : '' }}">
                            <div>
                                <p class="text-xs font-bold text-[#141620]">{{ $combo->ten_combo }}</p>
                                <p class="text-[11px] text-slate-500">{{ $combo->mo_ta }}</p>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#141620]">{{ \App\Support\CgvFormat::vnd($combo->don_gia) }}</span>
                                <div class="inline-flex items-center gap-2 rounded-lg bg-[#F3F5F9] px-2 py-0.5">
                                    <button type="button" data-pos-combo-btn="-1" data-id="{{ $combo->ma_combo }}" data-price="{{ $combo->don_gia }}" data-name="{{ $combo->ten_combo }}" class="p-1 text-slate-500 hover:text-[#141620] cursor-pointer">
                                        <x-icon name="minus" class="size-3" />
                                    </button>
                                    <span id="pos-cqty-{{ $combo->ma_combo }}" class="text-xs font-bold w-3 text-center">{{ $combo->ma_combo === 'CB01' ? 1 : 0 }}</span>
                                    <button type="button" data-pos-combo-btn="1" data-id="{{ $combo->ma_combo }}" data-price="{{ $combo->don_gia }}" data-name="{{ $combo->ten_combo }}" class="p-1 text-slate-500 hover:text-[#141620] cursor-pointer">
                                        <x-icon name="plus" class="size-3" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <a href="{{ route('ops.refund') }}" class="w-full h-11 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs inline-flex items-center justify-center">
                Hoàn vé tại quầy
            </a>
        </div>

        {{-- Right Checkout Column --}}
        <form method="POST" action="{{ route('ops.pos.post') }}" id="pos-checkout-form" class="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            @csrf
            <input type="hidden" name="ma_suat" value="{{ $activeShowtime->ma_suat }}" />
            <input type="hidden" name="seats" id="pos-seats-hidden" value="" />
            <input type="hidden" name="combo_quantities[CB01]" id="pos-hidden-CB01" value="1" />
            <input type="hidden" name="combo_quantities[CB02]" id="pos-hidden-CB02" value="0" />

            <h2 class="text-base font-bold text-[#141620]">Đơn bán vé mới</h2>

            <div class="space-y-1.5">
                <span class="text-[11px] font-medium text-slate-500">Tra cứu hội viên</span>
                <div class="relative">
                    <input id="pos-member-phone" name="member_phone" value="0909123456" class="w-full h-9 px-3 pr-8 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
                    <x-icon name="search" class="size-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2" />
                </div>
                <span id="pos-member-badge" class="inline-flex rounded-full bg-[#EAF5EE] px-2.5 py-0.5 text-[10px] font-bold text-[#1F7A47]">
                    Minh Anh · Gold
                </span>
            </div>

            <div class="space-y-2 py-3 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500">Ghế đã chọn</span>
                    <span id="pos-seats-summary" class="font-bold text-[#141620]">Chưa chọn</span>
                </div>
                <div class="flex justify-between">
                    <span id="pos-ticket-count-label" class="text-slate-500">0 vé × {{ \App\Support\CgvFormat::vnd($activeShowtime->gia_co_ban) }}</span>
                    <span id="pos-ticket-total" class="font-semibold text-[#141620]">0 đ</span>
                </div>
                <div id="pos-combo-summary-list" class="space-y-1">
                    <div class="flex justify-between">
                        <span class="text-slate-500">1 × My Combo</span>
                        <span class="font-semibold text-[#141620]">89.000 đ</span>
                    </div>
                </div>
            </div>

            <div class="space-y-1.5">
                <span class="text-[11px] font-medium text-slate-500">Mã voucher (tùy chọn)</span>
                <div class="flex gap-2">
                    <input id="pos-voucher-input" name="voucher_code" placeholder="Nhập mã" class="flex-1 h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none" />
                    <button type="button" id="pos-apply-voucher" class="h-9 px-3 rounded-lg bg-[#F2F4F8] hover:bg-[#e4e8f0] text-[#141620] text-xs font-semibold cursor-pointer">
                        Áp dụng
                    </button>
                </div>
            </div>

            <div class="space-y-1.5">
                <span class="text-[11px] font-medium text-slate-500">Phương thức thu</span>
                <select id="pos-payment-method" name="payment_method" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs outline-none cursor-pointer">
                    <option value="Tiền mặt tại quầy">Tiền mặt tại quầy</option>
                    <option value="QR / Ví điện tử">VietQR / Ngân hàng (payOS)</option>
                    <option value="Thẻ POS">Thẻ POS</option>
                </select>
            </div>

            <x-payos-workspace-panel
                prefix="pos"
                title="VietQR payOS tại quầy"
                hint='Chọn ghế và bấm "Tạo mã QR" để hiển thị VietQR nhận tiền trực tiếp.'
            />

            <div class="border-t border-black/[0.05] pt-3.5 flex items-baseline justify-between">
                <span class="text-xs font-semibold text-slate-500">Tổng phải thu</span>
                <span id="pos-grand-total" class="text-2xl font-extrabold tracking-tight text-[#141620] tabular-nums">89.000 đ</span>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div class="space-y-1">
                    <span class="text-[10px] font-medium text-slate-500">Khách đưa</span>
                    <input id="pos-cash-received" type="number" value="500000" class="w-full h-9 px-3 bg-[#F3F5F9] rounded-lg text-xs font-semibold outline-none" />
                </div>
                <div class="space-y-1">
                    <span class="text-[10px] font-medium text-slate-500">Tiền thối lại</span>
                    <div id="pos-change-amount" class="h-9 rounded-lg bg-[#F3F5F9] px-3 flex items-center text-xs font-bold text-[#141620]">411.000 đ</div>
                </div>
            </div>

            <button type="submit" class="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs inline-flex items-center justify-center cursor-pointer">
                Thu tiền &amp; in vé
                <x-icon name="arrow-right" class="size-3.5 ml-1.5" />
            </button>

            <button type="button" onclick="window.cgvToast('Đang in phiếu F&B tại quầy...', 'success')" class="w-full h-11 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer">
                In phiếu F&amp;B
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const basePrice = {{ (int) $activeShowtime->gia_co_ban }};
    const membersList = @json($membersJson);
    const posCombos = @json($posCombosJson);
    const posVouchers = @json($posVouchersJson);
    let posSeats = [];
    const posSeatMeta = {};
    document.querySelectorAll('[data-pos-seat]').forEach((b) => {
        posSeatMeta[b.dataset.posSeat] = {
            price: Number(b.dataset.price || basePrice),
            type: b.dataset.type || 'Thường',
        };
    });

    function computePosVoucherDiscount(ticketTotal) {
        const vCode = (document.getElementById('pos-voucher-input')?.value || '').trim().toUpperCase();
        if (!vCode) return { discount: 0, matched: null, reason: '' };
        const v = posVouchers[vCode];
        if (!v || v.remaining <= 0 || v.status !== 'Còn hiệu lực') {
            return { discount: 0, matched: null, reason: `Mã ${vCode} không hợp lệ hoặc đã hết lượt.` };
        }
        if (ticketTotal < v.minOrder) {
            return { discount: 0, matched: null, reason: `Mã ${vCode} yêu cầu tiền vé tối thiểu ${window.cgvFormatVnd(v.minOrder)}.` };
        }
        const raw = v.type === 'percent' ? Math.round((ticketTotal * v.value) / 100) : v.value;
        return { discount: Math.min(ticketTotal, raw), matched: v, reason: '' };
    }

    function recalcPos() {
        const seatPrices = posSeats.map(c => posSeatMeta[c]?.price ?? basePrice);
        const ticketTotal = seatPrices.reduce((sum, p) => sum + p, 0);
        let comboTotal = 0;
        const lines = [];
        Object.entries(posCombos).forEach(([id, c]) => {
            if (c.qty > 0) {
                comboTotal += c.qty * c.price;
                lines.push(`<div class="flex justify-between"><span class="text-slate-500">${c.qty} × ${c.name}</span><span class="font-semibold text-[#141620]">${window.cgvFormatVnd(c.qty * c.price)}</span></div>`);
            }
            const hidden = document.getElementById(`pos-hidden-${id}`);
            if (hidden) hidden.value = String(c.qty);
        });
        const { discount } = computePosVoucherDiscount(ticketTotal);
        if (discount > 0) {
            lines.push(`<div class="flex justify-between text-emerald-700"><span>Giảm voucher</span><span class="font-semibold">-${window.cgvFormatVnd(discount)}</span></div>`);
        }
        const grand = Math.max(0, ticketTotal + comboTotal - discount);
        const cash = Number(document.getElementById('pos-cash-received')?.value || 0);
        const change = Math.max(0, cash - grand);

        const uniquePrices = Array.from(new Set(seatPrices));
        const unitLabel = posSeats.length === 0
            ? `0 vé × ${window.cgvFormatVnd(basePrice)}`
            : (uniquePrices.length === 1
                ? `${posSeats.length} vé × ${window.cgvFormatVnd(uniquePrices[0])}`
                : `${posSeats.length} vé (${Array.from(new Set(posSeats.map(c => posSeatMeta[c]?.type || 'Thường'))).join(' + ')})`);

        document.getElementById('pos-seats-hidden').value = posSeats.join(',');
        document.getElementById('pos-seats-summary').textContent = posSeats.length ? posSeats.join(', ') : 'Chưa chọn';
        document.getElementById('pos-ticket-count-label').textContent = unitLabel;
        document.getElementById('pos-ticket-total').textContent = window.cgvFormatVnd(ticketTotal);
        document.getElementById('pos-combo-summary-list').innerHTML = lines.join('');
        document.getElementById('pos-grand-total').textContent = window.cgvFormatVnd(grand);
        document.getElementById('pos-change-amount').textContent = window.cgvFormatVnd(change);
    }

    document.querySelectorAll('[data-pos-seat]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (btn.disabled) return;
            const code = btn.dataset.posSeat;
            const idx = posSeats.indexOf(code);
            if (idx >= 0) {
                posSeats.splice(idx, 1);
                btn.classList.remove('bg-[#D92D43]', 'text-white', 'shadow-sm');
                btn.classList.add('bg-[#F8FAFC]', 'text-slate-600');
            } else {
                if (posSeats.length >= 8) {
                    window.cgvToast('Tối đa 8 ghế cho 1 đơn.', 'warning');
                    return;
                }
                posSeats.push(code);
                btn.classList.add('bg-[#D92D43]', 'text-white', 'shadow-sm');
                btn.classList.remove('bg-[#F8FAFC]', 'text-slate-600');
            }
            recalcPos();
        });
    });

    document.querySelectorAll('[data-pos-combo-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            const delta = Number(btn.dataset.posComboBtn);
            posCombos[id].qty = Math.max(0, posCombos[id].qty + delta);
            document.getElementById(`pos-cqty-${id}`).textContent = String(posCombos[id].qty);
            recalcPos();
        });
    });

    document.getElementById('pos-cash-received')?.addEventListener('input', recalcPos);
    document.getElementById('pos-apply-voucher')?.addEventListener('click', () => {
        recalcPos();
        const seatPrices = posSeats.map(c => posSeatMeta[c]?.price ?? basePrice);
        const ticketTotal = seatPrices.reduce((sum, p) => sum + p, 0);
        const { discount, matched, reason } = computePosVoucherDiscount(ticketTotal);
        if (matched && discount > 0) {
            window.cgvToast(`Đã áp dụng ${matched.code} (-${window.cgvFormatVnd(discount)}).`, 'success');
        } else if (reason) {
            window.cgvToast(reason, 'warning');
        } else {
            window.cgvToast('Nhập mã voucher hợp lệ (VD: CGV-GOLD-50K).', 'info');
        }
    });
    document.getElementById('pos-member-phone')?.addEventListener('input', (e) => {
        const phone = e.target.value.trim();
        const m = membersList.find(item => item.phone === phone);
        const badge = document.getElementById('pos-member-badge');
        if (m) {
            badge.textContent = `${m.name.split(' ').slice(-2).join(' ')} · ${m.tier}`;
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    });
    document.getElementById('pos-checkout-form')?.addEventListener('submit', (e) => {
        if (posSeats.length === 0) {
            e.preventDefault();
            window.cgvToast('Vui lòng chọn ít nhất 1 ghế.', 'error');
        }
    });

    window.cgvBindPayosWorkspace({
        prefix: 'pos',
        selectId: 'pos-payment-method',
        createUrl: @json(route('payos.create')),
        statusUrlTemplate: @json(route('payos.status', ['orderCode' => '__ORDER__'])),
        waitingHint: 'Đang chờ khách quét mã VietQR... Hệ thống tự xuất vé khi nhận tiền.',
        onPaidMessage: 'Đã nhận chuyển khoản payOS tại quầy! Đang cập nhật ghế...',
        buildPayload: () => {
            if (posSeats.length === 0) {
                window.cgvToast('Vui lòng chọn ít nhất 1 ghế trước khi tạo mã VietQR.', 'warning');
                return null;
            }
            return {
                flow: 'pos',
                ma_suat: @json($activeShowtime->ma_suat),
                seats: posSeats,
                combo_quantities: Object.fromEntries(Object.entries(posCombos).map(([k, v]) => [k, v.qty])),
                voucher_code: document.getElementById('pos-voucher-input')?.value || '',
                member_phone: document.getElementById('pos-member-phone')?.value || '',
                payment_method: 'QR / Ví điện tử',
            };
        },
    });
    recalcPos();
</script>
@endpush
