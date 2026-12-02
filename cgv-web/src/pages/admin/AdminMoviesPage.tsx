import { useMemo, useState } from "react"
import { Search } from "lucide-react"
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
import type { AgeRating, MovieFormat, MovieStatus } from "@/types/cgv"
import { cn } from "@/lib/utils"

export function AdminMoviesPage() {
  const { movies, showtimes, rooms, upsertMovie, deleteMovie, addShowtime, setActiveModal } =
    useCgvStore()
  const [search, setSearch] = useState("")
  const [statusFilter, setStatusFilter] = useState("Đang chiếu")
  const [formatFilter, setFormatFilter] = useState("Tất cả định dạng")
  const [selectedMovieId, setSelectedMovieId] = useState("ph01")
  const [selectedScheduleId, setSelectedScheduleId] = useState("sc101")

  const selectedMovie = movies.find((m) => m.id === selectedMovieId) ?? movies[0]
  const [formTitle, setFormTitle] = useState(selectedMovie.title)
  const [formGenre, setFormGenre] = useState(selectedMovie.genre)
  const [formDuration, setFormDuration] = useState(`${selectedMovie.durationMinutes} phút`)
  const [formAge, setFormAge] = useState<AgeRating>(selectedMovie.ageRating)
  const [formRelease, setFormRelease] = useState(selectedMovie.releaseDate)
  const [formStatus, setFormStatus] = useState("Đang chiếu (Mở bán)")
  const [dirty, setDirty] = useState(false)

  // Schedule form
  const [schedRoom, setSchedRoom] = useState("p03")
  const [schedDate, setSchedDate] = useState("30/11/2026")
  const [schedTime, setSchedTime] = useState("19:45")
  const [conflictOk, setConflictOk] = useState(true)

  const handleSelectMovie = (id: string) => {
    if (dirty) {
      setActiveModal("unsaved-changes")
    }
    const mv = movies.find((m) => m.id === id)
    if (!mv) return
    setSelectedMovieId(mv.id)
    setFormTitle(mv.title)
    setFormGenre(mv.genre)
    setFormDuration(`${mv.durationMinutes} phút`)
    setFormAge(mv.ageRating)
    setFormRelease(mv.releaseDate)
    setFormStatus(mv.status === "Đang chiếu" ? "Đang chiếu (Mở bán)" : mv.status)
    setDirty(false)
  }

  const filteredMovies = useMemo(() => {
    const q = search.trim().toLowerCase()
    return movies.filter((m) => {
      const matchQuery =
        !q || m.title.toLowerCase().includes(q) || m.code.toLowerCase().includes(q)
      const matchStatus = statusFilter === "Tất cả" || m.status === statusFilter
      const matchFormat =
        formatFilter === "Tất cả định dạng" ||
        m.formats.some((f) => f.includes(formatFilter))
      return matchQuery && matchStatus && matchFormat
    })
  }, [movies, search, statusFilter, formatFilter])

  const scheduleRows = [
    showtimes.find((s) => s.id === "sc102"),
    showtimes.find((s) => s.id === "sc101"),
    showtimes.find((s) => s.id === "sc302"),
  ].filter((x): x is NonNullable<typeof x> => Boolean(x))

  const handleCheckConflict = () => {
    const isConflict = schedRoom === "p03" && schedTime === "19:00"
    if (isConflict) {
      setConflictOk(false)
      setActiveModal("schedule-conflict")
    } else {
      setConflictOk(true)
      toast.success("Không trùng giờ · Đúng định dạng phòng chiếu.")
    }
  }

  const handlePublishSchedule = () => {
    const room = rooms.find((r) => r.id === schedRoom) ?? rooms[2]
    const format: MovieFormat =
      room.format === "2D" ? "2D Phụ đề" : (room.format as MovieFormat)
    const res = addShowtime({
      movieId: selectedMovie.id,
      roomId: room.id,
      roomName: room.name,
      cinemaName: "CGV Hùng Vương Plaza",
      date: schedDate,
      startTime: schedTime,
      endTime: "22:00",
      format,
      basePrice: room.format === "IMAX" ? 135000 : 95000,
      availableSeats: room.totalSeats,
      totalSeats: room.totalSeats,
      occupiedSeats: [],
      status: "Mở bán",
    })
    if (!res.ok) {
      setConflictOk(false)
      setActiveModal("schedule-conflict")
      return
    }
    toast.success(`Đã công bố lịch chiếu ${selectedMovie.title} tại ${room.name} (${schedTime})`)
  }

  const handleSaveMovie = () => {
    const mins = parseInt(formDuration, 10) || selectedMovie.durationMinutes
    const status: MovieStatus = formStatus.includes("Sắp")
      ? "Sắp chiếu"
      : formStatus.includes("Ngừng")
      ? "Ngừng chiếu"
      : "Đang chiếu"
    upsertMovie({
      ...selectedMovie,
      title: formTitle,
      genre: formGenre,
      durationMinutes: mins,
      ageRating: formAge,
      releaseDate: formRelease,
      status,
    })
    setDirty(false)
    toast.success(`Đã lưu hồ sơ phim ${formTitle}.`)
  }

  return (
    <WorkspaceSidebarShell
      mode="admin"
      staffName="Phạm Tuấn"
      staffSub="Quản lý rạp"
    >
      <div className="space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h1 className="text-2xl font-bold tracking-tight text-[#141620]">
              Phim hay. Lịch chiếu tối ưu.
            </h1>
            <p className="text-xs text-slate-500 mt-0.5">
              Quản lý danh mục phim và kiểm tra xung đột trước khi công bố.
            </p>
          </div>
          <Button
            type="button"
            onClick={() => {
              const newCode = `PH0${movies.length + 1}`
              const created = {
                ...selectedMovie,
                id: `ph-${Date.now()}`,
                code: newCode,
                title: `Phim mới ${newCode}`,
              }
              upsertMovie(created)
              handleSelectMovie(created.id)
              toast.success(`Đã thêm phim mới ${created.code}`)
            }}
            className="h-10 px-5 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
          >
            + Thêm phim mới
          </Button>
        </div>

        {/* Filter Bar + Table */}
        <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
          <div className="grid grid-cols-1 md:grid-cols-[1.6fr_0.7fr_0.7fr] gap-3">
            <div className="relative">
              <Input
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Tìm tên phim hoặc mã phim..."
                className="h-10 bg-[#F3F5F9] rounded-xl text-xs pr-9"
              />
              <Search className="size-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
            </div>

            <Select value={statusFilter} onValueChange={setStatusFilter}>
              <SelectTrigger className="h-10 bg-[#F3F5F9] rounded-xl text-xs">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="Đang chiếu">Đang chiếu</SelectItem>
                <SelectItem value="Sắp chiếu">Sắp chiếu</SelectItem>
                <SelectItem value="Tất cả">Tất cả trạng thái</SelectItem>
              </SelectContent>
            </Select>

            <Select value={formatFilter} onValueChange={setFormatFilter}>
              <SelectTrigger className="h-10 bg-[#F3F5F9] rounded-xl text-xs">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="Tất cả định dạng">Tất cả định dạng</SelectItem>
                <SelectItem value="2D">2D</SelectItem>
                <SelectItem value="3D">3D</SelectItem>
                <SelectItem value="IMAX">IMAX</SelectItem>
                <SelectItem value="4DX">4DX</SelectItem>
              </SelectContent>
            </Select>
          </div>

          <Table>
            <TableHeader>
              <TableRow className="bg-[#F8F9FC] hover:bg-[#F8F9FC]">
                <TableHead className="text-[11px] text-slate-500">Mã phim</TableHead>
                <TableHead className="text-[11px] text-slate-500">Tên phim</TableHead>
                <TableHead className="text-[11px] text-slate-500">Thể loại</TableHead>
                <TableHead className="text-[11px] text-slate-500">Thời lượng</TableHead>
                <TableHead className="text-[11px] text-slate-500">Nhãn tuổi</TableHead>
                <TableHead className="text-[11px] text-slate-500">Khởi chiếu</TableHead>
                <TableHead className="text-[11px] text-slate-500">Trạng thái</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {filteredMovies.map((mv) => {
                const active = mv.id === selectedMovie.id
                return (
                  <TableRow
                    key={mv.id}
                    onClick={() => handleSelectMovie(mv.id)}
                    className={cn(
                      "cursor-pointer",
                      active ? "bg-[#FFF1F3] hover:bg-[#FFF1F3]" : ""
                    )}
                  >
                    <TableCell className="text-xs text-slate-500">{mv.code}</TableCell>
                    <TableCell className="text-xs font-bold text-[#141620]">
                      {mv.title}
                    </TableCell>
                    <TableCell className="text-xs text-slate-600">{mv.genre}</TableCell>
                    <TableCell className="text-xs text-slate-600">
                      {mv.durationMinutes} phút
                    </TableCell>
                    <TableCell className="text-xs font-semibold text-slate-700">
                      {mv.ageRating}
                    </TableCell>
                    <TableCell className="text-xs text-slate-600">
                      {mv.releaseDate}
                    </TableCell>
                    <TableCell className="text-xs font-semibold text-[#1F7A47]">
                      {mv.status}
                    </TableCell>
                  </TableRow>
                )
              })}
            </TableBody>
          </Table>
        </div>

        {/* Bottom 2 Columns: Schedule + Movie Profile */}
        <div className="grid grid-cols-1 lg:grid-cols-[1.35fr_0.95fr] gap-5 items-start">
          {/* Lập lịch chiếu */}
          <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <div className="flex items-center justify-between">
              <h2 className="text-base font-bold text-[#141620]">Lập lịch chiếu</h2>
              <span className="text-xs text-slate-400">30/11/2026</span>
            </div>

            <div className="divide-y divide-black/[0.04]">
              {scheduleRows.map((st) => {
                const mv = movies.find((m) => m.id === st.movieId)
                const isSelected = st.id === selectedScheduleId
                return (
                  <button
                    key={st.id}
                    type="button"
                    onClick={() => setSelectedScheduleId(st.id)}
                    className={cn(
                      "w-full text-left rounded-lg px-3 py-3 flex items-center justify-between gap-4 transition-colors cursor-pointer",
                      isSelected
                        ? "bg-[#FFF1F3]"
                        : "bg-transparent hover:bg-[#F7F8FC]"
                    )}
                  >
                    <div className="flex items-center gap-4">
                      <div>
                        <p className="text-sm font-extrabold text-[#141620]">
                          {st.startTime}
                        </p>
                        <p className="text-[11px] text-slate-400">{st.endTime}</p>
                      </div>
                      <div>
                        <p className="text-xs font-bold text-[#141620]">{mv?.title}</p>
                        <p className="text-[11px] text-slate-500">
                          {st.roomName} · {st.format}
                        </p>
                      </div>
                    </div>
                    <span
                      className={`text-[11px] font-bold ${
                        isSelected ? "text-[#D92D43]" : "text-[#1F7A47]"
                      }`}
                    >
                      {isSelected ? "Đang chọn" : st.status}
                    </span>
                  </button>
                )
              })}
            </div>

            <div className="grid grid-cols-3 gap-3 pt-1">
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Phòng chiếu</Label>
                <Select value={schedRoom} onValueChange={setSchedRoom}>
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    {rooms.map((r) => (
                      <SelectItem key={r.id} value={r.id}>
                        {r.code} · {r.format}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Ngày chiếu</Label>
                <Input
                  value={schedDate}
                  onChange={(e) => setSchedDate(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Giờ bắt đầu</Label>
                <Input
                  value={schedTime}
                  onChange={(e) => setSchedTime(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>
            </div>

            <div
              className={`rounded-lg px-3 py-2 text-[11px] font-semibold ${
                conflictOk
                  ? "bg-[#EAF5EE] text-[#1F7A47]"
                  : "bg-[#FFF4E4] text-[#A86512]"
              }`}
            >
              {conflictOk
                ? "✓ Không trùng giờ · Đúng định dạng IMAX"
                : "! Phát hiện trùng khung giờ với suất chiếu khác"}
            </div>

            <div className="grid grid-cols-2 gap-3">
              <Button
                type="button"
                variant="secondary"
                onClick={handleCheckConflict}
                className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
              >
                Kiểm tra xung đột
              </Button>
              <Button
                type="button"
                onClick={handlePublishSchedule}
                className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer"
              >
                Công bố lịch chiếu
              </Button>
            </div>
          </div>

          {/* Hồ sơ phim */}
          <div className="rounded-2xl bg-white p-5 space-y-3.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 className="text-base font-bold text-[#141620]">Hồ sơ phim</h2>

            <div className="space-y-1">
              <Label className="text-[11px] text-slate-500">Tên phim</Label>
              <Input
                value={formTitle}
                onChange={(e) => {
                  setFormTitle(e.target.value)
                  setDirty(true)
                }}
                className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
              />
            </div>

            <div className="space-y-1">
              <Label className="text-[11px] text-slate-500">Thể loại</Label>
              <Select
                value={formGenre}
                onValueChange={(v) => {
                  setFormGenre(v)
                  setDirty(true)
                }}
              >
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="Tâm lý, Hành động">Tâm lý, Hành động</SelectItem>
                  <SelectItem value="Hoạt hình, Gia đình">Hoạt hình, Gia đình</SelectItem>
                  <SelectItem value="Khoa học viễn tưởng">Khoa học viễn tưởng</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="grid grid-cols-2 gap-3">
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Thời lượng</Label>
                <Input
                  value={formDuration}
                  onChange={(e) => {
                    setFormDuration(e.target.value)
                    setDirty(true)
                  }}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>
              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Nhãn tuổi</Label>
                <Select
                  value={formAge}
                  onValueChange={(v) => {
                    setFormAge(v as AgeRating)
                    setDirty(true)
                  }}
                >
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="P">P</SelectItem>
                    <SelectItem value="C13">C13</SelectItem>
                    <SelectItem value="C16">C16</SelectItem>
                    <SelectItem value="C18">C18</SelectItem>
                  </SelectContent>
                </Select>
              </div>
            </div>

            <div className="space-y-1">
              <Label className="text-[11px] text-slate-500">Ngày khởi chiếu</Label>
              <Input
                value={formRelease}
                onChange={(e) => {
                  setFormRelease(e.target.value)
                  setDirty(true)
                }}
                className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
              />
            </div>

            <div className="space-y-1">
              <Label className="text-[11px] text-slate-500">Trạng thái</Label>
              <Select
                value={formStatus}
                onValueChange={(v) => {
                  setFormStatus(v)
                  setDirty(true)
                }}
              >
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="Đang chiếu (Mở bán)">Đang chiếu (Mở bán)</SelectItem>
                  <SelectItem value="Sắp chiếu">Sắp chiếu</SelectItem>
                  <SelectItem value="Ngừng chiếu">Ngừng chiếu</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="grid grid-cols-[1.6fr_0.7fr] gap-2.5 pt-1">
              <Button
                type="button"
                onClick={handleSaveMovie}
                className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer"
              >
                Lưu phim
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => {
                  if (movies.length <= 1) {
                    toast.error("Cần giữ lại ít nhất 1 phim trong danh mục.")
                    return
                  }
                  deleteMovie(selectedMovie.id)
                  toast.success(`Đã xóa phim ${selectedMovie.title}`)
                }}
                className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
              >
                Xóa
              </Button>
            </div>
          </div>
        </div>
      </div>
    </WorkspaceSidebarShell>
  )
}
