import { useNavigate } from "react-router-dom"
import { toast } from "sonner"
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog"
import { Button } from "@/components/ui/button"
import { useCgvStore } from "@/context/CgvStoreContext"
import type { SystemModalKind } from "@/types/cgv"
import { cn } from "@/lib/utils"

export interface ModalCardSpec {
  kind: SystemModalKind
  title: string
  badge: string
  tone: "success" | "warning" | "error"
  lines: string[]
  primaryLabel: string
  secondaryLabel: string
  tertiaryLabel?: string
}

export const SYSTEM_MODAL_SPECS: ModalCardSpec[] = [
  {
    kind: "payment-success",
    title: "Thanh toán thành công",
    badge: "✓ HOÀN TẤT",
    tone: "success",
    lines: [
      "Đơn DH20261130-01 đã thanh toán 309.000 đ.",
      "Vé VE-88412 · Ghế D4, D5 · P03 IMAX · 19:45.",
      "Đã cộng +30 điểm vào thẻ CGV-HV-009182.",
    ],
    primaryLabel: "Xem vé QR",
    secondaryLabel: "Đóng",
  },
  {
    kind: "payment-pending",
    title: "Chờ xác nhận giao dịch",
    badge: "◷ ĐANG XỬ LÝ",
    tone: "warning",
    lines: [
      "Hệ thống đang kiểm tra GD-20261130-9012.",
      "Ghế D4, D5 vẫn được tạm giữ.",
      "Nếu đã bị trừ tiền, vui lòng không thanh toán lại.",
    ],
    primaryLabel: "Kiểm tra lại",
    secondaryLabel: "Hủy giữ ghế",
  },
  {
    kind: "payment-error",
    title: "Thanh toán chưa thành công",
    badge: "! ERR-PAY-03",
    tone: "error",
    lines: [
      "Cổng thanh toán chưa xác nhận đơn DH20261130-01.",
      "Có thể do hết thời gian giữ ghế hoặc số dư không đủ.",
      "Kiểm tra trạng thái trước khi thanh toán lại.",
    ],
    primaryLabel: "Thử thanh toán lại",
    secondaryLabel: "Chọn lại ghế",
  },
  {
    kind: "cancel-confirm",
    title: "Xác nhận hủy đơn",
    badge: "! CẦN XÁC NHẬN",
    tone: "warning",
    lines: [
      "Bạn muốn hủy đơn DH20261130-01?",
      "Ghế D4, D5 sẽ được mở bán lại và mã QR bị hủy.",
      "Hoàn 309.000 đ về ví thanh toán trong 24 giờ.",
    ],
    primaryLabel: "Xác nhận hủy",
    secondaryLabel: "Giữ lại vé",
  },
  {
    kind: "age-denied",
    title: "Không đủ điều kiện vào phòng",
    badge: "! KIỂM TRA ĐỘ TUỔI",
    tone: "error",
    lines: [
      "Vé VE-88410 · Lật Mặt 8 · Nhãn C16.",
      "Khách chưa đủ 16 tuổi theo quy định.",
      "Vui lòng hướng dẫn khách đến quầy hỗ trợ.",
    ],
    primaryLabel: "Hướng dẫn đổi vé",
    secondaryLabel: "Đóng",
  },
  {
    kind: "schedule-conflict",
    title: "Xung đột lịch chiếu",
    badge: "! ERR-SCH-01",
    tone: "warning",
    lines: [
      "P03 IMAX · Suất 19:45 – 21:57 bị trùng với",
      "Dune: Phần Hai · 19:00 – 21:46.",
      "Chọn phòng khác hoặc dời giờ chiếu sau 22:00.",
    ],
    primaryLabel: "Đổi phòng / giờ",
    secondaryLabel: "Hủy thao tác",
  },
  {
    kind: "unsaved-changes",
    title: "Bạn có thay đổi chưa lưu",
    badge: "! CHƯA LƯU DỮ LIỆU",
    tone: "warning",
    lines: [
      "Hồ sơ phim Lật Mặt 8 vừa được chỉnh sửa.",
      "Lưu thay đổi trước khi chuyển sang mục khác",
      "để không mất dữ liệu.",
    ],
    primaryLabel: "Lưu thay đổi",
    secondaryLabel: "Không lưu",
    tertiaryLabel: "Hủy",
  },
  {
    kind: "delete-room",
    title: "Xác nhận xóa phòng chiếu",
    badge: "! KHÔNG THỂ HOÀN TÁC",
    tone: "error",
    lines: [
      "Bạn muốn xóa Phòng 04 (4DX)?",
      "Chỉ có thể xóa khi không còn suất chiếu sắp tới.",
      "Thao tác này không thể hoàn tác.",
    ],
    primaryLabel: "Xóa phòng",
    secondaryLabel: "Hủy",
  },
  {
    kind: "email-invalid",
    title: "Email không đúng định dạng",
    badge: "! KIỂM TRA EMAIL",
    tone: "error",
    lines: [
      "Email vừa nhập: minhanh@gmail",
      "Email không đúng định dạng (VD: ten@domain.com).",
      "Nhập email hợp lệ trước khi gửi mã xác thực OTP.",
    ],
    primaryLabel: "Sửa email",
    secondaryLabel: "Quay lại đăng ký",
  },
]

export function SystemModalCardBody({
  spec,
  onPrimary,
  onSecondary,
  onTertiary,
  onCloseX,
}: {
  spec: ModalCardSpec
  onPrimary: () => void
  onSecondary: () => void
  onTertiary?: () => void
  onCloseX?: () => void
}) {
  const bannerStyle =
    spec.tone === "success"
      ? "bg-[#EAF5EE] text-[#1F7A47]"
      : spec.tone === "error"
      ? "bg-[#FFF1F3] text-[#C6283B]"
      : "bg-[#FFF4E4] text-[#A86512]"

  return (
    <div className="rounded-2xl bg-white p-5 shadow-sm text-[#141620]">
      <div className="flex items-start justify-between gap-3">
        <h3 className="text-[15px] font-bold tracking-tight text-[#141620]">
          {spec.title}
        </h3>
        {onCloseX && (
          <button
            type="button"
            onClick={onCloseX}
            className="text-slate-400 hover:text-slate-700 text-sm font-semibold px-1 cursor-pointer"
            aria-label="Đóng"
          >
            ✕
          </button>
        )}
      </div>

      <div
        className={cn(
          "mt-3 rounded-lg px-3 py-1.5 text-[11px] font-bold tracking-wide",
          bannerStyle
        )}
      >
        {spec.badge}
      </div>

      <div className="mt-3.5 space-y-1.5 text-[12.5px] leading-relaxed text-[#475569] min-h-[72px]">
        {spec.lines.map((line, idx) => (
          <p key={idx}>{line}</p>
        ))}
      </div>

      <div className="mt-4 flex items-center gap-2.5">
        <Button
          type="button"
          onClick={onPrimary}
          className="flex-1 h-10 rounded-lg bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
        >
          {spec.primaryLabel}
        </Button>
        <Button
          type="button"
          variant="secondary"
          onClick={onSecondary}
          className={cn(
            "h-10 rounded-lg bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs cursor-pointer",
            spec.tertiaryLabel ? "px-4" : "flex-1"
          )}
        >
          {spec.secondaryLabel}
        </Button>
        {spec.tertiaryLabel && (
          <Button
            type="button"
            variant="secondary"
            onClick={onTertiary}
            className="h-10 rounded-lg bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] font-semibold text-xs px-4 cursor-pointer"
          >
            {spec.tertiaryLabel}
          </Button>
        )}
      </div>
    </div>
  )
}

export function SystemModalsDialog() {
  const { activeModal, setActiveModal, setRole } = useCgvStore()
  const navigate = useNavigate()

  const spec = SYSTEM_MODAL_SPECS.find((item) => item.kind === activeModal)
  if (!spec) return null

  const handlePrimary = () => {
    switch (spec.kind) {
      case "payment-success":
        setActiveModal(null)
        setRole("customer")
        navigate("/tickets")
        break
      case "payment-pending":
        toast.success("Giao dịch GD-20261130-9012 đã được xác nhận!")
        setActiveModal("payment-success")
        break
      case "payment-error":
        toast.info("Đang kết nối lại cổng thanh toán...")
        setActiveModal(null)
        break
      case "cancel-confirm":
        toast.success("Đã hủy đơn DH20261130-01 và hoàn tiền về ví.")
        setActiveModal(null)
        break
      case "age-denied":
        setActiveModal(null)
        setRole("staff")
        navigate("/ops/refund")
        break
      case "schedule-conflict":
        toast.info("Vui lòng chọn khung giờ sau 22:00 hoặc phòng khác.")
        setActiveModal(null)
        break
      case "unsaved-changes":
        toast.success("Đã lưu thay đổi hồ sơ phim.")
        setActiveModal(null)
        break
      case "delete-room":
        toast.success("Đã gửi yêu cầu xóa Phòng 04 (4DX).")
        setActiveModal(null)
        break
      case "email-invalid":
        setActiveModal(null)
        setRole("customer")
        navigate("/auth/register")
        break
    }
  }

  return (
    <Dialog open={!!activeModal} onOpenChange={(open) => !open && setActiveModal(null)}>
      <DialogContent className="p-0 bg-transparent shadow-none max-w-md [&>button]:hidden">
        <DialogHeader className="sr-only">
          <DialogTitle>{spec.title}</DialogTitle>
          <DialogDescription>{spec.lines.join(" ")}</DialogDescription>
        </DialogHeader>
        <SystemModalCardBody
          spec={spec}
          onPrimary={handlePrimary}
          onSecondary={() => setActiveModal(null)}
          onTertiary={() => setActiveModal(null)}
          onCloseX={() => setActiveModal(null)}
        />
      </DialogContent>
    </Dialog>
  )
}
