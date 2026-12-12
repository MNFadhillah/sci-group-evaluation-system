<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Classes;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DataSiswaController extends Controller
{
    /**
     * Ambil seluruh ID kelas yang dibuat atau diampu oleh guru yang sedang login.
     */
    private function getTeacherClassIds(int $teacherId): array
    {
        $createdClassIds = Classes::where('created_by', $teacherId)
            ->pluck('id')
            ->toArray();

        $taughtClassIds = DB::table('teacher_classes')
            ->where('id_teacher', $teacherId)
            ->pluck('id_class')
            ->toArray();

        return array_values(array_unique(array_merge($createdClassIds, $taughtClassIds)));
    }

    /**
     * Ambil seluruh ID aktivitas yang berada di dalam daftar kelas guru.
     */
    private function getActivityIdsInClasses(array $classIds): array
    {
        if (empty($classIds)) {
            return [];
        }

        return DB::table('activities')
            ->join('topics', 'activities.id_topic', '=', 'topics.id')
            ->join('subject', 'topics.id_subject', '=', 'subject.id')
            ->whereIn('subject.id_class', $classIds)
            ->pluck('activities.id')
            ->toArray();
    }

    /**
     * Halaman utama daftar siswa yang tergabung di kelas guru.
     */
    public function index(Request $request)
    {
        $teacherId = Auth::id();
        $classIds = $this->getTeacherClassIds($teacherId);

        $classes = Classes::whereIn('id', $classIds)
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $selectedClassId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        if ($selectedClassId && !in_array($selectedClassId, $classIds, true)) {
            abort(403, 'Anda tidak memiliki akses ke kelas ini.');
        }

        $targetClassIds = $selectedClassId ? [$selectedClassId] : $classIds;
        $activityIds = $this->getActivityIdsInClasses($targetClassIds);
        $search = trim((string) $request->input('search', ''));

        $students = User::where('role', 'student')
            ->whereHas('enrolledClasses', function ($query) use ($targetClassIds) {
                $query->whereIn('classes.id', $targetClassIds);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('id_other', 'like', "%{$search}%");
                });
            })
            ->with(['enrolledClasses' => function ($query) use ($targetClassIds) {
                $query->whereIn('classes.id', $targetClassIds)
                    ->orderBy('classes.name');
            }])
            ->withCount([
                'activityResults as completed_activities_count' => function ($query) use ($activityIds) {
                    $query->whereIn('id_activity', $activityIds);
                },
                'badges as badges_count' => function ($query) use ($targetClassIds) {
                    $query->whereIn('user_badge.id_class', $targetClassIds);
                },
            ])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('guru.datasiswa', compact(
            'classes',
            'students',
            'selectedClassId',
            'search'
        ));
    }

    /**
     * Halaman detail progres nilai & badge satu siswa pada kelas guru.
     */
    public function show(int $studentId)
    {
        $teacherId = Auth::id();
        $classIds = $this->getTeacherClassIds($teacherId);

        $student = User::where('role', 'student')->findOrFail($studentId);

        $studentClasses = $student->enrolledClasses()
            ->whereIn('classes.id', $classIds)
            ->orderBy('classes.name')
            ->get();

        if ($studentClasses->isEmpty()) {
            abort(403, 'Siswa ini tidak terdaftar di kelas yang Anda ampu.');
        }

        $enrolledClassIds = $studentClasses->pluck('id')->toArray();
        $activityIds = $this->getActivityIdsInClasses($enrolledClassIds);

        $results = DB::table('activity_result')
            ->join('activities', 'activity_result.id_activity', '=', 'activities.id')
            ->join('topics', 'activities.id_topic', '=', 'topics.id')
            ->join('subject', 'topics.id_subject', '=', 'subject.id')
            ->join('classes', 'subject.id_class', '=', 'classes.id')
            ->where('activity_result.id_user', $student->id)
            ->whereIn('activity_result.id_activity', $activityIds)
            ->select(
                'activity_result.*',
                'activities.title as activity_title',
                'activities.evaluation_mode',
                'activities.is_group_activity',
                'activities.kkm',
                'subject.name as subject_name',
                'classes.name as class_name'
            )
            ->orderByDesc('activity_result.updated_at')
            ->get();

        $badges = DB::table('user_badge')
            ->join('badge', 'user_badge.id_badge', '=', 'badge.id')
            ->leftJoin('activities', 'user_badge.id_activity', '=', 'activities.id')
            ->leftJoin('classes', 'user_badge.id_class', '=', 'classes.id')
            ->where('user_badge.id_student', $student->id)
            ->whereIn('user_badge.id_class', $enrolledClassIds)
            ->select(
                'badge.name as badge_name',
                'badge.description as badge_description',
                'badge.path_icon',
                'activities.title as activity_title',
                'classes.name as class_name',
                'user_badge.created_at as earned_at'
            )
            ->orderByDesc('user_badge.created_at')
            ->get();

        return view('guru.detailsiswa', compact(
            'student',
            'studentClasses',
            'results',
            'badges'
        ));
    }

    /**
     * Keluarkan siswa dari kelas tertentu (berguna jika ada akun ganda saat uji coba).
     */
    public function removeFromClass(int $classId, int $studentId)
    {
        $teacherId = Auth::id();
        $classIds = $this->getTeacherClassIds($teacherId);

        if (!in_array($classId, $classIds, true)) {
            abort(403, 'Anda tidak berhak mengelola kelas ini.');
        }

        $kelas = Classes::findOrFail($classId);
        $activityIds = $this->getActivityIdsInClasses([$classId]);

        DB::transaction(function () use ($kelas, $studentId, $activityIds) {
            $kelas->students()->detach($studentId);

            if (!empty($activityIds)) {
                $groupIds = DB::table('activity_groups')
                    ->whereIn('id_activity', $activityIds)
                    ->pluck('id')
                    ->toArray();

                if (!empty($groupIds)) {
                    DB::table('activity_group_members')
                        ->whereIn('id_group', $groupIds)
                        ->where('id_user', $studentId)
                        ->delete();
                }
            }
        });

        return back()->with('success', 'Siswa berhasil dikeluarkan dari kelas ' . $kelas->name . '.');
    }
}