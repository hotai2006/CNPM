import { useState } from "react"
import { useNavigate, useParams } from "react-router-dom"
import { ArrowLeft, Clock, RefreshCw } from "lucide-react"
import { toast } from "sonner"
import { CustomerLayout } from "@/components/layout/CustomerLayout"
import { BookingStepsHeader } from "@/components/customer/BookingStepsHeader"
import { BookingSummarySidebar } from "@/components/customer/BookingSummarySidebar"
import { TicketQrCode } from "@/components/shared/CgvBrandLogo"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn, formatVnd } from "@/lib/utils"

const PAYMENT_METHODS = [
  "MoMo / ZaloPay",
  "VNPAY-QR",
  "ATM / Visa / Mastercard",
] as const

export function PaymentPage() {
  const { showtimeId } = useParams()
  const navigate = useNavigate()
  const {
    showtimes,
    combos,
    vouchers,
    currentMember,
    bookingDraft,
    setBookingDraft,
    completeCustomerBooking,
    setActiveModal,
  } = useCgvStore()
  const [cardNumber, setCardNumber] = useState("4214 •••• •••• 8819")
  const [cardHolder, setCardHolder] = useState("NGUYEN MINH ANH")

  const showtime =
    showtimes.find((s) => s.id === (showtimeId ?? bookingDraft.showtimeId)) ?? showtimes[0]

  const ticketSubtotal = bookingDraft.selectedSeats.length * showtime.basePrice
  const comboSubtotal = Object.entries(bookingDraft.comboQuantities).reduce(
    (sum, [id, qty]) => {
      const c = combos.find((item) => item.id === id)
      return sum + (c ? c.price * qty : 0)
    },
    0
  )
  const voucher = vouchers.find(
    (v) =>
      v.code.toUpperCase() === bookingDraft.voucherCode.trim().toUpperCase() &&
      v.active &&
      ticketSubtotal >= v.minOrder
  )
  let discount = voucher
    ? voucher.discountType === "fixed"
      ? voucher.discountValue
      : Math.round((ticketSubtotal * voucher.discountValue) / 100)
    : 0
  if (bookingDraft.redeemPoints && currentMember.points >= 500) discount += 50000
  const totalPayable = Math.max(0, ticketSubtotal + comboSubtotal - discount)

  const handleConfirmPayment = () => {
    completeCustomerBooking()
    toast.success("Thanh toán thành công! Đã xuất vé QR.")
    setActiveModal("payment-success")
  }

  return (
    <CustomerLayout>
      <div className="space-y-6">
        <BookingStepsHeader
          title="Thanh toán an toàn"
          initialSeconds={8 * 60 + 12}
          currentStep={3}
        />

        <div className="grid grid-cols-1 lg:grid-cols-[1.6fr_0.9fr] gap-6 items-start">
          <div className="space-y-4">
            <div className="rounded-[18px] bg-[#141620] p-5 sm:p-6 space-y-5">
              <h2 className="text-base font-bold text-white">Chọn cách thanh toán</h2>

              {/* Method Pills */}
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                {PAYMENT_METHODS.map((method) => {
                  const selected = bookingDraft.paymentMethod === method
                  return (
                    <button
                      key={method}
                      type="button"
                      onClick={() =>
                        setBookingDraft((prev) => ({ ...prev, paymentMethod: method }))
                      }
                      className={cn(
                        "h-10 rounded-full px-4 text-xs font-semibold flex items-center gap-2 transition-colors cursor-pointer",
                        selected
                          ? "bg-[#D92D43] text-white"
                          : "bg-[#1B1D27] text-slate-300"
                      )}
                    >
                      <span
                        className={cn(
                          "size-2.5 rounded-full shrink-0",
                          selected
                            ? "bg-white"
                            : "bg-transparent"
                        )}
                      />
                      <span className="truncate">{method}</span>
                    </button>
                  )
                })}
              </div>

              {/* QR Code or Card Area */}
              {bookingDraft.paymentMethod === "ATM / Visa / Mastercard" ? (
                <div className="border-t border-white/[0.06] pt-5 space-y-4">
                  <h3 className="text-sm font-bold text-white">
                    Thông tin thẻ thanh toán
                  </h3>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div className="space-y-1.5">
                      <Label className="text-xs text-slate-400">Số thẻ</Label>
                      <Input
                        value={cardNumber}
                        onChange={(e) => setCardNumber(e.target.value)}
                        className="h-10 bg-[#1B1D27] text-white text-xs"
                      />
                    </div>
                    <div className="space-y-1.5">
                      <Label className="text-xs text-slate-400">Tên chủ thẻ</Label>
                      <Input
                        value={cardHolder}
                        onChange={(e) => setCardHolder(e.target.value)}
                        className="h-10 bg-[#1B1D27] text-white text-xs"
                      />
                    </div>
                  </div>
                </div>
              ) : (
                <div className="border-t border-white/[0.06] pt-5 flex flex-col sm:flex-row items-center gap-6">
                  <div className="flex flex-col items-center gap-2 shrink-0">
                    <div className="rounded-xl bg-white p-2.5">
                      <TicketQrCode
                        value={`CGV-PAY|DH20261130-01|${totalPayable}|${bookingDraft.paymentMethod}`}
                        size={128}
                      />
                    </div>
                    <p className="text-sm font-extrabold text-white tabular-nums">
                      {formatVnd(totalPayable)}
                    </p>
                    <p className="text-[10px] text-slate-500">
                      Mã minh họa · Không dùng thanh toán
                    </p>
                  </div>

                  <div className="space-y-3.5 flex-1">
                    <h3 className="text-base font-bold text-white">
                      Quét mã để hoàn tất
                    </h3>
                    <div className="space-y-2.5 text-xs text-slate-300">
                      <div className="flex items-center gap-2.5">
                        <span className="size-5 rounded-full bg-[#242733] flex items-center justify-center text-[11px] font-bold text-white shrink-0">
                          1
                        </span>
                        <span>
                          Mở ứng dụng {bookingDraft.paymentMethod === "VNPAY-QR" ? "ngân hàng VNPAY" : "MoMo hoặc ngân hàng"}.
                        </span>
                      </div>
                      <div className="flex items-center gap-2.5">
                        <span className="size-5 rounded-full bg-[#242733] flex items-center justify-center text-[11px] font-bold text-white shrink-0">
                          2
                        </span>
                        <span>
                          Quét QR và kiểm tra số tiền {formatVnd(totalPayable)}.
                        </span>
                      </div>
                      <div className="flex items-center gap-2.5">
                        <span className="size-5 rounded-full bg-[#242733] flex items-center justify-center text-[11px] font-bold text-white shrink-0">
                          3
                        </span>
                        <span>Xác nhận trên điện thoại để nhận vé.</span>
                      </div>
                    </div>
                  </div>
                </div>
              )}

              {/* Waiting Banner */}
              <div className="border-t border-white/[0.06] pt-4 space-y-1.5">
                <p className="inline-flex items-center gap-2 text-xs font-bold text-white">
                  <Clock className="size-3.5 text-[#E6B85C]" />
                  Đang chờ xác nhận giao dịch
                </p>
                <p className="text-[11px] text-slate-400 leading-relaxed">
                  Vé sẽ được xuất tự động sau khi cổng thanh toán xác nhận. Nếu đã bị trừ tiền, vui lòng không thanh toán lại.
                </p>
                <div className="pt-1 flex flex-wrap gap-2">
                  <button
                    type="button"
                    onClick={() => setActiveModal("payment-pending")}
                    className="text-[11px] text-[#E6B85C] hover:underline cursor-pointer"
                  >
                    Xem trạng thái xử lý
                  </button>
                  <span className="text-slate-600">·</span>
                  <button
                    type="button"
                    onClick={() => setActiveModal("payment-error")}
                    className="text-[11px] text-[#E6495E] hover:underline cursor-pointer"
                  >
                    Mô phỏng lỗi ERR-PAY-03
                  </button>
                </div>
              </div>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3 pt-1">
              <p className="text-[11px] text-slate-500">
                Mã đơn DH20261130-01 · GD-20261130-9012
              </p>
              <div className="flex items-center gap-2.5">
                <Button
                  type="button"
                  variant="secondary"
                  onClick={() => navigate(`/booking/${showtime.id}/seats`)}
                  className="h-9 px-4 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-xs text-slate-200 cursor-pointer"
                >
                  <ArrowLeft className="size-3.5 mr-1.5" />
                  Quay lại chọn ghế
                </Button>
                <Button
                  type="button"
                  variant="secondary"
                  onClick={() => setActiveModal("cancel-confirm")}
                  className="h-9 px-4 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-xs text-slate-200 cursor-pointer"
                >
                  Hủy giữ ghế
                </Button>
              </div>
            </div>
          </div>

          <BookingSummarySidebar
            ctaLabel={
              <>
                Kiểm tra giao dịch
                <RefreshCw className="size-3.5 ml-1.5" />
              </>
            }
            onCtaClick={handleConfirmPayment}
            footerNote="Thanh toán thành công được cộng +30 điểm hội viên."
          />
        </div>
      </div>
    </CustomerLayout>
  )
}
