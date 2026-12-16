<?php
/* MIT, derived from the original moderator_strikes driver. */
namespace Askvortsov\AutoModerator\Metric;

use Flarum\User\User;
use FoF\ModeratorWarnings\Model\Warning;
use FoF\ModeratorWarnings\Event\WarningWasCreated;
use FoF\ModeratorWarnings\Event\WarningWasDeleted;
use FoF\ModeratorWarnings\Event\WarningWasHidden;
use FoF\ModeratorWarnings\Event\WarningWasRestored;

class ModeratorStrikes implements MetricDriverInterface
{
    public function translationKey(): string { return 'nodeloc-auto-moderator.admin.metric_drivers.moderator_strikes'; }
    public function extensionDependencies(): array { return ['fof-moderator-warnings']; }
    public function eventTriggers(): array
    {
        $user = fn ($event) => User::find($event->warning->user_id);
        return [WarningWasCreated::class => $user, WarningWasDeleted::class => $user,
            WarningWasHidden::class => $user, WarningWasRestored::class => $user];
    }
    public function getValue(User $user): int
    {
        // Preserve the legacy aggregate: hiding a warning does not erase strikes.
        return (int) Warning::where('user_id', $user->id)->sum('strikes');
    }
}
