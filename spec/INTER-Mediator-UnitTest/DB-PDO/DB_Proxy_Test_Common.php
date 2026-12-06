<?php

use INTERMediator\DB\Proxy;
use PHPUnit\Framework\TestCase;
use INTERMediator\DB\UseSharedObjects;
use INTERMediator\DB\Extending\AfterRead;
use INTERMediator\DB\Extending\AfterUpdate;
use INTERMediator\DB\Extending\AfterCreate;
use INTERMediator\DB\Proxy_ExtSupport;

abstract class DB_Proxy_Test_Common extends TestCase
{
    use Proxy_ExtSupport;

    /**
     * The schema name.
     *
     * @var string
     */
    public string $schemaName;
    /**
     * The db proxy.
     *
     * @var Proxy
     */
    public Proxy $db_proxy;
    /**
     * The data source.
     *
     * @var array<int, array<string, array<int|string, array<string, list<string>|string>>|int|string|true>>|null $dataSource
     */
    public array|null $dataSource;
    /**
     * The options.
     *
     * @var array<string, array<string, list<string>|string|false>>|null $options
     */
    public array|null $options;
    /**
     * The db spec.
     *
     * @var array<string, string>|null $dbSpec
     */
    public array|null $dbSpec;

    /**
     * Set up the DB proxy for access.
     *
     * @param string $contextName The context name.
     * @param int $maxRecord The max record.
     * @param int $hasExtend The has extend.
     * @return void
     */
    abstract function dbProxySetupForAccess(string $contextName, int $maxRecord, int $hasExtend = 0): void;

    /**
     * Set up the DB proxy for auth Access.
     *
     * @param string $contextName The context name.
     * @param int $maxRecord The max record.
     * @param string|null $subContextName The sub context name.
     * @return void
     */
    abstract function dbProxySetupForAuthAccess(string $contextName, int $maxRecord, string|null $subContextName = null): void;

    /**
     * Set up the test environment.
     *
     * @return void
     */
    function setUp(): void
    {
        $_SERVER['SCRIPT_NAME'] = __FILE__;
        mb_internal_encoding('UTF-8');
//        date_default_timezone_set('Asia/Tokyo');
        date_default_timezone_set('UTC');
    }

    /**
     * Tear down the test environment.
     * Proxy and DBClass hold a circular reference to each other, so PHP's refcounting GC can't
     * free the PDO connection immediately. Explicitly drop the reference and force a GC cycle
     * collection here to close the DB connection promptly and avoid exhausting the server's
     * max_connections during a long test run.
     *
     * @return void
     */
    function tearDown(): void
    {
        $this->db_proxy = new Proxy(true);
        gc_collect_cycles();
    }

//    #[RunInSeparateProcess]
//    #[PreserveGlobalState(false)]
//    function test___construct()
//    {
//        $this->dbProxySetupForAuthAccess("person", 1);
//        if (function_exists('xdebug_get_headers') && false) {
//            ob_start();
//            $this->db_proxy->__construct();
//            $headers = xdebug_get_headers();
//            header_remove();
//            ob_end_flush();
//            ob_clean();
//
//            $this->assertContains('X-XSS-Protection: 1; mode=block', $headers);
//            $this->assertContains('X-Content-Type-Options: nosniff', $headers);
//            $this->assertContains('X-Frame-Options: SAMEORIGIN', $headers);
//        } else {
//            $this->assertTrue(true, "Preventing Risky warning.");
//        }
//    }


    /**
     * Test advisor Class On Read.
     *
     * @return void
     */
    function testAdvisorClassOnRead(): void
    {
        $this->dbProxySetupForAccess("person", 1);
//        $msg = $this->db_proxy->logger->clearLogs();
        $result = $this->db_proxy->readFromDB();
//        var_dump($result);
//        $msg = $this->db_proxy->logger->getErrorMessages();
//        var_dump($msg);
//        $msg = $this->db_proxy->logger->getDebugMessages();
//        var_dump($msg);
        $recordCount = $this->db_proxy->countQueryResult();
        $this->assertTrue(is_array($result) && count($result) == 1, "After the query, just one should be retrieved.");
        $this->assertTrue($recordCount == 1, "After the query, just one should be retrieved.");
        $this->assertTrue($result[0]["id"] == 3, "Field value is not same as the definition.");
        $this->assertFalse(isset($result[0]["adding"]), "Field adding doesn't exist.");

        $this->dbProxySetupForAccess("person", 3, 1);
        $result = $this->db_proxy->readFromDB();
        $recordCount = $this->db_proxy->countQueryResult();
        $this->assertTrue(is_array($result) && count($result) == 1, "After the query, just one should be retrieved.");
        $this->assertTrue($recordCount == 1, "After the query, just one should be retrieved.");
        $this->assertTrue($result[0]["id"] == 3, "Field value is not same as the definition.");
        $this->assertTrue(isset($result[0]["adding"]), "Field adding exists.");
        $this->assertTrue($result[0]["adding"] == 999, "Field adding has the value 999.");
    }

    /**
     * Test advisor Class On Update.
     *
     * @return void
     * @throws \Random\RandomException
     */
    function testAdvisorClassOnUpdate(): void
    {
        $this->advisorClassOnUpdate(1);
    }

    /**
     * Test advisor Class On Update New.
     *
     * @return void
     * @throws \Random\RandomException
     */
    function testAdvisorClassOnUpdateNew(): void
    {
        $this->advisorClassOnUpdate(2);
    }

    /**
     * Advisor Class On Update.
     *
     * @param mixed $classNum The class num.
     * @return void
     * @throws \Random\RandomException
     */
    private function advisorClassOnUpdate($classNum): void
    {
        $isPgsql = (str_starts_with($this->dbSpec['dsn'], 'pgsql'));
        $dataSrcPgsql = [['name' => "testtable",
            'view' => "{$this->schemaName}testtable",
            'table' => "{$this->schemaName}testtable",
            'key' => 'id'/*, 'sequence' => "{$this->schemaName}serial"*/]];

        $this->dbProxySetupForAccess("person", 1, 1);
//        $this->db_proxy->logger->clearLogs();

        $this->setTestMode();
        $this->setFixedKey('id');
        $this->dbInit(null, null, $this->dbSpec);
        $testResult = $this->dbRead("testtable", null, null, $isPgsql ? $dataSrcPgsql : null);

        $countTTBefore = count($testResult);
        $this->assertTrue($countTTBefore >= 0, "Exist test table.");

        $nameValue = random_int(10000000, 99999999);
        $addressValue = random_int(10000000, 99999999);
        $pkValue = 2;
        $this->dbProxySetupForAccess("person", 1, $classNum);
        $this->db_proxy->dbSettings->addExtraCriteria("id", "=", $pkValue);
        $this->db_proxy->dbSettings->addTargetField("name");
        $this->db_proxy->dbSettings->addValue($nameValue);
        $this->db_proxy->dbSettings->addTargetField("address");
        $this->db_proxy->dbSettings->addValue($addressValue);
        $this->db_proxy->requireUpdatedRecord(true);

//        $msg = $this->db_proxy->logger->clearLogs();

        $result = $this->db_proxy->updateDB(false);
        $updatedResult = $this->db_proxy->getUpdatedRecord();
//        var_dump($updatedResult);
        $this->assertTrue($updatedResult != null, "Update record should be exists.");
        $this->assertTrue(count($updatedResult) == 1, "It should be just one record.");
        $this->assertTrue($updatedResult[0]["name"] == $nameValue, "Field value is not same as the definition.");
        $this->assertTrue($updatedResult[0]["address"] == $addressValue, "Field value is not same as the definition.");
        $this->assertTrue($updatedResult[0]["mail"] > 0, "Mail field has a value.");

        $testResult = $this->dbRead("testtable", null, null, $isPgsql ? $dataSrcPgsql : null);
        $countTTAfter = count($testResult);
        $this->assertTrue(($countTTAfter - $countTTBefore) == 1, "The testtable has one more record.");

        if ($isPgsql) {
            $testResult = $this->dbRead("{$this->schemaName}testtable", ['id' => $updatedResult[0]["mail"]], null, $dataSrcPgsql);
        } else {
            $testResult = $this->dbRead("testtable", ['id' => $updatedResult[0]["mail"]]);
        }

        //var_dump($updatedResult);
//        $msg = $this->db_proxy->logger->getErrorMessages();
//        var_dump($msg);
//        $msg = $this->db_proxy->logger->getDebugMessages();
//        var_dump($msg);

        $this->assertTrue(count($testResult) == 1, "The testtable has one more record.");
        $this->assertTrue($testResult[0]['vc1'] == $nameValue, "The testtable has one more record.");
        $this->assertTrue($testResult[0]['vc2'] == $addressValue, "The testtable has one more record.");
    }

    /**
     * Test advisor Class On Create.
     *
     * @return void
     * @throws \Random\RandomException
     */
    function testAdvisorClassOnCreate(): void
    {
        $this->advisorClassOnCreate(1);
    }

    /**
     * Test advisor Class On Create New.
     *
     * @return void
     * @throws \Random\RandomException
     */
    function testAdvisorClassOnCreateNew(): void
    {
        $this->advisorClassOnCreate(2);
    }

    /**
     * Advisor Class On Create.
     *
     * @param mixed $classNum The class num.
     * @return void
     * @throws \Random\RandomException
     */
    private function advisorClassOnCreate($classNum): void
    {
        $isPgsql = (str_starts_with($this->dbSpec['dsn'], 'pgsql'));
        $dataSrcPgsql = [['name' => "testtable",
            'view' => "{$this->schemaName}testtable",
            'table' => "{$this->schemaName}testtable",
            'extending-class' => $classNum == 1 ? "AdvisorSample" : "AdvisorSampleNew",
            'key' => 'id', /*'sequence' => "{$this->schemaName}serial"*/]];
        $dataSrcOthers = [['name' => "testtable",
            'view' => "testtable",
            'table' => "testtable",
            'extending-class' => $classNum == 1 ? "AdvisorSample" : "AdvisorSampleNew",
            'key' => 'id', /*'sequence' => 'im_sample.serial'*/]];

        $this->dbProxySetupForAccess("person", 1, $classNum);

//        $this->db_proxy->logger->clearLogs();

        $this->setTestMode();
        $this->setFixedKey('id');
        $this->dbInit(null, null, $this->dbSpec);
        $testResult = $this->dbRead("testtable", null, null,
            $isPgsql ? $dataSrcPgsql : $dataSrcOthers);

        $countTTBefore = $testResult ? count($testResult) : null;
        $this->assertNotNull($countTTBefore, "Exist test table.");

        $nameValue = random_int(10000000, 99999999);
        $addressValue = random_int(10000000, 99999999);
        $testResult = $this->dbCreate("testtable", ['vc1' => $nameValue, 'vc2' => $addressValue],
            $isPgsql ? $dataSrcPgsql : $dataSrcOthers);
        //var_dump($testResult);

//        $msg = $this->db_proxy->logger->getErrorMessages();
        //var_dump($msg);
//        $msg = $this->db_proxy->logger->getDebugMessages();
        //var_dump($msg);

        $this->assertNotNull($testResult, "Update record should be exists.");
        $this->assertTrue(count($testResult) == 1, "It should be just one record.");
        $this->assertTrue($testResult[0]["vc1"] == $nameValue, "Field value is not same as the definition.");
        $this->assertTrue($testResult[0]["vc2"] == $addressValue, "Field value is not same as the definition.");
        $this->assertTrue($testResult[0]["num1"] == $nameValue + 1, "Field value is not same as the definition.");
        $this->assertTrue($testResult[0]["num2"] == $addressValue + 1, "Field value is not same as the definition.");

        $testResult = $this->dbRead("testtable", null, null, $isPgsql ? $dataSrcPgsql : null);
        $countTTAfter = count($testResult);
        $this->assertTrue(($countTTAfter - $countTTBefore) == 1, "The testtable has one more record.");
    }
}

class AdvisorSample extends UseSharedObjects implements AfterRead, AfterUpdate, AfterCreate
{
    use Proxy_ExtSupport;

    /**
     * Do After Read From DB.
     *
     * @param array<array<string, number|string|bool|null>>|null $result The result.
     * @return array<array<string, number|string|bool|null>>|null The result.
     */
    public function doAfterReadFromDB(array|null $result): array|null
    {
        $modResult = [];
        foreach ($result as $record) {
            $record['adding'] = 999;
            $modResult[] = $record;
        }
        return $modResult;
    }

    /**
     * Do After Update To DB.
     *
     * @param array<array<string, number|string|bool|null>>|null $result The output.
     * @return array<array<string, number|string|bool|null>>|null The result.
     * @throws Exception
     */
    public function doAfterUpdateToDB(array|null $result): array|null
    {
//        $result = $this->dbClass->getUpdatedRecord();
        $nameValue = $result[0]["name"];
        $addressValue = $result[0]["address"];
        $this->setTestMode();
        $this->setFixedKey('id');
        $dbSpec = $this->dbSettings->getDbSpec();
        $this->dbInit(null, null, $dbSpec, 2);
        if (str_starts_with($dbSpec['dsn'], 'pgsql')) { // In case of PostgreSQL
            $result = $this->dbCreate("testtable",
                ['vc1' => $nameValue, 'vc2' => $addressValue],
                [['name' => "testtable", 'view' => "im_sample.testtable",
                    'table' => "im_sample.testtable", 'key' => 'id', /*'sequence' => 'im_sample.serial',*/]]);
        } else {
            $result = $this->dbCreate("testtable", ['vc1' => $nameValue, 'vc2' => $addressValue]);
        }
        $this->dbClass->setDataToUpdatedRecord('mail', $result[0]['id'], 0);
        return $result;
    }

    /**
     * Do After Create To DB.
     *
     * @param array<array<string, number|string|bool|null>>|null $result The output.
     * @return array<array<string, number|string|bool|null>>|null The result.
     */
    public function doAfterCreateToDB(array|null $result): array|null
    {
//        $result = $this->dbClass->getUpdatedRecord();
        $nameValue = $result[0]["vc1"];
        $addressValue = $result[0]["vc2"];
        $this->dbClass->setDataToUpdatedRecord('num1', intval($nameValue) + 1, 0);
        $this->dbClass->setDataToUpdatedRecord('num2', intval($addressValue) + 1, 0);
        return $result;
    }
}

class AdvisorSampleNew extends UseSharedObjects implements AfterRead, AfterUpdate, AfterCreate
{
    use Proxy_ExtSupport;

    /**
     * Do After Read From DB.
     *
     * @param array<array<string, number|string|bool|null>>|null $result The result.
     * @return array<array<string, number|string|bool|null>>|null The result.
     */
    public function doAfterReadFromDB(array|null $result): array|null
    {
        $modResult = [];
        foreach ($result as $record) {
            $record['adding'] = 999;
            $modResult[] = $record;
        }
        return $modResult;
    }

    /**
     * Do After Update To DB.
     *
     * @param array<array<string, number|string|bool|null>>|null $result The result.
     * @return array<array<string, number|string|bool|null>>|null The result.
     * @throws Exception
     */
    public function doAfterUpdateToDB(array|null $result): array|null
    {
        $nameValue = $result[0]["name"];
        $addressValue = $result[0]["address"];
        $this->setTestMode();
        $this->setFixedKey('id');
        $dbSpec = $this->dbSettings->getDbSpec();
        $this->dbInit(null, null, $dbSpec, 2);
        if (str_starts_with($dbSpec['dsn'], 'pgsql')) { // In case of PostgreSQL
            $resultCreate = $this->dbCreate("testtable",
                ['vc1' => $nameValue, 'vc2' => $addressValue],
                [['name' => "testtable", 'view' => "im_sample.testtable", 'table' => "im_sample.testtable",
                    'key' => 'id'/*, 'sequence' => 'im_sample.serial',*/]]);
        } else {
            $resultCreate = $this->dbCreate("testtable", ['vc1' => $nameValue, 'vc2' => $addressValue]);
        }
        $result[0]["mail"] = $resultCreate[0]['id'];
        return $result;
    }

    /**
     * Do After Create To DB.
     *
     * @param array<array<string, number|string|bool|null>>|null $result The result.
     * @return array<array<string, number|string|bool|null>>|null The result.
     */
    public function doAfterCreateToDB(array|null $result): array|null
    {
        $nameValue = $result[0]["vc1"];
        $addressValue = $result[0]["vc2"];
        $result[0]["num1"] = intval($nameValue) + 1;
        $result[0]["num2"] = intval($addressValue) + 1;
        return $result;
    }

}
