<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\KabupatenKota;

class KabupatenController extends Controller
{
    public function index()
    {
        return KabupatenKota::orderBy('id_kab', 'asc')->get();
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'jml_desa' => (int) preg_replace('/\D/', '', $request->jml_desa),
        ]);

        $request->validate([
            'nama_kabkota' => 'required|string|max:100',
            'jml_desa' => 'required|integer|min:0',
        ]);

        $data = KabupatenKota::create([
            'nama_kabkota' => $request->nama_kabkota,
            'jml_desa' => $request->jml_desa,
        ]);

        return response()->json([
            'message' => 'Data kabupaten/kota berhasil ditambahkan',
            'data' => $data,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->merge([
            'jml_desa' => (int) preg_replace('/\D/', '', $request->jml_desa),
        ]);

        $request->validate([
            'nama_kabkota' => 'required|string|max:100',
            'jml_desa' => 'required|integer|min:0',
        ]);

        $data = KabupatenKota::findOrFail($id);

        $data->update([
            'nama_kabkota' => $request->nama_kabkota,
            'jml_desa' => $request->jml_desa,
        ]);

        return response()->json([
            'message' => 'Data kabupaten/kota berhasil diperbarui',
            'data' => $data,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $data = KabupatenKota::findOrFail($id);
        $data->delete();

        return response()->json([
            'message' => 'Data kabupaten/kota berhasil dihapus',
        ]);
    }
}
