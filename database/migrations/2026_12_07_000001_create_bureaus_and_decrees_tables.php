<?php

declare(strict_types=1);

use App\Support\DecreeStatus;
use App\Support\Roles;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bureaus', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->string('code', 30)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->uuid('bureau_id')->nullable()->after('password');
            $table->foreign('bureau_id')->references('id')->on('bureaus')->nullOnDelete();
        });

        Schema::create('decrees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('decree_number')->index();
            $table->string('title');
            $table->string('category')->index();
            $table->string('signer_official')->nullable();
            $table->date('issued_date')->index();
            $table->date('effective_date')->nullable();
            $table->date('expired_date')->nullable();
            $table->text('summary')->nullable();

            $table->string('file_path');
            $table->string('file_name');
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('mime_type', 100)->nullable();

            $table->string('approval_status', 30)->default(DecreeStatus::APPROVAL_PENDING)->index();
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            $table->string('validity_status', 30)->default(DecreeStatus::VALIDITY_ACTIVE)->index();
            $table->uuid('replaces_decree_id')->nullable()->index();

            $table->boolean('is_confidential')->default(false)->index();
            $table->uuid('owner_bureau_id')->nullable()->index();

            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('owner_bureau_id')->references('id')->on('bureaus')->nullOnDelete();
            $table->foreign('replaces_decree_id')->references('id')->on('decrees')->nullOnDelete();
        });

        Schema::create('decree_allowed_bureaus', function (Blueprint $table) {
            $table->uuid('decree_id');
            $table->uuid('bureau_id');
            $table->timestamps();

            $table->primary(['decree_id', 'bureau_id']);
            $table->foreign('decree_id')->references('id')->on('decrees')->cascadeOnDelete();
            $table->foreign('bureau_id')->references('id')->on('bureaus')->cascadeOnDelete();
        });

        Schema::create('decree_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('decree_id');
            $table->string('file_path');
            $table->string('file_name');
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('decree_id')->references('id')->on('decrees')->cascadeOnDelete();
        });

        Schema::create('decree_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('decree_id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40)->index();
            $table->json('changes')->nullable();
            $table->string('previous_file_path')->nullable();
            $table->string('previous_file_name')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->foreign('decree_id')->references('id')->on('decrees')->cascadeOnDelete();
        });

        // Pastikan role "biro" otomatis tersedia pada tabel Spatie roles saat migrasi dijalankan.
        $rolesTable = config('permission.table_names.roles', 'roles');
        if (Schema::hasTable($rolesTable)) {
            $guard = config('auth.defaults.guard', 'web');
            $exists = DB::table($rolesTable)
                ->where('name', Roles::BIRO)
                ->where('guard_name', $guard)
                ->exists();

            if (! $exists) {
                DB::table($rolesTable)->insert([
                    'name' => Roles::BIRO,
                    'guard_name' => $guard,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('decree_histories');
        Schema::dropIfExists('decree_attachments');
        Schema::dropIfExists('decree_allowed_bureaus');
        Schema::dropIfExists('decrees');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['bureau_id']);
            $table->dropColumn('bureau_id');
        });

        Schema::dropIfExists('bureaus');
    }
};
