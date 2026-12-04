<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationPhase;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\EiaApplication;
use App\Models\EiaCategory;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // Applicants use /dashboard. Admin and Super Admin work from /admin/dashboard.
    public function __invoke(Request $request)
    {
        if (! $request->user()->isUser()) {
            return redirect()->route('admin.dashboard');
        }

        return $this->render($request);
    }

    // Route is already limited to Admin and Super Admin in routes/admin.php
    public function admin(Request $request)
    {
        return $this->render($request);
    }

    private function render(Request $request)
    {
        $user = $request->user();

        // Users see only their own applications. Admin and Super Admin see all.
        $base = fn () => $user->isUser()
            ? EiaApplication::where('user_id', $user->id)
            : EiaApplication::query();

        $byStatus = fn (ApplicationStatus $status) => $base()->where('status', $status->value)->count();

        [$hero, $stats] = match (true) {
            $user->isSuperAdmin() => [
                [
                    'label' => 'Total applications',
                    'value' => EiaApplication::count(),
                    'hint' => 'Monitor submissions and assign review types across applications.',
                    'cta' => 'Manage categories',
                    'href' => route('categories.index'),
                ],
                [
                    ['label' => 'Pending', 'value' => $byStatus(ApplicationStatus::PendingReview), 'tone' => 'gold'],
                    ['label' => 'Users', 'value' => User::where('role', Role::User->value)->count(), 'tone' => 'green'],
                    ['label' => 'Admins', 'value' => User::where('role', Role::Admin->value)->count(), 'tone' => 'slate'],
                    ['label' => 'Categories', 'value' => EiaCategory::count(), 'tone' => 'green'],
                ],
            ],
            $user->isAdmin() => [
                [
                    'label' => 'Awaiting your review',
                    'value' => $byStatus(ApplicationStatus::PendingReview),
                    'hint' => 'Applications and uploads that need an accept or decline decision.',
                    'cta' => 'Open review queue',
                    'href' => route('admin.applications.index'),
                ],
                [
                    ['label' => 'Pending', 'value' => $byStatus(ApplicationStatus::PendingReview), 'tone' => 'gold'],
                    ['label' => 'Declined', 'value' => $byStatus(ApplicationStatus::Declined), 'tone' => 'red'],
                    ['label' => 'Awaiting upload', 'value' => $byStatus(ApplicationStatus::AwaitingUpload), 'tone' => 'slate'],
                    ['label' => 'Approved', 'value' => $byStatus(ApplicationStatus::Approved), 'tone' => 'green'],
                ],
            ],
            default => [
                [
                    'label' => 'My applications',
                    'value' => $base()->count(),
                    'hint' => 'Submit and track your EIA registration from one place.',
                    'cta' => 'New application',
                    'href' => route('applications.create'),
                ],
                [
                    ['label' => 'In review', 'value' => $byStatus(ApplicationStatus::PendingReview), 'tone' => 'gold'],
                    ['label' => 'Declined', 'value' => $byStatus(ApplicationStatus::Declined), 'tone' => 'red'],
                    ['label' => 'Awaiting your upload', 'value' => $byStatus(ApplicationStatus::AwaitingUpload), 'tone' => 'slate'],
                    ['label' => 'Approved', 'value' => $byStatus(ApplicationStatus::Approved), 'tone' => 'green'],
                ],
            ],
        };

        // Count of applications sitting in each active phase
        $pipeline = collect([
            ApplicationPhase::Application,
            ApplicationPhase::Disclosure,
            ApplicationPhase::PreApprovalFac,
            ApplicationPhase::FinalReport,
            ApplicationPhase::Certificate,
        ])->map(fn (ApplicationPhase $phase) => [
            'label' => $phase->label(),
            'count' => $base()->where('current_phase', $phase->value)->count(),
        ]);
        $pipelineMax = max(1, $pipeline->max('count'));

        $rowsTitle = match (true) {
            $user->isAdmin() => 'Review queue',
            $user->isUser() => 'My applications',
            default => 'Recent applications',
        };

        $emptyText = $user->isUser()
            ? 'You have not started an application yet. Choose New application to begin.'
            : 'Nothing is waiting for review right now.';

        $rows = $base()
            ->with('user')
            ->when($user->isAdmin(), fn ($query) => $query->where('status', ApplicationStatus::PendingReview->value))
            ->latest()
            ->limit(6)
            ->get();

        $notifications = $user->notifications()->latest()->limit(4)->get();

        return view('dashboard', compact(
            'hero', 'stats', 'pipeline', 'pipelineMax', 'rowsTitle', 'emptyText', 'rows', 'notifications'
        ));
    }
}