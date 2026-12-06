<?php

namespace INTERMediator\DB;

/* Easy DB Programming Support */

use Exception;

/**
 * Trait Proxy_ExtSupport provides utility methods and properties for easy DB programming support in INTER-Mediator.
 * Includes proxy/data source management and CRUD operation helpers.
 */
trait Proxy_ExtSupport
{
    /** Proxy instance for extended operations.
     * @var Proxy|null
     */
    private ?Proxy $extProxy = null;
    /** Data source for extended operations.
     * @var array<array<string, number|string|bool|null>>|null
     */
    private array|null $extDataSource = null;
    /** Options for extended operations.
     * @var array<array<string, number|string|bool|null>>|null
     */
    private array|null $extOptions = null;
    /** DB spec for extended operations.
     * @var array<string, number|string|bool|null>|null
     */
    private array|null $extDBSpec = null;
    /** Debug level for extended operations.
     * @var int|false
     */
    private int|false $extDebug = 0;
    /** Fixed key for operations.
     * @var string|null
     */
    private string|null $fixedKey = null;
    /** Test mode flag.
     * @var bool
     */
    private bool $testMode = false;

    /** Get the Proxy instance for extended operations.
     * @return Proxy|null
     * @throws Exception
     */
    public function getExtProxy(): ?Proxy
    {
        if (!$this->extProxy) {
            $this->dbInit();
            $this->initializeSpec("", null);
        }
        return $this->extProxy;
    }

    /** Set the fixed key for operations.
     * @param string|null $key
     * @return void
     */
    public function setFixedKey(string|null $key = null): void
    {
        $this->fixedKey = $key;
    }

    /** Enable test mode.
     * @return void
     */
    public function setTestMode(): void
    {
        $this->testMode = true;
    }

    /** Initialize the proxy and operation settings.
     * @param array<array<string, number|string|bool|null>>|null $dataSource
     * @param array<array<string, number|string|bool|null>>|null $options
     * @param array<string, number|string|bool|null>|null $dbSpec
     * @param int|false $debug
     * @return void
     */
    public function dbInit(array|null $dataSource = null, array|null $options = null, array|null $dbSpec = null, int|false $debug = false): void
    {
        if (!$this->extProxy) {
            $this->extProxy = new Proxy($this->testMode);
            $this->extProxy->ignorePost();
        }
        $this->extDataSource = $dataSource;
        $this->extOptions = $options;
        $this->extDBSpec = $dbSpec;
        $this->extDebug = $debug;
    }

    /** Read records from the database.
     * @param string $target
     * @param array<array{field: string, operator?:string, value?: float|int|string|bool|null}>|array<string,float|int|string|bool|null>|null $query
     * @param array<array{field: string, direction?: string}>|array<string, string>|null $sort
     * @param array<array<string, number|string|bool|null|array<array<string, number|string|bool|null>>>>|array<string, number|string|bool|null>|null $spec
     * @return array<array<string, number|string|bool|null>>|null
     * @throws Exception
     */
    public function dbRead(string $target, array|null $query = null, array|null $sort = null, array|null $spec = null): array|null
    {
        if (!$this->extProxy) {
            $this->dbInit();
        }
        $this->initializeSpec($target, $spec);
        $this->setupQuery($query);
        $this->setupSort($sort);
        $this->extProxy->processingRequest('read', true);
        return $this->extProxy->getDatabaseResult();
    }

    /** Update records in the database.
     * @param string $target
     * @param array<array{field: string, operator?:string, value?: float|int|string|bool|null}>|array<string, number|string|bool|null>|null $query
     * @param array<array{field: string, value: float|int|string|bool|null}>|array<string, number|string|bool|null>|null $data
     * @param array<array<string, number|string|bool|null|array<array<string, number|string|bool|null>>>>|array<string, number|string|bool|null>|null $spec
     * @return array<array<string, number|string|bool|null>>|null
     * @throws Exception
     */
    public function dbUpdate(string $target, array|null $query = null, array|null $data = null, array|null $spec = null): array|null
    {
        if (!$this->extProxy) {
            $this->dbInit();
        }
        $this->initializeSpec($target, $spec);
        $this->setupQuery($query);
        $this->setupData($data);
        $this->extProxy->processingRequest('update', true);
        return $this->extProxy->getDatabaseResult();
    }

    /** Create new records in the database.
     * @param string $target
     * @param array<array{field: string, value: float|int|string|bool|null}>|array<string, number|string|bool|null>|null $data
     * @param array<array<string, number|string|bool|null|array<array<string, number|string|bool|null>>>>|array<string, number|string|bool|null>|null $spec
     * @return array<array<string, number|string|bool|null>>|null
     * @throws Exception
     */
    public function dbCreate(string $target, array|null $data = null, array|null $spec = null): array|null
    {
        if (!$this->extProxy) {
            $this->dbInit();
        }
        $this->initializeSpec($target, $spec);
        $this->setupData($data);
        $this->extProxy->processingRequest('create', true);
        return $this->extProxy->getDatabaseResult();
    }

    /** Delete records from the database.
     * @param string $target
     * @param array<array{field: string, operator?:string, value?: float|int|string|bool|null}>|array<string, number|string|bool|null>|null $query
     * @param array<array<string, number|string|bool|null|array<array<string, number|string|bool|null>>>>|array<string, number|string|bool|null>|null $spec
     * @return array<array<string, number|string|bool|null>>|null
     * @throws Exception
     */
    public function dbDelete(string $target, array|null $query = null, array|null $spec = null): array|null
    {
        if (!$this->extProxy) {
            $this->dbInit();
        }
        $this->initializeSpec($target, $spec);
        $this->setupQuery($query);
        $this->extProxy->processingRequest('delete', true);
        return $this->extProxy->getDatabaseResult();
    }

    /** Copy records from the database.
     * @param string $target
     * @param array<array<string, number|string|bool|null>>|array<string, number|string|bool|null>|null $query
     * @param array<array<string, string>>|array<string, string>|null $sort
     * @param array<array<string, number|string|bool|null|array<array<string, number|string|bool|null>>>>|array<string, number|string|bool|null>|null $spec
     * @return array<array<string, number|string|bool|null>>|null
     */
    public function dbCopy(string $target, array|null $query = null, array|null $sort = null, array|null $spec = null): array|null
    {
        // To be implemented.
        return null;
    }

    /** Check if the target exists in the data source.
     * @param string $target
     * @param array<array<string, array<array<string, bool|float|int|string|null>>|number|string|bool|null>>|array<string, number|string|bool|null>|null $spec
     * @return bool
     */
    private function hasTarget(string $target, array|null $spec = null): bool
    {
        $result = false;
        $targetSpec = $spec ?? $this->extDataSource;
        if ($targetSpec) {
            foreach ($targetSpec as $item) {
                if (isset($item['name']) && ($item['name'] == $target)) {
                    $result = true;
                    break;
                }
            }
        }
        return $result;
    }

    /** Initialize the proxy with the target and spec.
     * @param string $target
     * @param array<array<string, number|string|bool|null|array<array<string, number|string|bool|null>>>>|array<string, number|string|bool|null>|null $spec
     * @return void
     * @throws Exception
     */
    private function initializeSpec(string $target, array|null $spec): void
    {
        if ($spec && $this->hasTarget($target, $spec)) {
            $this->extProxy->initialize($spec, $this->extOptions, $this->extDBSpec, $this->extDebug, $target);
        } elseif ($this->extDataSource && $this->hasTarget($target)) {
            $this->extProxy->initialize(
                $this->extDataSource, $this->extOptions, $this->extDBSpec, $this->extDebug, $target);
        } else {
            $this->extProxy->initialize(
                [['name' => $target, 'key' => $this->fixedKey ?? "{$target}_id"]],
                $this->extOptions, $this->extDBSpec, $this->extDebug, $target);
        }
    }

    /** Set up the query for the operation.
     * @param array<array{field: string, operator?:string, value?: float|int|string|bool|null}>|array<string, number|string|bool|null>|null $query
     * @return void
     * @throws Exception
     */
    private function setupQuery(array|null $query): void
    {
        if (!$query) {
            return;
        }
        if (isset($query[0]) && is_array($query[0])) {
//            Logger::getInstance()->setDebugMessage("###1#");
            foreach ($query as $item) {
                if (!isset($item['field'])) {
                    throw new Exception("Invalid query parameter: " . json_encode($item));
                }
                if (!isset($item['operator'])) {
                    $item['operator'] = '=';
                }
                if (!isset($item['value'])) {
                    $item['value'] = null;
                }
                $this->extProxy->dbSettings->addExtraCriteria(
                    strval($item['field']), strval($item['operator']), $item['value'] ?? null);
            }
        } else {
            foreach ($query as $field => $value) {
                if (is_array($value)) {
                    throw new Exception("Invalid query parameter: " . json_encode($value));
                }
                $this->extProxy->dbSettings->addExtraCriteria($field, '=', $value);
            }
        }
    }

    /** Set up the sort for the operation.
     * @param array<array{field: string, direction?:string}>|array<string, string>|null $sort
     * @return void
     * @throws Exception
     */
    private function setupSort(array|null $sort): void
    {
        if (!$sort) {
            return;
        }
        if (isset($sort[0]) && is_array($sort[0])) {
            foreach ($sort as $item) {
                if (!isset($item['field'])) {
                    throw new Exception("Invalid sort parameter: " . json_encode($item));
                }
                if (!isset($item['direction'])) {
                    $item['direction'] = 'ASC';
                }
                $this->extProxy->dbSettings->addExtraSortKey($item['field'], $item['direction']);
            }
        } else {
            foreach ($sort as $field => $value) {
                if (is_array($value)) {
                    throw new Exception("Invalid sort parameter: " . json_encode($value));
                }
                $this->extProxy->dbSettings->addExtraSortKey($field, $value);
            }
        }
    }

    /** Set up the data for the operation.
     * @param array<array{field: string, value:float|int|string|bool|null}>|array<string, float|int|string|bool|null>|null $data
     * @return void
     * @throws Exception
     */
    private function setupData(array|null $data): void
    {
        if (!$data) {
            return;
        }
        if (isset($data[0]) && is_array($data[0])) {
            foreach ($data as $item) {
                if (!isset($item['field'])) {
                    throw new Exception("Invalid data parameter: " . json_encode($item));
                }
                if (!isset($item['value'])) {
                    $item['value'] = null;
                }
                $this->extProxy->dbSettings->addValueWithField($item['field'], $item['value']);
            }
        } else {
            foreach ($data as $field => $value) {
                if (is_array($value)) {
                    throw new Exception("Invalid data parameter: " . json_encode($value));
                }
                $this->extProxy->dbSettings->addValueWithField($field, $value);
            }
        }
    }
}