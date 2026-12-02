import { useEffect, useState } from "react"
import { Check } from "lucide-react"
import { cn } from "@/lib/utils"

export function BookingStepsHeader({
  title,
  initialSeconds,
  currentStep,
}: {
  title: string
  initialSeconds: number
  currentStep: 2 | 3
}) {
  const [secondsLeft, setSecondsLeft] = useState(initialSeconds)

  useEffect(() => {
    const t = setInterval(() => {
      setSecondsLeft((s) => (s > 0 ? s - 1 : 0))
    }, 1000)
    return () => clearInterval(t)
  }, [])

  const mins = String(Math.floor(secondsLeft / 60)).padStart(2, "0")
  const secs = String(secondsLeft % 60).padStart(2, "0")

  const steps = [
    { num: 1, label: "Chọn suất chiếu" },
    { num: 2, label: "Ghế & combo" },
    { num: 3, label: "Thanh toán" },
    { num: 4, label: "Nhận vé" },
  ]

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-2xl sm:text-[28px] font-bold tracking-tight text-white">
          {title}
        </h1>
        <div className="rounded-full bg-[#1B1D27] px-4 py-1.5 text-xs font-semibold text-slate-300 tabular-nums">
          Giữ ghế {mins}:{secs}
        </div>
      </div>

      <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
        {steps.map((st) => {
          const done = st.num < currentStep
          const active = st.num === currentStep
          return (
            <div
              key={st.num}
              className={cn(
                "h-10 rounded-full px-4 flex items-center gap-2 text-xs font-semibold transition-colors",
                active
                  ? "bg-[#D92D43] text-white shadow-sm"
                  : done
                  ? "bg-[#1B1D27] text-emerald-400"
                  : "bg-[#141620] text-slate-400"
              )}
            >
              {done ? (
                <Check className="size-3.5 text-emerald-400 shrink-0" />
              ) : (
                <span className="font-bold">{st.num}</span>
              )}
              <span className="truncate">{st.label}</span>
            </div>
          )
        })}
      </div>
    </div>
  )
}
