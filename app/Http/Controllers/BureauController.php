<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bureau;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Bureau::class);

        $search = trim((string) $request->query('search', ''));

        $bureausQuery = Bureau::withCount(['users', 'ownedDecrees'])
            ->with(['users' => fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', Roles::BIRO))->orderBy('name')])
            ->orderBy('name');

        if ($search !== '') {
            $bureausQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('users', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $bureaus = $bureausQuery->get();
        $allBureaus = Bureau::where('is_active', true)->orderBy('name')->get();

        $biroAccountsQuery = User::with('bureau')
            ->whereHas('roles', fn ($q) => $q->where('name', Roles::BIRO))
            ->latest();

        if ($search !== '') {
            $biroAccountsQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('bureau', fn ($bq) => $bq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        $biroAccounts = $biroAccountsQuery->get();

        return view('bureaus.index', compact('bureaus', 'allBureaus', 'biroAccounts', 'search'));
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
     * Pastikan akun yang diubah/dihapus dari modul Biro benar-benar hanya akun ber-role Biro.
     */
    private function ensureTargetIsPureBiroAccount(User $target): void
    {
        if (! $target->hasRole(Roles::BIRO) || $target->hasAnyRole(Roles::internal())) {
            abort(403, 'Hanya akun dengan peran Biro yang dapat dikelola pada halaman ini.');
        }
    }
}
