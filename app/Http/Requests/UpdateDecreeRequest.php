<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Decree;
use App\Support\DecreeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDecreeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Decree|null $decree */
        $decree = $this->route('decree');

        $requireDecreeNumber = $decree === null || $decree->isSignedUpload() || $decree->isApproved();

        return [
            'decree_number' => [
                $requireDecreeNumber ? 'required' : 'nullable',
                'string',
                'max:255',
                Rule::unique('decrees', 'decree_number')
                    ->whereNull('deleted_at')
                    ->ignore($decree?->id),
            ],
            'title' => ['required', 'string', 'max:500'],
            'category' => ['nullable', 'string', 'max:120'],
            'signer_official' => ['nullable', 'string', 'max:255'],
            'issued_date' => ['required', 'date'],
            'effective_date' => ['nullable', 'date'],
            'expired_date' => ['nullable', 'date', 'after_or_equal:issued_date'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:15360'],
            'is_confidential' => ['nullable', 'boolean'],
            'allowed_bureau_ids' => ['nullable', 'array'],
            'allowed_bureau_ids.*' => ['uuid', 'exists:bureaus,id'],
            'owner_bureau_id' => ['nullable', 'uuid', 'exists:bureaus,id'],
            'replaces_decree_id' => [
                'nullable',
                'uuid',
                'exists:decrees,id',
                Rule::notIn([$decree?->id]),
            ],
            'validity_status' => [
                'nullable',
                'string',
                Rule::in([
                    DecreeStatus::VALIDITY_ACTIVE,
                    DecreeStatus::VALIDITY_SUPERSEDED,
                    DecreeStatus::VALIDITY_REVOKED,
                ]),
            ],
            'change_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decree_number.required' => 'Nomor SK wajib diisi sesuai dokumen resmi.',
            'decree_number.unique' => 'Nomor SK tersebut sudah digunakan oleh SK lain.',
            'title.required' => 'Judul / Tentang SK wajib diisi.',
            'category.required' => 'Kategori SK wajib dipilih atau diisi.',
            'issued_date.required' => 'Tanggal ditetapkan SK wajib diisi.',
            'expired_date.after_or_equal' => 'Tanggal berakhir tidak boleh lebih awal dari tanggal ditetapkan.',
            'file.mimes' => 'Berkas utama SK harus berformat PDF.',
            'file.max' => 'Ukuran berkas PDF utama maksimal 20 MB.',
            'replaces_decree_id.not_in' => 'SK tidak dapat menggantikan dirinya sendiri.',
        ];
    }
}
