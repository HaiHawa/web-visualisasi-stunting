<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Tahun;

class TahunController extends Controller
{
    public function index()
    {
        return Tahun::orderBy('tahun', 'desc')->get();
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'tahun' => 'required|integer|digits:4|unique:tahun,tahun',
        ]);

        $data = Tahun::create([
            'tahun' => $request->tahun,
        ]);

        return response()->json([
            'message' => 'Data tahun berhasil ditambahkan',
            'data' => $data,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = Tahun::findOrFail($id);

        $request->validate([
            'tahun' => 'required|integer|digits:4|unique:tahun,tahun,' . $id . ',id_tahun',
        ]);

        $data->update([
            'tahun' => $request->tahun,
        ]);

        return response()->json([
            'message' => 'Data tahun berhasil diperbarui',
            'data' => $data,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $data = Tahun::findOrFail($id);
        $data->delete();

        return response()->json([
            'message' => 'Data tahun berhasil dihapus',
        ]);
    }
}
