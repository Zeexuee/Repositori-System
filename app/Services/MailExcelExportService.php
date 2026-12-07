<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Decree;
use App\Models\IncomingMail;
use App\Models\OutgoingMail;
use App\Support\DecreeStatus;
use App\Support\IncomingMailStatus;
use App\Support\OutgoingMailStatus;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MailExcelExportService
{
    private const HEADER_BG = '0F172A';

    private const ZEBRA_BG = 'F8FAFC';

    private const BORDER_COLOR = 'CBD5E1';

    private const TITLE_COLOR = '0F172A';

    private const SUBTITLE_COLOR = '475569';

    private const MUTED_COLOR = '64748B';

    /**
     * Export daftar Surat Masuk menjadi file .xlsx.
     *
     * @param  Collection<int, IncomingMail>  $mails
     * @param  array<string, mixed>  $meta
     */
    public function exportIncomingMails(Collection $mails, array $meta = []): StreamedResponse
    {
        $spreadsheet = $this->createSpreadsheet('Laporan Daftar Surat Masuk');
        $sheet = $spreadsheet->getActiveSheet();

        $this->populateIncomingSheet($sheet, $mails, $meta);

        $filename = (string) ($meta['filename'] ?? $this->buildFilename('surat-masuk', $meta));

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Export daftar Surat Keluar menjadi file .xlsx.
     *
     * @param  Collection<int, OutgoingMail>  $mails
     * @param  array<string, mixed>  $meta
     */
    public function exportOutgoingMails(Collection $mails, array $meta = []): StreamedResponse
    {
        $spreadsheet = $this->createSpreadsheet('Laporan Daftar Surat Keluar');
        $sheet = $spreadsheet->getActiveSheet();

        $this->populateOutgoingSheet($sheet, $mails, $meta);

        $filename = (string) ($meta['filename'] ?? $this->buildFilename('surat-keluar', $meta));

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Export Repositori Arsip (2 sheet: Surat Masuk & Surat Keluar, atau salah satu sesuai scope).
     *
     * @param  Collection<int, IncomingMail>  $incomingMails
     * @param  Collection<int, OutgoingMail>  $outgoingMails
     * @param  array<string, mixed>  $meta
     */
    public function exportRepositoryArchive(Collection $incomingMails, Collection $outgoingMails, array $meta = []): StreamedResponse
    {
        $scope = (string) ($meta['scope'] ?? 'all');
        $spreadsheet = $this->createSpreadsheet('Laporan Repositori Arsip Dokumen');

        if ($scope === 'incoming') {
            $sheet = $spreadsheet->getActiveSheet();
            $this->populateIncomingSheet($sheet, $incomingMails, array_merge($meta, [
                'title' => 'LAPORAN ARSIP SURAT MASUK',
            ]));
        } elseif ($scope === 'outgoing') {
            $sheet = $spreadsheet->getActiveSheet();
            $this->populateOutgoingSheet($sheet, $outgoingMails, array_merge($meta, [
                'title' => 'LAPORAN ARSIP SURAT KELUAR',
            ]));
        } else {
            $incomingSheet = $spreadsheet->getActiveSheet();
            $this->populateIncomingSheet($incomingSheet, $incomingMails, array_merge($meta, [
                'title' => 'LAPORAN REPOSITORI ARSIP — SURAT MASUK',
            ]));

            $outgoingSheet = $spreadsheet->createSheet();
            $this->populateOutgoingSheet($outgoingSheet, $outgoingMails, array_merge($meta, [
                'title' => 'LAPORAN REPOSITORI ARSIP — SURAT KELUAR',
            ]));

            $spreadsheet->setActiveSheetIndex(0);
        }

        $filename = (string) ($meta['filename'] ?? $this->buildFilename('repositori-arsip', $meta));

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Export daftar Repositori SK (Surat Keputusan) menjadi file .xlsx.
     *
     * @param  Collection<int, Decree>  $decrees
     * @param  array<string, mixed>  $meta
     */
    public function exportDecrees(Collection $decrees, array $meta = []): StreamedResponse
    {
        $spreadsheet = $this->createSpreadsheet('Laporan Repositori SK Kampus');
        $sheet = $spreadsheet->getActiveSheet();

        $this->populateDecreeSheet($sheet, $decrees, $meta);

        $filename = (string) ($meta['filename'] ?? $this->buildFilename('repositori-sk', $meta));

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    /**
     * Isi worksheet Repositori SK.
     *
     * @param  Collection<int, Decree>  $decrees
     * @param  array<string, mixed>  $meta
     */
    private function populateDecreeSheet(Worksheet $sheet, Collection $decrees, array $meta): void
    {
        $sheet->setTitle('Repositori SK');

        $columns = [
            ['header' => 'No.', 'width' => 6, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'Nomor SK', 'width' => 24, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => false],
            ['header' => 'Tentang / Judul SK', 'width' => 42, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Kategori', 'width' => 20, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => true],
            ['header' => 'Pejabat Penandatangan', 'width' => 24, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Tanggal Ditetapkan', 'width' => 16, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'Tanggal Berlaku', 'width' => 16, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'Biro Pemilik', 'width' => 24, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Sifat Dokumen', 'width' => 20, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => true],
            ['header' => 'Status Masa Berlaku', 'width' => 24, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => true],
            ['header' => 'Status Persetujuan', 'width' => 18, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'Jumlah Lampiran', 'width' => 15, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
        ];

        $title = (string) ($meta['title'] ?? 'LAPORAN REPOSITORI SK KAMPUS');
        $subtitle = $this->buildSubtitle($decrees->count(), $meta);

        $this->renderHeaderBlock($sheet, $title, $subtitle, $columns);

        $rowIndex = 5;
        if ($decrees->isEmpty()) {
            $this->renderEmptyRow($sheet, $rowIndex, count($columns));
        } else {
            foreach ($decrees->values() as $index => $decree) {
                $confidentiality = $decree->is_confidential ? 'Confidential (Rahasia)' : 'Terbuka (Semua Biro)';
                $ownerBureau = $decree->ownerBureau?->display_name ?? 'Pusat / Sekretariat';
                $attachmentCount = $decree->relationLoaded('attachments')
                    ? $decree->attachments->count()
                    : (int) ($decree->attachments_count ?? 0);

                $values = [
                    ['value' => $index + 1, 'type' => DataType::TYPE_NUMERIC],
                    ['value' => $this->textOrDash($decree->decree_number), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($decree->title), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($decree->category), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($decree->signer_official), 'type' => DataType::TYPE_STRING],
                    ['value' => $decree->issued_date ? $decree->issued_date->format('d/m/Y') : '-', 'type' => DataType::TYPE_STRING],
                    ['value' => $decree->effective_date ? $decree->effective_date->format('d/m/Y') : '-', 'type' => DataType::TYPE_STRING],
                    ['value' => $ownerBureau, 'type' => DataType::TYPE_STRING],
                    ['value' => $confidentiality, 'type' => DataType::TYPE_STRING],
                    ['value' => $decree->effective_validity_label, 'type' => DataType::TYPE_STRING],
                    ['value' => DecreeStatus::approvalLabel($decree->approval_status), 'type' => DataType::TYPE_STRING],
                    ['value' => $attachmentCount, 'type' => DataType::TYPE_NUMERIC],
                ];

                $this->renderDataRow($sheet, $rowIndex, $values, $columns, $index % 2 === 1);
                $rowIndex++;
            }
        }

        $this->finalizeSheetLayout($sheet, $columns, max($rowIndex - 1, 5));
    }

    /**
     * Buat objek Spreadsheet baru dengan metadata standar.
     */
    private function createSpreadsheet(string $documentTitle): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator((string) config('app.name', 'Sistem Repositori'))
            ->setTitle($documentTitle)
            ->setSubject($documentTitle);

        $spreadsheet->getDefaultStyle()->getFont()
            ->setName('Calibri')
            ->setSize(10);

        return $spreadsheet;
    }

    /**
     * Isi worksheet Surat Masuk.
     *
     * @param  Collection<int, IncomingMail>  $mails
     * @param  array<string, mixed>  $meta
     */
    private function populateIncomingSheet(Worksheet $sheet, Collection $mails, array $meta): void
    {
        $sheet->setTitle('Surat Masuk');

        $columns = [
            ['header' => 'No.', 'width' => 6, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'No. Tanda Terima', 'width' => 20, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => false],
            ['header' => 'Nomor Surat', 'width' => 24, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => false],
            ['header' => 'Tanggal Masuk', 'width' => 15, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'Dari (Pengirim)', 'width' => 26, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Kepada', 'width' => 26, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Status', 'width' => 16, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => true],
            ['header' => 'Progres', 'width' => 18, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'Perihal', 'width' => 38, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Tanggal Keluar', 'width' => 15, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'Catatan Disposisi', 'width' => 34, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Catatan Internal', 'width' => 30, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Penerima Pengembalian & Detail TTD', 'width' => 42, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Jumlah Lampiran', 'width' => 16, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
        ];

        $title = (string) ($meta['title'] ?? 'LAPORAN DAFTAR SURAT MASUK');
        $subtitle = $this->buildSubtitle($mails->count(), $meta);

        $this->renderHeaderBlock($sheet, $title, $subtitle, $columns);

        $rowIndex = 5;
        if ($mails->isEmpty()) {
            $this->renderEmptyRow($sheet, $rowIndex, count($columns));
        } else {
            foreach ($mails->values() as $index => $mail) {
                $values = [
                    ['value' => $index + 1, 'type' => DataType::TYPE_NUMERIC],
                    ['value' => $this->textOrDash($mail->receipt_number), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->mail_number), 'type' => DataType::TYPE_STRING],
                    ['value' => $mail->received_date ? $mail->received_date->format('d/m/Y') : '-', 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->sender), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->recipient), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->status), 'type' => DataType::TYPE_STRING],
                    ['value' => IncomingMailStatus::label($mail->progress) ?: '-', 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->subject), 'type' => DataType::TYPE_STRING],
                    ['value' => $mail->outgoing_date ? $mail->outgoing_date->format('d/m/Y') : '-', 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->disposition_note), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->notes), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->formatIncomingRecipients($mail), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->countIncomingAttachments($mail), 'type' => DataType::TYPE_NUMERIC],
                ];

                $this->renderDataRow($sheet, $rowIndex, $values, $columns, $index % 2 === 1);
                $rowIndex++;
            }
        }

        $this->finalizeSheetLayout($sheet, $columns, max($rowIndex - 1, 5));
    }

    /**
     * Isi worksheet Surat Keluar.
     *
     * @param  Collection<int, OutgoingMail>  $mails
     * @param  array<string, mixed>  $meta
     */
    private function populateOutgoingSheet(Worksheet $sheet, Collection $mails, array $meta): void
    {
        $sheet->setTitle('Surat Keluar');

        $columns = [
            ['header' => 'No.', 'width' => 6, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'Nomor Surat', 'width' => 24, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => false],
            ['header' => 'Tanggal Dibuat', 'width' => 18, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'Perihal / Subjek', 'width' => 40, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Penerima', 'width' => 28, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Pembuat', 'width' => 22, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Status', 'width' => 16, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => true],
            ['header' => 'Progres', 'width' => 20, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
            ['header' => 'Catatan Disposisi', 'width' => 34, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Penerima & Detail TTD', 'width' => 42, 'align' => Alignment::HORIZONTAL_LEFT, 'wrap' => true],
            ['header' => 'Jumlah Lampiran', 'width' => 16, 'align' => Alignment::HORIZONTAL_CENTER, 'wrap' => false],
        ];

        $title = (string) ($meta['title'] ?? 'LAPORAN DAFTAR SURAT KELUAR');
        $subtitle = $this->buildSubtitle($mails->count(), $meta);

        $this->renderHeaderBlock($sheet, $title, $subtitle, $columns);

        $rowIndex = 5;
        if ($mails->isEmpty()) {
            $this->renderEmptyRow($sheet, $rowIndex, count($columns));
        } else {
            foreach ($mails->values() as $index => $mail) {
                $values = [
                    ['value' => $index + 1, 'type' => DataType::TYPE_NUMERIC],
                    ['value' => $this->textOrDash($mail->mail_number), 'type' => DataType::TYPE_STRING],
                    ['value' => $mail->created_at ? $mail->created_at->format('d/m/Y H:i') : '-', 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->subject), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->recipient), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->creator?->name), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->status), 'type' => DataType::TYPE_STRING],
                    ['value' => OutgoingMailStatus::label($mail->progress) ?: '-', 'type' => DataType::TYPE_STRING],
                    ['value' => $this->textOrDash($mail->disposition_note), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->formatOutgoingRecipients($mail), 'type' => DataType::TYPE_STRING],
                    ['value' => $this->countOutgoingAttachments($mail), 'type' => DataType::TYPE_NUMERIC],
                ];

                $this->renderDataRow($sheet, $rowIndex, $values, $columns, $index % 2 === 1);
                $rowIndex++;
            }
        }

        $this->finalizeSheetLayout($sheet, $columns, max($rowIndex - 1, 5));
    }

    /**
     * Render blok judul, metadata filter, dan header kolom pada baris 1-4.
     *
     * @param  array<int, array{header: string, width: int, align: string, wrap: bool}>  $columns
     */
    private function renderHeaderBlock(Worksheet $sheet, string $title, string $subtitle, array $columns): void
    {
        $lastCol = Coordinate::stringFromColumnIndex(count($columns));

        // Baris 1: Judul Laporan
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValueExplicit('A1', $title, DataType::TYPE_STRING);
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => self::TITLE_COLOR],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        // Baris 2: Metadata (Periode, Filter, Total, Waktu Cetak)
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValueExplicit('A2', $subtitle, DataType::TYPE_STRING);
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => [
                'italic' => true,
                'size' => 9.5,
                'color' => ['rgb' => self::SUBTITLE_COLOR],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(18);

        // Baris 3: Spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Baris 4: Table Headers
        foreach ($columns as $idx => $col) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValueExplicit("{$colLetter}4", $col['header'], DataType::TYPE_STRING);
        }

        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::HEADER_BG],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::HEADER_BG],
                ],
            ],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(28);
    }

    /**
     * Render satu baris data lengkap dengan proteksi formula injection dan style rapi.
     *
     * @param  array<int, array{value: int|float|string, type: string}>  $values
     * @param  array<int, array{header: string, width: int, align: string, wrap: bool}>  $columns
     */
    private function renderDataRow(Worksheet $sheet, int $rowIndex, array $values, array $columns, bool $isStriped): void
    {
        $lastCol = Coordinate::stringFromColumnIndex(count($columns));

        foreach ($values as $idx => $cell) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $coord = "{$colLetter}{$rowIndex}";

            if ($cell['type'] === DataType::TYPE_NUMERIC) {
                $sheet->setCellValueExplicit($coord, $cell['value'], DataType::TYPE_NUMERIC);
            } else {
                $strValue = (string) $cell['value'];
                $sheet->setCellValueExplicit($coord, $strValue, DataType::TYPE_STRING);

                if ($this->startsWithFormulaTrigger($strValue)) {
                    $sheet->getStyle($coord)->setQuotePrefix(true);
                }
            }

            $sheet->getStyle($coord)->getAlignment()
                ->setHorizontal($columns[$idx]['align'])
                ->setVertical(Alignment::VERTICAL_TOP)
                ->setWrapText($columns[$idx]['wrap']);
        }

        $rowStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::BORDER_COLOR],
                ],
            ],
        ];

        if ($isStriped) {
            $rowStyle['fill'] = [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::ZEBRA_BG],
            ];
        }

        $sheet->getStyle("A{$rowIndex}:{$lastCol}{$rowIndex}")->applyFromArray($rowStyle);
        $sheet->getRowDimension($rowIndex)->setRowHeight(-1);
    }

    /**
     * Render pesan jika tidak ada data yang sesuai filter.
     */
    private function renderEmptyRow(Worksheet $sheet, int $rowIndex, int $columnCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($columnCount);
        $sheet->mergeCells("A{$rowIndex}:{$lastCol}{$rowIndex}");
        $sheet->setCellValueExplicit(
            "A{$rowIndex}",
            'Tidak ada data dokumen pada rentang tanggal dan filter yang dipilih.',
            DataType::TYPE_STRING
        );
        $sheet->getStyle("A{$rowIndex}:{$lastCol}{$rowIndex}")->applyFromArray([
            'font' => [
                'italic' => true,
                'color' => ['rgb' => self::MUTED_COLOR],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::BORDER_COLOR],
                ],
            ],
        ]);
        $sheet->getRowDimension($rowIndex)->setRowHeight(26);
    }

    /**
     * Terapkan lebar kolom, freeze pane, autofilter, dan pengaturan cetak Landscape A4.
     *
     * @param  array<int, array{header: string, width: int, align: string, wrap: bool}>  $columns
     */
    private function finalizeSheetLayout(Worksheet $sheet, array $columns, int $lastRow): void
    {
        $lastCol = Coordinate::stringFromColumnIndex(count($columns));

        foreach ($columns as $idx => $col) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->getColumnDimension($colLetter)->setWidth($col['width']);
        }

        $sheet->freezePane('A5');
        $sheet->setAutoFilter("A4:{$lastCol}{$lastRow}");

        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(1, 4);
        $sheet->setShowGridlines(true);
    }

    /**
     * Format daftar penerima pengembalian & detail TTD untuk Surat Masuk.
     */
    private function formatIncomingRecipients(IncomingMail $mail): string
    {
        $recipients = $mail->relationLoaded('returnRecipients')
            ? $mail->returnRecipients
            : $mail->returnRecipients()->orderBy('sort_order')->get();

        if ($recipients->isEmpty()) {
            $legacyDisposition = $mail->relationLoaded('dispositionRecipients')
                ? $mail->dispositionRecipients
                : $mail->dispositionRecipients()->orderBy('sort_order')->get();

            if ($legacyDisposition->isNotEmpty()) {
                $recipients = $legacyDisposition;
            }
        }

        if ($recipients->isEmpty()) {
            return $this->textOrDash($mail->recipient_name);
        }

        return $this->formatRecipientLines($recipients);
    }

    /**
     * Format daftar penerima & detail TTD untuk Surat Keluar.
     */
    private function formatOutgoingRecipients(OutgoingMail $mail): string
    {
        $recipients = $mail->relationLoaded('returnRecipients')
            ? $mail->returnRecipients->sortBy('sort_order')->values()
            : $mail->returnRecipients()->orderBy('sort_order')->get();

        if ($recipients->isEmpty()) {
            return '-';
        }

        return $this->formatRecipientLines($recipients);
    }

    /**
     * Format koleksi penerima menjadi daftar bernomor multi-baris lengkap dengan waktu TTD.
     *
     * @param  Collection<int, mixed>  $recipients
     */
    private function formatRecipientLines(Collection $recipients): string
    {
        $lines = [];
        foreach ($recipients->values() as $idx => $recipient) {
            $number = $idx + 1;
            $name = trim((string) ($recipient->recipient_name ?? '')) ?: '-';
            $signer = trim((string) ($recipient->signer_name ?? ''));
            $hasSig = filled($recipient->signature_path);
            $signedAt = $recipient->signed_at ? $recipient->signed_at->format('d/m/Y H:i') : null;

            $statusText = $hasSig
                ? ($signedAt ? "Sudah TTD: {$signedAt}" : 'Sudah TTD')
                : 'Belum TTD';

            $signerText = $signer !== '' ? "Penandatangan: {$signer}" : 'Penandatangan: -';
            $lines[] = "{$number}. {$name} — {$signerText} ({$statusText})";
        }

        return implode("\n", $lines);
    }

    /**
     * Hitung jumlah berkas lampiran unik (modern + legacy) untuk Surat Masuk tanpa menyentuh disk.
     */
    private function countIncomingAttachments(IncomingMail $mail): int
    {
        $attachments = $mail->relationLoaded('attachments')
            ? $mail->attachments
            : $mail->attachments()->get(['file_path']);

        $existingPaths = $attachments->pluck('file_path')->filter()->all();
        $count = $attachments->count();

        if (filled($mail->document_photo_path) && ! in_array($mail->document_photo_path, $existingPaths, true)) {
            $count++;
            $existingPaths[] = $mail->document_photo_path;
        }

        if (filled($mail->file_path) && ! in_array($mail->file_path, $existingPaths, true)) {
            $count++;
        }

        return $count;
    }

    /**
     * Hitung jumlah berkas lampiran unik (modern + legacy) untuk Surat Keluar tanpa menyentuh disk.
     */
    private function countOutgoingAttachments(OutgoingMail $mail): int
    {
        $attachments = $mail->relationLoaded('attachments')
            ? $mail->attachments
            : $mail->attachments()->get(['file_path']);

        $existingPaths = $attachments->pluck('file_path')->filter()->all();
        $count = $attachments->count();

        if (filled($mail->file_path) && ! in_array($mail->file_path, $existingPaths, true)) {
            $count++;
        }

        return $count;
    }

    /**
     * Bangun subtitle metadata laporan.
     *
     * @param  array<string, mixed>  $meta
     */
    private function buildSubtitle(int $totalCount, array $meta): string
    {
        $parts = [];

        $period = trim((string) ($meta['period_label'] ?? ''));
        $parts[] = 'Periode: '.($period !== '' ? $period : 'Semua Tanggal');

        $filters = trim((string) ($meta['filter_summary'] ?? ''));
        if ($filters !== '') {
            $parts[] = 'Filter: '.$filters;
        }

        $parts[] = "Total: {$totalCount} dokumen";
        $parts[] = 'Diekspor: '.now()->format('d/m/Y H:i');

        return implode('  |  ', $parts);
    }

    /**
     * Bangun nama file .xlsx yang deskriptif dan aman.
     *
     * @param  array<string, mixed>  $meta
     */
    private function buildFilename(string $prefix, array $meta): string
    {
        $dateFrom = trim((string) ($meta['date_from'] ?? ''));
        $dateTo = trim((string) ($meta['date_to'] ?? ''));
        $month = trim((string) ($meta['month'] ?? ''));

        if ($dateFrom !== '' && $dateTo !== '') {
            return "{$prefix}_{$dateFrom}_sd_{$dateTo}.xlsx";
        }

        if ($dateFrom !== '') {
            return "{$prefix}_mulai_{$dateFrom}.xlsx";
        }

        if ($dateTo !== '') {
            return "{$prefix}_sampai_{$dateTo}.xlsx";
        }

        if ($month !== '') {
            return "{$prefix}_{$month}.xlsx";
        }

        return "{$prefix}_semua_".now()->format('Y-m-d_His').'.xlsx';
    }

    /**
     * Deteksi karakter pemicu formula Excel agar aman dari Formula Injection.
     */
    private function startsWithFormulaTrigger(string $value): bool
    {
        if ($value === '' || $value === '-') {
            return false;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true);
    }

    private function textOrDash(?string $value): string
    {
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : '-';
    }

    /**
     * Stream file Spreadsheet (.xlsx) ke browser.
     */
    private function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
        ]);
    }
}
