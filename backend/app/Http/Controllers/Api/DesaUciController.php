<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\DesaUci;
use App\Models\KabupatenKota;

class DesaUciController extends Controller
{
    public function index()
    {
        return DesaUci::with(['tahun', 'kabupaten'])
            ->orderBy('id_tahun', 'desc')
            ->orderBy('id_kab', 'asc')
            ->get();
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'jml_desa' => (int) preg_replace('/\D/', '', $request->jml_desa),
            'jml_desa_uci' => (int) preg_replace('/\D/', '', $request->jml_desa_uci),
        ]);

        $request->validate([
            'id_tahun' => 'required|exists:tahun,id_tahun',
            'id_kab' => 'required|exists:kabupaten_kota,id_kab',
            'jml_desa' => 'required|integer|min:0',
            'jml_desa_uci' => 'required|integer|min:0',
        ]);

        $kab = KabupatenKota::findOrFail($request->id_kab);

        // update jumlah desa di tabel kabupaten_kota
        $kab->update([
            'jml_desa' => $request->jml_desa,
        ]);

        $persentase = $request->jml_desa > 0
            ? ($request->jml_desa_uci / $request->jml_desa) * 100
            : 0;

        $data = DesaUci::create([
            'id_tahun' => $request->id_tahun,
            'id_kab' => $request->id_kab,
            'jml_desa_uci' => $request->jml_desa_uci,
            'persentase' => $persentase,
        ]);

        return response()->json([
            'message' => 'Data Desa UCI berhasil ditambahkan',
            'data' => $data,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->merge([
            'jml_desa' => (int) preg_replace('/\D/', '', $request->jml_desa),
            'jml_desa_uci' => (int) preg_replace('/\D/', '', $request->jml_desa_uci),
        ]);

        $request->validate([
            'id_tahun' => 'required|exists:tahun,id_tahun',
            'id_kab' => 'required|exists:kabupaten_kota,id_kab',
            'jml_desa' => 'required|integer|min:0',
            'jml_desa_uci' => 'required|integer|min:0',
        ]);

        $data = DesaUci::findOrFail($id);

        $kab = KabupatenKota::findOrFail($request->id_kab);

        // update jumlah desa di tabel kabupaten_kota
        $kab->update([
            'jml_desa' => $request->jml_desa,
        ]);

        $persentase = $request->jml_desa > 0
            ? ($request->jml_desa_uci / $request->jml_desa) * 100
            : 0;

        $data->update([
            'id_tahun' => $request->id_tahun,
            'id_kab' => $request->id_kab,
            'jml_desa_uci' => $request->jml_desa_uci,
            'persentase' => $persentase,
        ]);

        return response()->json([
            'message' => 'Data Desa UCI berhasil diperbarui',
            'data' => $data,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $data = DesaUci::findOrFail($id);
        $data->delete();

        return response()->json([
            'message' => 'Data Desa UCI berhasil dihapus',
        ]);
    }
}
