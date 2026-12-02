export type PortalRole = "customer" | "staff" | "manager"

export type AgeRating = "P" | "C13" | "C16" | "C18"
export type MovieFormat = "2D Phụ đề" | "3D" | "IMAX" | "4DX"
export type MovieStatus = "Đang chiếu" | "Sắp chiếu" | "Ngừng chiếu"
export type SeatType = "regular" | "vip" | "sweetbox"
export type SeatStatus = "available" | "occupied" | "maintenance"

export interface Movie {
  id: string
  code: string
  title: string
  tagline: string
  synopsis: string
  genre: string
  durationMinutes: number
  ageRating: AgeRating
  releaseDate: string
  director: string
  cast: string
  formats: MovieFormat[]
  posterUrl: string
  heroUrl: string
  trailerDuration: string
  status: MovieStatus
}

export interface Room {
  id: string
  code: string
  name: string
  format: "2D" | "3D" | "IMAX" | "4DX"
  rows: number
  cols: number
  totalSeats: number
  status: "Hoạt động" | "Bảo trì ghế E3" | "Tạm đóng"
  seatMap: Record<string, { type: SeatType; status: SeatStatus }>
}

export interface Showtime {
  id: string
  code: string
  movieId: string
  roomId: string
  roomName: string
  cinemaName: string
  date: string
  startTime: string
  endTime: string
  format: MovieFormat
  basePrice: number
  availableSeats: number
  totalSeats: number
  occupiedSeats: string[]
  status: "Mở bán" | "Sắp chiếu" | "Đã đóng"
}

export interface ComboItem {
  id: string
  code: string
  name: string
  description: string
  price: number
  imageUrl: string
  active: boolean
}

export interface Voucher {
  id: string
  code: string
  title: string
  badge: string
  discountDisplay: string
  discountType: "fixed" | "percent"
  discountValue: number
  minOrder: number
  expiryDate: string
  rules: string[]
  remainingUses: number
  active: boolean
  saved?: boolean
}

export interface MemberProfile {
  id: string
  cardCode: string
  name: string
  phone: string
  email: string
  dob: string
  tier: "Member" | "Gold Member" | "VIP"
  points: number
  yearlySpend: number
  vipThreshold: number
  locked: boolean
}

export interface PointActivity {
  id: string
  date: string
  title: string
  delta: number
}

export interface TicketOrder {
  id: string
  orderCode: string
  ticketCode: string
  fbCode?: string
  movieId: string
  movieTitle: string
  ageRating: AgeRating
  cinemaName: string
  roomName: string
  formatLabel: string
  dateLabel: string
  dateShort: string
  time: string
  seats: string[]
  seatTierLabel: string
  comboSummary: string
  comboCount: number
  ticketSubtotal: number
  comboSubtotal: number
  discountAmount: number
  totalPaid: number
  paymentMethod: string
  status: "Sắp chiếu" | "Đã sử dụng" | "Đã hoàn vé"
  checkedInAt?: string
  holderName: string
  holderBirthYear: number
}

export interface CheckInLog {
  id: string
  ticketCode: string
  movieAndTime: string
  seats: string
  scannedAt: string
  result:
    | "Đang kiểm tra"
    | "Đã vào phòng"
    | "Từ chối · Chưa đủ 16 tuổi"
    | "Từ chối · Vé đã hoàn"
  allowed: boolean
}

export interface PricingRule {
  id: string
  code: string
  seatType: "Thường" | "VIP" | "Sweetbox"
  format: "2D" | "3D" | "IMAX" | "4DX"
  dayType: "Ngày thường" | "Cuối tuần" | "Ngày lễ"
  timeSlot: "Trước 17:00" | "Sau 17:00" | "Cả ngày"
  price: number
}

export interface StaffMember {
  id: string
  code: string
  name: string
  roleLabel: string
  shift: string
  status: "Hoạt động" | "Nghỉ phép"
  permissions: {
    posAndRefund: boolean
    memberLookup: boolean
    scheduleAndReconcile: boolean
  }
}

export interface ShiftReconciliationItem {
  id: string
  shiftCode: string
  shiftLabel: string
  staffName: string
  systemTotal: number
  actualTotal: number
  diff: number
  status: "Khớp số liệu" | "Cần kiểm tra" | "Chờ quản lý duyệt" | "Đã phê duyệt"
}

export type SystemModalKind =
  | "payment-success"
  | "payment-pending"
  | "payment-error"
  | "cancel-confirm"
  | "age-denied"
  | "schedule-conflict"
  | "unsaved-changes"
  | "delete-room"
  | "email-invalid"
