<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private function isAdminOrSuper(?User $user): bool
    {
        $level = strtoupper(trim((string) optional($user)->level_user));
        return in_array($level, ['ADMIN', 'SUPER ADMIN', 'SUPERADMIN'], true);
    }

    private function isSuperAdmin(?User $user): bool
    {
        $level = strtoupper(trim((string) optional($user)->level_user));
        return in_array($level, ['SUPER ADMIN', 'SUPERADMIN'], true);
    }

    private function isSameUser(User $left, User $right): bool
    {
        if ((string) $left->id === (string) $right->id) {
            return true;
        }

        $leftCode = trim((string) $left->id_user);
        $rightCode = trim((string) $right->id_user);

        return $leftCode !== '' && $rightCode !== '' && $leftCode === $rightCode;
    }

    private function buildUsername(string $namaLengkap): string
    {
        $parts = preg_split('/\s+/', trim($namaLengkap));
        $username = strtolower((string) ($parts[0] ?? 'user'));
        return $username !== '' ? $username : 'user';
    }

    private function nextUserCode(): string
    {
        $lastRow = User::query()->orderByDesc('id_user')->first();
        $next = $lastRow ? ((int) $lastRow->id_user + 1) : 1;
        return str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function reportoriumDependencySummary(string $idUser): array
    {
        return [
            'Buku Akta' => DB::table('buku_notaris')->where('id_user', $idUser)->count(),
            'Buku PPAT' => DB::table('buku_ppats')->where('id_user', $idUser)->count(),
            'Buku Legalisasi' => DB::table('buku_legalisasis')->where('id_user', $idUser)->count(),
            'Buku Waarmerking' => DB::table('buku_warmerkings')->where('id_user', $idUser)->count(),
            'Surat Notaris' => DB::table('buku_surat_notaris')->where('pengirim', $idUser)->count(),
            'Surat PPAT' => DB::table('buku_surat_ppats')->where('pengirim', $idUser)->count(),
            'Tanda Terima' => DB::table('tanda_terima')->where('pembuat', $idUser)->count(),
        ];
    }

    public function SaveAccount(Request $request)
    {
        /** @var User|null $authUser */
        $authUser = $request->user();
        if (!$authUser) {
            return response([
                'status' => false,
                'message' => 'Unauthorized.',
                'data' => [],
            ], 401);
        }

        if ($request->exists('birth_date')) {
            abort_unless($this->isAdminOrSuper($authUser), 403, 'Hanya Admin/Super Admin yang dapat mengisi atau mengubah tanggal lahir karyawan.');
            $request->validate(['birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()]]);
        }

        $targetIdUser = trim((string) $request->post('id_user'));
        $isCreate = $targetIdUser === '';

        if ($isCreate) {
            if (!$this->isAdminOrSuper($authUser)) {
                return response([
                    'status' => false,
                    'message' => 'Akses ditolak. Hanya Admin/Super Admin yang boleh menambah user.',
                    'data' => [],
                ], 403);
            }

            $validated = $request->validate([
                'email' => ['required', 'email', 'unique:users,email'],
                'level_user' => ['required', 'string'],
                'nama_lengkap' => ['required', 'string'],
                'phone' => ['required', 'string'],
                'password' => ['required', 'string', 'confirmed', 'min:8'],
                'login_otp_enabled' => ['sometimes', 'boolean'],
            ]);

            $data = [
                'id_user' => $this->nextUserCode(),
                'email' => (string) $validated['email'],
                'username' => $this->buildUsername((string) $validated['nama_lengkap']),
                'level_user' => (string) $validated['level_user'],
                'nama_lengkap' => (string) $validated['nama_lengkap'],
                'phone' => (string) $validated['phone'],
                'password' => Hash::make((string) $validated['password']),
                'login_otp_enabled' => (bool) ($validated['login_otp_enabled'] ?? false),
            ];

            if ($request->exists('birth_date')) $data['birth_date'] = $request->input('birth_date');

            $roleService = app(\App\Services\UserRoleService::class);
            $roles = $roleService->resolve($request, null);
            $data['level_user'] = $roles[0];
            DB::transaction(function () use ($data, $roles, $roleService, $authUser) {
                $created = User::create($data);
                $roleService->sync($created, $roles, $authUser, []);
            });

            return response()->json([
                'status' => true,
                'message' => 'Save New Account Successfully',
                'data' => [],
            ], 200);
        }

        $targetUser = User::query()->where('id_user', $targetIdUser)->first();
        if (!$targetUser) {
            return response([
                'status' => false,
                'message' => 'User tidak ditemukan.',
                'data' => [],
            ], 404);
        }

        if (!$this->isAdminOrSuper($authUser) && !$this->isSameUser($authUser, $targetUser)) {
            return response([
                'status' => false,
                'message' => 'Akses ditolak. Anda hanya boleh mengubah akun sendiri.',
                'data' => [],
            ], 403);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($targetUser->id)],
            'level_user' => ['required', 'string'],
            'nama_lengkap' => ['required', 'string'],
            'phone' => ['required', 'string'],
            'login_otp_enabled' => ['sometimes', 'boolean'],
        ]);

        $data = [
            'email' => (string) $validated['email'],
            'username' => $this->buildUsername((string) $validated['nama_lengkap']),
            'level_user' => $this->isAdminOrSuper($authUser)
                ? (string) $validated['level_user']
                : (string) $targetUser->level_user,
            'nama_lengkap' => (string) $validated['nama_lengkap'],
            'phone' => (string) $validated['phone'],
            'login_otp_enabled' => $this->isAdminOrSuper($authUser)
                ? (bool) ($validated['login_otp_enabled'] ?? $targetUser->login_otp_enabled)
                : (bool) $targetUser->login_otp_enabled,
        ];

        if ($request->exists('birth_date')) $data['birth_date'] = $request->input('birth_date');

        $roleService = app(\App\Services\UserRoleService::class);
        $beforeRoles = $targetUser->roles;
        $roles = $roleService->resolve($request, $targetUser);
        $data['level_user'] = $roles[0];
        DB::transaction(function () use ($targetUser, $data, $roles, $roleService, $authUser, $beforeRoles) {
            $targetUser->update($data);
            $roleService->sync($targetUser, $roles, $authUser, $beforeRoles);
        });

        return response()->json([
            'status' => true,
            'message' => 'Update Account Successfully',
            'data' => [],
        ], 200);
    }

    public function UpdateBirthDate(Request $request)
    {
        abort_unless($this->isAdminOrSuper($request->user()), 403, 'Hanya Admin/Super Admin yang dapat mengubah tanggal lahir karyawan.');
        $data = $request->validate(['id_user' => ['required', 'string', 'exists:users,id_user'], 'birth_date' => ['present', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()]]);
        $target = User::where('id_user', $data['id_user'])->firstOrFail();
        $target->update(['birth_date' => $data['birth_date']]);
        return response()->json(['message' => 'Tanggal lahir karyawan berhasil disimpan.', 'data' => ['birth_date' => $target->birth_date]]);
    }

    public function DeleteAccount(Request $request)
    {
        /** @var User|null $authUser */
        $authUser = $request->user();
        if (!$authUser) {
            return response([
                'status' => false,
                'message' => 'Unauthorized.',
                'data' => [],
            ], 401);
        }

        if (!$this->isAdminOrSuper($authUser)) {
            return response([
                'status' => false,
                'message' => 'Akses ditolak. Hanya Admin/Super Admin yang boleh menghapus user.',
                'data' => [],
            ], 403);
        }

        $validated = $request->validate([
            'id_user' => ['required', 'string'],
        ]);

        $targetUser = User::query()->where('id_user', (string) $validated['id_user'])->first();
        if (!$targetUser) {
            return response([
                'status' => false,
                'message' => 'User tidak ditemukan.',
                'data' => [],
            ], 404);
        }

        if ($this->isSameUser($authUser, $targetUser)) {
            return response([
                'status' => false,
                'message' => 'User aktif tidak bisa dihapus.',
                'data' => [],
            ], 422);
        }

        abort_if($targetUser->hasRole('Admin', 'Super Admin') && !$authUser->hasRole('Super Admin'), 403, 'Hanya Super Admin yang boleh menghapus akun Admin/Super Admin.');
        if (\Illuminate\Support\Facades\Schema::hasTable('archive_events')) {
            abort_if(DB::table('archive_events')->where('actor_id', $targetUser->id)->exists(), 422, 'Akun memiliki riwayat arsip dan harus dipertahankan untuk audit.');
        }
        $dependencySummary = $this->reportoriumDependencySummary((string) $targetUser->id_user);
        $activeDependencies = collect($dependencySummary)
            ->filter(fn ($count) => (int) $count > 0)
            ->map(fn ($count, $label) => $label.' ('.$count.')')
            ->values()
            ->all();

        if (!empty($activeDependencies)) {
            return response([
                'status' => false,
                'message' => 'User tidak bisa dihapus karena masih terikat pekerjaan reportorium.',
                'data' => [
                    'dependencies' => $activeDependencies,
                ],
            ], 422);
        }

        $oldPhoto = trim((string) $targetUser->foto);
        $targetUser->tokens()->delete();
        DB::transaction(function () use ($targetUser) {
            if (\Illuminate\Support\Facades\Schema::hasTable('user_roles')) DB::table('user_roles')->where('user_id', $targetUser->id)->delete();
            $targetUser->delete();
        });

        if ($oldPhoto !== '') {
            $oldPath = public_path('foto' . DIRECTORY_SEPARATOR . $oldPhoto);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return response([
            'status' => true,
            'message' => 'Delete Account Successfully',
            'data' => [],
        ], 200);
    }

    public function DataUser(Request $request)
    {
        /** @var User|null $authUser */
        $authUser = $request->user();
        if (!$authUser) {
            return response([
                'status' => false,
                'message' => 'Unauthorized.',
                'data' => [],
            ], 401);
        }

        $query = User::query();
        if (!$this->isAdminOrSuper($authUser)) {
            $query->where('id', $authUser->id);
        }

        $users = $query
            ->orderBy('nama_lengkap')
            ->get();

        if (!$this->isAdminOrSuper($authUser)) {
            $users->each->makeHidden('login_otp_enabled');
        }

        if ($this->isAdminOrSuper($authUser)) $users->each->makeVisible('birth_date');
        $data = $users->toArray();

        $response = [
            'status' => true,
            'message' => 'Get All Account Successfully',
            'data' => $data,
        ];

        return response($response, 200);
    }

    public function scheduleParticipants(Request $request)
    {
        if (!$request->user()) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.',
                'data' => [],
            ], 401);
        }

        $data = User::query()
            ->select(['id', 'id_user', 'nama_lengkap', 'level_user'])
            ->whereRaw("LOWER(COALESCE(status, 'aktif')) NOT IN ('nonaktif', 'non aktif', 'inactive', 'disabled', '0')")
            ->orderBy('nama_lengkap')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Daftar peserta jadwal aktif berhasil dimuat.',
            'data' => $data,
        ]);
    }

    public function UpdatePassword(Request $request)
    {
        /** @var User|null $authUser */
        $authUser = $request->user();
        if (!$authUser) {
            return response([
                'status' => false,
                'message' => 'Unauthorized.',
                'data' => [],
            ], 401);
        }

        $validated = $request->validate([
            'last_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8'],
            'password_confirmation' => ['required', 'same:new_password'],
        ]);

        if (!Hash::check((string) $validated['last_password'], $authUser->password)) {
            return response([
                'status' => false,
                'message' => 'Password saat ini tidak sesuai.',
                'data' => [],
            ], 422);
        }

        $authUser->update(['password' => Hash::make((string) $validated['new_password'])]);

        return response([
            'status' => true,
            'message' => 'Password Anda berhasil diperbarui.',
            'data' => [],
        ], 200);
    }

    public function ResetUserPassword(Request $request)
    {
        /** @var User|null $authUser */
        $authUser = $request->user();
        if (!$authUser) {
            return response(['status' => false, 'message' => 'Unauthorized.', 'data' => []], 401);
        }

        if (!$this->isSuperAdmin($authUser)) {
            return response([
                'status' => false,
                'message' => 'Akses ditolak. Hanya Super Admin yang dapat mengganti password user lain.',
                'data' => [],
            ], 403);
        }

        $validated = $request->validate([
            'id_user' => ['required', 'string'],
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8'],
            'password_confirmation' => ['required', 'same:new_password'],
        ]);

        if (!Hash::check((string) $validated['current_password'], $authUser->password)) {
            return response([
                'status' => false,
                'message' => 'Password Super Admin tidak sesuai.',
                'data' => [],
            ], 422);
        }

        $targetUser = User::query()->where('id_user', (string) $validated['id_user'])->first();
        if (!$targetUser) {
            return response(['status' => false, 'message' => 'User tidak ditemukan.', 'data' => []], 404);
        }

        $targetUser->update(['password' => Hash::make((string) $validated['new_password'])]);

        return response([
            'status' => true,
            'message' => 'Password '.$targetUser->nama_lengkap.' berhasil diperbarui.',
            'data' => [],
        ], 200);
    }

    public function UploadFoto(Request $request)
    {
        /** @var User|null $authUser */
        $authUser = $request->user();
        if (!$authUser) {
            return response([
                'status' => false,
                'message' => 'Unauthorized.',
                'data' => [],
            ], 401);
        }

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'id_user' => ['nullable', 'string'],
        ]);

        $requestedIdUser = trim((string) ($validated['id_user'] ?? ''));
        $targetIdUser = $requestedIdUser !== '' ? $requestedIdUser : (string) $authUser->id_user;
        $targetUser = User::query()->where('id_user', $targetIdUser)->first();

        if (!$targetUser) {
            return response([
                'status' => false,
                'message' => 'User tidak ditemukan.',
                'data' => [],
            ], 404);
        }

        if (!$this->isAdminOrSuper($authUser) && !$this->isSameUser($authUser, $targetUser)) {
            return response([
                'status' => false,
                'message' => 'Akses ditolak. Anda hanya boleh mengubah foto akun sendiri.',
                'data' => [],
            ], 403);
        }

        $file = $request->file('file');
        $hashName = $file->hashName();
        $targetDirectory = public_path('foto');
        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0755, true);
        }
        $file->move($targetDirectory, $hashName);

        $oldPhoto = trim((string) $targetUser->foto);
        $targetUser->forceFill(['foto' => $hashName])->save();

        if ($oldPhoto !== '' && $oldPhoto !== $hashName) {
            $oldPath = $targetDirectory . DIRECTORY_SEPARATOR . $oldPhoto;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $data = [
            'id_user' => (string) $targetUser->id_user,
            'foto' => $hashName,
        ];

        $response = [
            'status' => true,
            'message' => 'Upload New Profile Image Successfully',
            'data' => $data,
        ];
        return response($response, 200);
    }
}
