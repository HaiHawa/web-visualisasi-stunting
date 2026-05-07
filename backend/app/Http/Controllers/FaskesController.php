<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;

class FaskesController extends Controller
{
    public function index()
    {
        $path = storage_path('app/public/data/faskes-lengkap.json');

        if (!File::exists($path)) {
            return response()->json([
                'message' => 'File data faskes tidak ditemukan',
                'path' => $path
            ], 404);
        }

        $data = json_decode(File::get($path), true);

        return response()->json($data);
    }
}
