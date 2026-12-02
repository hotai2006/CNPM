import React, { useEffect, useRef, useState } from "react"
import { useLocation, useNavigate } from "react-router-dom"
import {
  ArrowLeftRight,
  BarChart3,
  Bell,
  Clock,
  Film,
  HelpCircle,
  LayoutGrid,
  LogOut,
  Popcorn,
  QrCode,
  Tag,
  Ticket,
  Users,
} from "lucide-react"
import { CgvBrandLogo } from "@/components/shared/CgvBrandLogo"
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn } from "@/lib/utils"

interface WorkspaceSidebarShellProps {
  mode: "ops" | "admin"
  staffName: string
  staffSub: string
  children: React.ReactNode
}

const OPS_NAV = [
  { label: "Tổng quan vận hành", path: "/ops", icon: LayoutGrid },
  { label: "Bán vé", path: "/ops/pos", icon: Ticket },
  { label: "Bắp nước", path: "/ops/concessions", icon: Popcorn },
  { label: "Hoàn vé", path: "/ops/refund", icon: ArrowLeftRight },
  { label: "Giao ca", path: "/ops/shift", icon: Clock },
  { label: "Soát vé QR", path: "/ops/checkin", icon: QrCode },
]

const ADMIN_NAV = [
  { label: "Phim & lịch chiếu", path: "/admin/movies", icon: Film },
  { label: "Phòng chiếu", path: "/admin/rooms", icon: LayoutGrid },
  { label: "Giá vé & ưu đãi", path: "/admin/pricing", icon: Tag },
  { label: "Hội viên & nhân sự", path: "/admin/people", icon: Users },
  { label: "Báo cáo & đối soát", path: "/admin/reports", icon: BarChart3 },
]

export function WorkspaceSidebarShell({
  mode,
  staffName,
  staffSub,
  children,
}: WorkspaceSidebarShellProps) {
  const location = useLocation()
  const navigate = useNavigate()
  const { setRole } = useCgvStore()
  const [helpOpen, setHelpOpen] = useState(false)
  const [staffMenuOpen, setStaffMenuOpen] = useState(false)
  const scrollContainerRef = useRef<HTMLDivElement | null>(null)

  useEffect(() => {
    scrollContainerRef.current?.scrollTo({ top: 0 })
  }, [location.pathname])

  const navItems = mode === "ops" ? OPS_NAV : ADMIN_NAV
  const title = mode === "ops" ? "Không gian vận hành" : "Không gian quản trị"

  return (
    <div className="min-h-screen lg:h-screen lg:overflow-hidden bg-[#F5F6F9] text-[#141620] flex flex-col lg:flex-row">
      {/* Dark Left Sidebar */}
      <aside className="lg:w-[232px] lg:h-full lg:shrink-0 lg:overflow-y-auto bg-[#101117] text-white flex flex-col justify-between p-4">
        <div className="space-y-4">
          <div className="px-1 pt-1">
            <CgvBrandLogo
              subtitle={mode === "ops" ? "WORKSPACE" : "MANAGEMENT"}
              onClick={() => {
                setRole("customer")
                navigate("/")
              }}
            />
          </div>

          <div className="rounded-xl bg-[#1A1D28] p-3 space-y-0.5">
            <p className="text-[9px] font-bold tracking-[0.12em] text-slate-400 uppercase">
              RẠP ĐANG LÀM VIỆC
            </p>
            <p className="text-[13px] font-bold text-white">Hùng Vương Plaza</p>
            <p className="text-[11px] text-slate-400">Quận 5, TP. Hồ Chí Minh</p>
          </div>

          <nav className="flex lg:flex-col gap-1 overflow-x-auto lg:overflow-visible pb-1 lg:pb-0">
            {navItems.map((item) => {
              const Icon = item.icon
              const active = location.pathname === item.path
              return (
                <button
                  key={item.path}
                  type="button"
                  onClick={() => navigate(item.path)}
                  className={cn(
                    "flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-xs font-medium whitespace-nowrap transition-colors cursor-pointer",
                    active
                      ? "bg-[#D92D43] text-white font-semibold shadow-sm"
                      : "text-slate-300 hover:bg-white/6 hover:text-white"
                  )}
                >
                  <Icon className="size-4 shrink-0" />
                  <span>{item.label}</span>
                </button>
              )
            })}
          </nav>
        </div>

        <button
          type="button"
          onClick={() => setHelpOpen(true)}
          className="hidden lg:block text-left rounded-xl bg-[#1A1D28] hover:bg-[#222634] p-3.5 space-y-1 transition-colors cursor-pointer mt-6"
        >
          <p className="inline-flex items-center gap-1.5 text-xs font-bold text-white">
            <HelpCircle className="size-3.5 text-slate-300" />
            Cần hỗ trợ?
          </p>
          <p className="text-[11px] leading-relaxed text-slate-400">
            Hướng dẫn thao tác
            <br />
            &amp; quy định nghiệp vụ
          </p>
        </button>
      </aside>

      {/* Main Content Shell */}
      <div className="flex-1 min-w-0 flex flex-col lg:h-full lg:overflow-hidden">
        <header className="shrink-0 bg-white">
          <div className="h-14 px-5 sm:px-7 flex items-center justify-between gap-4">
            <div className="flex items-center gap-4 sm:gap-5">
              <p className="text-xs font-semibold text-[#1B2030]">{title}</p>
              <span className="hidden sm:inline text-slate-300">·</span>
              <button
                type="button"
                onClick={() => {
                  setRole("customer")
                  navigate("/")
                }}
                className="text-xs font-medium text-[#5E667A] hover:text-[#141620] transition-colors cursor-pointer"
              >
                Trang khách hàng ↗
              </button>
            </div>

            <div className="flex items-center gap-5">
              <span className="hidden sm:inline text-xs font-medium text-slate-500">
                30 / 11 / 2026
              </span>
              <button
                type="button"
                onClick={() => {
                  setRole("manager")
                  navigate("/admin/notifications")
                }}
                title="Xem thông báo & trạng thái hệ thống"
                className={cn(
                  "relative p-1.5 rounded-lg hover:bg-slate-100 text-slate-600 cursor-pointer",
                  location.pathname === "/admin/notifications" && "bg-[#FFF1F3] text-[#D92D43]"
                )}
              >
                <Bell className="size-4" />
                <span className="absolute top-1 right-1 size-1.5 rounded-full bg-[#D92D43]" />
              </button>
              <div className="relative">
                <button
                  type="button"
                  onClick={() => setStaffMenuOpen((o) => !o)}
                  className="text-right leading-tight rounded-lg px-2 py-1 hover:bg-slate-100 transition-colors cursor-pointer"
                >
                  <p className="text-xs font-bold text-[#141620]">{staffName}</p>
                  <p className="text-[10px] text-slate-400">{staffSub}</p>
                </button>
                {staffMenuOpen && (
                  <div className="absolute right-0 mt-1.5 w-36 rounded-xl bg-white p-1.5 shadow-xl z-50 text-xs">
                    <button
                      type="button"
                      onClick={() => {
                        setStaffMenuOpen(false)
                        setRole("customer")
                        navigate("/auth/login")
                      }}
                      className="w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-[#D92D43] hover:bg-rose-50 transition-colors cursor-pointer"
                    >
                      <LogOut className="size-3.5" />
                      Đăng xuất
                    </button>
                  </div>
                )}
              </div>
            </div>
          </div>
        </header>

        <div
          ref={scrollContainerRef}
          className="flex-1 lg:min-h-0 lg:overflow-y-auto"
        >
          <main className="p-5 sm:p-7 pb-24 max-w-[1320px] w-full mx-auto">
            {children}
          </main>
        </div>
      </div>

      <Dialog open={helpOpen} onOpenChange={setHelpOpen}>
        <DialogContent className="bg-white text-[#141620] max-w-md">
          <DialogHeader>
            <DialogTitle>Hướng dẫn thao tác &amp; quy định nghiệp vụ</DialogTitle>
            <DialogDescription className="text-xs text-slate-500">
              Tiêu chuẩn vận hành tại CGV Hùng Vương Plaza
            </DialogDescription>
          </DialogHeader>
          <div className="space-y-2.5 text-xs text-slate-600 leading-relaxed">
            <p>• Kiểm tra giấy tờ tùy thân với khách xem phim nhãn C13, C16, C18 trước khi vào phòng.</p>
            <p>• Hoàn vé chỉ áp dụng trước giờ chiếu tối thiểu 2 giờ và vé chưa qua cổng soát QR.</p>
            <p>• Cuối ca đối chiếu thực đếm tiền mặt và gửi biên bản giao ca cho quản lý phê duyệt.</p>
          </div>
        </DialogContent>
      </Dialog>
    </div>
  )
}
