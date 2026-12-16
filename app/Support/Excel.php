<?php

namespace App\Support;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Excel
{
    /** @param iterable<array> $baris */
    public static function unduh(string $nama, array $judul, iterable $baris): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'sims');
        $opsi = new Options;
        $opsi->setColumnWidthForRange(18, 1, count($judul));
        $tanggal = (new Style)->setFormat('dd/mm/yyyy');

        $writer = new Writer($opsi);
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($judul, (new Style)->setFontBold()));
        foreach ($baris as $b) {
            $writer->addRow(new Row(array_map(fn ($nilai) => match (true) {
                // Cell::fromValue menjadikan teks berawalan "=" sebagai rumus, jadi teks selalu ditulis sebagai teks.
                is_string($nilai) => new StringCell($nilai, null),
                $nilai instanceof \DateTimeInterface => Cell::fromValue($nilai, $tanggal),
                default => Cell::fromValue($nilai),
            }, array_values($b))));
        }
        $writer->close();

        return response()->download($path, "{$nama}.xlsx")->deleteFileAfterSend();
    }
}
