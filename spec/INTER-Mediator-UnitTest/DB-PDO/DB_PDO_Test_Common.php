<?php
/*
 * Created by JetBrains PhpStorm.
 * User: msyk
 * Date: 11/12/14
 * Time: 14:21
 * Unit Test by PHPUnit (http://phpunit.de)
 *
 */

use PHPUnit\Framework\TestCase;
use INTERMediator\DB\Proxy;
use INTERMediator\DB\Proxy_ExtSupport;

require_once 'DB_PDO_Test_Conditions.php';
require_once 'DB_PDO_Test_UserGroup.php';
require_once 'DB_PDO_Test_LocalContextConditions.php';
require_once 'DB_PDO_Test_AuthHandler.php';

abstract class DB_PDO_Test_Common extends TestCase
{
    use DB_PDO_Test_Conditions;
    use DB_PDO_Test_UserGroup;
    use DB_PDO_Test_LocalContextConditions;
    use DB_PDO_Test_AuthHandler;
    use Proxy_ExtSupport;

    /**
     * The db proxy.
     *
     * @var Proxy
     */
    protected Proxy $db_proxy;
    /**
     * The schema name.
     *
     * @var string
     */
    protected string $schemaName = "";
    /**
     * The dsn.
     *
     * @var string
     */
    protected string $dsn = "";

    /**
     * The sql set clause 1.
     *
     * @var string
     */
    protected string $sqlSETClause1;
    /**
     * The sql set clause 2.
     *
     * @var string
     */
    protected string $sqlSETClause2;
    /**
     * The sql set clause 3.
     *
     * @var string
     */
    protected string $sqlSETClause3;
    /**
     * The lc condition like.
     *
     * @var string
     */
    protected string $lcConditionLike;

    /**
     * Set up the DB proxy for access.
     *
     * @param string $contextName The context name.
     * @param int $maxRecord The max record.
     * @param string|null $subContextName The sub context name.
     * @return void
     */
    abstract function dbProxySetupForAccess(string $contextName, int $maxRecord, string|null $subContextName = null): void;

    /**
     * Set up the DB proxy for auth.
     *
     * @return void
     */
    abstract function dbProxySetupForAuth(): void;

    /**
     * Set up the DB proxy for aggregation.
     *
     * @return void
     */
    abstract function dbProxySetupForAggregation(): void;

    /**
     * Set up the DB proxy for access Set Key.
     *
     * @param string $contextName The context name.
     * @param int $maxRecord The max record.
     * @param string $keyName The key name.
     * @return void
     */
    abstract function dbProxySetupForAccessSetKey(string $contextName, int $maxRecord, string $keyName): void;

    /**
     * Set up the DB proxy for condition.
     *
     * @param array<array<string, number|string|bool|null>> $queryArray The query array.
     * @return void
     */
    abstract function dbProxySetupForCondition(array|null $queryArray): void;

    /**
     * Set up the test environment.
     *
     * @return void
     */
    function setUp(): void
    {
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

    /**
     * Is My SQL.
     *
     * @return bool True on success, false otherwise.
     */
    public function isMySQL(): bool
    {
        return false;
    }

    /**
     * Test aggregation.
     *
     * @return void
     */
    public function testAggregation(): void
    {
        $this->dbProxySetupForAggregation();

//        $this->db_proxy->logger->clearLogs();

        $result = $this->db_proxy->readFromDB();
        $recordCount = $this->db_proxy->countQueryResult();

//        var_export($this->db_proxy->logger->getErrorMessages());
//        var_export($this->db_proxy->logger->getDebugMessages());

        $this->assertTrue(is_array($result), "After the query, any array should be retrieved.");
        $this->assertCount(10, $result, "After the query, 10 records should be retrieved.");
        $this->assertEquals(10, $recordCount, "The aggregation didn't count real record, and should match with records key");
        $cStr = "Onion";
        $this->assertEquals(substr(strval($result[0]["item_name"]), 0, strlen($cStr)), $cStr, "Field value is not same as the definition(1).");
        $this->assertEquals(219510, $result[0]["total"], "Field value is not same as the definition(2).");
        $cStr = "Broccoli";
        $this->assertEquals(substr(strval($result[9]["item_name"]), 0, strlen($cStr)), $cStr, "Field value is not same as the definition(3).");
        $this->assertEquals(91225, $result[9]["total"], "Field value is not same as the definition(4).");
        // the data in the name filed of the item_master table have trailing garbage. OMG
    }

    /**
     * Test query 1 single Record.
     *
     * @return void
     */
    public function testQuery1_singleRecord(): void
    {
        $this->dbProxySetupForAccess("person", 1);
        $result = $this->db_proxy->readFromDB();
        $recordCount = $this->db_proxy->countQueryResult();
        $this->assertTrue((is_array($result) ? count($result) : -1) == 1, "After the query, just one should be retrieved.");
        $this->assertTrue($recordCount == 3, "This table contanins 3 records");
        $this->assertTrue($result[0]["id"] == 1, "Field value is not same as the definition.");
    }

    /**
     * Test query 1 with Condition Str single Record.
     *
     * @return void
     */
    public function testQuery1_withConditionStr_singleRecord(): void
    {
        $this->dbProxySetupForAccess("person", 100);
        $this->db_proxy->dbSettings->addExtraCriteria("id", "=", "1");
        $result = $this->db_proxy->readFromDB();
        $recordCount = $this->db_proxy->countQueryResult();
        $this->assertTrue((is_array($result) ? count($result) : -1) == 1, "After the query, just one should be retrieved.");
        $this->assertTrue($recordCount == 1, "This table contanins 3 records");
        $this->assertTrue($result[0]["id"] == 1, "Field value is not same as the definition.");
    }

    /**
     * Test query 1 with Condition Int single Record.
     *
     * @return void
     */
    public function testQuery1_withConditionInt_singleRecord(): void
    {
        $this->dbProxySetupForAccess("person", 100);
        $this->db_proxy->dbSettings->addExtraCriteria("id", "=", 1);
        $result = $this->db_proxy->readFromDB();
        $recordCount = $this->db_proxy->countQueryResult();
        $this->assertTrue((is_array($result) ? count($result) : -1) == 1, "After the query, just one should be retrieved.");
        $this->assertTrue($recordCount == 1, "This table contanins 3 records");
        $this->assertTrue($result[0]["id"] == 1, "Field value is not same as the definition.");
    }

    /**
     * Test query 2 multiple Record.
     *
     * @return void
     */
    public function testQuery2_multipleRecord(): void
    {
        $this->dbProxySetupForAccess("person", 1000000);
        $result = $this->db_proxy->readFromDB();
        $recordCount = $this->db_proxy->countQueryResult();
        $this->assertTrue((is_array($result) ? count($result) : -1) == 3, "After the query, some records should be retrieved.");
        $this->assertTrue($recordCount == 3, "This table contanins 3 records");
        $this->assertTrue($result[2]["name"] === 'Anyone', "Field value is not same as the definition.");
        $this->assertTrue($result[2]["id"] == 3, "Field value is not same as the definition.");
    }

    /**
     * Test insert And Update Record.
     *
     * @return void
     */
    public function testInsertAndUpdateRecord(): void
    {
        $this->dbProxySetupForAccess("contact", 1000000);
        $this->db_proxy->requireUpdatedRecord(true);
        $newKeyValue = $this->db_proxy->createInDB();
//        $this->db_proxy->logger->clearLogs();
//        var_dump($this->db_proxy->logger->getErrorMessages());
//        var_dump($this->db_proxy->logger->getDebugMessages());

        $this->assertTrue($newKeyValue > 0, "If a record was created, it returns the new primary key value.");
        $createdRecord = $this->db_proxy->getUpdatedRecord();
        $this->assertTrue(!is_null($createdRecord), "Created record should be exists.");
        $this->assertTrue(count($createdRecord) == 1, "It should be just one record.");

        $this->dbProxySetupForAccess("person", 1000000);
        $this->db_proxy->requireUpdatedRecord(true);
        $newKeyValue = $this->db_proxy->createInDB();
        $this->assertTrue($newKeyValue > 0, "If a record was created, it returns the new primary key value.");
        $createdRecord = $this->db_proxy->getUpdatedRecord();
        $this->assertTrue(!is_null($createdRecord), "Created record should be exists.");
        $this->assertTrue(count($createdRecord) == 1, "It should be just one record.");

        $nameValue = "unknown, oh mygod!";
        $addressValue = "anyplace, who knows!";
        $this->dbProxySetupForAccess("person", 1000000);
        $this->db_proxy->dbSettings->addExtraCriteria("id", "=", $newKeyValue);
        $this->db_proxy->dbSettings->addTargetField("name");
        $this->db_proxy->dbSettings->addValue($nameValue);
        $this->db_proxy->dbSettings->addTargetField("address");
        $this->db_proxy->dbSettings->addValue($addressValue);
        $this->db_proxy->requireUpdatedRecord(true);
        $result = $this->db_proxy->updateDB(false);
        $createdRecord = $this->db_proxy->getUpdatedRecord();
        $this->assertTrue(!is_null($createdRecord), "Update record should be exists.");
        $this->assertTrue(count($createdRecord) == 1, "It should be just one record.");
        $this->assertTrue($createdRecord[0]["name"] === $nameValue, "Field value is not same as the definition.");
        $this->assertTrue($createdRecord[0]["address"] === $addressValue, "Field value is not same as the definition.");

        $this->dbProxySetupForAccess("person", 1000000);
        $this->db_proxy->dbSettings->addExtraCriteria("id", "=", $newKeyValue);
        $result = $this->db_proxy->readFromDB();
        $recordCount = $this->db_proxy->countQueryResult();
        $this->assertTrue(count($result) == 1, "It should be just one record.");
        $this->assertTrue($result[0]["name"] === $nameValue, "Field value is not same as the definition.");
        $this->assertTrue($result[0]["address"] === $addressValue, "Field value is not same as the definition.");
    }

    /**
     * Test create Record 1.
     *
     * @return void
     */
    public function testCreateRecord1(): void
    {
        $this->dbProxySetupForAccessSetKey("testtable", 1000000, "id");

//        $this->db_proxy->logger->clearLogs();

        $this->db_proxy->requireUpdatedRecord(true);
        $this->db_proxy->dbSettings->addValueWithField("num1", 200);
        $this->db_proxy->dbSettings->addValueWithField("num2", 100);
        $newKeyValue = $this->db_proxy->createInDB();

//        var_dump($this->db_proxy->logger->getErrorMessages());
//        var_dump($this->db_proxy->logger->getWarningMessages());
//        var_dump($this->db_proxy->logger->getDebugMessages());

        $this->assertTrue($newKeyValue > 0, "If a record was created, it returns the new primary key value.");
        $createdRecord = $this->db_proxy->getUpdatedRecord();
        $this->assertNotNull($createdRecord, "Created record should be exists.(1)");
        $this->assertTrue(count($createdRecord) == 1, "It should be just one record.");
        $this->assertTrue($createdRecord[0]["num1"] == 200, "The num1 field must have value 200.");
        $this->assertTrue($createdRecord[0]["num2"] == 100, "The num2 field must have value 100.");
    }

    /**
     * Test create Record 2.
     *
     * @return void
     */
    public function testCreateRecord2(): void
    {
        $this->dbProxySetupForAccessSetKey("testtable", 1000000, "id");
        // Set the primary key field with not AUTO_INCREMENT field
        $randomNumber = random_int(100000, 999999);
        $this->db_proxy->dbSettings->addValueWithField("num1", $randomNumber);
        $this->db_proxy->dbSettings->addValueWithField("num2", 100);
        $this->db_proxy->requireUpdatedRecord(true);

//        $this->db_proxy->logger->clearLogs();

        $newKeyValue = $this->db_proxy->createInDB();
//        echo " Returns {$newKeyValue}\n";
        $this->assertTrue($newKeyValue > 0, "If a record was created, it returns the new primary key value.");
        $createdRecord = $this->db_proxy->getUpdatedRecord();
//        echo " Returns ".var_export($createdRecord,true)."\n";

//        var_export($this->db_proxy->logger->getErrorMessages());
//        var_export($this->db_proxy->logger->getDebugMessages());

        $this->assertNotNull($createdRecord, "Created record should be exists.(2)");
        $this->assertTrue(count($createdRecord) == 1, "It should be just one record.");
        $this->assertTrue($createdRecord[0]["num1"] == $randomNumber, "The num1 field must have value {$randomNumber}.");
        $this->assertTrue($createdRecord[0]["num2"] == 100, "The num2 field must have value 100.");

//        $this->dbProxySetupForAccessSetKey("testtable", 1000000, "num1");
// Set the primary key field with not AUTO_INCREMENT field
//        $randomNumber = random_int(100000, 999999);
//        $this->db_proxy->dbSettings->addValueWithField("num2", 100); // Doesn't set the value to the key field
//        $this->db_proxy->requireUpdatedRecord(true);
//        $newKeyValue = $this->db_proxy->createInDB();
//
//        echo " Returns {$newKeyValue}\n";
//        //var_export($this->db_proxy->logger->getDebugMessages());
//
//        $this->assertTrue($newKeyValue == -999, "Record wasn't created.");
//        $createdRecord = $this->db_proxy->getUpdatedRecord();
//        $this->assertNull($createdRecord, "Record wasn't created.");

    }

    /**
     * Test copy Single Record.
     *
     * @return void
     */
    public function testCopySingleRecord(): void
    {
        $this->dbProxySetupForAccess("person", 1000000);
//        $this->db_proxy->logger->clearLogs();
        $result = $this->db_proxy->readFromDB();
        $recordCount = $this->db_proxy->countQueryResult();

//        echo "===ckeckpoint1===";
//        var_export($this->db_proxy->logger->getErrorMessages());
//        var_export($this->db_proxy->logger->getDebugMessages());

        $parentId = $result[random_int(0, $recordCount - 1)]["id"];
        $this->db_proxy->dbSettings->addExtraCriteria("id", "=", $parentId);
        $this->db_proxy->copyInDB();

//        echo "===ckeckpoint2===";
//        var_export($this->db_proxy->logger->getErrorMessages());
//        var_export($this->db_proxy->logger->getDebugMessages());

        $this->dbProxySetupForAccess("person", 1000000);
        $result = $this->db_proxy->readFromDB();
        $recordCountAfter = $this->db_proxy->countQueryResult();
        $this->assertTrue($recordCount + 1 == $recordCountAfter,
            "After copy a record, the count of records should increase one.");
    }

    /**
     * Test copy Associated Records.
     *
     * @return void
     */
    public function testCopyAssociatedRecords(): void
    {
        $this->dbProxySetupForAccess("person", 1000000);
        $result = $this->db_proxy->readFromDB();
        $recordCountPerson = $this->db_proxy->countQueryResult();

        $parentId = $result[random_int(0, $recordCountPerson - 1)]["id"];

        $this->dbProxySetupForAccess("contact", 1000000);
        $result = $this->db_proxy->readFromDB();
        $recordCountContact = $this->db_proxy->countQueryResult();

        $this->dbProxySetupForAccess("contact", 1000000);
        $this->db_proxy->dbSettings->addExtraCriteria("person_id", "=", $parentId);
        $result = $this->db_proxy->readFromDB();
        $recordCountIncrease = $this->db_proxy->countQueryResult();

        $this->dbProxySetupForAccess("person", 1000000, "contact");
        $this->db_proxy->dbSettings->addExtraCriteria("id", "=", $parentId);
        $this->db_proxy->dbSettings->addAssociated("contact", "person_id", strval($parentId));
        $this->db_proxy->copyInDB();

//        var_export($this->db_proxy->logger->getErrorMessages());
//        var_export($this->db_proxy->logger->getDebugMessages());

        $this->dbProxySetupForAccess("person", 1000000);
        $result = $this->db_proxy->readFromDB();
        $recordCountPersonAfter = $this->db_proxy->countQueryResult();
        $this->assertTrue($recordCountPerson + 1 == $recordCountPersonAfter,
            "After copy a record, the count of records should increase one.");

        $this->dbProxySetupForAccess("contact", 1000000);
        $result = $this->db_proxy->readFromDB();
        $recordCountContactAfter = $this->db_proxy->countQueryResult();
        $this->assertTrue($recordCountContact + $recordCountIncrease == $recordCountContactAfter,
            "After copy a record, the count of associated records should increase one or more."
            . "[$recordCountContact, $recordCountIncrease, $recordCountContactAfter]");

    }

    /**
     * Test default Key.
     *
     * @return void
     */
    public function testDefaultKey(): void
    {
        $this->dbProxySetupForAccess("person", 1);

        $className = get_class($this->db_proxy->dbClass->specHandler);
        $this->assertNotFalse($className, 'The dbClass should have a class name.');
        $this->assertEquals('id', call_user_func(array($className, 'defaultKey')));
    }

    /**
     * Test get Default Key.
     *
     * @return void
     */
    public function testGetDefaultKey()
    {
        $this->dbProxySetupForAccess("person", 1);

        $value = $this->db_proxy->dbClass->specHandler->getDefaultKey();
        $this->assertEquals('id', $value);
    }

    /**
     * Test multi Client Sync Table Exsistence.
     *
     * @return void
     */
    public function testMultiClientSyncTableExsistence(): void
    {
        $testName = "Tables for storing the context and ids should be existing.";
        $this->dbProxySetupForAuth();
        //$this->db_proxy->logger->clearLogs();
        $result = $this->db_proxy->dbClass->notifyHandler->isExistRequiredTable();
        //var_export($this->db_proxy->logger->getErrorMessages());
        //var_export($this->db_proxy->logger->getDebugMessages());
        $this->assertTrue($result, $testName);
    }

    /**
     * Get Sample Comdition.
     *
     * @return string The result.
     */
    protected
    function getSampleComdition(): string
    {
        return "WHERE id=1001 ORDER BY xdate LIMIT 10";
    }

    /**
     * Test multi Client Sync Register And Unregister.
     *
     * @return void
     */
    public function testMultiClientSyncRegisterAndUnregister(): void
    {
        $testName = "Register and UnregisterVisitor.";
        $this->dbProxySetupForAuth();
        $this->db_proxy->dbClass->deleteForTest("registeredcontext");
        $this->db_proxy->dbClass->deleteForTest("registeredpks");
//               $this->db_proxy->logger->clearLogs();
        $clientId = "123456789ABCDEF";
        $condition = $this->getSampleComdition();
        $pkArray = array(1001, 2001, 3003, 4004);

        $entity = "table1";
        $registResult = $this->db_proxy->dbClass->notifyHandler->register($clientId, $entity, $condition, $pkArray);
//        var_export($this->db_proxy->logger->getDebugMessages());
//        var_export($this->db_proxy->logger->getErrorMessages());
        $this->assertTrue(!is_null($registResult), "Register table1");
        $recSet = $this->db_proxy->dbClass->queryForTest(
            "registeredcontext",
            array("clientid" => $clientId, "entity" => $entity));
        $this->assertTrue(count($recSet) == 1, "Count table1");
        $this->assertTrue($recSet[0]["conditions"] == $condition, "the 'clientId' value in table1");
        $regId = $recSet[0]["id"];
        $recSet = $this->db_proxy->dbClass->queryForTest(
            "registeredpks",
            array("context_id" => $regId));
        $this->assertTrue(count($recSet) == 4, "Count pk values");
        $this->assertEmpty(array_diff(
            $pkArray,
            array($recSet[0]["pk"], $recSet[1]["pk"], $recSet[2]["pk"], $recSet[3]["pk"])
        ), "Stored pk values");

        $entity = "table2";
        $this->assertTrue(!is_null($this->db_proxy->dbClass->notifyHandler->register($clientId, $entity, $condition, $pkArray)),
            "Register table2");
        $recSet = $this->db_proxy->dbClass->queryForTest(
            "registeredcontext",
            array("clientid" => $clientId, "entity" => $entity));
        $this->assertTrue(count($recSet) == 1, "Count table1");
        $this->assertTrue($recSet[0]["conditions"] == $condition, "tha 'clientId' value in table1");
        $regId = $recSet[0]["id"];
        $recSet = $this->db_proxy->dbClass->queryForTest(
            "registeredpks",
            array("context_id" => $regId));
        $this->assertTrue(count($recSet) == 4, "Count pk values");
        $this->assertEmpty(array_diff(
            $pkArray,
            array($recSet[0]["pk"], $recSet[1]["pk"], $recSet[2]["pk"], $recSet[3]["pk"])
        ), "Stored pk values");

        $entity = "table3";
        $this->assertTrue(!is_null($this->db_proxy->dbClass->notifyHandler->register($clientId, $entity, $condition, $pkArray)),
            "Register table3");
        $recSet = $this->db_proxy->dbClass->queryForTest(
            "registeredcontext",
            array("clientid" => $clientId, "entity" => $entity));
        $this->assertTrue(count($recSet) == 1, "Count table1");
        $this->assertTrue($recSet[0]["conditions"] == $condition, "tha 'clientId' value in table1");
        $regId = $recSet[0]["id"];
        $recSet = $this->db_proxy->dbClass->queryForTest(
            "registeredpks",
            array("context_id" => $regId));
        $this->assertTrue(count($recSet) == 4, "Count pk values");
        $this->assertEmpty(array_diff(
            $pkArray,
            array($recSet[0]["pk"], $recSet[1]["pk"], $recSet[2]["pk"], $recSet[3]["pk"])
        ), "Stored pk values");

        $this->assertTrue($this->db_proxy->dbClass->notifyHandler->unregister($clientId, null), $testName);
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredcontext");
        $this->assertEmpty($recSet, "Count table1");
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredpks");
        $this->assertEmpty($recSet, "Count pk values");

    }

    /**
     * Test multi Client Sync Register And Unregister Partial.
     *
     * @return void
     */
    public function testMultiClientSyncRegisterAndUnregisterPartial(): void
    {
        $testName = "Register and UnregisterVisitor partically.";
        $this->dbProxySetupForAuth();
        $this->db_proxy->dbClass->deleteForTest("registeredcontext");
        $this->db_proxy->dbClass->deleteForTest("registeredpks");
        $clientId = "123456789ABCDEF";
        $condition = $this->getSampleComdition();
        $pkArray = array(1001, 2001, 3003, 4004);

        $entity = "table1";
        $registResult1 = $this->db_proxy->dbClass->notifyHandler->register($clientId, $entity, $condition, $pkArray);
        $registResult2 = $this->db_proxy->dbClass->notifyHandler->register($clientId, $entity, $condition, $pkArray);
        $registResult3 = $this->db_proxy->dbClass->notifyHandler->register($clientId, $entity, $condition, $pkArray);
        //var_export($this->db_proxy->logger->getDebugMessage());
        $recSet = $this->db_proxy->dbClass->queryForTest(
            "registeredcontext",
            array("clientid" => $clientId, "entity" => $entity));
        $this->assertTrue(count($recSet) == 3, "Count table1");
        $recSet = $this->db_proxy->dbClass->queryForTest(
            "registeredpks",
            array("context_id" => $registResult1));
        $this->assertTrue(count($recSet) == 4, "Count pk values");
        $this->assertEmpty(array_diff(
            $pkArray,
            array($recSet[0]["pk"], $recSet[1]["pk"], $recSet[2]["pk"], $recSet[3]["pk"])
        ), "Stored pk values");

        $this->assertTrue($this->db_proxy->dbClass->notifyHandler->unregister($clientId, array($registResult2)), $testName);
        $recSet = $this->db_proxy->dbClass->queryForTest(
            "registeredcontext",
            array("clientid" => $clientId, "entity" => $entity));
        $this->assertTrue(count($recSet) == 2, "Count table1");
        $recSet = $this->db_proxy->dbClass->queryForTest(
            "registeredpks",
            array("context_id" => $registResult2));
        $this->assertEmpty($recSet, "Count pk values");

        $this->assertTrue($this->db_proxy->dbClass->notifyHandler->unregister($clientId, null), $testName);
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredcontext");
        $this->assertEmpty($recSet, "Count table1");
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredpks");
        $this->assertEmpty($recSet, "Count pk values");

    }

    /**
     * Test multi Client Sync Matching.
     *
     * @return void
     */
    public function testMultiClientSyncMatching(): void
    {
        $testName = "Match the sync info.";
        $this->dbProxySetupForAuth();
        $this->db_proxy->dbClass->deleteForTest("registeredcontext");
        $this->db_proxy->dbClass->deleteForTest("registeredpks");
        $condition = $this->getSampleComdition();
        $pkArray1 = array(1001, 2001, 3003, 4004);
        $pkArray2 = array(9001, 8001, 3003, 4004);

        $entity = "table1";
        $clientId1 = "123456789ABCDEF";
        $this->assertTrue(!is_null($this->db_proxy->dbClass->notifyHandler->register($clientId1, $entity, $condition, $pkArray1)), $testName);
        $clientId2 = "ZZYYEEDDFF39887";
        $this->assertTrue(!is_null($this->db_proxy->dbClass->notifyHandler->register($clientId2, $entity, $condition, $pkArray2)), $testName);

        $result = $this->db_proxy->dbClass->notifyHandler->matchInRegistered($clientId2, $entity, array(3003));
        $this->assertTrue(count($result) == 1, "Count matching");
        $this->assertTrue($result[0] == $clientId1, "Matched client id");

        $result = $this->db_proxy->dbClass->notifyHandler->matchInRegistered($clientId2, $entity, array(2001));
        $this->assertTrue(count($result) == 1, "Count matching");
        $this->assertTrue($result[0] == $clientId1, "Matched client id");

        $result = $this->db_proxy->dbClass->notifyHandler->matchInRegistered($clientId2, $entity, array(4567));
        $this->assertEmpty($result, "Count matching");

        $result = $this->db_proxy->dbClass->notifyHandler->matchInRegistered($clientId2, $entity, array(8001));
        $this->assertEmpty($result, "Count matching");

        $this->assertTrue($this->db_proxy->dbClass->notifyHandler->unregister($clientId1, null) !== false, $testName);
        $this->assertTrue($this->db_proxy->dbClass->notifyHandler->unregister($clientId2, null) !== false, $testName);
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredcontext");
        $this->assertEmpty($recSet, "Count table1");
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredpks");
        $this->assertEmpty($recSet, "Count pk values");
    }

    /* Testing procedure has to reconsider with updating appendIntoRegistered method. 2023-3-5 by msyk */
    /**
     * Test multi Client Sync Append.
     *
     * @return void
     */
    public function testMultiClientSyncAppend(): void
    {
        $this->dbProxySetupForAuth();
        $this->db_proxy->dbClass->deleteForTest("registeredcontext");
        $this->db_proxy->dbClass->deleteForTest("registeredpks");
        $condition = "person ORDER BY id LIMIT 10 OFFSET 0";
        $pkArray1 = array(1001, 2001, 3003, 4004);
        $pkArray2 = array(9001, 8001, 3003, 4004);
        $entity = "person";

//        $this->db_proxy->logger->clearLogs();

        $clientId1 = "123456789ABCDEF";
        $resultRegistering = $this->db_proxy->dbClass->notifyHandler->register($clientId1, $entity, $condition, $pkArray1);
        $this->assertNotFalse($resultRegistering, "Register client, entitiy and condition");

        $clientId2 = "ZZYYEEDDFF39887";
        $resultRegistering = $this->db_proxy->dbClass->notifyHandler->register($clientId2, $entity, $condition, $pkArray2);
        $this->assertNotFalse($resultRegistering, "Register client, entitiy and condition");

        $clientId3 = "555588888DDDDDD";
        $resultRegistering = $this->db_proxy->dbClass->notifyHandler->register($clientId3, "testtable", $condition, $pkArray2);
        $this->assertNotFalse($resultRegistering, "Register client, entitiy and condition");

        $result = $this->db_proxy->dbClass->notifyHandler->appendIntoRegistered($clientId1, $entity, "id", array(1));
        $this->assertTrue($result[0] == $clientId2, "Append to Sync Info");
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredpks", array("pk" => 1));
        $this->assertCount(2, $recSet, "Check the appended result");

        $result = $this->db_proxy->dbClass->notifyHandler->appendIntoRegistered($clientId2, $entity, "id", array(2));
        $this->assertTrue($result[0] == $clientId1, "Append to Sync Info");
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredpks", array("pk" => 2));
        $this->assertCount(2, $recSet, "Check the appended result");

//        $result = $this->db_proxy->dbClass->notifyHandler->appendIntoRegistered($clientId3, "testtable", array(3));
//        $this->assertEquals(0, count($result), $testName);
//        $recSet = $this->db_proxy->dbClass->queryForTest("registeredpks", array("pk" => 3));
//        $this->assertEquals(1, count($recSet), $testName);

//        var_dump($this->db_proxy->logger->getErrorMessages());
//        var_dump($this->db_proxy->logger->getWarningMessages());
//        var_dump($this->db_proxy->logger->getDebugMessages());
//        var_dump($result);

        $resultRegistering = $this->db_proxy->dbClass->notifyHandler->unregister($clientId1, null);
        $this->assertNotFalse($resultRegistering, "UnregisterVisitor a client");
        $resultRegistering = $this->db_proxy->dbClass->notifyHandler->unregister($clientId2, null);
        $this->assertNotFalse($resultRegistering, "UnregisterVisitor a client");
        $resultRegistering = $this->db_proxy->dbClass->notifyHandler->unregister($clientId3, null);
        $this->assertNotFalse($resultRegistering, "UnregisterVisitor a client");
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredcontext");
        $this->assertCount(0, $recSet, "Count table1");
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredpks");
        $this->assertCount(0, $recSet, "Count pk values");

        //$reult = $this->db_proxy->dbClass->notifyHandler->removeFromRegistered($clientId, $entity, $pkArray);
    }


    /**
     * Test multi Client Sync Remove.
     *
     * @return void
     */
    public function testMultiClientSyncRemove(): void
    {
        $testName = "Remove Sync Info.";
        $this->dbProxySetupForAuth();
        $this->db_proxy->dbClass->deleteForTest("registeredcontext");
        $this->db_proxy->dbClass->deleteForTest("registeredpks");
        $condition = $this->getSampleComdition();
        $pkArray1 = array(1001, 2001, 3003, 4004);
        $pkArray2 = array(9001, 8001, 3003, 4004);

        $entity = "table1";
        $clientId1 = "123456789ABCDEF";
        $this->assertTrue(!is_null($this->db_proxy->dbClass->notifyHandler->register($clientId1, $entity, $condition, $pkArray1)), $testName);
        $clientId2 = "ZZYYEEDDFF39887";
        $this->assertTrue(!is_null($this->db_proxy->dbClass->notifyHandler->register($clientId2, $entity, $condition, $pkArray2)), $testName);
        $clientId3 = "555588888DDDDDD";

        $result = $this->db_proxy->dbClass->notifyHandler->removeFromRegistered($clientId1, $entity, array(3003));
        $this->assertTrue($result[0] == $clientId2, $testName);

        $recSet = $this->db_proxy->dbClass->queryForTest("registeredpks", array("pk" => 3003));
        $this->assertEmpty($recSet, $testName);

        $this->assertTrue($this->db_proxy->dbClass->notifyHandler->unregister($clientId1, null), $testName);
        $this->assertTrue($this->db_proxy->dbClass->notifyHandler->unregister($clientId2, null), $testName);
        $this->assertTrue($this->db_proxy->dbClass->notifyHandler->unregister($clientId3, null), $testName);
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredcontext");
        $this->assertEmpty($recSet, "Count table1");
        $recSet = $this->db_proxy->dbClass->queryForTest("registeredpks");
        $this->assertEmpty($recSet, "Count pk values");
    }

    /**
     * Test ignore Values For Specific Operators.
     *
     * @return void
     */
    public function testIgnoreValuesForSpecificOperators(): void
    {
        $this->dbProxySetupForAccess("person", 1);
        $result = $this->db_proxy->readFromDB();
        $aName = $result[0]['name'];
        $this->assertCount(1, $result, "Just 1 records should be retrieved.");

//        $this->db_proxy->logger->clearLogs();

        $this->dbProxySetupForAccess("person", 1);
        $this->db_proxy->dbSettings->addExtraCriteria("id", "IS NOT NULL", "3");
        $result = $this->db_proxy->readFromDB();

//        var_dump($result);
//        $msg = $this->db_proxy->logger->getErrorMessages();
//        var_dump($msg);
//        $msg = $this->db_proxy->logger->getDebugMessages();
//        var_dump($msg);

        $this->assertTrue(is_array($result), "The retrieved data has to be array.");
        $this->assertCount(1, $result, "Just 1 records should be retrieved.");
        $this->assertEquals($result[0]['name'], $aName, "Same record should be retrieved.");
    }

//    public function testTransactionFeature():void
//    {
//        $this->dbProxySetupForAccess("person", 1);
//        $result = $this->db_proxy->hasTransaction();
//        $this->assertIsBool($result, "Proxy class has to respond whether it can do transaction.");
//    }

    /**
     * Test transaction With Commit.
     *
     * @return void
     */
    public function testTransactionWithCommit(): void
    {
        $this->dbProxySetupForAccess("person", 2);
        $result = $this->db_proxy->readFromDB();
        $id1 = $result[0]['id'];
        $name1 = $result[0]['name'];
        $id2 = $result[1]['id'];
        $name2 = $result[1]['name'];

        $dbSettings = array(
            'db-class' => 'PDO',
            'dsn' => $this->dsn,
            'user' => 'web',
            'password' => 'password',
        );

        $db = new Proxy(true);
        $db->initialize([['name' => 'person', 'key' => 'id', 'records' => 1]],
            null, $dbSettings, 2, "person");
        $db->beginTransaction();
        $db->dbSettings->addExtraCriteria('id', "=", $id1);
        $randNum = random_int(100, 999);
        $modifiedStr1 = "{$name1}-{$randNum}";
        $db->dbSettings->addValueWithField('name', $modifiedStr1);
        $db->processingRequest('update', true);
        $db->initialize([['name' => 'person', 'key' => 'id', 'records' => 1]],
            null, $dbSettings, 2, "person");
        $db->dbSettings->addExtraCriteria('id', "=", $id2);
        $randNum = random_int(100, 999);
        $modifiedStr2 = "{$name2}-{$randNum}";
        $db->dbSettings->addValueWithField('name', $modifiedStr2);
        $db->processingRequest('update', true);
        $db->commitTransaction();

        $this->dbProxySetupForAccess("person", 1);
        $this->db_proxy->dbSettings->addExtraCriteria('id', "=", $id1);
        $this->db_proxy->requireUpdatedRecord(true);
        $this->db_proxy->processingRequest('read', true);
        $createdRecord = $this->db_proxy->getDatabaseResult();
        $this->assertEquals($modifiedStr1, $createdRecord[0]['name'], "The updated data has to be modified.");

        $this->dbProxySetupForAccess("person", 1);
        $this->db_proxy->dbSettings->addExtraCriteria('id', "=", $id2);
        $this->db_proxy->requireUpdatedRecord(true);
        $this->db_proxy->processingRequest('read', true);
        $createdRecord = $this->db_proxy->getDatabaseResult();
        $this->assertEquals($modifiedStr2, $createdRecord[0]['name'], "The updated data has to be modified.");

    }

    /**
     * Test transaction With Rollback.
     *
     * @return void
     */
    public function testTransactionWithRollback(): void
    {
        $this->dbProxySetupForAccess("person", 2);
        $result = $this->db_proxy->readFromDB();
        $id1 = $result[0]['id'];
        $name1 = $result[0]['name'];
        $id2 = $result[1]['id'];
        $name2 = $result[1]['name'];

        $dbSettings = array(
            'db-class' => 'PDO',
            'dsn' => $this->dsn,
            'user' => 'web',
            'password' => 'password',
        );

        $db = new Proxy(true);
        $db->initialize([['name' => 'person', 'key' => 'id', 'records' => 1]],
            null, $dbSettings, 2, "person");
        $db->beginTransaction();
        $db->dbSettings->addExtraCriteria('id', "=", $id1);
        $randNum = random_int(100, 999);
        $modifiedStr1 = "{$name1}-{$randNum}";
        $db->dbSettings->addValueWithField('name', $modifiedStr1);
        $db->processingRequest('update', true);
        $db->initialize([['name' => 'person', 'key' => 'id', 'records' => 1]],
            null, $dbSettings, 2, "person");
        $db->dbSettings->addExtraCriteria('id', "=", $id2);
        $randNum = random_int(100, 999);
        $modifiedStr2 = "{$name2}-{$randNum}";
        $db->dbSettings->addValueWithField('name', $modifiedStr2);
        $db->processingRequest('update', true);
        $db->rollbackTransaction();

        $this->dbProxySetupForAccess("person", 1);
        $this->db_proxy->dbSettings->addExtraCriteria('id', "=", $id1);
        $this->db_proxy->requireUpdatedRecord(true);
        $this->db_proxy->processingRequest('read', true);
        $createdRecord = $this->db_proxy->getDatabaseResult();
        $this->assertEquals($name1, $createdRecord[0]['name'], "The rollbacked data has not to be modified.");

        $this->dbProxySetupForAccess("person", 1);
        $this->db_proxy->dbSettings->addExtraCriteria('id', "=", $id2);
        $this->db_proxy->requireUpdatedRecord(true);
        $this->db_proxy->processingRequest('read', true);
        $createdRecord = $this->db_proxy->getDatabaseResult();
        $this->assertEquals($name2, $createdRecord[0]['name'], "The rollbacked data has not to be modified.");

    }

    /**
     * Test handlersql SET Clause.
     *
     * @return void
     */
    public function testHandlersqlSETClause(): void
    {
        $tableName = "testtable";
        $keyField = "id";
        $setColumnNames = ['num1', 'num2', 'date1', 'date2', 'time1', 'time2', 'dt1', 'dt2', 'vc1', 'vc2', 'text1', 'text2'];

        $this->dbProxySetupForCondition(null);
        $setValues = [100, 200, '2022-04-01', '2022-04-01', '10:21:31', '10:21:31',
            '2022-04-01 10:21:31', '2022-04-01 10:21:31', 'TEST', 'TEST', 'TEST', 'TEST'];
        $sql = $this->db_proxy->dbClass->handler->sqlSETClause($tableName, $setColumnNames, $keyField, $setValues);
        $this->assertEquals($this->sqlSETClause1, $sql, "INSERT's SET clause has to follow the rules 1.");

        $this->dbProxySetupForCondition(null);
        $setValues = [NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL];
        $sql = $this->db_proxy->dbClass->handler->sqlSETClause($tableName, $setColumnNames, $keyField, $setValues);
        $this->assertEquals($this->sqlSETClause2, $sql, "INSERT's SET clause has to follow the rules 2.");

        $this->dbProxySetupForCondition(null);
        $setValues = ['', '', '', '', '', '', '', '', '', '', '', ''];
        $sql = $this->db_proxy->dbClass->handler->sqlSETClause($tableName, $setColumnNames, $keyField, $setValues);
        $this->assertEquals($this->sqlSETClause3, $sql, "INSERT's SET clause has to follow the rules 3.");
    }
}
