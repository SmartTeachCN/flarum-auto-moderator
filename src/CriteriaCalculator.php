<?php
/* MIT, derived from nodeloc/flarum-auto-moderator e643580f (Alexander Skvortsov). */
namespace Askvortsov\AutoModerator;

use Askvortsov\AutoModerator\Action\ActionManager;
use Askvortsov\AutoModerator\Metric\MetricManager;
use Askvortsov\AutoModerator\Requirement\RequirementManager;
use Flarum\User\Event\LoggedIn;
use Flarum\User\Event\Registered;
use Flarum\User\User;
use RuntimeException;

class CriteriaCalculator
{
    private array $pending = [];

    public function __construct(
        protected ActionManager $actions,
        protected MetricManager $metrics,
        protected RequirementManager $requirements
    ) {}

    public function recalculate(User $user, string $eventClass): void
    {
        if (!$user->exists) return;
        $id = $user->id;
        if (isset($this->pending[$id])) {
            $this->pending[$id][$eventClass] = true;
            return;
        }
        $this->pending[$id] = [$eventClass => true];
        try {
            $current = $user->getConnection()->transaction(function () use ($id) {
                // The user row serializes all transitions, including an empty snapshot.
                $current = User::query()->lockForUpdate()->findOrFail($id);
                $visited = [];
                while ($this->pending[$id]) {
                    $event = array_key_first($this->pending[$id]);
                    unset($this->pending[$id][$event]);
                    $current->refresh();
                    $criteria = Criterion::query()->orderBy('id')->get();
                    $previous = $current->criteria()->pluck('criteria.id')->flip()->all();
                    $metricValues = [];
                    $gained = $lost = [];
                    foreach ($criteria as $criterion) {
                        if (!$criterion->isValid($this->actions, $this->metrics, $this->requirements)
                            || !$this->triggered($criterion, $event)) continue;
                        $matches = $this->matches($current, $criterion, $metricValues);
                        if ($matches === isset($previous[$criterion->id])) continue;
                        if ($matches) $gained[] = [$criterion, true];
                        else $lost[] = [$criterion, false];
                    }
                    // Preserve the original engine contract across all rules: losses
                    // precede gains, even when several rules manage the same group.
                    foreach (array_merge($lost, $gained) as [$criterion, $gain]) {
                        if (isset($visited[$criterion->id])) {
                            throw new RuntimeException('Auto Moderator rule cycle: '.$criterion->id);
                        }
                        $visited[$criterion->id] = true;
                        if ($gain) $current->criteria()->attach($criterion->id);
                        else $current->criteria()->detach($criterion->id);
                        foreach ($criterion->actions as $action) {
                            if ($action['gain'] === $gain) {
                                $this->actions->getDrivers()[$action['type']]->execute(
                                    $current, $action['settings'] ?? [], $criterion->lastEditedBy
                                );
                            }
                        }
                    }
                }
                return $current;
            });
        } finally {
            unset($this->pending[$id]);
        }
        // API serializers and later listeners hold the original instance, not the
        // locked model. Expose committed suspension, activation and Money changes.
        $user->setRawAttributes($current->getAttributes(), true);
        $user->unsetRelation('criteria');
        $user->unsetRelation('groups');
    }

    private function triggered(Criterion $criterion, string $event): bool
    {
        if ($event === LoggedIn::class || $event === Registered::class) return true;
        foreach ([$criterion->metrics, $criterion->requirements] as $i => $configs) {
            $drivers = ($i === 0 ? $this->metrics : $this->requirements)->getDrivers();
            foreach ($configs as $config) {
                if (isset($drivers[$config['type']]->eventTriggers()[$event])) return true;
            }
        }
        return false;
    }

    public function matches(User $user, Criterion $criterion, array &$values = []): bool
    {
        $metrics = $this->metrics->getDrivers();
        foreach ($criterion->metrics as $config) {
            $type = $config['type'];
            $value = $values[$type] ??= $metrics[$type]->getValue($user);
            $min = $config['min'] ?? -1;
            $max = $config['max'] ?? -1;
            if (($min != -1 && $value < $min) || ($max != -1 && $value > $max)) return false;
        }
        $requirements = $this->requirements->getDrivers();
        foreach ($criterion->requirements as $config) {
            $satisfied = $requirements[$config['type']]->userSatisfies($user, $config['settings'] ?? []);
            if ($satisfied === ($config['negated'] ?? false)) return false;
        }
        return true;
    }
}
