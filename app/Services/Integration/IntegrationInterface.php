<?php

namespace App\Services\Integration;

/**
 * 外部系统接入契约（SAP / 金蝶 / 用友 / 微软……）
 *
 * 每个厂商客户端实现本接口，由 config/integration.php 决定激活哪个，
 * 业务侧只依赖接口，不感知具体厂商协议差异。
 */
interface IntegrationInterface
{
    /** 厂商显示名 */
    public function name(): string;

    /** 是否已配置可用（密钥 / 端点齐全） */
    public function isConfigured(): bool;

    /**
     * 拉取主数据（商品档案）
     *
     * @return array<int, array<string, mixed>>
     */
    public function pullProducts(int $limit = 100): array;

    /**
     * 推送单据（订单 / 凭证……），由厂商侧决定语义
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function pushDocument(string $type, array $payload): array;
}
