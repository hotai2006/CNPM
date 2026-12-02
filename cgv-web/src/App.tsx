import { BrowserRouter, Navigate, Route, Routes } from "react-router-dom"
import { TooltipProvider } from "@/components/ui/tooltip"
import { Toaster } from "@/components/ui/sonner"
import { CgvStoreProvider } from "@/context/CgvStoreContext"
import { SystemModalsDialog } from "@/components/shared/SystemModalsDialog"
import {
  ForgotPasswordPage,
  LoginPage,
  RegisterPage,
} from "@/pages/auth/AuthPages"
import { ExplorePage } from "@/pages/customer/ExplorePage"
import { MovieDetailPage } from "@/pages/customer/MovieDetailPage"
import { SeatSelectionPage } from "@/pages/customer/SeatSelectionPage"
import { PaymentPage } from "@/pages/customer/PaymentPage"
import { MyTicketsPage } from "@/pages/customer/MyTicketsPage"
import { PromotionsPage } from "@/pages/customer/PromotionsPage"
import { OpsOverviewPage } from "@/pages/ops/OpsOverviewPage"
import { BoxOfficePosPage } from "@/pages/ops/BoxOfficePosPage"
import { ConcessionsPage } from "@/pages/ops/ConcessionsPage"
import { RefundPage } from "@/pages/ops/RefundPage"
import { ShiftHandoverPage } from "@/pages/ops/ShiftHandoverPage"
import { QrCheckInPage } from "@/pages/ops/QrCheckInPage"
import { AdminMoviesPage } from "@/pages/admin/AdminMoviesPage"
import { AdminRoomsPage } from "@/pages/admin/AdminRoomsPage"
import { AdminPricingPage } from "@/pages/admin/AdminPricingPage"
import { AdminPeoplePage } from "@/pages/admin/AdminPeoplePage"
import { AdminReportsPage } from "@/pages/admin/AdminReportsPage"
import { AdminNotificationsPage } from "@/pages/admin/AdminNotificationsPage"

export function App() {
  return (
    <TooltipProvider>
      <CgvStoreProvider>
        <BrowserRouter>
          <Routes>
            {/* 01 KHÁCH HÀNG */}
            <Route path="/auth/login" element={<LoginPage />} />
            <Route path="/auth/register" element={<RegisterPage />} />
            <Route path="/auth/forgot-password" element={<ForgotPasswordPage />} />
            <Route path="/" element={<ExplorePage />} />
            <Route path="/movie/:id" element={<MovieDetailPage />} />
            <Route path="/booking/:showtimeId/seats" element={<SeatSelectionPage />} />
            <Route path="/booking/:showtimeId/payment" element={<PaymentPage />} />
            <Route path="/tickets" element={<MyTicketsPage />} />
            <Route path="/promotions" element={<PromotionsPage />} />

            {/* 02 VẬN HÀNH */}
            <Route path="/ops" element={<OpsOverviewPage />} />
            <Route path="/ops/pos" element={<BoxOfficePosPage />} />
            <Route path="/ops/concessions" element={<ConcessionsPage />} />
            <Route path="/ops/refund" element={<RefundPage />} />
            <Route path="/ops/shift" element={<ShiftHandoverPage />} />
            <Route path="/ops/checkin" element={<QrCheckInPage />} />

            {/* 03 QUẢN TRỊ */}
            <Route path="/admin/movies" element={<AdminMoviesPage />} />
            <Route path="/admin/rooms" element={<AdminRoomsPage />} />
            <Route path="/admin/pricing" element={<AdminPricingPage />} />
            <Route path="/admin/people" element={<AdminPeoplePage />} />
            <Route path="/admin/reports" element={<AdminReportsPage />} />
            <Route path="/admin/notifications" element={<AdminNotificationsPage />} />

            <Route path="*" element={<Navigate to="/" replace />} />
          </Routes>

          <SystemModalsDialog />
          <Toaster position="top-right" richColors />
        </BrowserRouter>
      </CgvStoreProvider>
    </TooltipProvider>
  )
}

export default App
