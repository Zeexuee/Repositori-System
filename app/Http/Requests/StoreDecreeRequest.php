<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\DecreeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDecreeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Tentukan jenis unggahan efektif: `signed_upload` (langsung terbit) atau `new_proposal` (butuh review).
     */
    public function resolvedSubmissionType(): string
    {
        $requested = (string) $this->input('submission_type', '');

        if (in_array($requested, DecreeStatus::submissionTypes(), true)) {
            return $requested;
        }

        return $this->user()?->isInternalUser()
            ? DecreeStatus::SUBMISSION_SIGNED_UPLOAD
            : DecreeStatus::SUBMISSION_NEW_PROPOSAL;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $submissionType = $this->resolvedSubmissionType();
        $isProposal = $submissionType === DecreeStatus::SUBMISSION_NEW_PROPOSAL;

        $expiredRules = ['nullable', 'date'];
        if ($this->filled('issued_date')) {
            $expiredRules[] = 'after_or_equal:issued_date';
        }

        return [
            'submission_type' => ['nullable', 'string', Rule::in(DecreeStatus::submissionTypes())],
            'decree_number' => [
                $isProposal ? 'nullable' : 'required',
                'string',
                'max:255',
                Rule::unique('decrees', 'decree_number')->whereNull('deleted_at'),
            ],
            'title' => ['required', 'string', 'max:500'],
            'category' => ['nullable', 'string', 'max:120'],
            'signer_official' => ['nullable', 'string', 'max:255'],
            'issued_date' => [$isProposal ? 'nullable' : 'required', 'date'],
            'effective_date' => ['nullable', 'date'],
            'expired_date' => $expiredRules,
            'summary' => ['nullable', 'string', 'max:5000'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:15360'],
            'is_confidential' => ['nullable', 'boolean'],
            'allowed_bureau_ids' => ['nullable', 'array'],
            'allowed_bureau_ids.*' => ['uuid', 'exists:bureaus,id'],
            'owner_bureau_id' => ['nullable', 'uuid', 'exists:bureaus,id'],
            'replaces_decree_id' => ['nullable', 'uuid', 'exists:decrees,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decree_number.required' => 'Nomor SK wajib diisi untuk arsip SK bertanda tangan.',
            'decree_number.unique' => 'Nomor SK tersebut sudah terdaftar dalam Repositori SK.',
            'title.required' => 'Judul / Tentang SK wajib diisi.',
            'issued_date.required' => 'Tanggal ditetapkan SK wajib diisi.',
            'expired_date.after_or_equal' => 'Tanggal berakhir tidak boleh lebih awal dari tanggal ditetapkan.',
            'file.required' => 'Berkas PDF utama SK wajib diunggah.',
            'file.mimes' => 'Berkas utama SK harus berformat PDF.',
            'file.max' => 'Ukuran berkas PDF utama maksimal 20 MB.',
            'attachments.*.mimes' => 'Format lampiran pendukung tidak didukung (PDF, Gambar, Word, atau Excel).',
            'attachments.*.max' => 'Ukuran setiap berkas lampiran maksimal 15 MB.',
        ];
    }
}
