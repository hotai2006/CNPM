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
import { useCgvStore } from "@/context/CgvStoreContext"
import type { Room, SeatType } from "@/types/cgv"
import { cn } from "@/lib/utils"

type BrushMode = "regular" | "vip" | "sweetbox" | "maintenance"
const ROW_LETTERS = ["A", "B", "C", "D", "E", "F", "G", "H", "I", "J"]

export function AdminRoomsPage() {
  const { rooms, updateRoom, updateRoomSeat, setActiveModal } = useCgvStore()
  const [selectedRoomId, setSelectedRoomId] = useState("p03")
  const [roomSearch, setRoomSearch] = useState("")
  const [cinemaSelect, setCinemaSelect] = useState("CGV Hùng Vương Plaza")
  const [brush, setBrush] = useState<BrushMode>("vip")

  const filteredRooms = useMemo(() => {
    const q = roomSearch.trim().toLowerCase()
    if (!q) return rooms
    return rooms.filter(
      (r) =>
        r.code.toLowerCase().includes(q) ||
        r.name.toLowerCase().includes(q) ||
        r.format.toLowerCase().includes(q)
    )
  }, [rooms, roomSearch])

  const room = rooms.find((r) => r.id === selectedRoomId) ?? rooms[0]
  const [roomCode, setRoomCode] = useState(room.code)
  const [roomName, setRoomName] = useState(room.name)
  const [roomFormat, setRoomFormat] = useState<Room["format"]>(room.format)
  const [roomStatus, setRoomStatus] = useState<Room["status"]>(room.status)

  const handleSelectRoom = (r: Room) => {
    setSelectedRoomId(r.id)
    setRoomCode(r.code)
    setRoomName(r.name)
    setRoomFormat(r.format)
    setRoomStatus(r.status)
  }

  const handlePaintSeat = (code: string) => {
    const current = room.seatMap[code] ?? { type: "regular", status: "available" }
    if (brush === "maintenance") {
      const nextStatus =
        current.status === "maintenance" ? "available" : "maintenance"
      updateRoomSeat(room.id, code, current.type, nextStatus)
    } else {
      updateRoomSeat(room.id, code, brush as SeatType, "available")
    }
  }

  const rowsToShow = ROW_LETTERS.slice(0, room.rows)
  const colsToShow = Array.from({ length: room.cols }, (_, i) => i + 1)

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
              Không gian chuẩn. Trải nghiệm tốt.
            </h1>
            <p className="text-xs text-slate-500 mt-0.5">
              Quản lý phòng chiếu và gán loại ghế trực quan.
            </p>
          </div>
          <Button
            type="button"
            onClick={() =>
              toast.info("Chức năng thêm phòng mới: Đã mở mẫu cấu hình phòng 10×12.")
            }
            className="h-10 px-5 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
          >
            + Thêm phòng
          </Button>
        </div>

        {/* Top Filter Row matching Figma */}
        <div className="grid grid-cols-1 md:grid-cols-[0.75fr_1.65fr] gap-4">
          <div className="relative">
            <Input
              value={roomSearch}
              onChange={(e) => setRoomSearch(e.target.value)}
              placeholder="Tìm mã / tên phòng..."
              className="h-10 bg-white rounded-xl text-xs pr-9"
            />
            <Search className="size-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
          </div>
          <Select value={cinemaSelect} onValueChange={setCinemaSelect}>
            <SelectTrigger className="h-10 bg-white rounded-xl text-xs">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="CGV Hùng Vương Plaza">
                Rạp: CGV Hùng Vương Plaza
              </SelectItem>
              <SelectItem value="CGV Crescent Mall">
                Rạp: CGV Crescent Mall
              </SelectItem>
            </SelectContent>
          </Select>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-[0.75fr_1.65fr] gap-5 items-start">
          {/* Left Room List & Detail */}
          <div className="space-y-4">
            <div className="rounded-2xl bg-white p-4 space-y-2 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
              <h2 className="text-sm font-bold text-[#141620] px-1">Phòng chiếu</h2>
              <div className="divide-y divide-black/[0.04]">
                {filteredRooms.map((r) => {
                  const active = r.id === room.id
                  return (
                    <button
                      key={r.id}
                      type="button"
                      onClick={() => handleSelectRoom(r)}
                      className={cn(
                        "w-full text-left rounded-lg px-2.5 py-2.5 transition-colors cursor-pointer",
                        active
                          ? "bg-[#FFF1F3]"
                          : "bg-transparent hover:bg-[#F7F8FC]"
                      )}
                    >
                      <div className="flex items-center justify-between text-xs">
                        <span className="font-bold text-[#141620]">{r.code}</span>
                        <span className="text-slate-500">
                          {r.format} · {r.totalSeats} ghế
                        </span>
                      </div>
                      <p
                        className={`text-[11px] font-medium mt-1 ${
                          active
                            ? "text-[#D92D43]"
                            : r.status.includes("Bảo trì")
                            ? "text-amber-600"
                            : "text-[#1F7A47]"
                        }`}
                      >
                        {active ? "Đang chọn" : r.status}
                      </p>
                    </button>
                  )
                })}
              </div>
            </div>

            <div className="rounded-2xl bg-white p-5 space-y-3.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
              <h2 className="text-sm font-bold text-[#141620]">
                Chi tiết phòng {room.code}
              </h2>

              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Mã phòng</Label>
                <Input
                  value={roomCode}
                  onChange={(e) => setRoomCode(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>

              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Tên phòng</Label>
                <Input
                  value={roomName}
                  onChange={(e) => setRoomName(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>

              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Định dạng</Label>
                <Select
                  value={roomFormat}
                  onValueChange={(v) => setRoomFormat(v as Room["format"])}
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
                <Label className="text-[11px] text-slate-500">Trạng thái</Label>
                <Select
                  value={roomStatus}
                  onValueChange={(v) => setRoomStatus(v as Room["status"])}
                >
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="Hoạt động">Hoạt động</SelectItem>
                    <SelectItem value="Bảo trì ghế E3">Bảo trì ghế E3</SelectItem>
                    <SelectItem value="Tạm đóng">Tạm đóng</SelectItem>
                  </SelectContent>
                </Select>
              </div>

              <p className="text-[11px] text-slate-400">
                {room.totalSeats} ghế / {room.rows} hàng × {room.cols} cột
              </p>

              <div className="grid grid-cols-[1.5fr_0.75fr] gap-2.5 pt-1">
                <Button
                  type="button"
                  onClick={() => {
                    updateRoom({
                      ...room,
                      name: roomName,
                      format: roomFormat,
                      status: roomStatus,
                    })
                    toast.success(`Đã lưu thông tin ${roomName}`)
                  }}
                  className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer"
                >
                  Lưu phòng
                </Button>
                <Button
                  type="button"
                  variant="secondary"
                  onClick={() => setActiveModal("delete-room")}
                  className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
                >
                  Xóa
                </Button>
              </div>
            </div>
          </div>

          {/* Right Interactive 10x12 Seat Grid */}
          <div className="rounded-2xl bg-white p-5 space-y-5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <h2 className="text-base font-bold text-[#141620]">
                Sơ đồ ghế · {room.name}
              </h2>
              <span className="text-xs text-slate-400">
                {room.rows} hàng × {room.cols} cột
              </span>
            </div>

            {/* Brush Selector Pills */}
            <div className="flex flex-wrap items-center gap-2">
              {[
                {
                  id: "regular" as const,
                  label: "Thường",
                  chipClass: "bg-[#F3F5F9] text-[#141620]",
                  dotClass: "bg-white",
                },
                {
                  id: "vip" as const,
                  label: "VIP",
                  chipClass: "bg-[#FFF4E4] text-[#9A5D10]",
                  dotClass: "bg-[#F7DCAA]",
                },
                {
                  id: "sweetbox" as const,
                  label: "Sweetbox",
                  chipClass: "bg-[#FFF1F3] text-[#C6283B]",
                  dotClass: "bg-[#FAD1D8]",
                },
                {
                  id: "maintenance" as const,
                  label: "× Bảo trì",
                  chipClass: "bg-[#F2F4F8] text-slate-600",
                  dotClass: "bg-slate-200",
                },
              ].map((b) => (
                <button
                  key={b.id}
                  type="button"
                  onClick={() => setBrush(b.id)}
                  className={cn(
                    "h-8 px-3.5 rounded-full text-xs font-semibold inline-flex items-center gap-1.5 transition-all cursor-pointer",
                    b.chipClass,
                    brush === b.id ? "ring-2 ring-[#D92D43]/40" : "opacity-80 hover:opacity-100"
                  )}
                >
                  <span className={cn("size-2.5 rounded-sm", b.dotClass)} />
                  {b.label}
                </button>
              ))}
              <Button
                type="button"
                variant="secondary"
                onClick={() =>
                  toast.success(`Đã áp dụng nhãn "${brush}" cho hàng đang chọn.`)
                }
                className="ml-auto h-8 px-4 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
              >
                Áp dụng hàng / ô
              </Button>
            </div>

            <div className="h-[3px] w-full rounded-full bg-slate-200" />

            {/* 10x12 Grid */}
            <div className="space-y-1.5 overflow-x-auto pb-1">
              {rowsToShow.map((row) => (
                <div
                  key={row}
                  className="flex items-center gap-1.5 min-w-[540px]"
                >
                  <span className="w-5 text-[11px] font-bold text-slate-400 text-center">
                    {row}
                  </span>
                  <div className="grid grid-cols-12 gap-1.5 flex-1">
                    {colsToShow.map((col) => {
                      const code = `${row}${col}`
                      const cell = room.seatMap[code] ?? {
                        type: "regular",
                        status: "available",
                      }
                      const isMaint = cell.status === "maintenance"

                      return (
                        <button
                          key={code}
                          type="button"
                          onClick={() => handlePaintSeat(code)}
                          className={cn(
                            "h-7 rounded-md text-[10px] font-semibold transition-colors cursor-pointer",
                            isMaint
                              ? "bg-[#E9ECF3] text-slate-500"
                              : cell.type === "vip"
                              ? "bg-[#FFF4E4] text-[#8E5611]"
                              : cell.type === "sweetbox"
                              ? "bg-[#FFF1F3] text-[#B92A3D]"
                              : "bg-white text-slate-600"
                          )}
                        >
                          {isMaint ? "×" : code}
                        </button>
                      )
                    })}
                  </div>
                </div>
              ))}
            </div>

            <p className="text-[11px] text-slate-400">
              Chọn hàng hoặc từng ghế để gán loại ghế và khóa bảo trì.
            </p>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <Button
                type="button"
                onClick={() => toast.success(`Đã lưu sơ đồ ghế ${room.name}!`)}
                className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer"
              >
                Lưu sơ đồ ghế
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => {
                  setBrush("maintenance")
                  toast.info("Đã bật chế độ Khóa ghế bảo trì — click ghế để khóa/mở.")
                }}
                className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
              >
                Khóa ghế bảo trì
              </Button>
            </div>

            <div className="pt-2 space-y-2">
              <Label className="text-[11px] text-slate-500">
                Cấu hình kích thước lưới
              </Label>
              <div className="grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-3">
                <div className="h-9 rounded-lg bg-[#F3F5F9] px-3 flex items-center text-xs font-medium text-[#141620]">
                  {room.rows} hàng (A–{ROW_LETTERS[room.rows - 1] ?? "J"})
                </div>
                <div className="h-9 rounded-lg bg-[#F3F5F9] px-3 flex items-center text-xs font-medium text-[#141620]">
                  {room.cols} cột
                </div>
                <Button
                  type="button"
                  variant="secondary"
                  onClick={() => toast.info("Đã khôi phục cấu hình lưới mặc định 10 × 12.")}
                  className="h-9 px-5 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
                >
                  Khôi phục mặc định
                </Button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </WorkspaceSidebarShell>
  )
}
