import { useState } from "react"
import { Download } from "lucide-react"
import { toast } from "sonner"
import { WorkspaceSidebarShell } from "@/components/layout/WorkspaceSidebarShell"
import { Button } from "@/components/ui/button"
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

const CHART_BARS = [
  { label: "Lật Mặt 8", value: 820, color: "bg-[#D92D43]" },
  { label: "Dune: P2", value: 590, color: "bg-[#1F2436]" },
  { label: "Kung Fu 4", value: 440, color: "bg-[#262B3D]" },
  { label: "Bắp nước", value: 310, color: "bg-[#A9B2C6]" },
]

const ROOM_OCCUPANCY = [
  {
    name: "P03 · IMAX",
    percent: 78.0,
    detail: "8.420 vé / 90 suất",
    highlight: true,
  },
  {
    name: "P01 · 2D",
    percent: 69.5,
    detail: "5.120 vé / 110 suất",
    highlight: false,
  },
  {
    name: "P04 · 4DX",
    percent: 68.2,
    detail: "2.880 vé / 65 suất",
    highlight: false,
  },
]

export function AdminReportsPage() {
  const { reconciliations, approveReconciliation } = useCgvStore()
  const [dateRange, setDateRange] = useState("01/11 – 30/11/2026")
  const [shiftFilter, setShiftFilter] = useState("Ca tối")
  const [cinemaFilter, setCinemaFilter] = useState("CGV Hùng Vương Plaza")
  const [selectedReconId, setSelectedReconId] = useState(
    reconciliations[0]?.id ?? "rc1"
  )
  const [reconNote, setReconNote] = useState("Không phát sinh chênh lệch")

  const selectedRecon =
    reconciliations.find((r) => r.id === selectedReconId) ?? reconciliations[0]

  const exportCsv = () => {
    const csv = [
      "Nhom,Doanh thu (trieu VND)",
      ...CHART_BARS.map((b) => `${b.label},${b.value}`),
    ].join("\n")
    const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" })
    const url = URL.createObjectURL(blob)
    const a = document.createElement("a")
    a.href = url
    a.download = "bao-cao-cgv-11-2026.csv"
    a.click()
    URL.revokeObjectURL(url)
    toast.success("Đã xuất file báo cáo Excel (.csv)!")
  }

  return (
    <WorkspaceSidebarShell
      mode="admin"
      staffName="Nguyễn Lan"
      staffSub="Kế toán"
    >
      <div className="space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h1 className="text-2xl font-bold tracking-tight text-[#141620]">
              Nắm số liệu. Ra quyết định.
            </h1>
            <p className="text-xs text-slate-500 mt-0.5">
              Báo cáo tháng 11/2026 · {cinemaFilter}
            </p>
          </div>
          <div className="flex items-center gap-2.5">
            <Button
              type="button"
              variant="outline"
              onClick={() => toast.info("Đã đối chiếu tự động 265 suất chiếu & 2 biên bản ca.")}
              className="h-9 rounded-lg bg-white text-xs font-semibold cursor-pointer"
            >
              Đối chiếu số liệu
            </Button>
            <Button
              type="button"
              variant="outline"
              onClick={exportCsv}
              className="h-9 rounded-lg bg-white text-xs font-semibold cursor-pointer"
            >
              Xuất Excel
              <Download className="size-3.5 ml-1.5" />
            </Button>
            <Button
              type="button"
              variant="outline"
              onClick={() => toast.success("Đang tạo bản in PDF báo cáo tháng 11/2026...")}
              className="h-9 rounded-lg bg-white text-xs font-semibold cursor-pointer"
            >
              Xuất PDF
              <Download className="size-3.5 ml-1.5" />
            </Button>
          </div>
        </div>

        {/* Filters */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
          <Select value={dateRange} onValueChange={setDateRange}>
            <SelectTrigger className="h-10 bg-white rounded-xl text-xs shadow-[0_1px_2px_rgba(16,17,23,0.035)]">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="01/11 – 30/11/2026">01/11 – 30/11/2026</SelectItem>
              <SelectItem value="01/10 – 31/10/2026">01/10 – 31/10/2026</SelectItem>
            </SelectContent>
          </Select>

          <Select value={shiftFilter} onValueChange={setShiftFilter}>
            <SelectTrigger className="h-10 bg-white rounded-xl text-xs shadow-[0_1px_2px_rgba(16,17,23,0.035)]">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="Ca tối">Ca tối</SelectItem>
              <SelectItem value="Ca sáng">Ca sáng</SelectItem>
              <SelectItem value="Tất cả các ca">Tất cả các ca</SelectItem>
            </SelectContent>
          </Select>

          <Select value={cinemaFilter} onValueChange={setCinemaFilter}>
            <SelectTrigger className="h-10 bg-white rounded-xl text-xs shadow-[0_1px_2px_rgba(16,17,23,0.035)]">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="CGV Hùng Vương Plaza">
                CGV Hùng Vương Plaza
              </SelectItem>
              <SelectItem value="CGV Crescent Mall">CGV Crescent Mall</SelectItem>
            </SelectContent>
          </Select>
        </div>

        {/* 3 KPI Cards */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div className="rounded-2xl bg-white p-5 space-y-1 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p className="text-[11px] text-slate-400">Doanh thu vé theo phòng</p>
            <p className="text-2xl font-extrabold text-[#141620] tabular-nums">
              1.850.000.000 đ
            </p>
            <p className="text-[11px] text-slate-400">265 suất chiếu</p>
          </div>
          <div className="rounded-2xl bg-white p-5 space-y-1 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p className="text-[11px] text-slate-400">Tổng số vé đã bán</p>
            <p className="text-2xl font-extrabold text-[#141620] tabular-nums">
              16.420 vé
            </p>
            <p className="text-[11px] text-slate-400">Online &amp; tại quầy</p>
          </div>
          <div className="rounded-2xl bg-white p-5 space-y-1 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p className="text-[11px] text-slate-400">Tỷ lệ lấp đầy trung bình</p>
            <p className="text-2xl font-extrabold text-[#141620] tabular-nums">
              72,5%
            </p>
            <p className="text-[11px] text-slate-400">Theo báo cáo phòng chiếu</p>
          </div>
        </div>

        {/* Charts Row */}
        <div className="grid grid-cols-1 lg:grid-cols-[1.35fr_0.95fr] gap-5 items-stretch">
          <div className="rounded-2xl bg-white p-5 flex flex-col justify-between gap-5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-bold text-[#141620]">
                Doanh thu theo phim &amp; F&amp;B
              </h2>
              <span className="text-[11px] text-slate-400">Triệu đồng</span>
            </div>

            <div className="grid grid-cols-4 gap-4 sm:gap-6 items-end h-[210px] pt-6 px-2">
              {CHART_BARS.map((bar) => {
                const heightPct = Math.round((bar.value / 850) * 100)
                return (
                  <div
                    key={bar.label}
                    className="flex flex-col items-center justify-end h-full gap-2 group"
                  >
                    <span className="text-xs font-bold text-[#141620] tabular-nums">
                      {bar.value}
                    </span>
                    <div
                      style={{ height: `${heightPct}%` }}
                      className={cn(
                        "w-full max-w-[78px] rounded-xl transition-opacity group-hover:opacity-90",
                        bar.color
                      )}
                    />
                    <span className="text-[11px] text-slate-500 text-center truncate w-full">
                      {bar.label}
                    </span>
                  </div>
                )
              })}
            </div>
          </div>

          <div className="rounded-2xl bg-white p-5 space-y-5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 className="text-base font-bold text-[#141620]">
              Lấp đầy theo phòng
            </h2>
            <div className="space-y-4">
              {ROOM_OCCUPANCY.map((rm) => (
                <div key={rm.name} className="space-y-1.5">
                  <div className="flex items-center justify-between text-xs">
                    <span className="font-bold text-[#141620]">{rm.name}</span>
                    <span
                      className={`font-extrabold tabular-nums ${
                        rm.highlight ? "text-[#D92D43]" : "text-[#141620]"
                      }`}
                    >
                      {rm.percent.toFixed(1).replace(".", ",")}%
                    </span>
                  </div>
                  <Progress
                    value={rm.percent}
                    className={cn(
                      "h-2 bg-[#F2F4F8]",
                      rm.highlight
                        ? "[&>[data-slot=progress-indicator]]:bg-[#D92D43]"
                        : "[&>[data-slot=progress-indicator]]:bg-[#A9B2C6]"
                    )}
                  />
                  <p className="text-[11px] text-slate-400">{rm.detail}</p>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* Reconciliation Row */}
        <div className="grid grid-cols-1 lg:grid-cols-[1.35fr_0.95fr] gap-5 items-start">
          <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-bold text-[#141620]">
                Đối soát doanh thu ca
              </h2>
              <span className="rounded-full bg-[#FFF4E4] px-3 py-1 text-[10px] font-bold text-[#A86512]">
                1 ca cần kiểm tra
              </span>
            </div>

            <Table>
              <TableHeader>
                <TableRow className="bg-[#F8F9FC] hover:bg-[#F8F9FC]">
                  <TableHead className="text-[11px] text-slate-500">
                    Ca / Mã BB
                  </TableHead>
                  <TableHead className="text-[11px] text-slate-500">
                    Nhân viên
                  </TableHead>
                  <TableHead className="text-[11px] text-slate-500">
                    Hệ thống
                  </TableHead>
                  <TableHead className="text-[11px] text-slate-500">
                    Thực tế
                  </TableHead>
                  <TableHead className="text-[11px] text-slate-500 text-right">
                    Lệch
                  </TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {reconciliations.map((rec) => {
                  const isNegative = rec.diff < 0
                  const isSelected = rec.id === selectedRecon.id
                  return (
                    <TableRow
                      key={rec.id}
                      onClick={() => setSelectedReconId(rec.id)}
                      className={cn(
                        "cursor-pointer",
                        isNegative
                          ? "bg-[#FFF1F3] hover:bg-[#FFF1F3]"
                          : isSelected
                          ? "bg-[#F8F9FC]"
                          : ""
                      )}
                    >
                      <TableCell className="text-xs font-medium text-[#141620]">
                        {rec.shiftCode}
                      </TableCell>
                      <TableCell className="text-xs text-slate-600">
                        {rec.staffName}
                      </TableCell>
                      <TableCell className="text-xs font-semibold tabular-nums">
                        {formatVnd(rec.systemTotal)}
                      </TableCell>
                      <TableCell className="text-xs font-semibold tabular-nums">
                        {formatVnd(rec.actualTotal)}
                      </TableCell>
                      <TableCell
                        className={`text-xs font-bold text-right tabular-nums ${
                          rec.diff === 0 ? "text-[#1F7A47]" : "text-[#C6283B]"
                        }`}
                      >
                        {formatVnd(rec.diff)}
                      </TableCell>
                    </TableRow>
                  )
                })}
              </TableBody>
            </Table>

            <div className="space-y-1.5 pt-2 text-xs">
              <div className="flex justify-between text-slate-500">
                <span>Doanh thu vé (quầy + online)</span>
                <span className="font-bold text-[#141620]">31.200.000 đ</span>
              </div>
              <div className="flex justify-between text-slate-500">
                <span>Doanh thu F&amp;B trong ca</span>
                <span className="font-bold text-[#141620]">11.300.000 đ</span>
              </div>
            </div>
          </div>

          <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <div className="space-y-2">
              <h2 className="text-base font-bold text-[#141620]">
                {selectedRecon.shiftLabel}
              </h2>
              <span
                className={cn(
                  "inline-flex rounded-full px-3 py-1 text-[10px] font-bold",
                  selectedRecon.status === "Đã phê duyệt"
                    ? "bg-[#EAF5EE] text-[#1F7A47]"
                    : selectedRecon.diff < 0
                    ? "bg-[#FFF1F3] text-[#C6283B]"
                    : "bg-[#FFF4E4] text-[#A86512]"
                )}
              >
                {selectedRecon.status}
              </span>
            </div>

            <div className="space-y-2 text-xs py-2">
              <div className="flex justify-between">
                <span className="text-slate-500">Tổng thu thực tế</span>
                <span className="font-extrabold text-[#141620] tabular-nums">
                  {formatVnd(selectedRecon.actualTotal)}
                </span>
              </div>
              <div className="flex justify-between">
                <span className="text-slate-500">Chênh lệch</span>
                <span
                  className={`font-bold tabular-nums ${
                    selectedRecon.diff === 0 ? "text-[#141620]" : "text-[#C6283B]"
                  }`}
                >
                  {formatVnd(selectedRecon.diff)}
                </span>
              </div>
            </div>

            <p className="text-xs text-slate-500 leading-relaxed">
              {selectedRecon.diff === 0
                ? "Không phát sinh chênh lệch. Số liệu ca đã khớp với hệ thống."
                : "Phát hiện chênh lệch tiền mặt. Vui lòng kiểm tra biên bản thu ngân trước khi duyệt."}
            </p>

            <div className="space-y-1">
              <Label className="text-[11px] text-slate-500">
                Giải trình chênh lệch
              </Label>
              <Input
                value={reconNote}
                onChange={(e) => setReconNote(e.target.value)}
                className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
              />
            </div>

            <div className="space-y-2.5">
              <Button
                type="button"
                onClick={() => {
                  approveReconciliation(selectedRecon.id)
                  toast.success(`Đã chốt kết quả đối soát ${selectedRecon.shiftCode}`)
                }}
                className="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
              >
                {selectedRecon.status === "Đã phê duyệt"
                  ? "Đã chốt kết quả ✓"
                  : "Chốt kết quả đối soát"}
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => {
                  approveReconciliation(selectedRecon.id)
                  toast.success(`Quản lý đã duyệt báo cáo ${selectedRecon.shiftCode}!`)
                }}
                className="w-full h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer"
              >
                Quản lý duyệt báo cáo
              </Button>
              <p className="text-[11px] text-slate-400">Dành cho quản lý rạp</p>
            </div>
          </div>
        </div>

        {/* Bottom Room Breakdown Table matching Figma */}
        <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
          <h2 className="text-base font-bold text-[#141620]">
            Doanh thu &amp; tỷ lệ lấp đầy theo phòng chiếu
          </h2>

          <Table>
            <TableHeader>
              <TableRow className="bg-[#F8F9FC] hover:bg-[#F8F9FC]">
                <TableHead className="text-[11px] text-slate-500">Phòng chiếu</TableHead>
                <TableHead className="text-[11px] text-slate-500">Số suất</TableHead>
                <TableHead className="text-[11px] text-slate-500">Vé bán ra</TableHead>
                <TableHead className="text-[11px] text-slate-500">Lấp đầy (%)</TableHead>
                <TableHead className="text-[11px] text-slate-500 text-right">
                  Doanh thu
                </TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <TableRow>
                <TableCell className="text-xs font-medium text-[#141620]">P03 · IMAX</TableCell>
                <TableCell className="text-xs text-slate-600">90 suất</TableCell>
                <TableCell className="text-xs text-slate-600 tabular-nums">8.420</TableCell>
                <TableCell className="text-xs text-slate-600">78,0%</TableCell>
                <TableCell className="text-xs font-semibold text-right tabular-nums">
                  940.000.000 đ
                </TableCell>
              </TableRow>
              <TableRow>
                <TableCell className="text-xs font-medium text-[#141620]">P01 · 2D</TableCell>
                <TableCell className="text-xs text-slate-600">110 suất</TableCell>
                <TableCell className="text-xs text-slate-600 tabular-nums">5.120</TableCell>
                <TableCell className="text-xs text-slate-600">69,5%</TableCell>
                <TableCell className="text-xs font-semibold text-right tabular-nums">
                  485.000.000 đ
                </TableCell>
              </TableRow>
              <TableRow>
                <TableCell className="text-xs font-medium text-[#141620]">P04 · 4DX</TableCell>
                <TableCell className="text-xs text-slate-600">65 suất</TableCell>
                <TableCell className="text-xs text-slate-600 tabular-nums">2.880</TableCell>
                <TableCell className="text-xs text-slate-600">68,2%</TableCell>
                <TableCell className="text-xs font-semibold text-right tabular-nums">
                  425.000.000 đ
                </TableCell>
              </TableRow>
              <TableRow className="bg-[#F8F9FC]">
                <TableCell className="text-xs font-bold text-[#141620]">Tổng cộng</TableCell>
                <TableCell className="text-xs font-bold text-[#141620]">265 suất</TableCell>
                <TableCell className="text-xs font-bold text-[#141620] tabular-nums">
                  16.420
                </TableCell>
                <TableCell className="text-xs font-bold text-[#141620]">72,5%</TableCell>
                <TableCell className="text-xs font-extrabold text-right text-[#141620] tabular-nums">
                  1.850.000.000 đ
                </TableCell>
              </TableRow>
            </TableBody>
          </Table>
        </div>
      </div>
    </WorkspaceSidebarShell>
  )
}
