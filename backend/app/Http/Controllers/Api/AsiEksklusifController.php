<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\AsiEksklusif;

class AsiEksklusifController extends Controller
{
    public function index()
    {
        return AsiEksklusif::with(['tahun', 'kabupaten'])
            ->orderBy('id_tahun', 'desc')
            ->orderBy('id_kab', 'asc')
            ->get();
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'jml_bayi' => (int) preg_replace('/\D/', '', $request->jml_bayi),
            'jml_diberi_asi' => (int) preg_replace('/\D/', '', $request->jml_diberi_asi),
        ]);

        $request->validate([
            'id_tahun' => 'required|exists:tahun,id_tahun',
            'id_kab' => 'required|exists:kabupaten_kota,id_kab',
            'jml_bayi' => 'required|integer|min:0',
            'jml_diberi_asi' => 'required|integer|min:0',
        ]);

        $persentase = $request->jml_bayi > 0
            ? ($request->jml_diberi_asi / $request->jml_bayi) * 100
            : 0;

        $data = AsiEksklusif::create([
            'id_tahun' => $request->id_tahun,
            'id_kab' => $request->id_kab,
            'jml_bayi' => $request->jml_bayi,
            'jml_diberi_asi' => $request->jml_diberi_asi,
            'persentase' => $persentase,
        ]);

        return response()->json([
            'message' => 'Data ASI Eksklusif berhasil ditambahkan',
            'data' => $data,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->merge([
            'jml_bayi' => (int) preg_replace('/\D/', '', $request->jml_bayi),
            'jml_diberi_asi' => (int) preg_replace('/\D/', '', $request->jml_diberi_asi),
        ]);

        $request->validate([
            'id_tahun' => 'required|exists:tahun,id_tahun',
            'id_kab' => 'required|exists:kabupaten_kota,id_kab',
            'jml_bayi' => 'required|integer|min:0',
            'jml_diberi_asi' => 'required|integer|min:0',
        ]);

        $data = AsiEksklusif::findOrFail($id);

        $persentase = $request->jml_bayi > 0
            ? ($request->jml_diberi_asi / $request->jml_bayi) * 100
            : 0;

        $data->update([
            'id_tahun' => $request->id_tahun,
            'id_kab' => $request->id_kab,
            'jml_bayi' => $request->jml_bayi,
            'jml_diberi_asi' => $request->jml_diberi_asi,
            'persentase' => $persentase,
        ]);

        return response()->json([
            'message' => 'Data ASI Eksklusif berhasil diperbarui',
            'data' => $data,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $data = AsiEksklusif::findOrFail($id);
        $data->delete();

        return response()->json([
            'message' => 'Data ASI Eksklusif berhasil dihapus',
        ]);
    }
}
