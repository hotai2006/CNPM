import { useMemo, useState } from "react"
import { useNavigate } from "react-router-dom"
import { ArrowRight, Minus, Plus, Search } from "lucide-react"
import { toast } from "sonner"
import { WorkspaceSidebarShell } from "@/components/layout/WorkspaceSidebarShell"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn, formatVnd } from "@/lib/utils"

const POS_ROWS = ["A", "B", "C", "D"]
const POS_COLS = [1, 2, 3, 4, 5, 6, 7, 8]
const POS_SOLD = ["B3", "B4"]

export function BoxOfficePosPage() {
  const navigate = useNavigate()
  const { movies, showtimes, combos, members, completePosSale } = useCgvStore()
  const [search, setSearch] = useState("")
  const [selectedDate, setSelectedDate] = useState("30/11/2026")
  const [selectedShowtimeId, setSelectedShowtimeId] = useState("sc101")
  const [selectedSeats, setSelectedSeats] = useState<string[]>(["D4", "D5"])
  const [comboQty, setComboQty] = useState<Record<string, number>>({
    cb01: 1,
    cb02: 0,
  })
  const [memberPhone, setMemberPhone] = useState("0909123456")
  const [voucherCode, setVoucherCode] = useState("")
  const [paymentMethod, setPaymentMethod] = useState("Tiền mặt tại quầy")
  const [cashReceived, setCashReceived] = useState(500000)

  const featuredShowtimes = useMemo(() => {
    const picked = [
      showtimes.find((s) => s.id === "sc101"),
      showtimes.find((s) => s.id === "sc202"),
      showtimes.find((s) => s.id === "sc302"),
    ].filter((x): x is NonNullable<typeof x> => Boolean(x))

    if (!search.trim()) return picked
    const q = search.toLowerCase()
    return picked.filter((st) => {
      const mv = movies.find((m) => m.id === st.movieId)
      return (
        mv?.title.toLowerCase().includes(q) ||
        st.code.toLowerCase().includes(q)
      )
    })
  }, [showtimes, movies, search])

  const activeShowtime =
    showtimes.find((s) => s.id === selectedShowtimeId) ?? showtimes[0]
  const activeMovie =
    movies.find((m) => m.id === activeShowtime.movieId) ?? movies[0]
  const matchedMember = members.find((m) => m.phone === memberPhone.trim())

  const ticketTotal = selectedSeats.length * activeShowtime.basePrice
  const comboTotal = Object.entries(comboQty).reduce((sum, [id, qty]) => {
    const c = combos.find((item) => item.id === id)
    return sum + (c ? c.price * qty : 0)
  }, 0)
  const voucherDiscount =
    voucherCode.trim().toUpperCase() === "CGV-GOLD-50K" ? 50000 : 0
  const grandTotal = Math.max(0, ticketTotal + comboTotal - voucherDiscount)
  const changeAmount = Math.max(0, cashReceived - grandTotal)

  const toggleSeat = (code: string) => {
    if (POS_SOLD.includes(code)) return
    setSelectedSeats((prev) =>
      prev.includes(code) ? prev.filter((s) => s !== code) : [...prev, code]
    )
  }

  const handleCheckout = () => {
    if (selectedSeats.length === 0) {
      toast.error("Vui lòng chọn ít nhất 1 ghế.")
      return
    }
    const created = completePosSale({
      showtimeId: activeShowtime.id,
      seats: selectedSeats,
      comboQuantities: comboQty,
      memberPhone,
      voucherCode,
      paymentMethod,
    })
    toast.success(`Đã xuất vé ${created.ticketCode} (${selectedSeats.join(", ")})`)
  }

  return (
    <WorkspaceSidebarShell
      mode="ops"
      staffName="Trần Hùng"
      staffSub="Ca tối · 14:00 – 22:00"
    >
      <div className="space-y-5">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <h1 className="text-2xl font-bold tracking-tight text-[#141620]">
              Bán vé tại quầy
            </h1>
            <p className="text-xs text-slate-500 mt-0.5">
              Chọn suất chiếu, ghế ngồi và thu tiền trong một không gian.
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
            <Select value={selectedDate} onValueChange={setSelectedDate}>
              <SelectTrigger className="h-10 w-44 bg-white rounded-xl text-xs">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="30/11/2026">Ngày: 30/11/2026</SelectItem>
                <SelectItem value="01/12/2026">Ngày: 01/12/2026</SelectItem>
              </SelectContent>
            </Select>
            <div className="relative flex-1 sm:w-64">
              <Input
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Tìm tên phim / mã suất"
                className="h-10 bg-white rounded-xl text-xs pr-9"
              />
              <Search className="size-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
            </div>
          </div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-[1.55fr_0.95fr] gap-5 items-start">
          {/* Left Side */}
          <div className="space-y-4">
            {/* Showtime Selector Cards */}
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              {featuredShowtimes.map((st) => {
                const mv = movies.find((m) => m.id === st.movieId)
                const active = st.id === activeShowtime.id
                return (
                  <button
                    key={st.id}
                    type="button"
                    onClick={() => setSelectedShowtimeId(st.id)}
                    className={cn(
                      "rounded-2xl p-4 text-left transition-all cursor-pointer",
                      active
                        ? "bg-[#141620] text-white shadow-md"
                        : "bg-white text-[#141620]"
                    )}
                  >
                    <p className="text-sm font-bold truncate">{mv?.title}</p>
                    <p
                      className={cn(
                        "text-[11px] mt-1",
                        active ? "text-slate-300" : "text-slate-500"
                      )}
                    >
                      {st.startTime} · {st.roomId.toUpperCase()} · {st.format === "2D Phụ đề" ? "2D" : st.format}
                    </p>
                    <p
                      className={cn(
                        "text-[11px] font-semibold mt-3",
                        active ? "text-white" : "text-slate-600"
                      )}
                    >
                      {formatVnd(st.basePrice)} · {st.availableSeats} ghế
                    </p>
                  </button>
                )
              })}
            </div>

            {/* Seat Picker Card */}
            <div className="rounded-2xl bg-white p-5 space-y-5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
              <div className="flex items-center justify-between text-xs">
                <span className="font-bold text-[#141620]">
                  Chọn ghế · {activeShowtime.roomName}
                </span>
                <span className="text-slate-400">
                  {activeShowtime.code} / {activeMovie.ageRating}
                </span>
              </div>

              <div className="text-center space-y-1 px-8">
                <div className="h-[2px] w-full bg-slate-200 rounded-full" />
                <p className="text-[10px] font-semibold tracking-[0.2em] text-slate-400 uppercase">
                  MÀN HÌNH
                </p>
              </div>

              <div className="space-y-2 overflow-x-auto">
                {POS_ROWS.map((row) => (
                  <div
                    key={row}
                    className="flex items-center justify-center gap-2 min-w-[420px]"
                  >
                    <span className="w-5 text-[11px] font-bold text-slate-400 text-center">
                      {row}
                    </span>
                    <div className="grid grid-cols-8 gap-2 flex-1 max-w-[490px]">
                      {POS_COLS.map((col) => {
                        const code = `${row}${col}`
                        const isSold = POS_SOLD.includes(code)
                        const isSelected = selectedSeats.includes(code)
                        return (
                          <button
                            key={code}
                            type="button"
                            disabled={isSold}
                            onClick={() => toggleSeat(code)}
                            className={cn(
                              "h-8 rounded-lg text-[11px] font-semibold transition-all",
                              isSold
                                ? "bg-[#F2F4F8] text-slate-400 cursor-not-allowed"
                                : isSelected
                                ? "bg-[#D92D43] text-white shadow-sm cursor-pointer"
                                : "bg-white text-slate-600 cursor-pointer"
                            )}
                          >
                            {isSold ? "×" : code}
                          </button>
                        )
                      })}
                    </div>
                  </div>
                ))}
              </div>

              <div className="flex items-center justify-center gap-6 text-[11px] text-slate-500 pt-1">
                <span className="inline-flex items-center gap-1.5">
                  <span className="size-3 rounded bg-[#E6E9F2]" />
                  Còn trống
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <span className="size-3 rounded bg-[#D92D43]" />
                  Đang chọn
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <span className="size-3 rounded bg-[#F2F4F8] inline-flex items-center justify-center text-[9px]">
                    ×
                  </span>
                  Đã bán
                </span>
              </div>
            </div>

            {/* Quick Combo Row */}
            <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
              <h2 className="text-sm font-bold text-[#141620]">
                Thêm combo cho khách
              </h2>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-5 sm:divide-x sm:divide-black/[0.05]">
                {combos.slice(0, 2).map((combo, idx) => {
                  const qty = comboQty[combo.id] ?? 0
                  return (
                    <div
                      key={combo.id}
                      className={`flex flex-col justify-between gap-3 ${idx > 0 ? "sm:pl-5" : ""}`}
                    >
                      <div>
                        <p className="text-xs font-bold text-[#141620]">{combo.name}</p>
                        <p className="text-[11px] text-slate-500">{combo.description}</p>
                      </div>
                      <div className="flex items-center justify-between">
                        <span className="text-xs font-bold text-[#141620]">
                          {formatVnd(combo.price)}
                        </span>
                        <div className="inline-flex items-center gap-2 rounded-lg bg-[#F3F5F9] px-2 py-0.5">
                          <button
                            type="button"
                            onClick={() =>
                              setComboQty((prev) => ({
                                ...prev,
                                [combo.id]: Math.max(0, (prev[combo.id] ?? 0) - 1),
                              }))
                            }
                            className="p-1 text-slate-500 hover:text-[#141620] cursor-pointer"
                          >
                            <Minus className="size-3" />
                          </button>
                          <span className="text-xs font-bold w-3 text-center">{qty}</span>
                          <button
                            type="button"
                            onClick={() =>
                              setComboQty((prev) => ({
                                ...prev,
                                [combo.id]: (prev[combo.id] ?? 0) + 1,
                              }))
                            }
                            className="p-1 text-slate-500 hover:text-[#141620] cursor-pointer"
                          >
                            <Plus className="size-3" />
                          </button>
                        </div>
                      </div>
                    </div>
                  )
                })}
              </div>
            </div>

            <Button
              type="button"
              variant="secondary"
              onClick={() => navigate("/ops/refund")}
              className="w-full h-11 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer"
            >
              Hoàn vé tại quầy
            </Button>
          </div>

          {/* Right Checkout Column */}
          <aside className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 className="text-base font-bold text-[#141620]">Đơn bán vé mới</h2>

            <div className="space-y-1.5">
              <span className="text-[11px] font-medium text-slate-500">
                Tra cứu hội viên
              </span>
              <div className="relative">
                <Input
                  value={memberPhone}
                  onChange={(e) => setMemberPhone(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs pr-8"
                />
                <Search className="size-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2" />
              </div>
              {matchedMember && (
                <span className="inline-flex rounded-full bg-[#EAF5EE] px-2.5 py-0.5 text-[10px] font-bold text-[#1F7A47]">
                  {matchedMember.name.split(" ").slice(-2).join(" ")} ·{" "}
                  {matchedMember.tier === "Gold Member" ? "Gold" : matchedMember.tier}
                </span>
              )}
            </div>

            <div className="space-y-2 py-3 text-xs">
              <div className="flex justify-between">
                <span className="text-slate-500">Ghế VIP</span>
                <span className="font-bold text-[#141620]">
                  {selectedSeats.join(", ") || "Chưa chọn"}
                </span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">
                  {selectedSeats.length} vé × {formatVnd(activeShowtime.basePrice)}
                </span>
                <span className="font-semibold text-[#141620]">
                  {formatVnd(ticketTotal)}
                </span>
              </div>
              {Object.entries(comboQty)
                .filter(([, q]) => q > 0)
                .map(([id, qty]) => {
                  const c = combos.find((item) => item.id === id)
                  if (!c) return null
                  return (
                    <div key={id} className="flex justify-between">
                      <span className="text-slate-500">
                        {qty} × {c.name}
                      </span>
                      <span className="font-semibold text-[#141620]">
                        {formatVnd(c.price * qty)}
                      </span>
                    </div>
                  )
                })}
            </div>

            <div className="space-y-1.5">
              <span className="text-[11px] font-medium text-slate-500">
                Mã voucher (tùy chọn)
              </span>
              <div className="flex gap-2">
                <Input
                  value={voucherCode}
                  onChange={(e) => setVoucherCode(e.target.value)}
                  placeholder="Nhập mã"
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
                <Button
                  type="button"
                  variant="secondary"
                  onClick={() =>
                    voucherCode.trim()
                      ? toast.success(`Kiểm tra mã ${voucherCode.toUpperCase()}`)
                      : toast.info("Nhập mã CGV-GOLD-50K để thử giảm 50.000 đ")
                  }
                  className="h-9 rounded-lg bg-[#F2F4F8] hover:bg-[#e4e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
                >
                  Áp dụng
                </Button>
              </div>
            </div>

            <div className="space-y-1.5">
              <span className="text-[11px] font-medium text-slate-500">
                Phương thức thu
              </span>
              <Select value={paymentMethod} onValueChange={setPaymentMethod}>
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="Tiền mặt tại quầy">Tiền mặt tại quầy</SelectItem>
                  <SelectItem value="QR / Ví điện tử">QR / Ví điện tử</SelectItem>
                  <SelectItem value="Thẻ POS">Thẻ POS</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="border-t border-black/[0.05] pt-3.5 flex items-baseline justify-between">
              <span className="text-xs font-semibold text-slate-500">Tổng phải thu</span>
              <span className="text-2xl font-extrabold tracking-tight text-[#141620] tabular-nums">
                {formatVnd(grandTotal)}
              </span>
            </div>

            <div className="grid grid-cols-2 gap-2.5">
              <div className="space-y-1">
                <span className="text-[10px] font-medium text-slate-500">
                  Khách đưa
                </span>
                <Input
                  type="number"
                  value={cashReceived}
                  onChange={(e) => setCashReceived(Number(e.target.value) || 0)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs font-semibold"
                />
              </div>
              <div className="space-y-1">
                <span className="text-[10px] font-medium text-slate-500">
                  Tiền thối lại
                </span>
                <div className="h-9 rounded-lg bg-[#F3F5F9] px-3 flex items-center text-xs font-bold text-[#141620]">
                  {formatVnd(changeAmount)}
                </div>
              </div>
            </div>

            <Button
              type="button"
              onClick={handleCheckout}
              className="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
            >
              Thu tiền &amp; in vé
              <ArrowRight className="size-3.5 ml-1.5" />
            </Button>

            <Button
              type="button"
              variant="secondary"
              onClick={() => toast.success("Đang in phiếu F&B tại quầy...")}
              className="w-full h-11 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer"
            >
              In phiếu F&amp;B
            </Button>
          </aside>
        </div>
      </div>
    </WorkspaceSidebarShell>
  )
}
