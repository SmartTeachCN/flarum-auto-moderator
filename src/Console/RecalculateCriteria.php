<?php
namespace Askvortsov\AutoModerator\Console;

use Askvortsov\AutoModerator\Action\ActionManager;
use Askvortsov\AutoModerator\CriteriaCalculator;
use Askvortsov\AutoModerator\Criterion;
use Askvortsov\AutoModerator\Metric\MetricManager;
use Askvortsov\AutoModerator\Requirement\RequirementManager;
use Flarum\User\Event\LoggedIn;
use Flarum\User\User;
use Illuminate\Console\Command;

class RecalculateCriteria extends Command
{
    protected $signature = 'criteria:recalculate {--amount=500} {--execute : Explicitly apply transitions and actions; default is read-only}';
    protected $description = 'Preview rule matches without changing historical snapshots or rewards.';

    public function handle(CriteriaCalculator $calculator, ActionManager $actions, MetricManager $metrics, RequirementManager $requirements): int
    {
        $amount = filter_var($this->option('amount'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5000]]);
        if ($amount === false) {
            $this->error('Amount must be an integer between 1 and 5000.');
            return 1;
        }
        $matched = $gained = $lost = 0;
        $criteria = Criterion::all()->filter(fn ($c) => $c->isValid($actions, $metrics, $requirements));
        User::query()->chunkById($amount, function ($users) use ($calculator, $criteria, &$matched, &$gained, &$lost) {
            foreach ($users as $user) {
                if ($this->option('execute')) {
                    $calculator->recalculate($user, LoggedIn::class);
                    continue;
                }
                $previous = $user->criteria()->pluck('criteria.id')->flip();
                $values = [];
                foreach ($criteria as $criterion) {
                    $matches = $calculator->matches($user, $criterion, $values);
                    $matched += (int) $matches;
                    $gained += (int) ($matches && !$previous->has($criterion->id));
                    $lost += (int) (!$matches && $previous->has($criterion->id));
                }
            }
        });
        $this->info($this->option('execute') ? 'Explicit transitions completed.' : "Read-only: matched=$matched gained=$gained lost=$lost. No actions executed.");
        return 0;
    }
}
