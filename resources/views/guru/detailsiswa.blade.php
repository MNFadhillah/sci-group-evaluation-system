@extends('layouts.main')

@section('content')
{{-- DataTables Bootstrap 5 CSS --}}
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">

<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="mb-1 fw-bold">Detail Progres Siswa</h4>
            <p class="text-muted mb-0">{{ $student->name }} ({{ $student->type_id_other }}: {{ $student->id_other }})</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBadgeSiswa">
                <i class="fas fa-award me-1"></i> Perolehan Badge
                <span class="badge bg-dark text-white ms-1">{{ $badges->count() }}</span>
            </button>
            <a href="{{ route('guru.datasiswa') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Data Siswa
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Profil & Kelas Diikuti (Ringkas 1 Kartu) --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
            <span>Informasi Akun & Kelas</span>
            <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBadgeSiswa">
                <i class="fas fa-medal me-1"></i> Lihat {{ $badges->count() }} Badge
            </button>
        </div>
        <div class="card-body">
            <div class="row g-4">
                {{-- Kolom Kiri: Biodata Akun --}}
                <div class="col-md-5 border-end-md">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" style="width: 130px;">Nama Lengkap</td>
                            <td class="fw-semibold">: {{ $student->name }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ $student->type_id_other }}</td>
                            <td class="fw-semibold">: {{ $student->id_other }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Email</td>
                            <td>: {{ $student->email }}</td>
                        </tr>
                    </table>
                </div>

                {{-- Kolom Kanan: Daftar Kelas --}}
                <div class="col-md-7">
                    <h6 class="fw-bold mb-2">Kelas yang Diikuti ({{ $studentClasses->count() }}):</h6>
                    <div class="list-group list-group-flush">
                        @foreach($studentClasses as $kelas)
                            <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="fw-semibold">{{ $kelas->name }}</span>
                                    <small class="text-muted ms-2">
                                        (Gabung: {{ $kelas->pivot && $kelas->pivot->created_at ? \Carbon\Carbon::parse($kelas->pivot->created_at)->format('d M Y H:i') : '-' }})
                                    </small>
                                </div>
                                <form action="{{ route('guru.siswa.remove', [$kelas->id, $student->id]) }}"
                                      method="POST"
                                      onsubmit="return confirm('Keluarkan {{ $student->name }} dari kelas {{ $kelas->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-user-times me-1"></i> Keluarkan
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat Nilai Aktivitas dengan DataTables --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
            <span>Riwayat Nilai Aktivitas</span>
            <span class="badge bg-primary">{{ $results->count() }} Aktivitas</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tableRiwayatNilai" class="table table-striped table-hover align-middle w-100">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 45px;">No</th>
                            <th>Kelas / Mapel</th>
                            <th>Judul Aktivitas</th>
                            <th>Mode</th>
                            <th class="text-center">Nilai Murni</th>
                            <th class="text-center">Nilai Akhir (SCI)</th>
                            <th class="text-center">KKM</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($results as $index => $res)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $res->class_name }}</div>
                                    <small class="text-muted">{{ $res->subject_name }}</small>
                                </td>
                                <td class="fw-semibold">{{ $res->activity_title }}</td>
                                <td>
                                    @if($res->is_group_activity === 'yes')
                                        <span class="badge bg-primary">Kelompok ({{ strtoupper($res->evaluation_mode) }})</span>
                                    @else
                                        <span class="badge bg-secondary">Mandiri</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $res->result !== null ? number_format($res->result, 2) : '-' }}</td>
                                <td class="text-center fw-bold">{{ $res->nilai_akhir !== null ? number_format($res->nilai_akhir, 2) : '-' }}</td>
                                <td class="text-center">{{ $res->kkm ?? '-' }}</td>
                                <td class="text-center">
                                    @if($res->result_status === 'Pass')
                                        <span class="badge bg-success">Pass</span>
                                    @elseif($res->result_status === 'Remedial')
                                        <span class="badge bg-danger">Remedial</span>
                                    @else
                                        <span class="badge bg-light text-dark border">Menunggu Nilai</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Popup Perolehan Badge --}}
<div class="modal fade" id="modalBadgeSiswa" tabindex="-1" aria-labelledby="modalBadgeSiswaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="modalBadgeSiswaLabel">
                    <i class="fas fa-award text-warning me-2"></i>Perolehan Badge — {{ $student->name }} ({{ $badges->count() }})
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @if($badges->isEmpty())
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-medal fa-2x mb-2 d-block opacity-50"></i>
                        Siswa ini belum memperoleh badge pada kelas Anda.
                    </div>
                @else
                    <div class="row g-3">
                        @foreach($badges as $badge)
                            <div class="col-md-6">
                                <div class="border rounded p-3 d-flex align-items-start gap-3 h-100 bg-white">
                                    <img src="{{ asset($badge->path_icon) }}" alt="{{ $badge->badge_name }}"
                                         style="width: 48px; height: 48px; object-fit: contain;" class="flex-shrink-0">
                                    <div>
                                        <div class="fw-bold">{{ $badge->badge_name }}</div>
                                        <small class="text-primary fw-semibold d-block mb-1">
                                            {{ $badge->activity_title ?? 'Aktivitas Mandiri' }}
                                            @if($badge->class_name) • {{ $badge->class_name }} @endif
                                        </small>
                                        @if(!empty($badge->badge_description))
                                            <small class="text-muted d-block">{{ $badge->badge_description }}</small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- jQuery & DataTables Bootstrap 5 JS --}}
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if ($.fn.DataTable && !$.fn.DataTable.isDataTable('#tableRiwayatNilai')) {
            $('#tableRiwayatNilai').DataTable({
                pageLength: 10,
                lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Semua"]],
                order: [],
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ aktivitas",
                    infoEmpty: "Tidak ada data aktivitas",
                    infoFiltered: "(disaring dari _MAX_ total aktivitas)",
                    zeroRecords: "Tidak ditemukan data yang sesuai",
                    emptyTable: "Belum ada riwayat pengerjaan aktivitas.",
                    paginate: {
                        first: "Pertama",
                        last: "Terakhir",
                        next: "Berikutnya",
                        previous: "Sebelumnya"
                    }
                }
            });
        }
    });
</script>
@endsection