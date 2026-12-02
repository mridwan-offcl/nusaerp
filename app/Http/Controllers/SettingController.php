<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('settings');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'], 'company_address' => ['nullable', 'string', 'max:300'], 'company_phone' => ['nullable', 'string', 'max:40'],
            'company_email' => ['nullable', 'email', 'max:120'], 'company_npwp' => ['nullable', 'string', 'max:30'], 'currency' => ['required', 'string', 'max:8'],
            'tax_rate' => ['required', 'numeric', 'between:0,100'], 'po_approval_threshold' => ['required', 'numeric', 'min:0'], 'default_min_stock' => ['required', 'numeric', 'min:0'],
            'per_page' => ['required', 'integer', 'min:5', 'max:100'], 'lock_date' => ['nullable', 'date', 'before_or_equal:today'],
            'work_start' => ['required', 'date_format:H:i'], 'work_end' => ['required', 'date_format:H:i'], 'late_tolerance' => ['required', 'integer', 'between:0,120'],
            'work_days_per_month' => ['required', 'integer', 'between:15,31'], 'overtime_rate' => ['required', 'numeric', 'min:0'],
            'bpjs_health_rate' => ['required', 'numeric', 'between:0,10'], 'bpjs_labor_rate' => ['required', 'numeric', 'between:0,10'],
            'password_min_length' => ['required', 'integer', 'between:6,32'], 'realtime_refresh' => ['required', 'integer', 'between:15,600'], 'logo' => ['nullable', 'image', 'max:2048'],
        ], [], ['company_name' => 'nama perusahaan', 'tax_rate' => 'tarif PPN', 'lock_date' => 'tanggal kunci periode']);

        foreach ($data as $key => $value) {
            if ($key !== 'logo') {
                Setting::put($key, $value);
            }
        }
        foreach (['enforce_credit_limit', 'allow_negative_stock', 'force_https'] as $flag) {
            Setting::put($flag, $request->boolean($flag) ? '1' : '0');
        }

        if ($request->hasFile('logo')) {
            delete_upload(setting('logo'));
            Setting::put('logo', upload_image($request->file('logo'), 'branding'));
        } elseif ($request->boolean('remove_logo')) {
            delete_upload(setting('logo'));
            Setting::put('logo', null);
        }

        activity('update', 'Mengubah pengaturan aplikasi');

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
