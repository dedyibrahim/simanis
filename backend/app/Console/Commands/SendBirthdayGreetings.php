<?php
namespace App\Console\Commands;

use App\Services\Waha\WahaClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendBirthdayGreetings extends Command
{
    protected $signature = 'birthdays:send-greetings {--dry-run : Periksa penerima tanpa mengirim atau menyimpan}';
    protected $description = 'Ucapan ulang tahun WhatsApp pagi, sekali per karyawan per tahun';

    public function handle(WahaClient $client): int
    {
        $today = now('Asia/Jakarta');
        if ($today->hour < 7 || $today->hour >= 11) {
            $this->info('Di luar jadwal pagi 07.00?10.59 WIB.'); return self::SUCCESS;
        }
        // Only the writable primary sends, including when PHP runs inside a container.
        if (DB::getDriverName() === 'mysql' && (int) DB::selectOne('SELECT @@read_only AS standby')->standby !== 0) {
            $this->info('Server standby: pengiriman dilewati.'); return self::SUCCESS;
        }
        $users = DB::table('users')->whereNotNull('birth_date')->whereMonth('birth_date', $today->month)
            ->whereDay('birth_date', $today->day)->whereNotNull('phone')->where('phone', '!=', '')
            ->whereRaw("LOWER(TRIM(COALESCE(status, 'aktif'))) NOT IN ('nonaktif', 'non aktif', 'inactive', 'disabled', '0')")
            ->get(['id', 'nama_lengkap', 'phone']);
        $sent = 0; $failed = 0;
        foreach ($users as $user) {
            if (DB::table('birthday_greetings')->where('user_id', $user->id)->where('year', $today->year)->exists()) continue;
            if (!trim($user->phone)) continue;
            if ($this->option('dry-run')) { $this->line('DRY RUN: ulang tahun karyawan #'.$user->id); continue; }
            // Reserve before contacting WA: a concurrent run or uncertain network response must never send twice.
            if (!DB::table('birthday_greetings')->insertOrIgnore(['user_id' => $user->id, 'year' => $today->year,
                'status' => 'processing', 'created_at' => $today, 'updated_at' => $today])) continue;
            try {
                $result = $client->sendMessage($user->phone, "🎂 *Selamat ulang tahun, {$user->nama_lengkap}!*\n\nSemoga selalu sehat, bahagia, dan sukses. Terima kasih atas dedikasi dan kebersamaannya.\n\nSalam hangat,\n*Keluarga SIMANIS*",
                    ['source' => 'employee.birthday', 'recipient_user_id' => $user->id]);
                $success = (bool) ($result['success'] ?? false);
            } catch (\Throwable $error) {
                $success = false;
                Log::error('Ucapan ulang tahun gagal', ['user_id' => $user->id, 'error' => $error->getMessage()]);
            }
            DB::table('birthday_greetings')->where('user_id', $user->id)->where('year', $today->year)
                ->update(['status' => $success ? 'sent' : 'failed', 'sent_at' => $success ? $today : null, 'updated_at' => now()]);
            if ($success) $sent++; else $failed++;
        }
        $this->info("Ucapan ulang tahun: {$sent} terkirim, {$failed} gagal.");
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
