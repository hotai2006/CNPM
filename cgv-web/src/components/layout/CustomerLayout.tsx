import React, { useEffect, useRef, useState } from "react"
import { useLocation, useNavigate } from "react-router-dom"
import { ArrowUpRight, HelpCircle, LogOut, MapPin, User } from "lucide-react"
import { toast } from "sonner"
import { CgvBrandLogo } from "@/components/shared/CgvBrandLogo"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn } from "@/lib/utils"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog"

const NAV_ITEMS = [
  {
    label: "Khám phá",
    path: "/",
    match: (p: string, navTab?: string) =>
      p === "/" || (p.startsWith("/movie") && navTab !== "schedule"),
  },
  {
    label: "Lịch chiếu",
    path: "/movie/ph01",
    match: (p: string, navTab?: string) =>
      p.startsWith("/booking") || (p.startsWith("/movie") && navTab === "schedule"),
  },
  { label: "Vé của tôi", path: "/tickets", match: (p: string) => p === "/tickets" },
  { label: "Ưu đãi", path: "/promotions", match: (p: string) => p === "/promotions" },
]

export function CustomerLayout({
  children,
  topBanner,
}: {
  children: React.ReactNode
  topBanner?: React.ReactNode
}) {
  const location = useLocation()
  const navigate = useNavigate()
  const { currentMember, setRole, updateMember } = useCgvStore()
  const navTab = (location.state as { navTab?: string } | null)?.navTab
  const navRef = useRef<HTMLElement | null>(null)
  const itemRefs = useRef<(HTMLButtonElement | null)[]>([])
  const [indicator, setIndicator] = useState<{ left: number; width: number }>({
    left: 0,
    width: 0,
  })
  const [city, setCity] = useState("TP. Hồ Chí Minh")
  const [cityOpen, setCityOpen] = useState(false)
  const [accountMenuOpen, setAccountMenuOpen] = useState(false)
  const [memberProfileOpen, setMemberProfileOpen] = useState(false)
  const [memberName, setMemberName] = useState(currentMember.name)
  const [memberEmail, setMemberEmail] = useState(currentMember.email)

  const activeIdx = NAV_ITEMS.findIndex((item) => item.match(location.pathname, navTab))

  useEffect(() => {
    const el = activeIdx >= 0 ? itemRefs.current[activeIdx] : null
    if (el) {
      setIndicator({ left: el.offsetLeft, width: el.offsetWidth })
    } else {
      setIndicator({ left: 0, width: 0 })
    }
  }, [activeIdx, location.pathname, navTab])

  return (
    <div className="dark min-h-screen bg-[#0E0F16] text-slate-100 flex flex-col">
      <header className="sticky top-0 z-30 bg-[#101117]/95 backdrop-blur-md">
        <div className="mx-auto max-w-[1200px] px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
          <div className="flex items-center gap-8">
            <CgvBrandLogo subtitle="CINEMAS" onClick={() => navigate("/")} />
            <nav ref={navRef} className="relative hidden md:flex items-center gap-6 h-16">
              {NAV_ITEMS.map((item, idx) => {
                const isActive = idx === activeIdx
                return (
                  <button
                    key={item.label}
                    ref={(el) => {
                      itemRefs.current[idx] = el
                    }}
                    type="button"
                    onClick={() =>
                      navigate(
                        item.path,
                        item.label === "Lịch chiếu"
                          ? { state: { navTab: "schedule" } }
                          : undefined
                      )
                    }
                    className={cn(
                      "relative h-full inline-flex items-center text-[13px] font-medium transition-colors cursor-pointer",
                      isActive ? "text-white font-semibold" : "text-slate-400 hover:text-slate-200"
                    )}
                  >
                    {item.label}
                  </button>
                )
              })}
              {indicator.width > 0 && (
                <span
                  aria-hidden="true"
                  style={{
                    transform: `translateX(${indicator.left}px)`,
                    width: `${indicator.width}px`,
                  }}
                  className="pointer-events-none absolute bottom-0 left-0 h-[2.5px] rounded-full bg-[#D92D43] transition-all duration-300 ease-out"
                />
              )}
            </nav>
          </div>

          <div className="flex items-center gap-6">
            <button
              type="button"
              onClick={() => setCityOpen(true)}
              className="hidden sm:inline-flex items-center gap-1.5 px-2 py-1.5 text-[13px] font-normal text-[#ADB2C2] hover:text-white transition-colors cursor-pointer"
            >
              <MapPin className="size-3.5 text-slate-400" />
              <span>{city}</span>
              <span className="text-[10px] leading-none text-slate-400">▾</span>
            </button>

            <div className="relative">
              <button
                type="button"
                onClick={() => setAccountMenuOpen((o) => !o)}
                className="inline-flex items-center gap-5 rounded-full bg-[#1B1D27] hover:bg-[#232634] h-11 px-5 text-sm transition-colors cursor-pointer"
              >
                <span className="font-medium text-[#F8F9FC] text-[14px]">
                  {currentMember.name.split(" ").slice(-2).join(" ")}
                </span>
                <span className="text-[11px] font-bold tracking-[0.06em] text-[#E8C989] uppercase">
                  {currentMember.tier === "Gold Member"
                    ? "GOLD"
                    : currentMember.tier.toUpperCase()}
                </span>
                <span
                  className={cn(
                    "text-[10px] leading-none text-[#ADB2C2] transition-transform",
                    accountMenuOpen && "rotate-180"
                  )}
                >
                  ▾
                </span>
              </button>

              {accountMenuOpen && (
                <div className="absolute right-0 mt-2 w-52 rounded-xl bg-[#141620] p-1.5 shadow-2xl z-50">
                  <button
                    type="button"
                    onClick={() => {
                      setAccountMenuOpen(false)
                      setMemberName(currentMember.name)
                      setMemberEmail(currentMember.email)
                      setMemberProfileOpen(true)
                    }}
                    className="w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs text-slate-200 hover:bg-white/8 transition-colors cursor-pointer"
                  >
                    <User className="size-3.5 text-slate-400" />
                    Hồ sơ hội viên
                  </button>
                  <button
                    type="button"
                    onClick={() => {
                      setAccountMenuOpen(false)
                      setRole("staff")
                      navigate("/ops")
                    }}
                    className="w-full flex items-center justify-between rounded-lg px-3 py-2 text-xs text-slate-200 hover:bg-white/8 transition-colors cursor-pointer"
                  >
                    <span>Vận hành rạp</span>
                    <ArrowUpRight className="size-3.5 text-slate-400" />
                  </button>
                  <div className="my-1 h-px bg-white/10" />
                  <button
                    type="button"
                    onClick={() => {
                      setAccountMenuOpen(false)
                      setRole("customer")
                      navigate("/auth/login")
                    }}
                    className="w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs text-[#FF6B7D] hover:bg-white/8 transition-colors cursor-pointer"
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

      {topBanner}

      <main
        className={cn(
          "flex-1 mx-auto w-full max-w-[1200px] px-4 sm:px-6 pb-20",
          topBanner ? "pt-2" : "py-6"
        )}
      >
        {children}
      </main>

      <footer className="bg-[#101117]/80 py-5 px-4 sm:px-6">
        <div className="mx-auto max-w-[1200px] flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
          <div className="flex items-center gap-3">
            <span className="font-extrabold tracking-tight text-white">
              CGV <span className="font-semibold text-slate-400">CINEMAS</span>
            </span>
            <span>Điện ảnh kết nối mọi cảm xúc.</span>
          </div>
          <div className="flex items-center gap-4 text-slate-500">
            <span>Ảnh phim mang tính minh họa · Hỗ trợ 1900 6017</span>
            <button
              type="button"
              onClick={() =>
                toast.info("Tổng đài hỗ trợ khách hàng CGV: 1900 6017 (08:00 – 22:00)")
              }
              className="inline-flex items-center gap-1 text-slate-300 hover:text-white transition-colors cursor-pointer"
            >
              <HelpCircle className="size-3.5" />
              Trợ giúp
            </button>
          </div>
        </div>
      </footer>

      <Dialog open={cityOpen} onOpenChange={setCityOpen}>
        <DialogContent className="bg-[#141620] text-white max-w-xs">
          <DialogHeader>
            <DialogTitle className="text-base">Chọn khu vực rạp</DialogTitle>
            <DialogDescription className="text-slate-400 text-xs">
              Cụm rạp sẽ hiển thị suất chiếu theo thành phố bạn chọn.
            </DialogDescription>
          </DialogHeader>
          <div className="grid gap-2 mt-2">
            {["TP. Hồ Chí Minh", "Hà Nội", "Đà Nẵng", "Cần Thơ"].map((c) => (
              <button
                key={c}
                type="button"
                onClick={() => {
                  setCity(c)
                  setCityOpen(false)
                }}
                className={cn(
                  "text-left px-3 py-2 rounded-lg text-sm transition-colors cursor-pointer",
                  city === c
                    ? "bg-[#D92D43]/15 text-white font-semibold"
                    : "bg-[#1B1D27] text-slate-300 hover:bg-[#242733]"
                )}
              >
                {c}
              </button>
            ))}
          </div>
        </DialogContent>
      </Dialog>

      <Dialog open={memberProfileOpen} onOpenChange={setMemberProfileOpen}>
        <DialogContent className="bg-[#141620] text-white max-w-md">
          <DialogHeader>
            <DialogTitle>Hồ sơ hội viên</DialogTitle>
            <DialogDescription className="text-slate-400 text-xs">
              Mã thẻ: {currentMember.cardCode} · Hạng {currentMember.tier} ·{" "}
              {currentMember.points.toLocaleString("vi-VN")} điểm tích lũy
            </DialogDescription>
          </DialogHeader>
          <div className="space-y-3 mt-2">
            <div className="space-y-1.5">
              <Label className="text-xs text-slate-300">Họ và tên</Label>
              <Input
                value={memberName}
                onChange={(e) => setMemberName(e.target.value)}
                className="bg-[#1B1D27] text-white"
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs text-slate-300">Email</Label>
              <Input
                value={memberEmail}
                onChange={(e) => setMemberEmail(e.target.value)}
                className="bg-[#1B1D27] text-white"
              />
            </div>
            <div className="flex gap-2.5 pt-1">
              <Button
                type="button"
                onClick={() => {
                  updateMember({
                    ...currentMember,
                    name: memberName.trim() || currentMember.name,
                    email: memberEmail.trim() || currentMember.email,
                  })
                  setMemberProfileOpen(false)
                  toast.success("Đã cập nhật hồ sơ hội viên.")
                }}
                className="flex-1 bg-[#D92D43] hover:bg-[#be2438] text-white cursor-pointer"
              >
                Lưu thay đổi
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => {
                  setMemberProfileOpen(false)
                  navigate("/promotions")
                }}
                className="bg-[#1B1D27] hover:bg-[#242733] text-slate-200 cursor-pointer"
              >
                Đặc quyền Gold
              </Button>
            </div>
          </div>
        </DialogContent>
      </Dialog>
    </div>
  )
}
