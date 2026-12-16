<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreDecreeRequest;
use App\Http\Requests\UpdateDecreeRequest;
use App\Models\Bureau;
use App\Models\Decree;
use App\Models\DecreeAttachment;
use App\Models\DecreeHistory;
use App\Models\User;
use App\Services\MailExcelExportService;
use App\Support\DecreeStatus;
use App\Support\DocumentStorage;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DecreeController extends Controller
{
    /**
     * Halaman utama Repositori SK Kampus.
     *
     * Urutan tab untuk Staf/Direksi: Menunggu Review -> Perlu Revisi -> Katalog SK Terbit.
     * Tab Katalog SK menampilkan kartu ringkasan per Biro & per Tahun, sedangkan daftar SK
     * dari Biro/Tahun yang dipilih dibuka pada halaman terpisah (`decrees.catalog`).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Decree::class);

        /** @var User $user */
        $user = $request->user();
        $isInternal = $user->isInternalUser();

        $allowedTabs = $isInternal
            ? ['pending', 'revision', 'catalog']
            : ['catalog', 'my_submissions'];

        $defaultTab = $isInternal ? 'pending' : 'catalog';
        $tab = (string) $request->query('tab', $defaultTab);
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = $defaultTab;
        }

        $search = trim((string) $request->query('search', ''));
        $year = trim((string) $request->query('year', ''));
        $category = trim((string) $request->query('category', ''));
        $bureauId = trim((string) $request->query('bureau_id', ''));
        $confidentiality = trim((string) $request->query('confidentiality', 'all'));
        $validity = (string) $request->query('validity', 'all');

        $pendingCount = $isInternal ? Decree::pendingReview()->count() : 0;
        $revisionCount = $isInternal ? Decree::where('approval_status', DecreeStatus::APPROVAL_NEEDS_REVISION)->count() : 0;

        $myPendingCount = 0;
        $myRevisionCount = 0;
        if (! $isInternal) {
            $ownBase = Decree::query()->where(function (Builder $q) use ($user): void {
                $q->where('created_by', $user->id);
                if ($user->bureau_id !== null) {
                    $q->orWhere('owner_bureau_id', $user->bureau_id);
                }
            });
            $myPendingCount = (clone $ownBase)->where('approval_status', DecreeStatus::APPROVAL_PENDING)->count();
            $myRevisionCount = (clone $ownBase)->where('approval_status', DecreeStatus::APPROVAL_NEEDS_REVISION)->count();
        }

        $catalogCards = [];
        $decrees = null;
        $categories = [];
        $years = collect();
        $bureaus = collect();

        if ($tab === 'catalog') {
            $catalogCards = $this->buildCatalogCards($user, $search);
        } else {
            $query = Decree::query()->visibleTo($user);

            if ($tab === 'pending' && $isInternal) {
                $query->where('approval_status', DecreeStatus::APPROVAL_PENDING);
            } elseif ($tab === 'revision' && $isInternal) {
                $query->where('approval_status', DecreeStatus::APPROVAL_NEEDS_REVISION);
            } elseif ($tab === 'my_submissions' && ! $isInternal) {
                $query->where(function (Builder $q) use ($user): void {
                    $q->where('created_by', $user->id);
                    if ($user->bureau_id !== null) {
                        $q->orWhere('owner_bureau_id', $user->bureau_id);
                    }
                });

                // Tanpa pencarian, hanya tampilkan pengajuan yang belum di-ACC (Menunggu Review / Perlu Revisi).
                if ($search === '') {
                    $query->where('approval_status', '!=', DecreeStatus::APPROVAL_APPROVED);
                }
            }

            if ($tab === 'my_submissions') {
                $this->applyFilters($query, $search, '', '', '', 'all', 'all');
            } else {
                $this->applyFilters($query, $search, $year, $category, $bureauId, $confidentiality, $validity);
            }

            $decrees = $query->with([
                'ownerBureau',
                'allowedBureaus',
                'creator',
                'reviewer',
                'replacedDecree',
                'supersededByDecrees',
            ])
                ->withCount('attachments')
                ->latest('issued_date')
                ->latest('created_at')
                ->paginate(15)
                ->withQueryString();

            if ($tab !== 'my_submissions') {
                $categories = $this->availableCategories();
                $years = Decree::visibleTo($user)
                    ->selectRaw('issued_date')
                    ->whereNotNull('issued_date')
                    ->get()
                    ->map(fn (Decree $d) => $d->issued_date?->format('Y'))
                    ->filter()
                    ->unique()
                    ->sortDesc()
                    ->values();

                $bureaus = Bureau::where('is_active', true)->orderBy('name')->get();
            }
        }

        return view('decrees.index', compact(
            'decrees',
            'catalogCards',
            'tab',
            'isInternal',
            'search',
            'year',
            'category',
            'bureauId',
            'confidentiality',
            'validity',
            'pendingCount',
            'revisionCount',
            'myPendingCount',
            'myRevisionCount',
            'categories',
            'years',
            'bureaus'
        ));
    }

    /**
     * Halaman terpisah Katalog SK Terbit untuk satu Unit Biro (atau Pusat/Sekretariat) dan Tahun tertentu.
     */
    public function catalog(Request $request, string $bureauKey, ?string $year = null): View
    {
        Gate::authorize('viewAny', Decree::class);

        /** @var User $user */
        $user = $request->user();
        $isInternal = $user->isInternalUser();

        $bureau = null;
        if ($bureauKey === 'pusat') {
            $catalogTitle = 'Pusat / Sekretariat';
            $catalogCode = null;
            $catalogDescription = 'Surat Keputusan yang diterbitkan langsung oleh Pusat / Sekretariat.';
        } else {
            if (! Str::isUuid($bureauKey)) {
                abort(404);
            }

            $bureau = Bureau::findOrFail($bureauKey);
            $catalogTitle = $bureau->name;
            $catalogCode = $bureau->code;
            $catalogDescription = $bureau->description;
        }

        $selectedYear = $year !== null ? trim($year) : trim((string) $request->query('year', ''));
        if ($selectedYear !== '' && ! preg_match('/^\d{4}$/', $selectedYear)) {
            $selectedYear = '';
        }

        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $confidentiality = trim((string) $request->query('confidentiality', 'all'));
        $validity = (string) $request->query('validity', 'active');
        if (! in_array($validity, ['active', 'all', 'inactive'], true)) {
            $validity = 'active';
        }

        $scopeToBureau = static function (Builder $q) use ($bureau): void {
            if ($bureau === null) {
                $q->whereNull('owner_bureau_id');
            } else {
                $q->where('owner_bureau_id', $bureau->id);
            }
        };

        $allBureauDecrees = Decree::query()
            ->visibleTo($user)
            ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
            ->tap($scopeToBureau)
            ->get(['issued_date', 'created_at']);

        $bureauYearCounts = [];
        foreach ($allBureauDecrees as $item) {
            $yr = $item->issued_date?->format('Y') ?? $item->created_at?->format('Y');
            if ($yr !== null && ctype_digit($yr)) {
                $bureauYearCounts[$yr] = ($bureauYearCounts[$yr] ?? 0) + 1;
            }
        }
        ksort($bureauYearCounts, SORT_NATURAL);
        $totalBureauDecrees = $allBureauDecrees->count();

        $query = Decree::query()
            ->visibleTo($user)
            ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
            ->tap($scopeToBureau);

        $this->applyFilters($query, $search, $selectedYear, $category, '', $confidentiality, $validity);

        $decrees = $query->with([
            'ownerBureau',
            'allowedBureaus',
            'creator',
            'reviewer',
            'replacedDecree',
            'supersededByDecrees',
        ])
            ->withCount('attachments')
            ->latest('issued_date')
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $inactiveMatchingCount = 0;
        if ($validity === 'active') {
            $inactiveQuery = Decree::query()
                ->visibleTo($user)
                ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
                ->tap($scopeToBureau);
            $this->applyFilters($inactiveQuery, $search, $selectedYear, $category, '', $confidentiality, 'inactive');
            $inactiveMatchingCount = $inactiveQuery->count();
        }

        $categories = $this->availableCategories();

        return view('decrees.catalog', compact(
            'bureau',
            'bureauKey',
            'catalogTitle',
            'catalogCode',
            'catalogDescription',
            'selectedYear',
            'bureauYearCounts',
            'totalBureauDecrees',
            'decrees',
            'isInternal',
            'search',
            'category',
            'confidentiality',
            'validity',
            'inactiveMatchingCount',
            'categories'
        ));
    }

    /**
     * Formulir unggah SK baru.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Decree::class);

        /** @var User $user */
        $user = $request->user();
        $bureaus = Bureau::where('is_active', true)->orderBy('name')->get();
        $categories = $this->availableCategories();

        $requestedMode = (string) $request->query('mode', '');
        $defaultMode = in_array($requestedMode, DecreeStatus::submissionTypes(), true)
            ? $requestedMode
            : DecreeStatus::SUBMISSION_SIGNED_UPLOAD;

        $initialMode = (string) $request->old('submission_type', $defaultMode);
        if (! in_array($initialMode, DecreeStatus::submissionTypes(), true)) {
            $initialMode = $defaultMode;
        }

        $initialReplaceableDecrees = $this->buildReplaceableCandidates($user, '', null, 15);
        $selectedReplaceable = $this->resolveSelectedReplaceable(
            $user,
            (string) $request->old('replaces_decree_id', ''),
            null
        );

        return view('decrees.create', compact(
            'bureaus',
            'categories',
            'initialMode',
            'initialReplaceableDecrees',
            'selectedReplaceable'
        ));
    }

    /**
     * Pencarian AJAX untuk pilihan "Menggantikan SK Lama" pada form create/edit SK.
     */
    public function searchReplaceable(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Decree::class);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'exclude' => ['nullable', 'uuid'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $search = trim((string) ($validated['q'] ?? ''));
        $excludeId = filled($validated['exclude'] ?? null) ? (string) $validated['exclude'] : null;

        return response()->json([
            'items' => $this->buildReplaceableCandidates($user, $search, $excludeId, 20),
        ]);
    }

    /**
     * Simpan unggahan SK baru.
     */
    public function store(StoreDecreeRequest $request): RedirectResponse
    {
        Gate::authorize('create', Decree::class);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $isInternal = $user->isInternalUser();
        $submissionType = $request->resolvedSubmissionType();
        $isSignedUpload = $submissionType === DecreeStatus::SUBMISSION_SIGNED_UPLOAD;

        /** @var UploadedFile $mainFile */
        $mainFile = $request->file('file');
        $storedPath = DocumentStorage::storeUploadedFile($mainFile, 'decrees');

        $isConfidential = $request->boolean('is_confidential');
        $ownerBureauId = $isInternal
            ? ($validated['owner_bureau_id'] ?? null)
            : $user->bureau_id;

        $approvalStatus = $isSignedUpload
            ? DecreeStatus::APPROVAL_APPROVED
            : DecreeStatus::APPROVAL_PENDING;

        $issuedDate = filled($validated['issued_date'] ?? null)
            ? (string) $validated['issued_date']
            : now()->toDateString();
        $issuedYear = Carbon::parse($issuedDate)->format('Y');

        $requestedNumber = trim((string) ($validated['decree_number'] ?? ''));
        $category = filled($validated['category'] ?? null)
            ? trim((string) $validated['category'])
            : DecreeStatus::DEFAULT_CATEGORY;

        $decree = DB::transaction(function () use (
            $validated,
            $request,
            $user,
            $mainFile,
            $storedPath,
            $submissionType,
            $isSignedUpload,
            $isConfidential,
            $ownerBureauId,
            $approvalStatus,
            $issuedDate,
            $issuedYear,
            $requestedNumber,
            $category
        ): Decree {
            $decreeNumber = $requestedNumber !== ''
                ? $requestedNumber
                : Decree::nextProposalNumber($issuedYear);

            $decree = Decree::create([
                'decree_number' => $decreeNumber,
                'title' => trim($validated['title']),
                'category' => $category,
                'signer_official' => filled($validated['signer_official'] ?? null) ? trim((string) $validated['signer_official']) : null,
                'issued_date' => $issuedDate,
                'effective_date' => $validated['effective_date'] ?? null,
                'expired_date' => $validated['expired_date'] ?? null,
                'summary' => filled($validated['summary'] ?? null) ? trim((string) $validated['summary']) : null,
                'file_path' => $storedPath,
                'file_name' => $mainFile->getClientOriginalName(),
                'file_size' => $mainFile->getSize() ?: null,
                'mime_type' => $mainFile->getClientMimeType() ?: 'application/pdf',
                'submission_type' => $submissionType,
                'approval_status' => $approvalStatus,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'validity_status' => DecreeStatus::VALIDITY_ACTIVE,
                'replaces_decree_id' => $validated['replaces_decree_id'] ?? null,
                'is_confidential' => $isConfidential,
                'owner_bureau_id' => $ownerBureauId,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            if ($isConfidential && ! empty($validated['allowed_bureau_ids'])) {
                $decree->allowedBureaus()->sync($validated['allowed_bureau_ids']);
            }

            if ($request->hasFile('attachments')) {
                $this->storeExtraAttachments($decree, $request->file('attachments'), $user);
            }

            DecreeHistory::create([
                'decree_id' => $decree->id,
                'user_id' => $user->id,
                'action' => DecreeStatus::ACTION_CREATED,
                'note' => $isSignedUpload
                    ? 'SK bertanda tangan diunggah dan langsung diterbitkan oleh '.$user->name.'.'
                    : 'Pengajuan SK baru diunggah oleh '.$user->name.' dan masuk antrean review Staf/Direksi.',
            ]);

            if ($approvalStatus === DecreeStatus::APPROVAL_APPROVED) {
                $this->applySupersedeToReplacedDecree($decree, $user);
            }

            return $decree;
        });

        $message = $isSignedUpload
            ? "SK {$decree->decree_number} berhasil diunggah dan langsung diterbitkan."
            : "Pengajuan SK {$decree->decree_number} berhasil diunggah dan sedang menunggu persetujuan (review) dari Staf/Direksi.";

        return redirect()
            ->route('decrees.show', $decree)
            ->with('success', $message);
    }

    /**
     * Tampilkan detail SK, pratinjau PDF inline, panel review, dan riwayat perubahan.
     */
    public function show(Decree $decree): View
    {
        Gate::authorize('view', $decree);

        $decree->load([
            'ownerBureau',
            'allowedBureaus',
            'creator.bureau',
            'updater',
            'reviewer',
            'replacedDecree',
            'supersededByDecrees',
            'attachments.uploader',
            'histories.user.bureau',
        ]);

        return view('decrees.show', compact('decree'));
    }

    /**
     * Formulir edit SK.
     */
    public function edit(Request $request, Decree $decree): View
    {
        Gate::authorize('update', $decree);

        /** @var User $user */
        $user = $request->user();
        $decree->load(['allowedBureaus', 'attachments']);

        $bureaus = Bureau::where('is_active', true)->orderBy('name')->get();
        $categories = $this->availableCategories();

        $initialReplaceableDecrees = $this->buildReplaceableCandidates($user, '', $decree->id, 15);
        $selectedReplaceable = $this->resolveSelectedReplaceable(
            $user,
            (string) $request->old('replaces_decree_id', $decree->replaces_decree_id ?? ''),
            $decree->id
        );

        return view('decrees.edit', compact(
            'decree',
            'bureaus',
            'categories',
            'initialReplaceableDecrees',
            'selectedReplaceable'
        ));
    }

    /**
     * Perbarui SK.
     *
     * - Setiap perubahan dicatat lengkap di DecreeHistory (sebelum -> sesudah + arsip PDF lama jika diganti).
     * - Jika diedit oleh Biro, status persetujuan otomatis kembali menjadi Menunggu Review (pending_review).
     */
    public function update(UpdateDecreeRequest $request, Decree $decree): RedirectResponse
    {
        Gate::authorize('update', $decree);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $isInternal = $user->isInternalUser();

        $decree->load(['allowedBureaus', 'ownerBureau', 'replacedDecree']);

        $beforeSnapshot = $this->captureDecreeSnapshot($decree);
        $wasApproved = $decree->isApproved();
        $wasNeedsRevision = $decree->needsRevision();

        $previousFilePath = null;
        $previousFileName = null;
        $newFileData = [];

        if ($request->hasFile('file')) {
            /** @var UploadedFile $newFile */
            $newFile = $request->file('file');
            $previousFilePath = $decree->file_path;
            $previousFileName = $decree->file_name;

            $newFileData = [
                'file_path' => DocumentStorage::storeUploadedFile($newFile, 'decrees'),
                'file_name' => $newFile->getClientOriginalName(),
                'file_size' => $newFile->getSize() ?: null,
                'mime_type' => $newFile->getClientMimeType() ?: 'application/pdf',
            ];
        }

        $isConfidential = $request->boolean('is_confidential');
        $ownerBureauId = $isInternal
            ? ($validated['owner_bureau_id'] ?? $decree->owner_bureau_id)
            : ($decree->owner_bureau_id ?? $user->bureau_id);

        $decreeNumber = filled($validated['decree_number'] ?? null)
            ? trim((string) $validated['decree_number'])
            : $decree->decree_number;
        $category = filled($validated['category'] ?? null)
            ? trim((string) $validated['category'])
            : ($decree->category ?: DecreeStatus::DEFAULT_CATEGORY);

        $updatePayload = array_merge([
            'decree_number' => $decreeNumber,
            'title' => trim($validated['title']),
            'category' => $category,
            'signer_official' => filled($validated['signer_official'] ?? null) ? trim((string) $validated['signer_official']) : null,
            'issued_date' => $validated['issued_date'],
            'effective_date' => $validated['effective_date'] ?? null,
            'expired_date' => $validated['expired_date'] ?? null,
            'summary' => filled($validated['summary'] ?? null) ? trim((string) $validated['summary']) : null,
            'is_confidential' => $isConfidential,
            'owner_bureau_id' => $ownerBureauId,
            'replaces_decree_id' => $validated['replaces_decree_id'] ?? null,
            'updated_by' => $user->id,
        ], $newFileData);

        if ($isInternal && filled($validated['validity_status'] ?? null)) {
            $updatePayload['validity_status'] = $validated['validity_status'];
        }

        // Hanya SK jalur Pengajuan Baru milik Biro yang mewajibkan review ulang saat diedit;
        // Arsip SK Bertanda Tangan (signed_upload) tetap langsung Terbit.
        $requiresReapproval = ! $isInternal && $decree->isNewProposal();
        if ($requiresReapproval) {
            $updatePayload['approval_status'] = DecreeStatus::APPROVAL_PENDING;
            $updatePayload['review_note'] = null;
            $updatePayload['reviewed_by'] = null;
            $updatePayload['reviewed_at'] = null;
        }

        DB::transaction(function () use (
            $decree,
            $updatePayload,
            $isConfidential,
            $validated,
            $request,
            $user,
            $isInternal,
            $requiresReapproval,
            $beforeSnapshot,
            $previousFilePath,
            $previousFileName,
            $wasApproved,
            $wasNeedsRevision
        ): void {
            $decree->update($updatePayload);

            if ($isConfidential) {
                $decree->allowedBureaus()->sync($validated['allowed_bureau_ids'] ?? []);
            } else {
                $decree->allowedBureaus()->detach();
            }

            if ($request->hasFile('attachments')) {
                $this->storeExtraAttachments($decree, $request->file('attachments'), $user);
            }

            $decree->refresh()->load(['allowedBureaus', 'ownerBureau', 'replacedDecree']);
            $afterSnapshot = $this->captureDecreeSnapshot($decree);
            $changes = $this->diffSnapshots($beforeSnapshot, $afterSnapshot);

            $changeNote = trim((string) ($validated['change_note'] ?? ''));

            if ($requiresReapproval) {
                $action = ($wasApproved || $wasNeedsRevision)
                    ? DecreeStatus::ACTION_RESUBMITTED
                    : DecreeStatus::ACTION_UPDATED;

                $defaultNote = $wasApproved
                    ? 'SK yang sebelumnya terbit diperbarui oleh Biro sehingga status kembali menjadi Menunggu Review.'
                    : ($wasNeedsRevision
                        ? 'Revisi SK dikirim ulang oleh Biro untuk ditinjau kembali.'
                        : 'Data pengajuan SK diperbarui oleh Biro.');

                $historyNote = $changeNote !== '' ? $changeNote : $defaultNote;
            } else {
                $action = DecreeStatus::ACTION_UPDATED;
                $defaultNote = $isInternal
                    ? 'Data SK diperbarui oleh '.$user->name.'.'
                    : 'Arsip SK bertanda tangan diperbarui oleh '.$user->name.'.';
                $historyNote = $changeNote !== '' ? $changeNote : $defaultNote;
            }

            DecreeHistory::create([
                'decree_id' => $decree->id,
                'user_id' => $user->id,
                'action' => $action,
                'changes' => ! empty($changes) ? $changes : null,
                'previous_file_path' => $previousFilePath,
                'previous_file_name' => $previousFileName,
                'note' => $historyNote,
            ]);

            if ($decree->isApproved()) {
                $this->applySupersedeToReplacedDecree($decree, $user);
            }
        });

        $message = $requiresReapproval
            ? "Perubahan pada SK {$decree->decree_number} berhasil dicatat di riwayat perubahan. Status SK kini kembali menjadi Menunggu Review untuk persetujuan ulang."
            : "Perubahan pada SK {$decree->decree_number} berhasil disimpan dan dicatat pada riwayat perubahan.";

        return redirect()
            ->route('decrees.show', $decree)
            ->with('success', $message);
    }

    /**
     * Setujui & terbitkan SK (Staf & Direksi).
     */
    public function approve(Request $request, Decree $decree): RedirectResponse
    {
        Gate::authorize('review', $decree);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'decree_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('decrees', 'decree_number')
                    ->whereNull('deleted_at')
                    ->ignore($decree->id),
            ],
            'final_file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ], [
            'decree_number.unique' => 'Nomor SK tersebut sudah digunakan oleh SK lain.',
            'final_file.mimes' => 'Berkas PDF final harus berformat PDF.',
            'final_file.max' => 'Ukuran berkas PDF final maksimal 20 MB.',
        ]);

        $decree->load(['allowedBureaus', 'ownerBureau', 'replacedDecree']);
        $beforeSnapshot = $this->captureDecreeSnapshot($decree);

        $previousFilePath = null;
        $previousFileName = null;
        $approvePayload = [
            'approval_status' => DecreeStatus::APPROVAL_APPROVED,
            'review_note' => filled($validated['review_note'] ?? null) ? trim((string) $validated['review_note']) : null,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'updated_by' => $user->id,
        ];

        if (filled($validated['decree_number'] ?? null)) {
            $approvePayload['decree_number'] = trim((string) $validated['decree_number']);
        }

        if ($request->hasFile('final_file')) {
            /** @var UploadedFile $finalFile */
            $finalFile = $request->file('final_file');
            $previousFilePath = $decree->file_path;
            $previousFileName = $decree->file_name;

            $approvePayload['file_path'] = DocumentStorage::storeUploadedFile($finalFile, 'decrees');
            $approvePayload['file_name'] = $finalFile->getClientOriginalName();
            $approvePayload['file_size'] = $finalFile->getSize() ?: null;
            $approvePayload['mime_type'] = $finalFile->getClientMimeType() ?: 'application/pdf';
        }

        $note = $approvePayload['review_note'];

        DB::transaction(function () use (
            $decree,
            $user,
            $note,
            $approvePayload,
            $beforeSnapshot,
            $previousFilePath,
            $previousFileName
        ): void {
            $decree->update($approvePayload);
            $decree->refresh()->load(['allowedBureaus', 'ownerBureau', 'replacedDecree']);

            $afterSnapshot = $this->captureDecreeSnapshot($decree);
            $changes = $this->diffSnapshots($beforeSnapshot, $afterSnapshot);

            DecreeHistory::create([
                'decree_id' => $decree->id,
                'user_id' => $user->id,
                'action' => DecreeStatus::ACTION_APPROVED,
                'changes' => ! empty($changes) ? $changes : null,
                'previous_file_path' => $previousFilePath,
                'previous_file_name' => $previousFileName,
                'note' => $note ?? 'SK disetujui dan diterbitkan ke Repositori SK.',
            ]);

            $this->applySupersedeToReplacedDecree($decree, $user);
        });

        return redirect()
            ->route('decrees.show', $decree)
            ->with('success', "SK {$decree->decree_number} telah disetujui dan resmi diterbitkan.");
    }

    /**
     * Minta revisi pada pengajuan SK Biro (Staf & Direksi).
     */
    public function requestRevision(Request $request, Decree $decree): RedirectResponse
    {
        Gate::authorize('review', $decree);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:2000'],
        ], [
            'review_note.required' => 'Tuliskan catatan alasan atau hal yang perlu diperbaiki oleh Biro.',
        ]);

        $note = trim($validated['review_note']);

        DB::transaction(function () use ($decree, $user, $note): void {
            $decree->update([
                'approval_status' => DecreeStatus::APPROVAL_NEEDS_REVISION,
                'review_note' => $note,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'updated_by' => $user->id,
            ]);

            DecreeHistory::create([
                'decree_id' => $decree->id,
                'user_id' => $user->id,
                'action' => DecreeStatus::ACTION_REVISION_REQUESTED,
                'note' => $note,
            ]);
        });

        return redirect()
            ->route('decrees.show', $decree)
            ->with('success', "Permintaan revisi untuk SK {$decree->decree_number} telah dikirimkan ke Biro.");
    }

    /**
     * Hapus lampiran pendukung tertentu.
     */
    public function destroyAttachment(Request $request, Decree $decree, DecreeAttachment $attachment): RedirectResponse
    {
        Gate::authorize('update', $decree);

        if ((string) $attachment->decree_id !== (string) $decree->id) {
            abort(404);
        }

        /** @var User $user */
        $user = $request->user();
        $isInternal = $user->isInternalUser();
        $deletedName = $attachment->file_name;

        $requiresReapproval = ! $isInternal && $decree->isNewProposal() && $decree->isApproved();

        DB::transaction(function () use ($decree, $attachment, $user, $requiresReapproval, $deletedName): void {
            DocumentStorage::delete($attachment->file_path);
            $attachment->delete();

            if ($requiresReapproval) {
                $decree->update([
                    'approval_status' => DecreeStatus::APPROVAL_PENDING,
                    'review_note' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'updated_by' => $user->id,
                ]);
            }

            DecreeHistory::create([
                'decree_id' => $decree->id,
                'user_id' => $user->id,
                'action' => $requiresReapproval ? DecreeStatus::ACTION_RESUBMITTED : DecreeStatus::ACTION_UPDATED,
                'note' => "Lampiran pendukung \"{$deletedName}\" dihapus.",
            ]);
        });

        return redirect()
            ->route('decrees.edit', $decree)
            ->with('success', "Lampiran \"{$deletedName}\" berhasil dihapus.");
    }

    /**
     * Hapus SK (soft delete).
     */
    public function destroy(Decree $decree): RedirectResponse
    {
        Gate::authorize('delete', $decree);

        $number = $decree->decree_number;
        $decree->delete();

        return redirect()
            ->route('decrees.index')
            ->with('success', "SK {$number} berhasil dihapus dari Repositori SK.");
    }

    /**
     * Export daftar Repositori SK ke file Excel (.xlsx) sesuai hak akses & rentang tanggal.
     */
    public function export(Request $request, MailExcelExportService $exportService): StreamedResponse
    {
        Gate::authorize('export', Decree::class);

        /** @var User $user */
        $user = $request->user();
        $isInternal = $user->isInternalUser();

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'category' => ['nullable', 'string', 'max:120'],
            'bureau_id' => ['nullable', 'uuid'],
            'validity' => ['nullable', 'string', 'in:all,active,inactive'],
            'approval_status' => ['nullable', 'string', 'in:all,approved,pending_review,needs_revision'],
            'confidentiality' => ['nullable', 'string', 'in:all,public,confidential'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $dateFrom = trim((string) ($validated['date_from'] ?? ''));
        $dateTo = trim((string) ($validated['date_to'] ?? ''));
        $search = trim((string) ($validated['search'] ?? ''));
        $category = trim((string) ($validated['category'] ?? ''));
        $bureauId = trim((string) ($validated['bureau_id'] ?? ''));
        $validity = (string) ($validated['validity'] ?? 'all');
        $confidentiality = (string) ($validated['confidentiality'] ?? 'all');
        $approvalStatus = (string) ($validated['approval_status'] ?? ($isInternal ? 'approved' : 'approved'));

        $query = Decree::query()->visibleTo($user);

        if ($approvalStatus !== 'all') {
            $query->where('approval_status', $approvalStatus);
        }

        if ($dateFrom !== '') {
            $query->whereDate('issued_date', '>=', $dateFrom);
        }

        if ($dateTo !== '') {
            $query->whereDate('issued_date', '<=', $dateTo);
        }

        $this->applyFilters($query, $search, '', $category, $bureauId, $confidentiality, $validity);

        $decrees = $query->with(['ownerBureau'])
            ->withCount('attachments')
            ->latest('issued_date')
            ->latest('created_at')
            ->get();

        $periodLabel = 'Semua Tanggal';
        if ($dateFrom !== '' && $dateTo !== '') {
            $periodLabel = Carbon::parse($dateFrom)->format('d/m/Y').' s/d '.Carbon::parse($dateTo)->format('d/m/Y');
        } elseif ($dateFrom !== '') {
            $periodLabel = 'Mulai '.Carbon::parse($dateFrom)->format('d/m/Y');
        } elseif ($dateTo !== '') {
            $periodLabel = 'Sampai '.Carbon::parse($dateTo)->format('d/m/Y');
        }

        $filterParts = [];
        if ($search !== '') {
            $filterParts[] = "Pencarian: \"{$search}\"";
        }
        if ($category !== '') {
            $filterParts[] = "Kategori: {$category}";
        }
        if ($validity === 'active') {
            $filterParts[] = 'Status: Masih Berlaku';
        } elseif ($validity === 'inactive') {
            $filterParts[] = 'Status: Tidak Berlaku';
        }
        if ($approvalStatus !== 'all') {
            $filterParts[] = 'Persetujuan: '.DecreeStatus::approvalLabel($approvalStatus);
        }

        return $exportService->exportDecrees($decrees, [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'period_label' => $periodLabel,
            'filter_summary' => implode(', ', $filterParts),
        ]);
    }

    private function applyFilters(
        Builder $query,
        string $search,
        string $year,
        string $category,
        string $bureauId,
        string $confidentiality,
        string $validity
    ): void {
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('decree_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('signer_official', 'like', "%{$search}%")
                    ->orWhere('summary', 'like', "%{$search}%")
                    ->orWhereHas('ownerBureau', fn (Builder $bq) => $bq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        if ($year !== '' && preg_match('/^\d{4}$/', $year)) {
            $query->whereYear('issued_date', (int) $year);
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($bureauId !== '') {
            $query->where(function (Builder $q) use ($bureauId): void {
                $q->where('owner_bureau_id', $bureauId)
                    ->orWhereHas('allowedBureaus', fn (Builder $bq) => $bq->where('bureaus.id', $bureauId));
            });
        }

        if ($confidentiality === 'public') {
            $query->where('is_confidential', false);
        } elseif ($confidentiality === 'confidential') {
            $query->where('is_confidential', true);
        }

        if ($validity === 'active') {
            $today = now()->toDateString();
            $query->where('validity_status', DecreeStatus::VALIDITY_ACTIVE)
                ->where(function (Builder $q) use ($today): void {
                    $q->whereNull('expired_date')
                        ->orWhereDate('expired_date', '>=', $today);
                });
        } elseif ($validity === 'inactive') {
            $today = now()->toDateString();
            $query->where(function (Builder $q) use ($today): void {
                $q->where('validity_status', '!=', DecreeStatus::VALIDITY_ACTIVE)
                    ->orWhere(function (Builder $exp) use ($today): void {
                        $exp->whereNotNull('expired_date')
                            ->whereDate('expired_date', '<', $today);
                    });
            });
        }
    }

    /**
     * @param  array<int, UploadedFile>|UploadedFile  $files
     */
    private function storeExtraAttachments(Decree $decree, array|UploadedFile $files, User $user): void
    {
        $fileList = is_array($files) ? $files : [$files];

        foreach ($fileList as $uploadedFile) {
            if (! $uploadedFile instanceof UploadedFile || ! $uploadedFile->isValid()) {
                continue;
            }

            $path = DocumentStorage::storeUploadedFile($uploadedFile, 'decrees/attachments');

            $decree->attachments()->create([
                'file_path' => $path,
                'file_name' => $uploadedFile->getClientOriginalName(),
                'file_size' => $uploadedFile->getSize() ?: null,
                'mime_type' => $uploadedFile->getClientMimeType(),
                'uploaded_by' => $user->id,
            ]);
        }
    }

    /**
     * Tandai SK lama sebagai "Tidak Berlaku (Digantikan)" secara otomatis saat SK pengganti resmi terbit.
     */
    private function applySupersedeToReplacedDecree(Decree $newDecree, User $actor): void
    {
        if (blank($newDecree->replaces_decree_id)) {
            return;
        }

        $oldDecree = Decree::find($newDecree->replaces_decree_id);
        if (! $oldDecree || (string) $oldDecree->id === (string) $newDecree->id) {
            return;
        }

        if ($oldDecree->validity_status === DecreeStatus::VALIDITY_SUPERSEDED) {
            return;
        }

        $oldStatus = $oldDecree->validity_status;
        $oldDecree->update([
            'validity_status' => DecreeStatus::VALIDITY_SUPERSEDED,
            'updated_by' => $actor->id,
        ]);

        DecreeHistory::create([
            'decree_id' => $oldDecree->id,
            'user_id' => $actor->id,
            'action' => DecreeStatus::ACTION_SUPERSEDED,
            'changes' => [
                'validity_status' => [
                    'old' => DecreeStatus::validityLabel($oldStatus),
                    'new' => DecreeStatus::validityLabel(DecreeStatus::VALIDITY_SUPERSEDED),
                ],
            ],
            'note' => "Otomatis ditandai tidak berlaku karena telah digantikan oleh SK {$newDecree->decree_number} ({$newDecree->title}).",
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildReplaceableCandidates(User $user, string $search, ?string $excludeId, int $limit): array
    {
        $query = Decree::query()
            ->visibleTo($user)
            ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
            ->with('ownerBureau:id,name,code');

        if ($excludeId !== null && Str::isUuid($excludeId)) {
            $query->where('id', '!=', $excludeId);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('decree_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('signer_official', 'like', "%{$search}%")
                    ->orWhereHas('ownerBureau', fn (Builder $bq) => $bq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        return $query
            ->orderByRaw('CASE WHEN validity_status = ? THEN 0 ELSE 1 END', [DecreeStatus::VALIDITY_ACTIVE])
            ->latest('issued_date')
            ->latest('created_at')
            ->limit($limit)
            ->get(['id', 'decree_number', 'title', 'category', 'issued_date', 'validity_status', 'expired_date', 'owner_bureau_id'])
            ->map(fn (Decree $item): array => $this->formatReplaceableOption($item))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveSelectedReplaceable(User $user, string $selectedId, ?string $excludeId): ?array
    {
        if ($selectedId === '' || ! Str::isUuid($selectedId) || ($excludeId !== null && $selectedId === $excludeId)) {
            return null;
        }

        $selected = Decree::query()
            ->visibleTo($user)
            ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
            ->with('ownerBureau:id,name,code')
            ->find($selectedId, ['id', 'decree_number', 'title', 'category', 'issued_date', 'validity_status', 'expired_date', 'owner_bureau_id']);

        return $selected ? $this->formatReplaceableOption($selected) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatReplaceableOption(Decree $decree): array
    {
        return [
            'id' => $decree->id,
            'decree_number' => $decree->decree_number,
            'title' => $decree->title,
            'category' => $decree->category,
            'year' => $decree->issued_date?->format('Y'),
            'bureau' => $decree->ownerBureau?->display_name ?? 'Pusat / Sekretariat',
            'validity_label' => $decree->effective_validity_label,
            'is_active' => $decree->isValidityActive(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function captureDecreeSnapshot(Decree $decree): array
    {
        $allowedNames = $decree->allowedBureaus
            ->pluck('name')
            ->sort()
            ->values()
            ->implode(', ');

        return [
            'decree_number' => (string) $decree->decree_number,
            'title' => (string) $decree->title,
            'category' => (string) $decree->category,
            'signer_official' => (string) ($decree->signer_official ?? '-'),
            'issued_date' => $decree->issued_date ? $decree->issued_date->format('d/m/Y') : '-',
            'effective_date' => $decree->effective_date ? $decree->effective_date->format('d/m/Y') : '-',
            'expired_date' => $decree->expired_date ? $decree->expired_date->format('d/m/Y') : '-',
            'summary' => (string) ($decree->summary ?? '-'),
            'file_name' => (string) $decree->file_name,
            'validity_status' => DecreeStatus::validityLabel($decree->validity_status),
            'replaces_decree_id' => $decree->replacedDecree ? $decree->replacedDecree->decree_number : '-',
            'is_confidential' => $decree->is_confidential ? 'Confidential (Rahasia)' : 'Terbuka (Semua Biro)',
            'owner_bureau_id' => $decree->ownerBureau ? $decree->ownerBureau->name : 'Pusat / Sekretariat',
            'allowed_bureaus' => $allowedNames !== '' ? $allowedNames : '-',
        ];
    }

    /**
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     * @return array<string, array{old: string, new: string}>
     */
    private function diffSnapshots(array $before, array $after): array
    {
        $diff = [];
        foreach ($after as $key => $newValue) {
            $oldValue = $before[$key] ?? '-';
            if ($oldValue !== $newValue) {
                $diff[$key] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        return $diff;
    }

    /**
     * Susun kartu Katalog SK Terbit yang dikelompokkan per Unit Biro (termasuk Pusat/Sekretariat) dan per Tahun.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildCatalogCards(User $user, string $search = ''): array
    {
        $approvedDecrees = Decree::query()
            ->visibleTo($user)
            ->where('approval_status', DecreeStatus::APPROVAL_APPROVED)
            ->get(['id', 'owner_bureau_id', 'issued_date', 'created_at', 'validity_status', 'expired_date']);

        if ($approvedDecrees->isEmpty()) {
            return [];
        }

        $bureauIds = $approvedDecrees
            ->pluck('owner_bureau_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $bureausById = Bureau::query()
            ->whereIn('id', $bureauIds)
            ->get()
            ->keyBy(fn (Bureau $b): string => (string) $b->id);

        $grouped = [];

        foreach ($approvedDecrees as $decree) {
            $key = $decree->owner_bureau_id !== null ? (string) $decree->owner_bureau_id : 'pusat';
            $year = $decree->issued_date?->format('Y')
                ?? $decree->created_at?->format('Y')
                ?? 'Lainnya';

            if (! isset($grouped[$key])) {
                $bureau = $key !== 'pusat' ? $bureausById->get($key) : null;
                $grouped[$key] = [
                    'key' => $key,
                    'is_pusat' => $key === 'pusat',
                    'name' => $bureau ? $bureau->name : 'Pusat / Sekretariat',
                    'code' => $bureau?->code,
                    'display_name' => $bureau ? $bureau->display_name : 'Pusat / Sekretariat',
                    'description' => $bureau?->description,
                    'total_count' => 0,
                    'active_count' => 0,
                    'years' => [],
                ];
            }

            $isActive = $decree->isValidityActive();
            $grouped[$key]['total_count']++;
            if ($isActive) {
                $grouped[$key]['active_count']++;
            }

            if (! isset($grouped[$key]['years'][$year])) {
                $grouped[$key]['years'][$year] = [
                    'total' => 0,
                    'active' => 0,
                ];
            }

            $grouped[$key]['years'][$year]['total']++;
            if ($isActive) {
                $grouped[$key]['years'][$year]['active']++;
            }
        }

        foreach ($grouped as &$card) {
            ksort($card['years'], SORT_NATURAL);
        }
        unset($card);

        $cards = array_values($grouped);

        usort($cards, static function (array $a, array $b): int {
            if ($a['is_pusat'] !== $b['is_pusat']) {
                return $a['is_pusat'] ? -1 : 1;
            }

            return strcasecmp((string) $a['name'], (string) $b['name']);
        });

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $cards = array_values(array_filter($cards, static function (array $card) use ($needle): bool {
                if (str_contains(mb_strtolower((string) $card['name']), $needle)) {
                    return true;
                }
                if (filled($card['code'] ?? null) && str_contains(mb_strtolower((string) $card['code']), $needle)) {
                    return true;
                }
                if (filled($card['description'] ?? null) && str_contains(mb_strtolower((string) $card['description']), $needle)) {
                    return true;
                }
                foreach (array_keys($card['years']) as $yr) {
                    if (str_contains(mb_strtolower((string) $yr), $needle) || str_contains(mb_strtolower('sk '.$yr), $needle)) {
                        return true;
                    }
                }

                return false;
            }));
        }

        return $cards;
    }

    /**
     * @return array<int, string>
     */
    private function availableCategories(): array
    {
        $existing = Decree::query()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->all();

        return array_values(array_unique(array_merge(DecreeStatus::defaultCategories(), $existing)));
    }
}
