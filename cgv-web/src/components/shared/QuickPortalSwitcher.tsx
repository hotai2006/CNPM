import { useState } from "react"
import { useLocation, useNavigate } from "react-router-dom"
import { ChevronDown, Layers, Monitor, ShieldCheck, User } from "lucide-react"
import { Button } from "@/components/ui/button"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn } from "@/lib/utils"

const SCREEN_DIRECTORY = [
  {
    group: "01 KHÁCH HÀNG",
    role: "customer" as const,
    items: [
      { label: "Đăng nhập", path: "/auth/login" },
      { label: "Đăng ký & OTP", path: "/auth/register" },
      { label: "Đặt lại mật khẩu", path: "/auth/forgot-password" },
      { label: "Trang chủ / Khám phá", path: "/" },
      { label: "Chi tiết phim & Suất chiếu", path: "/movie/ph01" },
      { label: "Chọn ghế & Combo", path: "/booking/sc101/seats" },
      { label: "Thanh toán QR", path: "/booking/sc101/payment" },
      { label: "Vé của tôi & Thẻ Gold", path: "/tickets" },
      { label: "Ưu đãi & Đổi điểm", path: "/promotions" },
    ],
  },
  {
    group: "02 VẬN HÀNH",
    role: "staff" as const,
    items: [
      { label: "21 · Tổng quan vận hành", path: "/ops" },
      { label: "Bán vé tại quầy (POS)", path: "/ops/pos" },
      { label: "Quầy bắp nước (F&B)", path: "/ops/concessions" },
      { label: "Hoàn vé có kiểm soát", path: "/ops/refund" },
      { label: "Bàn giao ca", path: "/ops/shift" },
      { label: "Soát vé QR (14 / 14b)", path: "/ops/checkin" },
    ],
  },
  {
    group: "03 QUẢN TRỊ",
    role: "manager" as const,
    items: [
      { label: "Phim & lịch chiếu", path: "/admin/movies" },
      { label: "Phòng chiếu & Sơ đồ ghế", path: "/admin/rooms" },
      { label: "Giá vé & ưu đãi", path: "/admin/pricing" },
      { label: "Hội viên & nhân sự", path: "/admin/people" },
      { label: "Báo cáo & đối soát", path: "/admin/reports" },
      { label: "Thông báo & Trạng thái (9)", path: "/admin/notifications" },
    ],
  },
]

export function QuickPortalSwitcher() {
  const [open, setOpen] = useState(false)
  const navigate = useNavigate()
  const location = useLocation()
  const { setRole } = useCgvStore()

  const currentPortal = location.pathname.startsWith("/ops")
    ? "02 VẬN HÀNH"
    : location.pathname.startsWith("/admin")
    ? "03 QUẢN TRỊ"
    : "01 KHÁCH HÀNG"

  return (
    <div className="sticky top-0 z-50 h-9 bg-[#090A10] text-white px-4 flex items-center justify-between">
      <div className="flex items-center gap-2 text-[11px] text-slate-400">
        <span className="inline-block size-2 rounded-full bg-[#D92D43]" />
        <span className="font-bold tracking-wider text-slate-200 hidden sm:inline">
          CGV CINEMAS · UI PROTOTYPE
        </span>
        <span className="text-slate-600 hidden md:inline">|</span>
        <span className="hidden md:inline text-slate-400">{currentPortal}</span>
      </div>

      <div className="flex items-center gap-1">
        <Button
          size="xs"
          variant="ghost"
          onClick={() => {
            setRole("customer")
            navigate("/")
            setOpen(false)
          }}
          className={cn(
            "rounded-full text-[11px] h-6 px-2.5 cursor-pointer",
            currentPortal === "01 KHÁCH HÀNG"
              ? "bg-[#D92D43] text-white hover:bg-[#D92D43]"
              : "text-slate-300 hover:text-white hover:bg-white/10"
          )}
        >
          <User className="size-3 mr-1" />
          Khách hàng
        </Button>
        <Button
          size="xs"
          variant="ghost"
          onClick={() => {
            setRole("staff")
            navigate("/ops")
            setOpen(false)
          }}
          className={cn(
            "rounded-full text-[11px] h-6 px-2.5 cursor-pointer",
            currentPortal === "02 VẬN HÀNH"
              ? "bg-[#D92D43] text-white hover:bg-[#D92D43]"
              : "text-slate-300 hover:text-white hover:bg-white/10"
          )}
        >
          <Monitor className="size-3 mr-1" />
          Vận hành
        </Button>
        <Button
          size="xs"
          variant="ghost"
          onClick={() => {
            setRole("manager")
            navigate("/admin/movies")
            setOpen(false)
          }}
          className={cn(
            "rounded-full text-[11px] h-6 px-2.5 cursor-pointer",
            currentPortal === "03 QUẢN TRỊ"
              ? "bg-[#D92D43] text-white hover:bg-[#D92D43]"
              : "text-slate-300 hover:text-white hover:bg-white/10"
          )}
        >
          <ShieldCheck className="size-3 mr-1" />
          Quản trị
        </Button>
        <div className="h-3.5 w-px bg-white/15 mx-1" />
        <Button
          size="xs"
          variant="ghost"
          onClick={() => setOpen((v) => !v)}
          className="rounded-full text-[11px] h-6 px-2.5 text-slate-200 hover:text-white hover:bg-white/10 cursor-pointer"
        >
          <Layers className="size-3 mr-1" />
          22 Màn hình
          <ChevronDown
            className={cn("size-3 ml-1 transition-transform", open && "rotate-180")}
          />
        </Button>
      </div>

      {open && (
        <div className="fixed top-10 right-4 z-50 w-[340px] sm:w-[460px] rounded-2xl bg-[#101117]/98 backdrop-blur-xl p-4 text-white shadow-2xl">
          <div className="flex items-center justify-between pb-3">
            <div>
              <p className="text-[11px] font-bold tracking-widest text-[#D92D43]">
                CGV DESIGN SYSTEM · 22 SCREENS
              </p>
              <p className="text-xs text-slate-400">
                Chọn màn hình để xem trực tiếp
              </p>
            </div>
            <button
              type="button"
              onClick={() => setOpen(false)}
              className="text-slate-400 hover:text-white text-xs px-2 py-1 rounded-md hover:bg-white/10 cursor-pointer"
            >
              Đóng
            </button>
          </div>

          <div className="mt-3 space-y-3 max-h-[70vh] overflow-y-auto pr-1">
            {SCREEN_DIRECTORY.map((section) => (
              <div key={section.group}>
                <p className="text-[10px] font-bold tracking-wider text-slate-400 mb-1.5">
                  {section.group}
                </p>
                <div className="grid grid-cols-2 gap-1.5">
                  {section.items.map((item) => {
                    const active = location.pathname === item.path
                    return (
                      <button
                        key={item.path}
                        type="button"
                        onClick={() => {
                          setRole(section.role)
                          navigate(item.path)
                          setOpen(false)
                        }}
                        className={cn(
                          "text-left px-2.5 py-1.5 rounded-lg text-xs transition-colors cursor-pointer truncate",
                          active
                            ? "bg-[#D92D43] text-white font-semibold"
                            : "bg-white/5 text-slate-200 hover:bg-white/12"
                        )}
                      >
                        {item.label}
                      </button>
                    )
                  })}
                </div>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  )
}
