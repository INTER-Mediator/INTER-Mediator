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

namespace INTERMediator;

use DateInterval;
use DateTime;
use Exception;
use INTERMediator\DB\Logger;
use INTERMediator\Message\MessageStrings;
use Symfony\Component\Yaml\Yaml;

/**
 * Utility class for various helper functions used in INTER-Mediator.
 */
class IMUtil
{
    /** Returns the current date and time string in 'Y-m-d H:i:s' format.
     * @param int $subSeconds Number of seconds to subtract (or add if negative).
     * @return string Current date and time as string.
     */
    public static function currentDTString(int $subSeconds = 0): string
    {
        return self::shiftedCurrentDT($subSeconds)->format('Y-m-d H:i:s');
    }

    private static function shiftedCurrentDT(int $subSeconds): DateTime
    {
        $currentDT = new DateTime();
        try {
            if ($subSeconds >= 0) {
                $currentDT->sub(new DateInterval("PT" . $subSeconds . "S"));
            } else {
                $currentDT->add(new DateInterval("PT" . -$subSeconds . "S"));
            }
        } catch (Exception $e) {
            Logger::getInstance()->setErrorMessage("Invalid seconds for date shifting: {$subSeconds}");
        }
        return $currentDT;
    }

    /** Returns the current date and time string in FileMaker format ('m/d/Y H:i:s').
     * @param int $subSeconds Number of seconds to subtract (or add if negative).
     * @return string Current date and time as string in FileMaker format.
     */
    public static function currentDTStringFMS(int $subSeconds = 0): string
    {
        return self::shiftedCurrentDT($subSeconds)->format('m/d/Y H:i:s');
    }

    /** Calculates the difference in seconds from the given date/time string now.
     * @param string $dtStr Date/time string.
     * @return int Seconds from now.
     */
    public static function secondsFromNow(string $dtStr): int
    {
        $currentDT = new DateTime();
        try {
            $anotherDT = new DateTime($dtStr);
            return intval($currentDT->format("U") - $anotherDT->format("U"));
        } catch (Exception $e) {
        }
        return 0;
    }

    /** Returns the PHP version as a float or int.
     * As far as Claude Opus 5.5 said, the function version_compare() is a better way because it can compare the version string.
     * This function doesn't work in case of the minor version is larger than 9. This method is going to be deprecated.
     * @param string $verStr Optional version string to parse. If empty, use the current PHP version.
     * @return int|float PHP version as a number.
     */
    public static function phpVersion(string $verStr = ''): int|float
    {
        $vString = explode('.', $verStr == '' ? phpversion() : $verStr);
        $vNum = intval($vString[0]);
        if (isset($vString[1])) {
            $vNum += intval($vString[1]) / 10;
        }
        if (isset($vString[2])) {
            $vNum += intval(substr($vString[2], 0, 1)) / 100;
        }
        return $vNum;
    }

    /** Returns the path to the INTER-Mediator root directory.
     * @return string Path to INTER-Mediator root.
     */
    public static function pathToINTERMediator(): string
    {
        return dirname(__FILE__, 3);
    }

    /** Returns the MIME type for the given file path.
     * @param $path string File path.
     * @return string MIME type.
     */
    public static function getMIMEType(string $path): string
    {
        $type = "application/octet-stream";
        $dotPos = strrpos($path, '.');
        if ($dotPos === false) {
            return $type;
        }
        switch (strtolower(substr($path, $dotPos + 1))) {
            case 'doc':
                $type = 'application/msword';
                break;
            case 'docx':
                $type = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                break;
            case 'xls':
                $type = 'application/vnd.ms-excel';
                break;
            case 'xlsx':
                $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
                break;
            case 'ppt':
                $type = 'application/vnd.ms-powerpoint';
                break;
            case 'pptx':
                $type = 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
                break;
            case 'jpeg':
            case 'jpg':
                $type = 'image/jpeg';
                break;
            case 'css':
                $type = 'text/css';
                break;
            case 'png':
                $type = 'image/png';
                break;
            case 'html':
                $type = 'text/html';
                break;
            case 'txt':
                $type = 'text/plain';
                break;
            case 'gif':
                $type = 'image/gif';
                break;
            case 'bmp':
                $type = 'image/bmp';
                break;
            case 'tiff':
            case 'tif':
                $type = 'image/tiff';
                break;
            case 'pdf':
                $type = 'application/pdf';
                break;
            case 'svg':
                $type = 'image/svg+xml';
                break;
        }
        return $type;
    }

    /** Combines an array of path components into a single path string.
     * @param array<int, string> $ar Array of path components.
     * @return string Combined path.
     */
    public static function combinePathComponents(array $ar): string
    {
        $path = "";
        $isFirstItem = true;
        foreach ($ar as $item) {
            $isSepTerminate = (substr($path, -1) == DIRECTORY_SEPARATOR);
            $isSepStart = (substr($item, 0, 1) == DIRECTORY_SEPARATOR);
            if (($isSepTerminate && !$isSepStart) || (!$isSepTerminate && $isSepStart)) {
                $path .= $item;
            } elseif ($isSepTerminate) {
                $path .= substr($item, 1);
            } else {
                if (!$isFirstItem || !self::isPHPExecutingWindows()) {
                    $path .= DIRECTORY_SEPARATOR;
                }
                $path .= $item;
            }
            $isFirstItem = false;
        }
        return $path;
    }

    /** Checks if PHP is running on Windows.
     * @return bool True if running on Windows, false otherwise.
     */
    public static function isPHPExecutingWindows(): bool
    {
        return PHP_OS_FAMILY === 'Windows';
    }

    /** Returns the home directory of the server user.
     * @return string Home directory path.
     */
    public static function getServerUserHome(): string
    {
        if (IMUtil::isPHPExecutingWindows()) {
            $homeDir = getenv("USERPROFILE");
        } else {
            $userInfo = function_exists('posix_getpwuid') ? posix_getpwuid(posix_geteuid()) : false;
            $homeDir = $userInfo !== false ? $userInfo["dir"] : strval(getenv("HOME"));
        }
        return strval($homeDir);
    }

    /** Returns the username of the server user.
     * @return string Server username.
     */
    public static function getServerUserName(): string
    {
        if (IMUtil::isPHPExecutingWindows()) {
            $homeDir = get_current_user();
        } else {
            // https://stackoverflow.com/questions/7771586/how-to-check-what-user-php-is-running-as
            // get_current_user doesn't work on ubuntu 18 of EC2. It returns the user logs in with ssh.
            $userInfo = function_exists('posix_getpwuid') ? posix_getpwuid(posix_geteuid()) : false;
            $homeDir = $userInfo !== false ? $userInfo["name"] : get_current_user();
        }
        return $homeDir;
    }

    /** Checks if PHP is running on a UNIX-like OS (Linux or FreeBSD).
     * @return bool True if running on UNIX, false otherwise.
     */
    public static function isPHPExecutingUNIX(): bool
    {
        return PHP_OS === 'Linux' || PHP_OS === 'FreeBSD';
    }

    /**
     * Removes null bytes from a string.
     * @param $str string Input string.
     * @return string String with null bytes removed.
     */
    public static function removeNull(string $str): string
    {
        return str_replace("\x00", '', $str);
    }

    // Message Class Detection

    /** Returns an instance of the appropriate MessageStrings class based on client language.
     * @return Message\MessageStrings|null MessageStrings instance or null.
     */
    public static function getMessageClassInstance(): ?Message\MessageStrings
    {
        $messageClass = null;
        if (isset($_SERVER["HTTP_ACCEPT_LANGUAGE"])) {
            $clientLangArray = explode(',', $_SERVER["HTTP_ACCEPT_LANGUAGE"]);
            foreach ($clientLangArray as $oneLanguage) {
                $langCountry = explode(';', $oneLanguage);
                if (strlen($langCountry[0]) > 0) {
                    $clientLang = explode('-', strtolower(trim($langCountry[0])));
                    if (!preg_match('/^[a-z]{2,3}$/', $clientLang[0])) {
                        continue;
                    }
                    if ($clientLang[0] === 'en') {
                        $className = "INTERMediator\Message\MessageStrings";
                    } else {
                        $className = "INTERMediator\Message\MessageStrings_{$clientLang[0]}";
                    }
                    if (is_subclass_of($className, MessageStrings::class)
                        || $className === MessageStrings::class) {
                        $messageClass = new $className();
                        break;
                    }
                }
            }
        }
        if ($messageClass == null) {
            $messageClass = new Message\MessageStrings();
        }
        return $messageClass;
    }

// Thanks for http://q.hatena.ne.jp/1193396523

    /** Checks for file upload errors based on POST size and $_FILES.
     * @return bool True if there was an upload error, false otherwise.
     */
    public static function guessFileUploadError(): bool
    {
        $postMaxSize = self::return_bytes(ini_get('post_max_size'));
        if ($_SERVER['REQUEST_METHOD'] == 'POST'
            && ($_SERVER['CONTENT_LENGTH'] ?? 0) > $postMaxSize
            && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')
        ) {
            return true;
        }
        foreach ($_FILES as $fn => $fileInfo) {
            if (isset($fileInfo["error"])) {
                $errInfo = $fileInfo["error"];
                if (is_array($errInfo)) {   // JQuery File Upload Style
                    foreach ($errInfo as $index => $errCode) {
                        if ($errCode != UPLOAD_ERR_OK) {
                            return true;
                        }
                    }
                } else if ($fileInfo["error"] != UPLOAD_ERR_OK) {
                    return true;
                }
            }
        }
        return false;
    }

// Example in http://php.net/manual/ja/function.ini-get.php.

    /** Converts a PHP ini size string (e.g., '2M') to bytes.
     * @param $val mixed PHP ini size string.
     * @return int Size in bytes.
     */
    public static function return_bytes(mixed $val): int
    {
        $val = trim($val);
        if (strlen($val) === 0) {
            return 0;
        }
        switch (strtolower($val[strlen($val) - 1])) {
            case 't':
                $val = intval($val) * (1024 * 1024 * 1024 * 1024);
                break;
            case 'g':
                $val = intval($val) * (1024 * 1024 * 1024);
                break;
            case 'm':
                $val = intval($val) * (1024 * 1024);
                break;
            case 'k':
                $val = intval($val) * 1024;
                break;
        }
        return intval($val);
    }

    /** Protects against CSRF attacks for XMLHttpRequest or fetch requests.
     * @return bool True if CSRF check passes, false otherwise.
     */
    public function protectCSRF(): bool
    {
        /*
         * Prevent CSRF Attack with XMLHttpRequest
         * http://d.hatena.ne.jp/hasegawayosuke/20130302/p1
         */
        $webServerName = Params::getParameterValue('webServerName', null);
        if (!is_array($webServerName) || $webServerName === array() || $webServerName === array('')) {
            $webServerName = NULL;
        }
        $fromURL = isset($_SERVER['HTTP_X_FROM']) ? $this->fullURL($_SERVER['HTTP_X_FROM']) : "";
        $originURL = isset($_SERVER['HTTP_ORIGIN']) ? $this->fullURL($_SERVER['HTTP_ORIGIN']) : "";
        if (isset($_SERVER['HTTP_HOST']) &&
            isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            ($_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest' ||
                $_SERVER['HTTP_X_REQUESTED_WITH'] === 'fetch') &&
            isset($_SERVER['HTTP_X_FROM']) &&
            (!isset($_SERVER['HTTP_ORIGIN']) || $fromURL === $originURL)
        ) {
            $host = $_SERVER['HTTP_HOST'];
            if (is_null($webServerName)) {
                return TRUE;
            }
            foreach ($webServerName as $name) {
                if ($this->checkHost($host, $name) === TRUE) {
                    return TRUE;
                }
            }
        }
        return FALSE;
    }

    private function fullURL(string $url): string
    {
        $target = parse_url($url);
        $targetPort = $target['port'] ?? '';
        $targetScheme = $target['scheme'] ?? '';
        $targetHost = $target['host'] ?? '';
        if ($targetPort === '' && $targetScheme === 'http') {
            $targetPort = '80';
        } else if ($targetPort === '' && $targetScheme === 'https') {
            $targetPort = '443';
        }
        return "{$targetScheme}://{$targetHost}:{$targetPort}";
    }

    /** Checks if the given host matches the web server name.
     * @param string $host Host to check.
     * @param string $webServerName Expected web server name.
     * @return bool True if host matches, false otherwise.
     */
    public function checkHost(string $host, string $webServerName): bool
    {
        $host = strtolower($host);
        if (preg_match('/^(\[[^\]]+\]|[^:]+):\d+$/', $host, $matches)) {
            $host = $matches[1];
        }
        $webServerName = strtolower($webServerName);
        $length = strlen($webServerName);

        if ($length === 0) {
            return FALSE;
        }

        if ($host === $webServerName) {
            return TRUE;
        }

        if (isset($_SERVER['SERVER_ADDR']) &&
            $host === $_SERVER['SERVER_ADDR']
        ) {
            return TRUE;
        }

        if (substr($host, -($length + 1)) === '.' . $webServerName &&
            str_contains($webServerName, '.') && !preg_match('/^[0-9.]+$/', $webServerName)
        ) {
            return TRUE;
        }

        return FALSE;
    }

    /** Returns whether cookies should have the Secure attribute.
     * The $credentialCookieSecure in params.php (true/false) overrides the detection of HTTPS.
     * @return bool True if the request is over HTTPS or the setting is true.
     */
    public static function isSecureCookie(): bool
    {
        $setting = Params::getParameterValue('credentialCookieSecure', null);
        if (is_bool($setting)) {
            return $setting;
        }
        return (isset($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off' && $_SERVER['HTTPS'] !== '')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443)
            || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    /**
     * Outputs security-related HTTP headers.
     * @param array<array-key, mixed>|null $params Optional parameters for headers (for testing).
     * @return void
     */
    public function outputSecurityHeaders(array|null $params = NULL): void
    {
        $xFrameOptions = str_replace("\r", '', str_replace("\n", '', strval(
            is_null($params) ? Params::getParameterValue('xFrameOptions', '')
                : $params['xFrameOptions'])));
        $contentSecurityPolicy = str_replace("\r", '', str_replace("\n", '', strval(
            is_null($params) ? Params::getParameterValue('contentSecurityPolicy', '')
                : $params['contentSecurityPolicy'])));
        $accessControlAllowOrigin = str_replace("\r", '', str_replace("\n", '', strval(
            is_null($params) ? Params::getParameterValue('accessControlAllowOrigin', '')
                : $params['accessControlAllowOrigin'])));
        header("X-Frame-Options: " . (empty($xFrameOptions) ? "SAMEORIGIN" : $xFrameOptions));
        if (empty($contentSecurityPolicy)) {
            $contentSecurityPolicy = '';
        }
        if ($contentSecurityPolicy !== '') {
            header("Content-Security-Policy: {$contentSecurityPolicy}");
        }
        if ($accessControlAllowOrigin !== '') {
            header("Access-Control-Allow-Origin: {$accessControlAllowOrigin}");
        }
    }


    /** Converts a string to a JavaScript-friendly string.
     * @param string|null $str Input string.
     * @return string JavaScript-safe string.
     */
    public static function valueForJSInsert(string|null $str): string
    {
        if (is_null($str)) {
            return "";
        }
        return strtr($str, [
            "\\" => "\\\\",
            "\xe2\x80\xa9" => "\\n",  // U+2029
            "\xe2\x80\xa8" => "\\n",  // U+2028
            "\r" => "\\r",
            "\n" => "\\n",
            "<" => "\\x3c",
            ">" => "\\x3e",
            "/" => "\\/",
            '"' => '\\"',
            "'" => "\\'",
        ]);
    }

    /**
     * Converts an array to a JavaScript object string.
     * @param array<array-key, mixed> $ar Input array.
     * @param string $prefix Prefix for keys.
     * @return string JavaScript object as a string.
     */
    public static function arrayToJS(array $ar, string $prefix = ""): string
    {
        $items = array();
        foreach ($ar as $key => $value) {
            $items[] = is_array($value) ? IMUtil::arrayToJS($value, $key) : IMUtil::stringToJS($value, $key);
        }
        $currentKey = $prefix;
        if ($currentKey == '')
            $returnStr = "{" . implode(',', $items) . '}';
        else
            $returnStr = "'" . IMUtil::valueForJSInsert(strval($currentKey)) . "':{" . implode(',', $items) . '}';
        return $returnStr;
    }

    /** Converts a string to a JavaScript key-value string.
     * @param string $ar Input string.
     * @param string $prefix Prefix for the key.
     * @return string JavaScript key-value string.
     */
    public static function stringToJS(string $ar, string $prefix = ""): string
    {
        $currentKey = $prefix;
        if ($currentKey == '') {
            $returnStr = "'" . IMUtil::valueForJSInsert($ar) . "'";
        } else {
            $returnStr = "'" . IMUtil::valueForJSInsert($prefix) . "':'" . IMUtil::valueForJSInsert($ar) . "'";
        }
        return $returnStr;
    }

    /**
     * Converts an array to a JavaScript object string, excluding specified keys.
     * @param array<array-key, mixed> $ar Input array.
     * @param string $prefix Prefix for keys.
     * @param array<array-key, mixed>|null $exarray Keys to exclude.
     * @return string JavaScript object as a string.
     */
    public static function arrayToJSExcluding(array $ar, string $prefix, array|null $exarray): string
    {
        $returnStr = '';
        $items = array();
        foreach ($ar as $key => $value) {
            $items[] = is_array($value) ? IMUtil::arrayToJSExcluding($value, $key, $exarray)
                : IMUtil::stringToJSExcluding($value, $key, $exarray);
        }
        $currentKey = $prefix;
        foreach ($items as $item) {
            if (!in_array($currentKey, $exarray) && $item != '') {
                if ($returnStr == '') {
                    $returnStr .= $item;
                } else {
                    $returnStr .= ',' . $item;
                }
            }
        }
        if ($currentKey == '') {
            $returnStr = '{' . $returnStr . '}';
        } else {
            $returnStr = "'" . IMUtil::valueForJSInsert(strval($currentKey)) . "':{" . $returnStr . '}';
        }
        return $returnStr;
    }

    /**
     * Converts a string to a JavaScript key-value string, excluding specified keys.
     * @param string $ar Input string.
     * @param string $prefix Prefix for the key.
     * @param array<array-key, mixed>|null $exarray Keys to exclude.
     * @return string JavaScript key-value string.
     */
    public static function stringToJSExcluding(string $ar, string $prefix, array|null $exarray): string
    {
        $returnStr = '';
        $currentKey = $prefix;
        if ($currentKey == '') {
            $returnStr = "'" . IMUtil::valueForJSInsert($ar) . "'";
        } else if (!in_array($currentKey, $exarray)) {
            $returnStr = "'" . IMUtil::valueForJSInsert($prefix) . "':'" . IMUtil::valueForJSInsert($ar) . "'";
        }
        return $returnStr;
    }

    /** Generates a random digit string of a specified length.
     * @param int $digit Number of digits.
     * @return string Random digit string.
     */
    public static function randomDigit(int $digit): string
    {
        $resultStr = '';
        for ($i = 0; $i < $digit; $i++) {
            $code = random_int(0, 9);
            $resultStr .= $code;
        }
        return $resultStr;
    }

    /** Generates a random ASCII string of specified length.
     * @param int $digit Length of the string.
     * @return string Random ASCII string.
     */
    public static function randomString(int $digit): string
    {
        $resultStr = '';
        for ($i = 0; $i < $digit; $i++) {
            $code = random_int(33, 126);
            $resultStr .= chr($code);
        }
        return $resultStr;
    }

    /** Generates a challenge string with allowed characters.
     * @param int $digit Length of the string.
     * @return string Challenge string.
     */
    public static function challengeString(int $digit): string
    {
        $chars = "0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ-.~";
        $len = strlen($chars);
        $resultStr = '';
        for ($i = 0; $i < $digit; $i++) {
            $code = random_int(0, $len - 1);
            $resultStr .= $chars[$code];
        }
        return $resultStr;
    }

    /** Generates a client ID using a prefix and password hash.
     * @param string $prefix Prefix for client ID.
     * @param string $passwordHash Password hash type.
     * @return string Client ID.
     */
    public static function generateClientId(string $prefix = "", string $passwordHash = "0"): string
    {
        $seed = $prefix . random_bytes(32);
        if ($passwordHash == "1") {
            return sha1($seed);
        }
        return hash("sha256", $seed);
    }

    /** Generates a random challenge string (hexadecimal).
     * @return string Challenge string.
     */
    public static function generateChallenge(): string
    {
        return bin2hex(random_bytes(24));
    }

    /** Generates a random salt for password hashing.
     * @return string Salt string.
     */
    public static function generateSalt(): string
    {
        $str = '';
        for ($i = 0; $i < 4; $i++) {
            $n = random_int(33, 126); // They should be an ASCII character for JS SHA1 lib.
            $str .= chr($n);
        }
        return $str;
    }

    /** Generates a random password string of a specified length.
     * The password consists of alphanumeric characters and ends with a punctuation character.
     * @param int $digit Length of the password to generate.
     * @return string Generated password.
     */
    public static function generatePassword(int $digit): string
    {
        $seed = "2345678abcdefghijkmnoprstuvwxyzABCDEFGHJKLMNPRSTUVWXYZ";
        $seedPunctuation = "#$%&";
        $str = '';
        for ($i = 0; $i < $digit - 1; $i++) {
            $n = random_int(0, strlen($seed) - 1);
            $str .= substr($seed, $n, 1);
        }
        $n = random_int(0, strlen($seedPunctuation) - 1);
        $str .= substr($seedPunctuation, $n, 1);
        return $str;
    }

    /** Converts a password to a hashed password string.
     * @param string $pw Plain password.
     * @param string $passwordHash Password hash type.
     * @param bool $alwaysGenSHA2 Whether to always use SHA256.
     * @param string $salt Optional salt.
     * @return string Hashed password.
     */
    public static function convertHashedPassword(string $pw, string $passwordHash, bool $alwaysGenSHA2, string $salt = ''): string
    {
        if ($salt === '') {
            $salt = IMUtil::generateSalt();
        }
        if ($passwordHash == "1" && !$alwaysGenSHA2) {
            return sha1($pw . $salt) . bin2hex($salt);
        }
        $value = $pw . $salt;
        for ($i = 0; $i < 4999; $i++) {
            $value = hash("sha256", $value, true);
        }
        return hash("sha256", $value, false) . bin2hex($salt);
    }

    /** Generates a credential using a random password.
     * @param int $digit Length of the password.
     * @param string $passwordHash Password hash type.
     * @param bool $alwaysGenSHA2 Whether to always use SHA256.
     * @return string Credential string.
     */
    public static function generateCredentialWithRandomPW(int $digit, string $passwordHash, bool $alwaysGenSHA2): string
    {
        $password = '';
        for ($i = 0; $i < $digit; $i++) {
            $password .= chr(random_int(32, 126));
        }
        return IMUtil::convertHashedPassword($password, $passwordHash, $alwaysGenSHA2);
    }

    /** Generates a random password string.
     * @return string Random password.
     */
    public static function generateRandomPW(): string
    {
        $str = '';
        $limit = random_int(15, 20);
        for ($i = 0; $i < $limit; $i++) {
            $n = random_int(33, 126); // They should be an ASCII character for JS SHA1 lib.
            $str .= chr($n);
        }
        return $str;
    }

    /** Returns the class name for a handler based on an access string.
     * @param string $access Access type.
     * @return string ActionHandler class name.
     */
    public static function getActionHandlerClassName(string $access): string
    {
        return "INTERMediator\\DB\\Support\\ActionHandlers\\"
            . strtoupper(substr($access, 0, 1)) . substr($access, 1)
            . "Handler";
    }

    /** Returns the relative path from one path to another.
     * @param string $fromPath Source path.
     * @param string $toPath Destination path.
     * @return string|null Relative path or null if invalid.
     */
    public static function relativePath(string $fromPath, string $toPath): string|null
    {
        if (!$fromPath || !$toPath) {
            return null;
        }
        $from = explode("/", $fromPath);
        $to = explode("/", $toPath);
        $commonRoot = 0;
        $minCount = min(count($from), count($to));
        while ($commonRoot < $minCount && $from[$commonRoot] === $to[$commonRoot]) {
            $commonRoot += 1;
        }

        $path = '';
        for ($index = count($from) - 2; $index >= $commonRoot; $index -= 1) {
            $path = "../{$path}";
        }
        for ($index = $commonRoot; $index < count($to); $index += 1) {
            $separator = (strlen($path) == 0) ? '' : '/';
            $path = "{$path}{$separator}{$to[$index]}";
        }
        return str_replace('//', '/', $path);
    }

    /** Checks if a path is inside a directory.
     * @param string|null $checkPath Path to check.
     * @param string|null $dir Directory.
     * @return bool True if inside, false otherwise.
     */
    public static function isInsideOf(string|null $checkPath, string|null $dir): bool
    {
        if (!$checkPath || !$dir) { // Both parameters have not to falsy.
            return false;
        }
        $realCheckPath = realpath($checkPath);
        $realDir = realpath($dir);
        if ($realCheckPath === false || $realDir === false) {
            return false;
        }
        if ($realCheckPath === $realDir) {
            return true;
        }
        $realDir = rtrim($realDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        return str_starts_with($realCheckPath, $realDir);
    }

    /**
     * Loads and parses YAML definition file content.
     * @return array{0: array<array-key, mixed>, 1: string} Parsed YAML content and file path.
     * @throws Exception If the YAML file does not exist or is outside permitted paths.
     */
    public static function getYAMLDefContent(): array
    {
        $defPoolPath = Params::getParameterValue('yamlDefFilePool', false);
        $docRoot = strval($_SERVER['DOCUMENT_ROOT'] ?? '');
        $ref = strval(parse_url(strval($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH));
        $possibleDirs = [$docRoot, $docRoot . dirname($ref), $defPoolPath,];
        if (isset($_GET['deffile'])) { // The YAML file path is set on the deffile parameter
            if (!is_string($_GET['deffile'])) {
                throw new Exception("The deffile parameter is invalid.");
            }
            $filePath = $_GET['deffile'];
            $possibleExts = [''];
        } else { // The YAML file has the same name as the page file
            $filePath = basename($ref);
            $dotPos = strrpos($filePath, '.');
            if ($dotPos !== false) {
                $filePath = substr($filePath, 0, $dotPos);
            }
            $possibleExts = ['.yml', '.yaml', '.json'];
        }
        $yamlFilePath = '';
        $searchResult = [];
        foreach ($possibleDirs as $dir) {
            if ($dir) {
                foreach ($possibleExts as $extension) {
                    $yamlFilePath = $dir . '/' . $filePath . $extension;
                    if (file_exists($yamlFilePath)) {
                        break 2;
                    }
                    $searchResult[] = $yamlFilePath;
                }
            }
        }
        if (!file_exists($yamlFilePath)) {
            Logger::getInstance()->setErrorMessage(
                "The yaml format definition file does not exist on following paths: " . implode(", ", $searchResult));
            throw new Exception("The yaml format definition file does not exist: {$filePath}");
        }
        $realPath = strval(realpath($yamlFilePath));
        if (!(IMUtil::isInsideOf($realPath, $docRoot) || ($defPoolPath && IMUtil::isInsideOf($realPath, $defPoolPath)))) {
            Logger::getInstance()->setErrorMessage("The yaml file exists outside of any permitted paths: {$realPath}");
            throw new Exception("The yaml file exists outside of any permitted paths: {$filePath}");
        }
        $contents = Yaml::parse(strval(file_get_contents($realPath)));
        $contents = is_array($contents) ? $contents : [];
        return [$contents, $yamlFilePath];
        // OMG! Yaml parser can parse JSON data!! Really??
    }

    /**
     * Parses a YAML string and returns the definition array.
     * @param string $yaml YAML string.
     * @return array<array-key, mixed>|null Parsed array or null on failure.
     */
    public static function getDefinitionFromYAML(string $yaml): array|null
    {
        return Yaml::parse($yaml);
    }

    /** Checks if the application is running as a web app (not CLI).
     * @return bool True if running as a web app, false otherwise.
     */
    public static function isRunAsWebApp(): bool
    {
        if (php_sapi_name() == 'cli') {
            return false;
        }
        return true;
    }

    /** Gets a value from a profile file if available, otherwise returns the input string.
     * @param string|null $str Input string or profile descriptor.
     * @return string|null Value from profile or original string/null.
     */
    public static function getFromProfileIfAvailable(string|null $str): string|null
    {
        if (is_null($str)) {
            return null;
        }
        $comp = array_map(function ($elm) {
            return strtolower(trim($elm));
        }, explode('|', $str));
        if (count($comp) <= 3 || $comp[0] !== "profile") { // It's not profile description.
            return $str;
        }
        $category = $comp[1];
        $section = $comp[2];
        $key = $comp[3];

        $path = [Params::getParameterValue("profileRoot", null),];
        if (function_exists('posix_getpwuid')) {
            $userInfo = posix_getpwuid(posix_geteuid());
            if (isset($userInfo["dir"])) {
                $path[] = $userInfo["dir"];
            }
            $userInfoUname = posix_getpwnam(get_current_user());
            if (isset($userInfoUname["dir"])) {
                $path[] = $userInfoUname["dir"];
            }
        } else {
            $path[] = self::getServerUserHome();
        }
        $suffix = "credentials";
        if ($category === "aws") {
            $suffix = "/.aws/{$suffix}";
        } else if ($category === "im") {
            $suffix = "/.im/{$suffix}";
        }
        $targetFile = "";
        foreach ($path as $pathItem) {
            if (!is_null($pathItem)) {
                $candidatePath = "{$pathItem}{$suffix}";
                if (file_exists($candidatePath)) {
                    $targetFile = $candidatePath;
                    break;
                }
            }
        }
        if ($targetFile === "") {
            return $str;
        }
        $fileContents = file_get_contents($targetFile);
        $fileContents = explode("\n",
            str_replace("\r", "\n", $fileContents !== false ? $fileContents : ""));
        $targetValue = "";
        $sectionCandidate = strtolower("[{$section}]");
        $inTargetSection = false;
        foreach ($fileContents as $line) {
            if (preg_match("/^\[.+]$/", $line)) {
                $inTargetSection = false;
            }
            if (strtolower($line) === $sectionCandidate) {
                $inTargetSection = true;
            } else if ($inTargetSection) {
                $lineComps = array_values(array_filter(
                    explode(" ", str_replace("\t", " ", $line)),
                    function ($elm) {
                        return strlen($elm) > 0;
                    }));
                if (count($lineComps) == 3
                    && strtolower($lineComps[0]) === strtolower($key)
                    && $lineComps[1] === "=") {
                    $targetValue = $lineComps[2];
                    break;
                }
            }
        }
        if ($targetValue === "") {
            return $str;
        }
        return $targetValue;
    }

    /**
     * Apply a very small template substitution to the given string.
     *
     * This method replaces all occurrences of placeholders in the form of
     * `@@ field_name @@` (i.e. text surrounded by `@@`) with the corresponding
     * value from the current record.
     *
     * - If the placeholder field does not exist in `$currentRecord`, it is
     * replaced with an empty string.
     * - If `$str` is null/too short or `$currentRecord` is empty, the input
     * string is returned as-is.
     *
     * @param string|null $str Template source string that may contain `@@...@@` placeholders.
     * @param array<array-key, mixed> $currentRecord Associative array representing the current record.
     * @return string|null The rendered string after placeholder substitution.
     */
    public static function templating(string|null $str, array $currentRecord): string|null
    {
        if (is_null($str) || strlen($str) < 5 || count($currentRecord) < 1) {
            return $str;
        }

        return preg_replace_callback('/@@(.*?)@@/s', function ($matches) use ($currentRecord) {
            return strval($currentRecord[trim($matches[1])] ?? '');
        }, $str);
    }

    /** Parses a PDO DSN string into an associative array.
     * @param string $dsn The DSN string to parse.
     * @return array<string, string> Associative array of DSN components.
     */
    public static function parseDsnToArray(string $dsn): array
    {
        $result = [];
        $colonPos = strpos($dsn, ':');
        if ($colonPos === false) {
            $result['dsn'] = $dsn;
            return $result;
        }
        $result['driver'] = substr($dsn, 0, $colonPos);
        $paramsStr = substr($dsn, $colonPos + 1);
        if (strpos($paramsStr, '=') === false) {
            if ($paramsStr !== '') {
                $result['path'] = $paramsStr;
            }
            return $result;
        }
        foreach (explode(';', $paramsStr) as $pair) {
            $eqPos = strpos($pair, '=');
            if ($eqPos !== false) {
                $key = trim(substr($pair, 0, $eqPos));
                $value = substr($pair, $eqPos + 1);
                $result[$key] = $value;
            }
        }
        return $result;
    }

    /** Builds a PDO DSN string from an associative array.
     * @param array<string, string> $params Associative array of DSN components.
     * @return string The DSN string.
     */
    public static function buildDsnFromArray(array $params): string
    {
        if (isset($params['dsn'])) {
            return $params['dsn'];
        }
        if (!isset($params['driver'])) {
            return '';
        }
        $driver = $params['driver'];
        unset($params['driver']);
        if (isset($params['path']) && count($params) === 1) {
            return $driver . ':' . $params['path'];
        }
        unset($params['path']);
        $parts = [];
        foreach ($params as $key => $value) {
            $parts[] = "{$key}={$value}";
        }
        return $driver . ':' . implode(';', $parts);
    }

    /** Masks the password value in a PDO DSN string.
     * @param string $dsn The DSN string to mask.
     * @return string The DSN string with password masked.
     */
    public static function maskDsnPassword(string $dsn): string
    {
        $params = self::parseDsnToArray($dsn);
        $hasPassword = false;
        foreach ($params as $key => $value) {
            $lowerKey = strtolower($key);
            if ($lowerKey === 'password' || $lowerKey === 'pwd' || $lowerKey === 'pass') {
                $params[$key] = '***';
                $hasPassword = true;
            }
        }
        if (!$hasPassword) {
            return $dsn;
        }
        return self::buildDsnFromArray($params);
    }
}
