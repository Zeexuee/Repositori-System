<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\BroadcastMail;
use App\Models\BroadcastEmail;
use App\Models\Bureau;
use App\Models\Decree;
use App\Models\DecreeAttachment;
use App\Models\DecreeHistory;
use App\Models\IncomingMail;
use App\Models\OutgoingMail;
use App\Models\User;
use App\Support\DecreeStatus;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class S3StorageMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => $roleName]));

        return $user;
    }

    public function test_incoming_mail_upload_download_inline_and_delete_works_on_s3_disk(): void
    {
        Storage::fake('s3');
        Storage::fake('local');
        Config::set('filesystems.documents_disk', 's3');

        $staff = $this->userWithRole(Roles::STAFF);
        $file = UploadedFile::fake()->create('surat-masuk.pdf', 120, 'application/pdf');
        $pngBase64 = 'data:image/png;base64,'.base64_encode(
            (string) UploadedFile::fake()->image('ttd.png', 20, 20)->get()
        );

        $response = $this->actingAs($staff)->post(route('incoming-mails.store'), [
            'sender' => 'Divisi Akademik',
            'received_date' => '2026-11-26',
            'receipt_signature' => $pngBase64,
            'documents' => [
                [
                    'mail_number' => 'SM-S3-001',
                    'subject' => 'Uji Simpan S3',
                    'recipient' => 'Rektorat',
                    'files' => [$file],
                ],
            ],
        ]);

        $response->assertRedirect(route('incoming-mails.index'));

        $mail = IncomingMail::firstOrFail();
        $attachment = $mail->attachments()->firstOrFail();

        Storage::disk('s3')->assertExists($attachment->file_path);
        Storage::disk('s3')->assertExists((string) $mail->receipt_signature_path);
        Storage::disk('local')->assertMissing($attachment->file_path);

        // Download and inline preview stream from S3 disk
        $this->actingAs($staff)
            ->get(route('document.download', ['path' => $attachment->file_path]))
            ->assertOk()
            ->assertDownload();

        $this->actingAs($staff)
            ->get(route('document.download', ['path' => $attachment->file_path, 'inline' => 1]))
            ->assertOk();

        // Legacy formatted attachment size lookup works on S3
        $formatted = $mail->formattedAttachments();
        $this->assertNotEmpty($formatted);

        // Delete attachment removes it from S3
        $this->actingAs($staff)
            ->deleteJson(route('incoming-mails.attachments.destroy', [$mail, $attachment]))
            ->assertOk();

        Storage::disk('s3')->assertMissing($attachment->file_path);
    }

    public function test_document_download_falls_back_to_local_when_s3_is_active_before_migration(): void
    {
        Storage::fake('s3');
        Storage::fake('local');

        Storage::disk('local')->put('outgoing-mails/legacy-belum-migrasi.pdf', 'konten-lama');
        $mail = OutgoingMail::create([
            'mail_number' => 'SK-FALLBACK-01',
            'subject' => 'Surat Lama',
            'recipient' => 'Biro Keuangan',
            'file_path' => 'outgoing-mails/legacy-belum-migrasi.pdf',
            'created_by' => $this->userWithRole(Roles::STAFF)->id,
        ]);

        Config::set('filesystems.documents_disk', 's3');

        $staff = $this->userWithRole(Roles::STAFF);

        $this->actingAs($staff)
            ->get(route('document.download', ['path' => $mail->file_path, 'inline' => 1]))
            ->assertOk();

        $formatted = $mail->formattedAttachments();
        $this->assertSame(strlen('konten-lama'), $formatted->first()['file_size']);
    }

    public function test_broadcast_email_attachment_stores_and_downloads_on_s3_disk(): void
    {
        Storage::fake('s3');
        Storage::fake('public');
        Mail::fake();
        Config::set('filesystems.broadcast_disk', 's3');

        $master = $this->userWithRole(Roles::MASTER);
        $attachment = UploadedFile::fake()->create('edaran.pdf', 80, 'application/pdf');

        $response = $this->actingAs($master)->post(route('broadcast-emails.send'), [
            'recipients' => 'tujuan@example.com',
            'subject' => 'Broadcast Uji S3',
            'body' => 'Isi pesan broadcast untuk pengujian lampiran S3.',
            'attachments' => [$attachment],
        ]);

        $response->assertRedirect(route('broadcast-emails.index'));

        Mail::assertSent(BroadcastMail::class, function (BroadcastMail $mailable): bool {
            return count($mailable->attachments()) === 1;
        });

        $broadcast = BroadcastEmail::firstOrFail();
        $storedPath = $broadcast->attachments[0]['path'] ?? '';

        $this->assertNotSame('', $storedPath);
        Storage::disk('s3')->assertExists($storedPath);
        Storage::disk('public')->assertMissing($storedPath);

        $this->actingAs($master)
            ->get(route('broadcast-emails.download-attachment', [$broadcast, 0]))
            ->assertOk()
            ->assertDownload('edaran.pdf');
    }

    public function test_storage_migrate_s3_command_migrates_local_and_broadcast_files_safely(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake('s3');

        $user = $this->userWithRole(Roles::MASTER);

        Storage::disk('local')->put('incoming-mails/masuk.pdf', 'isi-masuk');
        Storage::disk('local')->put('incoming-mails/return-signatures/ttd-retur.png', 'isi-ttd');
        Storage::disk('local')->put('outgoing-mails/keluar.pdf', 'isi-keluar');
        Storage::disk('local')->put('decrees/sk-aktif.pdf', 'isi-sk-aktif');
        Storage::disk('local')->put('decrees/attachments/lampiran-sk.pdf', 'isi-lampiran-sk');
        Storage::disk('local')->put('decrees/sk-revisi-lama.pdf', 'isi-sk-lama');
        Storage::disk('local')->put('decrees/sk-trashed.pdf', 'isi-sk-trashed');
        Storage::disk('public')->put('broadcast_attachments/1/lampiran.pdf', 'isi-broadcast');

        $incoming = IncomingMail::create([
            'mail_number' => 'SM-MIG-01',
            'received_date' => '2026-11-26 10:00:00',
            'sender' => 'Unit TI',
            'recipient' => 'Rektorat',
            'subject' => 'Migrasi S3',
            'file_path' => 'incoming-mails/masuk.pdf',
        ]);
        $incoming->returnRecipients()->create([
            'recipient_name' => 'Rektorat',
            'signer_name' => 'Master',
            'signature_path' => 'incoming-mails/return-signatures/ttd-retur.png',
            'signed_at' => now(),
            'sort_order' => 0,
            'created_by' => $user->id,
        ]);

        OutgoingMail::create([
            'mail_number' => 'SK-MIG-01',
            'subject' => 'Migrasi Keluar',
            'recipient' => 'Dekanat',
            'file_path' => 'outgoing-mails/keluar.pdf',
            'created_by' => $user->id,
        ]);

        $bureau = Bureau::create([
            'name' => 'Biro Akademik',
            'code' => 'BAK',
            'is_active' => true,
        ]);

        $decree = Decree::create([
            'decree_number' => '010/SK-REK/XII/2026',
            'title' => 'SK Uji Migrasi S3',
            'category' => 'SK Akademik',
            'issued_date' => '2026-12-01',
            'file_path' => 'decrees/sk-aktif.pdf',
            'file_name' => 'sk-aktif.pdf',
            'file_size' => 12,
            'mime_type' => 'application/pdf',
            'approval_status' => DecreeStatus::APPROVAL_APPROVED,
            'validity_status' => DecreeStatus::VALIDITY_ACTIVE,
            'owner_bureau_id' => $bureau->id,
            'created_by' => $user->id,
        ]);

        DecreeAttachment::create([
            'decree_id' => $decree->id,
            'file_path' => 'decrees/attachments/lampiran-sk.pdf',
            'file_name' => 'lampiran-sk.pdf',
            'file_size' => 15,
            'mime_type' => 'application/pdf',
            'uploaded_by' => $user->id,
        ]);

        DecreeHistory::create([
            'decree_id' => $decree->id,
            'user_id' => $user->id,
            'action' => DecreeStatus::ACTION_UPDATED,
            'previous_file_path' => 'decrees/sk-revisi-lama.pdf',
            'previous_file_name' => 'sk-revisi-lama.pdf',
        ]);

        $trashedDecree = Decree::create([
            'decree_number' => '011/SK-REK/XII/2026',
            'title' => 'SK Trashed Uji Migrasi S3',
            'category' => 'SK Akademik',
            'issued_date' => '2026-12-02',
            'file_path' => 'decrees/sk-trashed.pdf',
            'file_name' => 'sk-trashed.pdf',
            'file_size' => 14,
            'mime_type' => 'application/pdf',
            'approval_status' => DecreeStatus::APPROVAL_PENDING,
            'validity_status' => DecreeStatus::VALIDITY_ACTIVE,
            'owner_bureau_id' => $bureau->id,
            'created_by' => $user->id,
        ]);
        $trashedDecree->delete();

        BroadcastEmail::create([
            'user_id' => $user->id,
            'subject' => 'Lampiran Migrasi',
            'body' => 'Body broadcast uji migrasi.',
            'target_audience' => 'Custom',
            'recipient_count' => 1,
            'attachments' => [
                [
                    'name' => 'lampiran.pdf',
                    'path' => 'broadcast_attachments/1/lampiran.pdf',
                    'size' => 13,
                    'mime' => 'application/pdf',
                ],
            ],
        ]);

        // Dry run must not write anything to S3
        $this->artisan('storage:migrate-s3', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('s3')->assertMissing('incoming-mails/masuk.pdf');
        Storage::disk('s3')->assertMissing('decrees/sk-aktif.pdf');

        // Real migration copies all files while keeping local originals
        $this->artisan('storage:migrate-s3')->assertSuccessful();
        Storage::disk('s3')->assertExists('incoming-mails/masuk.pdf');
        Storage::disk('s3')->assertExists('incoming-mails/return-signatures/ttd-retur.png');
        Storage::disk('s3')->assertExists('outgoing-mails/keluar.pdf');
        Storage::disk('s3')->assertExists('decrees/sk-aktif.pdf');
        Storage::disk('s3')->assertExists('decrees/attachments/lampiran-sk.pdf');
        Storage::disk('s3')->assertExists('decrees/sk-revisi-lama.pdf');
        Storage::disk('s3')->assertExists('decrees/sk-trashed.pdf');
        Storage::disk('s3')->assertExists('broadcast_attachments/1/lampiran.pdf');
        Storage::disk('local')->assertExists('incoming-mails/masuk.pdf');
        Storage::disk('local')->assertExists('decrees/sk-aktif.pdf');
        Storage::disk('public')->assertExists('broadcast_attachments/1/lampiran.pdf');

        // Delete-local cleans local copies only after confirming files exist on S3
        $this->artisan('storage:migrate-s3', ['--delete-local' => true])->assertSuccessful();
        Storage::disk('s3')->assertExists('incoming-mails/masuk.pdf');
        Storage::disk('s3')->assertExists('decrees/sk-aktif.pdf');
        Storage::disk('s3')->assertExists('decrees/attachments/lampiran-sk.pdf');
        Storage::disk('s3')->assertExists('decrees/sk-revisi-lama.pdf');
        Storage::disk('s3')->assertExists('decrees/sk-trashed.pdf');
        Storage::disk('local')->assertMissing('incoming-mails/masuk.pdf');
        Storage::disk('local')->assertMissing('incoming-mails/return-signatures/ttd-retur.png');
        Storage::disk('local')->assertMissing('outgoing-mails/keluar.pdf');
        Storage::disk('local')->assertMissing('decrees/sk-aktif.pdf');
        Storage::disk('local')->assertMissing('decrees/attachments/lampiran-sk.pdf');
        Storage::disk('local')->assertMissing('decrees/sk-revisi-lama.pdf');
        Storage::disk('local')->assertMissing('decrees/sk-trashed.pdf');
        Storage::disk('public')->assertMissing('broadcast_attachments/1/lampiran.pdf');
    }

    public function test_decree_upload_download_and_public_api_streaming_work_on_s3_disk(): void
    {
        Storage::fake('s3');
        Storage::fake('local');
        Config::set('filesystems.documents_disk', 's3');
        Config::set('decree_api.keys', ['sk_test_key_s3']);

        $staff = $this->userWithRole(Roles::STAFF);
        $bureau = Bureau::create([
            'name' => 'Biro Hukum',
            'code' => 'BH',
            'is_active' => true,
        ]);

        $mainFile = UploadedFile::fake()->create('sk-rektor.pdf', 150, 'application/pdf');
        $attachmentFile = UploadedFile::fake()->create('lampiran-sk.pdf', 60, 'application/pdf');

        $response = $this->actingAs($staff)->post(route('decrees.store'), [
            'decree_number' => '099/SK-REK/XII/2026',
            'title' => 'SK Pengujian S3',
            'category' => 'SK Akademik',
            'issued_date' => '2026-12-10',
            'owner_bureau_id' => $bureau->id,
            'file' => $mainFile,
            'attachments' => [$attachmentFile],
        ]);

        $decree = Decree::firstOrFail();
        $attachment = $decree->attachments()->firstOrFail();
        $response->assertRedirect(route('decrees.show', $decree));

        Storage::disk('s3')->assertExists($decree->file_path);
        Storage::disk('s3')->assertExists($attachment->file_path);
        Storage::disk('local')->assertMissing($decree->file_path);

        // Internal web download & inline preview stream from S3
        $this->actingAs($staff)
            ->get(route('document.download', ['path' => $decree->file_path]))
            ->assertOk()
            ->assertDownload();

        $this->actingAs($staff)
            ->get(route('document.download', ['path' => $attachment->file_path, 'inline' => 1]))
            ->assertOk();

        // Approve decree so public REST API v1 exposes and streams it from S3
        $decree->update([
            'approval_status' => DecreeStatus::APPROVAL_APPROVED,
            'validity_status' => DecreeStatus::VALIDITY_ACTIVE,
            'is_confidential' => false,
        ]);

        $this->withHeaders(['X-API-Key' => 'sk_test_key_s3'])
            ->get(route('api.v1.decrees.file', $decree))
            ->assertOk();

        $this->withHeaders(['X-API-Key' => 'sk_test_key_s3'])
            ->get(route('api.v1.decrees.attachments.file', [$decree, $attachment]))
            ->assertOk();
    }
}
