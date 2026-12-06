<?php

namespace INTERMediator;

use DateTime;
use INTERMediator\DB\Logger;

/**
 * ServiceServerProxy handles the connection and management of the INTER-Mediator Service Server.
 * Provides methods for checking, starting, and communicating with the service server process.
 */
class ServiceServerProxy
{
    /** Host for connecting to the service server, from params.php.
     * @var string
     */
    private string $paramsHost;
    /** Port for connecting to the service server, from params.php.
     * @var int
     */
    private int $paramsPort;
    /** Whether to boot the service server with installed Node.js, from params.php.
     * @var bool
     */
    private bool $paramsBoot;
    /** Whether to prevent using the service server, from params.php.
     * @var bool
     */
    private bool $dontUse;
    /**
     * List of error messages.
     * @var array<array-key, mixed>
     */
    private array $errors = [];
    /**
     * List of informational messages.
     * @var array<array-key, mixed>
     */
    private array $messages = [];
    /** Prefix for log and message headers.
     * @var string
     */
    private string $messageHead = "[ServiceServerProxy] ";
    /** Whether to prevent automatic boot of the service server, from params.php.
     * @var bool
     */
    private bool $dontAutoBoot;
    /** Path to the forever log file, from params.php.
     * @var string|null
     */
    private string|null $foreverLog;
    /** Path of a Key file for wss protocol, from params.php.
     * @var string
     */
    private string $serviceServerKey;  // Path of a Key file for wss protocol
    /** Path of a Cert file for wss protocol, from params.php.
     * @var string
     */
    private string $serviceServerCert; // Path of Cert file for wss protocol
    /** Path of CA file for wss protocol, from params.php.
     * @var string
     */
    private string $serviceServerCA; // Path of CA file for wss protocol
    /** Cached DateTime for server info.
     * @var DateTime|null
     */
    private ?DateTime $serverInfoCachedDT = null;
    /** Whether the server info is cached.
     * @var bool
     */
    private bool $serverInfoCached = false;
    /** Cached version code of the service server.
     * @var string|null
     */
    private string|null $ssVersionCode = null;
    /** Whether the boot sequence of the service server has already been tried.
     * @var bool
     */
    private bool $bootAttempted = false;
    /** Singleton instance of ServiceServerProxy.
     * @var ServiceServerProxy|null
     */
    static private ?ServiceServerProxy $gSSPInstance = null;

    /** Returns the singleton instance of ServiceServerProxy.
     * @return ServiceServerProxy Singleton instance.
     */
    static public function instance(): ServiceServerProxy
    {
        if (is_null(ServiceServerProxy::$gSSPInstance)) {
            ServiceServerProxy::$gSSPInstance = new ServiceServerProxy();
        }
        return ServiceServerProxy::$gSSPInstance;
    }

    /** Constructor of this class. Initializes parameters from params.php.
     */
    private function __construct()
    {
        $this->paramsHost = Params::getParameterValue("serviceServerConnect", "http://localhost");
        $this->paramsPort = Params::getParameterValue("serviceServerPort", 11478);
        $this->paramsBoot = Params::getParameterValue("bootWithInstalledNode", false);
        $this->dontAutoBoot = Params::getParameterValue("preventSSAutoBoot", false);
        $this->dontUse = Params::getParameterValue("notUseServiceServer", true);
        $this->foreverLog = Params::getParameterValue("foreverLog", null);
        $this->serviceServerKey = Params::getParameterValue("serviceServerKey", '');
        $this->serviceServerCert = Params::getParameterValue("serviceServerCert", '');
        $this->serviceServerCA = Params::getParameterValue("serviceServerCA", '');
        $this->messages[] = $this->messageHead . 'instantiated the ServiceServerProxy class';
    }

    /** Clears the message array.
     * @return void
     */
    public function clearMessages(): void
    {
        $this->messages = [];
    }

    /** Clears the error array.
     * @return void
     */
    public function clearErrors(): void
    {
        $this->errors = [];
    }

    /** Gets the message array.
     * @return array<string> List of messages.
     */
    public function getMessages(): array
    {
        return $this->messages;
    }

    /** Gets the error array.
     * @return array<string> List of errors.
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /** Checks if the service server is available and starts it if necessary.
     * Handles server booting and waiting for activation.
     * @return bool True if the server is available, false otherwise.
     */
    public function checkServiceServer(): bool
    {
        if ($this->dontUse) {
            return false;
        } else if ($this->isActive()) {
            return true;
        } else if ($this->dontAutoBoot || $this->bootAttempted) {
            return false;
        } else {
            $this->bootAttempted = true;
            if (!$this->isServerStartable()) { // Check the home directory can be writable.
                $userName = IMUtil::getServerUserName();
                $userHome = IMUtil::getServerUserHome();
                $message = $this->messageHead . "Service Server can't boot because the root directory " .
                    "({$userHome}) of the web server user ({$userName})  isn't writable.";
                $this->messages[] = $message;
                return false;
            }
            $isStartCLI = false;
            if (php_sapi_name() == 'cli') { // It's executing with a command line interface.
                $message = $this->messageHead . "php_sapi_name() returns=" . php_sapi_name();
                $this->messages[] = $message;
                $isStartCLI = true; // Do nothing; that is no try to boot the service server.
            }

            $waitSec = 3;
            $startTime = time();
            $counterInit = $counter = $isStartCLI ? 1 : 5;
            $isStartServer = false;
            $isFirstCheck = true;
            while (!$this->isActive(!$isFirstCheck)) {
                $isFirstCheck = false;
                if (!$isStartServer && !$isStartCLI) {
                    $this->startServer();
                    $isStartServer = true;
                }
                $counter -= 1;

                if ($counter < 1) {
                    $message = $this->messageHead . "Service Server couldn't boot in spite of {$counterInit} times trial.";
                    $this->errors[] = $message;
                    return false;
                }

                if (time() - $startTime > $waitSec) {
                    $message = $this->messageHead . 'Service Server could not be available for timeout.';
                    $this->errors[] = $message;
                    return false;
                }
                sleep(1);
            }
            return true;
        }
    }

    /** Checks if the Service Server is active and responding.
     * @param bool $forceCheck Whether to bypass the cached result and check again.
     * @return bool True if the server is active, false otherwise.
     */
    public function isActive(bool $forceCheck = false): bool
    {
        if ($this->dontUse) {
            $this->messages[] = $this->messageHead . 'Service Server is NOT used.';
            return false;
        }

        if (!$forceCheck && !is_null($this->serverInfoCachedDT)) {
            return $this->serverInfoCached;
        }
        $this->serverInfoCachedDT = new DateTime();

        $this->messages[] = $this->messageHead . 'Check server working:';

        $result = $this->callServer("info", []);
        /* Example of returned string:
         * Request Version: f413bb8852485e3dccdf04d76a95b1afb6b6cf601fdd26e33f87ce6b75460780
         * Server Version: f413bb8852485e3dccdf04d76a95b1afb6b6cf601fdd26e33f87ce6b75460780
         */
        if (!$result) { // Apparently Service Server doesn't boot.
            //$this->startServer();
            $this->serverInfoCached = false;
        } else { // Service Server is booted.
            $this->serverInfoCached = true;
            if (!str_contains(strval($result), "Service Server is active.")) {
                $this->errors[] = $this->messageHead . 'Server respond an irregular message.';
                $this->serverInfoCached = false;
            }
        }
        return $this->serverInfoCached;
    }

    /**
     * Calls the service server with the specified path and post-data.
     * @param string $path Path for the server request.
     * @param array<array-key, mixed>|null $postData Data to be sent with the request.
     * @return string|bool Response from the server, or false on failure.
     */
    private function callServer(string $path, array|null $postData = null): string|bool
    {
        $url = "{$this->paramsHost}:{$this->paramsPort}/{$path}";
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5
        ]);
        if (is_array($postData)) {
            $postData['vcode'] = $this->getSSVersionCode();
            curl_setopt($ch, CURLOPT_POST, TRUE);
            $postData = json_encode($postData);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData ? $postData : '');
            curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        }
        $result = curl_exec($ch);
        $this->messages[] = $this->messageHead . "URL:$url, Result:$result";
        $info = curl_getinfo($ch);
        if (curl_errno($ch) !== CURLE_OK || $info['http_code'] !== 200) {
            $this->messages[] = $this->messageHead . 'Absent Service Server or Communication Problems.';
            $this->messages[] = $this->messageHead . curl_error($ch);
            return false;
        }
        return $result;
    }

    /** Executes a command on the server.
     * @param string $command Command to be executed.
     * @return void
     */
    private function executeCommand(string $command): void
    {
        $imPath = IMUtil::pathToINTERMediator();
        //putenv('FOREVER_ROOT=' . IMUtil::getServerUserHome());
        if ($this->paramsBoot) {
            putenv('PATH=' . realpath($imPath . "/node_modules/.bin") .
                (IMUtil::isPHPExecutingWindows() ? ';' : ':') . getenv('PATH'));
        } else {
            putenv('PATH=' . realpath($imPath . "/vendor/bin") .
                (IMUtil::isPHPExecutingWindows() ? ';' : ':') . realpath($imPath . "/node_modules/.bin") .
                (IMUtil::isPHPExecutingWindows() ? ';' : ':') . getenv('PATH'));
        }
        $this->messages[] = $this->messageHead . "PATH = " . getenv('PATH');
        $this->messages[] = $this->messageHead . "Command: {$command}";
        $result = [];
        $returnValue = 0;
        $currentDir = getcwd();
        chdir($imPath);
        $this->messages[] = $this->messageHead . "PWD = " . getcwd();
        exec($command, $result, $returnValue);
        if ($currentDir !== false) {
            chdir($currentDir);
        }
        $this->messages[] = $this->messageHead . "Returns: {$returnValue}, Output:" . implode("/", $result);
        error_log("Service Server tried to boot: {$command}");
    }

    /** Checks if the server is startable.
     * @return bool True if the server is startable, false otherwise.
     */
    private function isServerStartable(): bool
    {
        $homeDir = IMUtil::getServerUserHome();
        if (file_exists($homeDir) && is_dir($homeDir) && is_writable($homeDir)) {
            return true;
        }
        return false;
    }

    /** Starts the service server.
     * @return void
     */
    private function startServer(): void
    {
        $this->messages[] = $this->messageHead . "startServer() called";
        $nodemon = IMUtil::isPHPExecutingWindows() ? "nodemon.cmd" : "nodemon";
        $scriptPath = "src/js/Service_Server.js";
        if (IMUtil::isPHPExecutingWindows()) {
            $nodemon = str_replace("/", DIRECTORY_SEPARATOR, $nodemon);
            $scriptPath = str_replace("/", DIRECTORY_SEPARATOR, $scriptPath);
        }
        $scriptDir = dirname($scriptPath);

        $logFile = $this->foreverLog ?? (tempnam(sys_get_temp_dir(), 'IMSS-') . ".log");
        $options = "--watch " . escapeshellarg($scriptDir);
        $hostName = $_SERVER['HTTP_HOST'] ?? '*';
        if (!preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $hostName)) {
            $this->messages[] = $this->messageHead . "Irregular Host header ({$hostName}) is ignored.";
            $hostName = '*';
        }
        $originURL = (isset($_SERVER['HTTPS']) ? "https://" : "http://") . $hostName;
        $cmd = escapeshellarg($nodemon) . " {$options} " . escapeshellarg($scriptPath) . " "
            . escapeshellarg(strval($this->paramsPort)) . " " . escapeshellarg($originURL);
        if ($this->serviceServerKey && $this->serviceServerCert) {
            $cmd .= " " . escapeshellarg($this->serviceServerKey);
            $cmd .= " " . escapeshellarg($this->serviceServerCert);
            $cmd .= " " . escapeshellarg($this->serviceServerCA);
        }
        $this->executeCommand("{$cmd} >> " . escapeshellarg($logFile) . " &");
    }

    /**
     * Validates an expression on the service server.
     * @param string $expression Expression to be validated.
     * @param array<array-key, mixed> $values Values for the expression.
     * @return bool True if the expression is valid, false otherwise.
     */
    public function validate(string $expression, array $values): bool
    {
        if ($this->dontUse) {
            $this->messages[] = $this->messageHead . 'Service Server is NOT used.';
            return true;
        }

        $this->messages[] = $this->messageHead . 'Validation start:' . $expression . ' with ' . var_export($values, true);

        $result = $this->callServer("eval", ["expression" => $expression, "values" => $values]);
        if ($result === false) {
            return false;
        }
        $trimmedResult = trim(strval($result));
        if ($trimmedResult !== 'true' && $trimmedResult !== 'false') {
            $this->errors[] = $this->messageHead . 'Server respond an irregular message.';
            return false;
        }
        return $trimmedResult === 'true';
    }

    /**
     * Synchronizes data with the service server.
     * @param array<array-key, mixed> $channels Channels to be synchronized.
     * @param string $operation Operation to be performed.
     * @param array<array-key, mixed> $data Data to be synchronized.
     * @return bool True if the synchronization is successful, false otherwise.
     */
    public function sync(array $channels, string $operation, array $data): bool
    {
        $logger = Logger::getInstance();
        $logger->setDebugMessage("[ServiceServerProxy] sync");
        if (!$this->checkServiceServer()) {
            $logger->setDebugMessage("[ServiceServerProxy] return false");
            return false;
        }
        $result = $this->callServer("trigger", ['clients' => $channels, 'operation' => $operation, 'data' => $data]);
        $logger->setDebugMessage("[ServiceServerProxy] callServer result={$result}");
        return $result !== false;
    }

    /** Gets the version code of the service server.
     * @return string Version code.
     */
    private function getSSVersionCode(): string
    {
        if (!is_null($this->ssVersionCode)) {
            return $this->ssVersionCode;
        }
        $contents = file_get_contents(IMUtil::pathToINTERMediator() . "/composer.json");
        $composer = json_decode($contents ?: '');
        $time = (is_object($composer) && isset($composer->time)) ? $composer->time : '';
        $version = (is_object($composer) && isset($composer->version)) ? $composer->version : '';
        $this->ssVersionCode = hash("sha256", $time . $version);
        return $this->ssVersionCode;
    }
}
