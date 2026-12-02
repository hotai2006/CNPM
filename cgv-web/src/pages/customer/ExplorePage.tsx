import { useEffect, useMemo, useState } from "react"
import { useNavigate } from "react-router-dom"
import {
  ArrowRight,
  ChevronLeft,
  ChevronRight,
  Play,
  RotateCcw,
  Search,
  SlidersHorizontal,
} from "lucide-react"
import { CustomerLayout } from "@/components/layout/CustomerLayout"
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
  Popover,
  PopoverContent,
  PopoverTrigger,
} from "@/components/ui/popover"
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select"
import { useCgvStore } from "@/context/CgvStoreContext"
import { cn, getAgeBadgeClass } from "@/lib/utils"

const DATE_CHIPS = [
  { key: "30/11", label: "30 / 11 · Hôm nay" },
  { key: "01/12", label: "01/12" },
  { key: "02/12", label: "02/12" },
  { key: "03/12", label: "03/12" },
  { key: "04/12", label: "04/12" },
]

const FORMAT_OPTIONS = [
  { value: "ALL", label: "Tất cả" },
  { value: "2D", label: "2D Phụ đề" },
  { value: "3D", label: "3D" },
  { value: "IMAX", label: "IMAX" },
  { value: "4DX", label: "4DX" },
]

const GENRE_OPTIONS = [
  { value: "ALL", label: "Tất cả" },
  { value: "Tâm lý", label: "Tâm lý, Hành động" },
  { value: "Hoạt hình", label: "Hoạt hình, Gia đình" },
  { value: "Khoa học", label: "Khoa học viễn tưởng" },
]

export function ExplorePage() {
  const navigate = useNavigate()
  const { movies, showtimes, selectedCinema, setSelectedCinema, setBookingDraft } =
    useCgvStore()
  const [slideIdx, setSlideIdx] = useState(0)
  const [isHovered, setIsHovered] = useState(false)
  const [tab, setTab] = useState<"showing" | "upcoming">("showing")
  const [search, setSearch] = useState("")
  const [formatFilter, setFormatFilter] = useState("ALL")
  const [genreFilter, setGenreFilter] = useState("ALL")
  const [selectedDate, setSelectedDate] = useState("30/11")
  const [trailerMovieId, setTrailerMovieId] = useState<string | null>(null)
  const [filterOpen, setFilterOpen] = useState(false)

  const activeFilterCount =
    (formatFilter !== "ALL" ? 1 : 0) + (genreFilter !== "ALL" ? 1 : 0)

  const heroMovies = movies.slice(0, 3)
  const activeHero = heroMovies[slideIdx] ?? movies[0]
  const trailerMovie = movies.find((m) => m.id === trailerMovieId)

  useEffect(() => {
    if (isHovered || heroMovies.length <= 1) return
    const timer = window.setInterval(() => {
      setSlideIdx((prev) => (prev + 1) % heroMovies.length)
    }, 5000)
    return () => window.clearInterval(timer)
  }, [isHovered, heroMovies.length, slideIdx])

  const filteredMovies = useMemo(() => {
    const q = search.trim().toLowerCase()
    return movies.filter((m) => {
      const matchTab =
        tab === "showing" ? m.status === "Đang chiếu" : m.status === "Sắp chiếu"
      const matchQuery =
        !q ||
        m.title.toLowerCase().includes(q) ||
        m.cast.toLowerCase().includes(q) ||
        m.genre.toLowerCase().includes(q)
      const matchFormat =
        formatFilter === "ALL" ||
        m.formats.some((f) => f.includes(formatFilter))
      const matchGenre =
        genreFilter === "ALL" || m.genre.includes(genreFilter)
      return matchTab && matchQuery && matchFormat && matchGenre
    })
  }, [movies, tab, search, formatFilter, genreFilter])

  const resetFilters = () => {
    setSearch("")
    setFormatFilter("ALL")
    setGenreFilter("ALL")
    setSelectedDate("30/11")
    setTab("showing")
  }

  const handleDirectShowtime = (showtimeId: string) => {
    setBookingDraft((prev) => ({
      ...prev,
      showtimeId,
      selectedSeats: ["D4", "D5"],
    }))
    navigate(`/booking/${showtimeId}/seats`)
  }

  const heroBanner = (
    <section
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      className="relative w-full overflow-hidden bg-[#0E0F16] min-h-[420px] sm:min-h-[490px] flex items-end"
    >
      {/* Smooth Cross-fade Background Slides */}
      {heroMovies.map((mv, idx) => {
        const isCurrent = idx === slideIdx
        return (
          <img
            key={mv.id}
            src={mv.heroUrl}
            alt={mv.title}
            className={cn(
              "absolute inset-0 w-full h-full object-cover object-[center_35%] transition-all duration-700 ease-out",
              isCurrent
                ? "opacity-100 scale-100"
                : "opacity-0 scale-105 pointer-events-none"
            )}
          />
        )
      })}

      {/* Left gradient scrim for text contrast */}
      <div className="absolute inset-0 bg-gradient-to-r from-[#0E0F16] via-[#0E0F16]/80 to-transparent" />
      {/* Subtle top shadow meeting sticky navbar */}
      <div className="absolute inset-x-0 top-0 h-28 bg-gradient-to-b from-[#0E0F16]/70 via-[#0E0F16]/25 to-transparent" />
      {/* Deep dark smoky vignette melting seamlessly into #0E0F16 background below */}
      <div className="absolute inset-x-0 bottom-0 h-56 bg-gradient-to-t from-[#0E0F16] via-[#0E0F16]/85 to-transparent" />
      <div className="pointer-events-none absolute inset-x-0 -bottom-px h-20 bg-gradient-to-t from-[#0E0F16] to-transparent" />

      <div className="relative z-10 mx-auto w-full max-w-[1200px] px-4 sm:px-6 pb-12 pt-16 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div key={activeHero.id} className="max-w-lg animate-in fade-in duration-500">
          <div className="flex flex-wrap items-center gap-2">
            <span className="inline-flex rounded-full bg-white/10 backdrop-blur-sm px-3 py-1 text-[10px] font-bold tracking-[0.12em] text-slate-200 uppercase">
              {activeHero.status}
            </span>
            <span
              className={cn(
                "inline-flex rounded-full border backdrop-blur-md px-2.5 py-0.5 text-[10px] font-bold tracking-[0.06em] uppercase",
                getAgeBadgeClass(activeHero.ageRating)
              )}
            >
              {activeHero.ageRating}
            </span>
          </div>
          <h1 className="mt-3 text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.02] text-white uppercase drop-shadow-sm">
            {activeHero.title}
          </h1>
          <p className="mt-3 text-sm sm:text-base text-slate-200 font-medium">
            {activeHero.tagline}
          </p>
          <div className="mt-2.5 flex flex-wrap items-center gap-2">
            <span className="text-xs text-slate-300">
              {activeHero.genre} · {activeHero.durationMinutes} phút
            </span>
            <div className="flex flex-wrap items-center gap-1.5">
              {activeHero.formats.map((fmt) => (
                <span
                  key={fmt}
                  className="text-xs px-2 py-0.5 rounded border border-white/15 bg-white/5 text-slate-200 font-medium"
                >
                  {fmt}
                </span>
              ))}
            </div>
          </div>

          <div className="mt-6 flex flex-wrap items-center gap-3">
            <Button
              onClick={() => navigate(`/movie/${activeHero.id}`)}
              className="h-10 px-5 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer shadow-lg shadow-[#D92D43]/25"
            >
              Đặt vé ngay
              <ArrowRight className="size-3.5 ml-1.5" />
            </Button>
            <Button
              variant="ghost"
              onClick={() => setTrailerMovieId(activeHero.id)}
              className="h-10 px-5 rounded-xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/20 text-white hover:text-white font-semibold text-xs cursor-pointer"
            >
              <Play className="size-3.5 mr-1.5 fill-white" />
              Xem trailer · {activeHero.trailerDuration}
            </Button>
          </div>
        </div>

        {/* Ultra-Minimalist Clickable < xx/xx > Counter */}
        <div className="self-end inline-flex items-center gap-2 text-white/75 select-none drop-shadow-[0_1px_4px_rgba(0,0,0,0.65)]">
          <button
            type="button"
            onClick={() =>
              setSlideIdx((i) => (i - 1 + heroMovies.length) % heroMovies.length)
            }
            className="p-1 text-white/55 hover:text-white transition-colors cursor-pointer"
            aria-label="Banner trước"
          >
            <ChevronLeft className="size-3.5" />
          </button>
          <span className="text-xs font-medium tracking-[0.22em] text-white/85 tabular-nums">
            {String(slideIdx + 1).padStart(2, "0")}/
            {String(heroMovies.length).padStart(2, "0")}
          </span>
          <button
            type="button"
            onClick={() => setSlideIdx((i) => (i + 1) % heroMovies.length)}
            className="p-1 text-white/55 hover:text-white transition-colors cursor-pointer"
            aria-label="Banner tiếp theo"
          >
            <ChevronRight className="size-3.5" />
          </button>
        </div>
      </div>
    </section>
  )

  return (
    <CustomerLayout topBanner={heroBanner}>
      <div className="space-y-8">
        {/* Filter & Section Title */}
        <section className="space-y-6">
          <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div>
              <h2 className="text-2xl sm:text-[28px] font-bold tracking-tight text-white">
                Tối nay, xem gì?
              </h2>
              <p className="text-xs text-slate-400 mt-1">
                Chọn phim. Chọn ghế. Tận hưởng.
              </p>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-[1.2fr_1fr_auto] gap-3 flex-1 max-w-[640px] items-center">
              <div className="relative">
                <Input
                  value={search}
                  onChange={(e) => setSearch(e.target.value)}
                  placeholder="Tìm phim, diễn viên..."
                  className="h-10 bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-9 placeholder:text-slate-500"
                />
                <Search className="size-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
              </div>

              <Select value={selectedCinema} onValueChange={setSelectedCinema}>
                <SelectTrigger className="h-10 w-full bg-[#1B1D27] text-white rounded-xl text-xs pl-3.5 pr-3">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent className="bg-[#1B1D27] text-white">
                  <SelectItem value="CGV Hùng Vương Plaza">Hùng Vương Plaza</SelectItem>
                  <SelectItem value="CGV Crescent Mall">Crescent Mall</SelectItem>
                  <SelectItem value="CGV Vincom Đồng Khởi">Vincom Đồng Khởi</SelectItem>
                </SelectContent>
              </Select>

              <Popover open={filterOpen} onOpenChange={setFilterOpen}>
                <PopoverTrigger asChild>
                  <Button
                    type="button"
                    variant="secondary"
                    className={cn(
                      "h-10 px-4 rounded-xl text-xs font-semibold gap-2 cursor-pointer",
                      activeFilterCount > 0
                        ? "bg-[#242733] text-white"
                        : "bg-[#1B1D27] hover:bg-[#242733] text-slate-200"
                    )}
                  >
                    <SlidersHorizontal className="size-3.5" />
                    <span>Bộ lọc</span>
                    {activeFilterCount > 0 && (
                      <span className="inline-flex items-center justify-center min-w-4 h-4 rounded-full bg-[#D92D43] px-1 text-[10px] font-bold text-white leading-none">
                        {activeFilterCount}
                      </span>
                    )}
                  </Button>
                </PopoverTrigger>
                <PopoverContent
                  align="end"
                  className="w-80 rounded-2xl bg-[#1B1D27] p-4 text-white shadow-2xl space-y-4"
                >
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-bold text-white">Bộ lọc phim</span>
                    <button
                      type="button"
                      onClick={() => {
                        resetFilters()
                        setFilterOpen(false)
                      }}
                      className="inline-flex items-center gap-1 text-[11px] font-medium text-slate-400 hover:text-white cursor-pointer"
                    >
                      <RotateCcw className="size-3" />
                      Đặt lại
                    </button>
                  </div>

                  <div className="space-y-2">
                    <p className="text-[11px] font-medium text-slate-400">Định dạng</p>
                    <div className="flex flex-wrap gap-1.5">
                      {FORMAT_OPTIONS.map((opt) => {
                        const active = formatFilter === opt.value
                        return (
                          <button
                            key={opt.value}
                            type="button"
                            onClick={() => setFormatFilter(opt.value)}
                            className={cn(
                              "h-8 rounded-lg px-2.5 text-xs font-medium transition-colors cursor-pointer",
                              active
                                ? "bg-[#D92D43] text-white font-semibold"
                                : "bg-[#242733] text-slate-300 hover:text-white hover:bg-[#2D3140]"
                            )}
                          >
                            {opt.label}
                          </button>
                        )
                      })}
                    </div>
                  </div>

                  <div className="space-y-2">
                    <p className="text-[11px] font-medium text-slate-400">Thể loại</p>
                    <div className="flex flex-wrap gap-1.5">
                      {GENRE_OPTIONS.map((opt) => {
                        const active = genreFilter === opt.value
                        return (
                          <button
                            key={opt.value}
                            type="button"
                            onClick={() => setGenreFilter(opt.value)}
                            className={cn(
                              "h-8 rounded-lg px-2.5 text-xs font-medium transition-colors cursor-pointer",
                              active
                                ? "bg-[#D92D43] text-white font-semibold"
                                : "bg-[#242733] text-slate-300 hover:text-white hover:bg-[#2D3140]"
                            )}
                          >
                            {opt.label}
                          </button>
                        )
                      })}
                    </div>
                  </div>
                </PopoverContent>
              </Popover>
            </div>
          </div>

          <div className="flex flex-wrap items-center justify-between gap-4 border-b border-white/[0.06] pb-3">
            <div className="flex items-center gap-6">
              <button
                type="button"
                onClick={() => setTab("showing")}
                className={cn(
                  "relative pb-3 -mb-3 text-sm font-semibold transition-colors cursor-pointer",
                  tab === "showing"
                    ? "text-white"
                    : "text-slate-400 hover:text-slate-200"
                )}
              >
                Đang chiếu
                {tab === "showing" && (
                  <span className="absolute inset-x-0 bottom-0 h-[2px] rounded-full bg-[#D92D43]" />
                )}
              </button>
              <button
                type="button"
                onClick={() => setTab("upcoming")}
                className={cn(
                  "relative pb-3 -mb-3 text-sm font-semibold transition-colors cursor-pointer",
                  tab === "upcoming"
                    ? "text-white"
                    : "text-slate-400 hover:text-slate-200"
                )}
              >
                Sắp chiếu
                {tab === "upcoming" && (
                  <span className="absolute inset-x-0 bottom-0 h-[2px] rounded-full bg-[#D92D43]" />
                )}
              </button>
            </div>

            <div className="flex flex-wrap items-center gap-1">
              {DATE_CHIPS.map((d) => {
                const active = selectedDate === d.key
                return (
                  <button
                    key={d.key}
                    type="button"
                    onClick={() => setSelectedDate(d.key)}
                    className={cn(
                      "h-8 rounded-full px-3 text-xs transition-colors cursor-pointer",
                      active
                        ? "bg-[#D92D43] text-white font-semibold"
                        : "bg-transparent text-slate-400 hover:text-white font-medium"
                    )}
                  >
                    {d.label}
                  </button>
                )
              })}
            </div>
          </div>

          {/* 3-Column Movie Grid */}
          {filteredMovies.length === 0 ? (
            <div className="rounded-2xl bg-[#141620] p-10 text-center space-y-2">
              <p className="text-sm font-semibold text-white">
                {tab === "upcoming"
                  ? "Hiện chưa có phim sắp chiếu phù hợp bộ lọc."
                  : "Không tìm thấy phim phù hợp."}
              </p>
              <p className="text-xs text-slate-400">
                Thử chuyển lại tab Đang chiếu hoặc xóa từ khóa tìm kiếm.
              </p>
            </div>
          ) : (
            <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
              {filteredMovies.map((movie) => {
                const movieShowtimes = showtimes.filter((s) => s.movieId === movie.id)
                return (
                  <article
                    key={movie.id}
                    className="rounded-2xl bg-[#141620] overflow-hidden flex flex-col justify-between transition-colors"
                  >
                    <div>
                      <div
                        onClick={() => navigate(`/movie/${movie.id}`)}
                        className="relative aspect-[16/11] overflow-hidden bg-[#1B1D27] cursor-pointer group"
                      >
                        <img
                          src={movie.posterUrl}
                          alt={movie.title}
                          className="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-300"
                        />
                        <span
                          className={cn(
                            "absolute top-3 left-3 rounded-full border backdrop-blur-md px-2.5 py-0.5 text-[10px] font-bold uppercase",
                            getAgeBadgeClass(movie.ageRating)
                          )}
                        >
                          {movie.ageRating}
                        </span>
                      </div>

                      <div className="p-4 space-y-4">
                        <div className="space-y-1">
                          <h3
                            onClick={() => navigate(`/movie/${movie.id}`)}
                            className="text-lg font-bold tracking-tight text-white hover:text-slate-200 transition-colors cursor-pointer"
                          >
                            {movie.title}
                          </h3>
                          <p className="text-xs text-slate-400">
                            {movie.durationMinutes} phút · {movie.genre}
                          </p>
                          <p className="text-[11px] text-slate-500">
                            Khởi chiếu: {movie.releaseDate}
                          </p>
                        </div>

                        <div className="space-y-2">
                          <p className="text-[10px] font-bold tracking-[0.1em] text-[#E6B85C] uppercase">
                            SUẤT CHIẾU CÒN GHẾ
                          </p>
                          <div className="flex flex-wrap items-center gap-2">
                            {movieShowtimes.slice(0, 4).map((st) => (
                              <button
                                key={st.id}
                                type="button"
                                onClick={() => handleDirectShowtime(st.id)}
                                className="rounded-lg bg-[#1B1D27] hover:bg-[#242733] px-2.5 py-1 text-xs font-semibold text-white transition-colors cursor-pointer"
                              >
                                {st.startTime}
                              </button>
                            ))}
                          </div>
                          {movieShowtimes.length > 0 && (
                            <p className="text-[10px] text-slate-500">
                              {movieShowtimes
                                .slice(0, 4)
                                .map(
                                  (st) =>
                                    `${st.format === "2D Phụ đề" ? "2D" : st.format} · ${st.roomId.toUpperCase()}`
                                )
                                .join("  /  ")}
                            </p>
                          )}
                        </div>
                      </div>
                    </div>

                    <Button
                      onClick={() => navigate(`/movie/${movie.id}`)}
                      className="w-full h-11 rounded-b-2xl rounded-t-none bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
                    >
                      Chọn suất chiếu
                      <ArrowRight className="size-3.5 ml-1.5" />
                    </Button>
                  </article>
                )
              })}
            </div>
          )}
        </section>
      </div>

      {/* Trailer Preview Dialog */}
      <Dialog open={!!trailerMovie} onOpenChange={(open) => !open && setTrailerMovieId(null)}>
        <DialogContent className="bg-[#141620] text-white max-w-xl">
          <DialogHeader>
            <DialogTitle>{trailerMovie?.title} — Trailer chính thức</DialogTitle>
            <DialogDescription className="text-slate-400 text-xs">
              {trailerMovie?.genre} · {trailerMovie?.durationMinutes} phút · Nhãn{" "}
              {trailerMovie?.ageRating}
            </DialogDescription>
          </DialogHeader>
          <div className="relative aspect-video rounded-xl overflow-hidden bg-black flex items-center justify-center">
            {trailerMovie && (
              <img
                src={trailerMovie.heroUrl}
                alt={trailerMovie.title}
                className="absolute inset-0 w-full h-full object-cover opacity-55"
              />
            )}
            <div className="relative z-10 text-center space-y-2 p-6">
              <div className="mx-auto size-14 rounded-full bg-[#D92D43] flex items-center justify-center shadow-lg">
                <Play className="size-6 fill-white text-white ml-0.5" />
              </div>
              <p className="text-sm font-semibold text-white">
                Trailer ({trailerMovie?.trailerDuration}) · Bản xem trước giao diện
              </p>
            </div>
          </div>
        </DialogContent>
      </Dialog>
    </CustomerLayout>
  )
}
