<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Penulis .xlsx tanpa paket tambahan (hanya butuh ekstensi PHP zip).
 * Dipakai lewat ExcelExporter. Hasil: judul, header biru, garis tabel, lebar kolom,
 * header dibekukan, filter otomatis, dan pengaturan cetak landscape satu halaman lebar.
 */
class XlsxExporter
{
    private const BARIS_HEADER = 4;

    // indeks gaya (cellXfs) di styles.xml
    private const G_JUDUL = 1;
    private const G_SUB = 2;
    private const G_KEPALA = 3;
    private const G_TEKS = 4;
    private const G_TENGAH = 5;
    private const G_TANGGAL = 6;
    private const G_RUPIAH = 7;

    /**
     * @param  array<int, array{0:string,1:int|float,2?:string}>  $kolom
     * @param  iterable<array<int, scalar|null>>  $rows
     * @return string path file sementara
     */
    public static function make(string $sheetName, string $judul, array $kolom, iterable $rows): string
    {
        $sheetName = mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $sheetName), 0, 31);
        $n = count($kolom);
        $akhir = self::col($n - 1);

        // ── isi data ────────────────────────────────────────────────
        $data = '';
        $r = self::BARIS_HEADER + 1;
        foreach ($rows as $row) {
            $data .= self::row($r++, $row, $kolom);
        }
        $jumlah = $r - self::BARIS_HEADER - 1;
        $barisAkhir = max($r - 1, self::BARIS_HEADER);

        $kepala = '<row r="'.self::BARIS_HEADER.'" ht="30" customHeight="1">';
        foreach ($kolom as $i => $k) {
            $kepala .= '<c r="'.self::col($i).self::BARIS_HEADER.'" s="'.self::G_KEPALA.'" t="inlineStr"><is><t>'.self::esc($k[0]).'</t></is></c>';
        }
        $kepala .= '</row>';

        $cols = '<cols>';
        foreach ($kolom as $i => $k) {
            $cols .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$k[1].'" customWidth="1"/>';
        }
        $cols .= '</cols>';

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<dimension ref="A1:'.$akhir.$barisAkhir.'"/>'
            .'<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
            .'<pane ySplit="'.self::BARIS_HEADER.'" topLeftCell="A'.(self::BARIS_HEADER + 1).'" activePane="bottomLeft" state="frozen"/>'
            .'<selection pane="bottomLeft" activeCell="A'.(self::BARIS_HEADER + 1).'" sqref="A'.(self::BARIS_HEADER + 1).'"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .$cols
            .'<sheetData>'
            .'<row r="1" ht="26" customHeight="1"><c r="A1" s="'.self::G_JUDUL.'" t="inlineStr"><is><t>'.self::esc($judul).'</t></is></c></row>'
            .'<row r="2"><c r="A2" s="'.self::G_SUB.'" t="inlineStr"><is><t>'.self::esc('Diekspor '.ExcelExporter::stempel().' — '.$jumlah.' data').'</t></is></c></row>'
            .$kepala.$data
            .'</sheetData>'
            .'<autoFilter ref="A'.self::BARIS_HEADER.':'.$akhir.$barisAkhir.'"/>'
            .'<mergeCells count="2"><mergeCell ref="A1:'.$akhir.'1"/><mergeCell ref="A2:'.$akhir.'2"/></mergeCells>'
            .'<pageMargins left="0.4" right="0.4" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';

        // ── paket zip ───────────────────────────────────────────────
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat berkas Excel.');
        }

        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>');

        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $nama = self::esc($sheetName);
        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$nama.'" sheetId="1" r:id="rId1"/></sheets>'
            .'<definedNames>'
            .'<definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\''.$nama.'\'!$A$'.self::BARIS_HEADER.':$'.$akhir.'$'.$barisAkhir.'</definedName>'
            .'<definedName name="_xlnm.Print_Titles" localSheetId="0">\''.$nama.'\'!$'.self::BARIS_HEADER.':$'.self::BARIS_HEADER.'</definedName>'
            .'</definedNames></workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');

        $garis = '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right>'
            .'<top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>';

        $zip->addFromString('xl/styles.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/></numFmts>'
            .'<fonts count="4">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF1E3A8A"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'.$garis.'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="8">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'
            .'<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>');

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        return $path;
    }

    private static function row(int $n, array $cells, array $kolom): string
    {
        $xml = '<row r="'.$n.'">';
        foreach (array_values($cells) as $i => $value) {
            $ref = self::col($i).$n;
            $tipe = $kolom[$i][2] ?? 'teks';

            if ($tipe === 'tanggal') {
                $serial = ExcelExporter::serial($value);
                $xml .= $serial === null
                    ? '<c r="'.$ref.'" s="'.self::G_TANGGAL.'"/>'
                    : '<c r="'.$ref.'" s="'.self::G_TANGGAL.'"><v>'.$serial.'</v></c>';
            } elseif ($tipe === 'rupiah' && (is_int($value) || is_float($value))) {
                $xml .= '<c r="'.$ref.'" s="'.self::G_RUPIAH.'"><v>'.$value.'</v></c>';
            } elseif ($tipe === 'angka-tengah' && (is_int($value) || is_float($value))) {
                // angka murni, rata tengah (pakai gaya tengah dengan format Umum)
                $xml .= '<c r="'.$ref.'" s="'.self::G_TENGAH.'"><v>'.$value.'</v></c>';
            } else {
                $gaya = in_array($tipe, ['teks-tengah', 'angka-tengah'], true) ? self::G_TENGAH : self::G_TEKS;
                $teks = $value === null ? '' : (string) $value;
                $xml .= $teks === ''
                    ? '<c r="'.$ref.'" s="'.$gaya.'"/>'
                    : '<c r="'.$ref.'" s="'.$gaya.'" t="inlineStr"><is><t xml:space="preserve">'.self::esc($teks).'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }

    private static function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    private static function esc(string $v): string
    {
        // buang karakter kontrol yang tidak valid di XML
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v);

        return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
