<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Pintu tunggal untuk ekspor Excel yang sudah rapi (judul, header biru, garis tabel, lebar kolom,
 * baris header dibekukan, filter, siap cetak).
 *  - Bila ekstensi PHP "zip" aktif  → berkas .xlsx
 *  - Bila tidak aktif               → berkas .xls (Excel XML 2003), tetap terbuka di Excel
 *
 * Definisi kolom: [label, lebar, tipe]. Tipe: teks (default), teks-tengah, angka-tengah, tanggal, rupiah.
 * Nilai tanggal diberikan sebagai teks 'Y-m-d' (kosong = sel kosong).
 */
class ExcelExporter
{
    /**
     * @param  array<int, array{0:string,1:int|float,2?:string}>  $kolom
     * @param  iterable<array<int, scalar|null>>  $baris
     */
    public static function unduh(string $namaFile, string $sheet, string $judul, array $kolom, iterable $baris): BinaryFileResponse
    {
        if (class_exists(\ZipArchive::class)) {
            $path = XlsxExporter::make($sheet, $judul, $kolom, $baris);
            $nama = $namaFile.'.xlsx';
        } else {
            $path = self::buatXml($sheet, $judul, $kolom, $baris);
            $nama = $namaFile.'.xls';
        }

        return response()->download($path, $nama)->deleteFileAfterSend(true);
    }

    /** Tanggal dan jam ekspor dalam bahasa Indonesia. */
    public static function stempel(): string
    {
        if (class_exists(\Illuminate\Support\Carbon::class)) {
            return \Illuminate\Support\Carbon::now()->translatedFormat('d F Y, H:i');
        }

        return date('d-m-Y H:i');
    }

    /** 'Y-m-d' → nomor seri tanggal Excel; null bila kosong/tidak valid. */
    public static function serial(mixed $nilai): ?int
    {
        if (! is_string($nilai) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $nilai, $m)) {
            return null;
        }

        $selisih = (new \DateTime('1899-12-30'))->diff(new \DateTime("{$m[1]}-{$m[2]}-{$m[3]}"));

        return (int) $selisih->format('%r%a');
    }

    private static function buatXml(string $sheet, string $judul, array $kolom, iterable $baris): string
    {
        $n = count($kolom);
        $path = tempnam(sys_get_temp_dir(), 'xls');
        $f = fopen($path, 'w');

        $border = '<Borders>'
            .'<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>'
            .'<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>'
            .'<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>'
            .'<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders>';

        fwrite($f, '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<?mso-application progid="Excel.Sheet"?>'."\n"
            .'<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" xmlns:x="urn:schemas-microsoft-com:office:excel">'
            .'<Styles>'
            .'<Style ss:ID="judul"><Font ss:Bold="1" ss:Size="14" ss:Color="#1E3A8A"/><Alignment ss:Vertical="Center"/></Style>'
            .'<Style ss:ID="sub"><Font ss:Italic="1" ss:Size="10" ss:Color="#64748B"/></Style>'
            .'<Style ss:ID="kepala"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#1E3A8A" ss:Pattern="Solid"/><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>'.$border.'</Style>'
            .'<Style ss:ID="teks"><Alignment ss:Vertical="Top" ss:WrapText="1"/>'.$border.'</Style>'
            .'<Style ss:ID="tengah"><Alignment ss:Horizontal="Center" ss:Vertical="Top" ss:WrapText="1"/>'.$border.'</Style>'
            .'<Style ss:ID="tanggal"><Alignment ss:Horizontal="Center" ss:Vertical="Top"/>'.$border.'<NumberFormat ss:Format="dd/mm/yyyy"/></Style>'
            .'<Style ss:ID="rupiah"><Alignment ss:Horizontal="Right" ss:Vertical="Top"/>'.$border.'<NumberFormat ss:Format="#,##0"/></Style>'
            .'</Styles>'
            .'<Worksheet ss:Name="'.self::esc(mb_substr($sheet, 0, 31)).'"><Table ss:DefaultRowHeight="18">');

        foreach ($kolom as $k) {
            fwrite($f, '<Column ss:Width="'.round($k[1] * 5.6).'"/>');
        }

        $isi = '';
        $jumlah = 0;
        foreach ($baris as $b) {
            $jumlah++;
            $isi .= '<Row>';
            foreach (array_values($b) as $i => $v) {
                $tipe = $kolom[$i][2] ?? 'teks';
                $isi .= self::selXml($v, $tipe);
            }
            $isi .= '</Row>';
        }

        fwrite($f, '<Row ss:Height="26"><Cell ss:MergeAcross="'.($n - 1).'" ss:StyleID="judul"><Data ss:Type="String">'.self::esc($judul).'</Data></Cell></Row>');
        fwrite($f, '<Row><Cell ss:MergeAcross="'.($n - 1).'" ss:StyleID="sub"><Data ss:Type="String">'
            .self::esc('Diekspor '.self::stempel().' — '.$jumlah.' data').'</Data></Cell></Row>');
        fwrite($f, '<Row/>');
        fwrite($f, '<Row ss:Height="30">');
        foreach ($kolom as $k) {
            fwrite($f, '<Cell ss:StyleID="kepala"><Data ss:Type="String">'.self::esc($k[0]).'</Data></Cell>');
        }
        fwrite($f, '</Row>');
        fwrite($f, $isi);

        fwrite($f, '</Table>'
            .'<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">'
            .'<PageSetup><Layout x:Orientation="Landscape"/></PageSetup><FitToPage/>'
            .'<FreezePanes/><FrozenNoSplit/><SplitHorizontal>4</SplitHorizontal><TopRowBottomPane>4</TopRowBottomPane><ActivePane>2</ActivePane>'
            .'</WorksheetOptions>'
            .'<AutoFilter x:Range="R4C1:R'.(4 + max($jumlah, 1)).'C'.$n.'" xmlns="urn:schemas-microsoft-com:office:excel"/>'
            .'</Worksheet></Workbook>');
        fclose($f);

        return $path;
    }

    private static function selXml(mixed $v, string $tipe): string
    {
        if ($tipe === 'tanggal') {
            $s = self::serial($v);
            if ($s === null) {
                return '<Cell ss:StyleID="tanggal"/>';
            }

            return '<Cell ss:StyleID="tanggal"><Data ss:Type="DateTime">'.substr((string) $v, 0, 10).'T00:00:00.000</Data></Cell>';
        }

        $gaya = match ($tipe) {
            'teks-tengah', 'angka-tengah' => 'tengah',
            'rupiah' => 'rupiah',
            default => 'teks',
        };

        if ($v === null || $v === '') {
            return '<Cell ss:StyleID="'.$gaya.'"/>';
        }
        if ((is_int($v) || is_float($v)) && in_array($tipe, ['rupiah', 'angka-tengah'], true)) {
            return '<Cell ss:StyleID="'.$gaya.'"><Data ss:Type="Number">'.$v.'</Data></Cell>';
        }

        return '<Cell ss:StyleID="'.$gaya.'"><Data ss:Type="String">'.self::esc((string) $v).'</Data></Cell>';
    }

    private static function esc(string $v): string
    {
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v);

        return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
