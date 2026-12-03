<?php

namespace App\Policies;

use App\Enums\ReadingPlanStatus;
use App\Models\ReadingPlan;
use App\Models\User;

/**
 * 読書計画の認可。どの操作も、計画した本人だけに許す。読了した計画は、削除だけできる（Q-105）。
 */
class ReadingPlanPolicy
{
    /**
     * 読書計画を編集・更新できるか（F-30）。
     *
     * @param  User  $user  操作するユーザー
     * @param  ReadingPlan  $plan  対象の読書計画
     * @return bool 本人の、読了していない計画なら true
     */
    public function update(User $user, ReadingPlan $plan): bool
    {
        return $this->isOwner($user, $plan) && $plan->status !== ReadingPlanStatus::Completed;
    }

    /**
     * 読書計画を読了にできるか（F-32）。
     *
     * @param  User  $user  操作するユーザー
     * @param  ReadingPlan  $plan  対象の読書計画
     * @return bool 本人の、読了していない計画なら true
     */
    public function complete(User $user, ReadingPlan $plan): bool
    {
        return $this->isOwner($user, $plan) && $plan->status !== ReadingPlanStatus::Completed;
    }

    /**
     * 読書計画を削除できるか（F-31）。
     *
     * @param  User  $user  操作するユーザー
     * @param  ReadingPlan  $plan  対象の読書計画
     * @return bool 本人の計画なら true
     */
    public function delete(User $user, ReadingPlan $plan): bool
    {
        return $this->isOwner($user, $plan);
    }

    /**
     * 計画した本人か。
     *
     * @param  User  $user  操作するユーザー
     * @param  ReadingPlan  $plan  対象の読書計画
     * @return bool 本人なら true
     */
    private function isOwner(User $user, ReadingPlan $plan): bool
    {
        return $user->id === $plan->user_id;
    }
}
