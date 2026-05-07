<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\PelayananKesehatan;

class PelayananKesehatanController extends Controller
{
    public function index()
    {
        return PelayananKesehatan::with(['tahun', 'kabupaten'])
            ->orderBy('id_tahun', 'desc')
            ->orderBy('id_kab', 'asc')
            ->get();
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'jml_balita' => (int) preg_replace('/\D/', '', $request->jml_balita),
            'jml_balita_sehat' => (int) preg_replace('/\D/', '', $request->jml_balita_sehat),
        ]);

        $request->validate([
            'id_tahun' => 'required|exists:tahun,id_tahun',
            'id_kab' => 'required|exists:kabupaten_kota,id_kab',
            'jml_balita' => 'required|integer|min:0',
            'jml_balita_sehat' => 'required|integer|min:0',
        ]);

        $persentase = $request->jml_balita > 0
            ? ($request->jml_balita_sehat / $request->jml_balita) * 100
            : 0;

        $data = PelayananKesehatan::create([
            'id_tahun' => $request->id_tahun,
            'id_kab' => $request->id_kab,
            'jml_balita' => $request->jml_balita,
            'jml_balita_sehat' => $request->jml_balita_sehat,
            'persentase' => $persentase,
        ]);

        return response()->json([
            'message' => 'Data pelayanan berhasil ditambahkan',
            'data' => $data,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->merge([
            'jml_balita' => (int) preg_replace('/\D/', '', $request->jml_balita),
            'jml_balita_sehat' => (int) preg_replace('/\D/', '', $request->jml_balita_sehat),
        ]);

        $request->validate([
            'id_tahun' => 'required|exists:tahun,id_tahun',
            'id_kab' => 'required|exists:kabupaten_kota,id_kab',
            'jml_balita' => 'required|integer|min:0',
            'jml_balita_sehat' => 'required|integer|min:0',
        ]);

        $data = PelayananKesehatan::findOrFail($id);

        $persentase = $request->jml_balita > 0
            ? ($request->jml_balita_sehat / $request->jml_balita) * 100
            : 0;

        $data->update([
            'id_tahun' => $request->id_tahun,
            'id_kab' => $request->id_kab,
            'jml_balita' => $request->jml_balita,
            'jml_balita_sehat' => $request->jml_balita_sehat,
            'persentase' => $persentase,
        ]);

        return response()->json([
            'message' => 'Data pelayanan berhasil diperbarui',
            'data' => $data,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        PelayananKesehatan::findOrFail($id)->delete();

        return response()->json([
            'message' => 'Data pelayanan berhasil dihapus',
        ]);
    }
}
