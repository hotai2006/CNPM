import { useState } from "react"
import { toast } from "sonner"
import { WorkspaceSidebarShell } from "@/components/layout/WorkspaceSidebarShell"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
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
import type { PricingRule } from "@/types/cgv"
import { cn, formatVnd } from "@/lib/utils"

export function AdminPricingPage() {
  const {
    pricingRules,
    combos,
    vouchers,
    upsertPricingRule,
    upsertCombo,
    upsertVoucher,
  } = useCgvStore()

  // Pricing editor
  const [selectedRuleId, setSelectedRuleId] = useState("bg03")
  const [dayFilter, setDayFilter] = useState("Cuối tuần")
  const [formatFilter, setFormatFilter] = useState("Tất cả định dạng")
  const [seatFilter, setSeatFilter] = useState("Loại ghế: Tất cả")
  const activeRule =
    pricingRules.find((r) => r.id === selectedRuleId) ?? pricingRules[0]

  const [ruleSeatType, setRuleSeatType] = useState<PricingRule["seatType"]>(
    activeRule.seatType
  )
  const [ruleFormat, setRuleFormat] = useState<PricingRule["format"]>(
    activeRule.format
  )
  const [ruleDay, setRuleDay] = useState<PricingRule["dayType"]>(
    activeRule.dayType
  )
  const [ruleSlot, setRuleSlot] = useState<PricingRule["timeSlot"]>(
    activeRule.timeSlot
  )
  const [rulePrice, setRulePrice] = useState(String(activeRule.price))

  // Combo editor
  const [selectedComboId, setSelectedComboId] = useState("cb01")
  const activeCombo = combos.find((c) => c.id === selectedComboId) ?? combos[0]
  const [comboName, setComboName] = useState(activeCombo.name)
  const [comboPrice, setComboPrice] = useState(String(activeCombo.price))
  const [comboDesc, setComboDesc] = useState(
    "1 Bắp lớn + 1 Nước ngọt tự chọn"
  )
  const [comboActive, setComboActive] = useState(activeCombo.active)

  // Voucher editor
  const [selectedVoucherId, setSelectedVoucherId] = useState("v01")
  const activeVoucher =
    vouchers.find((v) => v.id === selectedVoucherId) ?? vouchers[0]
  const [voucherCode, setVoucherCode] = useState(activeVoucher.code)
  const [voucherValue, setVoucherValue] = useState(activeVoucher.discountDisplay)
  const [voucherType, setVoucherType] = useState("Số tiền cố định")
  const [voucherExpiry, setVoucherExpiry] = useState(activeVoucher.expiryDate)
  const [voucherActive, setVoucherActive] = useState(activeVoucher.active)

  const handleSelectRule = (rule: PricingRule) => {
    setSelectedRuleId(rule.id)
    setRuleSeatType(rule.seatType)
    setRuleFormat(rule.format)
    setRuleDay(rule.dayType)
    setRuleSlot(rule.timeSlot)
    setRulePrice(String(rule.price))
  }

  return (
    <WorkspaceSidebarShell
      mode="admin"
      staffName="Phạm Tuấn"
      staffSub="Quản lý rạp"
    >
      <div className="space-y-5">
        <div>
          <h1 className="text-2xl font-bold tracking-tight text-[#141620]">
            Giá hợp lý. Ưu đãi đúng lúc.
          </h1>
          <p className="text-xs text-slate-500 mt-0.5">
            Quản lý bảng giá, combo và mã giảm giá tại một nơi.
          </p>
        </div>

        {/* Top 2 Columns: Ticket Price Table + Edit Form */}
        <div className="grid grid-cols-1 lg:grid-cols-[1.45fr_0.9fr] gap-5 items-start">
          <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 className="text-base font-bold text-[#141620]">Bảng giá vé</h2>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <Select value={dayFilter} onValueChange={setDayFilter}>
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="Cuối tuần">Cuối tuần</SelectItem>
                  <SelectItem value="Ngày thường">Ngày thường</SelectItem>
                  <SelectItem value="Ngày lễ">Ngày lễ</SelectItem>
                </SelectContent>
              </Select>
              <Select value={formatFilter} onValueChange={setFormatFilter}>
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="Tất cả định dạng">Tất cả định dạng</SelectItem>
                  <SelectItem value="2D">2D</SelectItem>
                  <SelectItem value="IMAX">IMAX</SelectItem>
                  <SelectItem value="4DX">4DX</SelectItem>
                </SelectContent>
              </Select>
              <Select value={seatFilter} onValueChange={setSeatFilter}>
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="Loại ghế: Tất cả">Loại ghế: Tất cả</SelectItem>
                  <SelectItem value="Thường">Thường</SelectItem>
                  <SelectItem value="VIP">VIP</SelectItem>
                  <SelectItem value="Sweetbox">Sweetbox</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <Table>
              <TableHeader>
                <TableRow className="bg-[#F8F9FC] hover:bg-[#F8F9FC]">
                  <TableHead className="text-[11px] text-slate-500">Mã</TableHead>
                  <TableHead className="text-[11px] text-slate-500">
                    Ghế / Định dạng
                  </TableHead>
                  <TableHead className="text-[11px] text-slate-500">
                    Loại ngày / Giờ
                  </TableHead>
                  <TableHead className="text-[11px] text-slate-500 text-right">
                    Giá vé
                  </TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {pricingRules.map((rule) => {
                  const selected = rule.id === activeRule.id
                  return (
                    <TableRow
                      key={rule.id}
                      onClick={() => handleSelectRule(rule)}
                      className={cn(
                        "cursor-pointer",
                        selected ? "bg-[#FFF1F3] hover:bg-[#FFF1F3]" : ""
                      )}
                    >
                      <TableCell className="text-xs text-slate-500">
                        {rule.code}
                      </TableCell>
                      <TableCell className="text-xs font-semibold text-[#141620]">
                        {rule.seatType} · {rule.format}
                      </TableCell>
                      <TableCell className="text-xs text-slate-600">
                        {rule.dayType} / {rule.timeSlot === "Trước 17:00" ? "Trước 17h" : rule.timeSlot === "Sau 17:00" ? "Sau 17h" : "Cả ngày"}
                      </TableCell>
                      <TableCell className="text-xs font-bold text-right text-[#141620] tabular-nums">
                        {formatVnd(rule.price)}
                      </TableCell>
                    </TableRow>
                  )
                })}
              </TableBody>
            </Table>
          </div>

          <div className="rounded-2xl bg-white p-5 space-y-3.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 className="text-base font-bold text-[#141620]">
              Chỉnh sửa {activeRule.code}
            </h2>

            <Input
              value={activeRule.code}
              readOnly
              className="h-9 bg-[#F3F5F9] rounded-lg text-xs font-semibold text-slate-700"
            />

            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Loại ghế</Label>
                <Select
                  value={ruleSeatType}
                  onValueChange={(v) => setRuleSeatType(v as PricingRule["seatType"])}
                >
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="Thường">Thường</SelectItem>
                    <SelectItem value="VIP">VIP</SelectItem>
                    <SelectItem value="Sweetbox">Sweetbox</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Định dạng</Label>
                <Select
                  value={ruleFormat}
                  onValueChange={(v) => setRuleFormat(v as PricingRule["format"])}
                >
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="2D">2D</SelectItem>
                    <SelectItem value="3D">3D</SelectItem>
                    <SelectItem value="IMAX">IMAX</SelectItem>
                    <SelectItem value="4DX">4DX</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Loại ngày</Label>
                <Select
                  value={ruleDay}
                  onValueChange={(v) => setRuleDay(v as PricingRule["dayType"])}
                >
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="Ngày thường">Ngày thường</SelectItem>
                    <SelectItem value="Cuối tuần">Cuối tuần</SelectItem>
                    <SelectItem value="Ngày lễ">Ngày lễ</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Khung giờ</Label>
                <Select
                  value={ruleSlot}
                  onValueChange={(v) => setRuleSlot(v as PricingRule["timeSlot"])}
                >
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="Trước 17:00">Trước 17:00</SelectItem>
                    <SelectItem value="Sau 17:00">Sau 17:00</SelectItem>
                    <SelectItem value="Cả ngày">Cả ngày</SelectItem>
                  </SelectContent>
                </Select>
              </div>
            </div>

            <div className="space-y-1">
              <Label className="text-[11px] text-slate-500">Giá cơ bản</Label>
              <Input
                value={rulePrice}
                onChange={(e) => setRulePrice(e.target.value)}
                className="h-9 bg-[#F3F5F9] rounded-lg text-xs font-semibold"
              />
            </div>

            <div className="grid grid-cols-[1.2fr_0.8fr_0.6fr] gap-2 pt-1">
              <Button
                type="button"
                onClick={() => {
                  const num = parseInt(rulePrice.replace(/\D/g, ""), 10) || 135000
                  upsertPricingRule({
                    ...activeRule,
                    seatType: ruleSeatType,
                    format: ruleFormat,
                    dayType: ruleDay,
                    timeSlot: ruleSlot,
                    price: num,
                  })
                  toast.success(`Đã lưu giá vé ${activeRule.code}`)
                }}
                className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer"
              >
                Lưu giá vé
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => {
                  const code = `BG0${pricingRules.length + 1}`
                  upsertPricingRule({
                    id: `bg-${Date.now()}`,
                    code,
                    seatType: ruleSeatType,
                    format: ruleFormat,
                    dayType: ruleDay,
                    timeSlot: ruleSlot,
                    price: parseInt(rulePrice.replace(/\D/g, ""), 10) || 120000,
                  })
                  toast.success(`Đã thêm mức giá ${code}`)
                }}
                className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
              >
                + Thêm
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => toast.warning(`Đã đánh dấu xóa mức giá ${activeRule.code}`)}
                className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
              >
                Xóa
              </Button>
            </div>
          </div>
        </div>

        {/* Bottom 2 Columns: Combos + Discount Vouchers */}
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
          {/* Combo bắp nước */}
          <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 className="text-base font-bold text-[#141620]">Combo bắp nước</h2>

            <Table>
              <TableHeader>
                <TableRow className="bg-[#F8F9FC] hover:bg-[#F8F9FC]">
                  <TableHead className="text-[11px] text-slate-500">Mã</TableHead>
                  <TableHead className="text-[11px] text-slate-500">Combo</TableHead>
                  <TableHead className="text-[11px] text-slate-500 text-right">
                    Đơn giá
                  </TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {combos.slice(0, 2).map((c) => (
                  <TableRow
                    key={c.id}
                    onClick={() => {
                      setSelectedComboId(c.id)
                      setComboName(c.name)
                      setComboPrice(String(c.price))
                      setComboDesc(c.description)
                      setComboActive(c.active)
                    }}
                    className={cn(
                      "cursor-pointer",
                      c.id === activeCombo.id ? "bg-[#FFF1F3]/60" : ""
                    )}
                  >
                    <TableCell className="text-xs text-slate-500">{c.code}</TableCell>
                    <TableCell className="text-xs font-medium text-[#141620]">
                      {c.name} · {c.description}
                    </TableCell>
                    <TableCell className="text-xs font-bold text-right">
                      {formatVnd(c.price)}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>

            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Tên combo</Label>
                <Input
                  value={comboName}
                  onChange={(e) => setComboName(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Đơn giá</Label>
                <Input
                  value={comboPrice}
                  onChange={(e) => setComboPrice(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>
            </div>

            <div className="space-y-1">
              <Label className="text-[11px] text-slate-500">Mô tả</Label>
              <Input
                value={comboDesc}
                onChange={(e) => setComboDesc(e.target.value)}
                className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
              />
            </div>

            <div className="flex items-center justify-between">
              <span
                className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-bold ${
                  comboActive
                    ? "bg-[#EAF5EE] text-[#1F7A47]"
                    : "bg-slate-100 text-slate-500"
                }`}
              >
                <span className="size-1.5 rounded-full bg-current" />
                {comboActive ? "Đang bán" : "Ngừng bán"}
              </span>
              <button
                type="button"
                onClick={() => setComboActive((v) => !v)}
                className="text-xs font-semibold text-[#D92D43] hover:underline cursor-pointer"
              >
                {comboActive ? "Ngừng bán" : "Mở bán lại"}
              </button>
            </div>

            <div className="grid grid-cols-2 gap-3">
              <Button
                type="button"
                onClick={() => {
                  upsertCombo({
                    ...activeCombo,
                    name: comboName,
                    price: parseInt(comboPrice.replace(/\D/g, ""), 10) || 89000,
                    description: comboDesc,
                    active: comboActive,
                  })
                  toast.success(`Đã lưu combo ${comboName}`)
                }}
                className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer"
              >
                Lưu combo
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => toast.info("Đã sẵn sàng nhập combo mới.")}
                className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
              >
                Thêm combo
              </Button>
            </div>
          </div>

          {/* Mã giảm giá */}
          <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 className="text-base font-bold text-[#141620]">Mã giảm giá</h2>

            <Table>
              <TableHeader>
                <TableRow className="bg-[#F8F9FC] hover:bg-[#F8F9FC]">
                  <TableHead className="text-[11px] text-slate-500">
                    Mã voucher
                  </TableHead>
                  <TableHead className="text-[11px] text-slate-500">Giảm</TableHead>
                  <TableHead className="text-[11px] text-slate-500 text-right">
                    Hạn dùng
                  </TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {vouchers.slice(0, 2).map((v) => (
                  <TableRow
                    key={v.id}
                    onClick={() => {
                      setSelectedVoucherId(v.id)
                      setVoucherCode(v.code)
                      setVoucherValue(v.discountDisplay)
                      setVoucherExpiry(v.expiryDate)
                      setVoucherActive(v.active)
                    }}
                    className={cn(
                      "cursor-pointer",
                      v.id === activeVoucher.id ? "bg-[#FFF1F3]/60" : ""
                    )}
                  >
                    <TableCell className="text-xs font-semibold text-[#141620]">
                      {v.code}
                    </TableCell>
                    <TableCell className="text-xs text-slate-600">
                      {v.discountDisplay}
                    </TableCell>
                    <TableCell className="text-xs font-semibold text-right">
                      {v.expiryDate}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>

            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Mã voucher</Label>
                <Input
                  value={voucherCode}
                  onChange={(e) => setVoucherCode(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs font-semibold"
                />
              </div>
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Giá trị giảm</Label>
                <Input
                  value={voucherValue}
                  onChange={(e) => setVoucherValue(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>
            </div>

            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Loại giảm</Label>
                <Select value={voucherType} onValueChange={setVoucherType}>
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="Số tiền cố định">Số tiền cố định</SelectItem>
                    <SelectItem value="Phần trăm (%)">Phần trăm (%)</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Hạn sử dụng</Label>
                <Input
                  value={voucherExpiry}
                  onChange={(e) => setVoucherExpiry(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>
            </div>

            <div className="flex items-center justify-between">
              <span
                className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-bold ${
                  voucherActive
                    ? "bg-[#EAF5EE] text-[#1F7A47]"
                    : "bg-[#FFF1F3] text-[#C6283B]"
                }`}
              >
                <span className="size-1.5 rounded-full bg-current" />
                {voucherActive ? "Còn hiệu lực" : "Đã khóa mã"}
              </span>
              <button
                type="button"
                onClick={() => setVoucherActive((v) => !v)}
                className="text-xs font-semibold text-[#D92D43] hover:underline cursor-pointer"
              >
                {voucherActive ? "Khóa mã" : "Mở khóa mã"}
              </button>
            </div>

            <div className="grid grid-cols-2 gap-3">
              <Button
                type="button"
                onClick={() => {
                  upsertVoucher({
                    ...activeVoucher,
                    code: voucherCode,
                    discountDisplay: voucherValue,
                    expiryDate: voucherExpiry,
                    active: voucherActive,
                  })
                  toast.success(`Đã lưu voucher ${voucherCode}`)
                }}
                className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer"
              >
                Lưu voucher
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => {
                  const newCode = `CGV-NEW-${Math.floor(10 + Math.random() * 89)}`
                  upsertVoucher({
                    ...activeVoucher,
                    id: `v-${Date.now()}`,
                    code: newCode,
                    discountDisplay: voucherValue,
                    expiryDate: voucherExpiry,
                    active: true,
                  })
                  toast.success(`Đã tạo voucher mới ${newCode}`)
                }}
                className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
              >
                Tạo voucher
              </Button>
            </div>
          </div>
        </div>
      </div>
    </WorkspaceSidebarShell>
  )
}
