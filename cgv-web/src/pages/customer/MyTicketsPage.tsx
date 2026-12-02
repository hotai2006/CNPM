import { useMemo, useState } from "react"
import { ArrowRight, Download, Maximize2, Search } from "lucide-react"
import { toast } from "sonner"
import { CustomerLayout } from "@/components/layout/CustomerLayout"
import { TicketQrCode } from "@/components/shared/CgvBrandLogo"
import { Button } from "@/components/ui/button"
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Progress } from "@/components/ui/progress"
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn, formatVnd } from "@/lib/utils"

export function MyTicketsPage() {
  const {
    tickets,
    currentMember,
    pointActivities,
    redeemPointsForVoucher,
    updateMember,
    setActiveModal,
  } = useCgvStore()
  const [selectedTicketId, setSelectedTicketId] = useState(tickets[0]?.id ?? "")
  const [ticketQuery, setTicketQuery] = useState("")
  const [statusFilter, setStatusFilter] = useState("ALL")
  const [redeemPackage, setRedeemPackage] = useState("500")
  const [qrZoomOpen, setQrZoomOpen] = useState(false)
  const [profileOpen, setProfileOpen] = useState(false)
  const [editName, setEditName] = useState(currentMember.name)
  const [editEmail, setEditEmail] = useState(currentMember.email)

  const filteredTickets = useMemo(() => {
    const q = ticketQuery.trim().toLowerCase()
    return tickets.filter((t) => {
      const matchQuery =
        !q ||
        t.orderCode.toLowerCase().includes(q) ||
        t.ticketCode.toLowerCase().includes(q) ||
        t.movieTitle.toLowerCase().includes(q)
      const matchStatus = statusFilter === "ALL" || t.status === statusFilter
      return matchQuery && matchStatus
    })
  }, [tickets, ticketQuery, statusFilter])

  const activeTicket =
    filteredTickets.find((t) => t.id === selectedTicketId) ??
    filteredTickets[0] ??
    tickets[0]

  const vipPercent = Math.min(
    100,
    Math.round((currentMember.yearlySpend / currentMember.vipThreshold) * 100)
  )
  const remainingForVip = Math.max(
    0,
    currentMember.vipThreshold - currentMember.yearlySpend
  )

  const handleRedeem = () => {
    if (redeemPointsForVoucher(500)) {
      toast.success("Đổi 500 điểm lấy Voucher 50K thành công!")
    } else {
      toast.error("Điểm tích lũy chưa đủ 500 điểm.")
    }
  }

  return (
    <CustomerLayout>
      <div className="space-y-6">
        <div className="space-y-2">
          <span className="inline-flex rounded-full bg-[#1B1D27] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
            CGV MEMBERSHIP
          </span>
          <h1 className="text-2xl sm:text-[32px] font-bold tracking-tight text-white">
            Mọi trải nghiệm, trong tay bạn.
          </h1>
          <p className="text-xs text-slate-400">
            Chào {currentMember.name.split(" ").slice(-2).join(" ")}, suất chiếu tiếp theo đang chờ bạn.
          </p>
        </div>

        {/* Search & Status Filter Row matching Figma */}
        <div className="grid grid-cols-1 lg:grid-cols-[1.55fr_0.95fr] gap-5 items-start">
          {/* Digital Ticket Card + Search + 3 Actions */}
          <div className="space-y-3">
            <div className="grid grid-cols-1 sm:grid-cols-[1.35fr_0.9fr] gap-3">
              <div className="relative">
                <Input
                  value={ticketQuery}
                  onChange={(e) => setTicketQuery(e.target.value)}
                  placeholder="Tìm mã đơn / tên phim..."
                  className="h-10 bg-[#141620] text-white rounded-xl text-xs pr-9 placeholder:text-slate-500"
                />
                <Search className="size-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
              </div>
              <Select value={statusFilter} onValueChange={setStatusFilter}>
                <SelectTrigger className="h-10 bg-[#141620] text-white rounded-xl text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent className="bg-[#1B1D27] text-white">
                  <SelectItem value="ALL">Trạng thái: Sắp chiếu & Tất cả</SelectItem>
                  <SelectItem value="Sắp chiếu">Sắp chiếu</SelectItem>
                  <SelectItem value="Đã sử dụng">Đã sử dụng</SelectItem>
                  <SelectItem value="Đã hoàn vé">Đã hoàn vé</SelectItem>
                </SelectContent>
              </Select>
            </div>
            {activeTicket && (
              <div className="relative rounded-[20px] bg-[#FAF7F2] text-[#141620] p-6 sm:p-7 shadow-xl overflow-hidden flex flex-col sm:flex-row justify-between gap-6">
                <div className="space-y-4 flex-1">
                  <span
                    className={cn(
                      "inline-flex rounded-full px-3 py-1 text-[10px] font-bold uppercase tracking-wider",
                      activeTicket.status === "Sắp chiếu"
                        ? "bg-[#EAF5EE] text-[#1F7A47]"
                        : activeTicket.status === "Đã hoàn vé"
                        ? "bg-[#FFF1F3] text-[#C6283B]"
                        : "bg-slate-100 text-slate-600"
                    )}
                  >
                    {activeTicket.status.toUpperCase()}
                  </span>

                  <div>
                    <h2 className="text-2xl sm:text-[26px] font-extrabold tracking-tight text-[#141620]">
                      {activeTicket.movieTitle}
                    </h2>
                    <p className="text-xs font-semibold text-slate-700 mt-1">
                      {activeTicket.cinemaName}
                    </p>
                    <p className="text-xs text-slate-500">
                      {activeTicket.roomName} · {activeTicket.formatLabel} ·{" "}
                      {activeTicket.ageRating}
                    </p>
                  </div>

                  <div className="grid grid-cols-2 gap-4 pt-1">
                    <div>
                      <p className="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        {activeTicket.dateLabel}
                      </p>
                      <p className="text-xl font-extrabold text-[#141620] mt-0.5">
                        {activeTicket.time}
                      </p>
                    </div>
                    <div>
                      <p className="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        {activeTicket.seatTierLabel}
                      </p>
                      <p className="text-xl font-extrabold text-[#141620] mt-0.5">
                        {activeTicket.seats.join(", ")}
                      </p>
                    </div>
                  </div>

                  <div className="pt-3 space-y-1 text-xs">
                    <p className="font-medium text-slate-700">
                      {activeTicket.comboSummary}
                      {activeTicket.fbCode ? ` · Phiếu F&B ${activeTicket.fbCode}` : ""}
                    </p>
                    <p className="text-[11px] text-slate-400">
                      {activeTicket.orderCode} / Đã thanh toán{" "}
                      {formatVnd(activeTicket.totalPaid)}
                    </p>
                  </div>
                </div>

                {/* Perforated Divider & QR Code */}
                <div className="sm:pl-6 flex flex-col items-center justify-center shrink-0 text-center space-y-1.5">
                  <div className="rounded-lg bg-white p-2">
                    <TicketQrCode value={activeTicket.ticketCode} size={116} />
                  </div>
                  <p className="text-xs font-extrabold tracking-wider text-[#141620]">
                    {activeTicket.ticketCode}
                  </p>
                  <p className="text-[10px] text-slate-400">Vé minh họa</p>
                </div>
              </div>
            )}

            <div className="grid grid-cols-3 gap-3">
              <Button
                type="button"
                onClick={() => toast.success(`Đang tải vé PDF ${activeTicket?.ticketCode}...`)}
                className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer"
              >
                Tải vé PDF
                <Download className="size-3.5 ml-1.5" />
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => setQrZoomOpen(true)}
                className="h-10 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-white text-xs font-semibold cursor-pointer"
              >
                <Maximize2 className="size-3.5 mr-1.5" />
                Phóng to QR
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => setActiveModal("cancel-confirm")}
                className="h-10 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-white text-xs font-semibold cursor-pointer"
              >
                Yêu cầu hoàn vé
              </Button>
            </div>
          </div>

          {/* Gold Membership Card + VIP Progress */}
          <div className="space-y-4">
            <div className="cgv-gold-card rounded-[20px] p-6 text-[#18140B] shadow-xl flex flex-col justify-between min-h-[188px]">
              <div className="flex items-center justify-between">
                <span className="text-xl font-extrabold tracking-tight">CGV</span>
                <span className="text-[11px] font-bold tracking-[0.14em] uppercase opacity-80">
                  {currentMember.tier.toUpperCase()}
                </span>
              </div>

              <div className="my-3">
                <p className="text-lg font-bold tracking-tight">{currentMember.name}</p>
                <p className="text-[11px] font-semibold opacity-75">
                  {currentMember.cardCode}
                </p>
              </div>

              <div className="flex items-baseline justify-between">
                <span className="text-3xl font-extrabold tracking-tight tabular-nums">
                  {currentMember.points.toLocaleString("vi-VN")}
                </span>
                <span className="text-[10px] font-bold tracking-[0.12em] uppercase opacity-80">
                  ĐIỂM TÍCH LŨY
                </span>
              </div>
            </div>

            <div className="rounded-[18px] bg-[#141620] p-5 space-y-3">
              <h3 className="text-sm font-bold text-white">VIP đang ở rất gần</h3>
              <p className="text-[11px] text-slate-400">Chi tiêu năm 2026</p>
              <p className="text-sm font-bold text-white tabular-nums">
                {currentMember.yearlySpend.toLocaleString("vi-VN")} /{" "}
                {currentMember.vipThreshold.toLocaleString("vi-VN")} đ
              </p>
              <Progress
                value={vipPercent}
                className="h-2 bg-[#242733] [&>[data-slot=progress-indicator]]:bg-[#D4A853]"
              />
              <p className="text-[11px] text-slate-400">
                Còn {formatVnd(remainingForVip)} để lên hạng VIP.
              </p>
            </div>
          </div>
        </div>

        {/* Bottom Row: Booking History & Recent Point Activity */}
        <div className="grid grid-cols-1 lg:grid-cols-[1.55fr_0.95fr] gap-5 items-start">
          <div className="rounded-[18px] bg-[#141620] p-5 space-y-3.5">
            <h3 className="text-base font-bold text-white">Lịch sử đặt vé</h3>
            <div className="divide-y divide-white/[0.05]">
              {filteredTickets.map((ticket) => {
                const selected = ticket.id === activeTicket?.id
                return (
                  <button
                    key={ticket.id}
                    type="button"
                    onClick={() => setSelectedTicketId(ticket.id)}
                    className={cn(
                      "w-full text-left px-3 py-3 flex items-center justify-between gap-4 transition-colors cursor-pointer rounded-lg",
                      selected
                        ? "bg-white/[0.06]"
                        : "bg-transparent hover:bg-white/[0.03]"
                    )}
                  >
                    <div>
                      <p className="text-sm font-bold text-white">{ticket.movieTitle}</p>
                      <p className="text-[11px] text-slate-400 mt-0.5">
                        {ticket.orderCode}
                      </p>
                    </div>
                    <div className="flex items-center gap-4">
                      <span className="text-xs font-bold text-white tabular-nums">
                        {formatVnd(ticket.totalPaid)}
                      </span>
                      <span
                        className={cn(
                          "rounded-full px-3 py-1 text-[10px] font-bold min-w-[82px] text-center",
                          ticket.status === "Sắp chiếu"
                            ? "bg-[#1A3326] text-emerald-400"
                            : ticket.status === "Đã hoàn vé"
                            ? "bg-[#3A1A22] text-rose-400"
                            : "bg-[#242733] text-slate-300"
                        )}
                      >
                        {ticket.status}
                      </span>
                    </div>
                  </button>
                )
              })}
            </div>
          </div>

          <div className="rounded-[18px] bg-[#141620] p-5 space-y-4">
            <h3 className="text-base font-bold text-white">Hoạt động điểm gần đây</h3>
            <div className="space-y-3 text-xs">
              {pointActivities.slice(0, 4).map((act) => (
                <div
                  key={act.id}
                  className="flex items-start justify-between pb-2.5 last:pb-0"
                >
                  <div>
                    <p className="text-slate-300">
                      {act.date} · {act.title}
                    </p>
                    <p className="text-[10px] text-slate-500 mt-0.5">
                      Hết hạn: {act.delta < 0 ? "30/11/2026" : "31/12/2027"}
                    </p>
                  </div>
                  <span
                    className={cn(
                      "font-bold tabular-nums",
                      act.delta > 0 ? "text-emerald-400" : "text-slate-400"
                    )}
                  >
                    {act.delta > 0 ? `+${act.delta}` : act.delta} điểm
                  </span>
                </div>
              ))}
            </div>

            <Select value={redeemPackage} onValueChange={setRedeemPackage}>
              <SelectTrigger className="h-10 bg-[#1B1D27] text-white rounded-xl text-xs">
                <SelectValue />
              </SelectTrigger>
              <SelectContent className="bg-[#1B1D27] text-white">
                <SelectItem value="500">Voucher 50.000 đ (500 điểm)</SelectItem>
                <SelectItem value="1000">Voucher 100.000 đ (1.000 điểm)</SelectItem>
              </SelectContent>
            </Select>

            <Button
              type="button"
              onClick={handleRedeem}
              className="w-full h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
            >
              Đổi 500 điểm lấy voucher 50K
            </Button>

            <div className="text-center">
              <button
                type="button"
                onClick={() => setProfileOpen(true)}
                className="inline-flex items-center gap-1 text-xs text-slate-400 hover:text-white cursor-pointer"
              >
                Cập nhật hồ sơ hội viên
                <ArrowRight className="size-3" />
              </button>
            </div>
          </div>
        </div>
      </div>

      {/* Zoom QR Dialog */}
      <Dialog open={qrZoomOpen} onOpenChange={setQrZoomOpen}>
        <DialogContent className="bg-[#141620] text-white max-w-sm text-center">
          <DialogHeader>
            <DialogTitle>{activeTicket?.movieTitle}</DialogTitle>
            <DialogDescription className="text-slate-400 text-xs">
              Đưa mã QR này cho nhân viên soát vé tại {activeTicket?.roomName}
            </DialogDescription>
          </DialogHeader>
          <div className="mx-auto rounded-2xl bg-white p-6 inline-flex flex-col items-center gap-2">
            <TicketQrCode value={activeTicket?.ticketCode ?? "VE-88412"} size={210} />
            <span className="text-sm font-extrabold text-[#141620]">
              {activeTicket?.ticketCode}
            </span>
          </div>
        </DialogContent>
      </Dialog>

      {/* Profile Dialog */}
      <Dialog open={profileOpen} onOpenChange={setProfileOpen}>
        <DialogContent className="bg-[#141620] text-white max-w-md">
          <DialogHeader>
            <DialogTitle>Cập nhật hồ sơ hội viên</DialogTitle>
            <DialogDescription className="text-slate-400 text-xs">
              Mã thẻ: {currentMember.cardCode} · Hạng {currentMember.tier}
            </DialogDescription>
          </DialogHeader>
          <div className="space-y-3 mt-2">
            <div className="space-y-1.5">
              <Label className="text-xs text-slate-300">Họ và tên</Label>
              <Input
                value={editName}
                onChange={(e) => setEditName(e.target.value)}
                className="bg-[#1B1D27] text-white"
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs text-slate-300">Email</Label>
              <Input
                value={editEmail}
                onChange={(e) => setEditEmail(e.target.value)}
                className="bg-[#1B1D27] text-white"
              />
            </div>
            <Button
              type="button"
              onClick={() => {
                updateMember({ ...currentMember, name: editName, email: editEmail })
                setProfileOpen(false)
                toast.success("Đã cập nhật hồ sơ hội viên.")
              }}
              className="w-full bg-[#D92D43] hover:bg-[#be2438] text-white cursor-pointer"
            >
              Lưu thay đổi
            </Button>
          </div>
        </DialogContent>
      </Dialog>
    </CustomerLayout>
  )
}
