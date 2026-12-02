import { useMemo, useState } from "react"
import { Minus, Plus, Search } from "lucide-react"
import { toast } from "sonner"
import { WorkspaceSidebarShell } from "@/components/layout/WorkspaceSidebarShell"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select"
import { useCgvStore } from "@/context/CgvStoreContext"
import { formatVnd } from "@/lib/utils"

export function ConcessionsPage() {
  const { combos } = useCgvStore()
  const [search, setSearch] = useState("")
  const [cart, setCart] = useState<Record<string, number>>({
    cb01: 1,
    cb04: 1,
  })
  const [paymentMethod, setPaymentMethod] = useState("Tiền mặt tại quầy F&B")
  const [paid, setPaid] = useState(false)

  const filteredCombos = useMemo(() => {
    const q = search.trim().toLowerCase()
    if (!q) return combos
    return combos.filter(
      (c) =>
        c.name.toLowerCase().includes(q) ||
        c.code.toLowerCase().includes(q) ||
        c.description.toLowerCase().includes(q)
    )
  }, [combos, search])

  const cartEntries = Object.entries(cart).filter(([, qty]) => qty > 0)
  const totalAmount = cartEntries.reduce((sum, [id, qty]) => {
    const item = combos.find((c) => c.id === id)
    return sum + (item ? item.price * qty : 0)
  }, 0)

  const updateCart = (id: string, delta: number) => {
    setPaid(false)
    setCart((prev) => {
      const next = Math.max(0, (prev[id] ?? 0) + delta)
      return { ...prev, [id]: next }
    })
  }

  return (
    <WorkspaceSidebarShell
      mode="ops"
      staffName="Trần Hùng"
      staffSub="Ca tối · 14:00 – 22:00"
    >
      <div className="space-y-5">
        <div>
          <h1 className="text-2xl font-bold tracking-tight text-[#141620]">
            Quầy bắp nước
          </h1>
          <p className="text-xs text-slate-500 mt-0.5">
            Bán combo mới hoặc quét phiếu F&amp;B đã thanh toán.
          </p>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-[1.55fr_0.95fr] gap-5 items-start">
          {/* Left Column */}
          <div className="space-y-4">
            <div className="relative">
              <Input
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Quét phiếu nhận F&B / tìm tên combo..."
                className="h-10 bg-white rounded-xl text-xs pr-9"
              />
              <Search className="size-3.5 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2" />
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              {filteredCombos.map((combo) => (
                <div
                  key={combo.id}
                  className="rounded-2xl bg-white p-4 space-y-3.5 shadow-[0_1px_3px_rgba(16,17,23,0.035)]"
                >
                  <div className="flex items-center gap-3.5">
                    <img
                      src={combo.imageUrl}
                      alt={combo.name}
                      className="size-20 rounded-xl object-cover shrink-0"
                    />
                    <div className="space-y-1 min-w-0">
                      <p className="text-[10px] font-bold text-slate-400">
                        {combo.code}
                      </p>
                      <h3 className="text-sm font-bold text-[#141620] truncate">
                        {combo.name}
                      </h3>
                      <p className="text-[11px] text-slate-500">{combo.description}</p>
                      <p className="text-sm font-extrabold text-[#141620] pt-0.5">
                        {formatVnd(combo.price)}
                      </p>
                    </div>
                  </div>

                  <Button
                    type="button"
                    variant="secondary"
                    onClick={() => updateCart(combo.id, 1)}
                    className="w-full h-9 rounded-xl bg-[#F2F4F8] hover:bg-[#e4e8f0] text-[#141620] font-semibold text-xs cursor-pointer"
                  >
                    + Thêm vào đơn
                  </Button>
                </div>
              ))}
            </div>

            {/* Online F&B Pickup Card */}
            <div className="rounded-2xl bg-[#EAF5EE] p-5 space-y-3">
              <div>
                <h3 className="text-sm font-bold text-[#1F7A47]">
                  Khách đã thanh toán trực tuyến?
                </h3>
                <p className="text-xs text-[#2E6F4B] mt-0.5">
                  Quét mã phiếu F&amp;B, kiểm tra trạng thái rồi xác nhận giao bắp.
                </p>
              </div>
              <div className="grid grid-cols-2 gap-3">
                <Button
                  type="button"
                  variant="outline"
                  onClick={() =>
                    toast.info("Phiếu #FB019 · 1 × My Combo · Trạng thái: Đã thanh toán online")
                  }
                  className="h-9 rounded-xl bg-white text-xs font-semibold text-[#141620] cursor-pointer"
                >
                  Kiểm tra phiếu
                </Button>
                <Button
                  type="button"
                  variant="outline"
                  onClick={() =>
                    toast.success("Đã xác nhận giao bắp cho phiếu #FB019!")
                  }
                  className="h-9 rounded-xl bg-white text-xs font-semibold text-[#141620] cursor-pointer"
                >
                  Xác nhận giao bắp
                </Button>
              </div>
            </div>
          </div>

          {/* Right F&B Receipt */}
          <aside className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <div className="space-y-2">
              <h2 className="text-base font-bold text-[#141620]">Hóa đơn bắp nước</h2>
              <p className="text-[11px] text-slate-400">HD-FB-2091</p>
              <Select
                value={paid ? "paid" : "unpaid"}
                onValueChange={(v) => setPaid(v === "paid")}
              >
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="unpaid">Chưa thanh toán (Mua mới)</SelectItem>
                  <SelectItem value="paid">Đã thanh toán (Nhận tại quầy)</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="space-y-3 py-3">
              {cartEntries.length === 0 ? (
                <p className="text-xs text-slate-400 text-center py-4">
                  Chưa có combo trong hóa đơn.
                </p>
              ) : (
                cartEntries.map(([id, qty]) => {
                  const combo = combos.find((c) => c.id === id)
                  if (!combo) return null
                  return (
                    <div
                      key={id}
                      className="flex items-center justify-between gap-2 text-xs"
                    >
                      <div className="space-y-1">
                        <p className="font-bold text-[#141620]">{combo.name}</p>
                        <div className="inline-flex items-center gap-2 text-[11px] text-slate-500">
                          <span>Số lượng</span>
                          <button
                            type="button"
                            onClick={() => updateCart(id, -1)}
                            className="size-5 rounded inline-flex items-center justify-center cursor-pointer"
                          >
                            <Minus className="size-2.5" />
                          </button>
                          <span className="font-bold text-[#141620]">{qty}</span>
                          <button
                            type="button"
                            onClick={() => updateCart(id, 1)}
                            className="size-5 rounded inline-flex items-center justify-center cursor-pointer"
                          >
                            <Plus className="size-2.5" />
                          </button>
                        </div>
                      </div>
                      <span className="font-bold text-[#141620] tabular-nums">
                        {formatVnd(combo.price * qty)}
                      </span>
                    </div>
                  )
                })
              )}
            </div>

            <div className="space-y-1.5">
              <span className="text-[11px] font-medium text-slate-500">
                Phương thức thu
              </span>
              <Select value={paymentMethod} onValueChange={setPaymentMethod}>
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="Tiền mặt tại quầy F&B">
                    Tiền mặt tại quầy F&amp;B
                  </SelectItem>
                  <SelectItem value="QR / Ví điện tử">QR / Ví điện tử</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="flex items-center justify-between text-xs pt-1">
              <span className="text-slate-500">Tổng thanh toán</span>
              <span className="text-base font-extrabold text-[#141620] tabular-nums">
                {formatVnd(totalAmount)}
              </span>
            </div>

            <Button
              type="button"
              onClick={() => {
                if (totalAmount === 0) {
                  toast.error("Vui lòng chọn ít nhất 1 combo.")
                  return
                }
                setPaid(true)
                toast.success(`Đã lập hóa đơn HD-FB-2091 (${formatVnd(totalAmount)})`)
              }}
              className="w-full h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white font-semibold text-xs cursor-pointer"
            >
              Lập hóa đơn &amp; thu tiền
            </Button>

            <div className="grid grid-cols-2 gap-2.5">
              <Button
                type="button"
                variant="secondary"
                onClick={() => toast.success("Đang in phiếu F&B HD-FB-2091...")}
                className="h-9 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
              >
                In phiếu F&amp;B
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => {
                  setCart({})
                  setPaid(false)
                }}
                className="h-9 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
              >
                Làm mới
              </Button>
            </div>
          </aside>
        </div>
      </div>
    </WorkspaceSidebarShell>
  )
}
