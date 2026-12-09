<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LoginAppearanceController extends Controller
{
    private const DEFAULTS = [
        'heading' => "Setiap akta,\ntertata dengan baik.",
        'description' => 'Satu ruang kerja untuk mengelola pekerjaan Notaris dan PPAT, dari penghadap hingga arsip.',
        'caption' => 'Bekerja bersama. Melayani dengan sepenuh hati.',
        'position' => 'center',
    ];

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->hasRole('Admin', 'Super Admin'), 403, 'Hanya Admin dan Super Admin yang dapat mengubah tampilan login.');
    }

    private function profile(): array
    {
        // Exclude the image payload from JSON; photos have a separate, cacheable endpoint.
        $row = DB::table('login_appearances')->where('id', 1)->first(['heading', 'description', 'caption', 'position', 'image_hash', 'updated_at']);
        $data = $row ? (array) $row : self::DEFAULTS;
        $hash = $data['image_hash'] ?? null;
        unset($data['image_hash']);
        $data['photo_path'] = $hash ? '/public/login-appearance/photo/'.$hash : null;
        return $data;
    }

    public function show()
    {
        return response()->json(['data' => $this->profile()])->header('Cache-Control', 'no-store');
    }

    public function photo(Request $request, string $hash)
    {
        $row = DB::table('login_appearances')->where('id', 1)->where('image_hash', $hash)->first(['image_data', 'image_mime']);
        abort_unless($row && $row->image_data, 404);
        $response = response(base64_decode($row->image_data, true), 200, [
            'Content-Type' => $row->image_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400, immutable',
        ])->setEtag($hash);
        $response->isNotModified($request);
        return $response;
    }

    public function update(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'heading' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:300'],
            'caption' => ['required', 'string', 'max:160'],
            'position' => ['required', Rule::in(['top', 'center', 'bottom'])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'remove_photo' => ['sometimes', 'boolean'],
        ]);
        abort_if($request->hasFile('photo') && $request->boolean('remove_photo'), 422, 'Pilih unggah foto baru atau kembalikan foto bawaan.');
        DB::transaction(function () use ($request, $data) {
            // A singleton row and row lock keep concurrent admin edits consistent.
            DB::table('login_appearances')->insertOrIgnore(array_merge(self::DEFAULTS, ['id' => 1, 'created_at' => now(), 'updated_at' => now()]));
            DB::table('login_appearances')->where('id', 1)->lockForUpdate()->first(['id']);
            $changes = array_intersect_key($data, self::DEFAULTS);
            $changes['updated_by'] = $request->user()->id;
            $changes['updated_at'] = now();
            if ($request->hasFile('photo')) {
                $file = $request->file('photo');
                $bytes = file_get_contents($file->getRealPath());
                // Store only this small branding photo in DB so both HA nodes share the same image.
                $changes += ['image_data' => base64_encode($bytes), 'image_mime' => $file->getMimeType(), 'image_hash' => hash('sha256', $bytes)];
            } elseif ($request->boolean('remove_photo')) {
                $changes += ['image_data' => null, 'image_mime' => null, 'image_hash' => null];
            }
            DB::table('login_appearances')->where('id', 1)->update($changes);
        });
        return response()->json(['message' => 'Tampilan login berhasil disimpan.', 'data' => $this->profile()]);
    }
}