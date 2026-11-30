<?php
declare(strict_types=1);

/**
 * Membaca sheet pertama file .xlsx tanpa library tambahan (ZipArchive + DOM).
 * Mengembalikan array baris asosiatif, key = teks header baris pertama.
 */
function xlsx_read(string $path): array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('File Excel tidak bisa dibuka. Pastikan formatnya .xlsx.');
    }

    // Shared strings (teks yang disimpan terpisah oleh Excel)
    $shared = [];
    if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
        $dom = new DOMDocument();
        $dom->loadXML($xml);
        $xp = new DOMXPath($dom);
        foreach ($xp->query('//*[local-name()="si"]') as $si) {
            $txt = '';
            foreach ($xp->query('.//*[local-name()="t"]', $si) as $t) {
                $txt .= $t->textContent;
            }
            $shared[] = $txt;
        }
    }

    // Cari path sheet pertama lewat workbook.xml + relasinya
    $sheetPath = 'xl/worksheets/sheet1.xml';
    $wbXml = $zip->getFromName('xl/workbook.xml');
    $relXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($wbXml !== false && $relXml !== false) {
        $wb = new DOMDocument();
        $wb->loadXML($wbXml);
        $wx = new DOMXPath($wb);
        $sheet = $wx->query('//*[local-name()="sheets"]/*[local-name()="sheet"]')->item(0);
        if ($sheet instanceof DOMElement) {
            $rid = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
            $rel = new DOMDocument();
            $rel->loadXML($relXml);
            $rx = new DOMXPath($rel);
            $target = $rx->query('//*[local-name()="Relationship"][@Id="' . $rid . '"]')->item(0);
            if ($target instanceof DOMElement) {
                $t = $target->getAttribute('Target');
                $sheetPath = str_starts_with($t, '/') ? ltrim($t, '/') : 'xl/' . $t;
            }
        }
    }

    $sheetXml = $zip->getFromName($sheetPath);
    $zip->close();
    if ($sheetXml === false) {
        throw new RuntimeException('Sheet tidak ditemukan di file Excel.');
    }

    $dom = new DOMDocument();
    $dom->loadXML($sheetXml);
    $xp = new DOMXPath($dom);

    // Susun grid: [baris][indexKolom] = nilai
    $grid = [];
    foreach ($xp->query('//*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
        $vals = [];
        foreach ($xp->query('./*[local-name()="c"]', $row) as $c) {
            /** @var DOMElement $c */
            $col = col_letters_to_index(preg_replace('/[^A-Z]/', '', $c->getAttribute('r')));
            $type = $c->getAttribute('t');
            if ($type === 's') {
                $idx = (int)$xp->evaluate('string(./*[local-name()="v"])', $c);
                $v = $shared[$idx] ?? '';
            } elseif ($type === 'inlineStr') {
                $v = '';
                foreach ($xp->query('.//*[local-name()="t"]', $c) as $t) {
                    $v .= $t->textContent;
                }
            } else {
                $v = (string)$xp->evaluate('string(./*[local-name()="v"])', $c);
            }
            $vals[$col] = trim($v);
        }
        $grid[] = $vals;
    }

    if (!$grid) {
        return [];
    }

    // Header dari baris pertama
    $header = [];
    foreach ($grid[0] as $idx => $name) {
        if ($name !== '') {
            $header[$idx] = $name;
        }
    }

    $rows = [];
    foreach (array_slice($grid, 1) as $vals) {
        $r = [];
        $kosong = true;
        foreach ($header as $idx => $name) {
            $v = $vals[$idx] ?? '';
            if ($v !== '') {
                $kosong = false;
            }
            $r[$name] = $v;
        }
        if (!$kosong) {
            $rows[] = $r;
        }
    }
    return $rows;
}

function col_letters_to_index(string $letters): int
{
    $n = 0;
    foreach (str_split($letters) as $ch) {
        $n = $n * 26 + (ord($ch) - 64);
    }
    return $n - 1;
}
