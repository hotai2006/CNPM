import React, { createContext, useContext, useState } from "react"
import {
  INITIAL_CHECKIN_LOGS,
  INITIAL_COMBOS,
  INITIAL_MEMBERS,
  INITIAL_MOVIES,
  INITIAL_POINT_ACTIVITIES,
  INITIAL_PRICING_RULES,
  INITIAL_RECONCILIATIONS,
  INITIAL_ROOMS,
  INITIAL_SHOWTIMES,
  INITIAL_STAFF,
  INITIAL_TICKETS,
  INITIAL_VOUCHERS,
} from "@/data/mockData"
import type {
  CheckInLog,
  ComboItem,
  MemberProfile,
  Movie,
  PointActivity,
  PortalRole,
  PricingRule,
  Room,
  SeatStatus,
  SeatType,
  ShiftReconciliationItem,
  Showtime,
  StaffMember,
  SystemModalKind,
  TicketOrder,
  Voucher,
} from "@/types/cgv"

export interface BookingDraft {
  showtimeId: string
  selectedSeats: string[]
  comboQuantities: Record<string, number>
  voucherCode: string
  redeemPoints: boolean
  paymentMethod: "MoMo / ZaloPay" | "VNPAY-QR" | "ATM / Visa / Mastercard"
}

interface CgvStoreContextValue {
  role: PortalRole
  setRole: (role: PortalRole) => void
  selectedCinema: string
  setSelectedCinema: (cinema: string) => void
  currentMember: MemberProfile
  members: MemberProfile[]
  movies: Movie[]
  rooms: Room[]
  showtimes: Showtime[]
  combos: ComboItem[]
  vouchers: Voucher[]
  tickets: TicketOrder[]
  pointActivities: PointActivity[]
  checkInLogs: CheckInLog[]
  pricingRules: PricingRule[]
  staff: StaffMember[]
  reconciliations: ShiftReconciliationItem[]
  bookingDraft: BookingDraft
  setBookingDraft: React.Dispatch<React.SetStateAction<BookingDraft>>
  activeModal: SystemModalKind | null
  setActiveModal: (kind: SystemModalKind | null) => void

  // Actions
  completeCustomerBooking: () => TicketOrder
  completePosSale: (params: {
    showtimeId: string
    seats: string[]
    comboQuantities: Record<string, number>
    memberPhone?: string
    voucherCode?: string
    paymentMethod: string
  }) => TicketOrder
  refundTicket: (ticketCode: string) => boolean
  scanCheckInTicket: (code: string) => {
    ok: boolean
    reason: string
    ticket?: TicketOrder
    log: CheckInLog
  }
  toggleSaveVoucher: (voucherId: string) => void
  redeemPointsForVoucher: (pointsCost: number) => boolean
  upsertMovie: (movie: Movie) => void
  deleteMovie: (movieId: string) => void
  addShowtime: (showtime: Omit<Showtime, "id" | "code">) => { ok: boolean; conflict?: Showtime }
  updateRoom: (room: Room) => void
  deleteRoom: (roomId: string) => void
  updateRoomSeat: (roomId: string, seatCode: string, type: SeatType, status: SeatStatus) => void
  upsertPricingRule: (rule: PricingRule) => void
  upsertCombo: (combo: ComboItem) => void
  upsertVoucher: (voucher: Voucher) => void
  updateMember: (member: MemberProfile) => void
  upsertStaff: (member: StaffMember) => void
  approveReconciliation: (id: string) => void
  shiftCashSalesDelta: number
  shiftQrSalesDelta: number
  shiftTicketsDelta: number
  shiftFbDelta: number
  shiftRefundDelta: number
}

const CgvStoreContext = createContext<CgvStoreContextValue | null>(null)

export function CgvStoreProvider({ children }: { children: React.ReactNode }) {
  const [role, setRole] = useState<PortalRole>("customer")
  const [selectedCinema, setSelectedCinema] = useState("CGV Hùng Vương Plaza")
  const [members, setMembers] = useState<MemberProfile[]>(INITIAL_MEMBERS)
  const [movies, setMovies] = useState<Movie[]>(INITIAL_MOVIES)
  const [rooms, setRooms] = useState<Room[]>(INITIAL_ROOMS)
  const [showtimes, setShowtimes] = useState<Showtime[]>(INITIAL_SHOWTIMES)
  const [combos, setCombos] = useState<ComboItem[]>(INITIAL_COMBOS)
  const [vouchers, setVouchers] = useState<Voucher[]>(INITIAL_VOUCHERS)
  const [tickets, setTickets] = useState<TicketOrder[]>(INITIAL_TICKETS)
  const [pointActivities, setPointActivities] = useState<PointActivity[]>(INITIAL_POINT_ACTIVITIES)
  const [checkInLogs, setCheckInLogs] = useState<CheckInLog[]>(INITIAL_CHECKIN_LOGS)
  const [pricingRules, setPricingRules] = useState<PricingRule[]>(INITIAL_PRICING_RULES)
  const [staff, setStaff] = useState<StaffMember[]>(INITIAL_STAFF)
  const [reconciliations, setReconciliations] =
    useState<ShiftReconciliationItem[]>(INITIAL_RECONCILIATIONS)
  const [activeModal, setActiveModal] = useState<SystemModalKind | null>(null)

  const [shiftCashSalesDelta, setShiftCashSalesDelta] = useState(0)
  const [shiftQrSalesDelta, setShiftQrSalesDelta] = useState(0)
  const [shiftTicketsDelta, setShiftTicketsDelta] = useState(0)
  const [shiftFbDelta, setShiftFbDelta] = useState(0)
  const [shiftRefundDelta, setShiftRefundDelta] = useState(0)

  const [bookingDraft, setBookingDraft] = useState<BookingDraft>({
    showtimeId: "sc101",
    selectedSeats: ["D4", "D5"],
    comboQuantities: { cb01: 1, cb02: 0 },
    voucherCode: "CGV-GOLD-50K",
    redeemPoints: false,
    paymentMethod: "MoMo / ZaloPay",
  })

  const currentMember = members[0]

  const calculateDiscount = (
    subtotal: number,
    voucherCode: string,
    redeemPoints: boolean
  ): number => {
    let discount = 0
    const v = vouchers.find(
      (item) => item.code.toUpperCase() === voucherCode.trim().toUpperCase() && item.active
    )
    if (v && subtotal >= v.minOrder) {
      discount +=
        v.discountType === "fixed"
          ? v.discountValue
          : Math.round((subtotal * v.discountValue) / 100)
    }
    if (redeemPoints && currentMember.points >= 500) {
      discount += 50000
    }
    return Math.min(discount, subtotal)
  }

  const createTicketRecord = (params: {
    showtimeId: string
    seats: string[]
    comboQuantities: Record<string, number>
    voucherCode: string
    redeemPoints: boolean
    paymentMethod: string
    holderName: string
    holderBirthYear: number
    isPos?: boolean
  }): TicketOrder => {
    const showtime = showtimes.find((s) => s.id === params.showtimeId) ?? showtimes[0]
    const movie = movies.find((m) => m.id === showtime.movieId) ?? movies[0]
    const ticketSubtotal = params.seats.length * showtime.basePrice
    const comboSubtotal = Object.entries(params.comboQuantities).reduce((sum, [id, qty]) => {
      const c = combos.find((item) => item.id === id)
      return sum + (c ? c.price * qty : 0)
    }, 0)
    const comboNames = Object.entries(params.comboQuantities)
      .filter(([, qty]) => qty > 0)
      .map(([id, qty]) => {
        const c = combos.find((item) => item.id === id)
        return c ? `${qty} × ${c.name}` : ""
      })
      .filter(Boolean)

    const discountAmount = calculateDiscount(
      ticketSubtotal,
      params.voucherCode,
      params.redeemPoints
    )
    const totalPaid = Math.max(0, ticketSubtotal + comboSubtotal - discountAmount)
    const numSuffix = String(Math.floor(10000 + Math.random() * 89999))
    const newTicket: TicketOrder = {
      id: `t-${Date.now()}`,
      orderCode: `DH20261130-${String(tickets.length + 10).padStart(2, "0")}`,
      ticketCode: `VE-${numSuffix}`,
      fbCode: comboSubtotal > 0 ? `#FB${numSuffix.slice(0, 3)}` : undefined,
      movieId: movie.id,
      movieTitle: movie.title,
      ageRating: movie.ageRating,
      cinemaName: showtime.cinemaName,
      roomName: showtime.roomName,
      formatLabel: showtime.format === "IMAX" ? "IMAX 2D" : showtime.format,
      dateLabel: "30 THÁNG 11",
      dateShort: showtime.date,
      time: showtime.startTime,
      seats: params.seats,
      seatTierLabel: params.seats.some((s) => s.startsWith("C") || s.startsWith("D"))
        ? "GHẾ VIP"
        : params.seats.some((s) => s.startsWith("E"))
        ? "SWEETBOX"
        : "GHẾ THƯỜNG",
      comboSummary: comboNames.length ? comboNames.join(", ") : "Không kèm combo",
      comboCount: Object.values(params.comboQuantities).reduce((a, b) => a + b, 0),
      ticketSubtotal,
      comboSubtotal,
      discountAmount,
      totalPaid,
      paymentMethod: params.paymentMethod,
      status: "Sắp chiếu",
      holderName: params.holderName,
      holderBirthYear: params.holderBirthYear,
    }

    setTickets((prev) => [newTicket, ...prev])
    setShowtimes((prev) =>
      prev.map((s) =>
        s.id === showtime.id
          ? {
              ...s,
              occupiedSeats: Array.from(new Set([...s.occupiedSeats, ...params.seats])),
              availableSeats: Math.max(0, s.availableSeats - params.seats.length),
            }
          : s
      )
    )

    const earnedPoints = Math.round(totalPaid / 10000)
    const netPointDelta = earnedPoints - (params.redeemPoints ? 500 : 0)
    setMembers((prev) =>
      prev.map((m, idx) =>
        idx === 0
          ? {
              ...m,
              points: Math.max(0, m.points + netPointDelta),
              yearlySpend: m.yearlySpend + totalPaid,
            }
          : m
      )
    )
    setPointActivities((prev) => [
      {
        id: `pa-${Date.now()}`,
        date: "30/11",
        title: params.isPos ? "Tích điểm mua vé tại quầy" : "Tích điểm đặt vé",
        delta: earnedPoints,
      },
      ...prev,
    ])

    return newTicket
  }

  const completeCustomerBooking = () => {
    const ticket = createTicketRecord({
      showtimeId: bookingDraft.showtimeId,
      seats: bookingDraft.selectedSeats,
      comboQuantities: bookingDraft.comboQuantities,
      voucherCode: bookingDraft.voucherCode,
      redeemPoints: bookingDraft.redeemPoints,
      paymentMethod: bookingDraft.paymentMethod,
      holderName: currentMember.name,
      holderBirthYear: 2004,
      isPos: false,
    })
    setShiftQrSalesDelta((prev) => prev + ticket.totalPaid)
    return ticket
  }

  const completePosSale: CgvStoreContextValue["completePosSale"] = (params) => {
    const matchedMember = members.find((m) => m.phone === params.memberPhone)
    const ticket = createTicketRecord({
      showtimeId: params.showtimeId,
      seats: params.seats,
      comboQuantities: params.comboQuantities,
      voucherCode: params.voucherCode ?? "",
      redeemPoints: false,
      paymentMethod: params.paymentMethod,
      holderName: matchedMember?.name ?? "Khách vãng lai",
      holderBirthYear: 2000,
      isPos: true,
    })
    if (params.paymentMethod.includes("Tiền mặt")) {
      setShiftCashSalesDelta((prev) => prev + ticket.totalPaid)
    } else {
      setShiftQrSalesDelta((prev) => prev + ticket.totalPaid)
    }
    setShiftTicketsDelta((prev) => prev + params.seats.length)
    if (ticket.comboSubtotal > 0) {
      setShiftFbDelta((prev) => prev + 1)
    }
    return ticket
  }

  const refundTicket = (ticketCode: string): boolean => {
    const target = tickets.find(
      (t) =>
        t.ticketCode.toUpperCase() === ticketCode.trim().toUpperCase() ||
        t.orderCode.toUpperCase() === ticketCode.trim().toUpperCase()
    )
    if (!target || target.status === "Đã hoàn vé") return false

    setTickets((prev) =>
      prev.map((t) => (t.id === target.id ? { ...t, status: "Đã hoàn vé" } : t))
    )
    setShowtimes((prev) =>
      prev.map((s) =>
        s.movieId === target.movieId && s.startTime === target.time
          ? {
              ...s,
              occupiedSeats: s.occupiedSeats.filter((seat) => !target.seats.includes(seat)),
              availableSeats: s.availableSeats + target.seats.length,
            }
          : s
      )
    )
    setShiftRefundDelta((prev) => prev + target.ticketSubtotal)
    return true
  }

  const scanCheckInTicket: CgvStoreContextValue["scanCheckInTicket"] = (code) => {
    const clean = code.trim().toUpperCase()
    if (clean === "VE-88410") {
      const log: CheckInLog = {
        id: `ci-${Date.now()}`,
        ticketCode: "VE-88410",
        movieAndTime: "Lật Mặt 8 / 19:45",
        seats: "C3",
        scannedAt: "19:35",
        result: "Từ chối · Chưa đủ 16 tuổi",
        allowed: false,
      }
      setCheckInLogs((prev) => [log, ...prev])
      return {
        ok: false,
        reason: "Khách chưa đủ 16 tuổi theo quy định nhãn C16.",
        log,
      }
    }

    const found =
      tickets.find((t) => t.ticketCode.toUpperCase() === clean) ?? tickets[0]

    if (found.status === "Đã hoàn vé") {
      const log: CheckInLog = {
        id: `ci-${Date.now()}`,
        ticketCode: found.ticketCode,
        movieAndTime: `${found.movieTitle} / ${found.time}`,
        seats: found.seats.join(", "),
        scannedAt: "19:36",
        result: "Từ chối · Vé đã hoàn",
        allowed: false,
      }
      setCheckInLogs((prev) => [log, ...prev])
      return { ok: false, reason: "Vé đã được hoàn và vô hiệu hóa.", ticket: found, log }
    }

    const nowTime = new Date().toTimeString().slice(0, 5)
    setTickets((prev) =>
      prev.map((t) =>
        t.id === found.id ? { ...t, status: "Đã sử dụng", checkedInAt: nowTime } : t
      )
    )
    const log: CheckInLog = {
      id: `ci-${Date.now()}`,
      ticketCode: found.ticketCode,
      movieAndTime: `${found.movieTitle} / ${found.time}`,
      seats: found.seats.join(", "),
      scannedAt: nowTime,
      result: "Đã vào phòng",
      allowed: true,
    }
    setCheckInLogs((prev) => [log, ...prev])
    return { ok: true, reason: "Đúng suất chiếu · Đủ tuổi quy định", ticket: found, log }
  }

  const toggleSaveVoucher = (voucherId: string) => {
    setVouchers((prev) =>
      prev.map((v) => (v.id === voucherId ? { ...v, saved: !v.saved } : v))
    )
  }

  const redeemPointsForVoucher = (pointsCost: number): boolean => {
    if (currentMember.points < pointsCost) return false
    setMembers((prev) =>
      prev.map((m, i) => (i === 0 ? { ...m, points: m.points - pointsCost } : m))
    )
    setPointActivities((prev) => [
      {
        id: `pa-${Date.now()}`,
        date: "30/11",
        title: "Đổi voucher 50K",
        delta: -pointsCost,
      },
      ...prev,
    ])
    const code = `CGV-50K-${Math.floor(100 + Math.random() * 899)}`
    setVouchers((prev) => [
      {
        id: `v-${Date.now()}`,
        code,
        title: "VOUCHER ĐỔI ĐIỂM 50K",
        badge: "ĐỔI ĐIỂM",
        discountDisplay: "50.000 đ",
        discountType: "fixed",
        discountValue: 50000,
        minOrder: 150000,
        expiryDate: "31/12/2026",
        remainingUses: 1,
        rules: ["Áp dụng cho mọi suất chiếu 2D, 3D, IMAX, 4DX."],
        active: true,
        saved: true,
      },
      ...prev,
    ])
    return true
  }

  const upsertMovie = (movie: Movie) => {
    setMovies((prev) => {
      const exists = prev.some((m) => m.id === movie.id)
      return exists ? prev.map((m) => (m.id === movie.id ? movie : m)) : [...prev, movie]
    })
  }

  const deleteMovie = (movieId: string) => {
    setMovies((prev) => prev.filter((m) => m.id !== movieId))
  }

  const addShowtime: CgvStoreContextValue["addShowtime"] = (input) => {
    const conflict = showtimes.find(
      (s) =>
        s.roomId === input.roomId &&
        s.date === input.date &&
        Math.abs(
          parseInt(s.startTime.replace(":", ""), 10) -
            parseInt(input.startTime.replace(":", ""), 10)
        ) < 200
    )
    if (conflict) {
      return { ok: false, conflict }
    }
    const created: Showtime = {
      ...input,
      id: `sc-${Date.now()}`,
      code: `SC-${showtimes.length + 101}`,
    }
    setShowtimes((prev) => [...prev, created])
    return { ok: true }
  }

  const updateRoom = (room: Room) => {
    setRooms((prev) => prev.map((r) => (r.id === room.id ? room : r)))
  }

  const deleteRoom = (roomId: string) => {
    setRooms((prev) => prev.filter((r) => r.id !== roomId))
  }

  const updateRoomSeat = (
    roomId: string,
    seatCode: string,
    type: SeatType,
    status: SeatStatus
  ) => {
    setRooms((prev) =>
      prev.map((r) =>
        r.id === roomId
          ? {
              ...r,
              seatMap: {
                ...r.seatMap,
                [seatCode]: { type, status },
              },
            }
          : r
      )
    )
  }

  const upsertPricingRule = (rule: PricingRule) => {
    setPricingRules((prev) => {
      const exists = prev.some((r) => r.id === rule.id)
      return exists ? prev.map((r) => (r.id === rule.id ? rule : r)) : [...prev, rule]
    })
  }

  const upsertCombo = (combo: ComboItem) => {
    setCombos((prev) => {
      const exists = prev.some((c) => c.id === combo.id)
      return exists ? prev.map((c) => (c.id === combo.id ? combo : c)) : [...prev, combo]
    })
  }

  const upsertVoucher = (voucher: Voucher) => {
    setVouchers((prev) => {
      const exists = prev.some((v) => v.id === voucher.id)
      return exists ? prev.map((v) => (v.id === voucher.id ? voucher : v)) : [...prev, voucher]
    })
  }

  const updateMember = (member: MemberProfile) => {
    setMembers((prev) => prev.map((m) => (m.id === member.id ? member : m)))
  }

  const upsertStaff = (member: StaffMember) => {
    setStaff((prev) => {
      const exists = prev.some((s) => s.id === member.id)
      return exists ? prev.map((s) => (s.id === member.id ? member : s)) : [...prev, member]
    })
  }

  const approveReconciliation = (id: string) => {
    setReconciliations((prev) =>
      prev.map((r) => (r.id === id ? { ...r, status: "Đã phê duyệt" } : r))
    )
  }

  return (
    <CgvStoreContext.Provider
      value={{
        role,
        setRole,
        selectedCinema,
        setSelectedCinema,
        currentMember,
        members,
        movies,
        rooms,
        showtimes,
        combos,
        vouchers,
        tickets,
        pointActivities,
        checkInLogs,
        pricingRules,
        staff,
        reconciliations,
        bookingDraft,
        setBookingDraft,
        activeModal,
        setActiveModal,
        completeCustomerBooking,
        completePosSale,
        refundTicket,
        scanCheckInTicket,
        toggleSaveVoucher,
        redeemPointsForVoucher,
        upsertMovie,
        deleteMovie,
        addShowtime,
        updateRoom,
        deleteRoom,
        updateRoomSeat,
        upsertPricingRule,
        upsertCombo,
        upsertVoucher,
        updateMember,
        upsertStaff,
        approveReconciliation,
        shiftCashSalesDelta,
        shiftQrSalesDelta,
        shiftTicketsDelta,
        shiftFbDelta,
        shiftRefundDelta,
      }}
    >
      {children}
    </CgvStoreContext.Provider>
  )
}

export function useCgvStore() {
  const ctx = useContext(CgvStoreContext)
  if (!ctx) throw new Error("useCgvStore must be used inside CgvStoreProvider")
  return ctx
}
