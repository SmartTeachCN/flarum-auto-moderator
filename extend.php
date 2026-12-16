<?php
/* MIT, derived from nodeloc/flarum-auto-moderator e643580f. */
namespace Askvortsov\AutoModerator;

use Askvortsov\AutoModerator\Extend\AutoModerator;
use Askvortsov\AutoModerator\Provider\AutoModeratorProvider;
use Flarum\Api\Resource\UserResource;
use Flarum\Api\Schema\Relationship\ToMany;
use Flarum\Extend;
use Flarum\User\User;

return [
    (new Extend\Frontend('forum'))->js(__DIR__.'/js/dist/forum.js')->css(__DIR__.'/resources/less/forum.less'),
    (new Extend\Frontend('admin'))->js(__DIR__.'/js/dist/admin.js')->css(__DIR__.'/resources/less/admin.less'),
    (new Extend\Routes('api'))->get('/automod_drivers', 'automod_drivers.index', Api\DriversController::class),
    (new Extend\Model(User::class))->belongsToMany('criteria', Criterion::class, 'criterion_user'),
    (new Extend\ApiResource(Api\CriterionResource::class)),
    (new Extend\ApiResource(UserResource::class))->fields(fn () => [
        ToMany::make('criteria')->type('criteria')->visible(fn ($model, $context) => $context->getActor()->isAdmin()),
    ]),
    (new Extend\ServiceProvider)->register(AutoModeratorProvider::class),
    new Extend\Locales(__DIR__.'/resources/locale'),
    (new Extend\Console)->command(Console\RecalculateCriteria::class),
    (new AutoModerator)
        ->actionDriver('activate_email', Action\ActivateEmail::class)
        ->actionDriver('add_to_group', Action\AddToGroup::class)
        ->actionDriver('remove_from_group', Action\RemoveFromGroup::class)
        ->actionDriver('suspend', Action\Suspend::class)
        ->actionDriver('unsuspend', Action\Unsuspend::class)
        ->actionDriver('money', Action\Money::class)
        ->metricDriver('money', Metric\Money::class)
        ->metricDriver('discussions_entered', Metric\DiscussionsEntered::class)
        ->metricDriver('discussions_started', Metric\DiscussionsStarted::class)
        ->metricDriver('discussions_participated', Metric\DiscussionsParticipated::class)
        ->metricDriver('posts_made', Metric\PostsMade::class)
        ->metricDriver('likes_given', Metric\LikesGiven::class)
        ->metricDriver('likes_received', Metric\LikesReceived::class)
        ->metricDriver('best_answers', Metric\BestAnswers::class)
        ->metricDriver('moderator_strikes', Metric\ModeratorStrikes::class)
        ->requirementDriver('email_confirmed', Requirement\EmailConfirmed::class)
        ->requirementDriver('email_matches_regex', Requirement\EmailMatchesRegex::class)
        ->requirementDriver('in_group', Requirement\InGroup::class)
        ->requirementDriver('suspended', Requirement\Suspended::class),
];
