import { useNavigate, useParams } from "react-router-dom"
import { ArrowLeft, ArrowRight, Minus, Plus } from "lucide-react"
import { toast } from "sonner"
import { CustomerLayout } from "@/components/layout/CustomerLayout"
import { BookingStepsHeader } from "@/components/customer/BookingStepsHeader"
import { BookingSummarySidebar } from "@/components/customer/BookingSummarySidebar"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn, formatVnd } from "@/lib/utils"

const ROWS = ["A", "B", "C", "D", "E"]
const COLS = [1, 2, 3, 4, 5, 6, 7, 8]
const SOLD_PRESET = ["B3", "B4", "C5", "C6", "D2"]

export function SeatSelectionPage() {
  const { showtimeId } = useParams()
  const navigate = useNavigate()
  const { showtimes, combos, bookingDraft, setBookingDraft } = useCgvStore()

  const activeId = showtimeId ?? bookingDraft.showtimeId
  const showtime = showtimes.find((s) => s.id === activeId) ?? showtimes[0]

  const toggleSeat = (code: string) => {
    const isSold = SOLD_PRESET.includes(code)
    if (isSold) return
    setBookingDraft((prev) => {
      const exists = prev.selectedSeats.includes(code)
      if (exists) {
        return {
          ...prev,
          showtimeId: showtime.id,
          selectedSeats: prev.selectedSeats.filter((s) => s !== code),
        }
      }
      if (prev.selectedSeats.length >= 6) {
        toast.warning("Mỗi lần đặt tối đa 6 ghế.")
        return prev
      }
      return {
        ...prev,
        showtimeId: showtime.id,
        selectedSeats: [...prev.selectedSeats, code],
      }
    })
  }

  const updateComboQty = (comboId: string, delta: number) => {
    setBookingDraft((prev) => {
      const current = prev.comboQuantities[comboId] ?? 0
      const next = Math.max(0, Math.min(10, current + delta))
      return {
        ...prev,
        comboQuantities: {
          ...prev.comboQuantities,
          [comboId]: next,
        },
      }
    })
  }

  const handleProceed = () => {
    if (bookingDraft.selectedSeats.length === 0) {
      toast.error("Vui lòng chọn ít nhất 1 ghế trước khi thanh toán.")
      return
    }
    navigate(`/booking/${showtime.id}/payment`)
  }

  return (
    <CustomerLayout>
      <div className="space-y-6">
        <BookingStepsHeader
          title="Chọn chỗ ngồi yêu thích"
          initialSeconds={9 * 60 + 45}
          currentStep={2}
        />

        <div className="grid grid-cols-1 lg:grid-cols-[1.6fr_0.9fr] gap-6 items-start">
          <div className="space-y-5">
            {/* Seat Map Panel */}
            <div className="rounded-[18px] bg-[#141620] p-5 sm:p-6 space-y-6">
              <div className="flex items-center justify-between text-xs">
                <span className="font-bold text-white">
                  {showtime.roomName} · {showtime.format}
                </span>
                <span className="text-slate-400">
                  {showtime.startTime} · {showtime.date}
                </span>
              </div>

              {/* Screen */}
              <div className="space-y-1.5 text-center px-6">
                <div className="h-[3px] w-full rounded-full bg-gradient-to-r from-transparent via-slate-400/60 to-transparent" />
                <p className="text-[10px] font-semibold tracking-[0.25em] text-slate-500 uppercase">
                  MÀN HÌNH
                </p>
              </div>

              {/* 5 x 8 Seat Matrix */}
              <div className="space-y-2.5 overflow-x-auto pb-1">
                {ROWS.map((row) => {
                  const isVip = row === "C" || row === "D"
                  const isSweetbox = row === "E"
                  return (
                    <div
                      key={row}
                      className="flex items-center justify-center gap-2 sm:gap-2.5 min-w-[440px]"
                    >
                      <span className="w-5 text-[11px] font-bold text-slate-500 text-center">
                        {row}
                      </span>
                      <div className="grid grid-cols-8 gap-2 sm:gap-2.5 flex-1 max-w-[520px]">
                        {COLS.map((col) => {
                          const code = `${row}${col}`
                          const isSold = SOLD_PRESET.includes(code)
                          const isSelected = bookingDraft.selectedSeats.includes(code)

                          return (
                            <button
                              key={code}
                              type="button"
                              disabled={isSold}
                              onClick={() => toggleSeat(code)}
                              className={cn(
                                "h-8 sm:h-9 rounded-lg text-[11px] font-semibold transition-all flex items-center justify-center",
                                isSold
                                  ? "bg-[#181A24] text-slate-600 cursor-not-allowed"
                                  : isSelected
                                  ? "bg-[#D92D43] text-white shadow-md shadow-[#D92D43]/30 cursor-pointer"
                                  : isVip
                                  ? "bg-[#2C2419] text-[#E8C57B] hover:bg-[#3A2F20] cursor-pointer"
                                  : isSweetbox
                                  ? "bg-[#311B27] text-[#F1A3B8] hover:bg-[#412333] cursor-pointer"
                                  : "bg-[#202330] text-slate-300 hover:bg-[#2A2E3F] cursor-pointer"
                              )}
                            >
                              {isSold ? "×" : code}
                            </button>
                          )
                        })}
                      </div>
                    </div>
                  )
                })}
              </div>

              {/* Legend */}
              <div className="pt-2 flex flex-wrap items-center justify-center gap-5 text-[11px] text-slate-400">
                <span className="inline-flex items-center gap-1.5">
                  <span className="size-3 rounded bg-[#202330]" />
                  Thường
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <span className="size-3 rounded bg-[#2C2419]" />
                  VIP
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <span className="size-3 rounded bg-[#311B27]" />
                  Sweetbox
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <span className="size-3 rounded bg-[#D92D43]" />
                  Đang chọn
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <span className="size-3 rounded bg-[#181A24] inline-flex items-center justify-center text-[9px] text-slate-500">
                    ×
                  </span>
                  Đã bán
                </span>
              </div>
            </div>

            {/* Combo Card */}
            <div className="rounded-[18px] bg-[#141620] p-5 sm:p-6 space-y-4">
              <div>
                <h2 className="text-lg font-bold text-white">Bắp thơm, phim hay.</h2>
                <p className="text-xs text-slate-400 mt-0.5">
                  Thêm combo để nhận tại quầy trước giờ chiếu.
                </p>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-5 sm:divide-x sm:divide-white/[0.06] pt-1">
                {combos.slice(0, 2).map((combo, idx) => {
                  const qty = bookingDraft.comboQuantities[combo.id] ?? 0
                  const displayTitle =
                    combo.id === "cb02" ? "CGV Couple Combo" : combo.name
                  return (
                    <div
                      key={combo.id}
                      className={cn(
                        "flex flex-col justify-between gap-4",
                        idx > 0 ? "sm:pl-5" : ""
                      )}
                    >
                      <div>
                        <h3 className="text-sm font-bold text-white">{displayTitle}</h3>
                        <p className="text-[11px] text-slate-400 mt-0.5">
                          {combo.description}
                        </p>
                      </div>
                      <div className="flex items-center justify-between">
                        <span className="text-sm font-bold text-white">
                          {formatVnd(combo.price)}
                        </span>
                        <div className="inline-flex items-center gap-2 rounded-lg bg-[#1B1D27] px-2 py-1">
                          <button
                            type="button"
                            onClick={() => updateComboQty(combo.id, -1)}
                            className="size-5 rounded flex items-center justify-center text-slate-300 hover:text-white cursor-pointer"
                            aria-label="Giảm"
                          >
                            <Minus className="size-3" />
                          </button>
                          <span className="w-4 text-center text-xs font-bold text-white">
                            {qty}
                          </span>
                          <button
                            type="button"
                            onClick={() => updateComboQty(combo.id, 1)}
                            className="size-5 rounded flex items-center justify-center text-slate-300 hover:text-white cursor-pointer"
                            aria-label="Tăng"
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

            <button
              type="button"
              onClick={() => navigate(`/movie/${showtime.movieId}`)}
              className="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-white cursor-pointer"
            >
              <ArrowLeft className="size-3.5" />
              Đổi suất chiếu
            </button>
          </div>

          <BookingSummarySidebar
            ctaLabel={
              <>
                Tiếp tục thanh toán
                <ArrowRight className="size-3.5 ml-1.5" />
              </>
            }
            onCtaClick={handleProceed}
          />
        </div>
      </div>
    </CustomerLayout>
  )
}
