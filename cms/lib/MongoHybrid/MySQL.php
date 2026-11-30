<?php

namespace MongoHybrid;

use Iterator;
use MongoLite\Aggregation\Cursor as AggregationCursor;
use MongoLite\Aggregation\ValueAccessor;
use MongoLite\Projection;
use MongoLite\UtilArrayQuery;
use PDO;

/**
 * Sterownik MySQL / MariaDB kompatybilny z warstwa MongoHybrid Cockpit CMS v2.
 */
class MySQL {

    protected ?PDO $pdo = null;
    protected string $dsn = '';
    protected string $username = '';
    protected string $password = '';
    protected array $driverOptions = [];
    protected string $db = 'app';
    protected string $schema = '';
    protected string $prefix = 'bowtie_';
    protected string $charset = 'utf8mb4';
    protected string $registryTable = '';
    protected bool $registryReady = false;

    /** @var array<string, bool> */
    protected array $knownTables = [];

    /** @var array<string, MySQLCollection> */
    protected array $collections = [];

    public function __construct(string $server, array $options = [], array $driverOptions = []) {

        if (isset($driverOptions['_pdo']) && $driverOptions['_pdo'] instanceof PDO) {
            $this->pdo = $driverOptions['_pdo'];
            unset($driverOptions['_pdo']);
        }

        $parsed = $this->parseConnectionConfig($server, $options);
        $this->db = $parsed['db'];
        $this->schema = $parsed['schema'];
        $this->username = $parsed['username'];
        $this->password = $parsed['password'];
        $this->prefix = $parsed['prefix'];
        $this->charset = $parsed['charset'];
        $this->dsn = $parsed['dsn'];
        $this->driverOptions = $driverOptions;
        $this->registryTable = $this->prefix . '__collections';
    }

    protected function parseConnectionConfig(string $server, array $options): array {

        $normalized = \preg_replace('/^mariadb:\/\//i', 'mysql://', $server) ?? $server;
        $uri = @\parse_url($normalized);

        $host = (string) ($options['host'] ?? ($uri['host'] ?? '127.0.0.1'));
        $port = (int) ($options['port'] ?? ($uri['port'] ?? 3306));
        $uriDb = isset($uri['path']) ? \trim((string) $uri['path'], '/') : '';
        $schema = (string) ($options['dbname'] ?? ($uriDb !== '' ? $uriDb : ($options['db'] ?? '')));

        if ($schema === '' && $this->pdo === null) {
            throw new \InvalidArgumentException('Brak nazwy bazy danych MySQL/MariaDB (dbname).');
        }

        $username = (string) ($options['username'] ?? $options['user'] ?? (isset($uri['user']) ? \rawurldecode($uri['user']) : ''));
        $password = (string) ($options['password'] ?? $options['pass'] ?? (isset($uri['pass']) ? \rawurldecode($uri['pass']) : ''));
        $dbNamespace = (string) ($options['db'] ?? ($schema !== '' ? $schema : 'app'));

        $rawPrefix = (string) ($options['prefix'] ?? 'bowtie_');
        $prefix = \preg_replace('/[^a-zA-Z0-9_]/', '', $rawPrefix) ?? '';
        $charset = (string) ($options['charset'] ?? 'utf8mb4');
        if (!\preg_match('/^[a-zA-Z0-9_]+$/', $charset)) {
            $charset = 'utf8mb4';
        }

        if (!empty($options['unix_socket'])) {
            $dsn = \sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $options['unix_socket'], $schema, $charset);
        } else {
            $dsn = \sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $schema, $charset);
        }

        return [
            'dsn' => $dsn,
            'db' => $dbNamespace,
            'schema' => $schema,
            'username' => $username,
            'password' => $password,
            'prefix' => $prefix,
            'charset' => $charset,
        ];
    }

    public function getPdo(): PDO {

        if ($this->pdo === null) {
            $pdoOpts = $this->driverOptions + [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            if (\defined('PDO::MYSQL_ATTR_FOUND_ROWS')) {
                $pdoOpts[PDO::MYSQL_ATTR_FOUND_ROWS] = true;
            }
            $this->pdo = new PDO($this->dsn, $this->username, $this->password, $pdoOpts);
        }

        return $this->pdo;
    }

    public function isSqlite(): bool {
        return $this->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    }

    public function isValidId(string $objectId): bool {
        return \preg_match('/^[0-9a-f]{24}$/i', $objectId) === 1;
    }

    public function createId(): string {
        return \sprintf('%08x%s%06x', \time(), \bin2hex(\random_bytes(5)), \random_int(0, 0xffffff));
    }

    protected function normalizeCollectionRef(string $name, ?string $db = null): array {
        if (\str_contains($name, '/')) {
            [$db, $name] = \explode('/', $name, 2);
        }
        if (!$db) {
            $db = $this->db;
        }
        $logical = "{$db}/{$name}";
        $rawTable = $this->prefix . \preg_replace('/[^a-zA-Z0-9_]/', '_', $db . '_' . \str_replace('/', '_', $name));
        if (\strlen($rawTable) > 64) {
            $rawTable = \substr($rawTable, 0, 55) . '_' . \substr(\md5($rawTable), 0, 8);
        }

        return [
            'logical' => $logical,
            'table' => $rawTable,
        ];
    }

    protected function ensureRegistry(): void {
        if ($this->registryReady) {
            return;
        }

        $pdo = $this->getPdo();
        if ($this->isSqlite()) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$this->registryTable}` (`table_name` TEXT PRIMARY KEY, `collection_name` TEXT NOT NULL)");
        } else {
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS `{$this->registryTable}` ("
                . "`table_name` VARCHAR(64) NOT NULL PRIMARY KEY,"
                . "`collection_name` VARCHAR(255) NOT NULL"
                . ") ENGINE=InnoDB DEFAULT CHARSET={$this->charset}"
            );
        }
        $this->registryReady = true;
    }

    public function ensureTable(string $tableName, string $logicalName): void {
        if (isset($this->knownTables[$tableName])) {
            return;
        }

        $this->ensureRegistry();
        $pdo = $this->getPdo();

        if ($this->isSqlite()) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `{$tableName}` (`id` INTEGER PRIMARY KEY AUTOINCREMENT, `doc_id` TEXT NOT NULL UNIQUE, `document` TEXT NOT NULL)");
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO `{$this->registryTable}` (`table_name`, `collection_name`) VALUES (?, ?)");
            $stmt->execute([$tableName, $logicalName]);
        } else {
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS `{$tableName}` ("
                . "`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,"
                . "`doc_id` VARCHAR(64) NOT NULL,"
                . "`document` LONGTEXT NOT NULL,"
                . "UNIQUE KEY `uniq_doc_id` (`doc_id`)"
                . ") ENGINE=InnoDB DEFAULT CHARSET={$this->charset}"
            );
            $stmt = $pdo->prepare("INSERT IGNORE INTO `{$this->registryTable}` (`table_name`, `collection_name`) VALUES (?, ?)");
            $stmt->execute([$tableName, $logicalName]);
        }

        $this->knownTables[$tableName] = true;
    }

    public function lstCollections(): array {
        $this->ensureRegistry();
        $stmt = $this->getPdo()->query("SELECT `collection_name` FROM `{$this->registryTable}` ORDER BY `collection_name` ASC");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
        return \is_array($rows) ? $rows : [];
    }

    public function getCollection(string $name, ?string $db = null): MySQLCollection {
        $ref = $this->normalizeCollectionRef($name, $db);
        $table = $ref['table'];

        if (!isset($this->collections[$table])) {
            $this->collections[$table] = new MySQLCollection($this, $table, $ref['logical']);
        }

        return $this->collections[$table];
    }

    public function dropCollection(string $name, ?string $db = null): bool {
        $ref = $this->normalizeCollectionRef($name, $db);
        $table = $ref['table'];

        $this->ensureRegistry();
        $this->getPdo()->exec("DROP TABLE IF EXISTS `{$table}`");
        $stmt = $this->getPdo()->prepare("DELETE FROM `{$this->registryTable}` WHERE `table_name` = ?");
        $stmt->execute([$table]);

        unset($this->knownTables[$table], $this->collections[$table]);
        return true;
    }

    public function renameCollection(string $name, string $newname, ?string $db = null): bool {
        $srcRef = $this->normalizeCollectionRef($name, $db);
        $dstRef = $this->normalizeCollectionRef($newname, $db);

        if ($srcRef['table'] === $dstRef['table']) {
            return true;
        }

        $this->ensureRegistry();
        $existing = $this->lstCollections();
        if (!\in_array($srcRef['logical'], $existing, true) || \in_array($dstRef['logical'], $existing, true)) {
            return false;
        }

        $this->getPdo()->exec("ALTER TABLE `{$srcRef['table']}` RENAME TO `{$dstRef['table']}`");
        $stmt = $this->getPdo()->prepare("UPDATE `{$this->registryTable}` SET `table_name` = ?, `collection_name` = ? WHERE `table_name` = ?");
        $stmt->execute([$dstRef['table'], $dstRef['logical'], $srcRef['table']]);

        unset($this->knownTables[$srcRef['table']], $this->collections[$srcRef['table']]);
        $this->knownTables[$dstRef['table']] = true;

        return true;
    }

    public function createIndex(string $collectionName, array $key, array $options = []) {
        return \uniqid('index.');
    }

    public function dropIndex(string $collectionName, string $indexName, array $options = []) {
        return [];
    }

    public function lstIndexes(string $collectionName, array $options = []): array {
        return [];
    }

    public function findOne(string $collection, ?array $filter = null, ?array $projection = null): ?array {
        $filter = $filter ?: [];
        $filter = $this->_fixForMongo($filter, true);
        return $this->getCollection($collection)->findOne($filter, $projection);
    }

    public function findOneById(string $collection, string $id): ?array {
        return $this->getCollection($collection)->findOne(['_id' => $id]);
    }

    public function find(string $collection, array $options = []): ResultSet {
        $filter = $options['filter'] ?? [];
        $fields = isset($options['fields']) && $options['fields'] ? $options['fields'] : null;
        $limit = $options['limit'] ?? null;
        $sort = $options['sort'] ?? null;
        $skip = $options['skip'] ?? null;

        $filter = $this->_fixForMongo($filter, true);
        $cursor = $this->getCollection($collection)->find($filter, $fields);

        if ($limit) $cursor->limit((int) $limit);
        if ($sort)  $cursor->sort($sort);
        if ($skip)  $cursor->skip((int) $skip);

        $docs = $cursor->toArray();
        return new ResultSet($this, $docs);
    }

    public function aggregate(string $collection, array $pipeline): ResultSet {
        $cursor = $this->getCollection($collection)->aggregate($pipeline);
        $docs = $cursor->toArray();
        return new ResultSet($this, $docs);
    }

    public function sum(string $collection, string $field, array $filter = []): int|float {
        $pipeline = [];
        if (!empty($filter)) {
            $pipeline[] = ['$match' => $filter];
        }
        $pipeline[] = [
            '$group' => [
                '_id' => null,
                'total' => ['$sum' => '$' . $field],
            ],
        ];
        return $this->aggregate($collection, $pipeline)[0]['total'] ?? 0;
    }

    public function avg(string $collection, string $field, array $filter = []): float {
        $pipeline = [];
        if (!empty($filter)) {
            $pipeline[] = ['$match' => $filter];
        }
        $pipeline[] = [
            '$group' => [
                '_id' => null,
                'avg' => ['$avg' => '$' . $field],
            ],
        ];
        return (float) ($this->aggregate($collection, $pipeline)[0]['avg'] ?? 0);
    }

    public function getFindTermFilter(string $term): \Closure {
        $terms = \str_getcsv(\trim($term), ' ', escape: '\\');

        if (\count($terms) > 1) {
            return static function ($doc) use ($terms): bool {
                $json = \json_encode($doc);
                foreach ($terms as $t) {
                    if ($t !== '' && \stripos($json, $t) !== false) {
                        return true;
                    }
                }
                return false;
            };
        }

        return static function ($doc) use ($term): bool {
            return \stripos(\json_encode($doc), $term) !== false;
        };
    }

    public function insert(string $collection, array &$doc) {
        $doc = $this->_fixForMongo($doc, true);
        return $this->getCollection($collection)->insert($doc);
    }

    public function save(string $collection, array &$data, bool $create = false) {
        $data = $this->_fixForMongo($data);
        return $this->getCollection($collection)->save($data, $create);
    }

    public function update(string $collection, mixed $criteria, array $data) {
        $criteria = $this->_fixForMongo($criteria);
        $data = $this->_fixForMongo($data);
        return $this->getCollection($collection)->update($criteria, ['$set' => $data]);
    }

    public function remove(string $collection, array $filter = []) {
        $filter = $this->_fixForMongo($filter);
        return $this->getCollection($collection)->remove($filter);
    }

    public function removeField(string $collection, string $field, array $filter = []): bool {
        $col = $this->getCollection($collection);
        $filter = $this->_fixForMongo($filter);
        foreach ($col->find($filter) as $doc) {
            if (isset($doc[$field])) {
                unset($doc[$field]);
                $col->update(['_id' => $doc['_id']], $doc, false);
            }
        }
        return true;
    }

    public function renameField(string $collection, string $field, string $newfield, array $filter = []): bool {
        $col = $this->getCollection($collection);
        $filter = $this->_fixForMongo($filter);
        foreach ($col->find($filter) as $doc) {
            if (isset($doc[$field])) {
                $doc[$newfield] = $doc[$field];
                unset($doc[$field]);
                $col->update(['_id' => $doc['_id']], $doc, false);
            }
        }
        return true;
    }

    public function count(string $collection, mixed $filter = null): int {
        $filter = $this->_fixForMongo($filter, true);
        return $this->getCollection($collection)->count($filter);
    }

    protected function _fixForMongo(mixed &$data, bool $infinite = false, int $_level = 0): mixed {
        if (!\is_array($data)) {
            return $data;
        }

        if ($_level === 0 && isset($data[0])) {
            foreach ($data as $i => $doc) {
                $data[$i] = $this->_fixForMongo($doc, $infinite);
            }
            return $data;
        }

        foreach ($data as $k => &$v) {
            if (\is_array($data[$k]) && $infinite) {
                $data[$k] = $this->_fixForMongo($data[$k], $infinite, $_level + 1);
            }

            if ($k === '_id' || \str_ends_with((string) $k, '._id')) {
                if (\is_string($v)) {
                    $v = $this->getObjectID($v);
                } elseif (\is_array($v)) {
                    if (isset($v['$in'])) {
                        foreach ($v['$in'] as &$id) {
                            $id = $this->getObjectID($id);
                        }
                    }
                    if (isset($v['$nin'])) {
                        foreach ($v['$nin'] as &$id) {
                            $id = $this->getObjectID($id);
                        }
                    }
                    if (isset($v['$ne']) && \is_string($v['$ne'])) {
                        $v['$ne'] = $this->getObjectID($v['$ne']);
                    }
                }
            }

            if (\is_string($v) && \str_starts_with($v, '$DATE(')) {
                $format = \trim(\substr($v, 6, -1));
                $v = \date($format ?: 'Y-m-d');
            }
        }

        return $data;
    }

    protected function getObjectID(mixed $v): mixed {
        if (\is_string($v) && isset($v[0]) && ($v[0] === '@' || $v[0] === '#')) {
            return \substr($v, 1);
        }
        return $v;
    }
}

class MySQLCollection {

    public MySQL $driver;
    public string $table;
    public string $logicalName;

    public function __construct(MySQL $driver, string $table, string $logicalName) {
        $this->driver = $driver;
        $this->table = $table;
        $this->logicalName = $logicalName;
    }

    protected function ensureReady(): void {
        $this->driver->ensureTable($this->table, $this->logicalName);
    }

    protected function encodeDocument(array $document): string {
        $json = \json_encode($document, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Failed to encode JSON document: ' . \json_last_error_msg());
        }
        return $json;
    }

    public function drop(): void {
        $this->driver->dropCollection($this->logicalName);
    }

    public function insert(array &$document): mixed {
        $this->ensureReady();
        $pdo = $this->driver->getPdo();

        if (isset($document[0])) {
            $pdo->beginTransaction();
            try {
                foreach ($document as &$doc) {
                    if (!\is_array($doc)) {
                        continue;
                    }
                    $this->insertOne($doc);
                }
                $pdo->commit();
                return \count($document);
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }

        return $this->insertOne($document);
    }

    protected function insertOne(array &$document): string {
        if (empty($document['_id'])) {
            $document['_id'] = $this->driver->createId();
        }
        $docId = (string) $document['_id'];
        $json = $this->encodeDocument($document);

        $stmt = $this->driver->getPdo()->prepare("INSERT INTO `{$this->table}` (`doc_id`, `document`) VALUES (?, ?)");
        $stmt->execute([$docId, $json]);

        return $docId;
    }

    public function save(array &$document, bool $create = false): mixed {
        if (isset($document['_id'])) {
            $updated = $this->update(['_id' => $document['_id']], ['$set' => $document]);
            if (!$updated && $create) {
                return $this->insert($document);
            }
            return $updated;
        }
        return $this->insert($document);
    }

    public function find(mixed $criteria = null, ?array $projection = null): MySQLCursor {
        return new MySQLCursor($this, $criteria, $projection);
    }

    public function findOne(mixed $criteria = null, ?array $projection = null): ?array {
        $items = $this->find($criteria, $projection)->limit(1)->toArray();
        return $items[0] ?? null;
    }

    public function count(mixed $criteria = null): int {
        $this->ensureReady();

        if (empty($criteria)) {
            $stmt = $this->driver->getPdo()->query("SELECT COUNT(*) FROM `{$this->table}`");
            return (int) $stmt->fetchColumn();
        }

        if (\is_array($criteria) && \count($criteria) === 1 && isset($criteria['_id']) && \is_scalar($criteria['_id'])) {
            $stmt = $this->driver->getPdo()->prepare("SELECT COUNT(*) FROM `{$this->table}` WHERE `doc_id` = ?");
            $stmt->execute([(string) $criteria['_id']]);
            return (int) $stmt->fetchColumn();
        }

        return \count($this->fetchMatchingRows($criteria));
    }

    public function fetchMatchingRows(mixed $criteria = null): array {
        $this->ensureReady();
        $pdo = $this->driver->getPdo();

        if (\is_array($criteria) && \count($criteria) === 1 && isset($criteria['_id']) && \is_scalar($criteria['_id'])) {
            $stmt = $pdo->prepare("SELECT `id`, `doc_id`, `document` FROM `{$this->table}` WHERE `doc_id` = ? LIMIT 1");
            $stmt->execute([(string) $criteria['_id']]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->query("SELECT `id`, `doc_id`, `document` FROM `{$this->table}` ORDER BY `id` ASC");
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        }

        $filterFn = null;
        if (!empty($criteria)) {
            $filterFn = \is_callable($criteria) ? $criteria : UtilArrayQuery::getFilterFunction($criteria);
        }

        $matched = [];
        foreach ($rows as $row) {
            $doc = \json_decode((string) $row['document'], true);
            if (!\is_array($doc)) {
                continue;
            }
            if ($filterFn === null || $filterFn($doc)) {
                $matched[] = [
                    'id' => (int) $row['id'],
                    'doc' => $doc,
                ];
            }
        }

        return $matched;
    }

    public function update(mixed $criteria, array $data, bool $merge = true): int {
        $matched = $this->fetchMatchingRows($criteria);
        if (!$matched) {
            return 0;
        }

        $pdo = $this->driver->getPdo();
        $stmt = $pdo->prepare("UPDATE `{$this->table}` SET `document` = ? WHERE `id` = ?");

        $pdo->beginTransaction();
        try {
            foreach ($matched as $item) {
                $original = $item['doc'];
                $updatedDoc = $this->applyUpdateOperators($original, $data, $merge);
                $updatedDoc['_id'] = $original['_id'];
                $stmt->execute([$this->encodeDocument($updatedDoc), $item['id']]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return \count($matched);
    }

    public function remove(mixed $criteria = null): int {
        $this->ensureReady();
        $pdo = $this->driver->getPdo();

        if (empty($criteria)) {
            $count = (int) $pdo->query("SELECT COUNT(*) FROM `{$this->table}`")->fetchColumn();
            $pdo->exec("DELETE FROM `{$this->table}`");
            return $count;
        }

        if (\is_array($criteria) && \count($criteria) === 1 && isset($criteria['_id']) && \is_scalar($criteria['_id'])) {
            $stmt = $pdo->prepare("DELETE FROM `{$this->table}` WHERE `doc_id` = ?");
            $stmt->execute([(string) $criteria['_id']]);
            return $stmt->rowCount();
        }

        $matched = $this->fetchMatchingRows($criteria);
        if (!$matched) {
            return 0;
        }

        $stmt = $pdo->prepare("DELETE FROM `{$this->table}` WHERE `id` = ?");
        $pdo->beginTransaction();
        try {
            foreach ($matched as $item) {
                $stmt->execute([$item['id']]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return \count($matched);
    }

    public function aggregate(array $pipeline): AggregationCursor {
        return new AggregationCursor($this, $pipeline);
    }

    protected function applyUpdateOperators(array $document, array $updates, bool $merge = true): array {
        $hasOperators = false;
        foreach ($updates as $key => $_) {
            if (\str_starts_with((string) $key, '$')) {
                $hasOperators = true;
                break;
            }
        }

        if (!$hasOperators && !$merge) {
            return $updates;
        }

        if (!$hasOperators && $merge) {
            foreach ($updates as $field => $value) {
                ValueAccessor::set($document, (string) $field, $value);
            }
            return $document;
        }

        foreach ($updates as $operator => $fields) {
            switch ($operator) {
                case '$set':
                    if (\is_array($fields)) {
                        foreach ($fields as $field => $value) {
                            ValueAccessor::set($document, (string) $field, $value);
                        }
                    }
                    break;
                case '$unset':
                    if (\is_array($fields)) {
                        foreach ($fields as $field => $value) {
                            if ($value) {
                                ValueAccessor::unset($document, (string) $field);
                            }
                        }
                    }
                    break;
                case '$inc':
                    if (\is_array($fields)) {
                        foreach ($fields as $field => $increment) {
                            if (\is_numeric($increment)) {
                                $current = ValueAccessor::get($document, (string) $field, 0);
                                if (\is_numeric($current)) {
                                    ValueAccessor::set($document, (string) $field, $current + $increment);
                                }
                            }
                        }
                    }
                    break;
                case '$push':
                    if (\is_array($fields)) {
                        foreach ($fields as $field => $value) {
                            $current = ValueAccessor::get($document, (string) $field);
                            if ($current === null) {
                                $current = [];
                            }
                            if (\is_array($current)) {
                                if (\is_array($value) && isset($value['$each']) && \is_array($value['$each'])) {
                                    foreach ($value['$each'] as $item) {
                                        $current[] = $item;
                                    }
                                } else {
                                    $current[] = $value;
                                }
                                ValueAccessor::set($document, (string) $field, $current);
                            }
                        }
                    }
                    break;
                case '$addToSet':
                    if (\is_array($fields)) {
                        foreach ($fields as $field => $value) {
                            $current = ValueAccessor::get($document, (string) $field);
                            if ($current === null) {
                                $current = [];
                            }
                            if (\is_array($current)) {
                                $items = (\is_array($value) && isset($value['$each']) && \is_array($value['$each']))
                                    ? $value['$each']
                                    : [$value];
                                foreach ($items as $item) {
                                    if (!\in_array($item, $current, false)) {
                                        $current[] = $item;
                                    }
                                }
                                ValueAccessor::set($document, (string) $field, $current);
                            }
                        }
                    }
                    break;
                default:
                    if (!\str_starts_with((string) $operator, '$') && $merge) {
                        $document[$operator] = $fields;
                    }
                    break;
            }
        }

        return $document;
    }
}

class MySQLCursor implements Iterator {

    protected MySQLCollection $collection;
    protected mixed $criteria;
    protected ?array $projection;
    protected ?int $limit = null;
    protected ?int $skip = null;
    protected ?array $sort = null;
    protected array $data = [];
    protected int|false $position = false;

    public function __construct(MySQLCollection $collection, mixed $criteria = null, ?array $projection = null) {
        $this->collection = $collection;
        $this->criteria = $criteria;
        $this->projection = $projection;
    }

    public function limit(?int $limit): self {
        $this->limit = $limit;
        return $this;
    }

    public function skip(?int $skip): self {
        $this->skip = $skip;
        return $this;
    }

    public function sort(?array $sort): self {
        $this->sort = $sort;
        return $this;
    }

    public function count(): int {
        return \count($this->toArray());
    }

    public function toArray(): array {
        $rows = $this->collection->fetchMatchingRows($this->criteria);
        $docs = \array_map(static fn(array $r) => $r['doc'], $rows);

        if ($this->sort && \is_array($this->sort) && \count($docs) > 1) {
            $sortSpec = $this->sort;
            \usort($docs, static function (array $a, array $b) use ($sortSpec): int {
                foreach ($sortSpec as $field => $dir) {
                    $va = ValueAccessor::get($a, (string) $field);
                    $vb = ValueAccessor::get($b, (string) $field);
                    $cmp = $va <=> $vb;
                    if ($cmp !== 0) {
                        return ((int) $dir < 0) ? -$cmp : $cmp;
                    }
                }
                return 0;
            });
        }

        if ($this->skip && $this->skip > 0) {
            $docs = \array_slice($docs, $this->skip);
        }

        if ($this->limit !== null && $this->limit >= 0) {
            $docs = \array_slice($docs, 0, $this->limit);
        }

        if (\is_array($this->projection)) {
            $docs = Projection::onDocuments($docs, $this->projection);
        }

        return \array_values($docs);
    }

    public function rewind(): void {
        if ($this->position === false) {
            $this->data = $this->toArray();
        }
        $this->position = 0;
    }

    public function current(): mixed {
        return $this->data[$this->position] ?? null;
    }

    public function key(): mixed {
        return $this->position;
    }

    public function next(): void {
        if ($this->position !== false) {
            ++$this->position;
        }
    }

    public function valid(): bool {
        if ($this->position === false) {
            $this->rewind();
        }
        return isset($this->data[$this->position]);
    }
}
