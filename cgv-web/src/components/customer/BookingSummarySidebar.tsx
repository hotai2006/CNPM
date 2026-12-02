import React from "react"
import { Check } from "lucide-react"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { Checkbox } from "@/components/ui/checkbox"
import { Input } from "@/components/ui/input"
import { useCgvStore } from "@/context/CgvStoreContext"
import { formatVnd } from "@/lib/utils"

export function BookingSummarySidebar({
  ctaLabel,
  onCtaClick,
  footerNote,
}: {
  ctaLabel: React.ReactNode
  onCtaClick: () => void
  footerNote?: string
}) {
  const {
    movies,
    showtimes,
    combos,
    vouchers,
    currentMember,
    bookingDraft,
    setBookingDraft,
  } = useCgvStore()

  const showtime =
    showtimes.find((s) => s.id === bookingDraft.showtimeId) ?? showtimes[0]
  const movie = movies.find((m) => m.id === showtime.movieId) ?? movies[0]

  const seatCount = bookingDraft.selectedSeats.length
  const ticketSubtotal = seatCount * showtime.basePrice

  const comboEntries = Object.entries(bookingDraft.comboQuantities).filter(
    ([, qty]) => qty > 0
  )
  const comboSubtotal = comboEntries.reduce((sum, [id, qty]) => {
    const combo = combos.find((c) => c.id === id)
    return sum + (combo ? combo.price * qty : 0)
  }, 0)

  const appliedVoucher = vouchers.find(
    (v) =>
      v.code.toUpperCase() === bookingDraft.voucherCode.trim().toUpperCase() &&
      v.active &&
      ticketSubtotal >= v.minOrder
  )

  let discount = 0
  if (appliedVoucher) {
    discount +=
      appliedVoucher.discountType === "fixed"
        ? appliedVoucher.discountValue
        : Math.round((ticketSubtotal * appliedVoucher.discountValue) / 100)
  }
  if (bookingDraft.redeemPoints && currentMember.points >= 500) {
    discount += 50000
  }
  discount = Math.min(discount, ticketSubtotal)

  const totalPayable = Math.max(0, ticketSubtotal + comboSubtotal - discount)

  const seatTierLabel = bookingDraft.selectedSeats.some(
    (s) => s.startsWith("C") || s.startsWith("D")
  )
    ? "Ghế VIP"
    : bookingDraft.selectedSeats.some((s) => s.startsWith("E"))
    ? "Ghế Sweetbox"
    : "Ghế Thường"

  const handleApplyVoucher = () => {
    const found = vouchers.find(
      (v) => v.code.toUpperCase() === bookingDraft.voucherCode.trim().toUpperCase()
    )
    if (!found) {
      toast.error("Mã ưu đãi không hợp lệ hoặc đã hết hạn.")
      return
    }
    if (ticketSubtotal < found.minOrder) {
      toast.warning(`Mã ${found.code} áp dụng cho đơn vé từ ${formatVnd(found.minOrder)}.`)
      return
    }
    toast.success(`Đã áp dụng mã ${found.code} (-${found.discountDisplay})`)
  }

  return (
    <div className="space-y-2.5">
      <aside className="rounded-[18px] bg-[#141620] p-5 space-y-4">
        <div className="flex items-start gap-3.5 pb-4">
          <img
            src={movie.posterUrl}
            alt={movie.title}
            className="w-16 h-22 rounded-xl object-cover shrink-0"
          />
          <div className="space-y-1.5 min-w-0">
            <h3 className="text-base font-bold text-white leading-tight">
              {movie.title}
            </h3>
            <p className="text-[11px] text-slate-400">
              {movie.ageRating} · {movie.durationMinutes} phút
            </p>
            <span className="inline-flex rounded-full bg-[#1B1D27] px-2.5 py-0.5 text-[10px] font-bold text-white">
              {showtime.format === "IMAX" ? "IMAX 2D" : showtime.format}
            </span>
          </div>
        </div>

        <div className="space-y-1 pb-3">
          <p className="text-xs font-bold text-white">{showtime.cinemaName}</p>
          <p className="text-xs text-slate-400">
            {showtime.roomName} · {showtime.startTime} · {showtime.date}
          </p>
        </div>

        <div className="space-y-2 pb-3 text-xs">
          <div className="flex items-center justify-between">
            <span className="text-slate-400">{seatTierLabel}</span>
            <span className="font-bold text-white">
              {bookingDraft.selectedSeats.length
                ? bookingDraft.selectedSeats.join(", ")
                : "Chưa chọn ghế"}
            </span>
          </div>
          {comboEntries.length > 0 &&
            comboEntries.map(([id, qty]) => {
              const combo = combos.find((c) => c.id === id)
              if (!combo) return null
              return (
                <div key={id} className="flex items-center justify-between">
                  <span className="text-slate-400">{combo.name}</span>
                  <span className="font-semibold text-white">{qty} phần</span>
                </div>
              )
            })}
        </div>

        <div className="space-y-2 pb-3">
          <p className="text-xs font-medium text-slate-400">Mã ưu đãi</p>
          <div className="flex gap-2">
            <Input
              value={bookingDraft.voucherCode}
              onChange={(e) =>
                setBookingDraft((prev) => ({ ...prev, voucherCode: e.target.value }))
              }
              placeholder="Nhập mã ưu đãi..."
              className="h-9 bg-[#1B1D27] text-white rounded-lg text-xs font-semibold uppercase"
            />
            <Button
              type="button"
              variant="secondary"
              onClick={handleApplyVoucher}
              className="h-9 px-3.5 rounded-lg bg-[#242733] hover:bg-[#2f3344] text-white text-xs font-semibold cursor-pointer"
            >
              Áp dụng
            </Button>
          </div>
          {appliedVoucher && (
            <p className="inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-400">
              <Check className="size-3.5" />
              Đã giảm {appliedVoucher.discountDisplay} cho hội viên Gold
            </p>
          )}
          <label className="flex items-center gap-2 text-[11px] text-slate-400 cursor-pointer pt-0.5">
            <Checkbox
              checked={bookingDraft.redeemPoints}
              onCheckedChange={(v) =>
                setBookingDraft((prev) => ({ ...prev, redeemPoints: Boolean(v) }))
              }
              className="border-white/25 data-[state=checked]:bg-[#D92D43] data-[state=checked]:border-[#D92D43]"
            />
            Đổi 500 điểm để giảm thêm 50.000 đ
          </label>
        </div>

        <div className="space-y-2 text-xs pb-3">
          <div className="flex justify-between text-slate-300">
            <span>
              {seatCount} vé × {formatVnd(showtime.basePrice)}
            </span>
            <span className="font-semibold text-white">{formatVnd(ticketSubtotal)}</span>
          </div>
          <div className="flex justify-between text-slate-300">
            <span>Combo bắp nước</span>
            <span className="font-semibold text-white">{formatVnd(comboSubtotal)}</span>
          </div>
          <div className="flex justify-between text-emerald-400">
            <span>Ưu đãi</span>
            <span className="font-semibold">
              {discount > 0 ? `-${formatVnd(discount)}` : "0 đ"}
            </span>
          </div>
        </div>

        <div className="space-y-3">
          <p className="text-xs font-medium text-slate-400">Tổng thanh toán</p>
          <p className="text-3xl font-extrabold tracking-tight text-white tabular-nums">
            {formatVnd(totalPayable)}
          </p>
          <Button
            type="button"
            onClick={onCtaClick}
            className="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
          >
            {ctaLabel}
          </Button>
        </div>
      </aside>
      {footerNote && (
        <p className="text-[11px] text-slate-500 text-center">{footerNote}</p>
      )}
    </div>
  )
}
