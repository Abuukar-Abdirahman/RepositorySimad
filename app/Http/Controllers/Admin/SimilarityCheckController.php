<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Thesis;
use App\Models\ThesisVector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class SimilarityCheckController extends Controller
{
    public function check(Request $request): JsonResponse
    {
        $request->validate([
            'file_path' => 'required|string',
            'title' => 'required|string',
        ]);

        $aiServiceUrl = config('thesis.ai.service_url', 'http://localhost:8001');

        // Step 1: Check exact title match
        $titleExists = Thesis::whereRaw('LOWER(title) = ?', [strtolower(trim($request->title))])->first();
        if ($titleExists) {
            return response()->json([
                'status' => 'blocked',
                'message' => 'A thesis with this exact title already exists.',
                'matches' => [[
                    'thesis_id' => $titleExists->id,
                    'title' => $titleExists->title,
                    'author' => $titleExists->author_name,
                    'year' => $titleExists->academic_year,
                    'department' => $titleExists->department?->name ?? '—',
                    'similarity_score' => 1.0,
                    'level' => 'blocked',
                ]],
            ]);
        }

        // Step 2: Extract abstract from the uploaded PDF
        $filePath = Storage::disk('local')->path($request->file_path);
        if (!file_exists($filePath)) {
            return response()->json(['status' => 'error', 'message' => 'PDF file not found'], 404);
        }

        // Send to GROBID via Python service to extract abstract
        try {
            $extractResponse = Http::timeout(120)
                ->attach('file', file_get_contents($filePath), basename($request->file_path))
                ->post("{$aiServiceUrl}/extract");

            if (!$extractResponse->successful()) {
                return response()->json(['status' => 'error', 'message' => 'Failed to extract text from PDF'], 500);
            }

            $abstract = $extractResponse->json('abstract', '');
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'AI service is not available: ' . $e->getMessage()], 503);
        }

        // Use abstract, or fall back to title
        $textForCheck = $abstract ?: $request->title;

        // Step 3: Get all existing embeddings
        $existingVectors = ThesisVector::with('thesis:id,title,author_name,academic_year,department_id', 'thesis.department:id,name')->get();

        $embeddings = [];
        $thesisMap = [];
        foreach ($existingVectors as $vector) {
            if ($vector->thesis) {
                $embeddings[(string) $vector->thesis_id] = $vector->embedding;
                $thesisMap[$vector->thesis_id] = $vector->thesis;
            }
        }

        // Step 4: Send to Python service for similarity check
        try {
            $checkResponse = Http::timeout(60)
                ->post("{$aiServiceUrl}/check-duplicate", [
                    'text' => $textForCheck,
                    'embeddings' => $embeddings,
                ]);

            if (!$checkResponse->successful()) {
                return response()->json(['status' => 'error', 'message' => 'Similarity check failed'], 500);
            }
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'AI service error: ' . $e->getMessage()], 503);
        }

        $results = $checkResponse->json('results', []);

        // Step 5: Apply thresholds and build response
        $blockThreshold = config('thesis.similarity.block_threshold', 0.90);
        $warningThreshold = config('thesis.similarity.warning_threshold', 0.70);
        $noticeThreshold = config('thesis.similarity.notice_threshold', 0.40);

        $matches = [];
        $overallStatus = 'clear'; // clear, notice, warning, blocked

        foreach ($results as $result) {
            $score = $result['similarity_score'];
            if ($score < $noticeThreshold) {
                continue;
            }

            $thesisId = $result['thesis_id'];
            $thesis = $thesisMap[$thesisId] ?? null;
            if (!$thesis) {
                continue;
            }

            $level = 'notice';
            if ($score >= $blockThreshold) {
                $level = 'blocked';
                $overallStatus = 'blocked';
            } elseif ($score >= $warningThreshold) {
                $level = 'warning';
                if ($overallStatus !== 'blocked') {
                    $overallStatus = 'warning';
                }
            } else {
                if ($overallStatus === 'clear') {
                    $overallStatus = 'notice';
                }
            }

            $matches[] = [
                'thesis_id' => $thesisId,
                'title' => $thesis->title,
                'author' => $thesis->author_name,
                'year' => $thesis->academic_year,
                'department' => $thesis->department?->name ?? '—',
                'similarity_score' => $score,
                'level' => $level,
            ];
        }

        return response()->json([
            'status' => $overallStatus,
            'message' => match ($overallStatus) {
                'blocked' => 'This thesis is too similar to an existing one and cannot be uploaded.',
                'warning' => 'Similar theses were found. Please review before uploading.',
                'notice' => 'Some related theses exist but the content appears different enough.',
                default => 'No similar theses found. Safe to upload.',
            },
            'matches' => $matches,
        ]);
    }

    /**
     * Lightweight info page for a similar thesis — shows its abstract, keywords
     * and key details (plus the similarity % with the upload, if provided).
     * Opened in a new tab from the duplicate-check modal.
     */
    public function info(Thesis $thesis, Request $request)
    {
        $thesis->load(['department.faculty', 'keywords']);

        $score = $request->query('score');
        $score = is_numeric($score) ? (float) $score : null;

        return view('admin.thesis-info', [
            'thesis' => $thesis,
            'score' => $score,
        ]);
    }

    /**
     * Download a similar thesis's PDF from the info page. Admin review only:
     * ignores the public is_downloadable flag and does not log/count downloads.
     */
    public function download(Thesis $thesis)
    {
        if (! $thesis->file_path || ! Storage::disk('local')->exists($thesis->file_path)) {
            abort(404, 'This thesis has no PDF on file.');
        }

        $fullPath = Storage::disk('local')->path($thesis->file_path);
        $fileName = ($thesis->slug ?: 'thesis') . '.pdf';

        return response()->download($fullPath, $fileName, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
