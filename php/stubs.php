<?php
// MongoDB & Redis stub file to resolve errors

namespace MongoDB\Driver {
    class Manager {
        public function __construct(string $uri = 'mongodb://127.0.0.1:27017', array $uriOptions = [], array $driverOptions = []) {}
        public function executeQuery(string $namespace, Query $query, ?ReadPreference $readPreference = null): Cursor { return new Cursor(); }
        public function executeBulkWrite(string $namespace, BulkWrite $bulk, ?WriteConcern $writeConcern = null): WriteResult { return new WriteResult(); }
    }

    class Query {
        public function __construct(array|object $filter, array $options = []) {}
    }

    class BulkWrite {
        public function __construct(array $options = []) {}
        public function update(array|object $filter, array|object $update, array $updateOptions = []): void {}
        public function insert(array|object $document): void {}
    }

    class Cursor implements \Traversable {
        public function toArray(): array { return []; }
        public function getIterator(): \Traversable { yield from []; }
    }

    class WriteResult {
        public function getInsertedCount(): int { return 0; }
        public function getMatchedCount(): int { return 0; }
        public function getModifiedCount(): int { return 0; }
    }

    class ReadPreference {
        public function __construct(int $mode, array $tagSets = []) {}
    }

    class WriteConcern {
        public function __construct(int|string $w, int $wtimeout = 0, bool $journal = false) {}
    }
}

namespace MongoDB\BSON {
    class UTCDateTime {
        public function __construct(int|string|null $milliseconds = null) {}
        public function toDateTime(): \DateTime { return new \DateTime(); }
    }
}

namespace {
    class Redis {
        public function connect(string $host, int $port = 6379, float $timeout = 0, string $persistent_id = '', int $retry_interval = 0): bool { return true; }
        public function auth(string $password): bool { return true; }
        public function get(string $key): string|false { return "1"; }
        public function set(string $key, mixed $value, mixed $options = null): bool { return true; }
        public function setEx(string $key, int $ttl, mixed $value): bool { return true; } // Added to fix login.php
    }
}
