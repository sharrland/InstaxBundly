<?php
/**
 * Apriori.php
 *
 * Implementasi algoritma Apriori dari nol di PHP, mereplikasi alur logika
 * pada notebook Colab (instax-bundling-apriori.ipynb):
 *
 *   1. Bentuk "basket" -> kelompokkan produk per InvoiceNo (transaksi)
 *   2. Encoding biner -> setiap produk ada (1) / tidak ada (0) dalam transaksi
 *   3. Cari frequent itemsets dengan Min. Support tertentu (mlxtend.apriori)
 *   4. Bentuk Association Rules dari frequent itemsets dengan Min. Confidence
 *      tertentu, lalu hitung Lift (mlxtend.association_rules)
 *
 * Tidak bergantung pada library luar -> murni native PHP supaya bisa jalan
 * langsung dari hosting PHP biasa tanpa dependency tambahan.
 */

class Apriori
{
    /** @var array<int, array<string>> daftar transaksi, tiap transaksi = array nama produk unik */
    private array $transactions;
    private int $totalTransactions;
    private float $minSupport;
    private float $minConfidence;
    private int $maxItemsetSize;

    public function __construct(array $transactions, float $minSupport = 0.1, float $minConfidence = 0.5, int $maxItemsetSize = 3)
    {
        // Pastikan tiap transaksi hanya berisi produk unik (set), sesuai basket encoding di notebook
        $this->transactions = array_map(
            fn(array $items) => array_values(array_unique($items)),
            $transactions
        );
        $this->totalTransactions = count($this->transactions);
        $this->minSupport = $minSupport;
        $this->minConfidence = $minConfidence;
        $this->maxItemsetSize = max(2, $maxItemsetSize);
    }

    /**
     * Jalankan keseluruhan pipeline apriori dan kembalikan hasil terstruktur.
     */
    public function run(): array
    {
        if ($this->totalTransactions === 0) {
            return [
                'total_transaksi'   => 0,
                'frequent_itemsets' => [],
                'rules'             => [],
            ];
        }

        $frequentItemsets = $this->findFrequentItemsets();
        $rules = $this->generateRules($frequentItemsets);

        return [
            'total_transaksi'   => $this->totalTransactions,
            'frequent_itemsets' => $frequentItemsets,
            'rules'             => $rules,
        ];
    }

    /**
     * STEP 1: Hitung support tiap kombinasi item secara level-wise (apriori property):
     * Lk dibentuk dari kombinasi Lk-1 yang lolos minimum support, lalu seterusnya
     * sampai tidak ada lagi itemset yang lolos atau mencapai maxItemsetSize.
     *
     * @return array<string, array{items: array<string>, support: float, count: int}>
     */
    private function findFrequentItemsets(): array
    {
        $frequent = []; // key (sorted, joined "||") => ['items'=>[], 'support'=>float, 'count'=>int]

        // --- Level 1: hitung support tiap item tunggal ---
        $itemCounts = [];
        foreach ($this->transactions as $items) {
            foreach ($items as $item) {
                $itemCounts[$item] = ($itemCounts[$item] ?? 0) + 1;
            }
        }

        $currentLevel = []; // array of itemsets (each itemset = array of item names, sorted)
        foreach ($itemCounts as $item => $count) {
            $support = $count / $this->totalTransactions;
            if ($support >= $this->minSupport) {
                $itemset = [$item];
                $key = $this->itemsetKey($itemset);
                $frequent[$key] = ['items' => $itemset, 'support' => $support, 'count' => $count];
                $currentLevel[] = $itemset;
            }
        }

        $k = 2;
        while (!empty($currentLevel) && $k <= $this->maxItemsetSize) {
            $candidates = $this->generateCandidates($currentLevel, $k);
            $nextLevel = [];

            foreach ($candidates as $candidate) {
                $count = $this->countSupport($candidate);
                $support = $count / $this->totalTransactions;
                if ($support >= $this->minSupport) {
                    $key = $this->itemsetKey($candidate);
                    $frequent[$key] = ['items' => $candidate, 'support' => $support, 'count' => $count];
                    $nextLevel[] = $candidate;
                }
            }

            $currentLevel = $nextLevel;
            $k++;
        }

        // Urutkan: itemset terbesar & support tertinggi di atas
        uasort($frequent, function ($a, $b) {
            $sizeCompare = count($b['items']) <=> count($a['items']);
            return $sizeCompare !== 0 ? $sizeCompare : ($b['support'] <=> $a['support']);
        });

        return $frequent;
    }

    /**
     * Gabungkan itemset level (k-1) menjadi kandidat level k (self-join),
     * lalu lakukan pruning: buang kandidat yang punya subset (k-1) yang tidak frequent.
     */
    private function generateCandidates(array $prevLevel, int $k): array
    {
        $candidates = [];
        $seen = [];
        $n = count($prevLevel);

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $union = array_values(array_unique(array_merge($prevLevel[$i], $prevLevel[$j])));
                sort($union);
                if (count($union) !== $k) {
                    continue;
                }
                $key = $this->itemsetKey($union);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $candidates[] = $union;
            }
        }

        return $candidates;
    }

    /**
     * Hitung berapa transaksi yang mengandung SEMUA item dalam itemset.
     */
    private function countSupport(array $itemset): int
    {
        $count = 0;
        foreach ($this->transactions as $items) {
            $itemsFlip = array_flip($items);
            $allFound = true;
            foreach ($itemset as $item) {
                if (!isset($itemsFlip[$item])) {
                    $allFound = false;
                    break;
                }
            }
            if ($allFound) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * STEP 2: Bentuk association rules dari frequent itemsets (size >= 2).
     * Untuk tiap itemset, coba semua kemungkinan pembagian antecedent -> consequent,
     * hitung confidence & lift, lalu saring berdasar min_confidence.
     */
    private function generateRules(array $frequentItemsets): array
    {
        $supportMap = [];
        foreach ($frequentItemsets as $key => $data) {
            $supportMap[$key] = $data['support'];
        }

        $rules = [];
        foreach ($frequentItemsets as $data) {
            $items = $data['items'];
            if (count($items) < 2) {
                continue;
            }

            $subsets = $this->nonEmptyProperSubsets($items);
            foreach ($subsets as $antecedent) {
                $consequent = array_values(array_diff($items, $antecedent));
                if (empty($consequent)) {
                    continue;
                }

                $anteKey = $this->itemsetKey($antecedent);
                $consKey = $this->itemsetKey($consequent);
                $itemsetSupport = $data['support'];

                $anteSupport = $supportMap[$anteKey] ?? null;
                $consSupport = $supportMap[$consKey] ?? null;
                if ($anteSupport === null || $consSupport === null || $anteSupport <= 0) {
                    continue;
                }

                $confidence = $itemsetSupport / $anteSupport;
                if ($confidence < $this->minConfidence) {
                    continue;
                }

                $lift = $consSupport > 0 ? $confidence / $consSupport : 0;

                $rules[] = [
                    'antecedent' => $antecedent,
                    'consequent' => $consequent,
                    'support'    => round($itemsetSupport, 4),
                    'confidence' => round($confidence, 4),
                    'lift'       => round($lift, 4),
                ];
            }
        }

        // Urutkan seperti notebook: confidence desc, lalu lift desc
        usort($rules, function ($a, $b) {
            $confCompare = $b['confidence'] <=> $a['confidence'];
            return $confCompare !== 0 ? $confCompare : ($b['lift'] <=> $a['lift']);
        });

        return $rules;
    }

    /**
     * Semua subset tidak kosong & bukan keseluruhan set (proper subset),
     * dibatasi untuk efisiensi (itemset di app ini maksimal 3 item).
     */
    private function nonEmptyProperSubsets(array $items): array
    {
        $n = count($items);
        $subsets = [];
        $total = 1 << $n; // 2^n kombinasi

        for ($mask = 1; $mask < $total - 1; $mask++) {
            $subset = [];
            for ($bit = 0; $bit < $n; $bit++) {
                if ($mask & (1 << $bit)) {
                    $subset[] = $items[$bit];
                }
            }
            $subsets[] = $subset;
        }

        return $subsets;
    }

    private function itemsetKey(array $items): string
    {
        $sorted = $items;
        sort($sorted);
        return implode('||', $sorted);
    }

    /**
     * Helper statis: bentuk array transaksi (basket) dari baris data mentah.
     * Mereplikasi langkah:
     *   basket = df.groupby(['InvoiceNo','Nama_Produk'])['Qty'].count().unstack().fillna(0)
     *   basket_sets = basket.applymap(encode_units)
     *
     * @param array $rows array of ['invoice_no'=>.., 'nama_produk'=>..]
     * @return array<int, array<string>>
     */
    public static function buildBasketFromRows(array $rows): array
    {
        $basket = [];
        foreach ($rows as $row) {
            $inv = $row['invoice_no'];
            $produk = $row['nama_produk'];
            if (!isset($basket[$inv])) {
                $basket[$inv] = [];
            }
            $basket[$inv][$produk] = true; // encode_units: ada pembelian -> 1
        }

        $transactions = [];
        foreach ($basket as $items) {
            $transactions[] = array_keys($items);
        }
        return $transactions;
    }
}
