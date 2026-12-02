import { useMemo, useState } from "react"
import { Search } from "lucide-react"
import { toast } from "sonner"
import { WorkspaceSidebarShell } from "@/components/layout/WorkspaceSidebarShell"
import { Button } from "@/components/ui/button"
import { Checkbox } from "@/components/ui/checkbox"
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
import type { MemberProfile, StaffMember } from "@/types/cgv"
import { cn, formatVnd } from "@/lib/utils"

export function AdminPeoplePage() {
  const { members, staff, updateMember, upsertStaff } = useCgvStore()
  const [memberSearch, setMemberSearch] = useState("")
  const [tierFilter, setTierFilter] = useState("ALL")
  const [staffSearch, setStaffSearch] = useState("")
  const [roleFilter, setRoleFilter] = useState("ALL")

  const [selectedMemberId, setSelectedMemberId] = useState(members[0]?.id ?? "m01")
  const activeMember =
    members.find((m) => m.id === selectedMemberId) ?? members[0]
  const [mName, setMName] = useState(activeMember.name)
  const [mPhone, setMPhone] = useState(activeMember.phone)
  const [mEmail, setMEmail] = useState(activeMember.email)
  const [mDob, setMDob] = useState(activeMember.dob)
  const [mTier, setMTier] = useState<MemberProfile["tier"]>(activeMember.tier)
  const [mPoints, setMPoints] = useState(String(activeMember.points))

  const [selectedStaffId, setSelectedStaffId] = useState(staff[0]?.id ?? "nv01")
  const activeStaff = staff.find((s) => s.id === selectedStaffId) ?? staff[0]
  const [sLabelInput, setSLabelInput] = useState(`${activeStaff.code} · ${activeStaff.name}`)
  const [sGroup, setSGroup] = useState("Nhân viên bán vé (Box Office)")
  const [sShift, setSShift] = useState("Ca tối · 14:00 – 22:00")
  const [perms, setPerms] = useState(activeStaff.permissions)

  const filteredMembers = useMemo(() => {
    const q = memberSearch.trim().toLowerCase()
    return members.filter((m) => {
      const matchQuery =
        !q ||
        m.name.toLowerCase().includes(q) ||
        m.phone.includes(q) ||
        m.cardCode.toLowerCase().includes(q)
      const matchTier = tierFilter === "ALL" || m.tier === tierFilter
      return matchQuery && matchTier
    })
  }, [members, memberSearch, tierFilter])

  const filteredStaff = useMemo(() => {
    const q = staffSearch.trim().toLowerCase()
    return staff.filter((s) => {
      const matchQuery =
        !q || s.name.toLowerCase().includes(q) || s.code.toLowerCase().includes(q)
      const matchRole = roleFilter === "ALL" || s.roleLabel.includes(roleFilter)
      return matchQuery && matchRole
    })
  }, [staff, staffSearch, roleFilter])

  const handleSelectMember = (m: MemberProfile) => {
    setSelectedMemberId(m.id)
    setMName(m.name)
    setMPhone(m.phone)
    setMEmail(m.email)
    setMDob(m.dob)
    setMTier(m.tier)
    setMPoints(String(m.points))
  }

  const handleSelectStaff = (s: StaffMember) => {
    setSelectedStaffId(s.id)
    setSLabelInput(`${s.code} · ${s.name}`)
    setSGroup(
      s.roleLabel === "Nhân viên bán vé"
        ? "Nhân viên bán vé (Box Office)"
        : s.roleLabel
    )
    setSShift(
      s.shift === "Ca tối" ? "Ca tối · 14:00 – 22:00" : s.shift
    )
    setPerms(s.permissions)
  }

  const spendPct = Math.min(
    100,
    Math.round((activeMember.yearlySpend / activeMember.vipThreshold) * 100)
  )

  return (
    <WorkspaceSidebarShell
      mode="admin"
      staffName="Phạm Tuấn"
      staffSub="Quản lý rạp"
    >
      <div className="space-y-5">
        <div>
          <h1 className="text-2xl font-bold tracking-tight text-[#141620]">
            Con người &amp; đặc quyền.
          </h1>
          <p className="text-xs text-slate-500 mt-0.5">
            Chăm sóc hội viên và cấp đúng quyền cho từng vai trò.
          </p>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
          {/* Left: Members */}
          <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 className="text-base font-bold text-[#141620]">Hội viên CGV</h2>

            <div className="space-y-2.5">
              <div className="relative">
                <Input
                  value={memberSearch}
                  onChange={(e) => setMemberSearch(e.target.value)}
                  placeholder="Tìm tên, SĐT hoặc mã hội viên"
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs pr-8"
                />
                <Search className="size-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2" />
              </div>

              <Select value={tierFilter} onValueChange={setTierFilter}>
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="ALL">
                    Hạng thẻ: Tất cả (Member / Gold / VIP)
                  </SelectItem>
                  <SelectItem value="Member">Member</SelectItem>
                  <SelectItem value="Gold Member">Gold Member</SelectItem>
                  <SelectItem value="VIP">VIP</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="divide-y divide-black/[0.04]">
              {filteredMembers.map((m) => {
                const selected = m.id === activeMember.id
                return (
                  <button
                    key={m.id}
                    type="button"
                    onClick={() => handleSelectMember(m)}
                    className={cn(
                      "w-full text-left rounded-lg px-2.5 py-2.5 flex items-center justify-between transition-colors cursor-pointer",
                      selected
                        ? "bg-[#FFF1F3]"
                        : "bg-transparent hover:bg-[#F7F8FC]"
                    )}
                  >
                    <div>
                      <p className="text-xs font-bold text-[#141620]">{m.name}</p>
                      <p className="text-[11px] text-slate-400 mt-0.5">
                        {m.cardCode.replace("CGV-HV-", "")} · {m.phone}
                      </p>
                    </div>
                    <div className="text-right">
                      <p className="text-xs font-bold text-[#141620] tabular-nums">
                        {m.points.toLocaleString("vi-VN")} điểm
                      </p>
                      <p className="text-[10px] font-bold text-amber-600">
                        {m.tier === "Gold Member" ? "Gold" : m.tier}
                      </p>
                    </div>
                  </button>
                )
              })}
            </div>

            <div className="pt-2 space-y-3">
              <h3 className="text-sm font-bold text-[#141620]">
                Hồ sơ hội viên đang chọn
              </h3>

              <div className="grid grid-cols-2 gap-3">
                <div className="space-y-1">
                  <Label className="text-[11px] text-slate-500">Họ tên</Label>
                  <Input
                    value={mName}
                    onChange={(e) => setMName(e.target.value)}
                    className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                  />
                </div>
                <div className="space-y-1">
                  <Label className="text-[11px] text-slate-500">Số điện thoại</Label>
                  <Input
                    value={mPhone}
                    onChange={(e) => setMPhone(e.target.value)}
                    className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                  />
                </div>
              </div>

              <div className="grid grid-cols-2 gap-3">
                <div className="space-y-1">
                  <Label className="text-[11px] text-slate-500">Email</Label>
                  <Input
                    value={mEmail}
                    onChange={(e) => setMEmail(e.target.value)}
                    className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                  />
                </div>
                <div className="space-y-1">
                  <Label className="text-[11px] text-slate-500">Ngày sinh</Label>
                  <Input
                    value={mDob}
                    onChange={(e) => setMDob(e.target.value)}
                    className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                  />
                </div>
              </div>

              <div className="grid grid-cols-2 gap-3">
                <div className="space-y-1">
                  <Label className="text-[11px] text-slate-500">Hạng thẻ</Label>
                  <Select
                    value={mTier}
                    onValueChange={(v) => setMTier(v as MemberProfile["tier"])}
                  >
                    <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="Member">Member</SelectItem>
                      <SelectItem value="Gold Member">Gold Member</SelectItem>
                      <SelectItem value="VIP">VIP</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
                <div className="space-y-1">
                  <Label className="text-[11px] text-slate-500">
                    Điểm tích lũy
                  </Label>
                  <Input
                    value={mPoints}
                    onChange={(e) => setMPoints(e.target.value)}
                    className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                  />
                </div>
              </div>

              <div className="flex items-end justify-between pt-1">
                <div>
                  <p className="text-[10px] text-slate-400">Chi tiêu năm 2026</p>
                  <p className="text-xs font-bold text-[#9C6514] mt-0.5">
                    {formatVnd(activeMember.yearlySpend)} / Đạt {spendPct}% ngưỡng VIP
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => {
                    updateMember({ ...activeMember, locked: !activeMember.locked })
                    toast.warning(
                      activeMember.locked
                        ? `Đã mở khóa thẻ ${activeMember.cardCode}`
                        : `Đã khóa tạm thẻ ${activeMember.cardCode}`
                    )
                  }}
                  className="text-xs font-semibold text-[#D92D43] hover:underline cursor-pointer"
                >
                  {activeMember.locked ? "Mở khóa thẻ" : "Khóa thẻ"}
                </button>
              </div>

              <div className="grid grid-cols-2 gap-3 pt-1">
                <Button
                  type="button"
                  onClick={() => {
                    updateMember({
                      ...activeMember,
                      name: mName,
                      phone: mPhone,
                      email: mEmail,
                      dob: mDob,
                      tier: mTier,
                      points:
                        parseInt(mPoints.replace(/\D/g, ""), 10) ||
                        activeMember.points,
                    })
                    toast.success(`Đã lưu hồ sơ hội viên ${mName}`)
                  }}
                  className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer"
                >
                  Lưu hồ sơ
                </Button>
                <Button
                  type="button"
                  variant="secondary"
                  onClick={() =>
                    toast.info(
                      `${mName}: đạt ${spendPct}% ngưỡng nâng hạng VIP (cần ${formatVnd(
                        Math.max(0, activeMember.vipThreshold - activeMember.yearlySpend)
                      )})`
                    )
                  }
                  className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
                >
                  Xét hạng thẻ
                </Button>
              </div>
            </div>
          </div>

          {/* Right: Staff & RBAC */}
          <div className="rounded-2xl bg-white p-5 space-y-4 shadow-[0_1px_3px_rgba(16,17,23,0.035)]">
            <h2 className="text-base font-bold text-[#141620]">
              Nhân sự &amp; phân quyền
            </h2>

            <div className="space-y-2.5">
              <div className="relative">
                <Input
                  value={staffSearch}
                  onChange={(e) => setStaffSearch(e.target.value)}
                  placeholder="Tìm mã NV hoặc họ tên..."
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs pr-8"
                />
                <Search className="size-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2" />
              </div>

              <Select value={roleFilter} onValueChange={setRoleFilter}>
                <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="ALL">Chức vụ: Tất cả bộ phận</SelectItem>
                  <SelectItem value="bán vé">Nhân viên bán vé</SelectItem>
                  <SelectItem value="soát vé">Nhân viên soát vé</SelectItem>
                  <SelectItem value="Kế toán">Kế toán rạp</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="divide-y divide-black/[0.04]">
              {filteredStaff.map((s) => {
                const selected = s.id === activeStaff.id
                return (
                  <button
                    key={s.id}
                    type="button"
                    onClick={() => handleSelectStaff(s)}
                    className={cn(
                      "w-full text-left rounded-lg px-2.5 py-2.5 flex items-center justify-between transition-colors cursor-pointer",
                      selected
                        ? "bg-[#FFF1F3]"
                        : "bg-transparent hover:bg-[#F7F8FC]"
                    )}
                  >
                    <div>
                      <p className="text-xs font-bold text-[#141620]">
                        {s.code} · {s.name}
                      </p>
                      <p className="text-[11px] text-slate-400 mt-0.5">
                        {s.roleLabel} · {s.shift}
                      </p>
                    </div>
                    <span className="rounded-full bg-[#EAF5EE] px-2.5 py-0.5 text-[10px] font-bold text-[#1F7A47]">
                      {s.status}
                    </span>
                  </button>
                )
              })}
            </div>

            <div className="pt-2 space-y-3">
              <h3 className="text-sm font-bold text-[#141620]">
                Phân quyền cho {activeStaff.name}
              </h3>

              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">
                  Mã / Họ tên nhân viên
                </Label>
                <Input
                  value={sLabelInput}
                  onChange={(e) => setSLabelInput(e.target.value)}
                  className="h-9 bg-[#F3F5F9] rounded-lg text-xs"
                />
              </div>

              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Nhóm chức vụ</Label>
                <Select value={sGroup} onValueChange={setSGroup}>
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="Nhân viên bán vé (Box Office)">
                      Nhân viên bán vé (Box Office)
                    </SelectItem>
                    <SelectItem value="Nhân viên soát vé">
                      Nhân viên soát vé
                    </SelectItem>
                    <SelectItem value="Kế toán rạp">Kế toán rạp</SelectItem>
                    <SelectItem value="Quản lý rạp">Quản lý rạp</SelectItem>
                  </SelectContent>
                </Select>
              </div>

              <div className="space-y-1">
                <Label className="text-[11px] text-slate-500">Ca làm việc</Label>
                <Select value={sShift} onValueChange={setSShift}>
                  <SelectTrigger className="h-9 bg-[#F3F5F9] rounded-lg text-xs">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="Ca tối · 14:00 – 22:00">
                      Ca tối · 14:00 – 22:00
                    </SelectItem>
                    <SelectItem value="Ca sáng · 08:00 – 14:00">
                      Ca sáng · 08:00 – 14:00
                    </SelectItem>
                    <SelectItem value="Hành chính">Hành chính</SelectItem>
                  </SelectContent>
                </Select>
              </div>

              <div className="space-y-2.5 pt-1 text-xs text-slate-700">
                <label className="flex items-center gap-2.5 cursor-pointer">
                  <Checkbox
                    checked={perms.posAndRefund}
                    onCheckedChange={(v) =>
                      setPerms((p) => ({ ...p, posAndRefund: Boolean(v) }))
                    }
                    className="data-[state=checked]:bg-[#D92D43] data-[state=checked]:border-[#D92D43]"
                  />
                  Bán vé, chọn ghế, in vé &amp; hoàn vé
                </label>

                <label className="flex items-center gap-2.5 cursor-pointer">
                  <Checkbox
                    checked={perms.memberLookup}
                    onCheckedChange={(v) =>
                      setPerms((p) => ({ ...p, memberLookup: Boolean(v) }))
                    }
                    className="data-[state=checked]:bg-[#D92D43] data-[state=checked]:border-[#D92D43]"
                  />
                  Tra cứu &amp; quản lý hội viên tại quầy
                </label>

                <label className="flex items-center gap-2.5 cursor-pointer">
                  <Checkbox
                    checked={perms.scheduleAndReconcile}
                    onCheckedChange={(v) =>
                      setPerms((p) => ({
                        ...p,
                        scheduleAndReconcile: Boolean(v),
                      }))
                    }
                    className="data-[state=checked]:bg-[#D92D43] data-[state=checked]:border-[#D92D43]"
                  />
                  Lập lịch chiếu &amp; đối soát doanh thu
                </label>

                <p className="text-[11px] text-slate-400">
                  Chỉ quản lý / kế toán được cấp quyền đối soát.
                </p>
              </div>

              <div className="grid grid-cols-[1.5fr_0.75fr] gap-2.5 pt-1">
                <Button
                  type="button"
                  onClick={() => {
                    upsertStaff({
                      ...activeStaff,
                      permissions: perms,
                      roleLabel: sGroup.replace(" (Box Office)", ""),
                      shift: sShift.includes("Ca tối") ? "Ca tối" : sShift,
                    })
                    toast.success(`Đã cập nhật quyền cho ${activeStaff.name}`)
                  }}
                  className="h-10 rounded-xl bg-[#D92D43] hover:bg-[#be2438] text-white text-xs font-semibold cursor-pointer"
                >
                  Lưu nhân viên &amp; quyền
                </Button>
                <Button
                  type="button"
                  variant="secondary"
                  onClick={() => {
                    const nextCode = `NV0${staff.length + 1}`
                    upsertStaff({
                      id: `nv-${Date.now()}`,
                      code: nextCode,
                      name: "Phạm Minh Khoa",
                      roleLabel: "Nhân viên bán vé",
                      shift: "Ca sáng",
                      status: "Hoạt động",
                      permissions: {
                        posAndRefund: true,
                        memberLookup: true,
                        scheduleAndReconcile: false,
                      },
                    })
                    toast.success(`Đã thêm nhân viên mới ${nextCode}`)
                  }}
                  className="h-10 rounded-xl bg-[#F2F4F8] hover:bg-[#e5e8f0] text-[#141620] text-xs font-semibold cursor-pointer"
                >
                  + Thêm
                </Button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </WorkspaceSidebarShell>
  )
}
