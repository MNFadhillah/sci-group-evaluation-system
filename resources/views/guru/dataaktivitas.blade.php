@extends('layouts.main')
@section('dataAktivitas', request()->is('dataaktivitas') ? 'active' : '')
@section('content')
<div class="container-fluid py-3 px-4 d-flex flex-column">

    <div class="d-flex align-items-center gap-2 mb-4">
        <h3 class="fw-bold mb-0">Aktivitas</h3>
        <button type="button"
            class="btn btn-sm btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center"
            style="width:32px;height:32px" data-bs-toggle="modal" data-bs-target="#modalInfoAktivitas"
            title="Informasi Aktivitas">
            <i class="bi bi-info-lg"></i>
        </button>
    </div>

    @if (session('success'))
    <div class="alert alert-success text-center shadow-sm">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
    <div class="alert alert-danger shadow-sm">
        <strong>Gagal menyimpan aktivitas:</strong>
        <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- FORM TAMBAH AKTIVITAS --}}
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-header bg-primary text-white fw-semibold">
            <i class="bi bi-plus-circle me-2"></i> Tambah Aktivitas
        </div>
        <div class="card-body">
            <form action="{{ route('guru.aktivitas.simpan') }}" method="POST">
                @csrf

                {{-- BAGIAN 1: INFORMASI DASAR --}}
                <h6 class="text-uppercase text-muted small fw-bold mb-3">Informasi Dasar</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Judul Aktivitas</label>
                        <input type="text" name="title" class="form-control shadow-sm"
                            placeholder="Masukkan judul aktivitas..." required>
                        @error('title')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="id_topic" class="form-label mb-0">Topik Pembelajaran <span class="text-danger">*</span></label>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalTambahTopikAktivitas">
                                <i class="bi bi-plus-circle me-1"></i> Buat Topik Baru
                            </button>
                        </div>

                        <select name="id_topic" id="id_topic" class="form-select" required>
                            <option value="">-- Pilih Topik --</option>
                            @foreach($topics as $t)
                            <option value="{{ $t->id }}" {{ old('id_topic') == $t->id ? 'selected' : '' }}>
                                [{{ $t->subject->classes->name ?? 'Tanpa Kelas' }}] {{ $t->subject->name ?? '-' }} — {{ $t->title }}
                            </option>
                            @endforeach
                        </select>

                        @if($topics->isEmpty())
                        <div class="form-text text-danger">
                            Belum ada topik pada kelas Anda. Klik tombol <strong>"Buat Topik Baru"</strong> di kanan atas kolom ini terlebih dahulu.
                        </div>
                        @endif
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Deadline</label>
                        <input type="datetime-local" name="deadline" class="form-control shadow-sm" required>
                        @error('deadline')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Durasi (menit)</label>
                        <input type="number" name="durasi_pengerjaan" class="form-control shadow-sm" min="1"
                            placeholder="Isi durasi yang Anda inginkan" required>
                        @error('durasi_pengerjaan')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">KKM</label>
                        <input type="number" name="kkm" class="form-control shadow-sm" min="0"
                            max="100" placeholder="Isi nilai KKM yang Anda inginkan" required>
                        @error('kkm')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- BAGIAN 2: PENGATURAN PENGERJAAN --}}
                <h6 class="text-uppercase text-muted small fw-bold mb-3">Pengaturan Pengerjaan</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Jenis Pengerjaan</label>
                        <div class="d-flex gap-4 border rounded p-2 bg-light">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="is_group_activity"
                                    id="individual_activity_add" value="no" checked>
                                <label class="form-check-label" for="individual_activity_add">Individu</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="is_group_activity"
                                    id="group_activity_add" value="yes">
                                <label class="form-check-label" for="group_activity_add">Kelompok</label>
                            </div>
                        </div>
                        @error('is_group_activity')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Fitur Adaptif dimatikan secara default (Hidden Input) --}}
                    <input type="hidden" name="addaptive" value="no">

                    {{-- BAGIAN 3: MODE EVALUASI (hanya untuk aktivitas Kelompok) --}}
                    <div id="evaluationModeSection" class="d-none">
                        <h6 class="text-uppercase text-muted small fw-bold mb-3 mt-3">Mode Evaluasi</h6>
                        <div class="mb-4">
                            <div class="border rounded p-3 bg-light">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="evaluation_mode"
                                        id="evaluation_mode_1" value="mode1" checked>
                                    <label class="form-check-label" for="evaluation_mode_1">
                                        <strong>Mode 1</strong>
                                        <div class="text-muted small">Menggunakan sistem pengerjaan aktivitas seperti biasa.</div>
                                    </label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="radio" name="evaluation_mode"
                                        id="evaluation_mode_2" value="mode2">
                                    <label class="form-check-label" for="evaluation_mode_2">
                                        <strong>Mode 2</strong>
                                        <div class="text-muted small">Setiap siswa mendapatkan paket soal yang dapat berbeda.</div>
                                    </label>
                                </div>
                            </div>
                            @error('evaluation_mode')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror

                            {{-- KONFIGURASI MODE 2 --}}
                            <div class="d-none mt-3" id="mode2Config">
                                <div class="card border-primary shadow-sm">
                                    <div class="card-header bg-primary text-white fw-semibold">
                                        <i class="bi bi-sliders me-2"></i> Konfigurasi Mode 2
                                    </div>
                                    <div class="card-body p-4">
                                        {{-- BARIS 1: 3 KOLOM SEJAJAR --}}
                                        <div class="row g-4 align-items-start">
                                            <div class="col-md-4">
                                                <label for="jumlah_soal" class="form-label fw-semibold">Jumlah Soal</label>
                                                <input type="number" name="jumlah_soal" id="jumlah_soal"
                                                    class="form-control" value="10" min="1" max="100">
                                                <small class="text-muted d-block mt-1">Jumlah soal per siswa.</small>
                                            </div>

                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold">Jenis Soal</label>
                                                <div class="d-flex flex-column gap-2 mt-1">
                                                    <div class="form-check mb-0">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="mode2_question_types[]" value="MultipleChoice"
                                                            id="mode2_mc" checked>
                                                        <label class="form-check-label" for="mode2_mc">Pilihan Ganda</label>
                                                    </div>
                                                    <div class="form-check mb-0">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="mode2_question_types[]" value="ShortAnswer"
                                                            id="mode2_sa" checked>
                                                        <label class="form-check-label" for="mode2_sa">Isian Singkat</label>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold mb-1">Sumber Soal :</label>
                                                <div class="text-dark">Bank Soal</div>
                                                <input type="hidden" name="mode2_question_source" value="bank">
                                            </div>
                                        </div>

                                        <hr class="my-3 text-muted opacity-25">

                                        {{-- BARIS 2: PENGACAKAN (LURUS DENGAN KOLOM ATAS) --}}
                                        <div class="row g-4 align-items-start">
                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold">Variasi Paket Soal</label>
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox"
                                                        name="mode2_random_questions" value="1"
                                                        id="mode2_random_questions" checked>
                                                    <label class="form-check-label" for="mode2_random_questions">
                                                        Acak butir soal per siswa
                                                    </label>
                                                </div>
                                                <small class="text-muted d-block mt-1">
                                                    Tiap siswa mendapat kombinasi soal berbeda dari bank soal.
                                                </small>
                                            </div>

                                            <div class="col-md-4">
                                                <label class="form-label fw-semibold">Urutan Tampil Soal</label>
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox"
                                                        name="mode2_random_order" value="1"
                                                        id="mode2_random_order" checked>
                                                    <label class="form-check-label" for="mode2_random_order">
                                                        Acak nomor urut soal
                                                    </label>
                                                </div>
                                                <small class="text-muted d-block mt-1">
                                                    Posisi nomor soal (No. 1, 2, dst.) diacak di layar siswa.
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-grid d-md-flex justify-content-md-end">
                    <button class="btn btn-success shadow-sm px-4 py-2">
                        <i class="bi bi-check-circle me-1"></i> Simpan Aktivitas
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- TABEL AKTIVITAS (DESKTOP) --}}
    <div class="d-none d-md-block">
        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-body">

                {{-- Kontrol kustom: Tampilkan entri (kiri) & Cari (kanan) --}}
                <div id="dtControlsRow" class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <label for="dtPageLength" class="fw-semibold mb-0 text-nowrap">Tampilkan</label>
                        <select id="dtPageLength" class="form-select form-select-sm" style="width:auto">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="text-nowrap">entri</span>
                    </div>

                    <div class="ms-auto" style="min-width:260px">
                        <input type="search" id="dtSearchInput" class="form-control form-control-sm"
                            placeholder="Cari aktivitas, topik, subject, atau kelas...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="activitiesTable" class="table table-striped table-bordered align-middle" style="width:100%">
                        <thead class="table-secondary text-center">
                            <tr>
                                <th style="width:60px">No</th>
                                <th>Judul</th>
                                <th>Deadline</th>
                                <th>Topik</th>
                                <th>Mapel</th>
                                <th>Kelas</th>
                                <th>Semester</th>
                                <th>Jenis Pengerjaan</th>
                                <th>Mode</th>
                                <th style="width:110px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $r)
                            <tr>
                                <td class="text-center align-middle"></td>
                                <td class="align-middle">{{ $r->title }}</td>
                                <td class="align-middle">
                                    {{ $r->deadline ? date('Y-m-d H:i', strtotime($r->deadline)) : '-' }}
                                </td>
                                <td class="align-middle col-title">
                                    <!-- <div class="cell-inner" title="{{ $r->title }}">{{ $r->title }}</div> -->
                                    <div class="fw-semibold">{{ $r->title }}</div>

                                    @if(!($r->is_soal_ready ?? true))
                                    <div>
                                        <span class="badge bg-warning text-dark mt-1">
                                            <i class="bi bi-exclamation-triangle me-1"></i> {{ $r->soal_status_text ?? 'Soal belum diatur' }}
                                        </span>
                                    </div>
                                    @endif

                                    @if(!($r->is_group_ready ?? true))
                                    <div>
                                        <span class="badge bg-danger mt-1">
                                            <i class="bi bi-people me-1"></i> Kelompok belum dibagi
                                        </span>
                                    </div>
                                    @endif
                                </td>
                                <td class="align-middle col-subject hide-sm">
                                    <div class="cell-inner" title="{{ $r->subject_name ?? '-' }}">
                                        {{ $r->subject_name ?? '-' }}
                                    </div>
                                </td>
                                <td class="align-middle col-class hide-sm">
                                    <div class="cell-inner" title="{{ $r->class_name ?? '-' }}">
                                        {{ $r->class_name ?? '-' }}
                                    </div>
                                </td>
                                <td class="align-middle text-center">
                                    @if ($r->semester === 'odd')
                                    <span class="badge bg-info text-dark">Ganjil</span>
                                    @elseif($r->semester === 'even')
                                    <span class="badge bg-secondary">Genap</span>
                                    @else
                                    <span>-</span>
                                    @endif
                                </td>
                                <td class="align-middle text-center">
                                    @if ($r->is_group_activity === 'yes')
                                    <span class="badge bg-primary">
                                        <i class="bi bi-people-fill me-1"></i> Kelompok
                                    </span>
                                    @else
                                    <span class="badge bg-secondary">
                                        <i class="bi bi-person-fill me-1"></i> Individu
                                    </span>
                                    @endif
                                </td>
                                <td class="align-middle text-center">
                                    @if ($r->is_group_activity === 'yes')
                                    @if (($r->evaluation_mode ?? null) === 'mode2')
                                    <span class="badge bg-warning text-dark">Mode 2</span>
                                    @else
                                    <span class="badge bg-info text-dark">Mode 1</span>
                                    @endif
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="align-middle text-center">
                                    <div class="dropdown">
                                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle"
                                            type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-three-dots"></i> Aksi
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li>
                                                <button class="dropdown-item" type="button"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalEdit{{ $r->id }}">
                                                    <i class="bi bi-pencil me-2 text-primary"></i> Edit
                                                </button>
                                            </li>
                                            <li>
                                                <a class="dropdown-item"
                                                    href="{{ url('/guru/aktivitas/' . $r->id . '/atur-soal?topic=' . $r->topic_id) }}">
                                                    <i class="bi bi-gear me-2 text-warning"></i> Atur Soal
                                                </a>
                                            </li>
                                            @if ($r->is_group_activity === 'yes')
                                            <li>
                                                <a class="dropdown-item"
                                                    href="{{ route('guru.activity.groups', $r->id) }}">
                                                    <i class="bi bi-people-fill me-2 text-primary"></i> Kelola Kelompok
                                                </a>
                                            </li>
                                            @endif
                                            <li>
                                                <button class="dropdown-item" type="button"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#lihatSoal{{ $r->id }}">
                                                    <i class="bi bi-eye me-2 text-info"></i> Lihat Soal
                                                </button>
                                            </li>
                                            <li>
                                                <hr class="dropdown-divider">
                                            </li>
                                            <li>
                                                <form action="{{ route('guru.aktivitas.hapus', $r->id) }}"
                                                    method="POST" class="delete-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button"
                                                        class="dropdown-item text-danger btn-delete">
                                                        <i class="bi bi-trash me-2"></i> Hapus
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- KARTU AKTIVITAS (MOBILE) --}}
    <div class="d-block d-md-none">
        @foreach ($rows as $r)
        <div class="card shadow-sm mb-3 border-0">
            <div class="card-body">
                <h6 class="fw-bold mb-1">{{ $r->title }}</h6>

                <div class="small text-muted mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-bookmark text-secondary"></i>
                        <span><strong>Topik:</strong> {{ $r->topic_title ?? '-' }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-journal-bookmark text-secondary"></i>
                        <span><strong>Mapel:</strong> {{ $r->subject_name ?? '-' }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-building text-secondary"></i>
                        <span><strong>Kelas:</strong> {{ $r->class_name ?? '-' }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-clock text-secondary"></i>
                        <span><strong>Deadline:</strong>
                            {{ $r->deadline ? date('d M Y H:i', strtotime($r->deadline)) : '-' }}</span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mb-3">
                    @if ($r->semester === 'odd')
                    <span class="badge bg-info text-dark">Ganjil</span>
                    @elseif($r->semester === 'even')
                    <span class="badge bg-secondary">Genap</span>
                    @endif

                    @if ($r->is_group_activity === 'yes')
                    <span class="badge bg-primary">
                        <i class="bi bi-people-fill me-1"></i> Kelompok
                    </span>
                    @if (($r->evaluation_mode ?? null) === 'mode2')
                    <span class="badge bg-warning text-dark">Mode 2</span>
                    @else
                    <span class="badge bg-info text-dark">Mode 1</span>
                    @endif
                    @else
                    <span class="badge bg-secondary">
                        <i class="bi bi-person-fill me-1"></i> Individu
                    </span>
                    @endif
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                        data-bs-target="#modalEdit{{ $r->id }}">
                        <i class="bi bi-pencil"></i> Edit
                    </button>

                    <a href="{{ url('/guru/aktivitas/' . $r->id . '/atur-soal?topic=' . $r->topic_id) }}"
                        class="btn btn-warning btn-sm" title="Atur Soal" aria-label="Atur Soal">
                        <i class="bi bi-gear"></i> Atur Soal
                    </a>

                    @if ($r->is_group_activity === 'yes')
                    <a href="{{ route('guru.activity.groups', $r->id) }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-people-fill"></i> Kelompok
                    </a>
                    @endif

                    <button class="btn btn-info btn-sm text-white" data-bs-toggle="modal"
                        data-bs-target="#lihatSoal{{ $r->id }}">
                        <i class="bi bi-eye"></i> Lihat
                    </button>

                    <form action="{{ route('guru.aktivitas.hapus', $r->id) }}" method="POST"
                        class="d-inline delete-form">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-danger btn-sm btn-delete">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ================= GLOBAL MODALS ================= --}}
    @foreach ($rows as $r)
    {{-- MODAL EDIT --}}
    <div class="modal fade" id="modalEdit{{ $r->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('guru.aktivitas.ubah', $r->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Aktivitas — {{ $r->title }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Judul</label>
                            <input type="text" name="title" class="form-control"
                                value="{{ $r->title }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deadline</label>
                            <input type="datetime-local" name="deadline" class="form-control"
                                value="{{ $r->deadline ? date('Y-m-d\TH:i', strtotime($r->deadline)) : '' }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Durasi (menit)</label>
                            <input type="number" name="durasi_pengerjaan" class="form-control"
                                value="{{ $r->durasi_pengerjaan ?? '' }}" min="1" placeholder="30">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">KKM</label>
                            <input type="number" name="kkm" class="form-control"
                                value="{{ $r->kkm }}" min="0" max="100" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jenis Pengerjaan</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="is_group_activity"
                                    id="individual_activity_{{ $r->id }}" value="no"
                                    {{ $r->is_group_activity === 'no' ? 'checked' : '' }}>
                                <label class="form-check-label" for="individual_activity_{{ $r->id }}">
                                    Individu
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="is_group_activity"
                                    id="group_activity_{{ $r->id }}" value="yes"
                                    {{ $r->is_group_activity === 'yes' ? 'checked' : '' }}>
                                <label class="form-check-label" for="group_activity_{{ $r->id }}">
                                    Kelompok
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Topik</label>
                            <select name="id_topic" class="form-select" required>
                                @foreach (\App\Models\Topic::with('subject')->where('created_by', Auth::id())->get() as $topicOpt)
                                <option value="{{ $topicOpt->id }}"
                                    {{ $topicOpt->id == $r->topic_id ? 'selected' : '' }}>
                                    {{ $topicOpt->title }}
                                    ({{ $topicOpt->subject->name ?? 'Tanpa Subject' }})
                                </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Tetap mematikan mode adaptif untuk modal edit --}}
                        <input type="hidden" name="addaptive" value="no">

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL LIHAT SOAL --}}
    <div class="modal fade" id="lihatSoal{{ $r->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-list-check me-2"></i> Daftar Soal – {{ $r->title }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @php
                    $selectedQuestions = $questionsMap[$r->id] ?? collect();
                    @endphp

                    @if ($selectedQuestions->isEmpty())
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inboxes fs-1 d-block mb-2"></i>
                        Belum ada soal untuk aktivitas ini.
                    </div>
                    @else
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered align-middle">
                            <thead class="table-secondary text-center">
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="12%">Tipe</th>
                                    <th width="12%">Kesulitan</th>
                                    <th>Pertanyaan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($selectedQuestions as $s)
                                @php $sData = json_decode($s->question); @endphp
                                <tr>
                                    <td class="text-center fw-bold">{{ $loop->iteration }}</td>
                                    <td class="text-center"><span
                                            class="badge bg-primary">{{ $s->type }}</span></td>
                                    <td class="text-center">
                                        @if (in_array($s->difficulty, ['easy', 'mudah']))
                                        <span class="badge bg-success">Mudah</span>
                                        @elseif(in_array($s->difficulty, ['medium', 'sedang']))
                                        <span class="badge bg-warning text-dark">Sedang</span>
                                        @else
                                        <span class="badge bg-danger">Sulit</span>
                                        @endif
                                    </td>
                                    <td>{!! nl2br(e($sData->text ?? '-')) !!}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endforeach

    {{-- MODAL INFO AKTIVITAS --}}
    <div class="modal fade" id="modalInfoAktivitas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content shadow rounded-4 border-0">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title d-flex align-items-center gap-2">
                        <i class="bi bi-info-circle"></i> Informasi Data Evaluasi
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-4">
                        Halaman ini digunakan untuk membuat, mengelola, dan mendistribusikan aktivitas
                        evaluasi (kuis/tes) kepada siswa berdasarkan topik pembelajaran.
                    </p>
                    <hr>

                    <section class="mb-4">
                        <h6 class="fw-bold text-primary mb-2">
                            <i class="bi bi-plus-circle me-2"></i>Tambah Aktivitas
                        </h6>
                        <ul class="ps-3 mb-0">
                            <li>Membuat evaluasi baru dengan judul, topik, deadline, dan durasi pengerjaan.</li>
                        </ul>
                    </section>
                    <hr>

                    <section class="mb-4">
                        <h6 class="fw-bold text-primary mb-2">
                            <i class="bi bi-bar-chart me-2"></i>Penilaian
                        </h6>
                        <p class="text-muted mb-2">
                            Nilai akhir = (total poin diperoleh ÷ total poin maksimum) × 100.
                        </p>
                        <ul class="ps-3 mb-2">
                            <li>Soal mudah: <strong>10 poin</strong></li>
                            <li>Soal sedang: <strong>20 poin</strong></li>
                            <li>Soal sulit: <strong>30 poin</strong></li>
                        </ul>
                        <div class="bg-light rounded p-3">
                            <p class="mb-1 text-muted">Contoh: 2 soal sedang + 3 soal sulit = 40 + 90 = 130
                                poin maksimum.</p>
                            <p class="mb-0"><strong>(130 ÷ 130) × 100 = 100</strong></p>
                        </div>
                    </section>
                    <hr>

                    <section class="mb-4">
                        <h6 class="fw-bold text-warning mb-2">
                            <i class="bi bi-gear me-2"></i>Aksi Aktivitas
                        </h6>
                        <ul class="ps-3 mb-0">
                            <li><i class="bi bi-pencil text-primary me-1"></i><strong>Edit</strong> — mengubah
                                data aktivitas</li>
                            <li><i class="bi bi-sliders text-warning me-1"></i><strong>Atur Soal</strong> —
                                menentukan soal yang digunakan</li>
                            <li><i class="bi bi-people text-primary me-1"></i><strong>Kelompok</strong> —
                                mengatur pembagian anggota</li>
                            <li><i class="bi bi-eye text-info me-1"></i><strong>Lihat Soal</strong> — melihat
                                daftar soal</li>
                            <li><i class="bi bi-trash text-danger me-1"></i><strong>Hapus</strong> —
                                menghapus aktivitas permanen</li>
                        </ul>
                    </section>
                    <hr>

                    <section>
                        <h6 class="fw-bold text-secondary mb-2">
                            <i class="bi bi-calendar-event me-2"></i>Informasi Tambahan
                        </h6>
                        <ul class="ps-3 mb-0">
                            <li><strong>Semester</strong> → periode pembelajaran</li>
                            <li><strong>Kelas</strong> → target siswa</li>
                            <li><strong>Mapel</strong> → mata pelajaran terkait</li>
                        </ul>
                    </section>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Buat Topik Cepat (Sekaligus Buat Mapel jika Akun Baru) -->
    <div class="modal fade" id="modalTambahTopikAktivitas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ action([\App\Http\Controllers\guruController::class, 'simpanTopik']) }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Buat Topik Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if($subjects->isNotEmpty())
                    <div class="mb-3" id="existingSubjectWrapper">
                        <label class="form-label">Pilih Mata Pelajaran</label>
                        <select name="id_subject" id="selectExistingSubject" class="form-select">
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}">
                                [{{ $sub->classes->name ?? '-' }}] {{ $sub->name }}
                            </option>
                            @endforeach
                        </select>
                        <div class="mt-1">
                            <a href="#" class="small text-decoration-none" id="toggleNewSubjectBtn">
                                + Mata pelajaran belum ada? Buat mata pelajaran baru
                            </a>
                        </div>
                    </div>
                    @endif

                    <div id="newSubjectWrapper" class="{{ $subjects->isNotEmpty() ? 'd-none' : '' }} border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold small text-primary">Mata Pelajaran Baru</span>
                            @if($subjects->isNotEmpty())
                            <a href="#" class="small text-secondary text-decoration-none" id="cancelNewSubjectBtn">Pilih yang sudah ada</a>
                            @endif
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">Kelas Tujuan <span class="text-danger">*</span></label>
                            <select name="id_class" id="selectClassForNewSubject" class="form-select form-select-sm" {{ $subjects->isEmpty() ? 'required' : '' }}>
                                <option value="">-- Pilih Kelas --</option>
                                @foreach($teacherClasses as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }} ({{ $cls->level }} - Kelas {{ $cls->grade }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label small">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                            <input type="text" name="new_subject_name" id="inputNewSubjectName" class="form-control form-control-sm" placeholder="Contoh: Informatika" {{ $subjects->isEmpty() ? 'required' : '' }}>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Judul Topik <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="Contoh: Algoritma dan Pemrograman" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Deskripsi (Opsional)</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Deskripsi singkat topik..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Topik</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('toggleNewSubjectBtn');
            const cancelBtn = document.getElementById('cancelNewSubjectBtn');
            const existingWrap = document.getElementById('existingSubjectWrapper');
            const newWrap = document.getElementById('newSubjectWrapper');
            const selectExisting = document.getElementById('selectExistingSubject');
            const selectClass = document.getElementById('selectClassForNewSubject');
            const inputNewSub = document.getElementById('inputNewSubjectName');

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    existingWrap.classList.add('d-none');
                    newWrap.classList.remove('d-none');
                    if (selectExisting) selectExisting.value = '';
                    if (selectClass) selectClass.required = true;
                    if (inputNewSub) inputNewSub.required = true;
                });
            }

            if (cancelBtn) {
                cancelBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    newWrap.classList.add('d-none');
                    existingWrap.classList.remove('d-none');
                    if (selectClass) {
                        selectClass.value = '';
                        selectClass.required = false;
                    }
                    if (inputNewSub) {
                        inputNewSub.value = '';
                        inputNewSub.required = false;
                    }
                });
            }
        });
    </script>
    {{-- ================= END GLOBAL MODALS ================= --}}

</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

<style>
    .text-ellipsis {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .text-wrap {
        white-space: normal;
        word-wrap: break-word;
    }

    td.col-title {
        max-width: 220px;
    }

    td.col-topic {
        max-width: 180px;
    }

    td.col-subject {
        max-width: 140px;
    }

    td.col-class {
        max-width: 120px;
    }

    td.col-title>.cell-inner,
    td.col-topic>.cell-inner,
    td.col-subject>.cell-inner,
    td.col-class>.cell-inner {
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .action-group {
        display: flex;
        gap: .35rem;
        align-items: center;
        white-space: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding: .15rem 0;
    }

    .action-group .btn {
        flex: 0 0 auto;
    }

    @media (max-width: 768px) {
        .hide-sm {
            display: none !important;
        }
    }

    .dt-scroll-wrapper {
        overflow-x: auto;
    }
</style>
@endpush

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.btn-delete').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                let form = this.closest('form');

                Swal.fire({
                    title: 'Yakin hapus aktivitas ini?',
                    text: "Data yang dihapus tidak bisa dikembalikan!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) form.submit();
                });
            });
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var table = $('#activitiesTable').DataTable({
            dom: 'rt<"d-flex justify-content-between align-items-center flex-wrap mt-3"ip>',
            responsive: true,
            autoWidth: false,
            lengthChange: true,
            pageLength: 10,
            order: [],
            columnDefs: [{
                    orderable: false,
                    targets: [0, 9] // 0 is No, 9 is Action
                },
                {
                    searchable: false,
                    targets: 0
                },
                {
                    responsivePriority: 1,
                    targets: 1 // Judul
                },
                {
                    responsivePriority: 2,
                    targets: 9 // Aksi
                },
                {
                    responsivePriority: 3,
                    targets: 8 // Mode
                },
                {
                    responsivePriority: 10000,
                    targets: [4, 5] // Mapel, Kelas — disembunyikan duluan kalau sempit
                }
            ],
            language: {
                paginate: {
                    previous: "Sebelumnya",
                    next: "Selanjutnya"
                }
            },
            drawCallback: function() {
                var tlist = [].slice.call(document.querySelectorAll('[title]'));
                tlist.map(function(el) {
                    return new bootstrap.Tooltip(el);
                });
            }
        });

        // sambungkan kontrol kustom (Tampilkan entri & Cari) ke DataTables
        $('#dtPageLength').on('change', function() {
            table.page.len(parseInt(this.value, 10)).draw();
        });

        var searchTimer;
        $('#dtSearchInput').on('keyup search input', function() {
            clearTimeout(searchTimer);
            var val = this.value;
            searchTimer = setTimeout(function() {
                table.search(val).draw();
            }, 200);
        });

        table.on('order.dt search.dt draw.dt', function() {
            table.column(0, {
                search: 'applied',
                order: 'applied'
            }).nodes().each(function(cell, i) {
                cell.innerHTML = i + 1;
            });
        }).draw();
    });

    document.addEventListener('DOMContentLoaded', function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
        tooltipTriggerList.map(function(el) {
            return new bootstrap.Tooltip(el);
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.btn-create-package').forEach(btn => {
            btn.addEventListener('click', function() {
                let url = this.dataset.url;

                Swal.fire({
                    title: 'Buat paket soal?',
                    text: 'Paket akan berisi semua soal dalam topik.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, buat',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    Swal.fire({
                        title: 'Memproses...',
                        text: 'Sedang membuat paket soal',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector(
                                    'meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            }
                        })
                        .then(res => res.json())
                        .then(res => {
                            if (!res.success) {
                                throw new Error(res.message ??
                                    'Gagal membuat paket');
                            }
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: 'Paket soal berhasil dibuat',
                            });
                        })
                        .catch(err => {
                            Swal.fire('Error', err.message, 'error');
                        });
                });
            });
        });
    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const mode1 = document.getElementById('evaluation_mode_1');
        const mode2 = document.getElementById('evaluation_mode_2');
        const mode2Config = document.getElementById('mode2Config');
        const evalSection = document.getElementById('evaluationModeSection');
        const individualRadio = document.getElementById('individual_activity_add');
        const groupRadio = document.getElementById('group_activity_add');

        function updateEvaluationMode() {
            if (mode2.checked) {
                mode2Config.classList.remove('d-none');
            } else {
                mode2Config.classList.add('d-none');
            }
        }

        function updateJenisPengerjaan() {
            if (groupRadio.checked) {
                evalSection.classList.remove('d-none');
                mode1.disabled = false;
                mode2.disabled = false;
            } else {
                evalSection.classList.add('d-none');
                // pastikan mode1 tetap terkirim sebagai default saat individu
                mode1.checked = true;
                mode1.disabled = false;
                mode2.disabled = false;
                mode2Config.classList.add('d-none');
            }
        }

        mode1.addEventListener('change', updateEvaluationMode);
        mode2.addEventListener('change', updateEvaluationMode);
        individualRadio.addEventListener('change', updateJenisPengerjaan);
        groupRadio.addEventListener('change', updateJenisPengerjaan);

        updateEvaluationMode();
        updateJenisPengerjaan();
    });
</script>
@endpush