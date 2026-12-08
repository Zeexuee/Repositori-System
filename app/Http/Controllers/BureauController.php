<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bureau;
use App\Models\Decree;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * Pengelolaan Master Biro dan Akun Login Biro untuk Staf dan Direksi.
 *
 * Akun non-Biro (Staf / Direksi) tetap tidak dapat diubah dari modul ini demi mencegah
 * eskalasi hak akses oleh Staf.
 */
class BureauController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', Bureau::class);

        $search = trim((string) $request->query('search', ''));

        $bureausQuery = Bureau::withCount(['ownedDecrees'])
            ->with([
                'users' => fn ($q) => $q
                    ->whereHas('roles', fn ($r) => $r->where('name', Roles::BIRO))
                    ->orderBy('name'),
            ])
            ->orderBy('name');

        if ($search !== '') {
            $bureausQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('users', function ($uq) use ($search): void {
                        $uq->whereHas('roles', fn ($r) => $r->where('name', Roles::BIRO))
                            ->where(function ($inner) use ($search): void {
                                $inner->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $bureaus = $bureausQuery->get();
        $decreesByBureauYear = $this->groupDecreeCountsByBureauYear($bureaus->pluck('id'));
        $bureausPayload = $this->buildBureausModalPayload($bureaus);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('bureaus.partials.cards', compact('bureaus', 'decreesByBureauYear', 'search'))->render(),
                'total' => $bureaus->count(),
                'bureausMap' => $bureausPayload,
            ]);
        }

        $allBureausList = Bureau::orderBy('name')->get();

        return view('bureaus.index', compact(
            'bureaus',
            'allBureausList',
            'decreesByBureauYear',
            'bureausPayload',
            'search'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Bureau::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:bureaus,name'],
            'code' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama biro wajib diisi.',
            'name.unique' => 'Nama biro tersebut sudah terdaftar.',
        ]);

        $bureau = Bureau::create([
            'name' => trim($validated['name']),
            'code' => filled($validated['code'] ?? null) ? strtoupper(trim((string) $validated['code'])) : null,
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('bureaus.index')
            ->with('success', "Biro \"{$bureau->name}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Bureau $bureau): RedirectResponse
    {
        Gate::authorize('update', $bureau);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('bureaus', 'name')->ignore($bureau->id)],
            'code' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama biro wajib diisi.',
            'name.unique' => 'Nama biro tersebut sudah digunakan biro lain.',
        ]);

        $bureau->update([
            'name' => trim($validated['name']),
            'code' => filled($validated['code'] ?? null) ? strtoupper(trim((string) $validated['code'])) : null,
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('bureaus.index')
            ->with('success', "Data biro \"{$bureau->name}\" berhasil diperbarui.");
    }

    public function destroy(Bureau $bureau): RedirectResponse
    {
        Gate::authorize('delete', $bureau);

        if ($bureau->users()->exists() || $bureau->ownedDecrees()->exists()) {
            return redirect()
                ->route('bureaus.index')
                ->with('error', "Biro \"{$bureau->name}\" masih memiliki akun pengguna atau arsip SK terkait sehingga tidak dapat dihapus. Anda dapat menonaktifkannya melalui tombol Edit.");
        }

        $name = $bureau->name;
        $bureau->delete();

        return redirect()
            ->route('bureaus.index')
            ->with('success', "Biro \"{$name}\" berhasil dihapus.");
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        Gate::authorize('create', Bureau::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'bureau_id' => ['nullable', 'uuid', 'exists:bureaus,id'],
            'new_bureau_name' => ['nullable', 'string', 'max:255'],
            'new_bureau_code' => ['nullable', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama akun / penanggung jawab biro wajib diisi.',
            'email.required' => 'Email login biro wajib diisi.',
            'email.unique' => 'Alamat email sudah terdaftar di sistem.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $bureauId = $validated['bureau_id'] ?? null;
        $newBureauName = trim((string) ($validated['new_bureau_name'] ?? ''));

        if (blank($bureauId) && $newBureauName === '') {
            return back()
                ->withInput()
                ->withErrors(['bureau_id' => 'Pilih biro yang sudah ada atau ketik nama biro baru.']);
        }

        if (blank($bureauId) && $newBureauName !== '') {
            $bureau = Bureau::firstOrCreate(
                ['name' => $newBureauName],
                [
                    'code' => filled($validated['new_bureau_code'] ?? null)
                        ? strtoupper(trim((string) $validated['new_bureau_code']))
                        : null,
                    'is_active' => true,
                ]
            );
            $bureauId = $bureau->id;
        }

        Role::firstOrCreate(['name' => Roles::BIRO, 'guard_name' => 'web']);

        $account = User::create([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'password' => Hash::make($validated['password']),
            'bureau_id' => $bureauId,
        ]);
        $account->assignRole(Roles::BIRO);

        return redirect()
            ->route('bureaus.index')
            ->with('success', "Akun Biro \"{$account->name}\" ({$account->email}) berhasil dibuat.");
    }

    public function updateAccount(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('create', Bureau::class);

        $this->ensureTargetIsPureBiroAccount($user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'bureau_id' => ['required', 'uuid', 'exists:bureaus,id'],
        ]);

        $updateData = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'bureau_id' => $validated['bureau_id'],
        ];

        if (filled($validated['password'] ?? null)) {
            $updateData['password'] = Hash::make((string) $validated['password']);
        }

        $user->update($updateData);

        return redirect()
            ->route('bureaus.index')
            ->with('success', "Akun Biro \"{$user->name}\" berhasil diperbarui.");
    }

    public function destroyAccount(User $user): RedirectResponse
    {
        Gate::authorize('create', Bureau::class);

        $this->ensureTargetIsPureBiroAccount($user);

        if (auth()->id() === $user->id) {
            return redirect()
                ->route('bureaus.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('bureaus.index')
            ->with('success', "Akun Biro \"{$name}\" berhasil dihapus.");
    }

    /**
     * Hitung distribusi jumlah arsip SK per tahun untuk setiap biro (database-agnostic: MySQL & SQLite).
     *
     * @param  Collection<int, string>  $bureauIds
     * @return array<string, array<string, int>>
     */
    private function groupDecreeCountsByBureauYear(Collection $bureauIds): array
    {
        if ($bureauIds->isEmpty()) {
            return [];
        }

        $grouped = [];

        $decrees = Decree::query()
            ->whereIn('owner_bureau_id', $bureauIds->all())
            ->get(['owner_bureau_id', 'issued_date', 'created_at']);

        foreach ($decrees as $decree) {
            $bureauId = (string) $decree->owner_bureau_id;
            $year = $decree->issued_date?->format('Y')
                ?? $decree->created_at?->format('Y')
                ?? 'Lainnya';

            $grouped[$bureauId][$year] = ($grouped[$bureauId][$year] ?? 0) + 1;
        }

        foreach ($grouped as $bureauId => &$yearCounts) {
            ksort($yearCounts, SORT_NATURAL);
        }
        unset($yearCounts);

        return $grouped;
    }

    /**
     * Siapkan payload ringan per biro untuk kebutuhan modal Edit Biro & Kelola Akun Biro di sisi client.
     *
     * @param  Collection<int, Bureau>  $bureaus
     * @return array<string, array<string, mixed>>
     */
    private function buildBureausModalPayload(Collection $bureaus): array
    {
        $payload = [];

        foreach ($bureaus as $bureau) {
            $payload[(string) $bureau->id] = [
                'id' => (string) $bureau->id,
                'name' => $bureau->name,
                'code' => $bureau->code ?? '',
                'display_name' => $bureau->display_name,
                'description' => $bureau->description ?? '',
                'is_active' => (bool) $bureau->is_active,
                'actionUrl' => route('bureaus.update', $bureau),
                'accounts' => $bureau->users->map(static fn (User $acc): array => [
                    'id' => $acc->id,
                    'name' => $acc->name,
                    'email' => $acc->email,
                    'bureau_id' => (string) ($acc->bureau_id ?? ''),
                    'created_at' => $acc->created_at?->format('d/m/Y') ?? '-',
                    'updateUrl' => route('bureaus.accounts.update', $acc),
                    'destroyUrl' => route('bureaus.accounts.destroy', $acc),
                ])->values()->all(),
            ];
        }

        return $payload;
    }

    /**
     * Pastikan akun yang diubah/dihapus dari modul Biro benar-benar hanya akun ber-role Biro.
     */
    private function ensureTargetIsPureBiroAccount(User $target): void
    {
        if (! $target->hasRole(Roles::BIRO) || $target->hasAnyRole(Roles::internal())) {
            abort(403, 'Hanya akun dengan peran Biro yang dapat dikelola pada halaman ini.');
        }
    }
}
