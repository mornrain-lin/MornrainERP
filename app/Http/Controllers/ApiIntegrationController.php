<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Integration\IntegrationInterface;
use App\Services\Integration\IntegrationRegistry;
use App\Services\Integration\WebhookDispatcher;
use Illuminate\Http\Request;

/**
 * 外部系统接入（REST API 侧）
 *
 *  - GET  /api/integration/status          哪些厂商已配置
 *  - POST /api/integration/sync/products   从已配置厂商拉取商品主数据
 *  - POST /api/integration/push            向已配置厂商推送单据
 *
 * 认证走 api.token；操作需 permission:settings.view / settings.update。
 * 未配置厂商一律 fail-closed：返回明确错误，不伪造成功。
 */
class ApiIntegrationController extends Controller
{
    public function status()
    {
        $clients = IntegrationRegistry::all();

        return response()->json([
            'data' => collect($clients)->map(fn (IntegrationInterface $c) => [
                'name' => $c->name(),
                'configured' => $c->isConfigured(),
            ])->values(),
        ]);
    }

    public function syncProducts(Request $request)
    {
        $client = IntegrationRegistry::client();
        if ($client === null) {
            return response()->json(['message' => '没有已配置的外部系统，请先在设置页完成对接配置'], 422);
        }

        $rows = $client->pullProducts((int) $request->input('limit', 100));
        $imported = 0;

        foreach ($rows as $row) {
            if (empty($row['sku'])) {
                continue;
            }
            Product::updateOrCreate(
                ['sku' => $row['sku']],
                ['name' => $row['name'] ?? $row['sku'], 'category' => $row['category'] ?? null],
            );
            $imported++;
        }

        return response()->json([
            'data' => [
                'vendor' => $client->name(),
                'pulled' => count($rows),
                'imported' => $imported,
            ],
        ]);
    }

    public function push(Request $request)
    {
        $client = IntegrationRegistry::client();
        if ($client === null) {
            return response()->json(['message' => '没有已配置的外部系统'], 422);
        }

        $type = (string) $request->input('type', '');
        $payload = $request->input('payload', []);

        try {
            $result = $client->pushDocument($type, is_array($payload) ? $payload : []);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $result], ($result['success'] ?? false) ? 200 : 502);
    }

    /** 出站 Webhook 手动触发（内部运维用） */
    public function dispatchWebhook(Request $request, string $event)
    {
        $config = config("integration.webhooks.{$event}");
        if ($config === null || ! filled($config['endpoint'] ?? '')) {
            return response()->json(['message' => "事件 {$event} 未配置 Webhook"], 422);
        }

        $result = (new WebhookDispatcher())->dispatch(
            (string) $config['endpoint'],
            (string) $config['secret'],
            $event,
            $request->input('payload', []),
        );

        return response()->json(['data' => $result], ($result['success'] ?? false) ? 200 : 502);
    }
}
