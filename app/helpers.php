<?php

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $value, int $decimals = 0): string
    {
        $currency = setting('currency', 'Rp');
        $value = (float) $value;
        $prefix = $value < 0 ? '-' : '';

        return $prefix.$currency.' '.number_format(abs($value), $decimals, ',', '.');
    }
}

if (! function_exists('qty')) {
    /** Format jumlah: 12 -> "12", 12.5 -> "12,5" */
    function qty(float|int|string|null $value): string
    {
        $value = (float) $value;
        $str = rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');

        return $str === '' || $str === '-' ? '0' : $str;
    }
}

if (! function_exists('tgl')) {
    function tgl(mixed $date, string $format = 'd M Y'): string
    {
        if (! $date) {
            return '-';
        }

        return \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat($format);
    }
}

if (! function_exists('activity')) {
    function activity(string $action, string $description, ?Model $subject = null): void
    {
        ActivityLog::record($action, $description, $subject);
    }
}

if (! function_exists('upload_image')) {
    /** Simpan gambar langsung ke public/uploads/{dir} (tanpa perlu storage:link). */
    function upload_image(UploadedFile $file, string $dir): string
    {
        $folder = public_path('uploads/'.$dir);
        if (! is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
        $name = Str::random(20).'.'.($file->guessExtension() ?: 'jpg');
        $file->move($folder, $name);

        return $dir.'/'.$name;
    }
}

if (! function_exists('delete_upload')) {
    function delete_upload(?string $path): void
    {
        if ($path && is_file(public_path('uploads/'.$path))) {
            @unlink(public_path('uploads/'.$path));
        }
    }
}

if (! function_exists('upload_url')) {
    function upload_url(?string $path): ?string
    {
        return $path ? asset('uploads/'.$path) : null;
    }
}

if (! function_exists('icon_svg')) {
    /** Isi (inner) SVG ikon Lucide dari resources/icons. */
    function icon_svg(string $name): string
    {
        static $cache = [];
        if (! isset($cache[$name])) {
            $file = resource_path("icons/{$name}.svg");
            $svg = is_file($file) ? file_get_contents($file) : '';
            $cache[$name] = preg_match('/<svg[^>]*>(.*)<\/svg>/s', $svg, $m) ? trim($m[1]) : '<circle cx="12" cy="12" r="9"/>';
        }

        return $cache[$name];
    }
}

if (! function_exists('report_cell')) {
    function report_cell(string $type, mixed $v): string
    {
        return match ($type) {
            'num' => $v === '' || $v === null ? '' : qty($v),
            'money' => $v === '' || $v === null ? '' : rupiah($v),
            'pct' => $v === '' || $v === null ? '' : number_format((float) $v, 1, ',', '.').'%',
            'date' => $v ? tgl($v) : '',
            default => (string) $v,
        };
    }
}

if (! function_exists('short_money')) {
    /** Format ringkas untuk tabel padat: 12,5 jt / 1.250.000 */
    function short_money(float|int|string|null $n): string
    {
        $n = (float) $n;

        return abs($n) >= 1000000 ? number_format($n / 1000000, 1, ',', '.').' jt' : number_format($n, 0, ',', '.');
    }
}
