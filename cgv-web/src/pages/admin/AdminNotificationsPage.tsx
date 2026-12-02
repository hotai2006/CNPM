import { useNavigate } from "react-router-dom"
import { toast } from "sonner"
import { WorkspaceSidebarShell } from "@/components/layout/WorkspaceSidebarShell"
import {
  SYSTEM_MODAL_SPECS,
  SystemModalCardBody,
} from "@/components/shared/SystemModalsDialog"
import { useCgvStore } from "@/context/CgvStoreContext"

export function AdminNotificationsPage() {
  const navigate = useNavigate()
  const { setActiveModal, setRole } = useCgvStore()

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
              Thông báo rõ. Thao tác an tâm.
            </h1>
            <p className="text-xs text-slate-500 mt-0.5">
              Các trạng thái quan trọng trong hành trình khách hàng và vận hành.
            </p>
          </div>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {SYSTEM_MODAL_SPECS.map((spec) => (
            <SystemModalCardBody
              key={spec.kind}
              spec={spec}
              onCloseX={() => setActiveModal(spec.kind)}
              onPrimary={() => {
                if (spec.kind === "payment-success") {
                  setRole("customer")
                  navigate("/tickets")
                } else {
                  setActiveModal(spec.kind)
                }
              }}
              onSecondary={() =>
                toast.info(`Đã đóng thẻ trạng thái: ${spec.title}`)
              }
              onTertiary={() => toast.info("Đã hủy thao tác.")}
            />
          ))}
        </div>
      </div>
    </WorkspaceSidebarShell>
  )
}
