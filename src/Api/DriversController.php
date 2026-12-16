<?php
namespace Askvortsov\AutoModerator\Api;

use Askvortsov\AutoModerator\Action\ActionManager;
use Askvortsov\AutoModerator\Metric\MetricManager;
use Askvortsov\AutoModerator\Requirement\RequirementManager;
use Flarum\Http\RequestUtil;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;

class DriversController implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        RequestUtil::getActor($request)->assertAdmin();
        $attributes = [];
        foreach (['action' => ActionManager::class, 'metric' => MetricManager::class, 'requirement' => RequirementManager::class] as $kind => $manager) {
            $attributes[$kind] = [];
            foreach ([false, true] as $missing) {
                foreach (resolve($manager)->getDrivers($missing) as $type => $driver) {
                    $attributes[$kind][$type] = [
                        'translationKey' => $driver->translationKey(), 'missingExt' => $missing,
                        'availableSettings' => method_exists($driver, 'availableSettings') ? $driver->availableSettings() : [],
                    ];
                }
            }
        }
        return new JsonResponse(['data' => ['type' => 'automoderator-drivers', 'id' => 'global', 'attributes' => $attributes]]);
    }
}
