<?php
namespace Askvortsov\AutoModerator\Api;

use Askvortsov\AutoModerator\Action\ActionManager;
use Askvortsov\AutoModerator\Criterion;
use Askvortsov\AutoModerator\Metric\MetricManager;
use Askvortsov\AutoModerator\Requirement\RequirementManager;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Foundation\ValidationException;
use Illuminate\Contracts\Validation\Factory;
use Tobyz\JsonApiServer\Context;

class CriterionResource extends AbstractDatabaseResource
{
    public function type(): string { return 'criteria'; }
    public function model(): string { return Criterion::class; }
    public function endpoints(): array
    {
        return [Endpoint\Index::make()->admin(), Endpoint\Show::make()->admin(),
            Endpoint\Create::make()->admin(), Endpoint\Update::make()->admin(), Endpoint\Delete::make()->admin()];
    }
    public function fields(): array
    {
        return [
            Schema\Str::make('name')->writable()->requiredOnCreate()->required()->maxLength(200),
            Schema\Str::make('icon')->writable()->requiredOnCreate()->required()->maxLength(50),
            Schema\Str::make('description')->writable(),
            Schema\Arr::make('actions')->writable(),
            Schema\Arr::make('metrics')->writable(),
            Schema\Arr::make('requirements')->writable(),
            Schema\Boolean::make('isValid')->get(fn (Criterion $c) => $c->isValid(resolve(ActionManager::class), resolve(MetricManager::class), resolve(RequirementManager::class))),
            Schema\Arr::make('invalidActionSettings')->get(fn (Criterion $c) => $c->invalidDriverSettings(resolve(ActionManager::class), $c->actions)->messages()),
            Schema\Arr::make('invalidRequirementSettings')->get(fn (Criterion $c) => $c->invalidDriverSettings(resolve(RequirementManager::class), $c->requirements)->messages()),
        ];
    }
    public function saving(object $model, Context $context): ?object
    {
        $context->getActor()->assertAdmin();
        $model->last_edited_by_id = $context->getActor()->id;
        $model->description ??= '';
        $config = ['actions' => $model->actions, 'metrics' => $model->metrics, 'requirements' => $model->requirements];
        $validator = resolve(Factory::class)->make($config, [
            'actions' => 'array', 'metrics' => 'array', 'requirements' => 'array',
            'actions.*.type' => 'required|string', 'actions.*.gain' => 'required|boolean',
            'actions.*.settings' => 'present|array',
            'metrics.*.type' => 'required|string', 'metrics.*.min' => 'required|numeric|min:-1',
            'metrics.*.max' => 'required|numeric|min:-1',
            'requirements.*.type' => 'required|string', 'requirements.*.negated' => 'required|boolean',
            'requirements.*.settings' => 'present|array',
        ]);
        if ($validator->fails()) throw new ValidationException(['configuration' => implode("\n", $validator->errors()->all())]);
        foreach (['actions' => ActionManager::class, 'metrics' => MetricManager::class, 'requirements' => RequirementManager::class] as $key => $manager) {
            $drivers = resolve($manager)->getDrivers();
            foreach ($config[$key] as $item) {
                if (($key === 'actions' && !is_bool($item['gain'])) || ($key === 'requirements' && !is_bool($item['negated']))) {
                    throw new ValidationException([$key => 'Flags must be JSON booleans.']);
                }
                if (!isset($drivers[$item['type']])) throw new ValidationException([$key => 'Unknown or unavailable driver: '.$item['type']]);
                if ($key !== 'metrics') {
                    $errors = $drivers[$item['type']]->validateSettings($item['settings'], resolve(Factory::class));
                    if ($errors->isNotEmpty()) throw new ValidationException([$key => implode("\n", $errors->all())]);
                } elseif ($item['max'] != -1 && $item['min'] > $item['max']) {
                    throw new ValidationException(['metrics' => 'Minimum exceeds maximum.']);
                }
            }
        }
        return $model;
    }
}
