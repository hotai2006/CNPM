import { useMemo, useState } from "react"
import { Check, Search } from "lucide-react"
import { toast } from "sonner"
import { WorkspaceSidebarShell } from "@/components/layout/WorkspaceSidebarShell"
import { TicketQrCode } from "@/components/shared/CgvBrandLogo"
import { Button } from "@/components/ui/button"
import { Checkbox } from "@/components/ui/checkbox"
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog"
import { Input } from "@/components/ui/input"
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select"
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn } from "@/lib/utils"

type ScanStage = "pending" | "admitted" | "denied"

export function QrCheckInPage() {
  const { tickets, checkInLogs, scanCheckInTicket, setActiveModal } = useCgvStore()
  const [scanCode, setScanCode] = useState("VE-88412")
  const [roomFilter, setRoomFilter] = useState("Phòng 03 (IMAX)")
  const [statusFilter, setStatusFilter] = useState("Tất cả lượt soát")
  const [scanStage, setScanStage] = useState<ScanStage>("admitted")
  const [glassesIssued, setGlassesIssued] = useState(false)
  const [ageRuleOpen, setAgeRuleOpen] = useState(false)

  const [lastResult, setLastResult] = useState<{
    code: string
    movieTitle: string
    ageRating: string
    time: string
    seats: string
    room: string
    holder: string
    birthYear: number
    note: string
  }>({
    code: "VE-88412",
    movieTitle: "Lật Mặt 8",
    ageRating: "C16",
    time: "19:45",
    seats: "D4 · D5",
    room: "2 ghế VIP / Phòng 03 IMAX",
    holder: "Nguyễn Minh Anh",
    birthYear: 2004,
    note: "Đã ghi nhận lúc 19:32 · Không ghi nhận trùng lần nữa.",
  })

  const handleInspectTicket = () => {
    const clean = (scanCode.trim() || "VE-88412").toUpperCase()
    if (clean === "VE-88410") {
      const res = scanCheckInTicket(clean)
      setScanStage("denied")
      setLastResult({
        code: res.log.ticketCode,
        movieTitle: "Lật Mặt 8",
        ageRating: "C16",
        time: "19:45",
        seats: res.log.seats,
        room: "Phòng 03 IMAX",
        holder: "Khách kiểm tra độ tuổi",
        birthYear: 2012,
        note: res.reason,
      })
      toast.error(res.reason)
      setActiveModal("age-denied")
      return
    }
    const found = tickets.find((t) => t.ticketCode.toUpperCase() === clean) ?? tickets[0]
    setScanStage("pending")
    setLastResult({
      code: found?.ticketCode ?? clean,
      movieTitle: found?.movieTitle ?? "Lật Mặt 8",
      ageRating: found?.ageRating ?? "C16",
      time: found?.time ?? "19:45",
      seats: found ? found.seats.join(" · ") : "D4 · D5",
      room: `${found?.roomName ?? "Phòng 03"} (${found?.formatLabel ?? "IMAX"})`,
      holder: found?.holderName ?? "Nguyễn Minh Anh",
      birthYear: found?.holderBirthYear ?? 2004,
      note: "Vé đang kiểm tra · Chưa ghi nhận vào phòng",
    })
    toast.info(`Đang kiểm tra vé ${found?.ticketCode ?? clean} trước khi vào phòng (14b).`)
  }

  const handleAdmit = () => {
    const res = scanCheckInTicket(lastResult.code)
    if (!res.ok) {
      setScanStage("denied")
      setLastResult((prev) => ({ ...prev, note: res.reason }))
      toast.error(res.reason)
      return
    }
    setScanStage("admitted")
    setLastResult((prev) => ({
      ...prev,
      note: `Đã ghi nhận lúc ${res.log.scannedAt} · Không ghi nhận trùng lần nữa.`,
    }))
    toast.success(`Đã ghi nhận vé ${res.log.ticketCode} vào phòng!`)
  }

  const handleReject = () => {
    setScanStage("denied")
    setLastResult((prev) => ({
      ...prev,
      note: "Đã từ chối vào phòng · Vui lòng hướng dẫn khách tại quầy hỗ trợ.",
    }))
    setActiveModal("age-denied")
  }

  const filteredLogs = useMemo(() => {
    return checkInLogs.filter((log) => {
      if (statusFilter === "Đã vào phòng") return log.allowed
      if (statusFilter === "Từ chối") return !log.allowed
      return true
    })
  }, [checkInLogs, statusFilter])

  return (
    <WorkspaceSidebarShell
      mode="ops"
      staffName="Lê Hoàng"
      staffSub="Ca tối · 14:00 – 22:00"
    >
      <div className="space-y-5">
        <div className="flex flex-wrap items-end justify-between gap-3">
          <div>
            <h1 className="text-2xl font-bold tracking-tight text-[#141620]">
              Đón khách vào suất chiếu.
            </h1>
            <p className="text-xs text-slate-500 mt-0.5">
              Phòng 03 · IMAX / Lê Hoàng / 30/11/2026
            </p>
          </div>

          {/* Interactive 14b (Trước ghi nhận) <-> 14 (Đã ghi nhận) state switcher */}
          <div className="inline-flex rounded-xl bg-white p-1 gap-1">
            <button
              type="button"
              onClick={() => setScanStage("pending")}
              className={cn(
                "px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer",
                scanStage === "pending"
                  ? "bg-[#141620] text-white"
                  : "text-slate-600 hover:bg-slate-100"
              )}
            >
              14b · Trước ghi nhận
            </button>
            <button
              type="button"
              onClick={() => setScanStage("admitted")}
              className={cn(
                "px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer",
                scanStage === "admitted"
                  ? "bg-[#1F7A47] text-white"
                  : "text-slate-600 hover:bg-slate-100"
              )}
            >
              14 · Đã ghi nhận
            </button>
          </div>
        </div>

        {/* Scanner Search Bar & Room/Status Filters */}
        <div className="space-y-3">
          <div className="flex flex-col sm:flex-row gap-3">
            <div className="relative flex-1">
              <Input
                value={scanCode}
                onChange={(e) => setScanCode(e.target.value)}
                placeholder="Quét hoặc nhập mã QR vé... (thử VE-88412 hoặc VE-88410)"
                className="h-10 bg-white rounded-xl text-xs pr-9"
              />
              <Search className="size-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
            </div>
            <Button
              type="button"
              onClick={handleInspectTicket}
              className="h-10 px-6 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
            >
              Quét mã QR
            </Button>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Select value={roomFilter} onValueChange={setRoomFilter}>
              <SelectTrigger className="h-10 bg-white rounded-xl text-xs">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="Phòng 03 (IMAX)">
                  Phòng chiếu: Phòng 03 (IMAX)
                </SelectItem>
                <SelectItem value="Phòng 01 (2D)">Phòng chiếu: Phòng 01 (2D)</SelectItem>
                <SelectItem value="Phòng 04 (4DX)">
                  Phòng chiếu: Phòng 04 (4DX)
                </SelectItem>
              </SelectContent>
            </Select>

            <Select value={statusFilter} onValueChange={setStatusFilter}>
              <SelectTrigger className="h-10 bg-white rounded-xl text-xs">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="Tất cả lượt soát">
                  Trạng thái: Tất cả lượt soát
                </SelectItem>
                <SelectItem value="Đã vào phòng">
                  Trạng thái: Đã vào phòng
                </SelectItem>
                <SelectItem value="Từ chối">Trạng thái: Từ chối</SelectItem>
              </SelectContent>
            </Select>
          </div>
        </div>

        {/* Scanner Split Card */}
        <div className="grid grid-cols-1 lg:grid-cols-[0.8fr_1.3fr] gap-4 items-stretch">
          <div className="rounded-2xl bg-[#141620] text-white p-5 flex flex-col items-center justify-between text-center gap-4">
            <p className="self-start text-[10px] font-bold tracking-[0.14em] text-slate-400 uppercase">
              VÉ VỪA QUÉT
            </p>
            <div className="rounded-xl bg-white p-2.5 text-[#141620]">
              <TicketQrCode value={lastResult.code} size={112} />
            </div>
            <div>
              <p className="text-base font-extrabold">{lastResult.code}</p>
              <p className="text-[11px] text-slate-400 mt-0.5">
                {scanStage === "pending"
                  ? "Vé đang kiểm tra · Chưa ghi nhận vào phòng (minh họa)"
                  : "Máy quét sẵn sàng cho vé tiếp theo (minh họa)"}
              </p>
            </div>
          </div>

          {scanStage === "pending" ? (
            /* Screen 14b · Soát vé / Trước ghi nhận */
            <div className="rounded-2xl bg-white p-6 flex flex-col justify-between gap-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
              <div className="space-y-3">
                <h2 className="text-xl font-bold tracking-tight text-[#141620]">
                  Kiểm tra vé trước khi vào phòng
                </h2>
                <p className="text-sm font-semibold text-[#141620]">
                  {lastResult.code} · {lastResult.movieTitle} · {lastResult.ageRating} · Chưa sử dụng
                </p>
                <div className="space-y-1 text-xs text-slate-600 leading-relaxed">
                  <p>
                    {lastResult.room} · {lastResult.time} · Ghế {lastResult.seats.replace(" · ", ", ")} (2 vé)
                  </p>
                  <p>
                    Khách hàng: {lastResult.holder} · Sinh năm {lastResult.birthYear}
                  </p>
                  <p>Kính 3D / Kèm: Không (Suất IMAX 2D)</p>
                </div>

                <div className="space-y-1.5 pt-2 text-xs text-[#141620]">
                  <p className="flex items-center gap-2">
                    <Check className="size-3.5 text-[#1F7A47]" />
                    Mã QR hợp lệ &amp; đúng suất
                  </p>
                  <p className="flex items-center gap-2">
                    <Check className="size-3.5 text-[#1F7A47]" />
                    Đủ độ tuổi theo nhãn {lastResult.ageRating}
                  </p>
                  <label className="flex items-center gap-2 cursor-pointer pt-0.5">
                    <Checkbox
                      checked={glassesIssued}
                      onCheckedChange={(v) => setGlassesIssued(Boolean(v))}
                      className="data-[state=checked]:bg-[#D92D43] data-[state=checked]:border-[#D92D43]"
                    />
                    Phát kính 3D (nếu suất 3D)
                  </label>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <Button
                  type="button"
                  onClick={handleAdmit}
                  className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
                >
                  Ghi nhận vào phòng
                </Button>
                <Button
                  type="button"
                  variant="secondary"
                  onClick={handleReject}
                  className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer"
                >
                  Từ chối &amp; ghi lý do
                </Button>
              </div>
            </div>
          ) : (
            /* Screen 14 · Đã ghi nhận vào phòng / Từ chối */
            <div
              className={cn(
                "rounded-2xl p-6 flex flex-col justify-between gap-4",
                scanStage === "admitted"
                  ? "bg-[#EAF5EE]"
                  : "bg-[#FFF1F3]"
              )}
            >
              <div className="space-y-2">
                <p
                  className={cn(
                    "text-[11px] font-bold tracking-wider uppercase",
                    scanStage === "admitted" ? "text-[#1F7A47]" : "text-[#C6283B]"
                  )}
                >
                  {scanStage === "admitted"
                    ? "✓ ĐÃ GHI NHẬN VÀO PHÒNG"
                    : "! TỪ CHỐI VÀO PHÒNG"}
                </p>
                <h2
                  className={cn(
                    "text-2xl font-extrabold tracking-tight",
                    scanStage === "admitted" ? "text-[#165D36]" : "text-[#9B1C2C]"
                  )}
                >
                  {scanStage === "admitted"
                    ? "Chúc bạn xem phim vui vẻ!"
                    : "Không đủ điều kiện vào phòng"}
                </h2>
                <p className="text-sm font-semibold text-slate-700">
                  {lastResult.movieTitle} · {lastResult.ageRating} · {lastResult.time}
                </p>
              </div>

              <div className="space-y-1">
                <p
                  className={cn(
                    "text-4xl font-extrabold tracking-tight",
                    scanStage === "admitted" ? "text-[#165D36]" : "text-[#9B1C2C]"
                  )}
                >
                  {lastResult.seats}
                </p>
                <p className="text-xs text-slate-600">{lastResult.room}</p>
              </div>

              <div className="space-y-1.5 text-xs">
                {scanStage === "admitted" ? (
                  <p className="font-semibold text-[#1F7A47]">
                    ✓ Đúng suất chiếu &nbsp;&nbsp; ✓ Đủ tuổi {lastResult.ageRating} (SN{" "}
                    {lastResult.birthYear})
                  </p>
                ) : (
                  <p className="font-semibold text-[#C6283B]">
                    ! Kiểm tra giấy tờ độ tuổi {lastResult.ageRating} tại quầy hỗ trợ
                  </p>
                )}
                <p className="text-[11px] text-slate-500">{lastResult.note}</p>
              </div>
            </div>
          )}
        </div>

        {/* Recent Scan History Table */}
        <div className="rounded-2xl bg-white p-5 space-y-3 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
          <div className="flex items-center justify-between gap-3">
            <h2 className="text-base font-bold text-[#141620]">
              Lịch sử soát vé gần đây
            </h2>
            <button
              type="button"
              onClick={() => setAgeRuleOpen(true)}
              className="text-xs font-medium text-[#141620] hover:text-[#D92D43] cursor-pointer"
            >
              Quy định nhãn độ tuổi
            </button>
          </div>

          <Table>
            <TableHeader>
              <TableRow className="bg-[#F8F9FC] hover:bg-[#F8F9FC]">
                <TableHead className="text-[11px] text-slate-500">Mã vé</TableHead>
                <TableHead className="text-[11px] text-slate-500">
                  Phim / Suất
                </TableHead>
                <TableHead className="text-[11px] text-slate-500">Ghế</TableHead>
                <TableHead className="text-[11px] text-slate-500">Giờ soát</TableHead>
                <TableHead className="text-[11px] text-slate-500">Kết quả</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {filteredLogs.map((log) => (
                <TableRow
                  key={log.id}
                  onClick={() => {
                    if (!log.allowed) setActiveModal("age-denied")
                  }}
                  className={!log.allowed ? "cursor-pointer hover:bg-[#FFF1F3]/40" : ""}
                >
                  <TableCell className="text-xs font-semibold text-[#141620]">
                    {log.ticketCode}
                  </TableCell>
                  <TableCell className="text-xs text-slate-600">
                    {log.movieAndTime}
                  </TableCell>
                  <TableCell className="text-xs text-slate-600">{log.seats}</TableCell>
                  <TableCell className="text-xs text-slate-600">
                    {log.scannedAt}
                  </TableCell>
                  <TableCell
                    className={cn(
                      "text-xs font-bold",
                      log.allowed ? "text-[#1F7A47]" : "text-[#C6283B]"
                    )}
                  >
                    {log.result}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>

        <Button
          type="button"
          variant="secondary"
          onClick={() => {
            setScanCode("VE-88412")
            setScanStage("pending")
            setGlassesIssued(false)
            toast.info("Đã làm mới trạng thái kiểm tra vé (14b).")
          }}
          className="w-48 h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer"
        >
          Làm mới
        </Button>
      </div>

      <Dialog open={ageRuleOpen} onOpenChange={setAgeRuleOpen}>
        <DialogContent className="bg-white text-[#141620] max-w-md">
          <DialogHeader>
            <DialogTitle>Quy định nhãn độ tuổi rạp chiếu phim</DialogTitle>
            <DialogDescription className="text-xs text-slate-500">
              Áp dụng theo quy định kiểm soát vào phòng tại CGV Việt Nam
            </DialogDescription>
          </DialogHeader>
          <div className="space-y-2 text-xs text-slate-600 leading-relaxed">
            <p><strong>P:</strong> Phổ biến với khán giả ở mọi độ tuổi.</p>
            <p><strong>C13 / T13:</strong> Khán giả từ đủ 13 tuổi trở lên.</p>
            <p><strong>C16 / T16:</strong> Khán giả từ đủ 16 tuổi trở lên (kiểm tra CCCD / VNeID / thẻ HSSV).</p>
            <p><strong>C18 / T18:</strong> Khán giả từ đủ 18 tuổi trở lên.</p>
          </div>
        </DialogContent>
      </Dialog>
    </WorkspaceSidebarShell>
  )
}
