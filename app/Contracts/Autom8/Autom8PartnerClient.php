<?php

namespace App\Contracts\Autom8;

/**
 * Server-to-server Autom8 partner API (Ed25519 signed).
 */
interface Autom8PartnerClient
{
    /**
     * @param  string  $bodyJson  JSON payload with partner, external_org_id, campus_key, state, and optional display_name
     * @return array{connect_session_id: string, expires_at: string, connect_url: string}
     */
    public function createConnectSession(string $bodyJson, string $idempotencyKey, string $correlationId): array;

    /**
     * @param  string  $bodyJson  JSON payload with state
     * @return array{
     *     workspace_id: string,
     *     channel_id: string,
     *     webhook_channel_uuid: string,
     *     api_key: string,
     *     webhook_secret: string,
     *     webhook_secret_id: string
     * }
     */
    public function claimConnectSession(
        string $connectSessionId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array;

    /**
     * @return array<string, mixed>
     */
    public function getConnection(string $externalOrgId, string $correlationId): array;

    /**
     * @return array{connection: array<string, mixed>, credentials: array<string, mixed>|null}
     */
    public function linkExistingConnection(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array;

    /**
     * @return list<array{phone_e164: string, status: string, source: string|null, captured_at: string|null}>
     */
    public function listLinkedContacts(string $externalOrgId, string $correlationId): array;

    public function captureMarketingConsent(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): void;

    /**
     * @return array{connection: array<string, mixed>, export: array<string, mixed>}
     */
    public function disconnectConnection(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array;

    /**
     * @return array<string, mixed>
     */
    public function testSendConnection(
        string $externalOrgId,
        string $bodyJson,
        string $idempotencyKey,
        string $correlationId,
    ): array;

    /**
     * @return array<string, mixed>
     */
    public function listConnectionTemplates(string $externalOrgId, string $correlationId): array;

    /**
     * @return array<string, mixed>
     */
    public function createAnnouncementMarketingTemplate(
        string $externalOrgId,
        string $idempotencyKey,
        string $correlationId,
    ): array;
}
