<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Student;
use App\Models\User;
use App\Support\DashboardState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function metrics(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'data' => $this->getCachedPayload($user),
        ]);
    }

    public function stream(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->stream(function () use ($user): void {
            @ini_set('output_buffering', 'off');
            @ini_set('zlib.output_compression', '0');
            @set_time_limit(0);

            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            echo ": connected\n\n";
            flush();

            $lastVersion = null;

            while (! connection_aborted()) {
                $currentVersion = DashboardState::currentVersion();

                if ($currentVersion !== $lastVersion) {
                    $payload = $this->getCachedPayload($user->fresh(['roles.permissions']), $currentVersion);
                    echo "event: dashboard-update\n";
                    echo 'data: ' . json_encode($payload) . "\n\n";
                    flush();
                    $lastVersion = $currentVersion;
                }

                echo ": heartbeat\n\n";
                flush();

                usleep(5000000);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function getCachedPayload(User $user, ?int $version = null): array
    {
        $resolvedVersion = $version ?? DashboardState::currentVersion();
        $scope = $this->permissionScopeKey($user);
        $cacheKey = DashboardState::payloadCacheKey($resolvedVersion, $scope);

        return Cache::rememberForever($cacheKey, fn (): array => $this->buildPayload($user));
    }

    private function permissionScopeKey(User $user): string
    {
        $scopes = [
            $user->hasPermission('books.view') ? 'books' : 'no-books',
            $user->hasPermission('students.view') ? 'students' : 'no-students',
            $user->hasPermission('issues.view') ? 'issues' : 'no-issues',
        ];

        return implode('-', $scopes);
    }

    private function buildPayload(User $user): array
    {
        $canViewBooks = $user->hasPermission('books.view');
        $canViewStudents = $user->hasPermission('students.view');
        $canViewIssues = $user->hasPermission('issues.view');

        $totalVolumes = $canViewBooks ? (int) Book::query()->sum('quantity') : 0;
        $activeBooks = $canViewBooks ? (int) Book::query()->where('is_active', true)->count() : 0;
        $inactiveBooks = $canViewBooks ? (int) Book::query()->where('is_active', false)->count() : 0;
        $activePatrons = $canViewStudents ? (int) Student::query()->where('is_active', true)->count() : 0;

        $activeIssueQuery = BookIssue::query()->whereNull('returned_at');
        $booksOnLoan = $canViewIssues ? (int) (clone $activeIssueQuery)->count() : 0;
        $overdueReturns = $canViewIssues ? (int) (clone $activeIssueQuery)->whereDate('due_date', '<', today())->count() : 0;

        $issuedCopies = $booksOnLoan;
        $availableCopies = $canViewBooks ? max($totalVolumes - $issuedCopies, 0) : 0;

        $recentCirculation = [];
        if ($canViewIssues) {
            $recentCirculation = BookIssue::query()
                ->with([
                    'student:id,name',
                    'bookCopy:id,book_id',
                    'bookCopy.book:id,title',
                ])
                ->latest('issued_at')
                ->limit(4)
                ->get()
                ->map(function (BookIssue $issue): array {
                    $isOverdue = is_null($issue->returned_at) && $issue->due_date && $issue->due_date->isPast();
                    $status = $issue->returned_at ? 'returned' : ($isOverdue ? 'overdue' : 'on loan');

                    return [
                        'title' => $issue->bookCopy?->book?->title ?? 'Unknown title',
                        'patron' => $issue->student?->name ?? 'Unknown student',
                        'dueDate' => optional($issue->due_date)->toDateString(),
                        'status' => $status,
                    ];
                })
                ->all();
        }

        $ratio = static fn (int $value, int $total): int => $total > 0 ? (int) round(($value / $total) * 100) : 0;

        return [
            'stats' => [
                'totalVolumes' => $totalVolumes,
                'activePatrons' => $activePatrons,
                'booksOnLoan' => $booksOnLoan,
                'overdueReturns' => $overdueReturns,
            ],
            'recentCirculation' => $recentCirculation,
            'collectionSnapshot' => [
                ['label' => 'Active Books', 'count' => $activeBooks, 'pct' => $ratio($activeBooks, $totalVolumes)],
                ['label' => 'Inactive Books', 'count' => $inactiveBooks, 'pct' => $ratio($inactiveBooks, $totalVolumes)],
                ['label' => 'Available Copies', 'count' => $availableCopies, 'pct' => $ratio($availableCopies, $totalVolumes)],
                ['label' => 'Issued Copies', 'count' => $issuedCopies, 'pct' => $ratio($issuedCopies, $totalVolumes)],
            ],
        ];
    }
}
