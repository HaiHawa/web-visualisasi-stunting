<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\InformasiStunting;

class InformasiStuntingController extends Controller
{
    public function index()
    {
        return InformasiStunting::orderBy('id_info', 'asc')->get();
    }

    public function store(Request $request)
    {
        return InformasiStunting::create([
            'nama_info'  => $request->nama_info ?: null,
            'isi_info'   => $request->isi_info ?: null,
            'kategori'   => $request->kategori ?: null,
            'link_video' => $request->link_video ?: null,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $info = InformasiStunting::findOrFail($id);

        $info->update([
            'nama_info'  => $request->nama_info ?: null,
            'isi_info'   => $request->isi_info ?: null,
            'kategori'   => $request->kategori ?: null,
            'link_video' => $request->link_video ?: null,
        ]);

        return $info;
    }

    public function destroy(int $id)
    {
        InformasiStunting::findOrFail($id)->delete();

        return response()->json([
            'message' => 'Data berhasil dihapus'
        ]);
    }
}