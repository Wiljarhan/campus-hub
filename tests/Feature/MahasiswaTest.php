<?php

namespace Tests\Feature;

use App\Models\Karya;
use App\Models\Kategori;
use App\Models\PermintaanAdopsi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaTest extends TestCase
{
    // Gunakan RefreshDatabase agar setiap tes berjalan di database uji yang bersih
    use RefreshDatabase;

    /**
     * Tes 1: Memastikan karya baru yang diunggah mahasiswa tersimpan dengan status 'menunggu'.
     */
    public function test_karya_baru_yang_diunggah_mahasiswa_tersimpan_dengan_status_menunggu(): void
    {
        // Siapkan data pengguna mahasiswa dan kategori karya
        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
        ]);

        $kategori = Kategori::create([
            'nama_kategori' => 'Aplikasi Web',
        ]);

        // Kirim permintaan POST unggah karya sebagai mahasiswa yang sedang login
        $response = $this->actingAs($mahasiswa)->post(route('mahasiswa.karya.store'), [
            'judul' => 'Sistem Informasi Laboratorium Kampus',
            'kategori_id' => $kategori->id,
            'ringkasan' => 'Aplikasi web untuk mengelola peminjaman alat laboratorium.',
            'link_demo' => 'https://demo.example.com/lab',
            'link_repo' => 'https://github.com/contoh/sistem-lab',
        ]);

        // Pastikan diarahkan kembali ke halaman daftar karya
        $response->assertRedirect(route('mahasiswa.index'));

        // Pastikan data karya tersimpan di database dengan status awal 'menunggu'
        $this->assertDatabaseHas('karyas', [
            'user_id' => $mahasiswa->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Sistem Informasi Laboratorium Kampus',
            'status' => 'menunggu',
        ]);
    }

    /**
     * Tes 2: Memastikan halaman daftar karya hanya menampilkan karya milik mahasiswa yang login.
     */
    public function test_halaman_daftar_karya_hanya_menampilkan_karya_milik_pengguna_yang_login(): void
    {
        // Siapkan dua pengguna mahasiswa yang berbeda dan satu kategori
        $mahasiswaPemilik = User::factory()->create([
            'role' => 'mahasiswa',
        ]);

        $mahasiswaLain = User::factory()->create([
            'role' => 'mahasiswa',
        ]);

        $kategori = Kategori::create([
            'nama_kategori' => 'IoT & Robotika',
        ]);

        // Buat satu karya milik mahasiswa yang akan login
        Karya::create([
            'user_id' => $mahasiswaPemilik->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Karya Milik Pengguna Login',
            'ringkasan' => 'Ringkasan karya milik pengguna yang sedang login.',
            'status' => 'menunggu',
        ]);

        // Buat satu karya milik mahasiswa lain yang tidak boleh tampil
        Karya::create([
            'user_id' => $mahasiswaLain->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Karya Milik Mahasiswa Lain',
            'ringkasan' => 'Ringkasan karya milik mahasiswa lain.',
            'status' => 'terverifikasi',
        ]);

        // Akses halaman daftar karya sebagai mahasiswaPemilik
        $response = $this->actingAs($mahasiswaPemilik)->get(route('mahasiswa.index'));

        // Pastikan halaman terbuka normal, karya sendiri tampil, dan karya orang lain tidak tampil
        $response->assertStatus(200);
        $response->assertSee('Karya Milik Pengguna Login');
        $response->assertDontSee('Karya Milik Mahasiswa Lain');
    }

    /**
     * Tes 3: Memastikan tanggapan 'diterima' pada permintaan adopsi mengubah status di database menjadi 'diterima'.
     */
    public function test_tanggapan_diterima_pada_permintaan_adopsi_mengubah_status_di_database_menjadi_diterima(): void
    {
        // Siapkan data mahasiswa pemilik karya, akun UMKM pengirim, dan kategori
        $mahasiswa = User::factory()->create([
            'role' => 'mahasiswa',
        ]);

        $umkm = User::factory()->create([
            'role' => 'umkm',
        ]);

        $kategori = Kategori::create([
            'nama_kategori' => 'Sistem Informasi',
        ]);

        // Buat karya milik mahasiswa
        $karya = Karya::create([
            'user_id' => $mahasiswa->id,
            'kategori_id' => $kategori->id,
            'judul' => 'Aplikasi Kasir UMKM Digital',
            'ringkasan' => 'Aplikasi pencatatan penjualan harian untuk pelaku usaha kecil.',
            'status' => 'terverifikasi',
        ]);

        // Buat permintaan adopsi dari UMKM dengan status awal 'menunggu'
        $permintaan = PermintaanAdopsi::create([
            'karya_id' => $karya->id,
            'umkm_id' => $umkm->id,
            'pesan' => 'Kami tertarik mengadopsi aplikasi kasir ini untuk toko kami.',
            'status' => 'menunggu',
        ]);

        // Mahasiswa memberikan tanggapan 'diterima' melalui endpoint PATCH respon adopsi
        $response = $this->actingAs($mahasiswa)->patch(route('mahasiswa.adopsi.respon', $permintaan), [
            'status' => 'diterima',
        ]);

        // Pastikan diarahkan kembali ke inbox mahasiswa
        $response->assertRedirect(route('mahasiswa.inbox'));

        // Pastikan status permintaan adopsi di database berubah menjadi 'diterima'
        $this->assertDatabaseHas('permintaan_adopsis', [
            'id' => $permintaan->id,
            'status' => 'diterima',
        ]);
    }
}
