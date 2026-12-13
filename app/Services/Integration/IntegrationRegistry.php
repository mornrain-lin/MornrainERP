<?php

namespace App\Services\Integration;

/**
 * 厂商接入注册表：按 config/integration.php 决定当前激活的客户端。
 *
 * 业务侧只依赖 IntegrationInterface；新增厂商只需实现接口 + 注册一行。
 */
class IntegrationRegistry
{
    private static array $clients = [];

    public static function client(?string $name = null): ?IntegrationInterface
    {
        if ($name === null) {
            // 默认返回第一个已配置的客户端
            foreach (self::all() as $client) {
                if ($client->isConfigured()) {
                    return $client;
                }
            }

            return null;
        }

        return self::all()[$name] ?? null;
    }

    public static function all(): array
    {
        if (self::$clients === []) {
            self::$clients = [
                'sap' => new SapOdataClient(),
                'microsoft' => new MicrosoftGraphClient(),
                'kingdee' => new KingdeeApiClient(),
                'yonyou' => new YonyouApiClient(),
            ];
        }

        return self::$clients;
    }

    /** 已配置厂商显示名列表（设置页展示用） */
    public static function configuredNames(): array
    {
        $names = [];
        foreach (self::all() as $client) {
            if ($client->isConfigured()) {
                $names[] = $client->name();
            }
        }

        return $names;
    }
}
