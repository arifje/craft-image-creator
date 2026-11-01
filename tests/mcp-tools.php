<?php

declare(strict_types=1);

// Uses development dependencies and an in-memory Yii app; no Craft database or providers.
use arifje\craftimagecreator\mcp\ImageTools;
use craft\console\Application;
use Mcp\Exception\ToolCallException;
use yii\caching\ArrayCache;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';
require dirname(__DIR__) . '/vendor/craftcms/cms/src/Craft.php';

// Bypass application initialization so no site services or database are booted.
Craft::$app = (new ReflectionClass(Application::class))->newInstanceWithoutConstructor();
$tools = new ImageTools();
$cacheMethod = new ReflectionMethod($tools, 'cache');
try {
    $cacheMethod->invoke($tools);
    throw new RuntimeException('Missing cache must produce a controlled tool error.');
} catch (ToolCallException $exception) {
    if (!str_contains($exception->getMessage(), 'cache storage is required')) {
        throw $exception;
    }
}
$cache = new ArrayCache();
Craft::$app->set('cache', $cache);
if ($cacheMethod->invoke($tools) !== $cache) {
    throw new RuntimeException('The configured cache must be retained.');
}
foreach (['options', 'generate', 'result'] as $name) {
    $method = new ReflectionMethod($tools, $name);
    foreach ($method->getAttributes() as $attribute) {
        $attribute->newInstance();
    }
    foreach ($method->getParameters() as $parameter) {
        foreach ($parameter->getAttributes() as $attribute) {
            $attribute->newInstance();
        }
    }
}
echo "MCP dependency attributes and cache regression checks passed.\n";
