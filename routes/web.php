<?php

use App\Http\Controllers\ActivityMatrixController;
use App\Http\Controllers\ActivityPackageController;
use App\Http\Controllers\aktivitasController;
use App\Http\Controllers\aturAktivitasController;
use App\Http\Controllers\BadgeController;
use App\Http\Controllers\guruController;
use App\Http\Controllers\loginController;
use App\Http\Controllers\nilaicontroller;
use App\Http\Controllers\registerController;
use App\Http\Controllers\siswaController;
use App\Http\Controllers\SoalController;
use App\Http\Controllers\Guru\EvaluasiController;
use App\Http\Controllers\Guru\DataSiswaController;
use App\Http\Controllers\ActivityGroupController;
use App\Http\Controllers\ActivityGroupAnswerController;
use App\Http\Controllers\ActivityGroupRatingController;

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
});



Route::post('/activity/saveResult', [aktivitasController::class, 'saveResult'])->name('activity.saveResult');

Route::post('/guru/aktivitas/{idActivity}/koreksi/{idUser}/simpan', [nilaicontroller::class, 'simpanKoreksiSiswa'])->name('guru.koreksi.simpan');

Route::middleware(['auth', RoleMiddleware::class . ':student'])->group(function () {

    Route::get('/dashboardsiswa', [siswaController::class, 'dashboardSiswa'])
        ->name('dashboard.siswa');

    Route::get('/aktivitassiswa', [aktivitasController::class, 'aktivitasSiswa'])
        ->name('siswa.aktivitas');

    Route::get('/activity/{id}', [aktivitasController::class, 'show'])->name('activity.show');

    Route::get('/activity/{id}/group/answer', [ActivityGroupAnswerController::class, 'show'])->name('activity.group.answer');
    Route::post('/activity/{id}/group/answer', [ActivityGroupAnswerController::class, 'save'])->name('activity.group.answer.save');

    Route::get('/activity/{id}/group/rating', [ActivityGroupRatingController::class, 'index'])
        ->name('activity.group.rating');

    Route::post('/activity/{id}/group/rating', [ActivityGroupRatingController::class, 'save'])
        ->name('activity.group.rating.save');
    Route::post('/activity/{id}/group/finish', [ActivityGroupRatingController::class, 'finish'])
        ->name('activity.group.finish');

    Route::get('/activity/{id}/start', [aktivitasController::class, 'start']);
    Route::get('/activity/{id}/question', [aktivitasController::class, 'getQuestion']);
    Route::post('/activity/{id}/submit', [aktivitasController::class, 'submitAnswer']);
    Route::post('/activity/{id}/finish', [aktivitasController::class, 'finishTest']);
    Route::post('/badges/claim', [BadgeController::class, 'claim'])->name('badges.claim');
    Route::get('/badges/{id}/eligibility', [BadgeController::class, 'eligibility'])->name('badges.eligibility');
    Route::post('/student/gabung-kelas', [siswaController::class, 'gabungKelasSiswa'])->name('student.gabungKelas');
});

Route::middleware(['auth', RoleMiddleware::class . ':teacher'])->group(function () {
    Route::get('/dashboardguru', [guruController::class, 'dashboardGuru'])->name('dashboardGuru');
    //manajemen siswa
    Route::get('/datasiswa', [guruController::class, 'dataSiswa'])->name('dataSiswa');
    Route::get('/dataSiswa/export', [guruController::class, 'exportSiswa'])->name('dataSiswa.export');
    Route::post('/dataSiswa/update', [guruController::class, 'updateSiswa'])->name('dataSiswa.update');

    //manajemen kelas
    Route::get('/datakelas', [guruController::class, 'kelasGuru'])->name('kelasGuru');
    Route::post('/kelas/tambah', [guruController::class, 'tambahKelas'])->name('kelas.tambah');
    Route::post('/kelas/gabung', [guruController::class, 'gabungKelas'])->name('kelas.gabung');

    // Edit / Update / Delete (pastikan berada di group middleware auth)
    Route::put('/kelas/{id}', [guruController::class, 'updateKelas'])->name('kelas.update');
    Route::delete('/kelas/{id}', [guruController::class, 'hapusKelas'])->name('kelas.hapus');

    //manajemen subject
    Route::get('/datamatapelajaran', [guruController::class, 'dataSubject'])->name('guru.dataSubject');
    Route::post('/guru/subject/tambah', [guruController::class, 'tambahSubject'])->name('guru.subject.tambah');
    Route::put('/guru/subject/update/{id}', [guruController::class, 'updateSubject'])->name('guru.subject.update');
    Route::delete('/guru/subject/hapus/{id}', [guruController::class, 'hapusSubject'])->name('guru.subject.hapus');

    // manajemen topik
    Route::get('/datatopik', [guruController::class, 'tampilanTopik'])->name('guru.topik.tampilan');
    Route::post('/simpan-topik', [guruController::class, 'simpanTopik'])->name('guru.topik.simpan');
    Route::get('/guru/topik/{id}', [guruController::class, 'detail'])->name('guru.topik.detail');
    Route::put('/ubah-topik/{id}', [guruController::class, 'ubahTopik'])->name('guru.topik.ubah');
    Route::delete('/hapus-topik/{id}', [guruController::class, 'hapusTopik'])->name('guru.topik.hapus');

    //manajemen aktivitas
    Route::get('/dataaktivitas', [guruController::class, 'tampilAktivitas'])->name('guru.aktivitas.tampil');
    Route::post('/aktivitas/simpan', [guruController::class, 'simpanAktivitas'])->name('guru.aktivitas.simpan');
    Route::put('/aktivitas/ubah/{id}', [guruController::class, 'ubahAktivitas'])->name('guru.aktivitas.ubah');
    Route::delete('/aktivitas/hapus/{id}', [guruController::class, 'hapusAktivitas'])->name('guru.aktivitas.hapus');
    Route::delete('/guru/aktivitas/{id}/hapus-nilai', [nilaicontroller::class, 'hapusNilai'])->name('guru.nilai.hapus');

    // Manajemen Data Siswa (Panel Guru)
    Route::get('/guru/datasiswa', [DataSiswaController::class, 'index'])->name('guru.datasiswa');
    Route::get('/guru/{student}', [DataSiswaController::class, 'show'])->name('guru.detailsiswa');
    Route::delete('/guru/kelas/{class}/{student}', [DataSiswaController::class, 'removeFromClass'])->name('guru.siswa.remove');

    // =============================
    // 🟦 1. Halaman Atur Soal (GET)
    // =============================
    Route::get(
        '/guru/aktivitas/{id}/atur-soal',
        [aturAktivitasController::class, 'halamanAturSoal']
    )->name('guru.aktivitas.aturSoal');

    // =============================
    // 🟩 2. AJAX Ambil Soal (POST)
    // =============================
    Route::post(
        '/guru/ambil-soal/{id}',
        [aturAktivitasController::class, 'ambilSoalAjax']
    );

    // =============================
    // 🟧 3. Simpan Pilihan Soal (POST)
    // =============================
    Route::post(
        '/guru/simpan-atur-soal/{id}',
        [aturAktivitasController::class, 'simpanAturSoal']
    )->name('guru.simpanAturSoal');
    // =============================
    // ➕ Tambah 1 Soal ke Terpilih (POST)
    // =============================
    Route::post(
        '/guru/tambah-soal-manual/{id}',
        [aturAktivitasController::class, 'tambahSoalManual']
    );

    // =============================
    // ❌ Hapus 1 Soal dari Terpilih (POST)
    // =============================
    Route::post(
        '/guru/hapus-soal-manual/{id}',
        [aturAktivitasController::class, 'hapusSoalManual']
    );
    Route::post(
        '/guru/clear-all/{id}',
        [aturAktivitasController::class, 'clearAll']
    );

    Route::get('/get-question/{id}', [aturAktivitasController::class, 'getQuestion']);

    // Monitoring
    Route::get(
        '/guru/aktivitas/{activity}/monitoring',
        [EvaluasiController::class, 'detailJawaban']
    )->name('guru.monitoring');

    Route::get('/guru/aktivitas/{activity}/kelompok/{group}/penilaian', [EvaluasiController::class, 'formPenilaian'])
        ->name('guru.penilaian.form');
    Route::post('/guru/aktivitas/{activity}/kelompok/{group}/penilaian', [EvaluasiController::class, 'simpanPenilaian'])
        ->name('guru.penilaian.simpan');

    // Koreksi Jawaban Siswa (Mode 2)
    Route::get('/guru/aktivitas/{idActivity}/koreksi/{idUser}', [App\Http\Controllers\nilaicontroller::class, 'koreksiJawabanSiswa'])->name('guru.koreksi.mode2');

    //manajemen soal
    Route::get('/datasoal', [guruController::class, 'tampilanSoal'])->name('tampilanSoal');
    Route::get('/soal/tambah', [guruController::class, 'tambahSoal'])->name('tambahSoal');
    Route::post('/soal/simpan', [guruController::class, 'simpanSoal'])->name('simpanSoal');
    Route::get('/soal/edit/{id}', [guruController::class, 'editSoal'])->name('editSoal');
    Route::post('/soal/update/{id}', [guruController::class, 'updateSoal'])->name('updateSoal');
    Route::delete('/soal/hapus/{id}', [guruController::class, 'hapusSoal'])->name('hapusSoal');
    Route::post('/edit-topik-soal/{id}', [guruController::class, 'editTopikSoal'])->name('guru.soal.editTopik');

    //generate soal otomatis
    Route::get('/generate-soal', [SoalController::class, 'showGenerator'])->name('generateSoal');
    Route::post('/generate-soal', [SoalController::class, 'generateAI'])->name('generateSoal.post');
    Route::post('/import-question-json', [SoalController::class, 'importQuestionJson'])->name('importQuestionJson');

    // halaman daftar data nilai (card per kelas)
    Route::get('/data-nilai', [nilaicontroller::class, 'index'])->name('data.nilai');

    // detail nilai per aktivitas (menampilkan activity_result.nilai_akhir + nama siswa)
    Route::get('/detail-nilai/{activity}', [nilaicontroller::class, 'showActivity'])->name('detail.nilai');

    //export nilai semua aktivitas semua kelas
    Route::get('/guru/datanilai/export-xlsx', [nilaicontroller::class, 'exportClassesExcel'])->name('guru.datanilai.export');
    Route::get('/guru/datanilai/export-class/{classId}', [nilaicontroller::class, 'exportClassExcel'])->name('guru.datanilai.exportClass');

    //paket
    Route::post('/activity/{id}/package/create', [ActivityPackageController::class, 'store'])
        ->name('activity.package.create');

    Route::get('/activity-packages', [ActivityPackageController::class, 'index'])
        ->name('activity.packages.list'); // list available packages (for klaim)

    Route::post('/activity-package/{id}/claim', [ActivityPackageController::class, 'claim'])
        ->name('activity.package.claim');

    Route::get('/activity-package/{id}/download', [ActivityPackageController::class, 'download'])
        ->name('activity.package.download');


    // halaman list (tanpa parameter)
    Route::get(
        '/activity-matrix',
        [ActivityMatrixController::class, 'list']
    )->name('activity.matrix.list');

    // halaman matriks (PAKAI parameter)
    Route::get(
        '/activity/{activity}/class/{class}/matrix',
        [ActivityMatrixController::class, 'index']
    )->name('activity.matrix');

    Route::get(
        '/activity/{activity}/class/{class}/matrix/export',
        [ActivityMatrixController::class, 'exportExcel']
    )->name('activity.matrix.export');

    // =============================
    // 👥 Manajemen Kelompok Aktivitas
    // =============================
    Route::get('/guru/aktivitas/{activity}/kelompok', [ActivityGroupController::class, 'index'])
        ->name('guru.activity.groups');

    Route::post('/guru/aktivitas/{activity}/kelompok', [ActivityGroupController::class, 'store'])
        ->name('guru.activity.groups.store');

    Route::post('/guru/aktivitas/{activity}/kelompok/random', [ActivityGroupController::class, 'random'])
        ->name('guru.activity.groups.random');

    Route::delete('/guru/aktivitas/{activity}/kelompok/{group}', [ActivityGroupController::class, 'destroy'])
        ->name('guru.activity.groups.destroy');

    Route::get('/guru/aktivitas/{activity}/kelompok/{group}/edit', [ActivityGroupController::class, 'edit'])
        ->name('guru.activity.groups.edit');

    Route::put('/guru/aktivitas/{activity}/kelompok/{group}', [ActivityGroupController::class, 'updateMembers'])
        ->name('guru.activity.groups.update');
});


//route login dan logut
Route::get('/login', [loginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [loginController::class, 'login'])->name('login.process');
Route::post('/logout', [loginController::class, 'logout'])->name('logout');


Route::get('/register', [registerController::class, 'showForm'])->name('register.form');
Route::post('/register', [registerController::class, 'register'])->name('register.submit');

Route::get('/tentang', function () {
    return view('home.tentang');
});
