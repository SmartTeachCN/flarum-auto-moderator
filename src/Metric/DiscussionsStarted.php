<?php

/*
 * This file is part of nodeloc/flarum-auto-moderator
 *
 *  Copyright (c) 2021 Alexander Skvortsov.
 *
 *  For detailed copyright and license information, please view the
 *  LICENSE file that was distributed with this source code.
 */

namespace Askvortsov\AutoModerator\Metric;

use Flarum\Post\Event\Posted;
use Flarum\Discussion\Event\Started;
use Flarum\Discussion\Event\Deleted;
use Flarum\User\User;

class DiscussionsStarted implements MetricDriverInterface
{
    public function translationKey(): string
    {
        return 'nodeloc-auto-moderator.admin.metric_drivers.discussions_started';
    }

    public function extensionDependencies(): array
    {
        return [];
    }

    public function eventTriggers(): array
    {
        return [
            Posted::class => fn (Posted $event) => $event->post->user,
            Started::class => fn (Started $event) => $event->discussion->user,
            Deleted::class => fn (Deleted $event) => $event->discussion->user,
        ];
    }

    public function getValue(User $user): int
    {
        return $user->discussions()->where('is_private', false)->count();
    }
}
