import { useState } from "react"
import { ArrowRight, Check, Download, RefreshCw } from "lucide-react"
import { toast } from "sonner"
import { WorkspaceSidebarShell } from "@/components/layout/WorkspaceSidebarShell"
import { Button } from "@/components/ui/button"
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
import { formatVnd } from "@/lib/utils"

export function ShiftHandoverPage() {
  const {
    shiftCashSalesDelta,
    shiftQrSalesDelta,
    shiftTicketsDelta,
    shiftFbDelta,
    shiftRefundDelta,
  } = useCgvStore()
  const [shiftSelect, setShiftSelect] = useState("Ca tối · 30/11/2026")
  const [receiverManager, setReceiverManager] = useState("Lê Thị Mai")
  const [diffExplanation, setDiffExplanation] = useState("Không phát sinh chênh lệch")
  const [counts, setCounts] = useState({
    n500: 42,
    n200: 25,
    n100_50: 38,
  })
  const [detailOpen, setDetailOpen] = useState(false)

  const cashExpected = 28300000 + shiftCashSalesDelta - shiftRefundDelta
  const qrExpected = 14200000 + shiftQrSalesDelta
  const systemRevenue = cashExpected + qrExpected

  const actualCounted =
    counts.n500 * 500000 +
    counts.n200 * 200000 +
    2300000 +
    (counts.n100_50 - 38) * 50000
  const diff = actualCounted - cashExpected

  const transactions = [
    {
      group: "Bán vé tại quầy",
      qty: `${148 + shiftTicketsDelta} vé`,
      method: "Tiền mặt + QR",
      amount: 21450000 + shiftCashSalesDelta,
    },
    {
      group: "Vé online nhận tại quầy",
      qty: "62 vé",
      method: "Đã TT online",
      amount: 9750000 + shiftQrSalesDelta,
    },
    {
      group: "Bắp nước F&B",
      qty: `${94 + shiftFbDelta} đơn`,
      method: "Tiền mặt + QR",
      amount: 11840000,
    },
    {
      group: "Hoàn vé tại quầy",
      qty: "2 GD",
      method: "Hoàn tiền mặt",
      amount: -(540000 + shiftRefundDelta),
    },
    {
      group: "Tổng cộng",
      qty: `${306 + shiftTicketsDelta + shiftFbDelta} GD`,
      method: "—",
      amount: systemRevenue,
      bold: true,
    },
  ]

  return (
    <WorkspaceSidebarShell
      mode="ops"
      staffName="Trần Hùng"
      staffSub="Ca tối · 14:00 – 22:00"
    >
      <div className="space-y-5">
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h1 className="text-2xl font-bold tracking-tight text-[#141620]">
              Bàn giao ca, rõ từng khoản.
            </h1>
            <p className="text-xs text-slate-500 mt-0.5">
              Ca tối 14:00 – 22:00 · Quầy 02 · Trần Hùng
            </p>
          </div>
          <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF5EE] px-3 py-1 text-[11px] font-bold text-[#1F7A47]">
            <span className="size-1.5 rounded-full bg-[#1F7A47]" />
            Ca đang mở từ 14:00
          </span>
        </div>

        {/* Toolbar */}
        <div className="flex flex-wrap items-center justify-between gap-3">
          <Select value={shiftSelect} onValueChange={setShiftSelect}>
            <SelectTrigger className="h-9 w-52 bg-white rounded-lg text-xs shadow-[0_1px_2px_rgba(16,17,23,0.035)]">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="Ca tối · 30/11/2026">
                Ca tối · 30/11/2026
              </SelectItem>
              <SelectItem value="Ca sáng · 30/11/2026">
                Ca sáng · 30/11/2026
              </SelectItem>
            </SelectContent>
          </Select>

          <div className="flex items-center gap-2.5">
            <Button
              type="button"
              variant="outline"
              onClick={() => toast.info("Ca tối hiện tại đang hoạt động.")}
              className="h-9 rounded-lg bg-white text-xs font-semibold cursor-pointer"
            >
              Mở ca mới
            </Button>
            <Button
              type="button"
              variant="outline"
              onClick={() => toast.success("Đã cập nhật số liệu ca mới nhất.")}
              className="h-9 rounded-lg bg-white text-xs font-semibold cursor-pointer"
            >
              <RefreshCw className="size-3.5 mr-1.5" />
              Làm mới
            </Button>
          </div>
        </div>

        {/* 4 KPI Cards */}
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
          <div className="rounded-2xl bg-white p-4 space-y-1 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p className="text-[11px] text-slate-400">Doanh thu hệ thống</p>
            <p className="text-xl font-extrabold text-[#141620] tabular-nums">
              {formatVnd(systemRevenue)}
            </p>
          </div>
          <div className="rounded-2xl bg-white p-4 space-y-1 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p className="text-[11px] text-slate-400">Tiền mặt phải nộp</p>
            <p className="text-xl font-extrabold text-[#141620] tabular-nums">
              {formatVnd(cashExpected)}
            </p>
          </div>
          <div className="rounded-2xl bg-white p-4 space-y-1 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <p className="text-[11px] text-slate-400">QR / Ví điện tử</p>
            <p className="text-xl font-extrabold text-[#141620] tabular-nums">
              {formatVnd(qrExpected)}
            </p>
          </div>
          <div
            className={`rounded-2xl p-4 space-y-1 ${              diff === 0
                ? "bg-[#EAF5EE]"
                : "bg-[#FFF1F3]"
            }`}
          >
            <p
              className={`text-[11px] font-medium ${
                diff === 0 ? "text-[#1F7A47]" : "text-[#C6283B]"
              }`}
            >
              Chênh lệch
            </p>
            <p
              className={`text-xl font-extrabold tabular-nums ${
                diff === 0 ? "text-[#1F7A47]" : "text-[#C6283B]"
              }`}
            >
              {formatVnd(diff)}
            </p>
          </div>
        </div>

        {/* 2-Column Ledger & Cash Counting */}
        <div className="grid grid-cols-1 lg:grid-cols-[1.4fr_1fr] gap-5 items-start">
          <div className="space-y-3">
            <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
              <div>
                <h2 className="text-base font-bold text-[#141620]">
                  Tổng hợp giao dịch
                </h2>
                <p className="text-[11px] text-slate-400">
                  {306 + shiftTicketsDelta + shiftFbDelta} giao dịch / Hệ thống ghi nhận
                </p>
              </div>

              <Table>
                <TableHeader>
                  <TableRow className="bg-[#F8F9FC] hover:bg-[#F8F9FC]">
                    <TableHead className="text-[11px] text-slate-500">
                      Nhóm giao dịch
                    </TableHead>
                    <TableHead className="text-[11px] text-slate-500">SL</TableHead>
                    <TableHead className="text-[11px] text-slate-500">
                      Hình thức thu
                    </TableHead>
                    <TableHead className="text-[11px] text-slate-500 text-right">
                      Thành tiền
                    </TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {transactions.map((row) => (
                    <TableRow key={row.group}>
                      <TableCell
                        className={`text-xs ${
                          row.bold ? "font-bold text-[#141620]" : "text-slate-700"
                        }`}
                      >
                        {row.group}
                      </TableCell>
                      <TableCell className="text-xs text-slate-500">
                        {row.qty}
                      </TableCell>
                      <TableCell className="text-xs text-slate-500">
                        {row.method}
                      </TableCell>
                      <TableCell
                        className={`text-xs text-right tabular-nums ${
                          row.bold ? "font-extrabold text-[#141620]" : "font-semibold"
                        }`}
                      >
                        {row.amount < 0
                          ? `-${formatVnd(Math.abs(row.amount))}`
                          : formatVnd(row.amount)}
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>

              <div className="flex items-center justify-between pt-2 text-xs">
                <span className="text-slate-500">Quỹ tiền lẻ đầu ca</span>
                <span className="font-bold text-[#141620]">2.000.000 đ</span>
              </div>

              <Button
                type="button"
                variant="secondary"
                onClick={() => setDetailOpen(true)}
                className="w-full h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e4e8f0] text-[#141620] font-semibold text-xs cursor-pointer"
              >
                Xem chi tiết hóa đơn ca
              </Button>
            </div>

            <button
              type="button"
              onClick={() => toast.success("Đã lưu nháp biên bản đóng ca.")}
              className="text-xs text-slate-500 hover:text-[#141620] cursor-pointer"
            >
              Đóng ca &amp; lưu
            </button>
          </div>

          {/* Right Cash Denomination Count */}
          <div className="space-y-3">
            <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
              <h2 className="text-base font-bold text-[#141620]">
                Kiểm đếm tiền mặt
              </h2>

              <Table>
                <TableHeader>
                  <TableRow className="bg-[#F8F9FC] hover:bg-[#F8F9FC]">
                    <TableHead className="text-[11px] text-slate-500">
                      Mệnh giá
                    </TableHead>
                    <TableHead className="text-[11px] text-slate-500">
                      Số tờ
                    </TableHead>
                    <TableHead className="text-[11px] text-slate-500 text-right">
                      Thành tiền
                    </TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  <TableRow>
                    <TableCell className="text-xs text-slate-700">500.000 đ</TableCell>
                    <TableCell>
                      <Input
                        type="number"
                        value={counts.n500}
                        onChange={(e) =>
                          setCounts((c) => ({ ...c, n500: Number(e.target.value) || 0 }))
                        }
                        className="h-7 w-14 text-xs px-2 bg-[#F8F9FC]"
                      />
                    </TableCell>
                    <TableCell className="text-xs font-semibold text-right tabular-nums">
                      {formatVnd(counts.n500 * 500000)}
                    </TableCell>
                  </TableRow>
                  <TableRow>
                    <TableCell className="text-xs text-slate-700">200.000 đ</TableCell>
                    <TableCell>
                      <Input
                        type="number"
                        value={counts.n200}
                        onChange={(e) =>
                          setCounts((c) => ({ ...c, n200: Number(e.target.value) || 0 }))
                        }
                        className="h-7 w-14 text-xs px-2 bg-[#F8F9FC]"
                      />
                    </TableCell>
                    <TableCell className="text-xs font-semibold text-right tabular-nums">
                      {formatVnd(counts.n200 * 200000)}
                    </TableCell>
                  </TableRow>
                  <TableRow>
                    <TableCell className="text-xs text-slate-700">100K / 50K</TableCell>
                    <TableCell>
                      <Input
                        type="number"
                        value={counts.n100_50}
                        onChange={(e) =>
                          setCounts((c) => ({
                            ...c,
                            n100_50: Number(e.target.value) || 0,
                          }))
                        }
                        className="h-7 w-14 text-xs px-2 bg-[#F8F9FC]"
                      />
                    </TableCell>
                    <TableCell className="text-xs font-semibold text-right tabular-nums">
                      {formatVnd(2300000 + (counts.n100_50 - 38) * 50000)}
                    </TableCell>
                  </TableRow>
                </TableBody>
              </Table>

              <div className="flex items-center justify-between text-xs pt-1">
                <span className="font-medium text-slate-500">Thực đếm</span>
                <span className="font-extrabold text-[#141620] tabular-nums">
                  {formatVnd(actualCounted)}
                </span>
              </div>

              <div
                className={`rounded-lg px-3 py-1.5 text-[11px] font-bold flex items-center gap-1.5 ${
                  diff === 0
                    ? "bg-[#EAF5EE] text-[#1F7A47]"
                    : "bg-[#FFF1F3] text-[#C6283B]"
                }`}
              >
                <Check className="size-3.5" />
                {diff === 0
                  ? "Khớp số liệu hệ thống"
                  : `Chênh lệch ${formatVnd(diff)} — cần ghi chú lý do`}
              </div>

              <div className="space-y-1.5">
                <span className="text-[11px] font-medium text-slate-500">
                  Quản lý nhận ca
                </span>
                <Select value={receiverManager} onValueChange={setReceiverManager}>
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="Lê Thị Mai">Lê Thị Mai</SelectItem>
                    <SelectItem value="Phạm Tuấn">Phạm Tuấn</SelectItem>
                  </SelectContent>
                </Select>
                <p className="text-[10px] text-slate-400">
                  Mã biên bản: BB-3011-C2
                </p>
              </div>

              <div className="space-y-1.5">
                <span className="text-[11px] font-medium text-slate-500">
                  Giải trình chênh lệch
                </span>
                <Input
                  value={diffExplanation}
                  onChange={(e) => setDiffExplanation(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>

              <Button
                type="button"
                onClick={() =>
                  toast.success(
                    `Đã chốt ca BB-3011-C2 và gửi kế toán (${receiverManager})`
                  )
                }
                className="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
              >
                Chốt ca &amp; gửi kế toán
                <ArrowRight className="size-3.5 ml-1.5" />
              </Button>
            </div>

            <div className="flex justify-end">
              <button
                type="button"
                onClick={() => toast.success("Đang tải biên bản giao ca BB-3011-C2.pdf")}
                className="inline-flex items-center gap-1 text-xs font-semibold text-slate-600 hover:text-[#141620] cursor-pointer"
              >
                In biên bản giao ca
                <Download className="size-3.5" />
              </button>
            </div>
          </div>
        </div>
      </div>

      <Dialog open={detailOpen} onOpenChange={setDetailOpen}>
        <DialogContent className="bg-white text-[#141620] max-w-md">
          <DialogHeader>
            <DialogTitle>Chi tiết hóa đơn ca tối (BB-3011-C2)</DialogTitle>
            <DialogDescription className="text-xs text-slate-500">
              Tổng hợp 306 giao dịch từ 14:00 đến 22:00
            </DialogDescription>
          </DialogHeader>
          <div className="space-y-2 text-xs">
            <div className="flex justify-between p-2.5 rounded-lg bg-[#F8F9FC]">
              <span>DH20261130-01 (Vé + My Combo)</span>
              <span className="font-bold">309.000 đ</span>
            </div>
            <div className="flex justify-between p-2.5 rounded-lg bg-[#F8F9FC]">
              <span>HD-FB-2091 (Quầy bắp nước)</span>
              <span className="font-bold">158.000 đ</span>
            </div>
          </div>
        </DialogContent>
      </Dialog>
    </WorkspaceSidebarShell>
  )
}
