<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Classes;
use App\Models\Question;
use App\Models\Subject;
use App\Models\TeacherClasses;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class guruController extends Controller
{
    public function dashboardGuru()
    {
        $user = Auth::user();
        return view('guru.dashboardguru', [
            'user' => $user,
        ]);
    }

    //data siswa
    public function dataSiswa(Request $request)
    {
        $token = $request->input('token');
        $teacherId = Auth::id();

        // 1) ambil id_class yang diaampu guru (teacher_classes)
        $classIds = DB::table('teacher_classes')
            ->where('id_teacher', $teacherId)
            ->pluck('id_class')
            ->toArray();

        // ambil data kelas untuk dropdown / sidebar (hanya kelas yg diaampu)
        $kelas = DB::table('classes')
            ->whereIn('id', $classIds)
            ->get();

        $kelasTerpilih = null;

        // jika guru tidak mengampu kelas manapun -> langsung return view kosong
        if (empty($classIds)) {
            $siswa = collect([]);
            return view('guru.datasiswa', compact('kelas', 'siswa', 'kelasTerpilih', 'token'));
        }

        // 2) jika ada token, pastikan token tersebut milik salah satu kelas yang diaampu
        if ($token) {
            $kelasTerpilih = DB::table('classes')
                ->where('token', $token)
                ->whereIn('id', $classIds) // pastikan token milik kelas yg diaampu
                ->first();

            if ($kelasTerpilih) {
                // ambil siswa hanya untuk kelas yang dipilih
                $siswa = DB::table('student_classes')
                    ->join('users', 'student_classes.id_student', '=', 'users.id')
                    ->join('classes', 'student_classes.id_class', '=', 'classes.id')
                    ->select('users.id', 'users.name', 'users.email', 'classes.name as kelas')
                    ->where('student_classes.id_class', $kelasTerpilih->id)
                    ->get();

                return view('guru.datasiswa', compact('kelas', 'siswa', 'kelasTerpilih', 'token'));
            }

            // kalau token tidak valid / bukan kelas guru -> treat as no selection (lihat langkah selanjutnya)
        }

        // 3) default: ambil semua siswa yang berada di salah satu classIds (kelas yang diaampu)
        $siswa = DB::table('student_classes')
            ->join('users', 'student_classes.id_student', '=', 'users.id')
            ->join('classes', 'student_classes.id_class', '=', 'classes.id')
            ->select('users.id', 'users.name', 'users.email', 'classes.name as kelas')
            ->whereIn('student_classes.id_class', $classIds)
            ->get();

        return view('guru.datasiswa', compact('kelas', 'siswa', 'kelasTerpilih', 'token'));
    }



    public function updateSiswa(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'password' => 'nullable|string|min:6', // opsional
        ]);

        $dataUpdate = [
            'name' => $request->name,
            'email' => $request->email,
            'updated_at' => now(),
        ];

        // Jika password diisi, hash dulu baru update
        if ($request->filled('password')) {
            $dataUpdate['password'] = Hash::make($request->password);
        }

        DB::table('users')->where('id', $request->id)->update($dataUpdate);

        return redirect()->back()->with('success', 'Data siswa berhasil diperbarui!');
    }



    //export data siswa
    public function exportSiswa(Request $request)
    {
        $token = $request->query('token');

        // Jika token ADA => export kelas tertentu
        if ($token) {
            $kelas = DB::table('classes')->where('token', $token)->first();

            if (!$kelas) {
                return redirect()->route('dataSiswa')->with('error', 'Kelas tidak ditemukan.');
            }

            $siswa = DB::table('student_classes')
                ->join('users', 'student_classes.id_student', '=', 'users.id')
                ->select('users.name', 'users.email', DB::raw("'" . $kelas->name . "' as kelas"))
                ->where('student_classes.id_class', $kelas->id)
                ->get();

            $fileName = 'Data_Siswa_' . str_replace(' ', '_', $kelas->name) . '.xlsx';
        } else {
            $guruId = auth::id();

            // Jika token TIDAK ADA => export semua siswa dari semua kelas
            $siswa = DB::table('teacher_classes')
                ->join('student_classes', 'teacher_classes.id_class', '=', 'student_classes.id_class')
                ->join('users', 'student_classes.id_student', '=', 'users.id')
                ->join('classes', 'student_classes.id_class', '=', 'classes.id')
                ->where('teacher_classes.id_teacher', $guruId)
                ->select(
                    'users.name',
                    'users.email',
                    'classes.name as kelas'
                )
                ->orderBy('classes.name')
                ->get();
            $fileName = 'Data_Semua_Siswa.xlsx';
        }

        // Buat spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Header
        $sheet->setCellValue('A1', 'Nama Siswa');
        $sheet->setCellValue('B1', 'Email');
        $sheet->setCellValue('C1', 'Kelas');
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);

        // Isi data
        $row = 2;
        foreach ($siswa as $data) {
            $sheet->setCellValue('A' . $row, $data->name);
            $sheet->setCellValue('B' . $row, $data->email);
            $sheet->setCellValue('C' . $row, $data->kelas);
            $row++;
        }

        // Stream file
        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="' . $fileName . '"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    public function kelasGuru()
    {
        $idGuru = Auth::id();

        // Ambil kelas yang diajar guru ini
        $kelas = DB::table('classes')
            ->join('teacher_classes', 'classes.id', '=', 'teacher_classes.id_class')
            ->where('teacher_classes.id_teacher', $idGuru)
            ->select('classes.*')
            ->distinct()
            ->get();

        // Susun relasi manual
        $dataKelas = $kelas->map(function ($k) {
            $guru = DB::table('users')
                ->join('teacher_classes', 'users.id', '=', 'teacher_classes.id_teacher')
                ->where('teacher_classes.id_class', $k->id)
                ->pluck('users.name');

            $subjects = DB::table('subject')
                ->where('id_class', $k->id)
                ->pluck('name');

            $topics = DB::table('topics')
                ->join('subject', 'topics.id_subject', '=', 'subject.id')
                ->where('subject.id_class', $k->id)
                ->pluck('topics.title');

            $activities = DB::table('activities')
                ->join('topics', 'activities.id_topic', '=', 'topics.id')
                ->join('subject', 'topics.id_subject', '=', 'subject.id')
                ->where('subject.id_class', $k->id)
                ->pluck('activities.title');

            return (object) [
                'kelas' => $k,
                'guru' => $guru,
                'subjects' => $subjects,
                'topics' => $topics,
                'activities' => $activities,
            ];
        });
        $grades = [1, 2, 3, 4];

        return view('guru.datakelas', compact('dataKelas', 'grades'));
    }


    public function tambahKelas(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'level' => 'required|in:SD,MI,SMP,MTs,SMA,SMK,MA,PT',
            'grade' => 'required|string|max:10',
            'semester' => 'required|in:odd,even',
            'description' => 'nullable|string',
        ]);

        $token = strtoupper(Str::random(8));

        $kelas = Classes::create([
            'name' => $request->name,
            'description' => $request->description,
            'level' => $request->level,
            'grade' => $request->grade,
            'semester' => $request->semester,
            'token' => $token,
            'created_by' => Auth::id(),
        ]);

        TeacherClasses::create([
            'id_teacher' => Auth::id(),
            'id_class' => $kelas->id,
        ]);

        return redirect()->back()->with('success', 'Kelas baru berhasil dibuat dengan token: ' . $token);
    }


    public function gabungKelas(Request $request)
    {
        $request->validate([
            'token' => 'required|string'
        ]);

        $kelas = Classes::where('token', $request->token)->first();

        if (!$kelas) {
            return redirect()->back()->with('error', 'Token kelas tidak ditemukan.');
        }

        // Cegah guru bergabung dua kali
        $sudahGabung = TeacherClasses::where('id_teacher', Auth::id())
            ->where('id_class', $kelas->id)
            ->exists();

        if ($sudahGabung) {
            return redirect()->back()->with('info', 'Anda sudah tergabung di kelas ini.');
        }

        TeacherClasses::create([
            'id_teacher' => Auth::id(),
            'id_class' => $kelas->id,
        ]);

        return redirect()->back()->with('success', 'Berhasil bergabung ke kelas: ' . $kelas->name);
    }
    public function updateKelas(Request $request, $id)
    {
        $kelas = Classes::findOrFail($id);

        // cek otorisasi: pastikan guru ini mengajar di kelas tersebut
        $isTeacher = TeacherClasses::where('id_class', $id)
            ->where('id_teacher', Auth::id())
            ->exists();

        if (!$isTeacher) {
            return redirect()->back()->with('error', 'Anda tidak berwenang mengubah kelas ini.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'level' => 'required|in:SD,MI,SMP,MTs,SMA,SMK,MA,PT',
            'grade' => 'required|string|max:10',
            'semester' => 'required|in:odd,even',
            'description' => 'nullable|string',
        ]);

        $kelas->update([
            'name' => $request->name,
            'description' => $request->description,
            'level' => $request->level,
            'grade' => $request->grade,
            'semester' => $request->semester,
        ]);

        return redirect()->back()->with('success', 'Kelas berhasil diperbarui.');
    }

    public function hapusKelas(Request $request, $id)
    {
        $kelas = Classes::findOrFail($id);

        // cek otorisasi
        $isTeacher = TeacherClasses::where('id_class', $id)
            ->where('id_teacher', Auth::id())
            ->exists();

        if (!$isTeacher) {
            return redirect()->back()->with('error', 'Anda tidak berwenang menghapus kelas ini.');
        }

        // hapus relasi teacher_classes dulu
        TeacherClasses::where('id_class', $id)->delete();

        $kelas->delete();

        return redirect()->back()->with('success', 'Kelas berhasil dihapus.');
    }

    //manajemen subject
    public function dataSubject()
    {
        $idGuru = Auth::id();

        $kelas = DB::table('classes')
            ->join('teacher_classes', 'classes.id', '=', 'teacher_classes.id_class')
            ->where('teacher_classes.id_teacher', $idGuru)
            ->select('classes.*')
            ->get();

        $data = $kelas->map(function ($k) {
            $semesterHuman = ($k->semester === 'odd') ? 'Ganjil' : (($k->semester === 'even') ? 'Genap' : $k->semester);

            $subjects = DB::table('subject')
                ->leftJoin('users', 'subject.created_by', '=', 'users.id')
                ->where('subject.id_class', $k->id)
                ->select(
                    'subject.*',
                    'users.name as creator_name'
                )
                ->orderBy('subject.name', 'asc')
                ->get()
                ->map(function ($sub) {
                    $sub->topics = DB::table('topics')
                        ->where('id_subject', $sub->id)
                        ->orderBy('title', 'asc')
                        ->get();
                    return $sub;
                });

            return (object) [
                'kelas' => (object) array_merge((array) $k, ['semester_human' => $semesterHuman]),
                'subjects' => $subjects
            ];
        });

        return view('guru.datasubject', compact('data'));
    }



    public function tambahSubject(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'id_class' => 'required|integer|exists:classes,id'
        ]);

        Subject::create([
            'name' => $request->name,
            'id_class' => $request->id_class,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('guru.dataSubject')->with('success', 'Mata Pelajaran berhasil ditambahkan!');
    }

    // Edit subject (sekalian ganti kelas)
    public function updateSubject(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'id_class' => 'required|integer|exists:classes,id'
        ]);

        $subject = Subject::findOrFail($id);

        $subject->update([
            'name' => $request->name,
            'id_class' => $request->id_class,
        ]);

        return redirect()->route('guru.dataSubject')->with('success', 'Mata Pelajaran berhasil diperbarui!');
    }

    // Hapus subject
    public function hapusSubject($id)
    {
        $subject = Subject::findOrFail($id);
        $subject->delete();

        return redirect()->route('guru.dataSubject')->with('success', 'Mata Pelajaran berhasil dihapus!');
    }

    // 🟦 Tampilkan semua topik berdasarkan subject
    public function tampilanTopik()
    {
        $idGuru = Auth::id();

        // 1. Ambil ID kelas yang diikuti guru
        $kelasIds = DB::table('teacher_classes')
            ->where('id_teacher', $idGuru)
            ->pluck('id_class');

        // 2. Ambil subject di kelas-kelas tersebut + topics + kelas
        $data = Subject::with(['classes', 'topics'])
            ->whereIn('id_class', $kelasIds)
            ->orderBy('name', 'asc')
            ->get();

        return view('guru.datatopic', compact('data'));
    }


    // 🟩 Simpan topik baru
    public function simpanTopik(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'id_subject' => 'required_without:new_subject_name|nullable|exists:subject,id',
            'new_subject_name' => 'required_without:id_subject|nullable|string|max:255',
            'id_class' => 'required_with:new_subject_name|nullable|exists:classes,id',
        ], [
            'title.required' => 'Judul topik wajib diisi.',
            'id_subject.required_without' => 'Pilih mata pelajaran atau buat mata pelajaran baru.',
            'id_class.required_with' => 'Pilih kelas untuk mata pelajaran baru.',
        ]);

        $subjectId = $request->id_subject;

        // Jika akun guru baru belum punya Mata Pelajaran di kelasnya, buat sekalian
        if (!$subjectId && $request->filled('new_subject_name')) {
            $isTeacher = DB::table('teacher_classes')
                ->where('id_teacher', Auth::id())
                ->where('id_class', $request->id_class)
                ->exists();

            if (!$isTeacher) {
                return back()->with('error', 'Anda tidak memiliki akses ke kelas tersebut.');
            }

            $subject = Subject::firstOrCreate(
                [
                    'name' => trim($request->new_subject_name),
                    'id_class' => $request->id_class,
                ],
                [
                    'created_by' => Auth::id(),
                ]
            );
            $subjectId = $subject->id;
        }

        Topic::create([
            'title' => trim($request->title),
            'description' => $request->description,
            'id_subject' => $subjectId,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Topik berhasil ditambahkan! Silakan pilih topik pada dropdown.');
    }
    public function detail($id)
    {
        $idGuru = Auth::id();

        $topic = Topic::where('id', $id)
            ->whereHas('subject', function ($q) use ($idGuru) {
                $q->whereIn('id_class', function ($sub) use ($idGuru) {
                    $sub->select('id_class')
                        ->from('teacher_classes')
                        ->where('id_teacher', $idGuru);
                });
            })
            ->firstOrFail();

        return response()->json($topic);
    }


    public function ubahTopik(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $topik = Topic::findOrFail($id);
        $topik->update([
            'title' => $request->title,
            'description' => $request->description,
        ]);

        return back()->with('success', 'Topik berhasil diperbarui!');
    }
    public function hapusTopik($id)
    {
        $topik = Topic::findOrFail($id);
        $topik->delete();

        return back()->with('success', 'Topik berhasil dihapus!');
    }

    //menampilkan data aktivitas

    public function tampilAktivitas()
    {
        $idGuru = Auth::id();

        // 1) Ambil semua ID kelas yang diampu guru (baik dibuat sendiri maupun gabung via token)
        $classIds = DB::table('teacher_classes')
            ->where('id_teacher', $idGuru)
            ->pluck('id_class')
            ->toArray();

        $teacherClasses = Classes::whereIn('id', $classIds)->orderBy('name')->get();
        $subjects = Subject::with('classes')->whereIn('id_class', $classIds)->orderBy('name')->get();

        // Ambil semua topik di kelas guru (tidak dibatasi created_by)
        $topics = Topic::with(['activities', 'subject.classes'])
            ->whereHas('subject', function ($q) use ($classIds) {
                $q->whereIn('id_class', $classIds);
            })
            ->orderBy('title')
            ->get();

        if (empty($classIds)) {
            $rows = collect();
            $questionsMap = collect();
            return view('guru.dataaktivitas', compact('rows', 'questionsMap', 'topics', 'subjects', 'teacherClasses'));
        }

        // 2) Susun daftar aktivitas
        $rows = collect();
        foreach ($topics as $topic) {
            $subject = $topic->subject;
            $className = $subject && $subject->classes ? $subject->classes->name : null;
            $semester = $subject && $subject->classes ? $subject->classes->semester : null;

            foreach ($topic->activities as $a) {

                $isMode2 = $a->evaluation_mode === 'mode2';
                $isGroup = $a->is_group_activity === 'yes';

                if ($isMode2) {
                    $types = is_array($a->mode2_question_types) && !empty($a->mode2_question_types)
                        ? $a->mode2_question_types
                        : ['MultipleChoice', 'ShortAnswer'];
                    $availableSoal = Question::where('id_topic', $topic->id)->whereIn('type', $types)->count();
                    $neededSoal = (int) ($a->jumlah_soal ?? 10);
                    $isSoalReady = $availableSoal >= $neededSoal;
                    $soalStatusText = $isSoalReady
                        ? "Siap ({$availableSoal}/{$neededSoal} bank soal)"
                        : "Soal belum diterapkan ({$availableSoal}/{$neededSoal})";
                } else {
                    $assignedSoal = DB::table('activity_question')->where('id_activity', $a->id)->count();
                    $isSoalReady = $assignedSoal > 0;
                    $soalStatusText = $isSoalReady
                        ? "Siap ({$assignedSoal} soal diatur)"
                        : "Soal belum diatur";
                }

                $groupCount = $isGroup
                    ? DB::table('activity_groups')->where('id_activity', $a->id)->count()
                    : null;
                $isGroupReady = !$isGroup || ($groupCount > 0);

                $rows->push((object) [
                    'id' => $a->id,
                    'title' => $a->title,
                    'deadline' => $a->deadline,
                    'kkm' => $a->kkm,
                    'addaptive' => $a->addaptive,
                    'topic_id' => $topic->id,
                    'topic_title' => $topic->title,
                    'subject_name' => $subject->name ?? null,
                    'class_name' => $className,
                    'semester' => $semester,
                    'durasi_pengerjaan' => $a->durasi_pengerjaan,
                    'created_at' => $a->created_at,
                    'is_group_activity' => $a->is_group_activity,
                    'evaluation_mode' => $a->evaluation_mode,
                    'is_soal_ready'    => $isSoalReady,
                    'soal_status_text' => $soalStatusText,
                    'is_group_ready'   => $isGroupReady,
                    'group_count'      => $groupCount,
                ]);
            }
        }
        $rows = $rows->sortByDesc('created_at')->values();

        if ($rows->isEmpty()) {
            $questionsMap = collect();
            return view('guru.dataaktivitas', compact('rows', 'questionsMap', 'topics', 'subjects', 'teacherClasses'));
        }

        // 3) Ambil relasi soal untuk setiap aktivitas
        $activityIds = $rows->pluck('id')->unique()->values()->all();
        $activityQuestions = DB::table('activity_question')
            ->whereIn('id_activity', $activityIds)
            ->get();

        $questionIds = $activityQuestions->pluck('id_question')->unique()->filter()->values()->all();
        if (empty($questionIds)) {
            $questionsMap = collect();
            return view('guru.dataaktivitas', compact('rows', 'questionsMap', 'topics', 'subjects', 'teacherClasses'));
        }

        $questionsAll = Question::whereIn('id', $questionIds)->get()->keyBy('id');

        $questionsMap = [];
        foreach ($activityQuestions as $aq) {
            $aid = $aq->id_activity ?? null;
            $qid = $aq->id_question ?? null;
            if (!$aid || !$qid) continue;

            if (!isset($questionsMap[$aid])) {
                $questionsMap[$aid] = collect();
            }
            if (isset($questionsAll[$qid])) {
                $questionsMap[$aid]->push($questionsAll[$qid]);
            }
        }

        foreach ($questionsMap as $k => $v) {
            $questionsMap[$k] = collect($v);
        }
        $questionsMap = collect($questionsMap);

        return view('guru.dataaktivitas', compact('rows', 'questionsMap', 'topics', 'subjects', 'teacherClasses'));
    }

    /**
     * Menyimpan aktivitas baru.
     */
    public function simpanAktivitas(Request $request)
    {
        $request->validate([
            // =========================
            // DATA UTAMA
            // =========================
            'title' => ['required', 'string', 'min:3', 'max:255'],

            'deadline' => ['required', 'date', 'after:now'],

            'id_topic' => ['required', 'exists:topics,id'],

            'addaptive' => ['required', 'in:yes,no'],

            'durasi_pengerjaan' => ['required', 'integer', 'min:1'],

            'kkm' => ['required', 'integer', 'min:0', 'max:100'],

            'is_group_activity' => ['required', 'in:yes,no'],

            // =========================
            // MODE EVALUASI
            // =========================
            'evaluation_mode' => ['required', 'in:mode1,mode2'],

            // =========================
            // MODE 2
            // =========================
            'jumlah_soal' => ['nullable', 'integer', 'min:1', 'max:100'],

            'mode2_question_types' => ['nullable', 'array'],

            'mode2_question_types.*' => [
                'in:MultipleChoice,ShortAnswer'
            ],

            'mode2_random_questions' => ['nullable', 'boolean'],

            'mode2_random_order' => ['nullable', 'boolean'],

            'mode2_question_source' => ['nullable', 'string', 'max:255'],

        ], [
            'title.required' => 'Judul aktivitas wajib diisi.',

            'deadline.required' => 'Deadline wajib diisi.',

            'deadline.after' => 'Deadline harus lebih dari waktu sekarang.',

            'id_topic.required' => 'Topik wajib dipilih.',

            'durasi_pengerjaan.required' => 'Durasi pengerjaan wajib diisi.',

            'kkm.required' => 'KKM wajib diisi.',

            'evaluation_mode.required' => 'Mode evaluasi wajib dipilih.',
        ]);


        Activity::create([
            // =========================
            // DATA UTAMA
            // =========================
            'title' => $request->title,

            'deadline' => $request->deadline,

            'id_topic' => $request->id_topic,

            'addaptive' => $request->addaptive,

            'durasi_pengerjaan' => $request->durasi_pengerjaan,

            'kkm' => $request->kkm,

            'is_group_activity' => $request->is_group_activity,


            // =========================
            // MODE EVALUASI
            // =========================
            'evaluation_mode' => $request->evaluation_mode,


            // =========================
            // MODE 2
            // =========================
            'jumlah_soal' => $request->evaluation_mode === 'mode2'
                ? ($request->jumlah_soal ?? 10)
                : null,

            'mode2_question_types' => $request->evaluation_mode === 'mode2'
                ? ($request->mode2_question_types ?? [])
                : null,

            'mode2_random_questions' => $request->evaluation_mode === 'mode2'
                ? $request->boolean('mode2_random_questions')
                : true,

            'mode2_random_order' => $request->evaluation_mode === 'mode2'
                ? $request->boolean('mode2_random_order')
                : true,

            'mode2_question_source' => $request->evaluation_mode === 'mode2'
                ? ($request->mode2_question_source ?? 'bank')
                : null,
        ]);


        return redirect()
            ->route('guru.aktivitas.tampil')
            ->with('success', 'Aktivitas berhasil ditambahkan.');
    }



    /**
     * Mengubah data aktivitas.
     */
    public function ubahAktivitas(Request $request, $id)
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'deadline' => ['nullable', 'date'],
            'id_topic' => ['required', 'exists:topics,id'],
            'addaptive' => ['required', 'in:yes,no'],
            'durasi_pengerjaan' => ['nullable', 'integer', 'min:1'],
            'kkm' => ['required', 'integer', 'min:0', 'max:100'],
            'is_group_activity' => ['required', 'in:yes,no'],

            // Opsional jika dikirim dari modal edit
            'evaluation_mode' => ['nullable', 'in:mode1,mode2'],
            'jumlah_soal' => ['nullable', 'integer', 'min:1', 'max:100'],
            'mode2_question_types' => ['nullable', 'array'],
            'mode2_question_types.*' => ['in:MultipleChoice,ShortAnswer'],
            'mode2_random_questions' => ['nullable', 'boolean'],
            'mode2_random_order' => ['nullable', 'boolean'],
        ]);

        $aktivitas = Activity::findOrFail($id);
        $mode = $request->input('evaluation_mode', $aktivitas->evaluation_mode ?? 'mode1');

        $aktivitas->update([
            'title' => $request->title,
            'deadline' => $request->deadline,
            'id_topic' => $request->id_topic,
            'addaptive' => $request->addaptive,
            'kkm' => $request->kkm,
            'durasi_pengerjaan' => $request->durasi_pengerjaan ?? null,
            'is_group_activity' => $request->is_group_activity,
            'evaluation_mode' => $mode,

            // Pertahankan konfigurasi Mode 2 jika tidak dikirim ulang oleh modal edit
            'jumlah_soal' => $mode === 'mode2'
                ? ($request->input('jumlah_soal') ?? $aktivitas->jumlah_soal ?? 10)
                : null,
            'mode2_question_types' => $mode === 'mode2'
                ? ($request->has('mode2_question_types') ? $request->mode2_question_types : $aktivitas->mode2_question_types)
                : null,
            'mode2_random_questions' => $mode === 'mode2'
                ? ($request->has('mode2_random_questions') ? $request->boolean('mode2_random_questions') : ($aktivitas->mode2_random_questions ?? true))
                : true,
            'mode2_random_order' => $mode === 'mode2'
                ? ($request->has('mode2_random_order') ? $request->boolean('mode2_random_order') : ($aktivitas->mode2_random_order ?? true))
                : true,
        ]);

        // Cek kesiapan soal & kelompok setelah aktivitas diperbarui
        $catatan = [];

        if ($mode === 'mode2') {
            $types = is_array($aktivitas->mode2_question_types) && !empty($aktivitas->mode2_question_types)
                ? $aktivitas->mode2_question_types
                : ['MultipleChoice', 'ShortAnswer'];
            $availableSoal = Question::where('id_topic', $aktivitas->id_topic)->whereIn('type', $types)->count();
            $neededSoal = (int) ($aktivitas->jumlah_soal ?? 10);

            if ($availableSoal < $neededSoal) {
                $catatan[] = "bank soal pada topik ini baru tersedia {$availableSoal} dari {$neededSoal} soal yang dibutuhkan";
            }
        } else {
            $assignedSoal = DB::table('activity_question')->where('id_activity', $aktivitas->id)->count();
            if ($assignedSoal === 0) {
                $catatan[] = "soal untuk aktivitas ini belum diatur";
            }
        }

        if ($aktivitas->is_group_activity === 'yes') {
            $groupCount = DB::table('activity_groups')->where('id_activity', $aktivitas->id)->count();
            if ($groupCount === 0) {
                $catatan[] = "pembagian kelompok belum dibuat";
            }
        }

        $pesan = 'Aktivitas berhasil diperbarui.';
        if (!empty($catatan)) {
            $pesan .= ' Catatan: ' . implode(' dan ', $catatan) . ' agar siswa dapat mulai mengerjakan.';
        }

        return redirect()
            ->route('guru.aktivitas.tampil')
            ->with('success', $pesan);
    }

    /**
     * Menghapus aktivitas.
     */
    public function hapusAktivitas($id)
    {
        $aktivitas = Activity::findOrFail($id);
        $aktivitas->delete(); // otomatis hapus pivot + hasil
        return redirect()
            ->route('guru.aktivitas.tampil')
            ->with('success', 'Aktivitas dan data terkait berhasil dihapus.');
    }

    //Menampilkan daftar soal
    public function tampilanSoal()
    {
        $guruId = Auth::id();

        // 1) ambil kelas yang diajar guru
        $kelasIds = DB::table('teacher_classes')
            ->where('id_teacher', $guruId)
            ->pluck('id_class')
            ->toArray();

        // jika guru tidak mengajar kelas apapun -> return view kosong
        if (empty($kelasIds)) {
            $data = collect();
            $topics = collect();
            $subjects = collect();
            return view('guru.datasoal', compact('data', 'topics', 'subjects'));
        }

        // 2) ambil subject yang masuk ke kelas tersebut (bila butuh di view)
        $subjects = DB::table('subject')
            ->whereIn('id_class', $kelasIds)
            ->select('id', 'name', 'id_class')
            ->orderBy('name')
            ->get();

        // 3) ambil topics hanya untuk subject di atas (bila butuh di view)
        $subjectIds = $subjects->pluck('id')->toArray();
        $topics = DB::table('topics')
            ->whereIn('id_subject', $subjectIds)
            ->select('id', 'title', 'id_subject')
            ->orderBy('title')
            ->get();

        // 4) ambil semua question yang terhubung ke topics pada kelas ini
        // join: question.id_topic -> topics.id -> subject.id_subject -> classes (subject.id_class)
        $questions = DB::table('question')
            ->join('topics', 'question.id_topic', '=', 'topics.id')
            ->join('subject', 'topics.id_subject', '=', 'subject.id')
            ->whereIn('subject.id_class', $kelasIds)
            ->select(
                'question.*',
                'topics.title as topic_title',
                'topics.id_subject as topic_subject_id',
                'subject.name as subject_name',
                'subject.id_class as class_id'
            )
            ->orderBy('question.created_at', 'desc')
            ->get();

        // decode json fields for view convenience
        foreach ($questions as $item) {
            $item->question = is_string($item->question) ? json_decode($item->question) : $item->question;
            $item->MC_option = $item->MC_option ? (is_string($item->MC_option) ? json_decode($item->MC_option) : $item->MC_option) : null;
            $item->SA_answer = $item->SA_answer ? (is_string($item->SA_answer) ? json_decode($item->SA_answer) : $item->SA_answer) : null;
        }

        // kirim ke view: semua soal yang topiknya berada di kelas yang diajar guru
        return view('guru.datasoal', [
            'data' => $questions,
            'topics' => $topics,
            'subjects' => $subjects
        ]);
    }
    public function editTopikSoal(Request $request, $id)
    {
        $guruId = Auth::id();

        $question = Question::where('id', $id)->where('created_by', $guruId)->first();
        if (!$question) {
            return response()->json(['success' => false, 'message' => 'Soal tidak ditemukan atau bukan milik Anda.'], 404);
        }

        $payload = $request->json()->all();

        if (empty($payload['id_topic'])) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan pilih topik terlebih dahulu.'
            ], 422);
        }

        $topic = Topic::find(intval($payload['id_topic']));
        if (!$topic) {
            return response()->json([
                'success' => false,
                'message' => 'Topik tidak ditemukan.'
            ], 404);
        }

        $question->id_topic = $topic->id;
        $question->save();

        return response()->json([
            'success' => true,
            'id_topic' => $topic->id,
            'title' => $topic->title
        ]);
    }


    // 🔹 Halaman tambah soal
    // tampilkan form tambah soal + topics yang relevan
    public function tambahSoal()
    {
        $guruId = Auth::id();

        // 🔹 ambil kelas yang diajar guru
        $kelasGuru = DB::table('classes')
            ->join('teacher_classes', 'classes.id', '=', 'teacher_classes.id_class')
            ->where('teacher_classes.id_teacher', $guruId)
            ->select(
                'classes.id',
                'classes.level',
                'classes.grade',
                'classes.name'
            )
            ->orderBy('classes.level')
            ->orderBy('classes.grade')
            ->get();

        // 🔹 ambil class ID
        $kelasIds = $kelasGuru->pluck('id')->toArray();

        // 🔹 ambil subject dalam kelas tersebut
        $subjectIds = DB::table('subject')
            ->whereIn('id_class', $kelasIds)
            ->pluck('id')
            ->toArray();

        // 🔹 ambil topics
        $topics = DB::table('topics')
            ->whereIn('id_subject', $subjectIds)
            ->select('id', 'title', 'id_subject')
            ->orderBy('title')
            ->get();

        // 🔹 ambil subjects (opsional, kamu memang pakai)
        $subjects = DB::table('subject')
            ->whereIn('id', $subjectIds)
            ->select('id', 'name', 'id_class')
            ->get();

        return view('guru.tambahsoal', compact(
            'topics',
            'subjects',
            'kelasGuru'
        ));
    }

    // simpan soal baru
    public function simpanSoal(Request $request)
    {
        $request->validate([
            'type' => 'required|in:MultipleChoice,ShortAnswer,Essay',
            'question_text' => 'required|string',
            'difficulty' => 'nullable|in:mudah,sedang,sulit',
            'id_topic' => 'required|exists:topics,id',
        ], [
            'id_topic.required' => 'Topik wajib dipilih.',
        ]);

        // ===== Tentukan id_topic final: pakai yang sudah ada, atau buat topik baru =====
        $idTopic = $request->id_topic ?: null;

        if (!$idTopic && $request->filled('new_topic_title')) {
            if (!$request->filled('new_topic_subject')) {
                return back()->withErrors(['new_topic_subject' => 'Pilih Mata Pelajaran untuk topik baru.'])->withInput();
            }

            $subject = DB::table('subject')->where('id', $request->new_topic_subject)->first();
            if (!$subject) {
                return back()->withErrors(['new_topic_subject' => 'Mata pelajaran tidak ditemukan.'])->withInput();
            }

            $teaches = DB::table('teacher_classes')
                ->where('id_teacher', Auth::id())
                ->where('id_class', $subject->id_class)
                ->exists();

            if (!$teaches) {
                return back()->withErrors(['new_topic_subject' => 'Anda tidak berwenang membuat topik pada mata pelajaran ini.'])->withInput();
            }

            $topic = Topic::firstOrCreate(
                [
                    'title' => trim($request->new_topic_title),
                    'id_subject' => $request->new_topic_subject,
                ],
                [
                    'created_by' => Auth::id(),
                ]
            );

            $idTopic = $topic->id;
        }

        if (!$idTopic) {
            return back()->withErrors(['id_topic' => 'Topik wajib dipilih atau dibuat.'])->withInput();
        }

        $questionData = [
            'text' => $request->question_text,
            'URL' => $request->question_url ?? null,
        ];

        if ($request->hasFile('question_image')) {
            $f = $request->file('question_image');
            $path = $f->store('public/question_images');
            $questionData['URL'] = Storage::url($path);
        }

        $mcOption = null;
        $saAnswer = null;
        $mcAnswer = null;

        if ($request->type === 'MultipleChoice') {
            $options = [];
            $texts = $request->input('option_text', []);
            $urls = $request->input('option_url', []);
            foreach ($texts as $index => $text) {
                $label = chr(97 + $index);
                $options[] = [
                    $label => [
                        'teks' => $text ?? '',
                        'url' => $urls[$index] ?? null
                    ]
                ];
            }
            $mcOption = !empty($options) ? json_encode($options) : null;
            $mcAnswer = $request->mc_answer ?? null;
        } else {
            $saAnswer = $request->input('sa_answer') ? json_encode(array_values(array_filter($request->input('sa_answer')))) : null;
        }

        $question = Question::create([
            'type' => $request->type,
            'question' => json_encode($questionData),
            'MC_option' => $mcOption,
            'SA_answer' => $saAnswer,
            'MC_answer' => $mcAnswer,
            'difficulty' => $request->difficulty ?? 'sedang',
            'id_topic' => $idTopic,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Soal berhasil disimpan!');
    }
    // 🔹 Edit soal
    public function editSoal($id)
    {
        $data = Question::findOrFail($id);

        // ambil kelas yang diajar guru saat ini
        $teacherId = Auth::id();

        // ambil id_class dari teacher_classes (raw query atau model)
        $classIds = DB::table('teacher_classes')
            ->where('id_teacher', $teacherId)
            ->pluck('id_class')
            ->toArray();

        // ambil subjects yang ada di kelas2 tersebut
        $subjectIds = DB::table('subject')
            ->whereIn('id_class', $classIds)
            ->pluck('id')
            ->toArray();

        // ambil topics yang terkait subjects di atas (hanya topik untuk subject yg guru ajar)
        $topics = Topic::whereIn('id_subject', $subjectIds)
            ->orderBy('title')
            ->get();
        $kelasGuru = DB::table('classes')
            ->join('teacher_classes', 'classes.id', '=', 'teacher_classes.id_class')
            ->where('teacher_classes.id_teacher', $teacherId)
            ->select(
                'classes.id',
                'classes.level',
                'classes.grade',
                'classes.name'
            )
            ->orderBy('classes.level')
            ->orderBy('classes.grade')
            ->get();

        return view('guru.editsoal', compact('data', 'topics', 'kelasGuru'));
    }

    /**
     * Update soal — handling file uploads & opsi dengan aman
     */
    public function updateSoal(Request $request, $id)
    {
        $data = Question::findOrFail($id);

        // optional: authorization check
        // if ($data->created_by !== Auth::id()) {
        //     return redirect()->route('tampilanSoal')->with('error','Tidak berhak mengedit soal ini.');
        // }

        // Basic validation
        $rules = [
            'question_text' => 'required|string',
            'question_url' => 'nullable|url',
            'difficulty' => 'nullable|in:mudah,sedang,sulit',
            'id_topic' => 'nullable|exists:topics,id',
        ];

        // Jika tipe multiple choice, validasi minimal struktur
        if ($data->type === 'MultipleChoice') {
            // MultipleChoice
            $rules['option_text'] = 'required|array|min:1';
            $rules['option_text.*'] = 'nullable|string';
            $rules['option_url.*'] = 'nullable|url';
            $rules['mc_answer'] = 'required|in:a,b,c,d,e';
        } elseif ($data->type === 'ShortAnswer') {
            // ShortAnswer
            $rules['sa_answer'] = 'nullable|array';
            $rules['sa_answer.*'] = 'nullable|string';
        } elseif ($data->type === 'Essay') {
            // Essay tidak membutuhkan kunci jawaban
        }

        $validated = $request->validate($rules);

        // Build question JSON
        $questionData = [
            'text' => $request->question_text,
            'URL' => $request->question_url ?? null,
        ];

        // Handle file upload for question image (override question_url if file provided)
        if ($request->hasFile('question_image')) {
            $file = $request->file('question_image');
            // simpan ke storage/app/public/question_images
            $path = $file->store('public/question_images');
            $url = Storage::url($path);
            $questionData['URL'] = $url;
        }

        $mcOption = null;
        $saAnswer = null;
        $mcAnswer = null;

        if ($data->type === 'MultipleChoice') {
            $texts = $request->input('option_text', []);           // array of strings (may be less than 5)
            $urls = $request->input('option_url', []);            // array of urls
            $files = $request->file('option_image', []);           // array of UploadedFile or null

            // Ensure we have 5 elements (a-e). If input has less, fill with empty strings
            $labels = ['a', 'b', 'c', 'd', 'e'];
            $options = [];

            for ($i = 0; $i < 5; $i++) {
                $label = $labels[$i];
                $text = isset($texts[$i]) ? trim((string) $texts[$i]) : '';
                $optUrl = isset($urls[$i]) ? $urls[$i] : null;

                // If user uploaded a file for this option, store it and override optUrl
                if (isset($files[$i]) && $files[$i] && is_uploaded_file($files[$i]->getPathname())) {
                    $p = $files[$i]->store('public/option_images');
                    $optUrl = Storage::url($p);
                }

                // Keep consistent structure: label => ['teks'=>..., 'url'=>...]
                $options[] = [
                    $label => [
                        'teks' => $text,
                        'url' => $optUrl ?: null
                    ]
                ];
            }

            $mcOption = json_encode($options);
            $mcAnswer = $request->mc_answer; // validated to be a/b/c/d/e
        } elseif ($data->type === 'ShortAnswer') {
            // ShortAnswer: remove empty answers and reindex
            $sa = $request->input('sa_answer', []);

            $filtered = array_values(array_filter(
                array_map(function ($v) {
                    return is_null($v) ? null : trim((string) $v);
                }, (array) $sa),
                function ($v) {
                    return $v !== null && $v !== '';
                }
            ));

            $saAnswer = !empty($filtered)
                ? json_encode($filtered)
                : null;
        } elseif ($data->type === 'Essay') {
            // Essay tidak menggunakan kunci jawaban
            $saAnswer = null;
            $mcAnswer = null;
            $mcOption = null;
        }

        // Update record
        $data->question = json_encode($questionData);
        $data->MC_option = $mcOption;
        $data->SA_answer = $saAnswer;
        $data->MC_answer = $mcAnswer;
        $data->difficulty = $request->difficulty ?? $data->difficulty;
        $data->id_topic = $request->id_topic ?? $data->id_topic;
        $data->save();

        return back()->with('success', 'Soal berhasil diedit!');
    }

    // 🔹 Hapus soal
    public function hapusSoal($id)
    {
        $data = Question::findOrFail($id);
        $data->delete();
        return redirect()->route('tampilanSoal')->with('success', '🗑️ Soal berhasil dihapus!');
    }
}
