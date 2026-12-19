<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DaftarRequest;
use App\Http\Requests\Auth\MasukRequest;
use App\Models\Pelanggan;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function tampilDaftar(): View
    {
        return view('auth.daftar');
    }

    public function daftar(DaftarRequest $request): RedirectResponse
    {
        $pengguna = DB::transaction(function () use ($request) {
            $pengguna = Pengguna::create([
                'nama' => $request->string('nama')->trim()->toString(),
                'email' => strtolower($request->string('email')->trim()->toString()),
                'kata_sandi_hash' => Hash::make($request->input('kata_sandi')),
                'peran' => 'pelanggan',
                'status_akun' => 'aktif',
            ]);

            Pelanggan::create([
                'id_pengguna' => $pengguna->id_pengguna,
                'nama_pelanggan' => $pengguna->nama,
                'nomor_telepon' => $request->string('nomor_telepon')->trim()->toString(),
                'jumlah_tidak_hadir' => 0,
                'sering_tidak_hadir' => false,
            ]);

            return $pengguna;
        });

        Auth::login($pengguna);
        $request->session()->regenerate();

        if ($request->session()->has('reservasi_tertunda')) {
            return redirect()->route('pelanggan.reservasi.ringkasan')
                ->with('sukses', 'Akun berhasil dibuat. Silakan tinjau ringkasan reservasi Anda.');
        }

        return redirect()->intended(route('lapangan.index'))
            ->with('sukses', 'Pendaftaran berhasil! Selamat datang di Futcanza.');
    }

    public function tampilMasuk(): View
    {
        return view('auth.masuk');
    }

    public function masuk(MasukRequest $request): RedirectResponse
    {
        $email = strtolower($request->string('email')->trim()->toString());
        $kunciThrottle = 'masuk:' . $email . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($kunciThrottle, 5)) {
            $detik = RateLimiter::availableIn($kunciThrottle);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('auth.throttle', ['seconds' => $detik])]);
        }

        $pengguna = Pengguna::where('email', $email)->first();

        if (! $pengguna || ! Hash::check($request->input('kata_sandi'), $pengguna->kata_sandi_hash)) {
            RateLimiter::hit($kunciThrottle, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        if ($pengguna->status_akun !== 'aktif') {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Hubungi pengelola.']);
        }

        RateLimiter::clear($kunciThrottle);
        Auth::login($pengguna, $request->boolean('ingat_saya'));
        $request->session()->regenerate();

        if ($pengguna->adalahAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($pengguna->adalahPemilik()) {
            return redirect()->intended(route('pemilik.laporan.pendapatan'));
        }

        if ($request->session()->has('reservasi_tertunda')) {
            return redirect()->route('pelanggan.reservasi.ringkasan');
        }

        return redirect()->intended(route('lapangan.index'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda')->with('sukses', 'Anda telah berhasil keluar.');
    }
}
