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

            $currentMember = null;
            if (session('auth_type') === 'customer' && session('auth_customer_id')) {
                $currentMember = KhachHang::with('theHoiVien')->find(session('auth_customer_id'));
            }

            $perms = session('auth_permissions', []);
            $view->with([
                'currentMember' => $currentMember,
                'selectedCinema' => session('selected_cinema', 'CGV Hùng Vương Plaza'),
                'selectedCity' => session('selected_city', 'TP. Hồ Chí Minh'),
                'portalRole' => session('auth_role'),
                'authPermissions' => is_array($perms) ? $perms : [],
                'cinemasList' => RapChieu::orderBy('ma_rap')->get(),
            ]);
        });
    }
}
