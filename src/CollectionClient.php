<?php
declare(strict_types=1);

namespace DynamicApi;

/**
 * Fluent collection helper for Dynamic CRUD operations on a specific schema.
 */
class CollectionClient
{
    public function __construct(
        private readonly DynamicApiClient $client,
        private readonly string $schema
    ) {
    }

    public function getSchema(): string
    {
        return $this->schema;
    }

    /**
     * @param array<string, mixed> $options q, from, to, range, fields, filter, limit, skip, order, project_id
     * @return array<string, mixed>
     */
    public function list(array $options = []): array
    {
        return $this->client->listData($this->schema, $options);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id, ?string $projectId = null): array
    {
        return $this->client->getData($this->schema, $id, $projectId);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function create(array $data, ?string $projectId = null): array
    {
        return $this->client->createData($this->schema, $data, $projectId);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function replace(string $id, array $data, ?string $projectId = null): array
    {
        return $this->client->replaceData($this->schema, $id, $data, $projectId);
    }

    /**
     * @param array<string, mixed> $patch
     * @return array<string, mixed>
     */
    public function update(string $id, array $patch, ?string $projectId = null): array
    {
        return $this->client->updateData($this->schema, $id, $patch, $projectId);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $id, ?string $projectId = null): array
    {
        return $this->client->deleteData($this->schema, $id, $projectId);
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<string, mixed>
     */
    public function bulkImport(array $items, ?string $projectId = null): array
    {
        return $this->client->bulkImport($this->schema, $items, $projectId);
    }

    /**
     * @param array<int, string> $ids
     * @return array<string, mixed>
     */
    public function bulkDelete(array $ids, ?string $projectId = null): array
    {
        return $this->client->bulkDelete($this->schema, $ids, $projectId);
    }
}
