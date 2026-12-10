<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BirthdayController extends Controller
{
    private function today(): Carbon { return now('Asia/Jakarta'); }

    private function employees(Carbon $today)
    {
        return DB::table('users')->whereNotNull('birth_date')
            ->whereMonth('birth_date', $today->month)->whereDay('birth_date', $today->day)
            ->whereRaw("LOWER(TRIM(COALESCE(status, 'aktif'))) NOT IN ('nonaktif', 'non aktif', 'inactive', 'disabled', '0')")
            ->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'foto']);
    }

    private function token(object $user, Carbon $today): string
    {
        return hash_hmac('sha256', $today->toDateString().'|'.$user->id.'|'.$user->foto, (string) config('app.key'));
    }

    private function photoPath(object $user): ?string
    {
        $name = trim((string) $user->foto);
        if (!$name || basename($name) !== $name || str_contains($name, '\\')) return null;
        $path = public_path('foto/'.$name);
        if (!is_file($path)) return null;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        return in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ? $path : null;
    }

    public function calendar()
    {
        $people = DB::table('users')->whereNotNull('birth_date')
            ->whereRaw("LOWER(TRIM(COALESCE(status, 'aktif'))) NOT IN ('nonaktif', 'non aktif', 'inactive', 'disabled', '0')")
            ->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'birth_date'])
            ->map(fn($user) => ['id' => 'birthday-'.$user->id, 'name' => $user->nama_lengkap,
                'month' => (int) substr($user->birth_date, 5, 2), 'day' => (int) substr($user->birth_date, 8, 2)]);
        return response()->json(['data' => $people])->header('Cache-Control', 'no-store');
    }

    public function show()
    {
        $today = $this->today();
        $people = $this->employees($today)->map(fn($user) => [
            'name' => $user->nama_lengkap,
            'photo_path' => $this->photoPath($user) ? '/public/birthdays/photo/'.$this->token($user, $today) : null,
        ]);
        return response()->json(['data' => ['date' => $today->toDateString(), 'expires_at' => $today->copy()->addDay()->startOfDay()->toIso8601String(), 'people' => $people]])->header('Cache-Control', 'no-store');
    }

    public function photo(Request $request, string $token)
    {
        $today = $this->today();
        foreach ($this->employees($today) as $user) {
            if (!hash_equals($this->token($user, $today), $token)) continue;
            $path = $this->photoPath($user);
            abort_unless($path, 404);
            return response()->file($path, ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
        }
        abort(404);
    }
}