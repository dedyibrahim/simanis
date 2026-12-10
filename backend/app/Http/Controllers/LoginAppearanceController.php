<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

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
        $data['photos'] = DB::table('login_appearance_photos')->orderBy('sort_order')->get(['id', 'image_hash', 'position'])->map(fn($photo) => ['id' => $photo->id, 'path' => '/public/login-appearance/photo/'.$photo->image_hash, 'position' => $photo->position])->all();
        $data['photo_path'] = $data['photos'][0]['path'] ?? ($hash ? '/public/login-appearance/photo/'.$hash : null);
        return $data;
    }

    public function show()
    {
        return response()->json(['data' => $this->profile()])->header('Cache-Control', 'no-store');
    }

    public function photo(Request $request, string $hash)
    {
        $row = DB::table('login_appearance_photos')->where('image_hash', $hash)->first(['image_data', 'image_mime']) ?? DB::table('login_appearances')->where('id', 1)->where('image_hash', $hash)->first(['image_data', 'image_mime']);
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
            'photos' => ['sometimes', 'array'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'gallery_mode' => ['sometimes', 'boolean'],
            'append_mode' => ['sometimes', 'boolean'],
            'upload_id' => ['nullable', 'uuid'],
            'keep_photos' => ['sometimes', 'array'],
            'keep_photos.*' => ['required', 'uuid', 'distinct'],
            'photo_positions' => ['sometimes', 'array'],
            'photo_positions.*' => [Rule::in(['top', 'center', 'bottom'])],
            'photo_order' => ['sometimes', 'array'],
            'photo_order.*' => ['required', 'string', 'max:40', 'distinct'],
            'new_positions' => ['sometimes', 'array'],
            'new_positions.*' => [Rule::in(['top', 'center', 'bottom'])],
        ]);
        $uploads = $request->file('photos', []);
        if ($request->hasFile('photo')) {
            abort_if($uploads, 422, 'Gunakan satu cara unggah foto.');
            $uploads = [$request->file('photo')];
        }
        abort_if($uploads && $request->boolean('remove_photo'), 422, 'Pilih unggah foto atau kembali ke foto bawaan.');
        abort_if(array_sum(array_map(fn($file) => $file->getSize(), $uploads)) > 6 * 1024 * 1024, 422, 'Total unggahan maksimal 6 MB per penyimpanan.');
        abort_if($request->boolean('append_mode') && (count($uploads) !== 1 || empty($data['upload_id']) || $request->has('photo_order') || $request->boolean('remove_photo') || $request->hasFile('photo')), 422, 'Unggah bertahap memerlukan satu foto dan ID unggahan.');
        DB::transaction(function () use ($request, $data, $uploads) {
            DB::table('login_appearances')->insertOrIgnore(array_merge(self::DEFAULTS, ['id' => 1, 'created_at' => now(), 'updated_at' => now()]));
            DB::table('login_appearances')->where('id', 1)->lockForUpdate()->first(['id']);
            $existing = DB::table('login_appearance_photos')->orderBy('sort_order')->get(['id', 'position']);
            $keep = $request->boolean('gallery_mode') || $request->has('keep_photos') ? $request->input('keep_photos', []) : $existing->pluck('id')->all();
            if ($request->boolean('append_mode')) $keep = $existing->pluck('id')->all();
            // The previous single-photo client replaces the gallery only when a photo is uploaded.
            if ($request->hasFile('photo') || $request->boolean('remove_photo')) $keep = [];
            abort_if(count(array_diff($keep, $existing->pluck('id')->all())) > 0, 422, 'Pilihan foto sudah berubah. Muat ulang sebelum menyimpan.');
            DB::table('login_appearance_photos')->whereNotIn('id', $keep)->delete();
            if (!$request->boolean('append_mode')) foreach ($keep as $index => $id) DB::table('login_appearance_photos')->where('id', $id)->update([
                'sort_order' => $index,
                'position' => $data['photo_positions'][$id] ?? ($request->has('photo_positions') ? $existing->firstWhere('id', $id)->position : $data['position']),
                'updated_at' => now(),
            ]);
            $newIds = [];
            foreach ($uploads as $index => $file) {
                $bytes = file_get_contents($file->getRealPath());
                $id = $request->boolean('append_mode') ? $data['upload_id'] : (string) Str::uuid();
                $newIds['new:'.$index] = $id;
                $previous = DB::table('login_appearance_photos')->where('id', $id)->first(['image_hash']);
                if ($previous) {
                    abort_unless(hash_equals($previous->image_hash, hash('sha256', $bytes)), 422, 'ID unggahan telah digunakan untuk foto lain.');
                    continue;
                }
                DB::table('login_appearance_photos')->insert(['id' => $id, 'image_data' => base64_encode($bytes), 'image_mime' => $file->getMimeType(), 'image_hash' => hash('sha256', $bytes), 'position' => $data['new_positions'][$index] ?? $data['position'], 'sort_order' => count($keep) + $index, 'created_at' => now(), 'updated_at' => now()]);
            }
            if ($request->has('photo_order')) {
                $references = array_merge($keep, array_keys($newIds)); $order = $data['photo_order'];
                abort_unless(count($order) === count($references) && !array_diff($order, $references), 422, 'Urutan foto tidak valid.');
                foreach ($order as $index => $reference) DB::table('login_appearance_photos')->where('id', $newIds[$reference] ?? $reference)->update(['sort_order' => $index]);
            }
            $changes = array_intersect_key($data, self::DEFAULTS);
            // Retain the old endpoint shape without storing a second copy of each image.
            $changes += ['image_data' => null, 'image_mime' => null, 'image_hash' => null, 'updated_by' => $request->user()->id, 'updated_at' => now()];
            DB::table('login_appearances')->where('id', 1)->update($changes);
        }, 3);
        return response()->json(['message' => 'Tampilan login berhasil disimpan.', 'data' => $this->profile()]);
    }
}