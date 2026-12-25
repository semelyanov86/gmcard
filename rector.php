<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Class_\InlineConstructorDefaultToPropertyRector;
use Rector\Config\RectorConfig;
use Rector\Php85\Rector\Property\AddOverrideAttributeToOverriddenPropertiesRector;
use Rector\Renaming\Rector\Name\RenameClassRector;
use RectorLaravel\Rector\Class_\RemoveDefaultAuthorizeTrueFromFormRequestRector;
use RectorLaravel\Rector\MethodCall\EloquentQueryToModelStaticMethodRector;
use RectorLaravel\Set\LaravelSetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/app',
        __DIR__ . '/config',
        __DIR__ . '/public',
        __DIR__ . '/resources',
        __DIR__ . '/tests',
    ])
    ->withSkip([
        // Style-only rules that go against the conventions of this project.
        AddOverrideAttributeToOverriddenPropertiesRector::class,
        EloquentQueryToModelStaticMethodRector::class,
        RemoveDefaultAuthorizeTrueFromFormRequestRector::class,
        RenameClassRector::class => [
            __DIR__ . '/tests/Feature/Promo/CreatePromoRequestTest.php',
            __DIR__ . '/tests/Feature/Promo/ApprovePromoRequestTest.php',
            __DIR__ . '/tests/Feature/Promo/RejectPromoRequestTest.php',
            __DIR__ . '/tests/Feature/Promo/UpdatePromoRequestTest.php',
        ],
    ])
    ->withRules([
        InlineConstructorDefaultToPropertyRector::class,
    ])
    // Without arguments the PHP version is taken from composer.json.
    ->withPhpSets()
    ->withComposerBased(phpunit: true)
    ->withSets([
        LaravelSetList::LARAVEL_100,
        LaravelSetList::LARAVEL_110,
        LaravelSetList::LARAVEL_120,
        LaravelSetList::LARAVEL_130_WITHOUT_ATTRIBUTES,
    ])
    ->withPreparedSets(laravelCodeQuality: true);
