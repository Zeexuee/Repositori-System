<?php

declare(strict_types=1);

use App\Support\DecreeStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decrees', function (Blueprint $table) {
            $table->string('submission_type', 30)
                ->default(DecreeStatus::SUBMISSION_SIGNED_UPLOAD)
                ->after('mime_type')
                ->index();
        });

        DB::table('decrees')
            ->whereIn('approval_status', [
                DecreeStatus::APPROVAL_PENDING,
                DecreeStatus::APPROVAL_NEEDS_REVISION,
            ])
            ->update(['submission_type' => DecreeStatus::SUBMISSION_NEW_PROPOSAL]);
    }

    public function down(): void
    {
        Schema::table('decrees', function (Blueprint $table) {
            $table->dropIndex(['submission_type']);
            $table->dropColumn('submission_type');
        });
    }
};
