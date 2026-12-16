<?php

namespace Askvortsov\AutoModerator\Action;

use Flarum\User\Event\GroupsChanged;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Contracts\Support\MessageBag;
use Flarum\User\User;

class RemoveFromGroup implements ActionDriverInterface
{
    public function translationKey(): string
    {
        return 'nodeloc-auto-moderator.admin.action_drivers.remove_from_group';
    }

    public function availableSettings(): array
    {
        return [
            'group_id' => 'nodeloc-auto-moderator.lib.group_id'
        ];
    }

    public function validateSettings(array $settings, Factory $validator): MessageBag
    {
        return $validator->make($settings, [
            'group_id' => 'required|integer|min:5|exists:groups,id',
        ])->errors();
    }

    public function extensionDependencies(): array
    {
        return [];
    }

    public function execute(User $user, array $settings, User $lastEditedBy)
    {
        $lastEditedBy->assertAdmin();
        if ((int) $settings['group_id'] <= 4) throw new \Flarum\User\Exception\PermissionDeniedException;
        $groups = $user->groups()->get()->all();
        $user->groups()->detach($settings['group_id']);

        resolve('events')->dispatch(new GroupsChanged($user, $groups));
    }
}
