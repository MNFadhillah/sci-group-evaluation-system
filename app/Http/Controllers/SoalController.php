<?php

namespace App\Http\Controllers;

use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SoalController extends Controller
{
  private function getTeacherTopicsAndLevels(int $guruId): array
  {
    $topics = DB::table('topics')
      ->join('subject', 'topics.id_subject', '=', 'subject.id')
      ->join('classes', 'subject.id_class', '=', 'classes.id')
      ->join('teacher_classes', 'classes.id', '=', 'teacher_classes.id_class')
      ->where('teacher_classes.id_teacher', $guruId)
      ->select(
        'topics.id',
        'topics.title',
        'subject.name as subject_name',
        'classes.name as class_name',
        'classes.level as jenjang'
      )
      ->distinct()
      ->orderBy('classes.name')
      ->orderBy('topics.title')
      ->get();

    $jenjangList = DB::table('classes')
      ->join('teacher_classes', 'classes.id', '=', 'teacher_classes.id_class')
      ->where('teacher_classes.id_teacher', $guruId)
      ->select('classes.level')
      ->distinct()
      ->orderBy('classes.level')
      ->pluck('classes.level');

    return [$topics, $jenjangList];
  }

  public function showGenerator()
  {
    [$topics, $jenjangList] = $this->getTeacherTopicsAndLevels(Auth::id());

    return view('guru.generateSoal', [
      'topics' => $topics,
      'jenjangList' => $jenjangList,
      'jumlahInput' => 10,
      'selectedTargetMode' => 'mode2',
    ]);
  }

  public function generateAI(Request $request)
  {
    $request->validate([
      'topic' => 'required|integer|exists:topics,id',
      'jenjang' => 'required|string',
      'jumlah' => 'required|integer|min:1|max:50',
      'target_mode' => 'nullable|in:mode2,mode1_essay,all',
    ], [
      'topic.required' => 'Topik wajib dipilih.',
      'jenjang.required' => 'Jenjang wajib dipilih.',
      'jumlah.required' => 'Jumlah soal wajib diisi.',
    ]);

    [$topics, $jenjangList] = $this->getTeacherTopicsAndLevels(Auth::id());
    $topic = Topic::findOrFail($request->topic);
    $selectedJenjang = $request->jenjang;
    $jumlah = (int) $request->jumlah;
    $targetMode = $request->input('target_mode', 'mode2');

    // Sesuaikan instruksi jenis soal & contoh skema JSON berdasarkan pilihan guru
    if ($targetMode === 'mode2') {
      $aturanJenis = <<<TXT
4. Jenis soal HANYA boleh campuran "MultipleChoice" dan "ShortAnswer" secara proporsional (JANGAN membuat soal bertipe "Essay" karena untuk kuis auto-grading):
   - "MultipleChoice": wajib memiliki 5 opsi ("a" sampai "e") di dalam "MC_option" dan 1 huruf kunci jawaban kecil ("a"-"e") di "MC_Answer".
   - "ShortAnswer": wajib memiliki array variasi jawaban benar di "SA_option".
TXT;
      $contohJson = <<<JSON
[
  {
    "id_topic": "{$topic->id}",
    "difficulty": "mudah",
    "type": "MultipleChoice",
    "pertanyaan": {
      "text": "Contoh pertanyaan pilihan ganda?",
      "url": null
    },
    "MC_option": [
      {"a": {"teks": "Opsi A", "url": null}},
      {"b": {"teks": "Opsi B", "url": null}},
      {"c": {"teks": "Opsi C", "url": null}},
      {"d": {"teks": "Opsi D", "url": null}},
      {"e": {"teks": "Opsi E", "url": null}}
    ],
    "MC_Answer": "a"
  },
  {
    "id_topic": "{$topic->id}",
    "difficulty": "sedang",
    "type": "ShortAnswer",
    "pertanyaan": {
      "text": "Contoh pertanyaan isian singkat?",
      "url": null
    },
    "SA_option": ["Jawaban 1", "Jawaban 2"]
  }
]
JSON;
    } elseif ($targetMode === 'mode1_essay') {
      $aturanJenis = <<<TXT
4. Jenis soal HANYA bertipe "Essay" (uraian/studi kasus analitis untuk dikerjakan secara berkelompok):
   - "Essay": tidak perlu menyertakan "MC_option", "MC_Answer", maupun "SA_option".
TXT;
      $contohJson = <<<JSON
[
  {
    "id_topic": "{$topic->id}",
    "difficulty": "sedang",
    "type": "Essay",
    "pertanyaan": {
      "text": "Contoh studi kasus atau pertanyaan uraian mendalam untuk diskusi kelompok?",
      "url": null
    }
  }
]
JSON;
    } else {
      $aturanJenis = <<<TXT
4. Distribusikan jenis soal ("MultipleChoice", "ShortAnswer", "Essay") secara merata:
   - "MultipleChoice": wajib memiliki 5 opsi ("a" sampai "e") di dalam "MC_option" dan 1 huruf kunci jawaban kecil ("a"-"e") di "MC_Answer".
   - "ShortAnswer": wajib memiliki array variasi jawaban benar di "SA_option".
   - "Essay": tidak perlu menyertakan "MC_option", "MC_Answer", maupun "SA_option".
TXT;
      $contohJson = <<<JSON
[
  {
    "id_topic": "{$topic->id}",
    "difficulty": "mudah",
    "type": "MultipleChoice",
    "pertanyaan": {
      "text": "Contoh pertanyaan pilihan ganda?",
      "url": null
    },
    "MC_option": [
      {"a": {"teks": "Opsi A", "url": null}},
      {"b": {"teks": "Opsi B", "url": null}},
      {"c": {"teks": "Opsi C", "url": null}},
      {"d": {"teks": "Opsi D", "url": null}},
      {"e": {"teks": "Opsi E", "url": null}}
    ],
    "MC_Answer": "a"
  },
  {
    "id_topic": "{$topic->id}",
    "difficulty": "sedang",
    "type": "ShortAnswer",
    "pertanyaan": {
      "text": "Contoh pertanyaan isian singkat?",
      "url": null
    },
    "SA_option": ["Jawaban 1", "Jawaban 2"]
  },
  {
    "id_topic": "{$topic->id}",
    "difficulty": "sulit",
    "type": "Essay",
    "pertanyaan": {
      "text": "Contoh pertanyaan uraian/essay?",
      "url": null
    }
  }
]
JSON;
    }

    $prompt = <<<PROMPT
Buatkan TEPAT {$jumlah} butir soal untuk topik "{$topic->title}" jenjang {$selectedJenjang}.

ATURAN WAJIB:
1. Keluaran HANYA berupa JSON Array murni yang valid berisi TEPAT {$jumlah} objek soal.
2. Nilai "id_topic" pada setiap objek WAJIB diisi "{$topic->id}".
3. Distribusikan tingkat kesulitan ("mudah", "sedang", "sulit") secara proporsional hingga total seluruh soal berjumlah {$jumlah} butir.
{$aturanJenis}
5. Field "pertanyaan" berbentuk objek {"text": "Isi pertanyaan...", "url": null}.

Gunakan struktur skema JSON berikut sebagai acuan format saja (tetap hasilkan TEPAT {$jumlah} soal):

{$contohJson}
PROMPT;

    return view('guru.generateSoal', [
      'topics' => $topics,
      'prompt' => $prompt,
      'selectedTopic' => $topic->id,
      'selectedJenjang' => $selectedJenjang,
      'jenjangList' => $jenjangList,
      'jumlahInput' => $jumlah,
      'selectedTargetMode' => $targetMode,
    ]);
  }

  public function importQuestionJson(Request $request)
  {
    $mode = $request->upload_mode;
    $rawContent = null;

    if ($mode === 'paste') {
      $request->validate(['json_text' => 'required|string']);
      $rawContent = $request->json_text;
    } elseif ($mode === 'file') {
      $request->validate(['file' => 'required|file|mimes:json,txt']);
      $rawContent = file_get_contents($request->file('file')->getRealPath());
    } else {
      return back()->with('error', 'Metode import tidak dikenali.');
    }

    // Bersihkan blok markdown ```json ... ``` jika hasil copy-paste langsung dari AI
    $cleanJson = trim((string) $rawContent);
    $cleanJson = preg_replace('/^```(?:json)?\s*/i', '', $cleanJson);
    $cleanJson = preg_replace('/\s*```$/', '', $cleanJson);

    $json = json_decode($cleanJson, true);

    if (!is_array($json)) {
      return back()->with('error', 'Format JSON tidak valid. Pastikan teks diawali [ dan diakhiri ].');
    }

    $importedCount = 0;

    foreach ($json as $item) {
      if (
        !isset($item['id_topic'], $item['type'], $item['difficulty'], $item['pertanyaan']) ||
        !in_array($item['type'], ['MultipleChoice', 'ShortAnswer', 'Essay'], true)
      ) {
        continue;
      }

      $topicId = (int) $item['id_topic'];
      if (!Topic::where('id', $topicId)->exists()) {
        continue;
      }

      $difficulty = strtolower(trim((string) $item['difficulty']));
      if (!in_array($difficulty, ['mudah', 'sedang', 'sulit'], true)) {
        $difficulty = 'sedang';
      }

      $pertanyaanRaw = is_array($item['pertanyaan'])
        ? $item['pertanyaan']
        : ['text' => (string) $item['pertanyaan'], 'url' => null];

      $questionPayload = [
        'text' => $pertanyaanRaw['text'] ?? '',
        'URL'  => $pertanyaanRaw['URL'] ?? ($pertanyaanRaw['url'] ?? null),
      ];

      $mcOption = null;
      $saAnswer = null;
      $mcAnswer = null;

      if ($item['type'] === 'MultipleChoice') {
        $mcOption = isset($item['MC_option']) ? json_encode($item['MC_option']) : null;
        $mcAnswer = isset($item['MC_Answer']) ? strtolower(trim((string) $item['MC_Answer'])) : null;
      } elseif ($item['type'] === 'ShortAnswer') {
        $saRaw = $item['SA_option'] ?? ($item['SA_answer'] ?? null);
        $saAnswer = is_array($saRaw) ? json_encode(array_values($saRaw)) : null;
      }

      DB::table('question')->insert([
        'id_topic'   => $topicId,
        'type'       => $item['type'],
        'difficulty' => $difficulty,
        'question'   => json_encode($questionPayload),
        'MC_option'  => $mcOption,
        'SA_answer'  => $saAnswer,
        'MC_answer'  => $mcAnswer,
        'created_by' => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
      ]);

      $importedCount++;
    }

    if ($importedCount === 0) {
      return back()->with('error', 'Tidak ada soal yang berhasil diimpor. Periksa kembali struktur JSON dan ID Topik.');
    }

    return back()->with([
      'success' => "Berhasil mengimpor {$importedCount} soal sekaligus ke Bank Soal!",
      'imported_count' => $importedCount,
    ]);
  }
}
