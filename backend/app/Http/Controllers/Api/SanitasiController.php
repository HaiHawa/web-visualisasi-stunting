<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Sanitasi;

class SanitasiController extends Controller
{
    public function index()
    {
        return Sanitasi::with(['tahun', 'kabupaten'])
            ->orderBy('id_tahun', 'desc')
            ->orderBy('id_kab', 'asc')
            ->get();
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'jml_kk' => (int) preg_replace('/\D/', '', $request->jml_kk),
            'jml_akses_jamban' => (int) preg_replace('/\D/', '', $request->jml_akses_jamban),
        ]);

        $request->validate([
            'id_tahun' => 'required|exists:tahun,id_tahun',
            'id_kab' => 'required|exists:kabupaten_kota,id_kab',
            'jml_kk' => 'required|integer|min:0',
            'jml_akses_jamban' => 'required|integer|min:0',
        ]);

        $persentase = $request->jml_kk > 0
            ? ($request->jml_akses_jamban / $request->jml_kk) * 100
            : 0;

        $data = Sanitasi::create([
            'id_tahun' => $request->id_tahun,
            'id_kab' => $request->id_kab,
            'jml_kk' => $request->jml_kk,
            'jml_akses_jamban' => $request->jml_akses_jamban,
            'persentase' => $persentase,
        ]);

        return response()->json([
            'message' => 'Data sanitasi berhasil ditambahkan',
            'data' => $data,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->merge([
            'jml_kk' => (int) preg_replace('/\D/', '', $request->jml_kk),
            'jml_akses_jamban' => (int) preg_replace('/\D/', '', $request->jml_akses_jamban),
        ]);

        $request->validate([
            'id_tahun' => 'required|exists:tahun,id_tahun',
            'id_kab' => 'required|exists:kabupaten_kota,id_kab',
            'jml_kk' => 'required|integer|min:0',
            'jml_akses_jamban' => 'required|integer|min:0',
        ]);

        $data = Sanitasi::findOrFail($id);

        $persentase = $request->jml_kk > 0
            ? ($request->jml_akses_jamban / $request->jml_kk) * 100
            : 0;

        $data->update([
            'id_tahun' => $request->id_tahun,
            'id_kab' => $request->id_kab,
            'jml_kk' => $request->jml_kk,
            'jml_akses_jamban' => $request->jml_akses_jamban,
            'persentase' => $persentase,
        ]);

        return response()->json([
            'message' => 'Data sanitasi berhasil diperbarui',
            'data' => $data,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $data = Sanitasi::findOrFail($id);
        $data->delete();

        return response()->json([
            'message' => 'Data sanitasi berhasil dihapus',
        ]);
    }
}