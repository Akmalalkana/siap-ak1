<?php

namespace App\Http\Controllers;

use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Pekerja;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalPekerja = Pekerja::query()->count();
        $totalLaki = Pekerja::query()->where('jk', 'Laki-laki')->count();
        $totalPerempuan = Pekerja::query()->where('jk', 'Perempuan')->count();
        $totalKecamatan = Kecamatan::query()->count();
        $totalDesaKelurahan = Desa::query()->count() + Kelurahan::query()->count();

        $recentPekerjas = Pekerja::query()
            ->with(['kecamatan', 'kabupaten'])
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('dashboard', compact(
            'totalPekerja',
            'totalLaki',
            'totalPerempuan',
            'totalKecamatan',
            'totalDesaKelurahan',
            'recentPekerjas',
        ));
    }
}
