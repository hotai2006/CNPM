import React, { useEffect, useState } from "react"
import { useNavigate } from "react-router-dom"
import { toast } from "sonner"
import { ArrowLeft, ArrowRight, Eye, EyeOff, HelpCircle } from "lucide-react"
import { CgvBrandLogo } from "@/components/shared/CgvBrandLogo"
import { Button } from "@/components/ui/button"
import { Checkbox } from "@/components/ui/checkbox"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import {
  InputOTP,
  InputOTPGroup,
  InputOTPSlot,
} from "@/components/ui/input-otp"
import { useCgvStore } from "@/context/CgvStoreContext"

function AuthShell({
  heroTitle,
  heroSubtitle,
  children,
}: {
  heroTitle: React.ReactNode
  heroSubtitle: React.ReactNode
  children: React.ReactNode
}) {
  const navigate = useNavigate()

  return (
    <div className="dark min-h-screen bg-[#0E0F16] text-slate-100 flex flex-col">
      <header className="h-16 bg-[#101117]">
        <div className="mx-auto max-w-[1200px] h-full px-4 sm:px-6 flex items-center justify-between">
          <CgvBrandLogo subtitle="CINEMAS" onClick={() => navigate("/")} />
          <div className="flex items-center gap-5 text-xs text-slate-400">
            <button
              type="button"
              onClick={() => navigate("/")}
              className="inline-flex items-center gap-1.5 hover:text-white transition-colors cursor-pointer"
            >
              <ArrowLeft className="size-3.5" />
              Về trang chủ
            </button>
          </div>
        </div>
      </header>

      <div className="flex-1 flex items-center justify-center p-4 sm:p-8 pb-10">
        <div className="w-full max-w-[1060px] rounded-[24px] bg-[#141620] overflow-hidden shadow-2xl grid grid-cols-1 lg:grid-cols-[1.05fr_1fr] items-stretch">
          {/* Left Hero Artwork Card */}
          <div className="relative min-h-[360px] lg:min-h-[580px] overflow-hidden bg-[#101117] flex flex-col justify-between p-6 sm:p-8">
            <img
              src="/images/dune-poster.jpg"
              alt="The Cinema Is Yours"
              className="absolute inset-0 w-full h-full object-cover object-center opacity-85"
            />
            <div className="absolute inset-0 bg-gradient-to-t from-[#0B0C12] via-[#0B0C12]/35 to-[#0B0C12]/55" />

            <div className="relative z-10">
              <span className="inline-flex items-center rounded-full bg-[#1B1D27]/90 px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-200 uppercase">
                THE CINEMA IS YOURS
              </span>
            </div>

            <div className="relative z-10 max-w-sm space-y-3">
              <h1 className="text-2xl sm:text-[32px] font-extrabold leading-[1.15] tracking-tight text-white">
                {heroTitle}
              </h1>
              <p className="text-xs sm:text-[13px] leading-relaxed text-slate-300/90">
                {heroSubtitle}
              </p>
            </div>
          </div>

          {/* Right Form */}
          <div className="flex flex-col justify-center p-6 sm:p-8 lg:p-10">{children}</div>
        </div>
      </div>

      <footer className="bg-[#101117]/80 py-4 px-4 sm:px-6">
        <div className="mx-auto max-w-[1200px] flex items-center justify-between text-xs text-slate-400">
          <span>CGV CINEMAS · Hỗ trợ 1900 6017</span>
          <button
            type="button"
            onClick={() => toast.info("Tổng đài hỗ trợ CGV: 1900 6017 (08:00 – 22:00)")}
            className="inline-flex items-center gap-1.5 text-slate-300 hover:text-white transition-colors cursor-pointer"
          >
            <HelpCircle className="size-3.5" />
            Trợ giúp
          </button>
        </div>
      </footer>
    </div>
  )
}

export function LoginPage() {
  const navigate = useNavigate()
  const { setRole } = useCgvStore()
  const [identifier, setIdentifier] = useState("0909123456")
  const [password, setPassword] = useState("cgv2026demo")
  const [showPassword, setShowPassword] = useState(false)
  const [remember, setRemember] = useState(true)

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    if (!identifier.trim() || !password.trim()) {
      toast.error("Vui lòng nhập đầy đủ tài khoản và mật khẩu.")
      return
    }
    const clean = identifier.trim().toUpperCase()
    if (clean.startsWith("NV")) {
      setRole("staff")
      toast.success("Đã đăng nhập Không gian vận hành — Trần Hùng (Ca tối)")
      navigate("/ops")
    } else if (clean.startsWith("QL")) {
      setRole("manager")
      toast.success("Đã đăng nhập Không gian quản trị — Phạm Tuấn (Quản lý rạp)")
      navigate("/admin/movies")
    } else {
      setRole("customer")
      toast.success("Chào mừng Minh Anh (Gold Member) quay trở lại!")
      navigate("/")
    }
  }

  return (
    <AuthShell
      heroTitle={
        <>
          Mỗi bộ phim,
          <br />
          một cảm xúc mới.
        </>
      }
      heroSubtitle={
        <>
          Đăng nhập để đặt vé nhanh hơn và tận hưởng
          <br />
          đặc quyền dành riêng cho hội viên.
        </>
      }
    >
      <form onSubmit={handleSubmit} className="space-y-5">
        <div>
          <span className="inline-flex rounded-full bg-[#1F2230] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
            CHÀO MỪNG TRỞ LẠI
          </span>
          <h2 className="mt-3 text-[28px] font-bold tracking-tight text-white">Đăng nhập</h2>
          <p className="mt-1 text-xs text-slate-400">
            Một chạm đến với bộ phim bạn yêu thích.
          </p>
        </div>

        <div className="space-y-2">
          <Label className="text-xs text-slate-300">Số điện thoại / Email</Label>
          <Input
            value={identifier}
            onChange={(e) => setIdentifier(e.target.value)}
            placeholder="0909123456"
            className="h-11 bg-[#1B1D27] text-white rounded-xl text-sm placeholder:text-slate-500"
          />
        </div>

        <div className="space-y-2">
          <Label className="text-xs text-slate-300">Mật khẩu</Label>
          <div className="relative">
            <Input
              type={showPassword ? "text" : "password"}
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="h-11 bg-[#1B1D27] text-white rounded-xl text-sm pr-10"
            />
            <button
              type="button"
              onClick={() => setShowPassword((v) => !v)}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-white cursor-pointer"
            >
              {showPassword ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
            </button>
          </div>
        </div>

        <div className="flex items-center justify-between text-xs">
          <label className="inline-flex items-center gap-2 text-slate-300 cursor-pointer">
            <Checkbox
              checked={remember}
              onCheckedChange={(v) => setRemember(Boolean(v))}
              className="border-white/25 data-[state=checked]:bg-[#D92D43] data-[state=checked]:border-[#D92D43]"
            />
            Ghi nhớ đăng nhập
          </label>
          <button
            type="button"
            onClick={() => navigate("/auth/forgot-password")}
            className="text-[#E6495E] hover:underline font-medium cursor-pointer"
          >
            Quên mật khẩu?
          </button>
        </div>

        <Button
          type="submit"
          className="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-sm cursor-pointer"
        >
          Đăng nhập
          <ArrowRight className="size-4 ml-1.5" />
        </Button>

        <p className="text-center text-xs text-slate-400">
          Chưa có tài khoản?{" "}
          <button
            type="button"
            onClick={() => navigate("/auth/register")}
            className="text-[#E6495E] hover:underline font-semibold cursor-pointer"
          >
            Đăng ký hội viên
          </button>
        </p>

        <p className="pt-2 text-[11px] text-center text-slate-500 leading-relaxed">
          Bằng việc tiếp tục, bạn đồng ý với Điều khoản sử dụng và Chính sách bảo mật của CGV.
        </p>
      </form>
    </AuthShell>
  )
}

export function RegisterPage() {
  const navigate = useNavigate()
  const { setRole, setActiveModal } = useCgvStore()
  const [step, setStep] = useState<"info" | "otp">("info")
  const [name, setName] = useState("Nguyễn Minh Anh")
  const [phone, setPhone] = useState("0909123456")
  const [dob, setDob] = useState("15/08/2004")
  const [email, setEmail] = useState("minhanh@gmail.com")
  const [password, setPassword] = useState("cgv2026demo")
  const [agreed, setAgreed] = useState(true)
  const [otp, setOtp] = useState("482910")
  const [countdown, setCountdown] = useState(45)

  useEffect(() => {
    if (step !== "otp" || countdown <= 0) return
    const timer = setInterval(() => setCountdown((c) => Math.max(0, c - 1)), 1000)
    return () => clearInterval(timer)
  }, [step, countdown])

  const emailInvalid = email.trim().length > 0 && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)

  const handleSendOtp = () => {
    if (!name.trim()) {
      toast.error("Vui lòng nhập họ và tên.")
      return false
    }
    if (!phone.trim()) {
      toast.error("Vui lòng kiểm tra lại số điện thoại.")
      return false
    }
    if (emailInvalid) {
      setActiveModal("email-invalid")
      return false
    }
    if (!agreed) {
      toast.error("Bạn cần đồng ý Điều khoản & Chính sách Hội viên CGV.")
      return false
    }
    setCountdown(45)
    toast.success(`Đã gửi mã OTP 6 chữ số đến ${phone}`)
    return true
  }

  const handleContinueToOtp = (e: React.FormEvent) => {
    e.preventDefault()
    if (handleSendOtp()) {
      setStep("otp")
    }
  }

  const handleActivate = (e: React.FormEvent) => {
    e.preventDefault()
    if (otp.length !== 6) {
      toast.error("Vui lòng nhập đủ 6 chữ số OTP.")
      return
    }
    setRole("customer")
    toast.success("Kích hoạt tài khoản hội viên CGV thành công!")
    navigate("/")
  }

  return (
    <AuthShell
      heroTitle={
        <>
          Bắt đầu hành trình
          <br />
          điện ảnh của bạn.
        </>
      }
      heroSubtitle={
        <>
          Tích điểm sau mỗi lần xem.
          <br />
          Nhận ưu đãi cho những khoảnh khắc đáng nhớ.
        </>
      }
    >
      {step === "info" ? (
        <form onSubmit={handleContinueToOtp} className="space-y-3.5">
          <div>
            <span className="inline-flex rounded-full bg-[#1F2230] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
              BƯỚC 01 / 02 · THAM GIA CGV MEMBERSHIP
            </span>
            <h2 className="mt-2.5 text-[26px] font-bold tracking-tight text-white">
              Tạo tài khoản mới
            </h2>
            <p className="text-xs text-slate-400">Thông tin của bạn được bảo mật.</p>
          </div>

          <div className="space-y-1.5">
            <Label className="text-xs text-slate-300">
              Họ và tên <span className="text-[#D92D43]">*</span>
            </Label>
            <Input
              value={name}
              onChange={(e) => setName(e.target.value)}
              className="h-10 bg-[#1B1D27] text-white rounded-xl text-sm"
            />
          </div>

          <div className="grid grid-cols-2 gap-3">
            <div className="space-y-1.5">
              <Label className="text-xs text-slate-300">
                Số điện thoại <span className="text-[#D92D43]">*</span>
              </Label>
              <Input
                value={phone}
                onChange={(e) => setPhone(e.target.value)}
                className="h-10 bg-[#1B1D27] text-white rounded-xl text-sm"
              />
            </div>
            <div className="space-y-1.5">
              <Label className="text-xs text-slate-300">
                Ngày sinh <span className="text-[#D92D43]">*</span>
              </Label>
              <Input
                value={dob}
                onChange={(e) => setDob(e.target.value)}
                className="h-10 bg-[#1B1D27] text-white rounded-xl text-sm"
              />
            </div>
          </div>

          <div className="space-y-1.5">
            <Label className="text-xs text-slate-300">
              Email <span className="text-[#D92D43]">*</span>
            </Label>
            <Input
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="h-10 bg-[#1B1D27] text-white rounded-xl text-sm"
            />
            {emailInvalid ? (
              <p className="text-[11px] text-[#E6495E]">
                ⚠ Email không đúng định dạng (VD: ten@domain.com)
              </p>
            ) : (
              <p className="text-[11px] text-slate-500">
                Email dùng để nhận vé điện tử và thông báo.
              </p>
            )}
          </div>

          <div className="space-y-1.5">
            <Label className="text-xs text-slate-300">
              Mật khẩu <span className="text-[#D92D43]">*</span>
            </Label>
            <Input
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="h-10 bg-[#1B1D27] text-white rounded-xl text-sm"
            />
          </div>

          <label className="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer pt-0.5">
            <Checkbox
              checked={agreed}
              onCheckedChange={(v) => setAgreed(Boolean(v))}
              className="border-white/25 data-[state=checked]:bg-[#D92D43] data-[state=checked]:border-[#D92D43]"
            />
            Đồng ý Điều khoản & Chính sách Hội viên CGV
          </label>

          <Button
            type="submit"
            className="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-sm cursor-pointer"
          >
            Gửi mã xác thực OTP
            <ArrowRight className="size-4 ml-1.5" />
          </Button>

          <p className="text-center text-xs text-slate-400">
            Đã có tài khoản?{" "}
            <button
              type="button"
              onClick={() => navigate("/auth/login")}
              className="text-[#E6495E] hover:underline font-semibold cursor-pointer"
            >
              Đăng nhập ngay
            </button>
          </p>
        </form>
      ) : (
        <form onSubmit={handleActivate} className="space-y-5">
          <button
            type="button"
            onClick={() => setStep("info")}
            className="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-white transition-colors cursor-pointer"
          >
            <ArrowLeft className="size-3.5" />
            Quay lại chỉnh sửa thông tin
          </button>

          <div>
            <span className="inline-flex rounded-full bg-[#1F2230] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
              BƯỚC 02 / 02 · XÁC THỰC SỐ ĐIỆN THOẠI
            </span>
            <h2 className="mt-3 text-[26px] font-bold tracking-tight text-white">
              Xác thực số điện thoại
            </h2>
            <p className="mt-1 text-xs text-slate-400 leading-relaxed">
              Nhập mã OTP gồm 6 chữ số đã được gửi đến{" "}
              <span className="text-white font-medium">{phone}</span>.
            </p>
          </div>

          <InputOTP maxLength={6} value={otp} onChange={setOtp}>
            <InputOTPGroup className="w-full justify-between gap-2.5">
              {[0, 1, 2, 3, 4, 5].map((index) => (
                <InputOTPSlot
                  key={index}
                  index={index}
                  className="h-12 flex-1 rounded-xl bg-[#1B1D27] text-white font-bold text-base"
                />
              ))}
            </InputOTPGroup>
          </InputOTP>

          <Button
            type="submit"
            className="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-sm cursor-pointer"
          >
            Kích hoạt hội viên
            <ArrowRight className="size-4 ml-1.5" />
          </Button>

          <p className="text-center text-xs text-slate-400">
            {countdown > 0 ? (
              <>Gửi lại mã sau 00:{String(countdown).padStart(2, "0")}</>
            ) : (
              <button
                type="button"
                onClick={handleSendOtp}
                className="text-[#E6495E] hover:underline font-semibold cursor-pointer"
              >
                Gửi lại mã OTP ngay
              </button>
            )}
          </p>

          <p className="pt-1 text-center text-xs text-slate-400">
            Đã có tài khoản?{" "}
            <button
              type="button"
              onClick={() => navigate("/auth/login")}
              className="text-[#E6495E] hover:underline font-semibold cursor-pointer"
            >
              Đăng nhập ngay
            </button>
          </p>
        </form>
      )}
    </AuthShell>
  )
}

export function ForgotPasswordPage() {
  const navigate = useNavigate()
  const [account, setAccount] = useState("minhanh@gmail.com")
  const [otp, setOtp] = useState("918273")
  const [newPassword, setNewPassword] = useState("cgvnew2026")
  const [confirmPassword, setConfirmPassword] = useState("cgvnew2026")

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    if (newPassword.length < 8) {
      toast.error("Mật khẩu mới cần ít nhất 8 ký tự, gồm chữ và số.")
      return
    }
    if (newPassword !== confirmPassword) {
      toast.error("Mật khẩu nhập lại chưa khớp.")
      return
    }
    toast.success("Đã cập nhật mật khẩu mới thành công!")
    navigate("/auth/login")
  }

  return (
    <AuthShell
      heroTitle={
        <>
          Hẹn bạn ở
          <br />
          suất chiếu tiếp theo.
        </>
      }
      heroSubtitle={
        <>
          Lấy lại quyền truy cập chỉ trong vài bước.
          <br />
          Vé và điểm thưởng của bạn luôn được giữ nguyên.
        </>
      }
    >
      <form onSubmit={handleSubmit} className="space-y-4">
        <div>
          <span className="inline-flex rounded-full bg-[#1F2230] px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-300 uppercase">
            KHÔI PHỤC TÀI KHOẢN
          </span>
          <h2 className="mt-3 text-[28px] font-bold tracking-tight text-white">
            Đặt lại mật khẩu
          </h2>
          <p className="mt-1 text-xs text-slate-400">
            Xác thực danh tính để bảo vệ tài khoản của bạn.
          </p>
        </div>

        <div className="space-y-2">
          <Label className="text-xs text-slate-300">Số điện thoại hoặc Email đã đăng ký</Label>
          <Input
            value={account}
            onChange={(e) => setAccount(e.target.value)}
            className="h-11 bg-[#1B1D27] text-white rounded-xl text-sm"
          />
        </div>

        <Button
          type="button"
          variant="secondary"
          onClick={() => toast.success(`Đã gửi mã OTP khôi phục đến ${account}`)}
          className="w-full h-10 rounded-xl bg-[#242733] hover:bg-[#2d3140] text-white text-xs font-semibold cursor-pointer"
        >
          Gửi mã OTP khôi phục
        </Button>

        <div className="space-y-2">
          <Label className="text-xs text-slate-300">Mã OTP xác nhận</Label>
          <Input
            value={otp}
            onChange={(e) => setOtp(e.target.value)}
            className="h-11 bg-[#1B1D27] text-white rounded-xl text-sm tracking-widest"
          />
        </div>

        <div className="space-y-2">
          <Label className="text-xs text-slate-300">Mật khẩu mới</Label>
          <Input
            type="password"
            value={newPassword}
            onChange={(e) => setNewPassword(e.target.value)}
            className="h-11 bg-[#1B1D27] text-white rounded-xl text-sm"
          />
        </div>

        <div className="space-y-1.5">
          <Label className="text-xs text-slate-300">Nhập lại mật khẩu mới</Label>
          <Input
            type="password"
            value={confirmPassword}
            onChange={(e) => setConfirmPassword(e.target.value)}
            className="h-11 bg-[#1B1D27] text-white rounded-xl text-sm"
          />
          <p className="text-[11px] text-slate-500">
            Sử dụng ít nhất 8 ký tự, gồm chữ và số.
          </p>
        </div>

        <Button
          type="submit"
          className="w-full h-11 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-sm cursor-pointer"
        >
          Cập nhật mật khẩu
          <ArrowRight className="size-4 ml-1.5" />
        </Button>

        <div className="text-center pt-1">
          <button
            type="button"
            onClick={() => navigate("/auth/login")}
            className="inline-flex items-center gap-1.5 text-xs text-[#E6495E] hover:underline font-medium cursor-pointer"
          >
            <ArrowLeft className="size-3.5" />
            Quay lại đăng nhập
          </button>
        </div>
      </form>
    </AuthShell>
  )
}
