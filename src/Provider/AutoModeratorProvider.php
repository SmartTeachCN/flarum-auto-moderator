<?php
namespace Askvortsov\AutoModerator\Provider;

use Askvortsov\AutoModerator\CriteriaCalculator;
use Askvortsov\AutoModerator\Metric\MetricManager;
use Askvortsov\AutoModerator\Requirement\RequirementManager;
use Flarum\Foundation\AbstractServiceProvider;
use Flarum\User\Event\LoggedIn;
use Flarum\User\Event\Registered;
use Flarum\User\User;
use Illuminate\Contracts\Events\Dispatcher;

class AutoModeratorProvider extends AbstractServiceProvider
{
    public function register()
    {
        $this->container->singleton(CriteriaCalculator::class);
    }

    public function boot(Dispatcher $events, MetricManager $metrics, RequirementManager $requirements)
    {
        $triggers = [
            LoggedIn::class => [fn ($event) => $event->user],
            Registered::class => [fn ($event) => $event->user],
        ];
        foreach ([$metrics, $requirements] as $manager) {
            foreach ($manager->getDrivers() as $driver) {
                foreach ($driver->eventTriggers() as $event => $getUser) {
                    $triggers[$event][] = $getUser;
                }
            }
        }
        // Notification serialization clears model-local afterSave callbacks.
        // Keep pending events outside the model and discard abandoned edits with it.
        $pending = new \WeakMap();
        $events->listen('eloquent.saved: '.User::class, function (User $user) use ($pending) {
            if (!isset($pending[$user])) return;
            $events = $pending[$user];
            unset($pending[$user]);
            foreach (array_keys($events) as $event) {
                $this->container->make(CriteriaCalculator::class)->recalculate($user, $event);
            }
        });
        foreach ($triggers as $event => $getUsers) {
            $events->listen($event, function ($payload) use ($event, $getUsers, $pending) {
                $users = [];
                foreach ($getUsers as $getUser) {
                    $user = $getUser($payload);
                    if ($user instanceof User && $user->exists) $users[$user->id] = $user;
                }
                foreach ($users as $user) {
                    // Suspend and Money also dispatch from User\Saving. Locking and
                    // refreshing that row now would discard the administrator's edit.
                    if ($user->isDirty()) {
                        $pending[$user] ??= [];
                        $pending[$user][$event] = true;
                    } else {
                        $this->container->make(CriteriaCalculator::class)->recalculate($user, $event);
                    }
                }
            });
        }
    }
}
