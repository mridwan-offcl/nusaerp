<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Pusat keamanan & integrasi: cadangan data, API token, riwayat login. */
class SecurityController extends Controller
{
    private function backupDir(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }

    public function index()
    {
        $files = collect(glob($this->backupDir().'/*.sql') ?: [])->map(fn ($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)])->sortByDesc('time')->values();
        $users = User::where('is_active', true)->get();
        $checks = [
            ['Mode produksi & debug dimatikan', ! config('app.debug') && config('app.env') === 'production', 'APP_ENV=production dan APP_DEBUG=false pada file .env'],
            ['HTTPS dipaksa', (bool) setting('force_https') || request()->isSecure(), 'Aktifkan "Paksa HTTPS" di Pengaturan bila sudah memakai SSL'],
            ['Kebijakan password kuat', (int) setting('password_min_length', 8) >= 8, 'Panjang minimum password: '.setting('password_min_length', 8).' karakter + huruf & angka'],
            ['Pembatasan percobaan login', true, 'Maksimal 5 percobaan per menit per email & IP'],
            ['Autentikasi dua faktor (admin)', User::where('role', 'admin')->where('two_factor_enabled', true)->exists(), 'Aktifkan 2FA pada akun Administrator di halaman Profil'],
            ['Cadangan data tersedia', $files->isNotEmpty(), 'Buat cadangan database secara berkala'],
            ['Penguncian periode akuntansi', (bool) setting('lock_date'), 'Kunci periode agar transaksi lama tidak bisa diubah'],
        ];

        return view('security.index', [
            'files' => $files, 'tokens' => ApiToken::with('user')->latest()->get(), 'logs' => LoginLog::with('user')->latest('id')->limit(40)->get(),
            'stats' => ['ok' => LoginLog::where('success', true)->where('created_at', '>=', now()->subDays(7))->count(), 'fail' => LoginLog::where('success', false)->where('created_at', '>=', now()->subDays(7))->count(), 'twofa' => $users->where('two_factor_enabled', true)->count(), 'users' => $users->count()],
            'checks' => $checks, 'newToken' => session('new_token'), 'baseUrl' => url('/api/v1'),
        ]);
    }

    // ---------------------------------------------------------------- cadangan database (PHP murni)

    public function backup()
    {
        $pdo = DB::connection()->getPdo();
        $name = 'backup-'.config('database.connections.mysql.database').'-'.date('Ymd-His').'.sql';
        $path = $this->backupDir().'/'.$name;
        $h = fopen($path, 'w');
        fwrite($h, "-- Cadangan ".config('app.name').' · '.now()->toDateTimeString()."\n-- Dibuat oleh pengguna: ".auth()->user()->email."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach ($pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM) as [$table]) {
            if (in_array($table, ['sessions', 'cache', 'cache_locks'], true)) {
                continue;
            }
            $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_NUM)[1];
            fwrite($h, "DROP TABLE IF EXISTS `{$table}`;\n{$create};\n\n");
            $stmt = $pdo->query("SELECT * FROM `{$table}`", \PDO::FETCH_NUM);
            $batch = [];
            while ($row = $stmt->fetch()) {
                $batch[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)).')';
                if (count($batch) >= 200) {
                    fwrite($h, "INSERT INTO `{$table}` VALUES ".implode(",\n", $batch).";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($h, "INSERT INTO `{$table}` VALUES ".implode(",\n", $batch).";\n");
            }
            fwrite($h, "\n");
        }
        fwrite($h, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($h);
        activity('other', "Membuat cadangan database {$name}");

        return back()->with('success', "Cadangan {$name} (".number_format(filesize($path) / 1024, 0, ',', '.').' KB) berhasil dibuat.');
    }

    private function safeFile(string $file): string
    {
        abort_unless(preg_match('/^backup-[A-Za-z0-9_\-]+\.sql$/', $file), 404);
        $path = $this->backupDir().'/'.$file;
        abort_unless(is_file($path), 404);

        return $path;
    }

    public function download(string $file)
    {
        $path = $this->safeFile($file);
        activity('other', "Mengunduh cadangan {$file}");

        return response()->download($path, $file, ['Content-Type' => 'application/sql']);
    }

    public function deleteBackup(string $file)
    {
        @unlink($this->safeFile($file));
        activity('delete', "Menghapus cadangan {$file}");

        return back()->with('success', 'Cadangan dihapus.');
    }

    // ---------------------------------------------------------------- API token

    public function createToken(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'days' => ['nullable', 'integer', 'min:1', 'max:3650']], [], ['name' => 'nama token', 'days' => 'masa berlaku']);
        $plain = 'erp_'.Str::random(40);
        ApiToken::create([
            'user_id' => $request->user()->id, 'name' => $data['name'], 'token_hash' => ApiToken::hash($plain), 'token_hint' => substr($plain, 0, 8).'…',
            'expires_at' => ! empty($data['days']) ? now()->addDays((int) $data['days']) : null,
        ]);
        activity('create', "Membuat API token {$data['name']}");

        return back()->with('success', 'Token dibuat. Salin sekarang — token tidak akan ditampilkan lagi.')->with('new_token', $plain);
    }

    public function revokeToken(ApiToken $token)
    {
        $token->delete();
        activity('delete', "Mencabut API token {$token->name}");

        return back()->with('success', 'Token dicabut.');
    }
}
