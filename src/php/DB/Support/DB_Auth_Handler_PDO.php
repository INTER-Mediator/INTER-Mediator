<?php
/**
 * INTER-Mediator
 * Copyright (c) INTER-Mediator Directive Committee (http://inter-mediator.org)
 * This project started at the end of 2009 by Masayuki Nii msyk@msyk.net.
 *
 * INTER-Mediator is supplied under MIT License.
 * Please see the full license for details:
 * https://github.com/INTER-Mediator/INTER-Mediator/blob/master/dist-docs/License.txt
 *
 * @copyright     Copyright (c) INTER-Mediator Directive Committee (http://inter-mediator.org)
 * @link          https://inter-mediator.com/
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace INTERMediator\DB\Support;

use DateInterval;
use DateTime;
use Exception;
use INTERMediator\DB\PDO;
use INTERMediator\IMUtil;
use INTERMediator\Params;

/**
 * Handles authentication support for PDO-based databases.
 * Implements challenge/response, password management, and authorization using PDO as backend.
 * Extends DB_Auth_Common and provides PDO-specific logic.
 */
class DB_Auth_Handler_PDO extends DB_Auth_Common
{
    /** PDO database handler instance.
     * @var PDO
     */
    protected PDO $pdoDB;

    /** Constructor.
     * @param PDO $parent Parent PDO instance.
     */
    public function __construct(PDO $parent)
    {
        parent::__construct($parent);
        $this->pdoDB = $parent;
    }

    /** Stores a challenge for authentication.
     * @param string|null|int $uid User ID.
     * @param string $challenge Challenge string.
     * @param string $clientId Client ID.
     * @param string $prefix Prefix for the challenge.
     * @param bool $alwaysInsert Always insert a new challenge, even if one exists.
     * @return void
     * Using 'issuedhash'.
     */
    public function authSupportStoreChallenge(string|null|int $uid,
                                              string          $challenge,
                                              string          $clientId,
                                              string          $prefix = "",
                                              bool            $alwaysInsert = false): void
    {
        $this->logger->setDebugMessage("[authSupportStoreChallenge] $uid, $challenge, $clientId");

        $hashTable = $this->dbSettings->getHashTable();
        if (is_null($hashTable)) {
            return;
        }
        if ($uid < 1) {
            $uid = 0;
        }
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return;
        }
        $expSeconds = $prefix === "" ? $this->dbSettings->getExpiringSeconds() :
            ($prefix === "#" ? $this->dbSettings->getExpiringSeconds() :
                ($prefix === "+" ? $this->dbSettings->getExpiringSeconds() :
                    ($prefix === "=" ? $this->dbSettings->getExpiringSeconds2FA() :
                        $this->dbSettings->getExpiringSeconds())));
        // Calculating expiring date and time.
        $expiringDT = IMUtil::currentDTString(-$expSeconds);
        if ($alwaysInsert) {
            $didUpdate = false;
        } else {
            // Retrieving issuedhash records that are same user_id and clientID.
            $sql = "SELECT id FROM {$hashTable} WHERE user_id={$uid} AND clienthost={$this->pdoDB->link->quote($clientId)}";
            $result = $this->pdoDB->link->query($sql);
            if (!$result) {
                $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
                return;
            }
            $this->logger->setDebugMessage("[authSupportStoreChallenge] {$sql}");
            // Checking wheather here are any records that are same user_id and ClientID
            $didUpdate = false;
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                // if it exists, updateging the record with hash and expired fields.
                if (substr($row['hash'] ?? "", 0, 1) === $prefix) {
                    $didUpdate = true;
                    $sql = "{$this->pdoDB->handler->sqlUPDATECommand()}{$hashTable}"
                        . " SET hash={$this->pdoDB->link->quote($challenge)}"
                        . ",expired={$this->pdoDB->link->quote($expiringDT)}"
                        . " WHERE id={$row['id']}";
                    $result = $this->pdoDB->link->query($sql);
                    if ($result === false) {
                        $this->pdoDB->errorMessageStore('Error in UPDATE:' . $sql);
                    } else {
                        $this->logger->setDebugMessage("[authSupportStoreChallenge] {$sql}");
                    }
                }
            }
        }
        if (!$didUpdate) { // If here is no record with user_id and clientID, it creates with parameters.
            $tableRef = "{$hashTable} (user_id, clienthost, hash, expired)";
            $setClause = "VALUES ({$uid},{$this->pdoDB->link->quote($clientId)},"
                . "{$this->pdoDB->link->quote($prefix.$challenge)},{$this->pdoDB->link->quote($expiringDT)})";
            $sql = $this->pdoDB->handler->sqlINSERTCommand($tableRef, $setClause);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                $this->pdoDB->errorMessageStore('ERROR in CREATE:' . $sql);
            } else {
                $this->logger->setDebugMessage("[authSupportStoreChallenge] {$sql}");
            }
        }
    }

    /** Checks a media token for authentication.
     * @param string $uid User ID.
     * @return string|null Media token or null if not found.
     * Using 'issuedhash'.
     * @throws Exception
     */
    public function authSupportCheckMediaToken(string $uid): string|null
    {
        $this->logger->setDebugMessage("[authSupportCheckMediaToken] {$uid}", 2);

        $hashTable = $this->dbSettings->getHashTable();
        if (is_null($hashTable)) {
            return null;
        }
        if ($uid < 0) {
            $uid = 0;
        }
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return null;
        }
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}id,hash,expired FROM {$hashTable} "
            . "WHERE user_id={$uid} and clienthost={$this->pdoDB->link->quote('_im_media')}";
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[authSupportCheckMediaToken] {$sql}");
        $justNow = new DateTime();
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if ((new DateTime($row['expired']))->diff($justNow)->invert != 1) { // Judge timeout.
                return null;
            }
            return $row['hash'];
        }
        return null;
    }

    /**
     * Retrieves a challenge for authentication.
     * @param null|string|int $uid User ID.
     * @param string $clientId Client ID.
     * @param bool $isDelete Delete the challenge after retrieval.
     * @param string $prefix Prefix for the challenge.
     * @param bool $isMulti Retrieve multiple challenges.
     * @return null|string|array<array-key, mixed> Challenge string or null if not found.
    Using 'issuedhash'.
     * @throws Exception
     */
    public function authSupportRetrieveChallenge(null|string|int $uid,
                                                 string          $clientId,
                                                 bool            $isDelete = true,
                                                 string          $prefix = "",
                                                 bool            $isMulti = false): null|string|array
    {
        $hashTable = $this->dbSettings->getHashTable();
        if (is_null($hashTable)) {
            return null;
        }
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return null;
        }
        if ($uid) {
            $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}id,user_id,hash,expired FROM {$hashTable}"
                . " WHERE user_id={$this->pdoDB->link->quote(strval($uid))} AND clienthost={$this->pdoDB->link->quote($clientId)}"
                . ($prefix === "" ? "" : " AND hash like '{$prefix}%'")
                . " ORDER BY expired DESC";
        } else {
            $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}id,user_id,hash,expired FROM {$hashTable}"
                . " WHERE clienthost={$this->pdoDB->link->quote($clientId)}"
                . ($prefix === "" ? "" : " AND hash like '{$prefix}%'")
                . " ORDER BY expired DESC";
        }
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[authSupportRetrieveChallenge] {$sql}");
        $justNow = new DateTime();
        $hashValue = '';
        $userId = '';
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if ($isDelete) {
                $sql = "delete from {$hashTable} where id={$row['id']}";
                $result = $this->pdoDB->link->query($sql);
                if ($result === false) {
                    $this->pdoDB->errorMessageStore('ERROR in DELETE:' . $sql);
                    return null;
                }
                $this->logger->setDebugMessage("[authSupportRetrieveChallenge] {$sql}");
            }
            if ((new DateTime($row['expired']))->diff($justNow)->invert != 1) { // Judge timeout.
                if (!$isMulti) {
                    return null;
                }
                continue;
            }
            if ($isMulti && strlen($hashValue) > 0) {
                $hashValue .= "\n";
                $userId .= "\n";
            }
            $hashValue .= $prefix === "" ? $row['hash'] : substr($row['hash'], strlen($prefix));
            $userId .= $row['user_id'];
            $this->logger->setDebugMessage("[authSupportRetrieveChallenge] returns hash value: {$hashValue}");
            if (!$isMulti) {
                return $uid ? $hashValue : [$hashValue, $userId];
            }
        }
        return $uid ? $hashValue : [$hashValue, $userId];
    }

    /** Removes outdated challenges.
     * @return bool True if successful, false otherwise.
     * Using 'issuedhash'.
     */
    public function authSupportRemoveOutdatedChallenges(): bool
    {
        $hashTable = $this->dbSettings->getHashTable();
        if (is_null($hashTable)) {
            return false;
        }

        //*******
//        $sql = "{$this->pdoDB->handler->sqlSelectCommand()} * FROM {$hashTable}";
//        $result = $this->pdoDB->link->query($sql);
//        $r = [];
//        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
//            $r[] = var_export($row, true);
//        }
//        $this->logger->setDebugMessage("[authSupportRemoveOutdatedChallenges] " . var_export($r, true));
        //*******

        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return false;
        }
        $currentDTStr = $this->pdoDB->link->quote(IMUtil::currentDTString());
        $sql = "{$this->pdoDB->handler->sqlDELETECommand()}{$hashTable}"
            . " WHERE clienthost IS NOT NULL AND expired < {$currentDTStr}";
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in DELETE:' . $sql);
            return false;
        }
        $this->logger->setDebugMessage("[authSupportRemoveOutdatedChallenges] {$sql}");

        return true;
    }

    /** Handles OAuth user authentication.
     * @param array<string, string> $keyValues Key-value pairs for user authentication.
     * @return bool|null True if user is created, false if user is reused, null on error.
     */
    public function authSupportOAuthUserHandling(array $keyValues): bool|null
    {
        $userTable = $this->dbSettings->getUserTable();
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            $this->pdoDB->errorMessageStore("PDO class can't set up a connection.");
            return false;
        }

        $user_id = $this->authSupportGetUserIdFromUsername($keyValues["username"]);
        $this->logger->setDebugMessage(
            "[authSupportOAuthUserHandling] start with user id=" . $user_id . " from " . $keyValues["username"]);
        // $currentDTFormat = $this->pdoDB->link->quote(IMUtil::currentDTString());
        $keys = []; // array("limitdt");
        $values = []; // array($currentDTFormat);
        $updates = []; // array("limitdt=" . $currentDTFormat);
        foreach ($keyValues as $key => $value) {
            $keys[] = $key;
            $values[] = $this->pdoDB->link->quote($value);
            $updates[] = "$key=" . $this->pdoDB->link->quote($value);
        }
        if ($user_id > 0) {
            $returnValue = false;
            $sql = "{$this->pdoDB->handler->sqlUPDATECommand()}{$userTable} SET " . implode(",", $updates)
                . " WHERE id=" . $user_id;
        } else {
            $returnValue = true;
            $sql = $this->pdoDB->handler->sqlINSERTCommand(
                "{$userTable} (" . implode(",", $keys) . ")",
                "VALUES (" . implode(",", $values) . ")");
        }
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore("[authSupportOAuthUserHandling] {$sql}");
            return $returnValue;
        }
        $this->logger->setDebugMessage("[authSupportOAuthUserHandling] {$sql}");
        return $returnValue;
    }

    /** Retrieves a hashed password for a user.
     * @param string $username Username.
     * @return string|null Hashed password or null if not found.
     * Using 'authuser'.
     */
    public function authSupportRetrieveHashedPassword(string $username): string|null
    {
        $signedUser = $this->authSupportUnifyUsernameAndEmail($username);
        if (is_null($signedUser)) {
            $signedUser = "";
        }

        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable)) {
            return null;
        }

        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return null;
        }
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}hashedpasswd FROM {$userTable} WHERE username = "
            . $this->pdoDB->link->quote($signedUser);
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore("[authSupportRetrieveHashedPassword] Failed: {$sql}");
            return null;
        }
        $this->logger->setDebugMessage("[authSupportRetrieveHashedPassword] {$sql}");
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $limitSeconds = $this->dbSettings->getSAMLExpiringSeconds();
            if (isset($row['limitdt']) && IMUtil::secondsFromNow($row['limitdt']) < $limitSeconds) {
                $this->logger->setDebugMessage("[authSupportRetrieveHashedPassword] returns null");
                return null;
            }
            $this->logger->setDebugMessage("[authSupportRetrieveHashedPassword] {$row['hashedpasswd']}");
            return $row['hashedpasswd'];
        }
        $this->logger->setDebugMessage("[authSupportRetrieveHashedPassword] returns null");
        return null;
    }

    /**
     * Creates a new user.
     * @param string $username Username.
     * @param string $hashedpassword Hashed password.
     * @param bool $isSAML SAML authentication flag.
     * @param string|null $ldapPassword LDAP password.
     * @param array<array-key, mixed>|null $attrs Additional attributes.
     * @return bool True if successful, false otherwise.
    Using 'authuser'.
     */
    public function authSupportCreateUser(string  $username, string $hashedpassword, bool $isSAML = false,
                                          string|null $ldapPassword = null, array|null $attrs = null): bool
    {
        $this->logger->setDebugMessage("[authSupportCreateUser] username ={$username}, isSAML ={$isSAML}", 2);

        $userTable = $this->dbSettings->getUserTable();
        if ($isSAML !== true) {
            if ($this->authSupportRetrieveHashedPassword($username)) {
                $this->logger->setErrorMessage('User Already exist: ' . $username);
                return false;
            }
            if (!$this->pdoDB->setupConnection()) { //Establish the connection
                return false;
            }
            $fieldArray = ['username', 'hashedpasswd'];
            $valueArray = [$username, $hashedpassword];
            if (is_array($attrs)) {
                foreach ($attrs as $field => $value) {
                    if (!in_array($field, $fieldArray)) {
                        $fieldArray[] = $field;
                        $valueArray[] = $value;
                    }
                }
            }
            $tableRef = "{$userTable} (" . implode(',', $fieldArray) . ")";
            $setArray = implode(',', array_map(function ($e) {
                return $this->pdoDB->link->quote($e);
            }, $valueArray));
            $sql = $this->pdoDB->handler->sqlINSERTCommand($tableRef, "VALUES({$setArray})");
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                $this->pdoDB->errorMessageStore('Insert:' . $sql);
                return false;
            }
            $this->logger->setDebugMessage("[authSupportCreateUser] {$sql}");
        } else {
            $user_id = -1;
            $timeUp = false;
            $hpw = null;
            if (!$this->pdoDB->setupConnection()) { //Establish the connection
                return false;
            }

            $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}* FROM {$userTable} WHERE username = "
                . $this->pdoDB->link->quote($username);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
                return false;
            }
            $this->logger->setDebugMessage(
                "[authSupportCreateUser - SAML] {$sql}, SAML expiring ={$this->dbSettings->getSAMLExpiringSeconds()}");
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                if (isset($row['limitdt'])) {
                    if (time() - strtotime($row['limitdt']) > $this->dbSettings->getSAMLExpiringSeconds()) {
                        $this->logger->setDebugMessage("[authSupportCreateUser - SAML] Over Limit Datetime.");
                        $timeUp = true;
                        $hpw = $row['hashedpasswd'];
                        $this->logger->setDebugMessage("[authSupportCreateUser - SAML] Detect hashedpasswd ={$hpw}");
                    }
                }
                $user_id = $row['id'];
                $this->logger->setDebugMessage("[authSupportCreateUser - SAML] Detect user id ={$user_id}");
            }
            $currentDTFormat = IMUtil::currentDTString();
            if ($user_id > 0) {
                $setClause = "limitdt = " . $this->pdoDB->link->quote($currentDTFormat);
                //if ($timeUp) {
                $hexSalt = substr($hpw, -8, 8);
                $prevPwHash = sha1($ldapPassword . hex2bin($hexSalt)) . $hexSalt;
                if ($prevPwHash != $hpw) {
                    $setClause .= ",hashedpasswd = " . $this->pdoDB->link->quote($hashedpassword);
                }
                //}
                $sql = "{$this->pdoDB->handler->sqlUPDATECommand()}{$userTable} SET {$setClause} WHERE id = {$user_id}";
                $result = $this->pdoDB->link->query($sql);
                $this->logger->setDebugMessage("[authSupportCreateUser - SAML] {$sql}");
                if ($result === false) {
                    $this->pdoDB->errorMessageStore('Update:' . $sql);
                    return false;
                }
                if ($timeUp) {
                    $this->logger->setDebugMessage("LDAP cached account time over, but it's updated.");
                    return true; // This case should be handled as succeed.
                }
            } else {
                $fieldArray = ['username', 'hashedpasswd', 'limitdt'];
                $valueArray = [$username, $hashedpassword, $currentDTFormat];
                if (is_array($attrs)) {
                    foreach ($attrs as $field => $value) {
                        if (!in_array($field, $fieldArray)) {
                            $fieldArray[] = $field;
                            $valueArray[] = $value;
                        }
                    }
                }
                $tableRef = "{$userTable} (" . implode(',', $fieldArray) . ")";
                $setArray = implode(',', array_map(function ($e) {
                    return $this->pdoDB->link->quote($e);
                }, $valueArray));
                $sql = $this->pdoDB->handler->sqlINSERTCommand($tableRef, "VALUES({$setArray})");
                $result = $this->pdoDB->link->query($sql);
                if ($result === false) {
                    $this->pdoDB->errorMessageStore('Insert:' . $sql);
                    return false;
                }
                $this->logger->setDebugMessage("[authSupportCreateUser - SAML] {$sql}");
            }
        }
        return true;
    }

    /** Changes a user's password.
     * @param string $username Username.
     * @param string $hashednewpassword New hashed password.
     * @return bool True if successful, false otherwise.
     * Using 'authuser'.
     */
    public function authSupportChangePassword(string $username, string $hashednewpassword): bool
    {
        $signedUser = $this->authSupportUnifyUsernameAndEmail($username);
        if (is_null($signedUser)) {
            $signedUser = "";
        }

        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable)) {
            return false;
        }
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return false;
        }
        $sql = "{$this->pdoDB->handler->sqlUPDATECommand()}{$userTable} SET hashedpasswd = "
            . $this->pdoDB->link->quote($hashednewpassword)
            . " WHERE username = " . $this->pdoDB->link->quote($signedUser);
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('Update:' . $sql);
            return false;
        }
        $this->logger->setDebugMessage("[authSupportChangePassword] {$sql}");
        if (Params::getParameterValue('inactivatingOnFails', false) > 0) {
            $this->authSupportSetInactive($signedUser, false);
        }
        return true;
    }

    /** Gets a user ID from a username.
     * @param string $username Username.
     * @return string User ID.
     */
    public function authTableGetUserIdFromUsername(string $username): string
    {
        return $this->privateGetUserIdFromUsername($username, false) ?? "";
    }

    /** Gets a user ID from a username.
     * @param string|null $username Username.
     * @return string|null User ID or null if not found.
     */
    public function authSupportGetUserIdFromUsername(string|null $username): string|null
    {
        return $this->privateGetUserIdFromUsername($username, true);
    }

    /** Gets a user ID from a username.
     * @param string|null $username Username.
     * @param bool $isCheckLimit Check limit flag.
     * @return string|null User ID or null if not found.
     */
    private function privateGetUserIdFromUsername(string|null $username, bool $isCheckLimit): string|null
    {
        $this->logger->setDebugMessage("[privateGetUserIdFromUsername]username ={$username}", 2);

        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable) || is_null($username) || !$this->pdoDB->setupConnection()) {
            return null;
        }
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}* FROM {$userTable} WHERE username = "
            . $this->pdoDB->link->quote($username);
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[privateGetUserIdFromUsername] {$sql}");
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if (!$isCheckLimit || is_null($row['limitdt'])) {
                return $row['id'];
            }
            if (time() - strtotime($row['limitdt']) <= $this->dbSettings->getSAMLExpiringSeconds()) {
                return $row['id'];
            }
        }
        return null;
    }

    /** Gets a group name from a group ID.
     * @param string|int $groupid Group ID.
     * @return string|null Group name or null if not found.
     * Using 'authgroup'.
     */
    public function authSupportGetGroupNameFromGroupId(string|int $groupid): string|null
    {
        $groupTable = $this->dbSettings->getGroupTable();
        if (is_null($groupTable) || !$this->pdoDB->setupConnection()) {
            return null;
        }
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}groupname FROM {$groupTable} WHERE id = "
            . $this->pdoDB->link->quote(strval($groupid));
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[authSupportGetGroupNameFromGroupId] {$sql}");
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            return $row['groupname'];
        }
        return null;
    }

    /**
     * Gets groups for a user.
     * @param string|null $user User ID or username.
     * @return array<array-key, mixed> Groups for the user.
    Using 'authcor'.
     */
    public function authSupportGetGroupsOfUser(string|null $user): array
    {
        return $this->privateGetGroupsOfUser($user, false);
    }

    /**
     * Gets groups for a user.
     * @param string $user User ID or username.
     * @return array<array-key, mixed>|null Groups for the user or null if not found.
     */
    public function authTableGetGroupsOfUser(string $user): array|null
    {
        return $this->privateGetGroupsOfUser($user, false);
    }

    /**
     * Gets groups for a user.
     * @param string|null $user User ID or username.
     * @param bool $isCheckLimit Check limit flag.
     * @return array<array-key, mixed>|null Groups for the user or null if not found.
     */
    private function privateGetGroupsOfUser(string|null $user, bool $isCheckLimit): array|null
    {
        $corrTable = $this->dbSettings->getCorrTable();
        if (is_null($corrTable)) {
            return array();
        }

        $userid = $this->privateGetUserIdFromUsername($user, $isCheckLimit);
        if (is_null($userid) && $this->dbSettings->getEmailAsAccount()) {
            $userid = $this->authSupportGetUserIdFromEmail($user);
        }

        $this->logger->setDebugMessage("[authSupportGetGroupsOfUser]user ={$user}, userid ={$userid}");

        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return null;
        }
        $this->firstLevel = true;
        $this->belongGroups = array();
        $this->resolveGroup($userid);

        $candidateGroups = array();
        foreach ($this->belongGroups as $groupid) {
            if ($groupid) {
                $candidateGroups[] = $this->authSupportGetGroupNameFromGroupId($groupid);
            }
        }
        if (count($candidateGroups) === 0) {
            $defaultGroup = Params::getParameterValue("defaultGroupName", false);
            if ($defaultGroup) {
                $candidateGroups = [$defaultGroup];
            }
        }
        return $candidateGroups;
    }

    /**
     * @var array<array-key, mixed>
     */
    private array $belongGroups;
    /** @var bool
     */
    private bool $firstLevel;

    /** Resolves a group.
     * @param string|null $groupid Group ID.
     * @return void
     * Using 'authcor'.
     */
    private function resolveGroup(string|null $groupid): void
    {
        if (!$groupid) {
            return;
        }
        $corrTable = $this->dbSettings->getCorrTable();

        if ($this->firstLevel) {
            $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}* FROM {$corrTable} WHERE user_id = "
                . $this->pdoDB->link->quote($groupid) . " ORDER BY id";
            $this->firstLevel = false;
        } else {
            $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}* FROM {$corrTable} WHERE group_id = "
                . $this->pdoDB->link->quote($groupid) . " ORDER BY id";
            //    $this->belongGroups[] = $groupid;
        }
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->logger->setDebugMessage('ERROR in SELECT:' . $sql);
            return;
        }
        $this->logger->setDebugMessage("[resolveGroup] {$sql}");
        if ($result->columnCount() === 0) {
            return;
        }
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if (!in_array($row['dest_group_id'], $this->belongGroups)) {
                $this->belongGroups[] = $row['dest_group_id'];
                $this->resolveGroup($row['dest_group_id']);
            }
        }
    }

    /**
     * Checks media privileges.
     * @param string $tableName Table name.
     * @param string $targeting Targeting type.
     * @param string $userField User field.
     * @param string $user User ID or username.
     * @param string $keyField Key field.
     * @param string $keyValue Key value.
     * @return array<array-key, mixed>|null Media privileges or null if not found.
    Using any table.
     * @throws Exception
     */
    public function authSupportCheckMediaPrivilege(
        string $tableName, string $targeting, string $userField, string $user, string $keyField, string $keyValue): array|null
    {
        if (strlen($user) === 0) {
            return null;
        }
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return null;
        }

        $user = $this->authSupportUnifyUsernameAndEmail($user);
        switch ($targeting) {
            case  'field_user':
                $queryClause = "{$userField}=" . $this->pdoDB->link->quote($user)
                    . " AND {$keyField}=" . $this->pdoDB->link->quote($keyValue);
                break;
            case  'field_group':
                $belongGroups = $this->authSupportGetGroupsOfUser($user);
                $groupCriteria = array();
                foreach ($belongGroups as $oneGroup) {
                    $groupCriteria[] = "{$userField}=" . $this->pdoDB->link->quote($oneGroup);
                }
                if (count($groupCriteria) === 0) {
                    $queryClause = 'FALSE';
                } else {
                    $queryClause = "(" . implode(' OR ', $groupCriteria) . ")"
                        . " AND {$keyField}=" . $this->pdoDB->link->quote($keyValue);
                }
                break;
            default: // 'context_auth' or 'no_auth'
                throw new Exception('Unexpected authSupportCheckMediaPrivilege method usage.');
        }
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}* FROM {$tableName} WHERE {$queryClause}";
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore("[authSupportCheckMediaPrivilege] {$sql}");
            return null;
        }
        $this->logger->setDebugMessage("[authSupportCheckMediaPrivilege] {$sql}");
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            return $row;
        }
        return null;
    }

    /**
     * @var array<array-key, mixed>
     */
    private array $userCache = []; // Cache for authSupportGetUserIdFromEmail method.

    /** Gets a user ID from an email.
     * @param string $email Email.
     * @return string|null User ID or null if not found.
     * Using 'authuser'.
     */
    public function authSupportGetUserIdFromEmail(string $email): string|null
    {
        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable) || !$email || !$this->pdoDB->setupConnection()) {
            return null;
        }
        if (isset($this->userCache[$email])) {
            return $this->userCache[$email];
        }
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}id FROM {$userTable} WHERE email = "
            . $this->pdoDB->link->quote($email);
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[authSupportGetUserIdFromEmail] {$sql}");
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $this->userCache[$email] = $row['id'];
            return $row['id'];
        }
        return null;
    }

    /** Gets a username from a user ID.
     * @param string|int $userid User ID.
     * @return string|null Username or null if not found.
     * Using 'authuser'.
     */
    public function authSupportGetUsernameFromUserId(string|int $userid): string|null
    {
        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable) || !$userid || !$this->pdoDB->setupConnection()) {
            return null;
        }
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}username FROM {$userTable} WHERE id = "
            . $this->pdoDB->link->quote(strval($userid));
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[authSupportGetUsernameFromUserId] {$sql}");
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            return $row['username'];
        }
        return null;
    }

    /** Unifies a username and email.
     * @param string|null $username Username.
     * @return string|null Unified username or null if not found.
     * Using 'authuser'.
     */
    public function authSupportUnifyUsernameAndEmail(string|null $username): string|null
    {
        if (!$username) {
            return null;
        }
        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable) || !$this->pdoDB->setupConnection()) {
            return null;
        }

        if (!$this->dbSettings->getEmailAsAccount()) { // In case of $this->dbSettings->getEmailAsAccount() is false
            $sql = $this->pdoDB->handler->sqlSELECTCommand() . " username FROM {$userTable} WHERE username = "
                . $this->pdoDB->link->quote($username);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
                return null;
            }
            $this->logger->setDebugMessage("[authSupportUnifyUsernameAndEmail] {$sql}");
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                return $row['username'];
            }
            return null;
        }
        // In case of $this->dbSettings->getEmailAsAccount() is true
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}username,email FROM {$userTable} WHERE username = " .
            $this->pdoDB->link->quote($username) . " or email = " . $this->pdoDB->link->quote($username);
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[authSupportUnifyUsernameAndEmail] {$sql}");
        $usernameCandidate = '';
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if ($row['username'] === $username) {
                $usernameCandidate = $username;
            }
            if ($row['email'] === $username) {
                $usernameCandidate = $row['username'];
            }
        }
        return $usernameCandidate;
    }

    /** Gets an email from a unified username.
     * @param string|null $username Unified username.
     * @return string|null Email or null if not found.
     * Using 'authuser'.
     */
    public function authSupportEmailFromUnifiedUsername(string|null $username): string|null
    {
        if (!$username) {
            return null;
        }
        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable) || !$this->pdoDB->setupConnection()) {
            return null;
        }
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}email FROM {$userTable} WHERE username = " .
            $this->pdoDB->link->quote($username);
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[authSupportEmailFromUnifiedUsername] {$sql}");
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            return $row['email'];
        }
        return null;
    }

    /** Stores an issued hash for password reset.
     * @param string $userid User ID.
     * @param string $clienthost Client host.
     * @param string $hash Hash.
     * @return bool True if successful, false otherwise.
     * Using 'issuedhash'.
     */
    public function authSupportStoreIssuedHashForResetPassword(string $userid, string $clienthost, string $hash): bool
    {
        $hashTable = $this->dbSettings->getHashTable();
        if (is_null($hashTable)) {
            return false;
        }
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return false;
        }
        $currentDTFormat = IMUtil::currentDTString();
        $tableRef = "{$hashTable} (hash,expired,clienthost,user_id)";
        $setArray = implode(',', array_map(function ($e) {
            return $this->pdoDB->link->quote($e);
        }, [$hash, $currentDTFormat, $clienthost, $userid]));
        $sql = $this->pdoDB->handler->sqlINSERTCommand($tableRef, "VALUES({$setArray})");
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('Insert:' . $sql);
            return false;
        }
        $this->logger->setDebugMessage("[authSupportStoreIssuedHashForResetPassword] {$sql}");
        return true;
    }

    /** Checks an issued hash for password reset.
     * @param string $userid User ID.
     * @param string $randdata Random data.
     * @param string $hash Hash.
     * @return bool True if successful, false otherwise.
     * Using 'issuedhash'.
     */
    public function authSupportCheckIssuedHashForResetPassword(string $userid, string $randdata, string $hash): bool
    {
        $hashTable = $this->dbSettings->getHashTable();
        if (is_null($hashTable)) {
            return false;
        }
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return false;
        }
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}id,hash,expired FROM {$hashTable} WHERE"
            . " user_id = " . $this->pdoDB->link->quote($userid)
            . " and clienthost = " . $this->pdoDB->link->quote($randdata);
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return false;
        }
        $this->logger->setDebugMessage("[authSupportCheckIssuedHashForResetPassword] {$sql}");
        $isResult = false;
        $deleteIds = [];
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $hashValue = $row['hash'];
            if (IMUtil::secondsFromNow($row['expired']) > Params::getParameterValue('limitPwChangeSecond', 3600)) {
                $deleteIds[]=$row['id'];
            } else if (hash_equals($hash, $hashValue)) {
                $isResult = true;
                $deleteIds[]=$row['id'];
            }
        }
        // Delete valid credential to prevent other reset requests.
        foreach($deleteIds as $id) {
            $sql = "{$this->pdoDB->handler->sqlDELETECommand()}{$hashTable} WHERE id = " . intval($id);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                $this->pdoDB->errorMessageStore('ERROR in DELETE:' . $sql);
            }
        }
        return $isResult;
    }

    /** Starts user enrollment.
     * @param string $userid User ID.
     * @param string $hash Hash.
     * @return bool True if successful, false otherwise.
     */
    public function authSupportUserEnrollmentStart(string $userid, string $hash): bool
    {
        $hashTable = $this->dbSettings->getHashTable();
        if (is_null($hashTable)) {
            return false;
        }
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return false;
        }
        $currentDTFormat = IMUtil::currentDTString();
        $tableRef = "{$hashTable} (hash,expired,user_id)";
        $setArray = implode(',', array_map(function ($e) {
            return $this->pdoDB->link->quote($e);
        }, [$hash, $currentDTFormat, $userid]));
        $sql = $this->pdoDB->handler->sqlINSERTCommand($tableRef, "VALUES({$setArray})");
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in INSERT:' . $sql);
            return false;
        }
        $this->logger->setDebugMessage("[authSupportUserEnrollmentStart] {$sql}");
        return true;
    }

    /** Gets the enrolling user.
     * @param string $hash Hash.
     * @return string|null Enrolling user ID or null if not found.
     */
    public function authSupportUserEnrollmentEnrollingUser(string $hash): string|null
    {
        $hashTable = $this->dbSettings->getHashTable();
        if (is_null($hashTable)) {
            return null;
        }
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return null;
        }

        $currentDTFormat = IMUtil::currentDTString(Params::getParameterValue('limitEnrollSecond', 3600));
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}user_id FROM {$hashTable} WHERE hash = "
            . $this->pdoDB->link->quote($hash) .
            " and clienthost IS NULL and expired > " . $this->pdoDB->link->quote($currentDTFormat);
        $resultHash = $this->pdoDB->link->query($sql);
        if ($resultHash === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[authSupportUserEnrollmentEnrollingUser] {$sql}");
        foreach ($resultHash->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $userID = $row['user_id'];
            if ($userID < 1) {
                return null;
            }
            return $userID;
        }
        return null;
    }

    /** Activates a user.
     * @param string $userID User ID.
     * @param string|null $password Password.
     * @param string|null $rawPWField Raw password field.
     * @param string|null $rawPW Raw password.
     * @return string|null Activated user ID or null if not found.
     */
    public function authSupportUserEnrollmentActivateUser(
        string $userID, string|null $password, string|null $rawPWField, string|null $rawPW): string|null
    {
        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable)) {
            return null;
        }
        $hashTable = $this->dbSettings->getHashTable();
        if (is_null($hashTable)) {
            return null;
        }

        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return null;
        }
        if ($rawPWField) {
            $sql = "{$this->pdoDB->handler->sqlUPDATECommand()}{$userTable} SET hashedpasswd = "
                . $this->pdoDB->link->quote($password) . "," . $rawPWField . " = " . $this->pdoDB->link->quote($rawPW)
                . " WHERE id = " . $this->pdoDB->link->quote($userID);
        } else {
            $sql = "{$this->pdoDB->handler->sqlUPDATECommand()}{$userTable} SET hashedpasswd = "
                . $this->pdoDB->link->quote($password) . " WHERE id = " . $this->pdoDB->link->quote($userID);
        }
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('Update:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[authSupportUserEnrollmentActivateUser] {$sql}");

        $sql = "{$this->pdoDB->handler->sqlDELETECommand()}{$hashTable} "
            . " WHERE user_id = " . $this->pdoDB->link->quote($userID);
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('Delete:' . $sql);
            return null;
        }
        $this->logger->setDebugMessage("[authSupportUserEnrollmentActivateUser] {$sql}");

        return $userID;
    }

    /** Checks if a user is within the SAML limit.
     * @param string $userID User ID.
     * @return bool True if within the limit, false otherwise.
     */
    public function authSupportIsWithinSAMLLimit(string $userID): bool
    {
        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable)) {
            return false;
        }
        if (!$this->pdoDB->setupConnection()) { //Establish the connection
            return false;
        }
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}* FROM {$userTable} WHERE id = " . $userID;
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return false;
        }
        $this->logger->setDebugMessage("[authSupportIsWithinSAMLLimit] {$sql}");
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $this->logger->setDebugMessage("[authSupportIsWithinSAMLLimit] " . var_export($row, true));
            $this->logger->setDebugMessage("[authSupportIsWithinSAMLLimit] "
                . "ldapLimit ={$this->dbSettings->getSAMLExpiringSeconds()}");
            if (isset($row['limitdt'])) {
                if (time() - strtotime($row['limitdt']) > $this->dbSettings->getSAMLExpiringSeconds()) {
                    $this->logger->setDebugMessage("[authSupportIsWithinSAMLLimit] returns false ");
                    return false;
                } else {
                    $this->logger->setDebugMessage("[authSupportIsWithinSAMLLimit] returns true ");
                    return true;
                }
            } else {
                $this->logger->setDebugMessage("[authSupportIsWithinSAMLLimit] returns true for limitdt is null");
                return true;
            }
        }
        return false;
    }

    /** Checks if SHA256 hash migration is possible.
     * @return bool True if possible, false otherwise.
     * Using 'authuser', 'issuedhash'.
     */
    public function authSupportCanMigrateSHA256Hash(): bool // authuser, issuedhash
    {
        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable)) {
            return false;
        }
        $hashTable = $this->dbSettings->getHashTable();
        if (is_null($hashTable)) {
            return false;
        }
        $messages = $this->pdoDB->handler->authSupportCanMigrateSHA256Hash($userTable, $hashTable);
        if (count($messages) > 0) {
            $this->logger->setErrorMessages($messages);
            return false;
        }
        return true;
    }

    /**
     * Unifies a username and email and gets user information.
     * @param null|string $userID User ID or username.
     * @return array<array-key, mixed> User information.
     */
    public function authSupportUnifyUsernameAndEmailAndGetInfo(string|null $userID): array
    {
        if (!$userID) {
            return [null, null, null];
        }
        $userTable = $this->dbSettings->getUserTable();
        if (is_null($userTable) || !$this->pdoDB->setupConnection()) {
            return [null, null, null];
        }

        if (!$this->dbSettings->getEmailAsAccount()) { // In the case of $this->dbSettings->getEmailAsAccount() is false
            $sql = $this->pdoDB->handler->sqlSELECTCommand() . " id,username,hashedpasswd FROM {$userTable} WHERE username = "
                . $this->pdoDB->link->quote($userID);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
                return [null, null, null];
            }
            $this->logger->setDebugMessage("[authSupportUnifyUsernameAndEmail] {$sql}");
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                return [$row['id'], $row['username'], $row['hashedpasswd']];
            }
            return [null, null, null];
        }
        // In the case of $this->dbSettings->getEmailAsAccount() is true
        $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}id,username,email,hashedpasswd FROM {$userTable} WHERE username = " .
            $this->pdoDB->link->quote($userID) . " or email = " . $this->pdoDB->link->quote($userID);
        $result = $this->pdoDB->link->query($sql);
        if ($result === false) {
            $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
            return [null, null, null];
        }
        $this->logger->setDebugMessage("[authSupportUnifyUsernameAndEmail] {$sql}");
        $usernameCandidate = '';
        foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            if ($row['username'] === $userID) {
                $usernameCandidate = $userID;
            }
            if ($row['email'] === $userID) {
                $usernameCandidate = $row['username'];
            }
            return [$row['id'], $usernameCandidate, $row['hashedpasswd']];
        }
        return [null, null, null];
    }

    /**
     * Retrieves login user information from the authuser table.
     * @param string $userID User ID or username.
     * @return array<array-key, mixed> [user ID, real name, email, public key, secret]
     * @throws Exception If the user table is not configured, connection fails, or multiple/no users are found.
     */
    public function getLoginUserInfo(string $userID): array
    {
        try {
            if (!$userID) {
                throw new Exception("Invalid user ID: {$userID}");
            }
            $userTable = $this->dbSettings->getUserTable();
            if (is_null($userTable) || !$this->pdoDB->setupConnection()) {
                throw new Exception("Usertable setting up failed.");
            }
            $user = $this->authSupportUnifyUsernameAndEmail($userID);
            $sql = $this->pdoDB->handler->sqlSELECTCommand() . " * FROM {$userTable} WHERE username = "
                . $this->pdoDB->link->quote($user) . " LIMIT 10000 OFFSET 0";
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                throw new Exception("ERROR in SELECT: {$sql}");
            }
            $this->logger->setDebugMessage("[getLoginUserInfo] {$sql}");
            $counter = 0;
            $returnValue = null;
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $returnValue = [$row['id'], $row['realname'] ?? '', $row['email'] ?? '', $row['pubkey'] ?? '', $row['secret'] ?? '',];
                $counter++;
            }
            if ($counter === 0) {
                throw new Exception("No Information Detected for the Log-in User {$userID}: {$sql}");
            } else if ($counter > 1) {
                throw new Exception("Multiple Users Detected for the Log-in User {$userID}: {$sql}");
            }
            return $returnValue;
        } catch (\Exception $e) {
            $this->pdoDB->errorMessageStore("[getLoginUserInfo] ERROR: {$e->getMessage()}");
        }
        return ['', '', '', '', ''];
    }

    /** Stores a public key and its credential ID for a user in the authuser table.
     * @param string $uid The user ID.
     * @param string $publicKey The public key to store.
     * @param string $publicKeyCredentialId The credential ID associated with the public key.
     * @return void
     * @throws Exception If the user ID is invalid, the public key or credential ID is empty, the user table is not configured, or the user record is not found.
     */
    public function authSupportStorePublicKey(string $uid, string $publicKey, string $publicKeyCredentialId): void
    {
        try {
            if (!$uid) {
                throw new Exception("Invalid user ID: {$uid}");
            }
            if (!$publicKey) {
                throw new Exception("The public key is empty.");
            }
            if (!$publicKeyCredentialId) {
                throw new Exception("The credential ID of the public key is empty.");
            }
            $userTable = $this->dbSettings->getUserTable();
            if (is_null($userTable) || !$this->pdoDB->setupConnection()) {
                throw new Exception("Usertable setting up failed.");
            }
            $sql = $this->pdoDB->handler->sqlSELECTCommand() . " id FROM {$userTable} WHERE id = "
                . $this->pdoDB->link->quote($uid);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                throw new Exception("ERROR in SELECT: {$sql}");
            }
            $counter = 0;
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $counter++;
            }
            if ($counter === 0) {
                throw new Exception("No user record for {$uid}: {$sql}");
            } else if ($counter > 1) {
                throw new Exception("Multiple Users Detected from the authuser table {$uid}: {$sql}");
            }
            $sql = "{$this->pdoDB->handler->sqlUPDATECommand()}{$userTable} SET "
                . "publicKey = " . $this->pdoDB->link->quote($publicKey)
                . ", publicKeyCredentialId = " . $this->pdoDB->link->quote($publicKeyCredentialId)
                . " WHERE id = " . $this->pdoDB->link->quote($uid);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                throw new Exception("ERROR in SELECT: {$sql}");
            }
            $this->logger->setDebugMessage("[authSupportStorePublicKey] {$sql}");
        } catch (\Exception $e) {
            $this->pdoDB->errorMessageStore("[authSupportStorePublicKey] ERROR: {$e->getMessage()}");
        }
    }

    /** Removes the public key and credential ID for a user from the authuser table.
     * @param string $uid The user ID.
     * @return void
     * @throws Exception If the user ID is invalid, the user table is not configured, or the user record is not found.
     */
    public function authSupportRemovePublicKey(string $uid): void
    {
        try {
            if (!$uid) {
                throw new Exception("Invalid user ID: {$uid}");
            }
            $userTable = $this->dbSettings->getUserTable();
            if (is_null($userTable) || !$this->pdoDB->setupConnection()) {
                throw new Exception("Usertable setting up failed.");
            }
            $sql = $this->pdoDB->handler->sqlSELECTCommand() . " id FROM {$userTable} WHERE id = "
                . $this->pdoDB->link->quote($uid);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                throw new Exception("ERROR in SELECT: {$sql}");
            }
            $counter = 0;
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $counter++;
            }
            if ($counter === 0) {
                throw new Exception("No user record for {$uid}: {$sql}");
            } else if ($counter > 1) {
                throw new Exception("Multiple Users Detected from the authuser table {$uid}: {$sql}");
            }
            $sql = "{$this->pdoDB->handler->sqlUPDATECommand()}{$userTable} "
                . "SET publicKey = NULL, publicKeyCredentialId = NULL "
                . "WHERE id = " . $this->pdoDB->link->quote($uid);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                throw new Exception("ERROR in SELECT: {$sql}");
            }
            $this->logger->setDebugMessage("[authSupportRemovePublicKey] {$sql}");
        } catch (\Exception $e) {
            $this->pdoDB->errorMessageStore("[authSupportRemovePublicKey] ERROR: {$e->getMessage()}");
        }
    }

    /**
     * Retrieves user information from the authuser table by public key credential ID.
     * @param string $pkid The public key credential ID.
     * @return array<array-key, mixed> Array of user information, or empty array if not found.
     * @throws Exception If the public key ID is invalid, the user table is not configured, or multiple users are found.
     */
    public function authSupportUserInfoFromPublickeyId(string $pkid): array
    {
        try {
            if (!$pkid) {
                throw new Exception("Invalid Public Key ID: {$pkid}");
            }
            $userTable = $this->dbSettings->getUserTable();
            if (is_null($userTable) || !$this->pdoDB->setupConnection()) {
                throw new Exception("Usertable setting up failed.");
            }
            $sql = $this->pdoDB->handler->sqlSELECTCommand() . " id,username,realname,hashedpasswd,publicKey "
                . "FROM {$userTable} WHERE publicKeyCredentialId = " . $this->pdoDB->link->quote($pkid);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                throw new Exception("ERROR in SELECT: {$sql}");
            }
            $counter = 0;
            $resultRow = [];
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $resultRow = $row;
                $counter++;
            }
            if ($counter === 0) {
                return [];
            } else if ($counter > 1) {
                throw new Exception("Multiple Users Detected from the authuser table {$pkid}: {$sql}");
            }
            $this->logger->setDebugMessage("[authSupportUserInfoFromPublickeyId] {$sql}");
            return $resultRow;
        } catch (\Exception $e) {
            $this->pdoDB->errorMessageStore("[getLoginUserInfo] ERROR: {$e->getMessage()}");
        }
        return [];
    }

    /** Stores or clears the 2FA secret for a user in the authuser table.
     * @param string $uid The user ID.
     * @param string|null $secret The 2FA secret to store, or null to clear it.
     * @return void
     * @throws Exception If the user ID is invalid, the user table is not configured, or the user record is not found.
     */
    public function authSupportStore2FASecret(string $uid, string|null $secret): void
    {
        try {
            if (!$uid) {
                throw new Exception("Invalid user ID: {$uid}");
            }
            $userTable = $this->dbSettings->getUserTable();
            if (is_null($userTable) || !$this->pdoDB->setupConnection()) {
                throw new Exception("Usertable setting up failed.");
            }
            $sql = $this->pdoDB->handler->sqlSELECTCommand() . " id FROM {$userTable} WHERE id = "
                . $this->pdoDB->link->quote($uid);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                throw new Exception("ERROR in SELECT: {$sql}");
            }
            $counter = 0;
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $counter++;
            }
            if ($counter === 0) {
                throw new Exception("No user record for {$uid}: {$sql}");
            } else if ($counter > 1) {
                throw new Exception("Multiple Users Detected from the authuser table {$uid}: {$sql}");
            }
            $sql = "{$this->pdoDB->handler->sqlUPDATECommand()}{$userTable}"
                . " SET secret = " . ($secret ? $this->pdoDB->link->quote($secret) : "NULL")
                . " WHERE id = " . $this->pdoDB->link->quote($uid);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                throw new Exception("ERROR in Update: {$sql}");
            }
            $this->logger->setDebugMessage("[authSupportStore2FASecret] {$sql}");
        } catch (\Exception $e) {
            $this->pdoDB->errorMessageStore("[authSupportStore2FASecret] ERROR: {$e->getMessage()}");
        }

    }

    /** Counts authentication failures within a specified time period from the authfail table.
     * @param string $ip The client IP address.
     * @param string|null $username The username, or null to count all failures for the IP.
     * @param int $seconds The time period in seconds to look back.
     * @return int The number of authentication failures within the period.
     * @throws Exception If the database connection fails or the query errors.
     */
    public function authSupportCheckAuthFailCount(string $ip, string|null $username, int $seconds): int
    {
        $counter = 0;
        $failTable = "authfail";
        try {
            if (!$this->pdoDB->setupConnection()) {
                throw new Exception("authfail table setting up failed.");
            }
            $periodBefore = (new DateTime())->modify("-{$seconds} seconds")->format('Y-m-d H:i:s');
            $sql = $this->pdoDB->handler->sqlSELECTCommand() . " COUNT(*) AS count FROM {$failTable}"
                . " WHERE dt >= " . $this->pdoDB->link->quote($periodBefore)
                . " AND ip = " . $this->pdoDB->link->quote($ip);
            if (!is_null($username)) {
                $sql .= " AND username = " . $this->pdoDB->link->quote($username);
            }
            $result = $this->pdoDB->link->query($sql);
            $this->logger->setDebugMessage("[authSupportCheckAuthFailCount] {$sql}");
            if ($result === false) {
                throw new Exception("ERROR in SELECT: {$sql}");
            }
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $counter = $row['count'];
            }
            $this->logger->setDebugMessage("[authSupportCheckAuthFailCount] counter = {$counter}");
        } catch (\Exception $e) {
            $this->pdoDB->errorMessageStore("[authSupportCheckAuthFailCount] ERROR: {$e->getMessage()}");
        }
        return $counter;
    }

    /** Records an authentication failure in the authfail table and removes outdated entries older than one day.
     * @param string $ip The client IP address.
     * @param string $username The username that failed authentication.
     * @return void
     * @throws Exception If the database connection fails or the query errors.
     */
    public function authSupportAddAuthFail(string $ip, string $username): void
    {
        $failTable = "authfail";
        try {
            if (!$this->pdoDB->setupConnection()) {
                throw new Exception("authfail table setting up failed.");
            }
            $oneDayBefore = (new DateTime())->sub(new DateInterval('P1D'))->format('Y-m-d H:i:s');
            $sql = "{$this->pdoDB->handler->sqlDELETECommand()}{$failTable} "
                . " WHERE dt <= " . $this->pdoDB->link->quote($oneDayBefore);
            $result = $this->pdoDB->link->query($sql);
            $this->logger->setDebugMessage("[authSupportAddAuthFail] {$sql}");
            if ($result === false) {
                throw new Exception("ERROR in DELETE: {$sql}");
            }
            $tableRef = "{$failTable} (ip, username)";
            $setClause = "VALUES ({$this->pdoDB->link->quote($ip)},{$this->pdoDB->link->quote($username)})";
            $sql = $this->pdoDB->handler->sqlINSERTCommand($tableRef, $setClause);
            $result = $this->pdoDB->link->query($sql);
            $this->logger->setDebugMessage("[authSupportAddAuthFail] {$sql}", 2);
            if ($result === false) {
                throw new Exception("ERROR in INSERT: {$sql}");
            }
        } catch (\Exception $e) {
            $this->pdoDB->errorMessageStore("[authSupportAddAuthFail] ERROR: {$e->getMessage()}");
        }
    }

    /** Checks if a user is marked as inactive in the authuser table.
     * @param string $uid The user ID.
     * @return bool True if the user is inactive, false otherwise.
     * @throws Exception If the user table is not configured, the database connection fails, or the query errors.
     */
    public function authSupportIsInactive(string $uid): bool
    {
        $returnValue = false;
        try {
            $authUser = $this->authSupportUnifyUsernameAndEmail($uid) ?? "";
            $userTable = $this->dbSettings->getUserTable();
            if (is_null($userTable)) {
                throw new Exception("ERROR in no user table.");
            }
            if (!$this->pdoDB->setupConnection()) { //Establish the connection
                throw new Exception("authuser table setting up failed.");
            }
            $sql = "{$this->pdoDB->handler->sqlSELECTCommand()}inactive FROM {$userTable} WHERE username = "
                . $this->pdoDB->link->quote($authUser);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                $this->pdoDB->errorMessageStore('ERROR in SELECT:' . $sql);
                throw new Exception('ERROR in SELECT:' . $sql);
            }
            $this->logger->setDebugMessage("[authSupportIsInactive] {$sql}", 2);
            foreach ($result->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $returnValue = boolval($row['inactive']);
            }
        } catch (\Exception $e) {
            $this->pdoDB->errorMessageStore("[authSupportIsInactive] ERROR: {$e->getMessage()}");
        }
        $this->logger->setDebugMessage("[authSupportIsInactive] returns {$returnValue}", 2);
        return $returnValue;
    }

    /** Sets the inactive status for a user in the authuser table.
     * @param string $uid The user ID.
     * @param bool $value The inactive status to set.
     * @return void
     * @throws Exception If the user table is not configured, the database connection fails, or the query errors.
     */
    public function authSupportSetInactive(string $uid, bool $value): void
    {
        try {
            $authUser = $this->authSupportUnifyUsernameAndEmail($uid) ?? "";
            $userTable = $this->dbSettings->getUserTable();
            if (is_null($userTable)) {
                throw new Exception("ERROR in no user table.");
            }
            if (!$this->pdoDB->setupConnection()) { //Establish the connection
                throw new Exception("authuser table setting up failed.");
            }
            $userId = $this->authTableGetUserIdFromUsername($authUser);
            $sql = "{$this->pdoDB->handler->sqlUpdateCommand()}{$userTable}"
                . " SET inactive = " . ($value ? "TRUE" : "FALSE")
                . " WHERE id = " . intval($userId);
            $result = $this->pdoDB->link->query($sql);
            if ($result === false) {
                $this->pdoDB->errorMessageStore('ERROR in UPDATE:' . $sql);
                throw new Exception('ERROR in UPDATE:' . $sql);
            }
            $this->logger->setDebugMessage("[authSupportSetInactive] {$sql}", 2);
        } catch (\Exception $e) {
            $this->pdoDB->errorMessageStore("[authSupportSetInactive] ERROR: {$e->getMessage()}");
        }

    }
}
