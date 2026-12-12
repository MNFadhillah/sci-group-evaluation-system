@extends('layouts.main')

@section('dataSubject', request()->is('datamatapelajaran') ? 'active' : '')

@section('content')
<div class="container-fluid py-3 px-3 px-md-4">

    {{-- HEADER --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <h3 class="fw-bold mb-0">Data Mata Pelajaran & Topik</h3>
            <button type="button"
                class="btn btn-sm btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center"
                style="width:32px;height:32px" data-bs-toggle="modal" data-bs-target="#modalInfoSubject"
                title="Informasi Mata Pelajaran">
                <i class="bi bi-info-lg"></i>
            </button>
        </div>
    </div>

    {{-- ALERT NOTIFIKASI --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- FORM TAMBAH MATA PELAJARAN --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-primary text-white fw-semibold py-2 px-3 px-md-4">
            <i class="bi bi-plus-circle me-1"></i> Tambah Mata Pelajaran
        </div>
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('guru.subject.tambah') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-5">
                    <label for="subjectNameInput" class="form-label fw-semibold small mb-1">Nama Mata Pelajaran</label>
                    <input type="text" id="subjectNameInput" name="name" class="form-control"
                        placeholder="Contoh: Matematika Wajib" required>
                </div>
                <div class="col-md-4">
                    <label for="subjectClassSelect" class="form-label fw-semibold small mb-1">Kelas</label>
                    <select id="subjectClassSelect" name="id_class" class="form-select" required>
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($data as $item)
                            <option value="{{ $item->kelas->id }}">
                                {{ $item->kelas->name }} ({{ $item->kelas->semester_human }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Mapel
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ================= DESKTOP / TABLET VIEW ================= --}}
    <div class="d-none d-md-block">
        <div class="card shadow-sm border-0">
            <div class="card-body p-3 p-md-4">
                    <table id="subjectsTable" class="table table-hover table-bordered w-100 align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th class="text-center" style="width: 48px;">No</th>
                                <th style="width: 18%;">Kelas & Semester</th>
                                <th style="width: 22%;">Mata Pelajaran</th>
                                <th style="width: 38%;">Daftar Topik</th>
                                <th class="text-center" style="width: 170px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data as $item)
                                @foreach($item->subjects as $subject)
                                    <tr>
                                        <td class="text-center fw-bold"></td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $item->kelas->name }}</div>
                                            <span class="badge bg-light text-secondary border mt-1">
                                                Semester {{ $item->kelas->semester_human }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-primary subject-name-{{ $subject->id }}">
                                                {{ $subject->name }}
                                            </div>
                                            <small class="text-muted d-block mt-1">
                                                <i class="bi bi-person me-1"></i>{{ $subject->creator_name ?? '—' }}
                                            </small>
                                        </td>
                                        <td>
                                            @if($subject->topics->isEmpty())
                                                <span class="text-muted small fst-italic">Belum ada topik</span>
                                            @else
                                                <div class="topic-list-scroll d-flex flex-column gap-1">
                                                    @foreach($subject->topics as $topic)
                                                        <div class="topic-item d-flex align-items-center justify-content-between bg-light border rounded-3 px-2 py-1">
                                                            <span class="small text-dark text-break me-2">
                                                                <i class="bi bi-bookmark-fill text-primary me-1"></i>{{ $topic->title }}
                                                            </span>
                                                            <div class="d-flex gap-1 flex-shrink-0">
                                                                <button type="button"
                                                                    class="btn btn-outline-success btn-xs btn-edit-topic"
                                                                    data-id="{{ $topic->id }}"
                                                                    data-subject="{{ $subject->name }}"
                                                                    title="Edit Topik">
                                                                    <i class="bi bi-pencil"></i>
                                                                </button>
                                                                <form action="{{ route('guru.topik.hapus', $topic->id) }}" method="POST"
                                                                    class="d-inline form-delete-topic">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="button"
                                                                        class="btn btn-outline-danger btn-xs btn-delete-topic"
                                                                        data-title="{{ $topic->title }}"
                                                                        title="Hapus Topik">
                                                                        <i class="bi bi-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex flex-column gap-1">
                                                <button type="button" class="btn btn-primary btn-sm w-100 btn-add-topic"
                                                    data-id="{{ $subject->id }}"
                                                    data-name="{{ $subject->name }}"
                                                    data-class="{{ $item->kelas->name }}">
                                                    <i class="bi bi-plus-circle me-1"></i> Topik
                                                </button>

                                                <div class="d-flex gap-1">
                                                    <button type="button"
                                                        class="btn btn-outline-success btn-sm flex-fill btn-edit-subject"
                                                        data-id="{{ $subject->id }}"
                                                        data-name="{{ $subject->name }}"
                                                        data-class="{{ $item->kelas->id }}"
                                                        title="Edit Mata Pelajaran">
                                                        <i class="bi bi-pencil-square"></i> Edit
                                                    </button>

                                                    <form action="{{ route('guru.subject.hapus', $subject->id) }}" method="POST"
                                                        class="flex-fill form-delete-subject">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                            class="btn btn-outline-danger btn-sm w-100 btn-delete-subject"
                                                            data-name="{{ $subject->name }}"
                                                            title="Hapus Mata Pelajaran">
                                                            <i class="bi bi-trash"></i> Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
            </div>
        </div>
    </div>

    {{-- ================= MOBILE CARD VIEW ================= --}}
    <div class="d-block d-md-none mt-2">
        @forelse($data as $item)
            @foreach($item->subjects as $subject)
                <div class="card mb-3 shadow-sm border-0 rounded-4">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <h6 class="fw-bold text-primary mb-0">
                                <i class="bi bi-book-fill me-1"></i>
                                {{ $subject->name }}
                            </h6>
                            <span class="badge bg-light text-secondary border flex-shrink-0">
                                {{ $item->kelas->semester_human }}
                            </span>
                        </div>

                        <div class="small text-muted mb-3">
                            <span class="me-2"><i class="bi bi-building me-1"></i>{{ $item->kelas->name }}</span>
                            <span><i class="bi bi-person me-1"></i>{{ $subject->creator_name ?? '—' }}</span>
                        </div>

                        {{-- Daftar Topik Mobile --}}
                        <div class="mb-3">
                            <div class="small fw-semibold text-secondary mb-1">Daftar Topik:</div>
                            @if($subject->topics->isEmpty())
                                <div class="small text-muted fst-italic">Belum ada topik</div>
                            @else
                                <div class="d-flex flex-column gap-1">
                                    @foreach($subject->topics as $topic)
                                        <div class="d-flex align-items-center justify-content-between bg-light border rounded-3 px-2 py-1">
                                            <span class="small text-break me-2">
                                                <i class="bi bi-bookmark-fill text-primary me-1"></i>{{ $topic->title }}
                                            </span>
                                            <div class="d-flex gap-1 flex-shrink-0">
                                                <button type="button"
                                                    class="btn btn-outline-success btn-xs btn-edit-topic"
                                                    data-id="{{ $topic->id }}"
                                                    data-subject="{{ $subject->name }}">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form action="{{ route('guru.topik.hapus', $topic->id) }}" method="POST"
                                                    class="d-inline form-delete-topic">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button"
                                                        class="btn btn-outline-danger btn-xs btn-delete-topic"
                                                        data-title="{{ $topic->title }}">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Tombol Aksi Mobile --}}
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-primary btn-sm btn-add-topic"
                                data-id="{{ $subject->id }}"
                                data-name="{{ $subject->name }}"
                                data-class="{{ $item->kelas->name }}">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Topik
                            </button>

                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-success btn-sm flex-fill btn-edit-subject"
                                    data-id="{{ $subject->id }}"
                                    data-name="{{ $subject->name }}"
                                    data-class="{{ $item->kelas->id }}">
                                    <i class="bi bi-pencil-square me-1"></i> Edit Mapel
                                </button>

                                <form action="{{ route('guru.subject.hapus', $subject->id) }}" method="POST"
                                    class="flex-fill form-delete-subject">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-outline-danger btn-sm w-100 btn-delete-subject"
                                        data-name="{{ $subject->name }}">
                                        <i class="bi bi-trash me-1"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @empty
            <div class="alert alert-info text-center rounded-4">Belum ada data kelas atau mata pelajaran.</div>
        @endforelse
    </div>

</div>

{{-- MODAL EDIT SUBJECT --}}
<div class="modal fade" id="editSubjectModal" tabindex="-1" aria-labelledby="editSubjectLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="editSubjectForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-header bg-success text-white rounded-top-4">
                    <h5 class="modal-title" id="editSubjectLabel">
                        <i class="bi bi-pencil-square me-1"></i> Edit Mata Pelajaran
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="subject_id" id="modalSubjectId">
                    <div class="mb-3">
                        <label for="modalSubjectName" class="form-label fw-semibold">Nama Mata Pelajaran</label>
                        <input type="text" name="name" id="modalSubjectName" class="form-control" required>
                    </div>

                    <div class="mb-0">
                        <label for="modalSubjectClass" class="form-label fw-semibold">Kelas</label>
                        <select name="id_class" id="modalSubjectClass" class="form-select" required>
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($data as $item)
                                <option value="{{ $item->kelas->id }}">{{ $item->kelas->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="modalSaveBtn">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL TAMBAH TOPIK --}}
<div class="modal fade" id="addTopicModal" tabindex="-1" aria-labelledby="addTopicLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="addTopicForm" method="POST" action="{{ route('guru.topik.simpan') }}">
                @csrf
                <div class="modal-header bg-primary text-white rounded-top-4">
                    <h5 class="modal-title" id="addTopicLabel">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Topik Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="id_subject" id="addTopicSubjectId" required>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mata Pelajaran</label>
                        <input type="text" id="addTopicSubjectDisplay" class="form-control bg-light" readonly>
                    </div>

                    <div class="mb-3">
                        <label for="addTopicTitle" class="form-label fw-semibold">Judul Topik</label>
                        <input type="text" name="title" id="addTopicTitle" class="form-control"
                            placeholder="Masukkan judul topik..." required>
                    </div>

                    <div class="mb-0">
                        <label for="addTopicDesc" class="form-label fw-semibold">Deskripsi (Opsional)</label>
                        <textarea name="description" id="addTopicDesc" class="form-control" rows="3"
                            placeholder="Deskripsi singkat topik..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="addTopicSaveBtn">Simpan Topik</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL EDIT TOPIK --}}
<div class="modal fade" id="editTopicModal" tabindex="-1" aria-labelledby="editTopicLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="editTopicForm" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-header bg-primary text-white rounded-top-4">
                    <h5 class="modal-title" id="editTopicLabel">
                        <i class="bi bi-pencil-square me-1"></i> Edit Topik
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mata Pelajaran</label>
                        <input type="text" id="editTopicSubjectDisplay" class="form-control bg-light" readonly>
                    </div>

                    <div class="mb-3">
                        <label for="editTopicTitle" class="form-label fw-semibold">Judul Topik</label>
                        <input type="text" name="title" id="editTopicTitle" class="form-control" required>
                    </div>

                    <div class="mb-0">
                        <label for="editTopicDesc" class="form-label fw-semibold">Deskripsi (Opsional)</label>
                        <textarea name="description" id="editTopicDesc" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="editTopicSaveBtn">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL PANDUAN --}}
<div class="modal fade" id="modalInfoSubject" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header bg-primary text-white rounded-top-4">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-info-circle me-1"></i> Panduan Data Mata Pelajaran & Topik
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4">
                <section class="mb-4">
                    <h6 class="fw-semibold text-primary">
                        <i class="bi bi-plus-circle me-1"></i> Mengelola Mata Pelajaran
                    </h6>
                    <ol class="small text-muted mb-0">
                        <li>Isi <strong>Nama Mata Pelajaran</strong> dan pilih <strong>Kelas</strong>, lalu klik <strong>Tambah Mapel</strong>.</li>
                        <li>Gunakan tombol <strong>Edit</strong> untuk mengubah nama atau kelas mata pelajaran.</li>
                        <li>Gunakan tombol <strong>Hapus</strong> untuk menghapus mata pelajaran yang tidak digunakan.</li>
                    </ol>
                </section>

                <section class="mb-4">
                    <h6 class="fw-semibold text-success">
                        <i class="bi bi-bookmark-plus me-1"></i> Mengelola Topik Pembelajaran
                    </h6>
                    <ol class="small text-muted mb-0">
                        <li>Klik tombol <strong>+ Topik</strong> pada mata pelajaran yang dituju untuk menambahkan topik baru.</li>
                        <li>Topik yang sudah dibuat akan tampil langsung pada kolom <strong>Daftar Topik</strong>.</li>
                        <li>Klik ikon <i class="bi bi-pencil"></i> untuk mengedit judul/deskripsi topik, atau ikon <i class="bi bi-trash"></i> untuk menghapusnya.</li>
                    </ol>
                </section>

                <section>
                    <h6 class="fw-semibold text-secondary">
                        <i class="bi bi-diagram-3 me-1"></i> Catatan Penting
                    </h6>
                    <ul class="small text-muted mb-0">
                        <li>Topik yang ditambahkan di halaman ini akan otomatis tersedia pada pilihan <strong>Bank Soal</strong> dan <strong>Aktivitas</strong>.</li>
                        <li>Gunakan kotak pencarian tabel untuk mencari nama kelas, mata pelajaran, maupun judul topik secara cepat.</li>
                    </ul>
                </section>
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('head')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<style>
    .btn-xs {
        padding: 0.15rem 0.4rem;
        font-size: 0.75rem;
        line-height: 1.2;
        border-radius: 0.35rem;
    }

    .topic-list-scroll {
        max-height: 185px;
        overflow-y: auto;
        padding-right: 2px;
    }

    .topic-item {
        transition: background-color 0.15s ease;
    }

    .topic-item:hover {
        background-color: #eef4ff !important;
    }

    #subjectsTable thead th {
        vertical-align: middle;
        white-space: nowrap;
    }

    /* Merapikan bar Tampilkan Entri & Form Pencarian DataTables */
    #subjectsTable_wrapper .dataTables_length label {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        white-space: nowrap;
        margin-bottom: 0;
    }

    #subjectsTable_wrapper .dataTables_length select {
        width: auto;
        display: inline-block;
    }

    #subjectsTable_wrapper .dataTables_filter {
        text-align: right;
    }

    #subjectsTable_wrapper .dataTables_filter label {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        width: 100%;
        margin-bottom: 0;
    }

    #subjectsTable_wrapper .dataTables_filter input {
        width: 100%;
        max-width: 280px;
        margin-left: 0;
    }
</style>
@endpush

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Inisialisasi DataTable (5 kolom: 0=No, 1=Kelas, 2=Mapel, 3=Topik, 4=Aksi)
        var table = $('#subjectsTable').DataTable({
            autoWidth: false,
            lengthChange: true,
            pageLength: 10,
            columnDefs: [
                { orderable: false, targets: [0, 3, 4] },
                { searchable: false, targets: [0, 4] }
            ],
            order: [[1, 'asc']],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Cari kelas, mapel, atau topik...",
                lengthMenu: "Tampilkan _MENU_ entri",
                zeroRecords: "Data tidak ditemukan",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                infoEmpty: "Tidak ada data tersedia",
                paginate: {
                    previous: "Sebelumnya",
                    next: "Selanjutnya"
                }
            },
            drawCallback: function() {
                var api = this.api();
                api.column(0, { search: 'applied', order: 'applied' }).nodes().each(function(cell, i) {
                    cell.innerHTML = i + 1;
                });
            }
        });

        // --- Modal Edit Mata Pelajaran ---
        var editModalEl = document.getElementById('editSubjectModal');
        var editModal = (typeof bootstrap !== 'undefined' && editModalEl)
            ? new bootstrap.Modal(editModalEl)
            : null;
        var updateUrlTemplate = "{{ route('guru.subject.update', ['id' => ':id']) }}";

        $(document).on('click', '.btn-edit-subject', function() {
            var id = $(this).data('id');
            var name = $(this).data('name');
            var cls = $(this).data('class');

            $('#modalSubjectId').val(id);
            $('#modalSubjectName').val(name);
            $('#modalSubjectClass').val(cls);
            $('#editSubjectForm').attr('action', updateUrlTemplate.replace(':id', id));

            if (editModal) editModal.show();
        });

        $('#editSubjectForm').on('submit', function() {
            $('#modalSaveBtn').attr('disabled', true).text('Menyimpan...');
        });

        // --- Hapus Mata Pelajaran (Delegated agar aman di semua halaman DataTables & Mobile) ---
        $(document).on('click', '.btn-delete-subject', function(e) {
            e.preventDefault();
            var form = $(this).closest('form');
            var subjectName = $(this).data('name') || 'mata pelajaran ini';

            Swal.fire({
                title: 'Yakin ingin menghapus?',
                html: `
                    <div class="text-start">
                        <p class="mb-2">Mata pelajaran <strong>${subjectName}</strong> akan dihapus.</p>
                        <small class="text-danger">⚠️ Data terkait (topik & soal) bisa ikut terdampak.</small>
                    </div>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Menghapus...',
                        text: 'Mohon tunggu',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                    form.submit();
                }
            });
        });

        // --- Modal Tambah Topik ---
        var addTopicModalEl = document.getElementById('addTopicModal');
        var addTopicModal = (typeof bootstrap !== 'undefined' && addTopicModalEl)
            ? new bootstrap.Modal(addTopicModalEl)
            : null;

        $(document).on('click', '.btn-add-topic', function() {
            var subjectId = $(this).data('id');
            var subjectName = $(this).data('name');
            var className = $(this).data('class');

            $('#addTopicSubjectId').val(subjectId);
            $('#addTopicSubjectDisplay').val(subjectName + ' (' + className + ')');
            $('#addTopicTitle').val('');
            $('#addTopicDesc').val('');

            if (addTopicModal) addTopicModal.show();
        });

        $('#addTopicForm').on('submit', function() {
            $('#addTopicSaveBtn').attr('disabled', true).text('Menyimpan...');
        });

        // --- Modal Edit Topik ---
        var editTopicModalEl = document.getElementById('editTopicModal');
        var editTopicModal = (typeof bootstrap !== 'undefined' && editTopicModalEl)
            ? new bootstrap.Modal(editTopicModalEl)
            : null;
        var detailTopicUrlTemplate = "{{ route('guru.topik.detail', ':id') }}";
        var updateTopicUrlTemplate = "{{ route('guru.topik.ubah', ':id') }}";

        $(document).on('click', '.btn-edit-topic', function() {
            var topicId = $(this).data('id');
            var subjectName = $(this).data('subject');

            $('#editTopicSubjectDisplay').val(subjectName);
            $('#editTopicTitle').val('Memuat...');
            $('#editTopicDesc').val('');

            $.get(detailTopicUrlTemplate.replace(':id', topicId), function(data) {
                $('#editTopicTitle').val(data.title);
                $('#editTopicDesc').val(data.description ?? '');
                $('#editTopicForm').attr('action', updateTopicUrlTemplate.replace(':id', data.id));

                if (editTopicModal) editTopicModal.show();
            });
        });

        $('#editTopicForm').on('submit', function() {
            $('#editTopicSaveBtn').attr('disabled', true).text('Menyimpan...');
        });

        // --- Hapus Topik ---
        $(document).on('click', '.btn-delete-topic', function(e) {
            e.preventDefault();
            var form = $(this).closest('form');
            var topicTitle = $(this).data('title') || 'topik ini';

            Swal.fire({
                title: 'Hapus Topik?',
                html: `
                    <div class="text-start">
                        <p class="mb-2">Topik <strong>${topicTitle}</strong> akan dihapus.</p>
                        <small class="text-danger">⚠️ Data aktivitas & soal terkait dapat terdampak.</small>
                    </div>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Menghapus...',
                        text: 'Mohon tunggu',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });
                    form.submit();
                }
            });
        });
    });
</script>
@endpush