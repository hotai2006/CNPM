import { useState } from "react"
import { Check, Search } from "lucide-react"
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
import { formatVnd } from "@/lib/utils"

export function RefundPage() {
  const { tickets, refundTicket } = useCgvStore()
  const [query, setQuery] = useState("VE-88412")
  const [selectedTicketCode, setSelectedTicketCode] = useState("VE-88412")
  const [reason, setReason] = useState("Khách đổi lịch / sai suất")
  const [refundMethod, setRefundMethod] = useState("Tiền mặt tại quầy")

  const ticket =
    tickets.find(
      (t) =>
        t.ticketCode.toUpperCase() === selectedTicketCode.toUpperCase() ||
        t.orderCode.toUpperCase() === selectedTicketCode.toUpperCase()
    ) ?? tickets[0]

  const isAlreadyRefunded = ticket.status === "Đã hoàn vé"
  const isUsed = ticket.status === "Đã sử dụng"
  const eligible = !isAlreadyRefunded && !isUsed

  const handleLookup = () => {
    const found = tickets.find(
      (t) =>
        t.ticketCode.toUpperCase() === query.trim().toUpperCase() ||
        t.orderCode.toUpperCase() === query.trim().toUpperCase()
    )
    if (!found) {
      toast.error("Không tìm thấy mã đơn hoặc mã vé phù hợp.")
      return
    }
    setSelectedTicketCode(found.ticketCode)
    toast.success(`Đã tải thông tin vé ${found.ticketCode}`)
  }

  const handleConfirmRefund = () => {
    if (!eligible) {
      toast.error("Vé này không đủ điều kiện hoàn trả.")
      return
    }
    if (refundTicket(ticket.ticketCode)) {
      toast.success(
        `Đã hoàn ${formatVnd(ticket.ticketSubtotal)} và trả ghế ${ticket.seats.join(", ")} về sơ đồ!`
      )
    }
  }

  return (
    <WorkspaceSidebarShell
      mode="ops"
      staffName="Trần Hùng"
      staffSub="Ca tối · 14:00 – 22:00"
    >
      <div className="space-y-5">
        <div>
          <h1 className="text-2xl font-bold tracking-tight text-[#141620]">
            Hoàn vé có kiểm soát
          </h1>
          <p className="text-xs text-slate-500 mt-0.5">
            Kiểm tra điều kiện, xác nhận số tiền và giải phóng ghế.
          </p>
        </div>

        {/* Lookup Bar */}
        <div className="flex flex-col sm:flex-row gap-3">
          <div className="relative flex-1">
            <Input
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder="Nhập mã đơn hoặc mã vé cần hoàn..."
              className="h-10 bg-white rounded-xl text-xs pr-9"
            />
            <Search className="size-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
          </div>
          <Button
            type="button"
            onClick={handleLookup}
            className="h-10 px-6 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
          >
            Tra cứu vé
          </Button>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-[1.5fr_0.95fr] gap-5 items-start">
          {/* Left Ticket & Checklist */}
          <div className="space-y-4">
            <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
              <span
                className={`inline-flex items-center gap-1 rounded-full px-3 py-1 text-[11px] font-bold ${
                  eligible
                    ? "bg-[#EAF5EE] text-[#1F7A47]"
                    : "bg-[#FFF1F3] text-[#C6283B]"
                }`}
              >
                {eligible ? "✓ Đủ điều kiện hoàn" : "✕ Không đủ điều kiện hoàn"}
              </span>

              <div className="space-y-1">
                <h2 className="text-xl font-extrabold text-[#141620]">
                  {ticket.movieTitle}
                </h2>
                <p className="text-xs font-medium text-slate-500">
                  {ticket.orderCode} · {ticket.ticketCode}
                </p>
                <p className="text-xs font-medium text-slate-700 pt-1">
                  {ticket.cinemaName} · P03 · IMAX
                </p>
                <p className="text-xs text-slate-500">
                  {ticket.time}, ngày {ticket.dateShort} / Ghế {ticket.seats.join(", ")}
                </p>
              </div>

              <div className="pt-3 flex items-center justify-between text-xs">
                <div>
                  <p className="text-slate-500">Trạng thái soát vé</p>
                  <p className="text-[11px] text-slate-400 mt-1">
                    Trước giờ chiếu từ 2 giờ · Phí hoàn 0 đ
                  </p>
                </div>
                <span
                  className={`font-bold ${
                    eligible ? "text-[#1F7A47]" : "text-[#C6283B]"
                  }`}
                >
                  {ticket.status === "Sắp chiếu" ? "Chưa sử dụng" : ticket.status}
                </span>
              </div>
            </div>

            <div className="rounded-2xl bg-[#FAF7F2] p-5 space-y-3">
              <h3 className="text-sm font-bold text-[#141620]">
                Trước khi xác nhận
              </h3>
              <div className="space-y-2 text-xs text-slate-600">
                <p className="flex items-center gap-2">
                  <Check className="size-3.5 text-[#1F7A47]" />
                  Ghế {ticket.seats.join(", ")} sẽ được mở bán lại.
                </p>
                <p className="flex items-center gap-2">
                  <Check className="size-3.5 text-[#1F7A47]" />
                  Mã QR {ticket.ticketCode} sẽ bị vô hiệu hóa.
                </p>
                <p className="flex items-center gap-2">
                  <Check className="size-3.5 text-[#1F7A47]" />
                  Khách nhận phiếu hoàn sau khi xử lý thành công.
                </p>
              </div>
              <p className="pt-2 text-[11px] text-slate-400">
                Chỉ xác nhận sau khi đã đối chiếu thông tin với khách.
              </p>
            </div>
          </div>

          {/* Right Refund Breakdown */}
          <aside className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 className="text-base font-bold text-[#141620]">
              Chi tiết hoàn tiền
            </h2>

            <div className="space-y-1.5">
              <span className="text-[11px] font-medium text-slate-500">
                Lý do hoàn vé
              </span>
              <Select value={reason} onValueChange={setReason}>
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="Khách đổi lịch / sai suất">
                    Khách đổi lịch / sai suất
                  </SelectItem>
                  <SelectItem value="Lỗi thanh toán trùng đơn">
                    Lỗi thanh toán trùng đơn
                  </SelectItem>
                  <SelectItem value="Sự cố phòng chiếu">Sự cố phòng chiếu</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="space-y-1.5">
              <span className="text-[11px] font-medium text-slate-500">
                Hình thức hoàn
              </span>
              <Select value={refundMethod} onValueChange={setRefundMethod}>
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="Tiền mặt tại quầy">
                    Tiền mặt tại quầy
                  </SelectItem>
                  <SelectItem value="Hoàn về ví MoMo / ZaloPay">
                    Hoàn về ví MoMo / ZaloPay
                  </SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="space-y-2 py-3 text-xs">
              <div className="flex justify-between">
                <span className="text-slate-500">Tiền vé gốc</span>
                <span className="font-bold text-[#141620]">
                  {formatVnd(ticket.ticketSubtotal)}
                </span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Phí hoàn vé</span>
                <span className="font-bold text-[#141620]">0 đ</span>
              </div>
            </div>

            <div className="space-y-1">
              <p className="text-xs font-medium text-slate-500">
                Số tiền hoàn trả
              </p>
              <p className="text-3xl font-extrabold text-[#1F7A47] tabular-nums">
                {formatVnd(ticket.ticketSubtotal)}
              </p>
              <p className="text-[11px] text-slate-400 leading-relaxed pt-1">
                Xác nhận sẽ hoàn tiền và trả ghế về sơ đồ còn trống.
              </p>
            </div>

            <Button
              type="button"
              disabled={!eligible}
              onClick={handleConfirmRefund}
              className="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
            >
              Xác nhận hoàn vé
            </Button>

            <Button
              type="button"
              variant="secondary"
              onClick={() => toast.success(`Đang in phiếu hoàn vé ${ticket.ticketCode}...`)}
              className="w-full h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer"
            >
              In phiếu hoàn
            </Button>
          </aside>
        </div>
      </div>
    </WorkspaceSidebarShell>
  )
}
