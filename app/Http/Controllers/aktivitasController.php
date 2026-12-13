<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityResult;
use App\Models\nilai;
use App\Models\Question;
use App\Models\Settings;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\ActivityAnswer;
use App\Models\ActivityGroup;
use App\Models\ActivityStudentPackage;
use App\Models\ActivityStudentQuestion;


class aktivitasController extends Controller
{
    public function aktivitasSiswa()
    {
        $user = Auth::user();

        // 🔹 Ambil data badge
        $badge = DB::table('user_badge')
            ->join('badge', 'user_badge.id_badge', '=', 'badge.id')
            ->where('user_badge.id_student', $user->id)
            ->select('badge.name', 'badge.description')
            ->first();

        // 🔹 Ambil daftar kelas siswa
        $kelasList = DB::table('student_classes')
            ->join('classes', 'student_classes.id_class', '=', 'classes.id')
            ->where('student_classes.id_student', $user->id)
            ->select('classes.id', 'classes.name', 'classes.level', 'classes.token')
            ->get();

        // 🔹 Ambil aktivitas + nilai
        $rawActivities = DB::table('activities')
            ->join('topics', 'activities.id_topic', '=', 'topics.id')
            ->join('subject', 'topics.id_subject', '=', 'subject.id')
            ->join('classes', 'subject.id_class', '=', 'classes.id')
            ->join('student_classes', 'classes.id', '=', 'student_classes.id_class')
            ->join('users', 'student_classes.id_student', '=', 'users.id')
            ->leftJoin('activity_result', function ($join) use ($user) {
                $join->on('activities.id', '=', 'activity_result.id_activity')
                    ->where('activity_result.id_user', '=', $user->id);
            })
            // CEK APAKAH SUDAH MENILAI TEMAN (SCI)
            ->leftJoin('activity_group_ratings', function ($join) use ($user) {
                $join->on('activities.id', '=', 'activity_group_ratings.id_activity')
                    ->where('activity_group_ratings.id_evaluator', '=', $user->id)
                    ->whereColumn('activity_group_ratings.id_evaluated', '!=', 'activity_group_ratings.id_evaluator');
                // Asumsi: jika dia sudah menilai orang lain selain dirinya, maka sudah dinilai.
            })
            ->where('users.id', $user->id)
            ->whereIn('classes.token', $kelasList->pluck('token'))
            ->select(
                'activities.id as id_activity',
                'activities.id_topic',
                'activities.title as aktivitas',
                'activities.status',
                'activities.is_group_activity',
                'activities.evaluation_mode',
                'topics.title as topik',
                'subject.name as mapel',
                'classes.id as id_class',
                'classes.name as nama_kelas',
                'classes.level as level_kelas',
                'activities.created_at',
                'activities.deadline',
                DB::raw('COALESCE(activity_result.nilai_akhir, activity_result.result, "-") as result'), // Jika belum ada nilai akhir, tampilkan nilai murni
                DB::raw('
                    CASE
                        -- JIKA siswa sudah menilai teman, pastikan statusnya "Selesai" (atau ikuti nilai akhir jika sudah dinilai guru)
                        WHEN activity_group_ratings.id IS NOT NULL THEN COALESCE(activity_result.result_status, "Selesai")
                        
                        -- Logika yang sudah ada sebelumnya
                        WHEN activity_result.nilai_akhir IS NOT NULL THEN activity_result.result_status
                        WHEN activity_result.result IS NOT NULL AND activities.evaluation_mode = "mode2" AND activity_group_ratings.id IS NULL THEN "Belum Menilai Teman"
                        WHEN activity_result.result IS NOT NULL THEN activity_result.result_status
                        
                        -- BARU: Mode 1 kelompok tanpa nilai numerik, cek langsung result_status
                        WHEN activity_result.result_status IS NOT NULL THEN activity_result.result_status
                        
                        ELSE "Belum Dikerjakan"
                    END as result_status
                ')
            )
            ->distinct() // Cegah duplikasi karena join
            ->get();

        $now = Carbon::now();

        // 1️⃣ Tandai setiap aktivitas apakah deadlinenya sudah lewat atau masih aktif
        $rawActivities = $rawActivities->map(function ($item) use ($now) {
            $item->is_expired = $item->deadline
                ? Carbon::parse($item->deadline)->lt($now)
                : false;
            return $item;
        });

        // 2️⃣ Bagian paling atas: HANYA yang Belum Dikerjakan & masih bisa dikerjakan (belum lewat deadline)
        $belumDikerjakan = $rawActivities
            ->filter(function ($item) {
                return $item->result_status === 'Belum Dikerjakan' && !$item->is_expired;
            })
            ->sortBy(function ($item) {
                // Yang punya deadline terdekat muncul paling depan, yang tanpa deadline ditaruh setelahnya
                return $item->deadline
                    ? Carbon::parse($item->deadline)->timestamp
                    : PHP_INT_MAX;
            })
            ->values();

        // (Opsional) Siapkan variabel khusus untuk filter tab di Blade
        $deadlineLewat = $rawActivities
            ->filter(function ($item) {
                return $item->result_status === 'Belum Dikerjakan' && $item->is_expired;
            })
            ->sortByDesc('deadline')
            ->values();

        // 3️⃣ Urutan aktivitas di dalam masing-masing kelas:
        //    0 = Siap Dikerjakan (Aktif) -> 1 = Remedial -> 2 = Selesai/Pass -> 3 = Deadline Lewat
        $activitiesByClass = $rawActivities
            ->groupBy('id_class')
            ->map(function ($group) {
                $sortedList = $group->sortBy(function ($item) {
                    $status = $item->result_status;

                    if ($status === 'Belum Dikerjakan' && !$item->is_expired) {
                        $order = 0;
                    } elseif ($status === 'Remedial') {
                        $order = 1;
                    } elseif (in_array($status, ['Pass', 'Selesai'])) {
                        $order = 2;
                    } elseif ($status === 'Belum Dikerjakan' && $item->is_expired) {
                        $order = 3;
                    } else {
                        $order = 4;
                    }

                    $tanggal = $item->deadline ?? $item->created_at;
                    return $order . '|' . $tanggal;
                })->values();

                return (object) [
                    'id_class' => $group->first()->id_class,
                    'nama_kelas' => $group->first()->nama_kelas,
                    'level_kelas' => $group->first()->level_kelas,
                    'list' => $sortedList,
                ];
            })
            ->sortBy(function ($kelas) {
                return $kelas->level_kelas . '|' . $kelas->nama_kelas;
            })
            ->values();

        // 🔹 Statistik
        $jumlahAktivitas = $rawActivities->count();
        $jumlahRemedial = $rawActivities->where('result_status', 'Remedial')->count();

        // 🔹 Kirim ke view
        return view('siswa.aktivitas', [
            'user' => $user,
            'badge' => $badge,
            'kelasList' => $kelasList,
            'belumDikerjakan' => $belumDikerjakan,
            'activitiesByClass' => $activitiesByClass,
            'jumlahAktivitas' => $jumlahAktivitas,
            'jumlahRemedial' => $jumlahRemedial
        ]);
    }



    public function show($id)
    {
        $user = Auth::user();
        $activity = Activity::findOrFail($id);

        // 1. Jika ini aktivitas kelompok, arahkan ke alur kelompok
        if ($activity->is_group_activity === 'yes') {
            return redirect()->route('activity.group', $activity->id);
        }

        // 2. Cek apakah siswa terdaftar di kelas pemilik aktivitas
        $info = DB::table('topics')
            ->join('subject', 'topics.id_subject', '=', 'subject.id')
            ->join('classes', 'subject.id_class', '=', 'classes.id')
            ->where('topics.id', $activity->id_topic)
            ->select(
                'topics.title as topik',
                'subject.name as mapel',
                'classes.id as id_class',
                'classes.name as kelas'
            )
            ->first();

        if (!$info) {
            return $this->redirectWithAlert('Data kelas atau topik untuk aktivitas ini tidak ditemukan.');
        }

        $isInClass = DB::table('student_classes')
            ->where('id_class', $info->id_class)
            ->where('id_student', $user->id)
            ->exists();

        if (!$isInClass) {
            return $this->redirectWithAlert('Anda belum terdaftar pada kelas untuk aktivitas ini. Silakan gabung kelas menggunakan token terlebih dahulu.');
        }

        // 3. Cek apakah sudah pernah menyelesaikan kuis individu ini
        $existingResult = ActivityResult::where('id_activity', $activity->id)
            ->where('id_user', $user->id)
            ->whereIn('result_status', ['Pass', 'Remedial'])
            ->first();

        if ($existingResult) {
            return $this->redirectWithAlert(
                "Anda sudah menyelesaikan aktivitas ini dengan status {$existingResult->result_status} (Nilai: {$existingResult->nilai_akhir}).",
                'warning'
            );
        }

        // 4. Cek batas waktu (deadline)
        if ($activity->deadline && Carbon::now()->gt(Carbon::parse($activity->deadline))) {
            return $this->redirectWithAlert('Batas waktu (deadline) pengerjaan aktivitas ini sudah berakhir.');
        }

        // 5. Cek ketersediaan soal sebelum siswa masuk ke layar ujian
        if ($activity->evaluation_mode === 'mode2') {
            $types = is_array($activity->mode2_question_types) && !empty($activity->mode2_question_types)
                ? $activity->mode2_question_types
                : ['MultipleChoice', 'ShortAnswer'];

            $availableCount = Question::where('id_topic', $activity->id_topic)
                ->whereIn('type', $types)
                ->count();

            $needed = (int) ($activity->jumlah_soal ?? 10);

            if ($availableCount === 0) {
                return $this->redirectWithAlert('Guru belum menambahkan soal pada topik ini. Silakan hubungi guru Anda.', 'warning');
            }

            if ($availableCount < $needed) {
                return $this->redirectWithAlert(
                    "Soal pada bank soal belum mencukupi untuk memulai kuis (tersedia {$availableCount} dari {$needed} soal yang dibutuhkan).",
                    'warning'
                );
            }

            $jumlahSoalTampil = $needed;
        } else {
            $jumlahSoalTampil = $activity->questions()->where('type', '!=', 'Essay')->count();

            if ($jumlahSoalTampil === 0) {
                return $this->redirectWithAlert('Guru belum mengatur daftar soal untuk aktivitas ini. Silakan hubungi guru Anda.', 'warning');
            }
        }

        return view('siswa.menjawabSoal', [
            'judul'       => $activity->title,
            'kelas'       => $info->kelas,
            'mapel'       => $info->mapel,
            'topik'       => $info->topik,
            'id_activity' => $activity->id,
            'addaptive'   => 'no',
            'durasi'      => $activity->durasi_pengerjaan,
            'jumlah_soal' => $jumlahSoalTampil,
        ]);
    }
    public function group($id)
    {
        $user = Auth::user();
        $activity = Activity::findOrFail($id);

        // 1. Jika ternyata aktivitas individu, arahkan ke halaman kuis individu
        if ($activity->is_group_activity !== 'yes') {
            return redirect()->action([self::class, 'show'], ['id' => $activity->id]);
        }

        // 2. Cek keanggotaan kelas
        $topic = $activity->topic()->with('subject')->first();
        $classId = optional(optional($topic)->subject)->id_class;

        if ($classId) {
            $isInClass = DB::table('student_classes')
                ->where('id_class', $classId)
                ->where('id_student', $user->id)
                ->exists();

            if (!$isInClass) {
                return $this->redirectWithAlert('Anda belum tergabung di kelas untuk aktivitas ini.');
            }
        }

        // 3. Cek keanggotaan kelompok (ganti abort 403 menjadi pesan ramah)
        $group = ActivityGroup::with('members.user')
            ->where('id_activity', $activity->id)
            ->whereHas('members', function ($query) use ($user) {
                $query->where('id_user', $user->id);
            })
            ->first();

        if (!$group) {
            return $this->redirectWithAlert(
                "Anda sudah terdaftar di kelas, tetapi guru belum memasukkan akun Anda ({$user->email}) ke dalam kelompok.",
                'warning'
            );
        }

        // 4. Cek status pengerjaan siswa pada kelompok ini
        $hasRatedPeers = DB::table('activity_group_ratings')
            ->where('id_activity', $activity->id)
            ->where('id_group', $group->id)
            ->where('id_evaluator', $user->id)
            ->exists();

        if ($hasRatedPeers) {
            return $this->redirectWithAlert('Anda sudah menyelesaikan pengerjaan dan penilaian rekan untuk aktivitas kelompok ini.', 'warning');
        }

        // Jika Mode 2 sudah submit kuis tapi belum menilai teman -> langsung antar ke halaman penilaian teman
        if ($activity->evaluation_mode === 'mode2') {
            $submittedPackage = ActivityStudentPackage::where('id_activity', $activity->id)
                ->where('id_user', $user->id)
                ->where('status', 'submitted')
                ->exists();

            if ($submittedPackage) {
                return redirect()->route('activity.group.rating', $activity->id)
                    ->with('swal_warning', 'Jawaban kuis Anda sudah tersimpan. Silakan selesaikan penilaian kontribusi rekan kelompok.');
            }
        }

        // 5. Cek deadline
        if ($activity->deadline && Carbon::now()->gt(Carbon::parse($activity->deadline))) {
            return $this->redirectWithAlert('Batas waktu (deadline) pengerjaan aktivitas kelompok ini sudah berakhir.');
        }

        // 6. Cek ketersediaan soal sebelum masuk lobi kelompok
        if ($activity->evaluation_mode === 'mode2') {
            $types = is_array($activity->mode2_question_types) && !empty($activity->mode2_question_types)
                ? $activity->mode2_question_types
                : ['MultipleChoice', 'ShortAnswer'];

            $availableCount = Question::where('id_topic', $activity->id_topic)
                ->whereIn('type', $types)
                ->count();
            $needed = (int) ($activity->jumlah_soal ?? 10);

            if ($availableCount < $needed) {
                return $this->redirectWithAlert(
                    "Soal belum siap: guru baru menyediakan {$availableCount} dari {$needed} soal yang dibutuhkan pada topik ini.",
                    'warning'
                );
            }
        } else {
            $essayCount = $activity->questions()->count();
            if ($essayCount === 0) {
                return $this->redirectWithAlert('Guru belum mengatur soal uraian (Essay) untuk tugas kelompok ini.', 'warning');
            }
        }

        return view('siswa.activity-group', [
            'activity' => $activity,
            'group'    => $group,
        ]);
    }

    public function start($id)
    {
        $activity = Activity::findOrFail($id);

        // ==========================================
        // MODE 2
        // ==========================================
        // Gunakan package soal khusus setiap siswa.
        if ($activity->evaluation_mode === 'mode2') {
            return $this->startMode2($id);
        }

        // ==========================================
        // MODE 1
        // ==========================================
        // Sistem lama tetap dipertahankan.
        session()->forget("activity.$id");

        // 2️⃣ hitung total soal real di DB
        $totalDB = $activity->questions()->where('type', '!=', 'Essay')->count();

        if ($totalDB === 0) {
            return response()->json([
                'totalQuestions' => 0,
                'message' => 'Soal belum tersedia'
            ], 422);
        }

        // 3️⃣ mode adaptive?
        $adaptive = false;

        // 4️⃣ tentukan jumlah soal yang akan dipakai
        $jumlahSoal = $activity->jumlah_soal !== null
            ? (int) $activity->jumlah_soal
            : $totalDB;

        // proteksi tambahan
        if ($jumlahSoal <= 0) {
            return response()->json([
                'totalQuestions' => 0,
                'message' => 'Jumlah soal tidak valid'
            ], 422);
        }

        // batasi agar tidak melebihi soal tersedia
        $jumlahSoal = min($jumlahSoal, $totalDB);

        // 5️⃣ inisialisasi session (BARU dibuat setelah valid)
        session([
            "activity.$id.current" => 0,
            "activity.$id.streak_correct" => 0,
            "activity.$id.streak_wrong" => 0,
            "activity.$id.difficulty" => "sedang",
            "activity.$id.totalQuestions" => $jumlahSoal,
            "activity.$id.used_questions" => [],
            "activity.$id.total_correct" => 0,
            "activity.$id.total_base_point" => 0,
            "activity.$id.total_real_point" => 0
        ]);

        // 6️⃣ simpan waktu mulai
        $startTime = Carbon::now();
        session(["activity.$id.start_time" => $startTime->toDateTimeString()]);

        // 7️⃣ simpan / update result
        $userId = Auth::id();
        ActivityResult::updateOrCreate(
            ['id_activity' => $id, 'id_user' => $userId],
            [
                'start_time' => $startTime,
                'waktu_mengerjakan' => null,
                'end_time' => null,
                'total_benar' => null
            ]
        );

        // 8️⃣ durasi
        $durasiMenit = $activity->durasi_pengerjaan
            ? (int) $activity->durasi_pengerjaan
            : null;

        // 9️⃣ response sukses
        return response()->json([
            'mode' => $adaptive ? 'adaptive' : 'normal',
            'level' => session("activity.$id.difficulty"),
            'totalQuestions' => $jumlahSoal,
            'started_at' => $startTime->toDateTimeString(),
            'durasi_pengerjaan' => $durasiMenit
        ]);
    }
    public function startMode2($id)
    {
        $user = Auth::user();
        $userId = $user->id;

        $activity = Activity::findOrFail($id);

        // 1. Pastikan aktivitas memang Mode 2
        if ($activity->evaluation_mode !== 'mode2') {
            return response()->json([
                'message' => 'Aktivitas ini tidak menggunakan mode evaluasi soal acak (Mode 2).'
            ], 403);
        }

        // 2. Pastikan jumlah soal valid
        $jumlahSoal = (int) ($activity->jumlah_soal ?? 10);

        if ($jumlahSoal <= 0) {
            return response()->json([
                'message' => 'Pengaturan jumlah soal pada aktivitas ini belum diatur oleh guru.'
            ], 422);
        }

        // 3. Cek keanggotaan kelas siswa
        $topic = $activity->topic()->with('subject')->first();
        $classId = optional(optional($topic)->subject)->id_class;

        if ($classId) {
            $isInClass = DB::table('student_classes')
                ->where('id_class', $classId)
                ->where('id_student', $userId)
                ->exists();

            if (!$isInClass) {
                return response()->json([
                    'message' => 'Anda belum terdaftar pada kelas untuk aktivitas ini. Silakan gabung kelas menggunakan token terlebih dahulu.'
                ], 403);
            }
        }

        // 4. Jika aktivitas kelompok, pastikan siswa sudah terdaftar dalam kelompok
        if ($activity->is_group_activity === 'yes') {
            $group = ActivityGroup::where('id_activity', $activity->id)
                ->whereHas('members', function ($query) use ($userId) {
                    $query->where('id_user', $userId);
                })
                ->first();

            if (!$group) {
                return response()->json([
                    'message' => 'Anda belum terdaftar dalam kelompok pada aktivitas ini. Silakan hubungi guru Anda untuk pembagian kelompok.'
                ], 403);
            }
        }

        // 5. Cek apakah package sudah pernah dibuat
        $package = ActivityStudentPackage::where('id_activity', $activity->id)
            ->where('id_user', $userId)
            ->first();

        // 6. Jika belum ada -> buat package baru
        if (!$package) {
            $types = $activity->mode2_question_types ?? [];
            if (!is_array($types) || empty($types)) {
                $types = ['MultipleChoice', 'ShortAnswer'];
            }

            $query = Question::query()
                ->where('id_topic', $activity->id_topic)
                ->whereIn('type', $types);

            $availableQuestionIds = $query->pluck('id')->toArray();
            $availableCount = count($availableQuestionIds);

            // Bedakan pesan jika soal masih 0 (belum diatur guru) vs jumlahnya kurang
            if ($availableCount === 0) {
                return response()->json([
                    'message' => 'Soal untuk aktivitas ini belum diatur oleh guru. Silakan hubungi guru Anda.'
                ], 422);
            }

            if ($availableCount < $jumlahSoal) {
                return response()->json([
                    'message' => "Soal pada bank soal belum mencukupi (baru tersedia {$availableCount} dari {$jumlahSoal} soal yang diatur guru). Silakan hubungi guru Anda."
                ], 422);
            }

            // Pilih soal untuk package
            if ((int) $activity->mode2_random_questions === 1) {
                $existingPackageIds = ActivityStudentPackage::where('id_activity', $activity->id)
                    ->where('id_user', '!=', $userId)
                    ->pluck('id')
                    ->toArray();

                $existingQuestionSets = [];

                if (!empty($existingPackageIds)) {
                    $existingQuestions = ActivityStudentQuestion::whereIn('id_package', $existingPackageIds)
                        ->get()
                        ->groupBy('id_package');

                    foreach ($existingQuestions as $packageQuestions) {
                        $existingQuestionSets[] = $packageQuestions
                            ->pluck('id_question')
                            ->sort()
                            ->values()
                            ->toArray();
                    }
                }

                $questions = collect();

                for ($attempt = 0; $attempt < 30; $attempt++) {
                    $candidateIds = collect($availableQuestionIds)
                        ->shuffle()
                        ->take($jumlahSoal)
                        ->sort()
                        ->values()
                        ->toArray();

                    $isDuplicate = false;

                    foreach ($existingQuestionSets as $existingSet) {
                        if ($candidateIds === $existingSet) {
                            $isDuplicate = true;
                            break;
                        }
                    }

                    if (!$isDuplicate) {
                        $questions = Question::whereIn('id', $candidateIds)->get();
                        break;
                    }
                }

                if ($questions->isEmpty()) {
                    $questions = Question::whereIn(
                        'id',
                        collect($availableQuestionIds)
                            ->shuffle()
                            ->take($jumlahSoal)
                            ->toArray()
                    )->get();
                }
            } else {
                $questions = $query
                    ->orderBy('id')
                    ->take($jumlahSoal)
                    ->get();
            }

            if ((int) $activity->mode2_random_order === 1) {
                $questions = $questions->shuffle()->values();
            }

            if ($questions->count() < $jumlahSoal) {
                return response()->json([
                    'message' => "Soal pada bank soal belum mencukupi (baru tersedia {$questions->count()} dari {$jumlahSoal} soal yang diatur guru). Silakan hubungi guru Anda."
                ], 422);
            }

            $deadlineAt = null;
            if ($activity->durasi_pengerjaan) {
                $deadlineAt = Carbon::now()->addMinutes((int) $activity->durasi_pengerjaan);
            }

            $package = ActivityStudentPackage::create([
                'id_activity' => $activity->id,
                'id_user' => $userId,
                'started_at' => Carbon::now(),
                'deadline_at' => $deadlineAt,
                'status' => 'in_progress',
            ]);

            foreach ($questions->values() as $index => $question) {
                ActivityStudentQuestion::create([
                    'id_package' => $package->id,
                    'id_question' => $question->id,
                    'question_order' => $index + 1,
                ]);
            }
        }

        $packageQuestions = ActivityStudentQuestion::where('id_package', $package->id)
            ->orderBy('question_order')
            ->get();

        return response()->json([
            'mode' => 'mode2',
            'package_id' => $package->id,
            'totalQuestions' => $packageQuestions->count(),
            'started_at' => $package->started_at,
            'deadline_at' => $package->deadline_at,
            'status' => $package->status,
        ]);
    }



    public function getQuestion(Request $req, $id)
    {
        $activity = Activity::findOrFail($id);
        // $adaptive = $activity->addaptive === 'yes';
        $adaptive = false; // Matikan mode adaptif sementara
        $index = $req->query('index');

        // Ambil daftar soal yang sudah digunakan
        $used = session("activity.$id.used_questions", []);

        if ($adaptive) {

            $difficulty = session("activity.$id.difficulty", "sedang");

            $question = $activity->questions()
                ->where('type', '!=', 'Essay')
                ->where('difficulty', $difficulty)
                ->whereNotIn('id', $used)
                ->inRandomOrder()
                ->first();

            if (!$question) {
                $question = $activity->questions()
                    ->where('type', '!=', 'Essay')
                    ->whereNotIn('id', $used)
                    ->inRandomOrder()
                    ->first();
            }
        } else {
            // Mode normal urut biasa
            $question = $activity->questions()
                ->where('type', '!=', 'Essay')
                ->orderBy('id')
                ->skip($index)
                ->first();
        }

        // Jika benar-benar habis (seharusnya jarang terjadi)
        if (!$question) {
            return response()->json([
                'end' => true,
                'message' => 'Tidak ada soal tersisa.'
            ]);
        }

        // ========================
        // HANYA ADAPTIVE yang pakai used_questions
        // ========================
        if ($adaptive) {
            $used[] = $question->id;
            session(["activity.$id.used_questions" => $used]);
        }

        return response()->json([
            'question_id' => $question->id,
            'type' => $question->type,
            'difficulty' => $question->difficulty,
            'question' => json_decode($question->question),
            'options' => json_decode($question->MC_option),
        ]);
    }

    public function submitAnswer(Request $req, $id)
    {
        $question = Question::findOrFail($req->question_id);
        $adaptive = false;

        // ====================================================
        // TAHAP 1: KOREKSI JAWABAN (PG & ISIAN) + NORMALISASI
        // ====================================================
        $correct = false;

        if ($question->type === 'MultipleChoice') {
            // Pilihan ganda: Langsung cocokkan huruf (case-insensitive)
            $correct = strtolower(trim($req->user_answer)) === strtolower(trim($question->MC_answer));
        } else if ($question->type === 'ShortAnswer') {
            $answersRaw = $question->SA_answer;
            $answers = is_string($answersRaw) ? json_decode($answersRaw, true) : $answersRaw;
            if (!is_array($answers)) {
                $answers = [];
            }

            // NORMALISASI JAWABAN SISWA
            $userAnsNormalized = preg_replace('/\s+/', ' ', strtolower(trim($req->user_answer)));

            $keysNormalized = array_map(function ($ans) {
                return preg_replace('/\s+/', ' ', strtolower(trim($ans)));
            }, $answers);

            $correct = in_array($userAnsNormalized, $keysNormalized);
        }

        // ====================================================
        // SIMPAN JAWABAN SISWA KE DATABASE (Update / Insert)
        // ====================================================
        ActivityAnswer::updateOrCreate(
            [
                'id_activity' => $id,
                'id_user' => Auth::id(),
                'id_question' => $question->id,
            ],
            [
                'user_answer' => $req->user_answer,
                'is_correct' => $correct, // Menyimpan 1 (True) atau 0 (False)
            ]
        );

        // ====================================================
        // LOGIKA ADAPTIVE (LEVEL & POIN) - Tetap Pakai Logika Lama
        // ====================================================
        if ($adaptive) {
            $correctStreak = session("activity.$id.streak_correct", 0);
            $wrongStreak = session("activity.$id.streak_wrong", 0);
            $level = session("activity.$id.difficulty", "sedang");

            if ($correct) {
                $correctStreak++;
                $wrongStreak = 0;
            } else {
                $wrongStreak++;
                $correctStreak = 0;
            }

            if ($level === 'sedang') {
                if ($correctStreak >= 2) $level = 'sulit';
                if ($wrongStreak >= 2) $level = 'mudah';
            } else if ($level === 'mudah') {
                if ($correctStreak >= 2) $level = 'sedang';
            } else if ($level === 'sulit') {
                if ($wrongStreak >= 2) $level = 'sedang';
            }

            session([
                "activity.$id.difficulty" => $level,
                "activity.$id.streak_correct" => $correctStreak,
                "activity.$id.streak_wrong" => $wrongStreak,
            ]);

            // Hitung Poin Adaptif
            $pointEasy = (int) Settings::where('name', 'soal_mudah')->value('value');
            $pointMedium = (int) Settings::where('name', 'soal_sedang')->value('value');
            $pointHard = (int) Settings::where('name', 'soal_sulit')->value('value');

            $basePoint = $question->difficulty === 'mudah' ? $pointEasy : ($question->difficulty === 'sedang' ? $pointMedium : $pointHard);
            if (!$correct) $basePoint = 0;

            $prevBase = session("activity.$id.total_base_point", 0);
            session(["activity.$id.total_base_point" => $prevBase + $basePoint]);

            $bonus = 0;
            if ($correct) {
                if ($correctStreak == 2) $bonus = 5;
                else if ($correctStreak == 3) $bonus = 10;
                else if ($correctStreak >= 4) $bonus = 15;
            }

            $prevReal = session("activity.$id.total_real_point", 0);
            session(["activity.$id.total_real_point" => $prevReal + ($basePoint + $bonus)]);
        }

        $saOptions = [];
        if ($question->type === 'ShortAnswer') {
            $saOptions = is_array($question->SA_answer) ? $question->SA_answer : json_decode($question->SA_answer, true);
            if (!is_array($saOptions)) $saOptions = [];
        }

        return response()->json([
            'correct' => $correct,
            'correct_answer' => $question->type === 'MultipleChoice' ? strtoupper($question->MC_answer) : implode(', ', $saOptions),
            'explanation' => $question->explanation ?? null,
            'new_level' => session("activity.$id.difficulty"),
            'streak_correct' => session("activity.$id.streak_correct")
        ]);
    }

    public function finishTest(Request $req, $id)
    {
        $userId = Auth::id();
        $activity = Activity::findOrFail($id);

        $totalBase = session("activity.$id.total_base_point", 0);
        $totalReal = session("activity.$id.total_real_point", 0);
        $bonusPoint = $totalReal - $totalBase;

        // Ambil waktu mulai & hitung durasi
        $activityResult = ActivityResult::where('id_activity', $id)->where('id_user', $userId)->first();
        if ($activityResult && $activityResult->start_time) {
            $start = Carbon::parse($activityResult->start_time);
        } else {
            $startString = session("activity.$id.start_time", null);
            $start = $startString ? Carbon::parse($startString) : Carbon::now();
        }
        $end = Carbon::now();
        $durationSeconds = max(0, $end->getTimestamp() - $start->getTimestamp());

        // ====================================================
        // HITUNG TOTAL BENAR (ANTI-CHEAT: Tarik Langsung dari DB)
        // ====================================================
        $totalCorrect = ActivityAnswer::where('id_activity', $id)
            ->where('id_user', $userId)
            ->where('is_correct', 1)
            ->count();

        // Jumlah soal yang dikerjakan
        $jumlahSoal = session("activity.$id.totalQuestions", null);
        if ($jumlahSoal === null) {
            $jumlahSoal = $activity->questions()->where('type', '!=', 'Essay')->count();
        }
        $jumlahSoal = (int) $jumlahSoal;

        $statusBenar = ($totalCorrect === $jumlahSoal) ? true : false;

        // ====================================================
        // TAHAP 1: PERHITUNGAN NILAI INDIVIDUAL 1 - 100
        // ====================================================
        $pointEasy = (float) (Settings::where('name', 'soal_mudah')->value('value') ?? 0);
        $pointMedium = (float) (Settings::where('name', 'soal_sedang')->value('value') ?? 0);
        $pointHard = (float) (Settings::where('name', 'soal_sulit')->value('value') ?? 0);

        // if ($activity->addaptive === 'yes') {
        if (false) { // Matikan mode adaptif sementara
            // Logika Adaptif
            $mediumBest = min(2, $jumlahSoal);
            $hardBest = max(0, $jumlahSoal - $mediumBest);
            $bestCase = ($mediumBest * $pointMedium) + ($hardBest * $pointHard);
            if ($bestCase <= 0) $bestCase = 1;

            $nilaiAkhir = round(($totalBase / $bestCase) * 100, 2);
        } else {
            // Logika Non-Adaptif Biasa (Contoh: Benar 8 / 10 * 100 = Nilai 80)
            if ($jumlahSoal > 0) {
                $nilaiAkhir = round(($totalCorrect / $jumlahSoal) * 100, 2);
            } else {
                $nilaiAkhir = 0;
            }
        }

        // Batasi nilai agar tidak menembus batas aneh
        if ($nilaiAkhir > 100) $nilaiAkhir = 100;

        $status = $nilaiAkhir >= ($activity->kkm ?? 70) ? 'Pass' : 'Remedial';

        // ====================================================
        // SIMPAN HASIL AKHIR KE DATABASE
        // ====================================================
        ActivityResult::updateOrCreate(
            ['id_activity' => $id, 'id_user' => $userId],
            [
                'result' => $totalReal,
                'bonus_poin' => $bonusPoint,
                'real_poin' => $totalBase,
                'result_status' => $status,
                'waktu_mengerjakan' => $durationSeconds,
                'total_benar' => $totalCorrect,
                'start_time' => $start,
                'end_time' => $end,
                'status_benar' => $statusBenar,
                'nilai_akhir' => $nilaiAkhir,
            ]
        );

        $activityResult = ActivityResult::where('id_activity', $id)->where('id_user', $userId)->first();

        // Bersihkan session
        session()->forget("activity.$id");

        return response()->json([
            'status' => 'saved',
            'duration_seconds' => $durationSeconds,
            'total_correct' => $totalCorrect,
            'jumlah_soal' => $jumlahSoal,
            'result_db' => $activityResult ? [
                'result' => $activityResult->result,
                'bonus_poin' => $activityResult->bonus_poin,
                'real_poin' => $activityResult->real_poin,
                'result_status' => $activityResult->result_status,
                'waktu_mengerjakan' => $activityResult->waktu_mengerjakan,
                'total_benar' => $activityResult->total_benar,
                'start_time' => optional($activityResult->start_time)->toDateTimeString(),
                'end_time' => optional($activityResult->end_time)->toDateTimeString(),
                'status_benar' => (bool) $activityResult->status_benar,
                'nilai_akhir' => $activityResult->nilai_akhir,
            ] : null,
        ]);
    }

    private function redirectWithAlert(string $message, string $type = 'error')
    {
        $swalKey = match ($type) {
            'success' => 'swal_success',
            'warning' => 'swal_warning',
            default   => 'swal_error',
        };

        return redirect()->route('siswa.aktivitas')->with([
            'error'   => $type === 'error' ? $message : null,
            'warning' => $type === 'warning' ? $message : null,
            'success' => $type === 'success' ? $message : null,
            $swalKey  => $message,
        ]);
    }
}
