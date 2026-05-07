<?php

use App\Http\Controllers\FaskesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\KMeansController;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Api\TahunController;
use App\Http\Controllers\Api\KabupatenController;
use App\Http\Controllers\Api\StuntingController;
use App\Http\Controllers\Api\DesaUciController;
use App\Http\Controllers\Api\PelayananKesehatanController;
use App\Http\Controllers\Api\AsiEksklusifController;
use App\Http\Controllers\Api\SanitasiController;
use App\Http\Controllers\Api\InformasiStuntingController;
use App\Http\Controllers\Api\AuthController;


Route::get('/test', function () {
    return response()->json([
        'status' => 'API jalan'
    ]);
});

Route::get('/geojson-jatim', function () {
    $path = storage_path('app/public/data/jatim_kabkota.geojson');

    if (!file_exists($path)) {
        return response()->json([
            'error' => 'File GeoJSON tidak ditemukan',
            'path' => $path
        ], 404);
    }

    $data = file_get_contents($path);

    return response($data, 200)
        ->header('Content-Type', 'application/json');
});


Route::get('/grafik/perbandingan', function () {
    return DB::select("
        SELECT 
            t.tahun,
            h.tingkat_risiko,
            COUNT(*) as jumlah
        FROM hasil h
        JOIN tahun t ON h.id_tahun = t.id_tahun
        GROUP BY t.tahun, h.tingkat_risiko
        ORDER BY t.tahun
    ");
});

Route::get('/grafik/stunting', function () {
    return DB::select("
        SELECT 
            k.nama_kabkota,
            t.tahun,
            st.persentase
        FROM stunting st
        JOIN kabupaten_kota k ON k.id_kab = st.id_kab
        JOIN tahun t ON t.id_tahun = st.id_tahun
        ORDER BY k.nama_kabkota, t.tahun
    ");
});

Route::get('/grafik/pelayanan', function () {
    return DB::select("
        SELECT 
            k.nama_kabkota,
            t.tahun,
            p.persentase
        FROM pelayanan_kesehatan p
        JOIN kabupaten_kota k ON k.id_kab = p.id_kab
        JOIN tahun t ON t.id_tahun = p.id_tahun
        ORDER BY k.nama_kabkota, t.tahun
    ");
});

Route::get('/grafik/sanitasi', function () {
    return DB::select("
        SELECT 
            k.nama_kabkota,
            t.tahun,
            s.persentase
        FROM sanitasi s
        JOIN kabupaten_kota k ON k.id_kab = s.id_kab
        JOIN tahun t ON t.id_tahun = s.id_tahun
        ORDER BY k.nama_kabkota, t.tahun
    ");
});

Route::get('/grafik/uci', function () {
    return DB::select("
        SELECT 
            k.nama_kabkota,
            t.tahun,
            d.persentase
        FROM desa_uci d
        JOIN kabupaten_kota k ON k.id_kab = d.id_kab
        JOIN tahun t ON t.id_tahun = d.id_tahun
        ORDER BY k.nama_kabkota, t.tahun
    ");
});

Route::get('/grafik/asi', function () {
    return DB::select("
        SELECT 
            k.nama_kabkota,
            t.tahun,
            a.persentase
        FROM asi_eksklusif a
        JOIN kabupaten_kota k ON k.id_kab = a.id_kab
        JOIN tahun t ON t.id_tahun = a.id_tahun
        ORDER BY k.nama_kabkota, t.tahun
    ");
});


Route::get('/faskes', [FaskesController::class, 'index']);

Route::get('/kmeans/test-k', [KMeansController::class, 'testK']);

Route::get('/kmeans/hasil/{tahun}', [KMeansController::class, 'getHasilByTahun'])
    ->whereNumber('tahun');

Route::get('/hasil/konsisten-tinggi', [KMeansController::class, 'getKonsistenTinggi']);

Route::get('/hasil/{tahun}', [KMeansController::class, 'getHasilByTahun'])
    ->whereNumber('tahun');


Route::get('/generate-faskes-detail', function (Request $request) {

    set_time_limit(0);

    $apiKey = 'AIzaSyCa0Hg-P0S_T3aNJrEOi-xYhm-upUtQtRM';

    $page = $request->query('page', 1);
    $limit = 20;

    $path = storage_path('app/public/data/faskes-osm.json');
    $data = json_decode(file_get_contents($path), true);

    $offset = ($page - 1) * $limit;
    $chunk = array_slice($data, $offset, $limit);

    $result = [];

    foreach ($chunk as $item) {

        $nama = $item['nama_rs'] ?? null;

        if (!$nama) continue;

        $namaLower = strtolower($nama);

        if (str_contains($namaLower, 'puskesmas')) {
            $item['jenis'] = 'puskesmas';
        } elseif (
            str_contains($namaLower, 'rs ') ||
            str_starts_with($namaLower, 'rs') ||
            str_contains($namaLower, 'rumah sakit')
        ) {
            $item['jenis'] = 'rumah_sakit';
        } else {
            $item['jenis'] = 'klinik';
        }

        try {
            $search = Http::withHeaders([
                'X-Goog-Api-Key' => $apiKey,
                'X-Goog-FieldMask' => 'places.id'
            ])->post('https://places.googleapis.com/v1/places:searchText', [
                'textQuery' => $nama . ' Jawa Timur'
            ]);

            $searchData = $search->json();

            if (empty($searchData['places'])) {
                $item['telepon'] = null;
                $result[] = $item;
                continue;
            }

            $placeId = $searchData['places'][0]['id'];

            $detail = Http::withHeaders([
                'X-Goog-Api-Key' => $apiKey,
                'X-Goog-FieldMask' => 'internationalPhoneNumber,formattedAddress'
            ])->get("https://places.googleapis.com/v1/places/$placeId");

            $detailData = $detail->json();

            $item['telepon'] = $detailData['internationalPhoneNumber'] ?? null;
            $item['alamat'] = $detailData['formattedAddress'] ?? null;
        } catch (\Exception $e) {
            $item['telepon'] = null;
            $item['alamat'] = null;
        }

        $result[] = $item;

        usleep(300000);
    }

    // simpan incremental
    $savePath = storage_path('app/public/data/faskes-lengkap.json');

    if ($page == 1) {
        File::put($savePath, json_encode($result, JSON_PRETTY_PRINT));
    } else {
        $existing = json_decode(File::get($savePath), true);
        $merged = array_merge($existing, $result);
        File::put($savePath, json_encode($merged, JSON_PRETTY_PRINT));
    }

    return response()->json([
        'page' => $page,
        'processed' => count($result)
    ]);
});

Route::get('/tahun', [TahunController::class, 'index']);
Route::post('/tahun', [TahunController::class, 'store']);
Route::put('/tahun/{id}', [TahunController::class, 'update']);
Route::delete('/tahun/{id}', [TahunController::class, 'destroy']);

Route::get('/kabupaten', [KabupatenController::class, 'index']);
Route::post('/kabupaten', [KabupatenController::class, 'store']);
Route::put('/kabupaten/{id}', [KabupatenController::class, 'update']);
Route::delete('/kabupaten/{id}', [KabupatenController::class, 'destroy']);

Route::get('/stunting', [StuntingController::class, 'index']);
Route::post('/stunting', [StuntingController::class, 'store']);
Route::put('/stunting/{id}', [StuntingController::class, 'update']);
Route::delete('/stunting/{id}', [StuntingController::class, 'destroy']);

Route::get('/uci', [DesaUciController::class, 'index']);
Route::post('/uci', [DesaUciController::class, 'store']);
Route::put('/uci/{id}', [DesaUciController::class, 'update']);
Route::delete('/uci/{id}', [DesaUciController::class, 'destroy']);

Route::get('/pelayanan', [PelayananKesehatanController::class, 'index']);
Route::post('/pelayanan', [PelayananKesehatanController::class, 'store']);
Route::put('/pelayanan/{id}', [PelayananKesehatanController::class, 'update']);
Route::delete('/pelayanan/{id}', [PelayananKesehatanController::class, 'destroy']);

Route::get('/asi', [AsiEksklusifController::class, 'index']);
Route::post('/asi', [AsiEksklusifController::class, 'store']);
Route::put('/asi/{id}', [AsiEksklusifController::class, 'update']);
Route::delete('/asi/{id}', [AsiEksklusifController::class, 'destroy']);

Route::get('/sanitasi', [SanitasiController::class, 'index']);
Route::post('/sanitasi', [SanitasiController::class, 'store']);
Route::put('/sanitasi/{id}', [SanitasiController::class, 'update']);
Route::delete('/sanitasi/{id}', [SanitasiController::class, 'destroy']);

Route::get('/informasi', [InformasiStuntingController::class, 'index']);
Route::post('/informasi', [InformasiStuntingController::class, 'store']);
Route::put('/informasi/{id}', [InformasiStuntingController::class, 'update']);
Route::delete('/informasi/{id}', [InformasiStuntingController::class, 'destroy']);

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
