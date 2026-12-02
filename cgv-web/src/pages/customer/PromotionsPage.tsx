import { useMemo, useState } from "react"
import { useNavigate } from "react-router-dom"
import { ArrowRight, Check, Copy, Search } from "lucide-react"
import { toast } from "sonner"
import { CustomerLayout } from "@/components/layout/CustomerLayout"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Progress } from "@/components/ui/progress"
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn } from "@/lib/utils"

export function PromotionsPage() {
  const navigate = useNavigate()
  const {
    vouchers,
    currentMember,
    toggleSaveVoucher,
    redeemPointsForVoucher,
    setBookingDraft,
  } = useCgvStore()
  const [promoSearch, setPromoSearch] = useState("")
  const [tierFilter, setTierFilter] = useState("ALL")
  const [typeFilter, setTypeFilter] = useState("ALL")
  const [selectedVoucherId, setSelectedVoucherId] = useState<string>(
    vouchers[0]?.id ?? "v01"
  )
  const [redeemChoice, setRedeemChoice] = useState("500")

  const hasActivePromoFilter =
    promoSearch.trim().length > 0 ||
    tierFilter !== "ALL" ||
    typeFilter !== "ALL"

  const displayVouchers = useMemo(() => {
    const q = promoSearch.trim().toLowerCase()
    return vouchers.filter((v) => {
      const matchSearch =
        !q ||
        v.code.toLowerCase().includes(q) ||
        v.badge.toLowerCase().includes(q) ||
        v.title.toLowerCase().includes(q)
      const matchTier =
        tierFilter === "ALL" ||
        (tierFilter === "GOLD" && v.badge.includes("GOLD")) ||
        (tierFilter === "U22" && v.badge.includes("U22"))
      const matchType =
        typeFilter === "ALL" || v.discountType === typeFilter
      return matchSearch && matchTier && matchType
    }).slice(0, 3)
  }, [vouchers, promoSearch, tierFilter, typeFilter])

  const featuredVoucher =
    displayVouchers.find((v) => v.id === selectedVoucherId) ??
    displayVouchers[0] ??
    vouchers[0]
  const pointsAfterRedeem = Math.max(0, currentMember.points - 500)
  const vipPercent = Math.min(
    100,
    Math.round((currentMember.yearlySpend / currentMember.vipThreshold) * 100)
  )
  const remainingForVip = Math.max(
    0,
    currentMember.vipThreshold - currentMember.yearlySpend
  )

  const handleApplyAndBook = () => {
    const code = featuredVoucher?.code ?? "CGV-GOLD-50K"
    setBookingDraft((prev) => ({
      ...prev,
      voucherCode: code,
    }))
    toast.success(`Đã chọn mã ${code} cho đơn đặt vé tiếp theo.`)
    navigate("/booking/sc101/seats")
  }

  const handleCopyCode = async (code: string) => {
    try {
      await navigator.clipboard?.writeText(code)
    } catch {
      // ignore clipboard permission errors in sandboxed iframes
    }
    toast.success(`Đã sao chép mã ${code}`)
  }

  const handleConfirmRedeem = () => {
    if (redeemPointsForVoucher(500)) {
      toast.success("Đổi 500 điểm thành công! Voucher mới đã lưu vào tài khoản.")
    } else {
      toast.error("Điểm tích lũy khả dụng chưa đủ 500 điểm.")
    }
  }

  return (
    <CustomerLayout>
      <div className="space-y-6">
        {/* Crimson Promo Banner */}
        <section className="cgv-promo-banner rounded-[20px] p-6 sm:p-9 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
          <div className="space-y-2">
            <p className="text-[10px] font-bold tracking-[0.16em] text-rose-200/80 uppercase">
              THÊM ƯU ĐÃI. THÊM TRẢI NGHIỆM.
            </p>
            <h1 className="text-3xl sm:text-4xl font-extrabold tracking-tight text-white leading-tight">
              Một tấm vé.
              <br />
              Nhiều đặc quyền.
            </h1>
          </div>
          <div className="sm:text-right">
            <p className="text-4xl sm:text-5xl font-extrabold tracking-tight text-white">
              50K
            </p>
            <p className="text-[11px] font-bold tracking-[0.12em] text-rose-200/80 uppercase mt-1">
              DÀNH CHO HỘI VIÊN GOLD
            </p>
          </div>
        </section>

        {/* Offers Header & Filters matching Figma */}
        <div className="space-y-4">
          <h2 className="text-xl sm:text-2xl font-bold tracking-tight text-white">
            Ưu đãi dành cho bạn
          </h2>
          <div
            className={cn(
              "grid grid-cols-1 gap-3 items-center",
              hasActivePromoFilter
                ? "md:grid-cols-[1.2fr_1fr_1fr_auto]"
                : "md:grid-cols-[1.35fr_1fr_1fr]"
            )}
          >
            <div className="relative">
              <Input
                value={promoSearch}
                onChange={(e) => setPromoSearch(e.target.value)}
                placeholder="Tìm chương trình ưu đãi / mã voucher..."
                className="h-10 bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-9 placeholder:text-slate-500"
              />
              <Search className="size-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
            </div>
            <Select value={tierFilter} onValueChange={setTierFilter}>
              <SelectTrigger className="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-3">
                <SelectValue />
              </SelectTrigger>
              <SelectContent className="bg-[#1B1D27] text-white">
                <SelectItem value="ALL">Hạng áp dụng: Tất cả</SelectItem>
                <SelectItem value="GOLD">Gold / VIP</SelectItem>
                <SelectItem value="U22">U22</SelectItem>
              </SelectContent>
            </Select>
            <Select value={typeFilter} onValueChange={setTypeFilter}>
              <SelectTrigger className="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-3">
                <SelectValue />
              </SelectTrigger>
              <SelectContent className="bg-[#1B1D27] text-white">
                <SelectItem value="ALL">Loại ưu đãi: Tất cả</SelectItem>
                <SelectItem value="fixed">Giảm tiền trực tiếp</SelectItem>
                <SelectItem value="percent">Giảm phần trăm</SelectItem>
              </SelectContent>
            </Select>
            {hasActivePromoFilter && (
              <Button
                type="button"
                variant="secondary"
                onClick={() => {
                  setPromoSearch("")
                  setTierFilter("ALL")
                  setTypeFilter("ALL")
                }}
                className="h-10 px-5 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-slate-200 text-xs font-semibold cursor-pointer"
              >
                Xóa lọc
              </Button>
            )}
          </div>
        </div>

        {/* 3 Voucher Cards */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          {displayVouchers.map((voucher) => {
            const isSelected = voucher.id === featuredVoucher?.id
            const isExpiringSoon = voucher.expiryDate === "15/12/2026"
            const isOutOfUses = voucher.remainingUses <= 0
            return (
              <div
                key={voucher.id}
                role="button"
                tabIndex={0}
                onClick={() => setSelectedVoucherId(voucher.id)}
                onKeyDown={(e) => {
                  if (e.key === "Enter" || e.key === " ") {
                    e.preventDefault()
                    setSelectedVoucherId(voucher.id)
                  }
                }}
                className={cn(
                  "rounded-[18px] p-5 flex flex-col justify-between gap-5 transition-all cursor-pointer text-left",
                  isSelected
                    ? "bg-[#22171D] border border-red-500/40"
                    : "bg-[#141620] border border-transparent hover:bg-[#191C28]"
                )}
              >
                <div className="flex items-center justify-between gap-2 min-h-[20px]">
                  <p className="text-[10px] font-bold tracking-[0.1em] text-slate-400 uppercase">
                    {voucher.badge}
                  </p>
                  <div className="flex items-center gap-1.5">
                    {isExpiringSoon && (
                      <span className="inline-flex rounded-full bg-amber-500/15 text-amber-300 border border-amber-500/25 px-2 py-0.5 text-[10px] font-semibold">
                        Sắp hết hạn
                      </span>
                    )}
                    {isOutOfUses && (
                      <span className="inline-flex rounded-full bg-white/10 text-slate-400 px-2 py-0.5 text-[10px] font-semibold">
                        Hết lượt
                      </span>
                    )}
                    {isSelected && (
                      <span className="inline-flex rounded-full bg-red-500/20 text-rose-300 border border-red-500/30 px-2 py-0.5 text-[10px] font-semibold">
                        Đang xem
                      </span>
                    )}
                  </div>
                </div>
                <div className="space-y-1.5">
                  <p className="text-3xl font-extrabold tracking-tight text-white">
                    {voucher.discountDisplay}
                  </p>
                  <p className="text-xs text-slate-400">
                    Hạn dùng {voucher.expiryDate}
                  </p>
                </div>

                <div className="pt-3 flex items-center justify-between">
                  <span className="text-xs font-bold tracking-wider text-white">
                    {voucher.code}
                  </span>
                  <button
                    type="button"
                    onClick={(e) => {
                      e.stopPropagation()
                      toggleSaveVoucher(voucher.id)
                      toast.success(
                        voucher.saved
                          ? `Đã bỏ lưu ${voucher.code}`
                          : `Đã lưu mã ${voucher.code}`
                      )
                    }}
                    className={cn(
                      "text-xs font-semibold cursor-pointer",
                      voucher.saved
                        ? "text-emerald-400"
                        : "text-[#E6495E] hover:underline"
                    )}
                  >
                    {voucher.saved ? "Đã lưu ✓" : "Lưu mã +"}
                  </button>
                </div>
              </div>
            )
          })}
        </div>

        {/* Bottom 2-Column Details + Point Exchange */}
        <div className="grid grid-cols-1 lg:grid-cols-[1.5fr_1fr] gap-5 items-stretch">
          <div className="rounded-[18px] bg-[#141620] p-6 flex flex-col justify-between gap-5">
            <div className="space-y-4">
              <div>
                <h3 className="text-lg font-bold text-white">
                  {featuredVoucher?.id === "v01"
                    ? "Dành riêng cho hội viên Gold / VIP"
                    : featuredVoucher?.title ?? "Chi tiết ưu đãi"}
                </h3>
                <p className="text-xs text-slate-400 mt-1">
                  {featuredVoucher?.code} · Hạn dùng {featuredVoucher?.expiryDate} · Còn{" "}
                  {featuredVoucher?.remainingUses ?? 1} lượt sử dụng
                </p>
              </div>

              <div className="space-y-2.5 text-xs text-slate-300">
                {(featuredVoucher?.rules ?? []).map((rule, idx) => (
                  <div key={idx} className="flex items-start gap-2.5">
                    <Check className="size-3.5 text-emerald-400 mt-0.5 shrink-0" />
                    <span>{rule}</span>
                  </div>
                ))}
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              {featuredVoucher?.saved ? (
                <Button
                  type="button"
                  variant="secondary"
                  onClick={() => handleCopyCode(featuredVoucher.code)}
                  className="w-full h-10 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-slate-200 font-semibold text-xs cursor-pointer"
                >
                  <Copy className="size-3.5 mr-1.5" />
                  Sao chép mã
                </Button>
              ) : (
                <Button
                  type="button"
                  variant="secondary"
                  onClick={() => {
                    if (featuredVoucher) {
                      toggleSaveVoucher(featuredVoucher.id)
                      toast.success(`Đã lưu ${featuredVoucher.code} vào ví voucher`)
                    }
                  }}
                  className="w-full h-10 rounded-xl bg-[#1B1D27] hover:bg-[#242733] text-slate-200 font-semibold text-xs cursor-pointer"
                >
                  Lưu mã vào ví voucher
                </Button>
              )}
              <Button
                type="button"
                onClick={handleApplyAndBook}
                className="w-full h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
              >
                Áp dụng đặt vé ngay
                <ArrowRight className="size-3.5 ml-1.5" />
              </Button>
            </div>
          </div>

          <div className="rounded-[18px] bg-[#141620] p-6 flex flex-col justify-between gap-5">
            <div className="space-y-4">
              <h3 className="text-lg font-bold text-white">
                Đổi điểm. Nhận niềm vui.
              </h3>
              <div className="flex items-baseline gap-2">
                <span className="text-4xl font-extrabold text-[#E8C989] tabular-nums">
                  {currentMember.points.toLocaleString("vi-VN")}
                </span>
                <span className="text-xs text-slate-400">điểm khả dụng</span>
              </div>
              <div className="space-y-1 text-xs text-slate-300">
                <p className="font-semibold text-white">
                  500 điểm → Voucher 50.000 đ
                </p>
                <p className="text-slate-400">
                  Sau khi đổi còn {pointsAfterRedeem.toLocaleString("vi-VN")} điểm.
                </p>
              </div>
              <Select value={redeemChoice} onValueChange={setRedeemChoice}>
                <SelectTrigger className="h-10 bg-[#1B1D27] text-white rounded-xl text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent className="bg-[#1B1D27] text-white">
                  <SelectItem value="500">Voucher 50.000 đ (500 điểm)</SelectItem>
                  <SelectItem value="1000">Voucher 100.000 đ (1.000 điểm)</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <Button
              type="button"
              onClick={handleConfirmRedeem}
              className="w-full h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
            >
              Xác nhận đổi điểm
            </Button>
          </div>
        </div>

        {/* Tier Benefits Table matching Figma */}
        <div className="rounded-[18px] bg-[#141620] p-6 space-y-5">
          <div className="space-y-3 border-b border-white/[0.06] pb-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <h3 className="text-lg font-bold text-white">
                Quyền lợi hạng thẻ hội viên
              </h3>
              <span className="text-xs font-bold text-[#E8C989] tabular-nums">
                {vipPercent}% lên VIP · {currentMember.points.toLocaleString("vi-VN")} điểm
              </span>
            </div>

            <div className="space-y-2">
              <Progress
                value={vipPercent}
                className="h-2 bg-[#242733] [&>[data-slot=progress-indicator]]:bg-gradient-to-r [&>[data-slot=progress-indicator]]:from-[#C89D4E] [&>[data-slot=progress-indicator]]:to-[#E9C97A]"
              />
              <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400 tabular-nums">
                <span>
                  Chi tiêu 2026: {currentMember.yearlySpend.toLocaleString("vi-VN")} /{" "}
                  {currentMember.vipThreshold.toLocaleString("vi-VN")} đ
                </span>
                <span>
                  Còn{" "}
                  <span className="font-semibold text-slate-200">
                    {remainingForVip.toLocaleString("vi-VN")} đ
                  </span>{" "}
                  lên hạng VIP
                </span>
              </div>
            </div>
          </div>

          <div className="grid grid-cols-4 gap-3 text-xs pb-1 text-slate-400 font-semibold">
            <span>Hạng thẻ</span>
            <span>Điều kiện chi tiêu năm</span>
            <span>Tích điểm</span>
            <span>Đặc quyền chính</span>
          </div>
          <div className="space-y-3 text-xs text-slate-300">
            <div className="grid grid-cols-4 gap-3 items-center">
              <span className="font-semibold text-white">Member</span>
              <span>&lt; 4.000.000 đ</span>
              <span>5% giá vé</span>
              <span>Quà sinh nhật bắp nước</span>
            </div>
            <div className="grid grid-cols-4 gap-3 items-center">
              <div className="flex flex-wrap items-center gap-2">
                <span className="font-semibold text-[#E8C989]">Gold</span>
                <span className="inline-flex rounded-full bg-[#E8C989]/15 text-[#E8C989] border border-[#E8C989]/30 px-2 py-0.5 text-[10px] font-semibold">
                  Hạng hiện tại
                </span>
              </div>
              <span>4.000.000 – 10.000.000 đ</span>
              <span>7% giá vé</span>
              <span>2 vé 2D miễn phí / năm</span>
            </div>
            <div className="grid grid-cols-4 gap-3 items-center">
              <span className="font-semibold text-white">VIP</span>
              <span>≥ 10.000.000 đ</span>
              <span>10% giá vé</span>
              <span>Ưu tiên quầy VIP &amp; 4 vé</span>
            </div>
          </div>
        </div>

        <button
          type="button"
          onClick={() => navigate("/tickets")}
          className="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-white transition-colors cursor-pointer"
        >
          Xem lịch sử tích điểm
          <ArrowRight className="size-3.5" />
        </button>
      </div>
    </CustomerLayout>
  )
}
