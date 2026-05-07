<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class KMeansController extends Controller
{
    // =========================
    // MAIN KMEANS (K = 3)
    // =========================
    public function getData(): JsonResponse
    {
        $data = $this->getRawData();

        if (count($data) === 0) {
            return response()->json([
                'message' => 'Data kosong. K-Means tidak dapat diproses.',
            ], 404);
        }

        $dataset = $this->buildDataset($data);
        $dataset = $this->normalize($dataset);

        $k = 3;

        [$clusters, $centroids] = $this->runKMeans($dataset, $k);

        $silhouette = $this->silhouetteScore($dataset, $clusters);
        $mapping = $this->labelCluster($clusters, $data);

        DB::table('hasil')->delete();

        foreach ($clusters as $clusterIndex => $cluster) {
            foreach ($cluster as $idx) {
                $item = $data[$idx];

                $distances = $this->distancesToCentroids($dataset[$idx], $centroids);

                $jarakC1 = $distances[0] ?? null;
                $jarakC2 = $distances[1] ?? null;
                $jarakC3 = $distances[2] ?? null;

                $hasilKmeans = min($distances);

                DB::table('hasil')->insert([
                    'id_kab' => $item->id_kab,
                    'id_tahun' => $item->id_tahun,
                    'cluster' => $clusterIndex + 1,
                    'hasil_kmeans' => round($hasilKmeans, 6),
                    'jarak_c1' => $jarakC1 !== null ? round($jarakC1, 6) : null,
                    'jarak_c2' => $jarakC2 !== null ? round($jarakC2, 6) : null,
                    'jarak_c3' => $jarakC3 !== null ? round($jarakC3, 6) : null,
                    'tingkat_risiko' => $mapping[$clusterIndex],
                ]);
            }
        }

        return response()->json([
            'message' => 'K-Means berhasil diproses dan hasil perhitungan disimpan',
            'total_data' => count($data),
            'centroids' => $centroids,
            'mapping' => $mapping,
            'silhouette_score' => $silhouette,
        ]);
    }

    // =========================
    // AMAN UNTUK PROPOSAL
    // ISI hasil_kmeans DARI CLUSTER LAMA
    // =========================
    public function isiHasilKmeansDariClusterLama(): JsonResponse
    {
        $data = $this->getRawDataWithExistingCluster();

        if (count($data) === 0) {
            return response()->json([
                'message' => 'Data hasil masih kosong. Tidak ada cluster lama yang bisa dipakai.',
            ], 404);
        }

        $dataset = $this->buildDataset($data);
        $dataset = $this->normalize($dataset);

        $clusterLabels = [];

        foreach ($data as $item) {
            $clusterLabels[] = (int) $item->cluster;
        }

        $clusterLabels = array_values(array_unique($clusterLabels));
        sort($clusterLabels, SORT_NUMERIC);

        $clusters = [];

        foreach ($clusterLabels as $label) {
            $clusters[$label] = [];
        }

        foreach ($data as $index => $item) {
            $cluster = (int) $item->cluster;
            $clusters[$cluster][] = $index;
        }

        $centroids = [];

        foreach ($clusters as $clusterLabel => $indexes) {
            if (count($indexes) === 0) {
                continue;
            }

            $centroid = array_fill(0, count($dataset[0]), 0);

            foreach ($indexes as $idx) {
                foreach ($dataset[$idx] as $columnIndex => $value) {
                    $centroid[$columnIndex] += $value;
                }
            }

            foreach ($centroid as $columnIndex => $value) {
                $centroid[$columnIndex] = $value / count($indexes);
            }

            $centroids[$clusterLabel] = $centroid;
        }

        foreach ($data as $index => $item) {
            $point = $dataset[$index];
            $clusterLama = (int) $item->cluster;

            $distancesByCluster = [];

            foreach ($clusterLabels as $clusterLabel) {
                if (!isset($centroids[$clusterLabel])) {
                    $distancesByCluster[$clusterLabel] = null;
                    continue;
                }

                $distancesByCluster[$clusterLabel] = $this->euclidean($point, $centroids[$clusterLabel]);
            }

            $jarakValues = array_values($distancesByCluster);
            $hasilKmeans = $distancesByCluster[$clusterLama] ?? null;

            DB::table('hasil')
                ->where('id_kab', $item->id_kab)
                ->where('id_tahun', $item->id_tahun)
                ->update([
                    'hasil_kmeans' => $hasilKmeans !== null ? round($hasilKmeans, 6) : null,
                    'jarak_c1' => isset($jarakValues[0]) && $jarakValues[0] !== null ? round($jarakValues[0], 6) : null,
                    'jarak_c2' => isset($jarakValues[1]) && $jarakValues[1] !== null ? round($jarakValues[1], 6) : null,
                    'jarak_c3' => isset($jarakValues[2]) && $jarakValues[2] !== null ? round($jarakValues[2], 6) : null,
                ]);
        }

        return response()->json([
            'message' => 'hasil_kmeans berhasil diisi berdasarkan cluster lama. Cluster dan tingkat_risiko tidak diubah.',
            'total_data' => count($data),
            'cluster_yang_dipakai' => $clusterLabels,
            'centroids' => $centroids,
        ]);
    }

    // =========================
    // TEST K
    // =========================
    public function testK(): JsonResponse
    {
        $data = $this->getRawData();

        if (count($data) === 0) {
            return response()->json([
                'message' => 'Data kosong. Test K tidak dapat diproses.',
            ], 404);
        }

        $dataset = $this->buildDataset($data);
        $dataset = $this->normalize($dataset);

        $results = [];

        for ($k = 2; $k <= 5; $k++) {
            [$clusters, $centroids] = $this->runKMeans($dataset, $k);

            $silhouette = $this->silhouetteScore($dataset, $clusters);

            $results[] = [
                'k' => $k,
                'silhouette' => $silhouette,
            ];
        }

        return response()->json($results);
    }

    // =========================
    // HASIL BERDASARKAN TAHUN
    // =========================
    public function getHasilByTahun(int $tahun): JsonResponse
    {
        $data = DB::select("
            SELECT 
                k.nama_kabkota,
                t.tahun,

                h.cluster,
                h.hasil_kmeans,
                h.jarak_c1,
                h.jarak_c2,
                h.jarak_c3,
                h.tingkat_risiko,

                pk.persentase AS pelayanan_kesehatan,
                s.persentase AS sanitasi,
                d.persentase AS desa_uci,
                a.persentase AS asi_eksklusif,
                st.persentase AS stunting

            FROM hasil h
            JOIN kabupaten_kota k ON h.id_kab = k.id_kab
            JOIN tahun t ON h.id_tahun = t.id_tahun

            LEFT JOIN pelayanan_kesehatan pk 
                ON pk.id_kab = k.id_kab AND pk.id_tahun = t.id_tahun

            LEFT JOIN sanitasi s 
                ON s.id_kab = k.id_kab AND s.id_tahun = t.id_tahun

            LEFT JOIN desa_uci d 
                ON d.id_kab = k.id_kab AND d.id_tahun = t.id_tahun

            LEFT JOIN asi_eksklusif a 
                ON a.id_kab = k.id_kab AND a.id_tahun = t.id_tahun

            LEFT JOIN stunting st 
                ON st.id_kab = k.id_kab AND st.id_tahun = t.id_tahun

            WHERE t.tahun = ?
            ORDER BY k.nama_kabkota ASC
        ", [$tahun]);

        $kriteria = DB::table('kriteria')->get();

        return response()->json([
            'data' => $data,
            'kriteria' => $kriteria,
        ]);
    }

    // =========================
    // KONSISTEN TINGGI
    // =========================
    public function getKonsistenTinggi(): JsonResponse
    {
        $data = DB::select("
            SELECT 
                k.nama_kabkota,
                COUNT(*) AS jumlah_tinggi
            FROM hasil h
            JOIN kabupaten_kota k ON h.id_kab = k.id_kab
            JOIN tahun t ON h.id_tahun = t.id_tahun
            WHERE t.tahun BETWEEN 2019 AND 2024
              AND h.tingkat_risiko = 'Tinggi'
            GROUP BY k.id_kab, k.nama_kabkota
            ORDER BY jumlah_tinggi DESC, k.nama_kabkota ASC
        ");

        return response()->json($data);
    }

    // =========================
    // AMBIL DATA MENTAH
    // =========================
    private function getRawData(): array
    {
        return DB::select("
            SELECT 
                k.id_kab,
                k.nama_kabkota,
                t.id_tahun,
                t.tahun,

                pk.persentase AS pelayanan_kesehatan,
                s.persentase AS sanitasi,
                d.persentase AS desa_uci,
                a.persentase AS asi_eksklusif,
                st.persentase AS stunting

            FROM kabupaten_kota k
            JOIN stunting st 
                ON st.id_kab = k.id_kab

            JOIN tahun t 
                ON st.id_tahun = t.id_tahun

            JOIN pelayanan_kesehatan pk 
                ON pk.id_kab = k.id_kab AND pk.id_tahun = t.id_tahun

            JOIN sanitasi s 
                ON s.id_kab = k.id_kab AND s.id_tahun = t.id_tahun

            JOIN desa_uci d 
                ON d.id_kab = k.id_kab AND d.id_tahun = t.id_tahun

            JOIN asi_eksklusif a 
                ON a.id_kab = k.id_kab AND a.id_tahun = t.id_tahun

            ORDER BY t.tahun ASC, k.nama_kabkota ASC
        ");
    }

    // =========================
    // AMBIL DATA MENTAH + CLUSTER LAMA
    // =========================
    private function getRawDataWithExistingCluster(): array
    {
        return DB::select("
            SELECT 
                h.id_kab,
                h.id_tahun,
                h.cluster,
                h.tingkat_risiko,

                k.nama_kabkota,
                t.tahun,

                pk.persentase AS pelayanan_kesehatan,
                s.persentase AS sanitasi,
                d.persentase AS desa_uci,
                a.persentase AS asi_eksklusif,
                st.persentase AS stunting

            FROM hasil h
            JOIN kabupaten_kota k 
                ON h.id_kab = k.id_kab

            JOIN tahun t 
                ON h.id_tahun = t.id_tahun

            JOIN pelayanan_kesehatan pk 
                ON pk.id_kab = h.id_kab AND pk.id_tahun = h.id_tahun

            JOIN sanitasi s 
                ON s.id_kab = h.id_kab AND s.id_tahun = h.id_tahun

            JOIN desa_uci d 
                ON d.id_kab = h.id_kab AND d.id_tahun = h.id_tahun

            JOIN asi_eksklusif a 
                ON a.id_kab = h.id_kab AND a.id_tahun = h.id_tahun

            JOIN stunting st 
                ON st.id_kab = h.id_kab AND st.id_tahun = h.id_tahun

            ORDER BY t.tahun ASC, k.nama_kabkota ASC
        ");
    }

    // =========================
    // BENTUK DATASET
    // =========================
    private function buildDataset(array $data): array
    {
        $dataset = [];

        foreach ($data as $item) {
            $dataset[] = [
                (float) $item->pelayanan_kesehatan,
                (float) $item->sanitasi,
                (float) $item->desa_uci,
                (float) $item->asi_eksklusif,
                (float) $item->stunting,
            ];
        }

        return $dataset;
    }

    // =========================
    // KMEANS CORE
    // =========================
    private function runKMeans(array $dataset, int $k): array
    {
        $centroids = $this->getInitialCentroids($dataset, $k);
        $clusters = array_fill(0, $k, []);

        for ($iter = 0; $iter < 100; $iter++) {
            $clusters = $this->assignClusters($dataset, $centroids);
            $newCentroids = $this->recalculateCentroids($dataset, $clusters, $centroids);

            if ($this->centroidsEqual($centroids, $newCentroids)) {
                $centroids = $newCentroids;
                break;
            }

            $centroids = $newCentroids;
        }

        $clusters = $this->assignClusters($dataset, $centroids);

        return [$clusters, $centroids];
    }

    // =========================
    // CENTROID AWAL DETERMINISTIK
    // =========================
    private function getInitialCentroids(array $dataset, int $k): array
    {
        $centroids = [];

        $centroids[] = $dataset[0];

        while (count($centroids) < $k) {
            $maxDistance = -1;
            $selectedPoint = $dataset[0];

            foreach ($dataset as $point) {
                $nearestDistance = INF;

                foreach ($centroids as $centroid) {
                    $distance = $this->euclidean($point, $centroid);

                    if ($distance < $nearestDistance) {
                        $nearestDistance = $distance;
                    }
                }

                if ($nearestDistance > $maxDistance) {
                    $maxDistance = $nearestDistance;
                    $selectedPoint = $point;
                }
            }

            $centroids[] = $selectedPoint;
        }

        return $centroids;
    }

    // =========================
    // ASSIGN DATA KE CLUSTER
    // =========================
    private function assignClusters(array $dataset, array $centroids): array
    {
        $clusters = array_fill(0, count($centroids), []);

        foreach ($dataset as $i => $point) {
            $distances = $this->distancesToCentroids($point, $centroids);

            $minDistance = min($distances);
            $clusterIndex = array_search($minDistance, $distances);

            $clusters[$clusterIndex][] = $i;
        }

        return $clusters;
    }

    // =========================
    // HITUNG ULANG CENTROID
    // =========================
    private function recalculateCentroids(array $dataset, array $clusters, array $oldCentroids): array
    {
        $newCentroids = [];

        foreach ($clusters as $clusterIndex => $cluster) {
            if (count($cluster) === 0) {
                $newCentroids[$clusterIndex] = $oldCentroids[$clusterIndex];
                continue;
            }

            $centroid = array_fill(0, count($dataset[0]), 0);

            foreach ($cluster as $idx) {
                foreach ($dataset[$idx] as $j => $value) {
                    $centroid[$j] += $value;
                }
            }

            foreach ($centroid as $j => $value) {
                $centroid[$j] = $value / count($cluster);
            }

            $newCentroids[$clusterIndex] = $centroid;
        }

        return $newCentroids;
    }

    // =========================
    // CEK CENTROID SAMA
    // =========================
    private function centroidsEqual(array $oldCentroids, array $newCentroids, float $epsilon = 0.000001): bool
    {
        foreach ($oldCentroids as $i => $centroid) {
            foreach ($centroid as $j => $value) {
                if (abs($value - $newCentroids[$i][$j]) > $epsilon) {
                    return false;
                }
            }
        }

        return true;
    }

    // =========================
    // HITUNG JARAK KE SEMUA CENTROID
    // =========================
    private function distancesToCentroids(array $point, array $centroids): array
    {
        $distances = [];

        foreach ($centroids as $centroid) {
            $distances[] = $this->euclidean($point, $centroid);
        }

        return $distances;
    }

    // =========================
    // LABEL RISIKO CLUSTER
    // =========================
    private function labelCluster(array $clusters, array $data): array
    {
        $clusterScore = [];

        foreach ($clusters as $clusterIndex => $cluster) {
            $total = 0;

            foreach ($cluster as $idx) {
                $total += (float) $data[$idx]->stunting;
            }

            $clusterScore[$clusterIndex] = $total / max(count($cluster), 1);
        }

        asort($clusterScore);

        $labels = ['Rendah', 'Sedang', 'Tinggi'];
        $mapping = [];

        $i = 0;

        foreach ($clusterScore as $clusterIndex => $score) {
            $mapping[$clusterIndex] = $labels[$i] ?? 'Tinggi';
            $i++;
        }

        return $mapping;
    }

    // =========================
    // EUCLIDEAN DISTANCE
    // =========================
    private function euclidean(array $a, array $b): float
    {
        $sum = 0;

        foreach ($a as $i => $value) {
            $sum += pow($value - $b[$i], 2);
        }

        return sqrt($sum);
    }

    // =========================
    // NORMALISASI MIN-MAX
    // =========================
    private function normalize(array $dataset): array
    {
        $min = [];
        $max = [];

        for ($i = 0; $i < count($dataset[0]); $i++) {
            $column = array_column($dataset, $i);

            $min[$i] = min($column);
            $max[$i] = max($column);
        }

        $normalized = [];

        foreach ($dataset as $row) {
            $newRow = [];

            foreach ($row as $i => $value) {
                if (($max[$i] - $min[$i]) == 0) {
                    $newRow[] = 0;
                } else {
                    $newRow[] = ($value - $min[$i]) / ($max[$i] - $min[$i]);
                }
            }

            $normalized[] = $newRow;
        }

        return $normalized;
    }

    // =========================
    // SILHOUETTE SCORE
    // =========================
    private function silhouetteScore(array $dataset, array $clusters): float
    {
        $scores = [];

        foreach ($dataset as $i => $point) {
            $clusterIndex = null;

            foreach ($clusters as $cIndex => $cluster) {
                if (in_array($i, $cluster)) {
                    $clusterIndex = $cIndex;
                    break;
                }
            }

            if ($clusterIndex === null) {
                continue;
            }

            $sameCluster = $clusters[$clusterIndex];

            $a = 0;

            foreach ($sameCluster as $idx) {
                if ($idx !== $i) {
                    $a += $this->euclidean($point, $dataset[$idx]);
                }
            }

            $a = count($sameCluster) > 1 ? $a / (count($sameCluster) - 1) : 0;

            $b = INF;

            foreach ($clusters as $cIndex => $cluster) {
                if ($cIndex === $clusterIndex || count($cluster) === 0) {
                    continue;
                }

                $distance = 0;

                foreach ($cluster as $idx) {
                    $distance += $this->euclidean($point, $dataset[$idx]);
                }

                $distance = $distance / count($cluster);

                if ($distance < $b) {
                    $b = $distance;
                }
            }

            if ($b === INF) {
                $b = 0;
            }

            $denominator = max($a, $b);

            $scores[] = $denominator > 0 ? ($b - $a) / $denominator : 0;
        }

        if (count($scores) === 0) {
            return 0;
        }

        return array_sum($scores) / count($scores);
    }
}
