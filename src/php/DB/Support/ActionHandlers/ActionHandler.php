<?php

namespace INTERMediator\DB\Support\ActionHandlers;

use Exception;
use INTERMediator\DB\Logger;
use INTERMediator\DB\Proxy;
use INTERMediator\FileUploader;
use INTERMediator\IMUtil;
use INTERMediator\Params;

/**
 * Abstract base class for visitor implementations in the Proxy authentication/authorization system.
 * Provides the visitor interface for authentication, authorization, data, and challenge operations.
 * Also provides service methods and protected properties for subclasses.
 */
abstract class ActionHandler
{
    /** Reference to the Proxy object, which is calling visitor methods.
     * @var Proxy
     */
    protected Proxy $proxy;

    /** ==== Constructor ====
     * Initializes the visitor with a reference to the Proxy object.
     * @param Proxy $proxy The Proxy object using this visitor.
     */
    public function __construct(Proxy $proxy)
    {
        $this->proxy = $proxy;
        Logger::getInstance()->setDebugMessage("Action handler class generated: " . get_class($this));
    }

    // Handler methods

    /** Visits the IsAuthAccessing operation.
     *
     * @return bool Result of the operation.
     */
    abstract public function isAuthAccessing(): bool;

    /** Determines whether authorization should be skipped for this handler.
     *
     * @return bool True if authorization should be skipped, false otherwise.
     */
    abstract public function isSkipAuthorization(): bool;

    /** Visits the CheckAuthentication operation.
     *
     * @return bool Result of the operation.
     */
    abstract public function checkAuthentication(): bool;

    /** Visits the CheckAuthorization operation.
     *
     * @return bool Result of the operation.
     */
    abstract public function checkAuthorization(): bool;

    /** Visits the DataOperation operation.
     *
     * @return void
     */
    abstract public function dataOperation(): void;

    /** Visits the HandleChallenge operation.
     *
     * @return void
     */
    abstract public function handleChallenge(): void;

    // ==== Service methods for the checkAuthentication method. ====

    /** Stored challenge string for authentication checks.
     * @var string|null
     */
    protected string|null $storedChallenge;

    /** Stored credential string for authentication checks.
     * @var string|null
     */
    protected string|null $storedCredential;

    /** Stored 2FA authentication string for authentication checks.
     * @var string|null
     */
    protected string|null $stored2FAuth;

    /** Prepares and validates authentication for the CheckAuthentication operation.
     *
     * @return bool True if preparation is successful, false otherwise.
     */
    protected function prepareCheckAuthentication(): bool
    {
        $proxy = $this->proxy;
        $authHandler = $proxy->dbClass->authHandler;
        $dbSettings = $proxy->dbSettings;
        $authDBHandler = $proxy->authDbClass->authHandler;

        [$uid, $proxy->signedUser, $proxy->hashedPassword]
            = $authHandler->authSupportUnifyUsernameAndEmailAndGetInfo($dbSettings->getCurrentUser());
        $dbSettings->setCurrentUser($proxy->signedUser);
        $authDBHandler->authSupportRemoveOutdatedChallenges();
        if (is_null($uid) || $uid <= 0) {
            Logger::getInstance()->setDebugMessage("[ActionHandler][prepareCheckAuthentication] user id couldn't get from " . $dbSettings->getCurrentUser());
            return false;
        }
        if ($dbSettings->getIsSAML() && !$authHandler->authSupportIsWithinSAMLLimit($uid)) {
            Logger::getInstance()->setDebugMessage("[ActionHandler][prepareCheckAuthentication] In case of SAML is active, it's over the limit length. " . $dbSettings->getCurrentUser());
            return false;
        }

        $falseHash = hash("sha256", uniqid("", true)); // for failing auth.
        $proxy->paramResponse ??= $falseHash;
        $proxy->paramResponse2m ??= $falseHash;
        $proxy->paramResponse2 ??= $falseHash;
        Logger::getInstance()->setDebugMessage("[ActionHandler][prepareCheckAuthentication] user={$proxy->signedUser},  uid={$uid},"
            . "paramResponse={$proxy->paramResponse}, paramResponse2m={$proxy->paramResponse2m}, "
            . "paramResponse2={$proxy->paramResponse2}, clientid={$proxy->clientId}", 2);

        $credential = $authDBHandler->authSupportRetrieveChallenge($uid, $proxy->clientId, true, "#");
        $this->storedChallenge = is_array($credential) ? $credential[0] : $credential;
        Logger::getInstance()->setDebugMessage(
            "[prepareCheckAuthentication] storedChallenge={$this->storedChallenge}", 2);

        $credential = $authDBHandler->authSupportRetrieveChallenge($uid, $proxy->clientId, true, "+");
        $this->storedCredential = is_array($credential) ? $credential[0] : $credential;
        Logger::getInstance()->setDebugMessage(
            "[ActionHandler][prepareCheckAuthentication] storedCredential={$this->storedCredential}", 2);

        if ($proxy->required2FA) {
            switch ($proxy->dbSettings->getMethod2FA()) {
                case 'testing':
                    $proxy->code2FA = $this->storedCredential ? substr($this->storedCredential, 48, $proxy->digitsOf2FACode) : "";
                case'email':  // Send mail containing 2FA code.
                    $proxy->code2FA = $this->storedCredential ? substr($this->storedCredential, 48, $proxy->digitsOf2FACode) : "";
                    break;
                case 'authenticator':
                default:
                    $proxy->code2FA = $proxy->PostData['code2FA'] ?? "";
                    break;
            }
            $this->storedCredential = $this->storedCredential ? substr($this->storedCredential, 0, 48) : "";
            $credential = $authDBHandler->authSupportRetrieveChallenge($uid, $proxy->clientId, true, "=");
            $this->stored2FAuth = is_array($credential) ? $credential[0] : $credential;
            Logger::getInstance()->setDebugMessage(
                "[ActionHandler][prepareCheckAuthentication] 2FA_email stored2FAuth={$this->stored2FAuth}", 2);
        }
        return true;
    }

    /** Performs common authentication checks for the CheckAuthentication operation.
     *
     * @return bool True if authentication is successful, false otherwise.
     */
    protected function checkAuthenticationCommon(): bool
    {
        $proxy = $this->proxy;
        Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthenticationCommon] authStoring={$proxy->authStoring} required2FA={$proxy->required2FA}.", 2);

        if (strlen($proxy->signedUser) === 0) // Parameters required
        { // No username
            Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthenticationCommon] Credential failed. No user info.", 2);
            $proxy->accessSetToNothing();  // Not Authenticated!
            return false;
        }

        switch ($proxy->authStoring) {
            case 'credential':
                if (strlen($proxy->credential) === 0) // Parameters required
                { // No username or password
                    Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthenticationCommon] Credential failed. No credential.", 2);
                    $proxy->accessSetToNothing();  // Not Authenticated!
                    return false;
                }
                $referingCredential = $proxy->generateCredential(
                    $this->storedCredential, $proxy->clientId, $proxy->hashedPassword);
                Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthenticationCommon] credential={$proxy->credential} "
                    . "storedChallenge={$this->storedChallenge} clientId={$proxy->clientId} hashedPassword={$proxy->hashedPassword}", 2);
                if (hash_equals($proxy->credential, $referingCredential)) {
                    if ($proxy->required2FA) {
                        $userName = $proxy->dbSettings->getCurrentUser();
                        [, , $email, , $secret] = $proxy->dbClass->authHandler->getLoginUserInfo($userName);
                        $has2FASetting = ($proxy->dbSettings->getMethod2FA() === 'email') ? !!$email : !!$secret;
                        $has2FASetting = ($proxy->dbSettings->getMethod2FA() === 'testing') ? true : $has2FASetting;
                        if (!$proxy->dbSettings->getIsPassThrough2FA() || $has2FASetting) {
                            if ($proxy->credential2FA === $proxy->generateCredential(
                                    $this->stored2FAuth, $proxy->clientId, $proxy->hashedPassword)) {
                                Logger::getInstance()->setDebugMessage(
                                    "[checkAuthenticationCommon] Credential + 2FA_{$proxy->dbSettings->getMethod2FA()} passed.", 2);
                                return true;
                            }
                        } else {
                            Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthenticationCommon] Credential passed + 2FA_{$proxy->dbSettings->getMethod2FA()} through.", 2);
                            return true;
                        }
                    } else {
                        Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthenticationCommon] Credential passed.", 2);
                        return true;
                    }
                }
                break;
            case 'session-storage':
                if (strlen($proxy->paramResponse) === 0 && strlen($proxy->paramResponse2m) === 0 && strlen($proxy->paramResponse2) === 0) { // password hash on
                    Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthenticationCommon] Credential failed. No parameters.", 2);
                    $proxy->accessSetToNothing();  // Not Authenticated!
                    return false;
                }
                return $this->sessionStorageCheckAuth();
        }
        Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthenticationCommon] Credential failed.", 2);
        return false;
    }

    /** Performs authorization checks for the CheckAuthorization operation.
     * @return bool True if authorization is successful, false otherwise.
     */
    protected function checkAuthorizationImpl(): bool
    {
        $proxy = $this->proxy;
        $authHandler = $proxy->dbClass->authHandler;
        $dbSettings = $proxy->dbSettings;
        $authorizedGroups = $authHandler->getAuthorizedGroups($proxy->access);
        $authorizedUsers = $authHandler->getAuthorizedUsers($proxy->access);

        if ((count($authorizedUsers) === 0 && count($authorizedGroups) === 0)) { // No user and group settings.
            Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthorization] return true", 2);
            return true;
        } else {
            $belongGroups = $authHandler->authSupportGetGroupsOfUser($proxy->signedUser);

            Logger::getInstance()->setDebugMessage(str_replace("\n", "",
                ("[ActionHandler][checkAuthorization] contextName={$dbSettings->getDataSourceName()}/access={$proxy->access}/"
                    . "signedUser={$proxy->signedUser}"
                    . " belongGroups=" . var_export($belongGroups, true))
                . "/authorizedUsers=" . var_export($authorizedUsers, true)
                . "/authorizedGroups=" . var_export($authorizedGroups, true)
            ), 2);

            if (in_array($proxy->signedUser, $authorizedUsers)) {
                Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthorization] return true", 2);
                return true;
            } else {
                if (count($authorizedGroups) > 0 && count(array_intersect($belongGroups, $authorizedGroups)) != 0) {
                    Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthorization] return true", 2);
                    return true;
                }
            }
        }
        Logger::getInstance()->setDebugMessage("[ActionHandler][checkAuthorization] return false", 2);
        return false;
    }

    /** Performs session storage authentication checks.
     * @return bool True if authentication is successful, false otherwise.
     */
    protected function sessionStorageCheckAuth(): bool
    {
        $proxy = $this->proxy;
        $hmacValue = ($proxy->hashedPassword && $this->storedChallenge)
            ? hash_hmac('sha256', $proxy->hashedPassword, $this->storedChallenge) : 'no-value';
        $hmacValue2m = ($proxy->hashedPassword && $this->storedChallenge)
            ? hash_hmac('sha256', $proxy->hashedPassword, $this->storedChallenge) : 'no-value';
        Logger::getInstance()->setDebugMessage(
            "[ActionHandler][sessionStorageCheckAuth] hashedPassword={$proxy->hashedPassword}/hmac_value={$hmacValue}", 2);
        if (strlen($proxy->hashedPassword) > 0) {
            if (hash_equals($proxy->paramResponse, $hmacValue)) {
                Logger::getInstance()->setDebugMessage("[ActionHandler][sessionStorageCheckAuth] sha1 hash used.", 2);
                if ($proxy->migrateSHA1to2) {
                    $salt = strval(hex2bin(substr($proxy->hashedPassword, -8)));
                    $hashedPw = IMUtil::convertHashedPassword(
                        $proxy->hashedPassword, $proxy->passwordHash, true, $salt);
                    $proxy->dbClass->authHandler->authSupportChangePassword($proxy->signedUser, $hashedPw);
                }
                return true;
            } else if (hash_equals($proxy->paramResponse2m ?? '', $hmacValue2m)) {
                Logger::getInstance()->setDebugMessage("[ActionHandler][sessionStorageCheckAuth] sha2 hash from sha1 hash used.", 2);
                return true;
            } else if (hash_equals($proxy->paramResponse2 ?? '', $hmacValue)) {
                Logger::getInstance()->setDebugMessage("[ActionHandler][sessionStorageCheckAuth] sha2 hash used.", 2);
                return true;
            } else {
                Logger::getInstance()->setDebugMessage("[ActionHandler][sessionStorageCheckAuth] Built-in authorization fail.", 2);
            }
        }
        return false;
    }

// ==== Service methods for the dataOperation method. ====

    /** Creates or replaces data in the database.
     * @param string $access The access type (create or replace).
     * @return void
     * @throws Exception
     */
    protected function CreateReplaceImpl(string $access): void
    {
        Logger::getInstance()->setDebugMessage("[ActionHandler][processingRequest] start create processing", 2);
        $proxy = $this->proxy;
        $dbSettings = $proxy->dbSettings;

        $tableInfo = $dbSettings->getDataSourceTargetArray();
        $attachedFields = $dbSettings->getAttachedFields();
        if (!$proxy->ignoreFiles && isset($attachedFields) && $attachedFields[0] === '_im_csv_upload') {
            Logger::getInstance()->setDebugMessage("CSV File importing operation gets stated.", 2);
            $uploadFiles = $dbSettings->getAttachedFiles($tableInfo['name']);
            if ($uploadFiles && count($tableInfo) > 0) {
                $fileUploader = new FileUploader();
                if (IMUtil::guessFileUploadError()) {
                    $fileUploader->processingAsError(
                        $dbSettings->getDataSource(),
                        $dbSettings->getOptions(),
                        $dbSettings->getDbSpec(), 2,
                        $dbSettings->getDataSourceName(), true);
                } else {
                    $fileUploader->processingWithParameters(
                        $dbSettings->getDataSource(),
                        $dbSettings->getOptions(),
                        $dbSettings->getDbSpec(),
                        intval(Logger::getInstance()->getDebugLevel()),
                        $tableInfo['name'], $tableInfo['key'], null,
                        $dbSettings->getAttachedFields(), $uploadFiles, true
                    );
                    $proxy->outputOfProcessing['dbresult'] = $fileUploader->dbresult;
                }
            }
        } else {
            if ($proxy->checkValidation()) {
                $uploadFiles = $dbSettings->getAttachedFiles($tableInfo['name']);
                if ($proxy->ignoreFiles || !$uploadFiles || count($tableInfo) < 1) { // No attached file.
                    $result = $proxy->createInDB($access === 'replace');
                    $proxy->outputOfProcessing['newRecordKeyValue'] = $result;
                    $proxy->outputOfProcessing['dbresult'] = $proxy->getUpdatedRecord();
                } else { // Some files are attached.
                    $fileUploader = new FileUploader();
                    if (IMUtil::guessFileUploadError()) { // Detect file upload error.
                        $fileUploader->processingAsError(
                            $dbSettings->getDataSource(),
                            $dbSettings->getOptions(),
                            $dbSettings->getDbSpec(), 2,
                            $dbSettings->getDataSourceName(), true);
                    } else { // No file upload error.
                        $dbresult = [];
                        $result = $proxy->createInDB($access == 'replace');
                        $proxy->outputOfProcessing['newRecordKeyValue'] = $result;
                        $counter = 0;
                        foreach ($uploadFiles as $oneFile) {
                            $dbresult[] = $proxy->getUpdatedRecord()[0];
                            if ($result) {
                                $fileUploader->processingWithParameters(
                                    $dbSettings->getDataSource(),
                                    $dbSettings->getOptions(),
                                    $dbSettings->getDbSpec(),
                                    intval(Logger::getInstance()->getDebugLevel()),
                                    $tableInfo['name'], $tableInfo['key'], $result,
                                    [$attachedFields[$counter]], [$oneFile], true
                                );
                            }
                            $proxy->outputOfProcessing['dbresult'] = $dbresult;
                            $counter += 1;
                        }
                    }
                }
            } else {
                Logger::getInstance()->setErrorMessage("Invalid data. Any validation rule was violated.");
            }
        }
    }

// ==== Service methods for the handleChallenge method. ====

    /** Handles the default challenge response.
     * @return void
     */
    protected function defaultHandleChallenge(): void
    {
        $proxy = $this->proxy;
        Logger::getInstance()->setDebugMessage("[ActionHandler][handleChallenge] access={$proxy->access}, succeed={$proxy->authSucceed}", 2);

        if ($proxy->signedUser) {
            $userSalt = $proxy->authSupportGetSalt($proxy->signedUser);
            $proxy->generatedClientID = IMUtil::generateClientId('', $proxy->passwordHash);
            $challenge = $this->generateAndSaveChallenge($proxy->signedUser, $proxy->generatedClientID, "#");
            $proxy->outputOfProcessing['challenge'] = "{$challenge}{$userSalt}";
            if ($proxy->authSucceed) {
                $challenge = $this->generateAndSaveChallenge($proxy->signedUser, $proxy->generatedClientID, "+");
                if (!$proxy->hashedPassword) {
                    $proxy->hashedPassword = $proxy->dbClass->authHandler->authSupportRetrieveHashedPassword($proxy->signedUser);
                }
                if ($proxy->authStoring == 'credential') {
                    $this->setCookieOfChallenge('_im_credential_token',
                        $challenge, $proxy->generatedClientID, $proxy->hashedPassword ?? "");
                }
                if ($proxy->required2FA) { // 2FA final step
                    $challenge = $this->generateAndSaveChallenge($proxy->signedUser, $proxy->generatedClientID, "=");
                    $this->setCookieOfChallenge('_im_credential_2FA', $challenge, $proxy->generatedClientID, $proxy->hashedPassword ?? "");
                }
            }
        }
        if (!$proxy->authSucceed) {
            $this->clearAuthenticationCookies();
        }
    }

    /** Generates and saves a challenge for the given user and client ID.
     * @param null|string $user The user ID.
     * @param string $clientID The client ID.
     * @param string $prefix The prefix for the challenge.
     * @param string $suffix The suffix for the challenge.
     * @param string $challenge The challenge which is already generated.
     * @return string The generated challenge.
     */
    public function generateAndSaveChallenge(string|null $user, string $clientID, string $prefix, string $suffix = "", string $challenge = ""): string
    {
        $proxy = $this->proxy;
        if (!$challenge) {
            $challenge = IMUtil::generateChallenge();
        }
        $proxy->saveChallenge($user, $challenge . $suffix, $clientID, $prefix);
        Logger::getInstance()->setDebugMessage("[ActionHandler][generateAndSaveChallenge] challenge = {$prefix}{$challenge}{$suffix}", 2);
        return $challenge;
    }

    /** Sets a cookie for the given challenge.
     * @param string $key The cookie key.
     * @param string $challenge The challenge value.
     * @param string $generatedClientID The client ID.
     * @param string $hashedPassword The hashed password.
     * @return void
     */
    protected function setCookieOfChallenge(string $key, string $challenge, string $generatedClientID, string $hashedPassword): void
    {
        Logger::getInstance()->setDebugMessage("[ActionHandler][setCookieOfChallenge] key={$key} value{$challenge}/{$generatedClientID}/{$hashedPassword}", 2);
        $proxy = $this->proxy;
        $dbSettings = $proxy->dbSettings;
        setcookie($key, $proxy->generateCredential($challenge, $generatedClientID, $hashedPassword),
            ['expires' => time() + $dbSettings->getAuthenticationItem('authexpired'), 'path' => '/',
                'domain' => $proxy->credentialCookieDomain, 'secure' => IMUtil::isSecureCookie(), 'httponly' => true, 'samesite' => 'Strict']);
    }

    /** Clears authentication cookies.
     * @return void
     */
    protected function clearAuthenticationCookies(): void
    {
        setcookie("_im_credential_token", "",
            ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Strict']); // Should be removed.
        setcookie("_im_credential_2FA", "",
            ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Strict']); // Should be removed.
    }
}
