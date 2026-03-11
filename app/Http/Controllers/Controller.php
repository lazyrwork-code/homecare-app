<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Homecare-go API",
 *     description="API Documentation for Admin Homecare"
 * )
 * @OA\Server(
 *     url="http://localhost:8000",
 *     description="Local Development"
 * )
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="Token"
 * )
 * 
 * @OA\Tag(name="Ping", description="Health check dan endpoint sederhana untuk pengujian koneksi.")
 * @OA\Tag(name="Information", description="Endpoint publik: layanan, berita, kebijakan privasi, FAQ, metode pembayaran.")
 * @OA\Tag(name="Customer Service", description="Kontak CS publik, ambil CS aktif, dan generate URL WhatsApp.")
 * 
 * @OA\Tag(name="User - Auth", description="Registrasi, login, OTP, Google auth, lupa/reset password (User).")
 * @OA\Tag(name="User - Profile", description="Profil user yang login. Admin: kelola akun user dan admin.")
 * @OA\Tag(name="User - Patient Data", description="Kelola data pasien milik user yang login.")
 * @OA\Tag(name="Order - Pengguna", description="Kelola pesanan pasien: list, buat, detail, status, ubah, batalkan.")
 * @OA\Tag(name="User - Visit Notes", description="Lihat catatan kunjungan pada order milik user.")
 * @OA\Tag(name="User - Ratings", description="User memberi rating ke caregiver.")
 * 
 * @OA\Tag(name="Caregiver - Auth", description="Registrasi, login, Google auth, lupa/reset password (Caregiver).")
 * @OA\Tag(name="Caregiver - Profile", description="Profil perawat yang login dan admin kelola caregiver.")
 * @OA\Tag(name="Caregiver - Layanan", description="Caregiver memilih layanan yang dikuasai.")
 * @OA\Tag(name="Caregiver - Visit Notes", description="Caregiver kelola catatan kunjungan: list, detail, tambah, ubah.")
 * @OA\Tag(name="Caregiver - Ratings", description="Caregiver memberi rating ke user.")
 * 
 * @OA\Tag(name="Addresses", description="Endpoint alamat generik untuk semua role terotentikasi.")
 * @OA\Tag(name="Admin - Addresses", description="Admin kelola alamat milik user.")
 * @OA\Tag(name="Admin - Users", description="Admin kelola akun user (role pengguna).")
 * @OA\Tag(name="Admin - Admins", description="Admin kelola akun admin.")
 * @OA\Tag(name="Admin - Caregivers", description="Admin kelola data caregiver.")
 * @OA\Tag(name="Admin - Patient Data", description="Admin kelola data pasien milik user.")
 * @OA\Tag(name="Admin - Visit Notes", description="Admin kelola catatan kunjungan.")
 * 
 * @OA\Tag(name="Menus", description="Endpoint daftar menu admin yang aktif.")
 * @OA\Tag(name="Chat", description="Endpoint chat realtime antara user dan caregiver berdasarkan order.")
 * @OA\Tag(name="SatuSehat", description="Integrasi pendukung: provinsi/kabupaten/kecamatan/kelurahan/fasyankes.")
 */
abstract class Controller
{
    //
}
