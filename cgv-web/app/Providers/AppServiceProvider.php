<?php

namespace App\Providers;

use App\Models\KhachHang;
use App\Models\RapChieu;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function ($view) {
            if (! Schema::hasTable('khach_hang')) {
                return;
            }

            $customerId = session('auth_customer_id', 'KH01');
            $currentMember = KhachHang::with('theHoiVien')->find($customerId)
                ?? KhachHang::with('theHoiVien')->first();

            $view->with([
                'currentMember' => $currentMember,
                'selectedCinema' => session('selected_cinema', 'CGV Hùng Vương Plaza'),
                'selectedCity' => session('selected_city', 'TP. Hồ Chí Minh'),
                'portalRole' => session('auth_role', 'customer'),
                'cinemasList' => RapChieu::orderBy('ma_rap')->get(),
            ]);
        });
    }
}
