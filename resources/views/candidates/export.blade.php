@extends('layouts.app')

@section('content')
    <div class="container mt-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold">Export Candidates</h2>
            <a href="{{ route('candidates.index') }}" class="btn btn-secondary">Back</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <div class="row g-4">

            <div class="col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        Export filters
                    </div>

                    <div class="card-body">
                        <form action="{{ route('candidates.export') }}" method="GET">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Country</label>
                                    <select name="country" class="form-select js-tom-select">
                                        <option value="">All</option>
                                        @foreach (['VN', 'JP', 'KR', 'TW', 'DE'] as $country)
                                            <option value="{{ $country }}" @selected(($filters['country'] ?? null) === $country)>{{ $country }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Experience</label>
                                    <input type="number" min="0" max="50" name="experience" class="form-control"
                                        value="{{ $filters['experience'] ?? '' }}" placeholder="Minimum years">
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select js-tom-select">
                                        <option value="">All</option>
                                        @foreach (['Applied', 'Interview', 'Hired', 'Rejected'] as $status)
                                            <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Skills</label>
                                    <select name="skill_ids[]" class="form-select js-tom-select" multiple>
                                        @foreach ($skills as $skill)
                                            <option value="{{ $skill->id }}"
                                                @selected(in_array((string) $skill->id, array_map('strval', $filters['skill_ids'] ?? []), true))>
                                                {{ $skill->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Languages</label>
                                    <input type="text" name="languages" class="form-control"
                                        value="{{ $filters['languages'] ?? '' }}" placeholder="Vietnamese, English">
                                </div>

                                <div class="col-12 d-flex gap-2">
                                    <button class="btn btn-outline-success flex-fill">Apply filter</button>
                                    <a href="{{ route('candidates.export') }}" class="btn btn-outline-secondary">Reset</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        Queue export
                    </div>

                    <div class="card-body">
                        <form action="{{ route('candidates.export.store') }}" method="POST">
                            @csrf

                            <input type="hidden" name="country" value="{{ $filters['country'] ?? '' }}">
                            <input type="hidden" name="experience" value="{{ $filters['experience'] ?? '' }}">
                            <input type="hidden" name="languages" value="{{ $filters['languages'] ?? '' }}">
                            <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">

                            @foreach ($filters['skill_ids'] ?? [] as $skillId)
                                <input type="hidden" name="skill_ids[]" value="{{ $skillId }}">
                            @endforeach

                            <p class="text-muted small mb-3">
                                Khi bấm queue, hệ thống sẽ tạo file Excel từ danh sách đang lọc.
                            </p>

                            <button class="btn btn-success w-100">Queue Export</button>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">
                        Export file
                    </div>

                    <div class="card-body" id="exportStatusCard"
                        data-status-url="{{ route('candidates.export.status') }}"
                        data-has-pending="{{ $exportQueued ? '1' : '0' }}"
                        data-initial-ready="{{ $exportFileExists ? '1' : '0' }}"
                        data-initial-file-url="{{ $exportFileUrl ?? '' }}">
                        @if ($exportQueued)
                            <div id="exportStatusMessage" class="alert alert-info">
                                Export đã được đưa vào queue. Hệ thống đang tạo file.
                            </div>
                            <div class="progress mb-2" style="height: 12px;">
                                <div id="exportProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success"
                                    role="progressbar" style="width: 10%;" aria-valuenow="10" aria-valuemin="0" aria-valuemax="100">
                                    10%
                                </div>
                            </div>
                        @endif

                        <div id="exportReadyBlock" @style(['display: none;' => ! $exportFileExists])>
                            <div class="alert alert-success mb-3">
                                File export mới đã sẵn sàng để tải xuống.
                            </div>
                            <a id="exportDownloadLink" href="{{ $exportFileUrl ?? '#' }}" class="btn btn-primary w-100" download>
                                Download current export
                            </a>
                            <small id="exportUpdatedAt" class="text-muted d-block mt-2">
                                @if ($exportFileUpdatedAt)
                                    Updated: {{ \Carbon\Carbon::createFromTimestamp($exportFileUpdatedAt)->diffForHumans() }}
                                @endif
                            </small>
                        </div>

                        <div id="exportIdleBlock" @style(['display: none;' => $exportFileExists || $exportQueued])>
                            <div class="text-muted">
                                Chưa có file export mới sẵn sàng. Hãy lọc rồi queue export.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                        <span>Danh sách ứng viên sẽ export</span>
                        <span class="badge bg-light text-dark">{{ $candidates->total() }} records</span>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Avatar</th>
                                        <th>Name</th>
                                        <th>Country</th>
                                        <th>Experience</th>
                                        <th>Skills</th>
                                        <th>Languages</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($candidates as $candidate)
                                        <tr>
                                            <td>
                                                @include('candidates.partials.avatar', [
                                                    'candidate' => $candidate,
                                                    'size' => 48,
                                                ])
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ $candidate->full_name }}</div>
                                                <small class="text-muted">{{ $candidate->email }}</small>
                                            </td>
                                            <td>{{ $candidate->current_country ?? 'N/A' }}</td>
                                            <td>{{ $candidate->experience_years }} years</td>
                                            <td>
                                                @forelse ($candidate->skills as $skill)
                                                    <span class="badge bg-primary me-1 mb-1">{{ $skill->name }}</span>
                                                @empty
                                                    <span class="text-muted">No skills</span>
                                                @endforelse
                                            </td>
                                            <td>
                                                @if ($candidate->languages)
                                                    @foreach (explode(',', $candidate->languages) as $language)
                                                        <span class="badge bg-success me-1 mb-1">{{ trim($language) }}</span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted">No languages</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">{{ $candidate->status }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                No candidates found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer">
                        {{ $candidates->links() }}
                    </div>
                </div>
            </div>
        </div>

        @if ($exportQueued)
            @push('scripts')
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const statusCard = document.getElementById('exportStatusCard');
                        const progressBar = document.getElementById('exportProgressBar');
                        const statusMessage = document.getElementById('exportStatusMessage');
                        const readyBlock = document.getElementById('exportReadyBlock');
                        const idleBlock = document.getElementById('exportIdleBlock');
                        const downloadLink = document.getElementById('exportDownloadLink');
                        const updatedAt = document.getElementById('exportUpdatedAt');

                        if (!statusCard || !progressBar) {
                            return;
                        }

                        const statusUrl = statusCard.dataset.statusUrl;
                        let polling = true;

                        const setProgress = function(progress) {
                            progressBar.style.width = progress + '%';
                            progressBar.setAttribute('aria-valuenow', String(progress));
                            progressBar.textContent = progress + '%';
                        };

                        const showReadyState = function(fileUrl, timestampText) {
                            setProgress(100);
                            progressBar.classList.remove('progress-bar-animated');
                            progressBar.classList.remove('progress-bar-striped');
                            progressBar.classList.add('bg-primary');

                            if (statusMessage) {
                                statusMessage.className = 'alert alert-success';
                                statusMessage.textContent = 'File export đã sẵn sàng để tải xuống.';
                            }

                            if (readyBlock) {
                                readyBlock.style.display = 'block';
                            }

                            if (idleBlock) {
                                idleBlock.style.display = 'none';
                            }

                            if (downloadLink && fileUrl) {
                                downloadLink.href = fileUrl;
                            }

                            if (updatedAt && timestampText) {
                                updatedAt.textContent = timestampText;
                            }
                        };

                        const pollStatus = function() {
                            if (!polling || !statusUrl) {
                                return;
                            }

                            fetch(statusUrl, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json'
                                },
                                credentials: 'same-origin'
                            })
                                .then((response) => response.json())
                                .then((data) => {
                                    if (data.progress) {
                                        setProgress(data.progress);
                                    }

                                    if (data.ready) {
                                        polling = false;
                                        showReadyState(data.file_url, data.updated_at ? 'Updated: just now' : '');
                                        return;
                                    }

                                    if (data.status === 'processing' && statusMessage) {
                                        statusMessage.className = 'alert alert-warning';
                                        statusMessage.textContent = 'Export đang được xử lý...';
                                    }
                                })
                                .catch(() => {
                                    // Keep polling quietly; the next request may succeed.
                                });
                        };

                        pollStatus();
                        const interval = setInterval(() => {
                            if (!polling) {
                                clearInterval(interval);
                                return;
                            }

                            pollStatus();
                        }, 2000);
                    });
                </script>
            @endpush
        @endif
    </div>
    </div>
@endsection
