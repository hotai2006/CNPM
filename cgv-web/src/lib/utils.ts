import { clsx, type ClassValue } from "clsx"
import { twMerge } from "tailwind-merge"

export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs))
}

export function formatVnd(amount: number): string {
  return `${amount.toLocaleString("vi-VN")} đ`
}

const AGE_BADGE_MAP: Record<string, string> = {
  C18: "bg-rose-500/25 text-rose-300 border-rose-400/40",
  C16: "bg-amber-500/20 text-amber-400 border-amber-500/30",
  C13: "bg-sky-500/25 text-sky-300 border-sky-400/40",
  P: "bg-emerald-500/25 text-emerald-300 border-emerald-400/45 shadow-sm",
}

export function getAgeBadgeClass(rating: string): string {
  return AGE_BADGE_MAP[rating] ?? "bg-amber-500/20 text-amber-400 border-amber-500/30"
}
