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

/* Database connection (PDO or FileMaker_DataAPI)
 * =================== */
$dbClass = 'PDO';

// Common settings for FileMaker_DataAPI and PDO:
$dbUser = 'web';
$dbPassword = 'password';
//$dbPassword = 'Profile|IM|test_db|db_password';
/*
For using profile to hide the password, the file '~/.im/credentials' has the contents like this:
-----------------------
[test_db]
db_password = password
*/

// FileMaker_DataAPI are aware of below:
$dbServer = '10.211.61.3'; //'127.0.0.1'; //
$dbPort = '80';
//$dbDataType = 'FMPro12';
$dbDatabase = 'TestDB';
$dbProtocol = 'HTTP';
$certVerifying = false;

// PDO is aware of below:
$dbDSN = 'mysql:host=127.0.0.1;dbname=test_db;charset=utf8mb4';
$dbOption = array();

/* Schema Automatic Generating
 * ===================
 */
// In the case of MySQL, the following account is convenient for generating schema.
//$dbUser = 'root';
//$dbPassword = '';
//$dbDSN = 'mysql:host=127.0.0.1;dbname=test_db2;charset=utf8mb4';
//$dbDSN = 'pgsql:host=localhost;port=5432;dbname=test_db4';
// The generated db user is going to replace below.
//$dbUser = 'webuser';
//$dbPassword = '<Bhc)"){3*e3o:cYdhN-';

//$dbUser = 'webuser';
//$dbPassword = 'l{OVBu":DoX#D,+\hu*S';

//$activateGenerator = true;
//$generatorUser = $dbUser;
//$generatorPassword = $dbPassword;
//$generatorOptions = [
//    'default-type' => "TEXT",
//    'pk-type' => 'INT NOT NULL AUTO_INCREMENT PRIMARY KEY',
//    'fk-type' => 'INT',
//    'datetime-suffix' => '_dt',
//    'date-suffix' => '_date',
//    'time-suffix' => '_time',
//    'int-suffix' => '_int',
//    'double-suffix' => '_double',
//    'text-suffix' => '_text',
//    'datetime-prefix' => 'dt_',
//    'date-prefix' => 'date_',
//    'time-prefix' => 'time_',
//    'int-prefix' => 'int_',
//    'double-prefix' => 'double_',
//    'text-prefix' => 'text_',
//    'dummy-table' => 'dummy'
//];

/* Security
 * ===================
 * For putting sensitive information outside the repository, Profile is one of the solutions.
 * You can specify the path to an arbitrary place to store the profile file.
 */
//$profileRoot = "path to profile's root directory.";

/* Please change the value of $webServerName. FQDN or domain name of your web server for protecting CSRF
 * Example:
 *  $webServerName = array('www.inter-mediator.com');
 *  $webServerName = array('inter-mediator.com', 'example.jp');
 */
$webServerName = array('');

/* Customize the X-Frame-Options header
 *
 * Possible values are "SAMEORIGIN", "DENY", "ALLOW-FROM <uri>" or ""
 * For "" string; the X-Frame-Options header won't be included in headers.
 * If you don't specify the $xFrameOptions variable, the header will be included
 * with the value "SAMEORIGIN".
 */
$xFrameOptions = "SAMEORIGIN";

/* Customize the Content-Security-Policy header
 *
 * The Content-Security-Policy header is set to the value of the $contentSecurityPolicy variable.
 * If this variable is not specified or is an empty string, the Content-Security-Policy header will not be included.
 * See below for more information about the Content-Security-Policy header.
 */
//$contentSecurityPolicy = "default-src 'self';";

/* Append the Access-Control-Allow-Origin header
 * This header will be appended for another server url than the origin.
 */
//$accessControlAllowOrigin = "http://localhost:9000";

/* Browser Compatibility Check:
 * ===================
 * The list of User Agents, it's a wonderful site!
 * http://www.openspc2.org/userAgent/
 */
$browserCompatibility = array(
    'Chrome' => '1+',
    'Edge' => '12+', // Edge/12.0(Microsoft Edge 20)
    'Firefox' => '2+',
    'Opera' => '1+',
    'Safari' => '4+',
    //'Safari'=>array('Mac'=>'4+','Win'=>'4+'), // Sample for dividing with OS
    'WebKit' => '1+',
);

/* Messaging Settings
 * =================== */
// If you want to specify the smtp server info, set them below.
//$sendMailSMTP = array(
//    'server' => 'msyk.sakura.ne.jp',
//    'port' => '587',
//    'username' => 'user2@msyk.net',
//    'password' => 'xxxxx',
//);
// $waitAfterMail = 20; // Wait after send email with smtp server. Unit is Millisecond.

// Sending email features compatibility with INTER-Mediator v5 unless the 'template-context' key isn't specified.
//$sendMailCompatibilityMode = false; // default is false (Until Ver.9 the default value was true.)

// Error/Warning/Debug messages can write to the PHP's error log. The default values are false
//$errorMessageLogging = false;
//$warningMessageLogging = true; // All messages are going to write error log.
//$debugMessageLogging = 'INTERMediator\DB'; // Messages from a specified namespace are going to write an error log.

// Slack posting token and channel. You must create the Slack App permitting 'chat:write:bot' and generate an OAuth2 token.
//$slackParameters = [
//    "token" => 'xoxp-XXXXXXXXXXX-XXXXXXXXXXX-XXXXXXXXXXXX-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
//    "channel" => 'message-posting-test',
//];

/* Authorization
 * =================== */
$authStoring = 'credential'; // 'session-storage' or 'credential' or 'passkey'
$authExpired = 3600;
$authRealm = 'INTER-Mediator_Samples';
//$passwordHash = '2';  // '2m' supports SHA-256 and Wrapping SHA-1 with SHA-256, '2' supports SHA-256 password hash only,
// No specification or other string support SHA-1, SHA-256, and wrapping.
//$alwaysGenSHA2 = true; // On the password changing, generate SHA-2 hash. The default is false.
//$migrateSHA1to2 = true;// If the login account relays on SHA-a, exchange it with '2m' style SHA-2 hash. The default is false.
//$credentialCookieDomain = ""; // The domain information of the cookie for 'credential' auth. Falsy value means no domain, also the default.

//$isRequired2FA = true; // Default is false.
//$method2FA = 'authenticator'; // 'authenticator' or 'email'. Default is 'authenticator'.
//$isPassThrough2FA = true; // Default is true. If it's true, the 2FA is going to process for the case of registered users.
//$mailContext2FA = "mailtemplate@id=995"; // Template record for the mail to send the 2FA code.
//$digitsOf2FACode = 6; // Default is 4 for email and 6 for authenticator.
//$expiringSeconds2FA = 1000; // 2FA effective seconds from code input for email.
//$fixed2FACode = "5555"; // Fixed 2FA code for the testing purpose. On the real system, this has to comment out.

/* Authentication panels customizing */
//$authPanelTitle= "そうだ";  // Auth Panel's title
//$authPanelTitle2FA= null; // 2FA Auth Panel's title
//$authPanelExp= "温泉に行こう";  // Auth Panel's explanations
//$authPanelExp2FA= null; // 2FA Auth Panel's explanations

//$isPasskeyOnlyOnAuth = true;
//$isAddClassAuthn = true;
//$isPpasskeyErrorAlerting = true;
$applicationName = "INTER-Mediator Application";

// The 'issuedhash' table for storing challenges of authentication can be using another database.
//$issuedHashDSN = 'sqlite:/var/db/im/sample.sq3';

//$emailAsAliasOfUserName = true;
//$passwordPolicy = "useAlphabet useNumber useUpper useLower usePunctuation length(10) notUserName";
//$defaultGroupName = "users"; // For the user who doesn't belong to any group, this group automatically attaches to such a user

// An enrollment page and a password-reset page are going to show on login panel.
//$resetPage = '...url...';
//$enrollPage = '...url...';

//$suppressDefaultValuesOnCopy = false; // If you don't want to set default values on copying records, set this true
//$suppressDefaultValuesOnCopyAssoc = false; // If you don't want to set default values on copying records of the associated records, set this true
//$suppressAuthTargetFillingOnCreate = false; // If you don't want to set the target field of authentication on create operation, set this true.

/* OAuth Support */
$oAuth = [
//    'MyNumberCard-Sandbox' => [
//        'AuthButton' => 'マイナンバーカードで認証',
//        'ClientID' => 'code_code_code',
//        'Scope' => 'openid name address birthdate gender',
//        'RedirectURL' => 'http://localhost:9000/samples/Auth_Support/OAuthCatcher.php',
//        'KeyFilePath' => '/var/www/file.pem',
//    ],
//    'MyNumberCard' => [
//        'AuthButton' => 'マイナンバーカードで認証',
//        'ClientID' => 'code_code_code',
//        'Scope' => 'openid name address birthdate gender',
//        'RedirectURL' => 'http://localhost:9000/samples/Auth_Support/OAuthCatcher.php',
//        'KeyFilePath' => '/var/www/file.pem',
//    'Behavior' => 'no-show-on-login-panel',
//    ],
//    'Google' => [
//        'AuthButton' => 'Sign in with Google',
//        'ClientID' => 'code_code_code',
//        'ClientSecret' => 'code_code_code',
//        'RedirectURL' => 'http://localhost:9000/samples/Auth_Support/OAuthCatcher.php',
//    ],
//    'Facebook' => [
//        'AuthButton' => 'Facebook',
//        'ClientID' => 'code_code_code',
//        'ClientSecret' => 'code_code_code',
//        'RedirectURL' => 'http://localhost:9000/samples/Auth_Support/OAuthCatcher.php',
//    ],
];

/* SAML Support
   Information about setting up a SAML Service Provider exists in the samples/saml-config directory. */
//$isSAML = true; # The default value of isSAML is false.
//$samlAuthSource = 'default-sp';
//$samlExpiringSeconds = 3600;
//$samlWithBuiltInAuth = true;
//$samlAttrRules = ['username' => 'uid|0', 'realname' => 'eduPersonAffiliation|0'];
// for Active Directory LDAP ['username' => 'cn|0', 'realname' => ['sn|0','givenName|0'], 'email' => 'mail|0']
//$samlAdditionalRules = ['username' => '(user02|user03)'];

// $extraButtons for additional buttons followed by the "SAML" button of authenticating a panel.
//$extraButtons = [
//  "About this application" => "https://inter-mediator.com",
//];

/* User Enrollment */
$limitEnrollSecond = 3600;
$limitPwChangeSecond = 3600;

/* Auth Fail Counter */
$authFailRate = 0; // Specifies the number of authentication failures before blocking communication. If 0 or less, blocking is disabled.
$checkUsername = false; // Whether to also consider the username when counting authentication failures.
$authFailSeconds = 24 * 3600; // How many seconds back from now to count failures when determining whether to block authentication.

$inactivatingOnFails = false; // false means no inactivating on fails. An integer value means the number of authentication failures before inactivating.

/* Service Server Behavior
 * ===================
 * Port number and host name for service server */
$notUseServiceServer = true;  // Default is TRUE!. It has to set false to work every feature with Service Server.
/*
$activateClientService = true; // Default is FLASE!.
$serviceServerProtocol = "ws";  // The Service Server url components to connect from a client. Usually "ws" or "wss".
$serviceServerHost = "localhost";    // The Service server host name. "" for the host name the browser accesses.
$serviceServerPort = "11472";   // The service server port number.
$serviceServerKey = "";  // Path of Key file for wss protocol
$serviceServerCert = ""; // Path of Cert file for wss protocol
$serviceServerCA = ""; // Path of CA file for wss protocol
$serviceServerConnect = "http://localhost"; // The Service Server host name to connect from the INTER-Mediator server
$stopSSEveryQuit = false; // This doesn't work on Ver.12.
$bootWithInstalledNode = false;
$preventSSAutoBoot = false;
$backSeconds = 3600 * 24 * 2; // The second value that detects the outdated registering records.
$foreverLog = '/tmp/nodemon.log';
*/
/* Operation Log
 * ===================
 * the table named 'operationlog' is required.
 * The schema of the table is described in dist-docs/sample_schema_*.txt files. */
$accessLogLevel = false;    // false: No logging, 1: without data, 2: with data
/*
$dbClassLog = $dbClass;
$dbDSNLog = $dbDSN;
$dbUserLog = $dbUser;
$dbPasswordLog = $dbPassword;
$recordingContexts = null; // null: record all context, or an array of context names you want to record.
$recordingOperations = null; // null: record all operations or an array of operation names you want to record.
$dontRecordTheme = false;
$dontRecordChallenge = false;
$dontRecordDownload = false;
$dontRecordDownloadNoGet = false; */
//$accessLogExtensionClass = 'LoggingExt'; // Processing for some extending fields.

/* Media File Support
 * =================== */
$mediaRootDir = "/tmp"; // Supposed to macOS
//$cacheMediaAccess = false;
$allowedMediaFileRootDirs = [$mediaRootDir, ]; // Just for file:/// (File URL) media file path.
//$uploadAllowedExtensions = [];
/* The variable $uploadAllowedExtensions restricts file uploads to the specified file extensions only.
　　If this variable is set to NULL, file uploads are permitted. Note that files with certain extensions
　　are always rejected, regardless of this setting.*/
//$mediaClassAllowed= ['INTERMediator\\DB\\Export'];
/* If this variable is not set, classes outside the INTERMediator namespace and the INTERMediator\DB\Export
   class are permitted. If it is set, only the listed classes are permitted, so include 'INTERMediator\DB\Export'
   explicitly if you need it. */
//$mediaURLAllowedHosts = ['fms.example.com', 'images.example.com:443'];
/* The hosts that the media access (the 'media' parameter with an http:// or https:// URL) can fetch the contents.
   Each item is a host name (any port) or 'host:port'. If the database class is FileMaker_DataAPI, the 'server' of
   the database specification is permitted automatically. Other hosts are rejected to prevent SSRF. */

/* S3 Support
 * =================== */
//$accessRegion = "ap-northeast-1"; // This means the Tokyo region.
// Set the code of the endpoint from https://docs.aws.amazon.com/general/latest/gr/rande.html
//$rootBucket = "inter-mediator-developping";
//$applyingACL = "bucket-owner-full-control";
// 'private|public-read|public-read-write|authenticated-read|aws-exec-read|bucket-owner-read|bucket-owner-full-control'
// You can choose from two ways, specifying key and secret or setting them into the profile file
//$s3AccessProfile = "default";
//$s3AccessKey = "";
//$s3AccessSecret = "";
// Profile can push any credentials out of codes. The profile is prior to key/secret.
// https://docs.aws.amazon.com/ja_jp/sdk-for-php/v3/developer-guide/guide_credentials_profiles.html
//$s3urlCustomize = true; // The default value is TRUE.
// Replacing the string "https://" to "s3://" of the object url for working with the MediaAccess class.

/* Dropbox Support
 * =================== */
//$dropboxAppKey= ''; // App Key of your Dropbox app from App Console.
//$dropboxAppSecret= ''; // App Secret of your Dropbox app from App Console.
//$dropboxRefreshToken= ''; // Refresh token generated by something
// (ex. https://towardsdev.com/dropbox-api-short-lived-tokens-and-refresh-tokens-spring-java-application-fc7264dcdcbd)
//$dropboxAccessTokenPath= '/tmp/dropbox-access-token.txt'; // Writable file path to store the access token
//$rootInDropbox= '/'; // The prefix of the Dropbox path to store the file. The default is '/', but doesn't end with /.

/* Importing CSV file.
 * ===================
 The field names list can be placed on the first line of the original csv file. */
//$import1stLine = 'num1 ,num2 ,num3 ,dt1, vc1, vc2, vc3, text1, text2,'; // Field names list
//$importSkipLines = 3; // Skipping lines from the start of csv file.
//$importFormat = "TSV";  // or "TSV", the default is "CSV".
//$useReplace = true; // For MySQL, use REPLACE instead of INSERT
//$convert2Number = ['num1','num2','num3'];
//$convert2Date = ['dt1'];
//$convert2DateTime = [];

/* UI Matters
 * =================== */
/* The id attribute for the "Non support browser" message.
 * The default value is "nonsupportmessage." */
//$nonSupportMessageId = "nonsupport";

//$altThemePath = "/var/www/theme";    //Your original theme directory.
//$themeName = "blackbird";      //Default theme name.

// Altering messages, overwrite and/or adding new messages. The first index is a language, and the second is the error number.
//$messages['default'][1022] = "We don't support Internet Explorer. We'd like you to access by Edge or any other major browsers.";
//$messages['ja'][1022] = "Internet Explorerは使用できません。Edgeあるいは他の一般的なブラウザをご利用ください。";
// These messages are for sample purpose, but they are used for unit tests. If you modify them, you have to care about the test code.
// The Following two lines are used on unit test.
$messages['default'][9999] = "Changed";
$messages['ja'][9999] = "変更した";

/* Initial values for the local context with their keys. */
//$valuesForLocalContext = array(
//    "pagetitle" => "INTER-Mediator samples",
//    "copyright" => "INTER-Mediator Directive Committee",
//);

/* Customizing Server Behavior
 * =================== */
// Adding a class loading path with an absolute path. Please don't terminate with /.
//$loadFrom = '/Users/msyk/Code/INTER-Mediator/samples/Sample_forDebugging/ExtendingClasses';

// If you don't set the default timezone in the php.ini file,
//      activate the line below and specify a suitable timezone name.
$defaultTimezone = 'Asia/Tokyo';
$followingTimezones = true;

// Server side locale for this application. This locale replaces the browser's accepting languages.
$appLocale = "ja_JP";   // Locale for the application has to be specified the language_country code.
$appCurrency = "JP";    // Locale for currency has to be specified the country code.

/* Customize the path generation in uploading a file
 *
 * The value "assjis" and "asucs4" are supported. This is not convert path string from key
 * field and value, but the string encoding is converted to sjis or ucs-4 and back to utf-8.
 * As the default, the string is going to be encoded with the urlencode function.
 */
//$uploadFilePathMode = "";

/* Other settings
 * =================== */
/* This statement set debug to false forcely. */
$prohibitDebugMode = false;

// YAML files can be stored in the path of the following variable.
//$yamlDefFilePool = "/Users/msyk/Code/INTER-Mediator/samples/defpool";

// The DOCUMENT_ROOT isn't a full path on a rental server, this variable is set before the result of DOCUMENT_ROOT.
//$documentRootPrefix = "/usr/local/chroot";

// In the case of $_SERVER['SCRIPT_NAME'] didn't return the valid path.
// These are added before/after the path.
//$scriptPathPrefix = "";
//$scriptPathSuffix = "";

// INTER-Mediator client should call the definition file to work fine.
// Usually $_SERVER['SCRIPT_NAME'] is the url to request from a client.
// In the case of using INTER-Mediator with other frameworks, you might specify any special URL to call.
// So you can set another url to the $callURL variables, and it can be replaced with $_SERVER['SCRIPT_NAME'].
//$callURL = "http://yourdomai/your/path/to/definition-file.php"

/* Localizing
 * =================== */
//$terms = [
//    'en' => [
//        'header' => 'INTER-Mediator - Sample - Form Style/MySQL',
//        'page-title' => 'Contact Management (Sample for Several Fundamental Features)',
//        'msg1' => '',
//        'msg2' => '',
//    ],
//    'ja' => [
//        'header' => 'INTER-Mediator - サンプル - フォーム形式/MySQL',
//        'page-title' => 'コンタクト先管理 (さまざまな機能を確認するためのサンプル)',
//        'category' => 'カテゴリ',
//        'check' => 'チェック',
//   ],
//];
