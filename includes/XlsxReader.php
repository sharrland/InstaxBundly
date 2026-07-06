<?php
/**
 * XlsxReader.php
 * Pembaca file .xlsx sangat minimal, murni PHP (ZipArchive + SimpleXML),
 * tanpa dependency composer/PhpSpreadsheet. Cukup untuk membaca sheet
 * pertama berupa tabel data sederhana (header di baris 1).
 *
 * Mendukung: shared strings, inline strings, angka, tanggal serial dasar
 * (dikembalikan sebagai string apa adanya / angka).
 */
class XlsxReader
{
    /**
     * Baca file xlsx dan kembalikan array baris (array of array, baris pertama = header).
     */
    public static function read(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File XLSX tidak bisa dibuka (format tidak valid).');
        }

        // 1. Baca shared strings (jika ada)
        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = simplexml_load_string($sharedXml);
            if ($sx !== false) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        // rich text: gabungkan semua run <r><t>
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) $r->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        // 2. Temukan sheet pertama lewat workbook.xml + rels
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbookXml !== false && $relsXml !== false) {
            $wb = simplexml_load_string($workbookXml);
            $rels = simplexml_load_string($relsXml);
            if ($wb !== false && $rels !== false && isset($wb->sheets->sheet[0])) {
                $firstSheet = $wb->sheets->sheet[0];
                $ns = $firstSheet->attributes('r', true);
                $rId = (string) $ns['id'];
                foreach ($rels->Relationship as $rel) {
                    if ((string) $rel['Id'] === $rId) {
                        $target = (string) $rel['Target'];
                        if (strpos($target, '/') === 0) {
                            // Path absolut dari root package, mis. "/xl/worksheets/sheet1.xml"
                            $sheetPath = ltrim($target, '/');
                        } else {
                            // Path relatif terhadap folder xl/, mis. "worksheets/sheet1.xml"
                            $sheetPath = 'xl/' . $target;
                        }
                        break;
                    }
                }
            }
        }

        $sheetXmlRaw = $zip->getFromName($sheetPath);
        if ($sheetXmlRaw === false) {
            $zip->close();
            throw new RuntimeException('Sheet data tidak ditemukan di dalam file XLSX.');
        }
        $sheetXml = simplexml_load_string($sheetXmlRaw);
        $zip->close();

        if ($sheetXml === false || !isset($sheetXml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row as $row) {
            $rowData = [];
            $colIndex = 0;
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $thisCol = self::colIndexFromRef($ref);
                // Isi gap kolom kosong di antara sel
                while ($colIndex < $thisCol) {
                    $rowData[$colIndex] = '';
                    $colIndex++;
                }

                $type = (string) $cell['t'];
                $value = isset($cell->v) ? (string) $cell->v : '';

                if ($type === 's') {
                    $idx = (int) $value;
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = isset($cell->is->t) ? (string) $cell->is->t : '';
                }

                $rowData[$colIndex] = $value;
                $colIndex++;
            }
            $rows[] = $rowData;
        }

        // Normalisasi panjang setiap baris ke jumlah kolom maksimum
        $maxCols = 0;
        foreach ($rows as $r) {
            $maxCols = max($maxCols, count($r));
        }
        foreach ($rows as &$r) {
            for ($i = 0; $i < $maxCols; $i++) {
                if (!isset($r[$i])) {
                    $r[$i] = '';
                }
            }
            ksort($r);
            $r = array_values($r);
        }

        return $rows;
    }

    /**
     * Konversi referensi sel Excel (mis. "C5") menjadi index kolom 0-based (C -> 2).
     */
    private static function colIndexFromRef(string $ref): int
    {
        if (!preg_match('/^([A-Z]+)/', $ref, $m)) {
            return 0;
        }
        $letters = $m[1];
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }
}
