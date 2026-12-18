<?php

namespace App\Actions\Users;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChangeUserStatus
{
    public function handle(User $user, UserStatus $status): void
    {
        $user->forceFill(['status' => $status])->save();

        if ($status !== UserStatus::Active) {
            $this->endSessions($user);
        }
    }

    /**
     * Other session drivers rely on canAccessPanel(), which Filament checks on
     * every request; rotating the remember token kills "remember me" cookies.
     */
    private function endSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->getKey())->delete();
        }

        $user->forceFill(['remember_token' => Str::random(60)])->save();
    }
}
