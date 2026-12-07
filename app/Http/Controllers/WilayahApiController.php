<?php

namespace App\Http\Controllers;

use App\Models\Desa;
use App\Models\Jurusan;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WilayahApiController extends Controller
{
    public function kecamatans(Request $request): JsonResponse
    {
        $kabupatenId = $request->integer('kabupaten_id');

        $rows = Kecamatan::query()
            ->when($kabupatenId > 0, fn ($q) => $q->where('id_kabupaten', $kabupatenId))
            ->orderBy('nama')
            ->get(['id', 'nama']);

        return response()->json(['data' => $rows]);
    }

    public function desas(Request $request): JsonResponse
    {
        $kecamatanId = $request->integer('kecamatan_id');

        $rows = Desa::query()
            ->where('id_kecamatan', $kecamatanId)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        return response()->json(['data' => $rows]);
    }

    public function kelurahans(Request $request): JsonResponse
    {
        $kecamatanId = $request->integer('kecamatan_id');

        $rows = Kelurahan::query()
            ->where('id_kecamatan', $kecamatanId)
            ->orderBy('nama')
            ->get(['id', 'nama']);

        return response()->json(['data' => $rows]);
    }

    public function jurusans(Request $request): JsonResponse
    {
        $pendidikan = $request->input('pendidikan');
        $pendList = is_array($pendidikan)
            ? array_values(array_filter(array_map(static fn (mixed $v): string => trim((string) $v), $pendidikan)))
            : (trim((string) $pendidikan) !== '' ? [trim((string) $pendidikan)] : []);

        $rows = Jurusan::query()
            ->when($pendList !== [], fn ($q) => $q->whereIn('pendidikan', $pendList), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderBy('pendidikan')
            ->orderBy('nama')
            ->get(['id', 'pendidikan', 'nama']);

        return response()->json(['data' => $rows]);
    }
}
