import { useNavigate } from "react-router-dom"
import { WorkspaceSidebarShell } from "@/components/layout/WorkspaceSidebarShell"
import { Button } from "@/components/ui/button"
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn, formatVnd } from "@/lib/utils"

interface PortalModuleCard {
  code: string
  title: string
  description: string
  cta: string
  path: string
  role: "staff" | "manager"
}

const PORTAL_MODULES: PortalModuleCard[] = [
  {
    code: "01",
    title: "POS bán vé",
    description: "Chọn ghế, tra cứu hội viên, thu tiền và in vé.",
    cta: "Mở POS bán vé",
    path: "/ops/pos",
    role: "staff",
  },
  {
    code: "02",
    title: "Bắp nước & hoàn vé",
    description: "Bán combo, đổi phiếu online và hoàn vé hợp lệ.",
    cta: "Mở F&B & hoàn vé",
    path: "/ops/concessions",
    role: "staff",
  },
  {
    code: "03",
    title: "Mở / đóng & bàn giao ca",
    description: "Kiểm đếm két và lập biên bản giao ca.",
    cta: "Lập biên bản giao ca",
    path: "/ops/shift",
    role: "staff",
  },
  {
    code: "04",
    title: "Soát vé & kiểm tra tuổi",
    description: "Quét QR, kiểm tra nhãn P / C13 / C16 / C18.",
    cta: "Mở soát vé QR",
    path: "/ops/checkin",
    role: "staff",
  },
  {
    code: "05",
    title: "Quản lý rạp",
    description: "Phim, lịch chiếu, phòng, giá và nhân sự.",
    cta: "Phim / Phòng / Giá / NS",
    path: "/admin/movies",
    role: "manager",
  },
  {
    code: "06",
    title: "Báo cáo & đối soát",
    description: "Duyệt biên bản ca, thống kê và xuất báo cáo.",
    cta: "Mở báo cáo & đối soát",
    path: "/admin/reports",
    role: "manager",
  },
]

const LIVE_ROOM_STATUS = [
  {
    room: "P01 · 2D",
    movie: "Kung Fu Panda 4 · P",
    time: "18:45 – 20:19",
    sold: "84 / 120 · 70,0%",
    checkedIn: "80 / 84",
    status: "Đang chiếu",
    tone: "ok" as const,
    actionLabel: "Soát QR · POS",
    actionPath: "/ops/checkin",
  },
  {
    room: "P03 · IMAX",
    movie: "Lật Mặt 8 · C16",
    time: "19:45 – 21:57",
    sold: "98 / 120 · 81,7%",
    checkedIn: "62 / 98",
    status: "Đang mở cửa soát vé",
    tone: "ok" as const,
    actionLabel: "Soát QR · POS",
    actionPath: "/ops/checkin",
  },
  {
    room: "P04 · 4DX",
    movie: "Dune: Phần Hai · C13",
    time: "21:30 – 00:16",
    sold: "55 / 80 · 68,8%",
    checkedIn: "0 / 55",
    status: "Mở bán vé · Sắp chiếu",
    tone: "ok" as const,
    actionLabel: "POS · Ghế",
    actionPath: "/ops/pos",
  },
  {
    room: "P02 · 3D",
    movie: "Bảo trì thiết bị",
    time: "20:30 – 21:15",
    sold: "0 / 90 · 0,0%",
    checkedIn: "0 / 0",
    status: "Đang kiểm tra ghế",
    tone: "warn" as const,
    actionLabel: "Cấu hình phòng",
    actionPath: "/admin/rooms",
  },
]

const QUICK_ADMIN_SHORTCUTS = [
  { label: "Phòng & sơ đồ ghế", path: "/admin/rooms" },
  { label: "Giá vé & combo", path: "/admin/pricing" },
  { label: "Hội viên & nhân sự", path: "/admin/people" },
  { label: "Hộp thoại & cảnh báo", path: "/admin/notifications" },
]

export function OpsOverviewPage() {
  const navigate = useNavigate()
  const { setRole, shiftCashSalesDelta, shiftQrSalesDelta, shiftTicketsDelta } =
    useCgvStore()

  const estimatedShiftRevenue = 42500000 + shiftCashSalesDelta + shiftQrSalesDelta
  const totalTicketsToday = 1420 + shiftTicketsDelta

  const goTo = (path: string, targetRole: "staff" | "manager") => {
    setRole(targetRole)
    navigate(path)
  }

  return (
    <WorkspaceSidebarShell
      mode="ops"
      staffName="Phạm Tuấn"
      staffSub="Quản lý · Ca tối"
    >
      <div className="space-y-5">
        <div>
          <h1 className="text-2xl sm:text-[30px] font-bold tracking-tight text-[#141620]">
            Toàn cảnh rạp, ngay lúc này.
          </h1>
          <p className="text-xs text-slate-500 mt-1">
            30/11/2026 · CGV Hùng Vương Plaza · Ca tối
          </p>
        </div>

        {/* 4 KPI Cards */}
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div className="rounded-2xl bg-white p-5 space-y-1.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p className="text-xs text-slate-500">Suất chiếu hôm nay</p>
            <p className="text-2xl font-extrabold text-[#141620] tabular-nums">
              24 suất
            </p>
            <p className="text-[11px] text-slate-400">4 phòng chiếu</p>
          </div>
          <div className="rounded-2xl bg-white p-5 space-y-1.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p className="text-xs text-slate-500">Vé đã bán hôm nay</p>
            <p className="text-2xl font-extrabold text-[#141620] tabular-nums">
              {totalTicketsToday.toLocaleString("vi-VN")} vé
            </p>
            <p className="text-[11px] text-slate-400">Online + quầy</p>
          </div>
          <div className="rounded-2xl bg-white p-5 space-y-1.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p className="text-xs text-slate-500">Đã soát vé QR</p>
            <p className="text-2xl font-extrabold text-[#141620] tabular-nums">
              1.185 / {totalTicketsToday.toLocaleString("vi-VN")}
            </p>
            <p className="text-[11px] text-slate-400">83,5% đã vào phòng</p>
          </div>
          <div className="rounded-2xl bg-white p-5 space-y-1.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p className="text-xs text-slate-500">Doanh thu tạm tính ca</p>
            <p className="text-2xl font-extrabold text-[#141620] tabular-nums">
              {formatVnd(estimatedShiftRevenue)}
            </p>
            <p className="text-[11px] text-slate-400">Ca tối</p>
          </div>
        </div>

        {/* 6 Portal Module Shortcuts */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          {PORTAL_MODULES.map((mod) => (
            <div
              key={mod.code}
              className="rounded-2xl bg-white p-5 flex flex-col justify-between gap-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]"
            >
              <div className="space-y-1.5">
                <div className="flex items-center gap-2.5">
                  <span className="text-xs font-extrabold text-[#D92D43]">
                    {mod.code}
                  </span>
                  <h2 className="text-base font-bold text-[#141620]">
                    {mod.title}
                  </h2>
                </div>
                <p className="text-xs text-slate-500">{mod.description}</p>
              </div>
              <Button
                type="button"
                variant="secondary"
                onClick={() => goTo(mod.path, mod.role)}
                className="w-full h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer"
              >
                {mod.cta}
              </Button>
            </div>
          ))}
        </div>

        {/* Live Room & Showtime Table */}
        <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
          <h2 className="text-lg font-bold text-[#141620]">
            Trạng thái phòng &amp; suất chiếu hiện tại
          </h2>

          <Table>
            <TableHeader>
              <TableRow className="bg-[#F8F9FC] hover:bg-[#F8F9FC]">
                <TableHead className="text-[11px] text-slate-500">Phòng</TableHead>
                <TableHead className="text-[11px] text-slate-500">
                  Phim / Suất
                </TableHead>
                <TableHead className="text-[11px] text-slate-500">
                  Khung giờ
                </TableHead>
                <TableHead className="text-[11px] text-slate-500">
                  Vé đã bán
                </TableHead>
                <TableHead className="text-[11px] text-slate-500">
                  Đã soát QR
                </TableHead>
                <TableHead className="text-[11px] text-slate-500">
                  Trạng thái
                </TableHead>
                <TableHead className="text-[11px] text-slate-500">
                  Thao tác
                </TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {LIVE_ROOM_STATUS.map((row, idx) => (
                <TableRow
                  key={row.room}
                  className={cn(idx % 2 === 1 ? "bg-[#F8F9FC]/70" : "")}
                >
                  <TableCell className="text-xs font-bold text-[#141620]">
                    {row.room}
                  </TableCell>
                  <TableCell className="text-xs text-[#141620]">
                    {row.movie}
                  </TableCell>
                  <TableCell className="text-xs text-[#141620]">
                    {row.time}
                  </TableCell>
                  <TableCell className="text-xs text-[#141620] tabular-nums">
                    {row.sold}
                  </TableCell>
                  <TableCell className="text-xs text-[#141620] tabular-nums">
                    {row.checkedIn}
                  </TableCell>
                  <TableCell
                    className={cn(
                      "text-xs font-medium",
                      row.tone === "ok" ? "text-[#087B55]" : "text-[#9A5A00]"
                    )}
                  >
                    {row.status}
                  </TableCell>
                  <TableCell>
                    <button
                      type="button"
                      onClick={() =>
                        goTo(
                          row.actionPath,
                          row.actionPath.startsWith("/admin") ? "manager" : "staff"
                        )
                      }
                      className="text-xs font-semibold text-[#C9243B] hover:underline cursor-pointer"
                    >
                      {row.actionLabel}
                    </button>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>

        {/* Quick Admin Strip */}
        <div className="rounded-2xl bg-white p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
          {QUICK_ADMIN_SHORTCUTS.map((btn) => (
            <Button
              key={btn.path}
              type="button"
              variant="secondary"
              onClick={() => goTo(btn.path, "manager")}
              className="h-11 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer"
            >
              {btn.label}
            </Button>
          ))}
        </div>
      </div>
    </WorkspaceSidebarShell>
  )
}
