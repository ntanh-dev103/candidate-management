<?php

namespace App\Http\Controllers;

use App\Events\CandidateAccountCreated;
use App\Http\Requests\StoreCandidateRequest;
use App\Http\Requests\UpdateCandidateRequest;
use App\Models\Candidate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\Experience;
use App\Models\Education;
use App\Models\Skill;
use App\Exports\CandidateExport;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Controllers\CandidateExportController;
use App\Jobs\ExportCandidatesJob;
use App\Jobs\GenerateCandidateAvatarJob;
use App\Imports\CandidateImport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;


class CandidateController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Candidate::with('skills');

        if ($request->search) {
            $query->where(function ($subQuery) use ($request) {
                $subQuery->where('phone', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->gender) {
            $query->where('gender', $request->gender);
        }

        if ($request->country) {
            $query->where('current_country', $request->country);
        }

        if ($request->desired_country) {
            $query->where('desired_country', $request->desired_country);
        }

        if ($request->education) {
            $query->where('education_level', $request->education);
        }

        if ($request->experience) {
            $query->where('experience_years', '>=', $request->experience);
        }

        $candidates = $query
            ->latest()
            ->paginate(10)
            ->appends($request->query());

        return view('candidates.index', compact('candidates'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('candidates.create', [
            'candidate' => new Candidate(),
            'experiences' => Experience::all(),
            'educations' => Education::all(),
            'skills' => Skill::orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCandidateRequest $request)
    {
        $data = $request->validated();

        // Relationship
        $skillValues = $data['skill_ids'] ?? [];
        unset($data['skill_ids']);

        // Avatar
        $avatarBase64 = $data['avatar_base64'] ?? null;
        unset($data['avatar_base64']);

        if ($avatarBase64) {
            $data['avatar_url'] = $this->storeAvatarFromBase64($avatarBase64);
        }

        // CV
        if (array_key_exists('cv_url', $data) && empty($data['cv_url'])) {
            $data['cv_url'] = null;
        }

        $candidate = DB::transaction(function () use ($data, $skillValues) {

            // Tạo Candidate
            $candidate = Candidate::create($data);

            // Lưu quan hệ Skill
            $candidate->skills()->sync($this->resolveSkillIds($skillValues));

            return $candidate;
        });

        // Nếu không upload avatar thì sinh avatar mặc định
        if (empty($candidate->avatar_url)) {
            GenerateCandidateAvatarJob::dispatch($candidate);
        }

        // Gửi event mail
        CandidateAccountCreated::dispatch($candidate->id);

        return redirect()
            ->route('candidates.index')
            ->with('success', 'Candidate created successfully.');
    }

    /**
     * Handle async CV upload for FilePond.
     */
    public function uploadCv(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:pdf|max:5120',
        ]);

        $file = $validated['file'];
        $path = $file->store('cvs', 'public');

        return response()->json([
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Candidate $candidate)
    {
        $candidate = Cache::remember(
            'candidate_' . $candidate->id,
            now()->addMinutes(30),
            function () use ($candidate) {
                return Candidate::with([
                    'skills',
                    'educations',
                    'experiences',
                ])->findOrFail($candidate->id);
            }
        );

        return view(
            'candidates.show',
            compact('candidate')
        );
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Candidate $candidate)
    {
        $candidate->load([
            'experiences',
            'educations',
            'skills',
        ]);

        return view('candidates.edit', [
            'candidate' => $candidate,
            'experiences' => Experience::all(),
            'educations' => Education::all(),
            'skills' => Skill::orderBy('name')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
  public function update(
    UpdateCandidateRequest $request,
    Candidate $candidate
) {
    DB::transaction(function () use ($request, $candidate) {

        $data = $request->validated();

        /*
        ==========================
        LẤY DANH SÁCH SKILL
        ==========================
        */
        $skillValues = $data['skill_ids'] ?? [];
        unset($data['skill_ids']);

        /*
        ==========================
        UPDATE AVATAR
        ==========================
        */
        $avatarBase64 = $data['avatar_base64'] ?? null;
        unset($data['avatar_base64']);

        if ($avatarBase64) {

            if ($candidate->avatar_url) {
                Storage::disk('public')
                    ->delete($candidate->avatar_url);
            }

            $data['avatar_url'] = $this->storeAvatarFromBase64(
                $avatarBase64
            );
        }

        /*
        ==========================
        UPDATE CV
        ==========================
        */
        if (array_key_exists('cv_url', $data)) {

            $newCvPath = $data['cv_url'] ?: null;

            if (
                $candidate->cv_url &&
                $candidate->cv_url !== $newCvPath
            ) {
                Storage::disk('public')
                    ->delete($candidate->cv_url);
            }

            $data['cv_url'] = $newCvPath;
        }

        /*
        ==========================
        UPDATE CANDIDATE
        ==========================
        */

        $candidate->update($data);

        /*
        ==========================
        TEST TRANSACTION
        (Chỉ dùng khi test)
        ==========================
        */

        // throw_if(
        //     true,
        //     \Exception::class,
        //     'Transaction Test'
        // );

        /*
        ==========================
        XỬ LÝ SKILL
        ==========================
        */

        $skillIds = $this->resolveSkillIds($skillValues);

        /*
        ==========================
        UPDATE BẢNG candidate_skill
        ==========================
        */

        $candidate->skills()->sync($skillIds);
    });

    return redirect()
        ->route('candidates.index')
        ->with(
            'success',
            'Candidate updated successfully.'
        );
}
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Candidate $candidate)
    {
        $candidate->delete();

        return redirect()
            ->route('candidates.index')
            ->with('success', 'Candidate deleted successfully.');
    }

    /**
     * Decode base64 avatar and store in storage/app/public/avatars.
     */
    private function storeAvatarFromBase64(string $avatarBase64): string
    {
        if (!preg_match('/^data:image\/(png|jpe?g|webp);base64,/', $avatarBase64, $matches)) {
            throw ValidationException::withMessages([
                'avatar_base64' => 'Avatar format is invalid. Use PNG, JPG, or WEBP.',
            ]);
        }

        $extension = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $raw = substr($avatarBase64, strpos($avatarBase64, ',') + 1);
        $binary = base64_decode($raw, true);

        if ($binary === false) {
            throw ValidationException::withMessages([
                'avatar_base64' => 'Avatar base64 data is invalid.',
            ]);
        }

        $path = 'avatars/' . Str::uuid() . '.' . $extension;

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    /**
     * Convert selected skill values into skill IDs.
     *
     * Tom Select can submit either numeric IDs or free-text values.
     */
    private function resolveSkillIds(array $skillValues): array
    {
        $skillIds = [];

        foreach ($skillValues as $value) {

            if (is_numeric($value)) {
                $skillIds[] = (int) $value;

                continue;
            }

            $skillName = trim((string) $value);

            if ($skillName === '') {
                continue;
            }

            $skill = Skill::firstOrCreate([
                'name' => $skillName,
            ]);

            $skillIds[] = $skill->id;
        }

        return $skillIds;
    }

    public function export(Request $request)
    {
        $filters = [
            'country' => $request->query('country'),
            'experience' => $request->query('experience'),
            'skill_ids' => (array) $request->query('skill_ids', []),
            'languages' => $request->query('languages'),
            'status' => $request->query('status'),
        ];

        $pendingExportFilePath = $request->session()->get('pending_export_file_path');
        $disk = Storage::disk('public');
   
        $exportFileUrl = null;
        $exportFileUpdatedAt = null;

        if ($pendingExportFilePath && $disk->exists($pendingExportFilePath)) {
            $exportFileUrl = asset('storage/' . $pendingExportFilePath);
            $exportFileUpdatedAt = $disk->lastModified($pendingExportFilePath);
        }

        return view('candidates.export', [
            'skills' => Skill::orderBy('name')->get(),
            'filters' => $filters,
            'candidates' => $this->buildExportQuery($filters)
                ->with('skills')
                ->latest()
                ->paginate(10)
                ->appends($request->query()),
            'pendingExportFilePath' => $pendingExportFilePath,
            'exportFileExists' => (bool) $exportFileUrl,
            'exportFileUrl' => $exportFileUrl,
            'exportFileUpdatedAt' => $exportFileUpdatedAt,
            'exportQueued' => (bool) $request->session()->get('export_queued'),
        ]);
    }

    public function exportStore(Request $request)
    {
        $validated = $request->validate([
            'country' => ['nullable', 'in:VN,JP,KR,TW,DE'],
            'experience' => ['nullable', 'integer', 'min:0', 'max:50'],
            'skill_ids' => ['nullable', 'array'],
            'skill_ids.*' => ['integer', 'exists:skills,id'],
            'languages' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:Applied,Interview,Hired,Rejected'],
        ]);

        $filters = [
            'country' => $validated['country'] ?? null,
            'experience' => $validated['experience'] ?? null,
            'skill_ids' => $validated['skill_ids'] ?? [],
            'languages' => $validated['languages'] ?? null,
            'status' => $validated['status'] ?? null,
        ];

        $exportFilePath = 'exports/candidates/' . now()->format('Ymd_His') . '_' . substr(md5(json_encode($filters)), 0, 12) . '.xlsx';
        $exportStatusKey = 'candidate_export_status:' . md5($exportFilePath);

        Cache::put($exportStatusKey, [
            'status' => 'queued',
            'progress' => 10,
            'file_path' => $exportFilePath,
            'updated_at' => now()->toDateTimeString(),
        ], now()->addHours(6));

        ExportCandidatesJob::dispatch($filters, $exportFilePath, $exportStatusKey);

        $request->session()->put('pending_export_file_path', $exportFilePath);
        $request->session()->put('pending_export_status_key', $exportStatusKey);
        $request->session()->put('export_queued', true);

        return redirect()
            ->route('candidates.export', $filters)
            ->with(
                'success',
                'Export request has been added to the queue.'
            );
    }

    public function exportStatus(Request $request): JsonResponse
    {
        $exportStatusKey = $request->session()->get('pending_export_status_key');
        $pendingExportFilePath = $request->session()->get('pending_export_file_path');

        if (! $exportStatusKey || ! $pendingExportFilePath) {
            return response()->json([
                'status' => 'idle',
                'progress' => 0,
                'ready' => false,
            ]);
        }

        $status = Cache::get($exportStatusKey, [
            'status' => 'queued',
            'progress' => 10,
            'file_path' => $pendingExportFilePath,
        ]);

        $disk = Storage::disk('public');
        $fileExists = $disk->exists($pendingExportFilePath);

        if ($fileExists) {
            $status['status'] = 'ready';
            $status['progress'] = 100;
            $status['file_url'] = asset('storage/' . $pendingExportFilePath);
            $status['updated_at'] = now()->toDateTimeString();
        } elseif (($status['status'] ?? null) === 'queued') {
            $status['progress'] = 10;
        }

        return response()->json([
            'status' => $status['status'] ?? 'queued',
            'progress' => $status['progress'] ?? 10,
            'ready' => ($status['status'] ?? null) === 'ready',
            'file_url' => $status['file_url'] ?? null,
            'updated_at' => $status['updated_at'] ?? null,
        ]);
    }

    private function buildExportQuery(array $filters)
    {
        $query = Candidate::query();

        if (!empty($filters['country'])) {
            $query->where('current_country', $filters['country']);
        }

        if (!empty($filters['experience'])) {
            $query->where('experience_years', '>=', (int) $filters['experience']);
        }

        if (!empty($filters['languages'])) {
            $query->where('languages', 'like', '%' . $filters['languages'] . '%');
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['skill_ids'])) {
            $skillIds = array_map('intval', $filters['skill_ids']);

            $query->whereHas('skills', function ($skillQuery) use ($skillIds) {
                $skillQuery->whereIn('skills.id', $skillIds);
            });
        }

        return $query;
    }
    public function import(Request $request)
{
    $request->validate([
        'file' => 'required|mimes:xlsx,xls'
    ]);

    Excel::import(
        new CandidateImport,
        $request->file('file')
    );

    return redirect()
        ->route('candidates.index')
        ->with(
            'success',
            'Import completed successfully.'
        );
}
}
