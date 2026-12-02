import { useMemo, useState } from "react"
import { useNavigate, useParams } from "react-router-dom"
import { ArrowRight, Play } from "lucide-react"
import { toast } from "sonner"
import { CustomerLayout } from "@/components/layout/CustomerLayout"
import { Button } from "@/components/ui/button"
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn, formatVnd, getAgeBadgeClass } from "@/lib/utils"

const DATE_OPTIONS = [
  { key: "30/11/2026", label: "30/11 · Hôm nay" },
  { key: "01/12/2026", label: "01/12" },
  { key: "02/12/2026", label: "02/12" },
  { key: "03/12/2026", label: "03/12" },
  { key: "04/12/2026", label: "04/12" },
  { key: "05/12/2026", label: "05/12" },
]

export function MovieDetailPage() {
  const { id } = useParams()
  const navigate = useNavigate()
  const { movies, showtimes, selectedCinema, setSelectedCinema, setBookingDraft } =
    useCgvStore()
  const [selectedDate, setSelectedDate] = useState("30/11/2026")
  const [formatFilter, setFormatFilter] = useState("ALL")

  const movie = movies.find((m) => m.id === id) ?? movies[0]

  const movieShowtimes = useMemo(() => {
    const base = showtimes.filter((s) => s.movieId === movie.id)
    if (formatFilter === "ALL") return base
    return base.filter((s) => s.format === formatFilter)
  }, [showtimes, movie.id, formatFilter])

  const handleSelectShowtime = (showtimeId: string) => {
    setBookingDraft((prev) => ({
      ...prev,
      showtimeId,
      selectedSeats: ["D4", "D5"],
    }))
    navigate(`/booking/${showtimeId}/seats`)
  }

  const movieHeroBanner = (
    <section className="relative w-full overflow-hidden bg-[#0E0F16] min-h-[380px] sm:min-h-[430px] flex flex-col justify-between">
      <img
        src={movie.heroUrl}
        alt={movie.title}
        className="absolute inset-0 w-full h-full object-cover object-[center_35%]"
      />
      <div className="absolute inset-0 bg-gradient-to-r from-[#0E0F16] via-[#0E0F16]/85 to-transparent" />
      <div className="absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-[#0E0F16]/75 via-[#0E0F16]/25 to-transparent" />
      <div className="absolute inset-x-0 bottom-0 h-52 bg-gradient-to-t from-[#0E0F16] via-[#0E0F16]/85 to-transparent" />
      <div className="pointer-events-none absolute inset-x-0 -bottom-px h-20 bg-gradient-to-t from-[#0E0F16] to-transparent" />

      <div className="relative z-10 mx-auto w-full max-w-[1200px] px-4 sm:px-6 pt-6">
        <div className="flex items-center gap-2 text-xs text-slate-300/80">
          <button
            type="button"
            onClick={() => navigate("/")}
            className="hover:text-white cursor-pointer"
          >
            Khám phá
          </button>
          <span>/</span>
          <span>Chi tiết phim</span>
          <span>/</span>
          <span className="text-white font-medium">{movie.title}</span>
        </div>
      </div>

      <div className="relative z-10 mx-auto w-full max-w-[1200px] px-4 sm:px-6 pb-12 pt-10">
        <div className="max-w-2xl">
          <div className="flex flex-wrap items-center gap-2">
            <span
              className={cn(
                "inline-flex rounded-full border backdrop-blur-md px-2.5 py-0.5 text-[10px] font-bold tracking-[0.06em] uppercase",
                getAgeBadgeClass(movie.ageRating)
              )}
            >
              {movie.ageRating}
            </span>
            <span className="inline-flex rounded-full bg-white/10 backdrop-blur-sm px-3 py-0.5 text-[10px] font-bold tracking-[0.1em] text-slate-200 uppercase">
              {movie.ageRating === "C16"
                ? "TỪ ĐỦ 16 TUỔI"
                : movie.ageRating === "C13"
                ? "TỪ ĐỦ 13 TUỔI"
                : "PHỔ BIẾN MỌI LỨA TUỔI"}
            </span>
          </div>
          <h1 className="mt-3 text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.02] text-white uppercase drop-shadow-sm">
            {movie.title}
          </h1>
          <div className="mt-3 flex flex-wrap items-center gap-2 text-xs sm:text-sm text-slate-300">
            <span>
              {movie.genre} · {movie.durationMinutes} phút · {movie.releaseDate}
            </span>
            <div className="flex flex-wrap items-center gap-1.5">
              {movie.formats.map((fmt) => (
                <span
                  key={fmt}
                  className="text-xs px-2 py-0.5 rounded border border-white/15 bg-white/5 text-slate-200 font-medium"
                >
                  {fmt}
                </span>
              ))}
            </div>
          </div>
          <p className="mt-2.5 text-xs text-slate-400">
            Đạo diễn {movie.director} / {movie.cast}...
          </p>
          <p className="mt-2 max-w-xl text-xs leading-relaxed text-slate-300/90">
            {movie.synopsis}
          </p>
          <div className="mt-6">
            <Button
              variant="ghost"
              onClick={() =>
                toast.info(`Đang phát trailer ${movie.title} (${movie.trailerDuration})`)
              }
              className="h-10 px-5 rounded-xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/20 text-xs font-semibold text-white hover:text-white cursor-pointer"
            >
              <Play className="size-3.5 mr-1.5 fill-white" />
              Xem trailer · {movie.trailerDuration}
            </Button>
          </div>
        </div>
      </div>
    </section>
  )

  return (
    <CustomerLayout topBanner={movieHeroBanner}>
      <div className="space-y-6">
        {/* Showtime Picker Header */}
        <section className="space-y-5">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h2 className="text-2xl font-bold tracking-tight text-white">
              Chọn suất chiếu của bạn
            </h2>
            <div className="grid grid-cols-1 sm:grid-cols-[1.3fr_1fr] gap-3 w-full sm:w-auto sm:min-w-[420px]">
              <Select value={selectedCinema} onValueChange={setSelectedCinema}>
                <SelectTrigger className="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-3">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent className="bg-[#1B1D27] text-white">
                  <SelectItem value="CGV Hùng Vương Plaza">
                    Rạp: CGV Hùng Vương Plaza
                  </SelectItem>
                  <SelectItem value="CGV Crescent Mall">
                    Rạp: CGV Crescent Mall
                  </SelectItem>
                  <SelectItem value="CGV Vincom Đồng Khởi">
                    Rạp: CGV Vincom Đồng Khởi
                  </SelectItem>
                </SelectContent>
              </Select>
              <Select value={formatFilter} onValueChange={setFormatFilter}>
                <SelectTrigger className="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-3">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent className="bg-[#1B1D27] text-white">
                  <SelectItem value="ALL">Định dạng: Tất cả</SelectItem>
                  <SelectItem value="2D Phụ đề">2D Phụ đề</SelectItem>
                  <SelectItem value="3D">3D</SelectItem>
                  <SelectItem value="IMAX">IMAX</SelectItem>
                  <SelectItem value="4DX">4DX</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-1 border-b border-white/[0.06] pb-3">
            {DATE_OPTIONS.map((d) => (
              <button
                key={d.key}
                type="button"
                onClick={() => setSelectedDate(d.key)}
                className={cn(
                  "h-8 rounded-full px-3.5 text-xs transition-colors cursor-pointer",
                  selectedDate === d.key
                    ? "bg-[#D92D43] text-white font-semibold"
                    : "bg-transparent text-slate-400 hover:text-white font-medium"
                )}
              >
                {d.label}
              </button>
            ))}
          </div>

          {/* Full-width Showtime Grid (2–3 cards per row) */}
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {movieShowtimes.map((st, idx) => {
              const isFeatured = st.format === "IMAX" || idx === 1
              return (
                <div
                  key={st.id}
                  className="rounded-2xl bg-[#141620] p-5 flex flex-col justify-between gap-4 transition-colors"
                >
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-xs font-bold text-white">{st.format}</span>
                    <span className="text-[11px] text-slate-400">
                      {st.roomName} · {st.availableSeats} / {st.totalSeats} ghế
                    </span>
                  </div>

                  <div className="flex items-baseline gap-1.5">
                    <span className="text-2xl font-extrabold tracking-tight text-white tabular-nums">
                      {st.startTime}
                    </span>
                    <span className="text-xs font-medium text-slate-400 tabular-nums">
                      ~ {st.endTime}
                    </span>
                  </div>

                  <div className="flex items-center justify-between gap-3 pt-1">
                    <span className="text-xs text-slate-400">
                      Từ <span className="font-semibold text-slate-200">{formatVnd(st.basePrice)}</span>
                    </span>
                    <Button
                      onClick={() => handleSelectShowtime(st.id)}
                      className={cn(
                        "h-9 px-4 rounded-xl text-xs font-semibold cursor-pointer",
                        isFeatured
                          ? "bg-[#D92D43] hover:bg-[#be2438] text-white"
                          : "bg-[#1B1D27] hover:bg-[#242733] text-white"
                      )}
                    >
                      Chọn ghế
                      <ArrowRight className="size-3.5 ml-1.5" />
                    </Button>
                  </div>
                </div>
              )
            })}
          </div>

          <p className="text-xs text-slate-400 flex flex-wrap items-center gap-x-2 gap-y-1 pt-1">
            <span className="font-semibold text-[#E6B85C]">
              {movie.ageRating === "C16"
                ? "Dành cho khán giả từ đủ 16 tuổi"
                : movie.ageRating === "C13"
                ? "Dành cho khán giả từ đủ 13 tuổi"
                : "Phim dành cho mọi lứa tuổi"}
            </span>
            <span>· Vui lòng mang giấy tờ xác minh độ tuổi khi đến rạp. Giá vé có thể thay đổi theo loại ghế.</span>
          </p>
        </section>
      </div>
    </CustomerLayout>
  )
}
