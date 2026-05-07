<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Stunting;

class StuntingController extends Controller
{
    public function index(Request $request)
    {
        $query = Stunting::with(['tahun', 'kabupaten'])
            ->orderBy('id_tahun', 'desc')
            ->orderBy('id_kab', 'asc');

        if ($request->has('tahun') && $request->tahun !== '') {
            $query->where('id_tahun', $request->tahun);
        }

        return $query->get();
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'jml_balita_diukur' => (int) preg_replace('/\D/', '', $request->jml_balita_diukur),
            'jml_balita_stunting' => (int) preg_replace('/\D/', '', $request->jml_balita_stunting),
        ]);

        $request->validate([
            'id_tahun' => 'required|exists:tahun,id_tahun',
            'id_kab' => 'required|exists:kabupaten_kota,id_kab',
            'jml_balita_diukur' => 'required|integer|min:0',
            'jml_balita_stunting' => 'required|integer|min:0',
        ]);

        $persentase = $request->jml_balita_diukur > 0
            ? ($request->jml_balita_stunting / $request->jml_balita_diukur) * 100
            : 0;

        $data = Stunting::create([
            'id_tahun' => $request->id_tahun,
            'id_kab' => $request->id_kab,
            'jml_balita_diukur' => $request->jml_balita_diukur,
            'jml_balita_stunting' => $request->jml_balita_stunting,
            'persentase' => $persentase,
        ]);

        return response()->json([
            'message' => 'Data stunting berhasil ditambahkan',
            'data' => $data,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $request->merge([
            'jml_balita_diukur' => (int) preg_replace('/\D/', '', $request->jml_balita_diukur),
            'jml_balita_stunting' => (int) preg_replace('/\D/', '', $request->jml_balita_stunting),
        ]);

        $request->validate([
            'id_tahun' => 'required|exists:tahun,id_tahun',
            'id_kab' => 'required|exists:kabupaten_kota,id_kab',
            'jml_balita_diukur' => 'required|integer|min:0',
            'jml_balita_stunting' => 'required|integer|min:0',
        ]);

        $data = Stunting::findOrFail($id);

        $persentase = $request->jml_balita_diukur > 0
            ? ($request->jml_balita_stunting / $request->jml_balita_diukur) * 100
            : 0;

        $data->update([
            'id_tahun' => $request->id_tahun,
            'id_kab' => $request->id_kab,
            'jml_balita_diukur' => $request->jml_balita_diukur,
            'jml_balita_stunting' => $request->jml_balita_stunting,
            'persentase' => $persentase,
        ]);

        return response()->json([
            'message' => 'Data stunting berhasil diperbarui',
            'data' => $data,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $data = Stunting::findOrFail($id);
        $data->delete();

        return response()->json([
            'message' => 'Data stunting berhasil dihapus',
        ]);
    }
}
