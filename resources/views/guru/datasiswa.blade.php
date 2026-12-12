@extends('layouts.main')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="mb-1 fw-bold">Data Siswa</h4>
            <p class="text-muted mb-0">Daftar siswa yang tergabung pada kelas yang Anda ampu</p>
        </div>
        @if($selectedClassId)
        @php
        $activeClass = $classes->firstWhere('id', $selectedClassId);
        @endphp
        @if($activeClass)
        <div class="alert alert-info py-2 px-3 mb-0 d-flex align-items-center gap-2">
            <i class="fas fa-key"></i>
            <span>Token Kelas <strong>{{ $activeClass->name }}</strong>:</span>
            <code class="fs-6 fw-bold bg-white px-2 py-1 rounded border">{{ $activeClass->token }}</code>
        </div>
        @endif
        @endif
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    {{-- Filter Kelas & Pencarian --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('guru.datasiswa') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="class_id" class="form-label fw-semibold">Filter Kelas</label>
                    <select name="class_id" id="class_id" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Semua Kelas ({{ $classes->sum('students_count') }} Siswa) --</option>
                        @foreach($classes as $kelas)
                        <option value="{{ $kelas->id }}" {{ $selectedClassId === $kelas->id ? 'selected' : '' }}>
                            {{ $kelas->name }} ({{ $kelas->level }} - Token: {{ $kelas->token }}) [{{ $kelas->students_count }} siswa]
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-5">
                    <label for="search" class="form-label fw-semibold">Cari Siswa</label>
                    <input type="text" name="search" id="search" class="form-control"
                        placeholder="Ketik nama, NISN/NIM, atau email..."
                        value="{{ $search }}">
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i> Cari
                    </button>
                    @if($selectedClassId || $search !== '')
                    <a href="{{ route('guru.datasiswa') }}" class="btn btn-outline-secondary">
                        Reset
                    </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Daftar Siswa --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 50px;">No</th>
                            <th>Identitas</th>
                            <th>Nama Siswa</th>
                            <th>Email</th>
                            <th>Kelas Terdaftar</th>
                            <th class="text-center">Aktivitas Selesai</th>
                            <th class="text-center">Badge</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $index => $student)
                        <tr>
                            <td class="ps-3">{{ $students->firstItem() + $index }}</td>
                            <td>
                                <span class="badge bg-secondary">{{ $student->type_id_other }}</span>
                                <span class="fw-semibold ms-1">{{ $student->id_other }}</span>
                            </td>
                            <td class="fw-semibold">{{ $student->name }}</td>
                            <td class="text-muted">{{ $student->email }}</td>
                            <td>
                                @foreach($student->enrolledClasses as $kelas)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1 mb-1">
                                    {{ $kelas->name }}
                                    @if($kelas->pivot && $kelas->pivot->created_at)
                                    <small class="text-muted">({{ \Carbon\Carbon::parse($kelas->pivot->created_at)->format('d/m/Y') }})</small>
                                    @endif
                                </span>
                                @endforeach
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info text-dark">{{ $student->completed_activities_count }} Aktivitas</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-warning text-dark">{{ $student->badges_count }} Badge</span>
                            </td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('guru.detailsiswa', $student->id) }}"
                                        class="btn btn-sm btn-outline-primary"
                                        title="Lihat Detail Nilai & Badge">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>

                                    {{-- Tombol keluarkan dari kelas (muncul jika filter kelas dipilih atau siswa hanya di 1 kelas) --}}
                                    @php
                                    $targetRemoveClass = $selectedClassId
                                    ? $student->enrolledClasses->firstWhere('id', $selectedClassId)
                                    : ($student->enrolledClasses->count() === 1 ? $student->enrolledClasses->first() : null);
                                    @endphp

                                    @if($targetRemoveClass)
                                    <form action="{{ route('guru.siswa.remove', [$targetRemoveClass->id, $student->id]) }}"
                                        method="POST"
                                        onsubmit="return confirm('Keluarkan {{ $student->name }} dari kelas {{ $targetRemoveClass->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Keluarkan dari Kelas">
                                            <i class="fas fa-user-times"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-user-slash fa-2x mb-2 d-block"></i>
                                Belum ada siswa yang bergabung pada kelas ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($students->hasPages())
        <div class="card-footer bg-white">
            {{ $students->links() }}
        </div>
        @endif
    </div>
</div>
@endsection