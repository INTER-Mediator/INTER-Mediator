<?php

use INTERMediator\DB\AuthFailCount;
use INTERMediator\DB\Logger;
use INTERMediator\DB\Support\ProxyElements\CheckAuthenticationElement;
use INTERMediator\IMUtil;
use PHPUnit\Framework\Attributes\Test;

trait DB_PDO_Test_AuthHandler
{
    /* Follwing methods don't have any unit test code.
    public function getFieldForAuthorization(string $operation): string|null;
   public function getTargetForAuthorization(string $operation): string|null;
   public function getNoSetForAuthorization(string $operation): string|null;
     public function authSupportCheckMediaToken(string $uid): string|null;
    public function authSupportChangePassword(string $username, string $hashednewpassword): bool;
    public function authSupportCheckMediaPrivilege(string $tableName, string $targeting, string $userField,
                                                   string $user, string $keyField, string $keyValue): array|null;
*/

    /**
     * Get Authorized Groups Test.
     *
     * @return void
     */
    #[Test]
    function getAuthorizedGroups_Test(): void
    {
        $this->dbProxySetupForAuth();
        $aGroup = $this->db_proxy->dbClass->authHandler->getAuthorizedGroups("read");
        $this->assertNotContains('group1', $aGroup);
        $this->assertContains('group2', $aGroup);
        $this->assertNotContains('group3', $aGroup);
    }

    /**
     * Get Authorized Users Test.
     *
     * @return void
     */
    #[Test]
    function getAuthorizedUsers_Test(): void
    {
        $this->dbProxySetupForAuth();
        $aGroup = $this->db_proxy->dbClass->authHandler->getAuthorizedUsers("read");
        $this->assertContains('user1', $aGroup);
        $this->assertNotContains('user2', $aGroup);
        $this->assertNotContains('user3', $aGroup);
        $this->assertNotContains('user4', $aGroup);
        $this->assertNotContains('user5', $aGroup);
    }

    /**
     * Remove Outdated Challenges Test.
     *
     * @return void
     */
    #[Test]
    public function removeOutdatedChallenges_Test(): void
    {
        $this->dbProxySetupForAuth();
        $result = $this->db_proxy->dbClass->authHandler->authSupportRemoveOutdatedChallenges();
        $this->assertTrue($result, "Some sql commands have to be executed to remove outdated challenges.");
    }

    /**
     * Create User Test.
     *
     * @return void
     */
    #[Test]
    public function createUser_Test(): void
    {
        $this->dbProxySetupForAuth();

        $username = 'testuser';
        $hashedPasswd = 'd83eefa0a9bd7190c94e7911688503737a99db0154455354';

        $result = $this->db_proxy->dbClass->authHandler->authSupportCreateUser($username, $hashedPasswd);
        $this->assertTrue($result, "Any user has to be created.");

        $retrievedPasswd = $this->db_proxy->dbClass->authHandler->authSupportRetrieveHashedPassword($username);
        $this->assertEquals($hashedPasswd, $retrievedPasswd, "Password hash has to be retrieved.");
    }

    /**
     * Retrieve Hashed Password Test.
     *
     * @return void
     */
    #[Test]
    public function retrieveHashedPassword_Test(): void
    {
        $this->dbProxySetupForAuth();

        $testName = "Password Retrieving";
        $username = 'user1';
        $expectedPasswd = 'd83eefa0a9bd7190c94e7911688503737a99db0154455354';

        $retrievedPasswd = $this->db_proxy->dbClass->authHandler->authSupportRetrieveHashedPassword($username);
        $this->assertEquals($expectedPasswd, $retrievedPasswd, $testName);
    }

    /**
     * Get Salt Test.
     *
     * @return void
     */
    public function getSalt_Test(): void
    {
        $this->dbProxySetupForAuth();

        $testName = "Salt retrieving";
        $username = 'user1';
        $retrievedSalt = $this->db_proxy->authSupportGetSalt($username);
        $this->assertEquals('54455354', $retrievedSalt, $testName);
    }

    /**
     * Store Retrieve Challenge Test.
     *
     * @return void
     */
    #[Test]
    public function storeRetrieveChallenge_Test(): void
    {
        $this->dbProxySetupForAuth();

//        $this->db_proxy->logger->clearLogs();

        $testName = "Generate Challenge and Retrieve it";
        $uid = 1;
        $challenge = IMUtil::generateChallenge();
        $this->db_proxy->dbClass->authHandler->authSupportStoreChallenge($uid, $challenge, "TEST");
        $retrieved = $this->db_proxy->dbClass->authHandler->authSupportRetrieveChallenge($uid, "TEST");

//        var_export($this->db_proxy->logger->getErrorMessages());
//        var_export($this->db_proxy->logger->getDebugMessages());

        $this->assertEquals($challenge, $retrieved, $testName);

        $challenge = IMUtil::generateChallenge();
        $this->db_proxy->dbClass->authHandler->authSupportStoreChallenge($uid, $challenge, "TEST");
        $retrieved = $this->db_proxy->dbClass->authHandler->authSupportRetrieveChallenge($uid, "TEST");
        $this->assertEquals($challenge, $retrieved, $testName);

        $challenge = IMUtil::generateChallenge();
        $this->db_proxy->dbClass->authHandler->authSupportStoreChallenge($uid, $challenge, "TEST");
        $retrieved = $this->db_proxy->dbClass->authHandler->authSupportRetrieveChallenge($uid, "TEST");
        $this->assertEquals($challenge, $retrieved, $testName);
    }

    /**
     * Get User Id From Email Test.
     *
     * @return void
     */
    #[Test]
    public function getUserIdFromEmail_Test(): void
    {
        $testName = "Test for the authSupportGetUserIdFromEmail method in AuthHandler.";
        $this->dbProxySetupForAuth();
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetUserIdFromEmail('user1@msyk.net');
        $this->assertEquals(1, $result, $testName);
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetUserIdFromEmail('user2@msyk.net');
        $this->assertEquals(2, $result, $testName);
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetUserIdFromEmail('user3@msyk.net');
        $this->assertEquals(3, $result, $testName);
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetUserIdFromEmail('user3');
        $this->assertEquals('', $result, $testName);
    }

    /**
     * Get User Id From Username Test.
     *
     * @return void
     */
    #[Test]
    public function getUserIdFromUsername_Test(): void
    {
        $testName = "Test for the authSupportGetUserIdFromUsername method in AuthHandler.";
        $this->dbProxySetupForAuth();
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetUserIdFromUsername('user1');
        $this->assertEquals(1, $result, $testName);
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetUserIdFromUsername('user2');
        $this->assertEquals(2, $result, $testName);
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetUserIdFromUsername('user3');
        $this->assertEquals(3, $result, $testName);
    }

    /**
     * Get Username From User Id Test.
     *
     * @return void
     */
    #[Test]
    public function getUsernameFromUserId_Test(): void
    {
        $testName = "Test for the authSupportGetUsernameFromUserId method in AuthHandler.";
        $this->dbProxySetupForAuth();
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetUsernameFromUserId(1);
        $this->assertEquals('user1', $result, $testName);
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetUsernameFromUserId(2);
        $this->assertEquals('user2', $result, $testName);
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetUsernameFromUserId(3);
        $this->assertEquals('user3', $result, $testName);
    }

    /**
     * Get Group Name From Group Id Test.
     *
     * @return void
     */
    #[Test]
    public function getGroupNameFromGroupId_Test(): void
    {
        $testName = "Test for the authSupportGetGroupNameFromGroupId method in AuthHandler.";
        $this->dbProxySetupForAuth();
        $result = $this->db_proxy->dbClass->authHandler->authSupportGetGroupNameFromGroupId(1);
        $this->assertEquals('group1', $result, $testName);
    }

    /**
     * Get Groups Of User Test.
     *
     * @return void
     */
    #[Test]
    function getGroupsOfUser_Test(): void
    {
        $this->dbProxySetupForAuth();

        $testName = "Resolve containing group";
        $groupArray = $this->db_proxy->dbClass->authHandler->authSupportGetGroupsOfUser('user1');
//        var_export($this->db_proxy->logger->getErrorMessages());
//        var_export($this->db_proxy->logger->getDebugMessages());
        $this->assertTrue(count($groupArray) > 0, $testName);
        $this->assertTrue(in_array("group1", $groupArray), $testName);
        $this->assertFalse(in_array("group2", $groupArray), $testName);
        $this->assertTrue(in_array("group3", $groupArray), $testName);
    }


    /**
     * Unify Username And Email Test.
     *
     * @return void
     */
    #[Test]
    public function unifyUsernameAndEmail_Test(): void
    {
        $testName = "Test for the authSupportUnifyUsernameAndEmail method in AuthHandler.";
        $this->dbProxySetupForAuth();
        $result = $this->db_proxy->dbClass->authHandler->authSupportUnifyUsernameAndEmail('user1');
        $this->assertEquals('user1', $result, $testName);
        $result = $this->db_proxy->dbClass->authHandler->authSupportUnifyUsernameAndEmail('user1@msyk.net');
        $this->assertEquals('user1', $result, $testName);

    }

    /**
     * Email From Unified Username Test.
     *
     * @return void
     */
    #[Test]
    public function emailFromUnifiedUsername_Test(): void
    {
        $testName = "Test for the authSupportEmailFromUnifiedUsername method in AuthHandler.";
        $this->dbProxySetupForAuth();
        $result = $this->db_proxy->dbClass->authHandler->authSupportEmailFromUnifiedUsername('user1');
        $this->assertEquals('user1@msyk.net', $result, $testName);
        $result = $this->db_proxy->dbClass->authHandler->authSupportEmailFromUnifiedUsername('dummy-user');
        $this->assertNull($result, $testName);
        $result = $this->db_proxy->dbClass->authHandler->authSupportEmailFromUnifiedUsername('xxxxxxx@msyk.net');
        $this->assertNull($result, $testName);
    }

    /**
     * Can Migrate SHA 256 Hash Test.
     *
     * @return void
     */
    #[Test]
    public function canMigrateSHA256Hash_Test(): void
    {
        $testName = "Test for the authSupportCanMigrateSHA256Hash method in AuthHandler.";
        $this->dbProxySetupForAuth();
        $result = $this->db_proxy->dbClass->authHandler->authSupportCanMigrateSHA256Hash();
        $this->assertTrue($result, $testName);
    }

    /**
     * Auth Fail Counting Test.
     *
     * @return void
     */
    #[Test]
    public function authFailCounting_Test(): void
    {

        $testName = "Test for the AuthFail class with AuthHandler.";
        $this->dbProxySetupForAuth();

//        Logger::getInstance()->clearLogs();

        $authFail = new AuthFailCount($this->db_proxy->dbClass->authHandler);
        $authFail->addFailRecord('127.0.0.1', 'user1');
        $authFail->addFailRecord('127.0.0.1', 'user2');
        $authFail->addFailRecord('127.0.0.1', 'user1');
        $authFail->addFailRecord('127.0.0.1', 'user2');

//        $sql = "SELECT * FROM authfail";
//        $result = $this->db_proxy->dbClass->link->query($sql);
//        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
//            echo str_replace("\n", "", var_export($row, true)). "\n";
//        }

        $result = $authFail->getFailCount('127.0.0.1', 'user1');
//        var_dump(Logger::getInstance()->getDebugMessages());
//        var_dump(Logger::getInstance()->getWarningMessages());
//        var_dump(Logger::getInstance()->getErrorMessages());
//        var_dump($result);
        $this->assertEquals(4, $result, $testName);
        $this->assertEquals(4, $authFail->getFailCount('127.0.0.1', 'user2'), $testName);
        $this->assertEquals(4, $authFail->getFailCount('127.0.0.1', null), $testName);

    }

}