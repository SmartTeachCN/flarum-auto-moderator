<?php

namespace Askvortsov\AutoModerator\Requirement;

use Flarum\User\Event\EmailChanged;
use Flarum\User\User;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\Validation\Factory;

class EmailMatchesRegex implements RequirementDriverInterface
{

    public function translationKey(): string {
        return 'nodeloc-auto-moderator.admin.requirement_drivers.email_matches_regex';
    }

    public function availableSettings(): array
    {
        return [
            'regex' => 'nodeloc-auto-moderator.admin.in_group_settings.regex'
        ];
    }

    public function validateSettings(array $settings, Factory $validator): MessageBag
    {
        return $validator->make($settings, [
            'regex' => ['required', 'string', function ($attribute, $value, $fail) {
                if (@preg_match('/'.$value.'/', '') === false) $fail('Invalid email regular expression.');
            }],
        ])->errors();
    }

    public function extensionDependencies(): array {
        return [];
    }

    public function eventTriggers(): array {
        return [
            EmailChanged::class => function (EmailChanged $event) {
                return $event->user;
            }
        ];
    }

    public function userSatisfies(User $user, array $settings = []): bool {
        $regex = $settings['regex'];
        return boolval(preg_match("/$regex/", $user->email));
    }
}
