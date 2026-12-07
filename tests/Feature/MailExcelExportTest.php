<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\IncomingMail;
use App\Models\OutgoingMail;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MailExcelExportTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName = Roles::STAFF): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function loadSpreadsheetFromResponse(string $binaryContent): Spreadsheet
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        $this->assertNotFalse($tempPath);
        file_put_contents($tempPath, $binaryContent);

        try {
            return IOFactory::load($tempPath);
        } finally {
            @unlink($tempPath);
        }
    }

    public function test_staff_and_master_can_export_incoming_mails_with_all_columns_and_date_range(): void
    {
        $staff = $this->createUserWithRole(Roles::STAFF);
        $master = $this->createUserWithRole(Roles::MASTER);

        $inRange = IncomingMail::create([
            'receipt_number' => 'TT-2026-001',
            'mail_number' => '001/SM/XII/2026',
            'received_date' => '2026-12-10',
            'outgoing_date' => '2026-12-12',
            'sender' => 'Biro Hukum',
            'recipient' => 'Direktur Utama',
            'status' => 'Penting',
            'progress' => 'RETURN',
            'subject' => 'Permohonan Review Kontrak',
            'disposition_note' => 'Segera tindaklanjuti sebelum akhir pekan',
            'notes' => 'Catatan internal pengarsipan',
            'file_path' => 'incoming-mails/legacy-scan.pdf',
            'document_photo_path' => 'incoming-mails/legacy-photo.jpg',
        ]);

        $inRange->attachments()->create([
            'file_path' => 'incoming-mails/attachments/lampiran-1.pdf',
            'file_name' => 'lampiran-1.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
        ]);
        // Duplikat path legacy agar dipastikan tidak terhitung ganda
        $inRange->attachments()->create([
            'file_path' => 'incoming-mails/legacy-scan.pdf',
            'file_name' => 'legacy-scan.pdf',
            'file_size' => 2048,
            'mime_type' => 'application/pdf',
        ]);

        $inRange->returnRecipients()->create([
            'recipient_name' => 'Biro Hukum',
            'signer_name' => 'Andi Wijaya',
            'signature_path' => 'signatures/andi.png',
            'signed_at' => '2026-12-12 10:30:00',
            'sort_order' => 0,
        ]);
        $inRange->returnRecipients()->create([
            'recipient_name' => 'Divisi Keuangan',
            'signer_name' => null,
            'signature_path' => null,
            'signed_at' => null,
            'sort_order' => 1,
        ]);

        // Di luar rentang tanggal
        IncomingMail::create([
            'mail_number' => '002/SM/XI/2026',
            'received_date' => '2026-11-05',
            'sender' => 'Biro Umum',
            'recipient' => 'Sekretariat',
            'progress' => 'RECEIVE',
            'subject' => 'Surat Bulan Lalu',
        ]);

        // Draft di dalam rentang tanggal (default tidak ikut diekspor)
        IncomingMail::create([
            'mail_number' => '003/SM/DRAFT/2026',
            'received_date' => '2026-12-11',
            'sender' => 'Biro Perencanaan',
            'recipient' => 'Direktur',
            'progress' => 'DRAFT',
            'subject' => 'Draft Surat',
        ]);

        // Verifikasi Staff bisa export
        $response = $this->actingAs($staff)->get(route('incoming-mails.export', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
        ]));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
        $this->assertStringContainsString(
            'surat-masuk_2026-12-01_sd_2026-12-31.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        $spreadsheet = $this->loadSpreadsheetFromResponse($response->streamedContent());
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('Surat Masuk', $sheet->getTitle());
        $this->assertSame('No.', $sheet->getCell('A4')->getValue());
        $this->assertSame('No. Tanda Terima', $sheet->getCell('B4')->getValue());
        $this->assertSame('Nomor Surat', $sheet->getCell('C4')->getValue());
        $this->assertSame('Catatan Internal', $sheet->getCell('L4')->getValue());
        $this->assertSame('Penerima Pengembalian & Detail TTD', $sheet->getCell('M4')->getValue());
        $this->assertSame('Jumlah Lampiran', $sheet->getCell('N4')->getValue());

        // Hanya 1 baris data (baris 5) yang masuk rentang & non-draft
        $this->assertSame(1, (int) $sheet->getCell('A5')->getValue());
        $this->assertSame('TT-2026-001', $sheet->getCell('B5')->getValue());
        $this->assertSame('001/SM/XII/2026', $sheet->getCell('C5')->getValue());
        $this->assertSame('10/12/2026', $sheet->getCell('D5')->getValue());
        $this->assertSame('Biro Hukum', $sheet->getCell('E5')->getValue());
        $this->assertSame('Direktur Utama', $sheet->getCell('F5')->getValue());
        $this->assertSame('Penting', $sheet->getCell('G5')->getValue());
        $this->assertSame('RETURN', $sheet->getCell('H5')->getValue());
        $this->assertSame('Permohonan Review Kontrak', $sheet->getCell('I5')->getValue());
        $this->assertSame('12/12/2026', $sheet->getCell('J5')->getValue());
        $this->assertSame('Segera tindaklanjuti sebelum akhir pekan', $sheet->getCell('K5')->getValue());
        $this->assertSame('Catatan internal pengarsipan', $sheet->getCell('L5')->getValue());

        $recipientsText = (string) $sheet->getCell('M5')->getValue();
        $this->assertStringContainsString('1. Biro Hukum — Penandatangan: Andi Wijaya (Sudah TTD: 12/12/2026 10:30)', $recipientsText);
        $this->assertStringContainsString('2. Divisi Keuangan — Penandatangan: - (Belum TTD)', $recipientsText);

        // 2 attachment di tabel + 1 legacy photo (legacy-scan.pdf tidak dihitung ganda) = 3
        $this->assertSame(3, (int) $sheet->getCell('N5')->getValue());
        $this->assertNull($sheet->getCell('C6')->getValue());

        // Verifikasi Master juga bisa export termasuk draft saat progress=ALL_WITH_DRAFT
        $masterResponse = $this->actingAs($master)->get(route('incoming-mails.export', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
            'progress' => 'ALL_WITH_DRAFT',
        ]));
        $masterResponse->assertOk();

        $masterSheet = $this->loadSpreadsheetFromResponse($masterResponse->streamedContent())->getActiveSheet();
        $this->assertNotNull($masterSheet->getCell('C5')->getValue());
        $this->assertNotNull($masterSheet->getCell('C6')->getValue());
    }

    public function test_incoming_export_protects_against_excel_formula_injection(): void
    {
        $staff = $this->createUserWithRole(Roles::STAFF);

        IncomingMail::create([
            'mail_number' => '=CMD|"/C calc"!A0',
            'received_date' => '2026-12-10',
            'sender' => '+SUM(1,2)',
            'recipient' => 'Direksi',
            'progress' => 'RECEIVE',
            'subject' => '@HYPERLINK("http://evil.test")',
        ]);

        $response = $this->actingAs($staff)->get(route('incoming-mails.export'));
        $response->assertOk();

        $sheet = $this->loadSpreadsheetFromResponse($response->streamedContent())->getActiveSheet();

        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C5')->getDataType());
        $this->assertTrue($sheet->getStyle('C5')->getQuotePrefix());
        $this->assertTrue($sheet->getStyle('E5')->getQuotePrefix());
        $this->assertTrue($sheet->getStyle('I5')->getQuotePrefix());
    }

    public function test_outgoing_mails_export_filters_by_date_range_and_includes_details(): void
    {
        $staff = $this->createUserWithRole(Roles::STAFF);

        $inRange = OutgoingMail::create([
            'mail_number' => 'SK-010/XII/2026',
            'subject' => 'Undangan Rapat Evaluasi Tahunan',
            'recipient' => 'Kepala Divisi Operasional',
            'created_by' => $staff->id,
            'status' => 'Segera',
            'progress' => 'RECEIVE',
            'disposition_note' => 'Mohon hadir tepat waktu',
            'file_path' => 'outgoing-mails/undangan.pdf',
            'created_at' => '2026-12-15 09:15:00',
        ]);

        $inRange->returnRecipients()->create([
            'recipient_name' => 'Kepala Divisi Operasional',
            'signer_name' => 'Rina Kusuma',
            'signature_path' => 'signatures/rina.png',
            'signed_at' => '2026-12-15 11:00:00',
            'sort_order' => 0,
        ]);

        OutgoingMail::create([
            'mail_number' => 'SK-001/X/2026',
            'subject' => 'Surat Oktober',
            'recipient' => 'Mitra Lama',
            'created_by' => $staff->id,
            'progress' => 'READY_TO_DELIVERY',
            'created_at' => '2026-10-10 08:00:00',
        ]);

        $response = $this->actingAs($staff)->get(route('outgoing-mails.export', [
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
        ]));

        $response->assertOk();
        $this->assertStringContainsString(
            'surat-keluar_2026-12-01_sd_2026-12-31.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        $sheet = $this->loadSpreadsheetFromResponse($response->streamedContent())->getActiveSheet();

        $this->assertSame('Surat Keluar', $sheet->getTitle());
        $this->assertSame('Nomor Surat', $sheet->getCell('B4')->getValue());
        $this->assertSame('Penerima & Detail TTD', $sheet->getCell('J4')->getValue());
        $this->assertSame('Jumlah Lampiran', $sheet->getCell('K4')->getValue());

        $this->assertSame('SK-010/XII/2026', $sheet->getCell('B5')->getValue());
        $this->assertSame('15/12/2026 09:15', $sheet->getCell('C5')->getValue());
        $this->assertSame('Undangan Rapat Evaluasi Tahunan', $sheet->getCell('D5')->getValue());
        $this->assertSame($staff->name, $sheet->getCell('F5')->getValue());
        $this->assertSame('RECEIVE', $sheet->getCell('H5')->getValue());
        $this->assertSame('Mohon hadir tepat waktu', $sheet->getCell('I5')->getValue());
        $this->assertStringContainsString('1. Kepala Divisi Operasional — Penandatangan: Rina Kusuma (Sudah TTD: 15/12/2026 11:00)', (string) $sheet->getCell('J5')->getValue());
        $this->assertSame(1, (int) $sheet->getCell('K5')->getValue());
        $this->assertNull($sheet->getCell('B6')->getValue());
    }

    public function test_repository_export_generates_two_sheets_and_supports_month_and_scope(): void
    {
        $staff = $this->createUserWithRole(Roles::STAFF);

        IncomingMail::create([
            'mail_number' => 'SM-REP-01',
            'received_date' => '2026-12-05',
            'sender' => 'Instansi A',
            'recipient' => 'Direksi',
            'progress' => 'RECEIVE',
            'subject' => 'Arsip Masuk Desember',
        ]);

        IncomingMail::create([
            'mail_number' => 'SM-REP-OLD',
            'received_date' => '2026-11-05',
            'sender' => 'Instansi B',
            'recipient' => 'Direksi',
            'progress' => 'RECEIVE',
            'subject' => 'Arsip Masuk November',
        ]);

        OutgoingMail::create([
            'mail_number' => 'SK-REP-01',
            'subject' => 'Arsip Keluar Desember',
            'recipient' => 'Mitra A',
            'created_by' => $staff->id,
            'progress' => 'READY_TO_DELIVERY',
            'created_at' => '2026-12-07 14:00:00',
        ]);

        // Export 2 sheet untuk bulan 2026-12
        $response = $this->actingAs($staff)->get(route('repository.export', [
            'month' => '2026-12',
            'scope' => 'all',
        ]));

        $response->assertOk();
        $spreadsheet = $this->loadSpreadsheetFromResponse($response->streamedContent());

        $this->assertSame(2, $spreadsheet->getSheetCount());
        $this->assertSame('Surat Masuk', $spreadsheet->getSheet(0)->getTitle());
        $this->assertSame('Surat Keluar', $spreadsheet->getSheet(1)->getTitle());
        $this->assertSame('SM-REP-01', $spreadsheet->getSheet(0)->getCell('C5')->getValue());
        $this->assertNull($spreadsheet->getSheet(0)->getCell('C6')->getValue());
        $this->assertSame('SK-REP-01', $spreadsheet->getSheet(1)->getCell('B5')->getValue());

        // Export 1 sheet (hanya Surat Keluar)
        $outgoingOnly = $this->actingAs($staff)->get(route('repository.export', [
            'month' => '2026-12',
            'scope' => 'outgoing',
        ]));

        $outgoingOnly->assertOk();
        $singleSpreadsheet = $this->loadSpreadsheetFromResponse($outgoingOnly->streamedContent());
        $this->assertSame(1, $singleSpreadsheet->getSheetCount());
        $this->assertSame('Surat Keluar', $singleSpreadsheet->getSheet(0)->getTitle());
    }

    public function test_export_rejects_invalid_date_range(): void
    {
        $staff = $this->createUserWithRole(Roles::STAFF);

        $this->actingAs($staff)
            ->get(route('incoming-mails.export', [
                'date_from' => '2026-12-31',
                'date_to' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('date_to');

        $this->actingAs($staff)
            ->get(route('outgoing-mails.export', [
                'date_from' => '2026-12-31',
                'date_to' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('date_to');

        $this->actingAs($staff)
            ->get(route('repository.export', [
                'date_from' => '2026-12-31',
                'date_to' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('date_to');
    }

    public function test_all_three_pages_render_export_excel_button_and_modal(): void
    {
        $staff = $this->createUserWithRole(Roles::STAFF);

        $this->actingAs($staff)->get(route('incoming-mails.index'))
            ->assertOk()
            ->assertSee('Export Excel')
            ->assertSee('Export Excel — Surat Masuk')
            ->assertSee('Pilih Cepat Rentang Waktu');

        $this->actingAs($staff)->get(route('outgoing-mails.index'))
            ->assertOk()
            ->assertSee('Export Excel')
            ->assertSee('Export Excel — Surat Keluar')
            ->assertSee('Pilih Cepat Rentang Waktu');

        $this->actingAs($staff)->get(route('repository.index'))
            ->assertOk()
            ->assertSee('Export Excel')
            ->assertSee('Export Excel — Repositori Arsip')
            ->assertSee('Pilihan Sheet Laporan');

        $this->actingAs($staff)->get(route('repository.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Export Excel')
            ->assertSee('Export Excel — Repositori Arsip');
    }
}
