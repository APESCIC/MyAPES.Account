<?php

namespace Plugins\Recruitment\Dashboard;

use App\Contracts\ModuleAttentionProvider;
use App\Core\Accounts\User;
use App\Modules\ModuleAttentionItem;
use App\Modules\ModuleInstanceDefinition;
use Plugins\Recruitment\Models\RecruitmentApplication;

class RecruitmentApplicationAttentionProvider implements ModuleAttentionProvider
{
    public function attention(
        ModuleInstanceDefinition $instance,
        User $user,
        int $limit = 6,
    ): array {
        $canReview = $user->can(RecruitmentApplication::PERMISSION_PREFIX.'review-applications')
            || $user->can(RecruitmentApplication::PERMISSION_PREFIX.'view-all');

        if (! $canReview && ! $user->can(RecruitmentApplication::PERMISSION_PREFIX.'view-own')) {
            return [];
        }

        return RecruitmentApplication::query()
            ->visibleTo($user)
            ->whereNotIn('status', RecruitmentApplication::TERMINAL_STATUSES)
            ->with(['user', 'recruitmentRole'])
            ->latest('updated_at')
            ->limit(max(0, $limit))
            ->get()
            ->map(function (RecruitmentApplication $application) use ($instance, $canReview): ModuleAttentionItem {
                $roleTitle = $application->recruitmentRole?->title ?? 'Application';
                $routeName = $canReview
                    ? 'apes-cic.recruitment.applications.show'
                    : 'recruitment.applications.show';

                return new ModuleAttentionItem(
                    $instance->key(),
                    'application',
                    'clipboard-list',
                    'APES CIC',
                    'Application',
                    $roleTitle,
                    $application->status,
                    null,
                    null,
                    $application->user ? "From: {$application->user->name}" : null,
                    $application->updated_at,
                    $routeName,
                    $application->id,
                );
            })
            ->all();
    }
}
