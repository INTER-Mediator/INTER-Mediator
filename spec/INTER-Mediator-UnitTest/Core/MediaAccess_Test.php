<?php
/**
 * MediaAccess_Test file
 */

use INTERMediator\DB\Proxy;
use INTERMediator\MediaAccess;
use INTERMediator\Params;
use PHPUnit\Framework\TestCase;

class MediaAccess_Test extends TestCase
{
    /**
     * The mediaaccess.
     *
     * @var MediaAccess
     */
    private MediaAccess $mediaaccess;

    /**
     * Set up the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->mediaaccess = new MediaAccess();
    }

    /**
     * Test as Attachment.
     *
     * @return void
     */
    public function test_asAttachment(): void
    {
        $reflectionClass = new ReflectionClass('\INTERMediator\MediaAccess');
        $disposition = $reflectionClass->getProperty('disposition');

        $expected = 'inline';
        $this->assertSame($expected, $disposition->getValue($this->mediaaccess));

        $expected = 'attachment';
        $attachment = $reflectionClass->getMethod('asAttachment');
        try {
            $attachment->invoke($this->mediaaccess);
        } catch (Exception $e) {

        }
        $this->assertSame($expected, $disposition->getValue($this->mediaaccess));
    }

    /**
     * Test exit As Error.
     *
     * @return void
     */
    public function test_exitAsError(): void
    {
        $reflectionMethod = new ReflectionMethod('\INTERMediator\MediaAccess', 'exitAsError');

        $code = -1;
        $expected = 'Respond HTTP Error.';
        try {
            $reflectionMethod->invokeArgs($this->mediaaccess, array($code));
            $this->fail('No Exception happens');
        } catch (Exception $e) {
            $this->assertSame($expected, $e->getMessage());
        }
    }

    /**
     * Regression test: exitAsError(403) must be handled by the switch (unlike the previously
     * used, unhandled 400), so an HTTP 403 header is actually sent instead of silently falling
     * through to the default 200 response.
     *
     * @return void
     */
    public function test_exitAsError403SendsForbiddenHeader(): void
    {
        $reflectionMethod = new ReflectionMethod('\INTERMediator\MediaAccess', 'exitAsError');

        try {
            $reflectionMethod->invokeArgs($this->mediaaccess, array(403));
            $this->fail('No Exception happens');
        } catch (Exception $e) {
            $this->assertSame('Respond HTTP Error.', $e->getMessage());
        }
        if (!function_exists('xdebug_get_headers')) {
            $this->markTestSkipped('xdebug_get_headers() is unavailable to verify sent headers.');
        }
        $this->assertTrue(http_response_code() === 403, 'Expected a 403 status code to be sent.');
    }

    /**
     * Regression test: a key value that contains '=' (e.g. a base64-padded id) must not be
     * truncated at the first extra '=' when parsing "<context>/<field>=<value>" style targets.
     *
     * @return void
     */
    public function test_analyzeTargetKeepsEqualsSignInKeyValue(): void
    {
        $reflectionMethod = new ReflectionMethod('\INTERMediator\MediaAccess', 'analyzeTarget');
        $target = 'file:///tmp/media/mycontext/id=abc=123';

        $result = $reflectionMethod->invoke($this->mediaaccess, $target);

        $this->assertTrue($result);
        $this->assertSame('mycontext',
            (new ReflectionProperty('\INTERMediator\MediaAccess', 'targetContextName'))
                ->getValue($this->mediaaccess));
        $this->assertSame('id',
            (new ReflectionProperty('\INTERMediator\MediaAccess', 'targetKeyField'))
                ->getValue($this->mediaaccess));
        $this->assertSame('abc=123',
            (new ReflectionProperty('\INTERMediator\MediaAccess', 'targetKeyValue'))
                ->getValue($this->mediaaccess));
    }

    /**
     * Create a Proxy instance for the specified database class.
     *
     * @param string $dbClass Database class name.
     * @param string|null $server Server name of the database specification.
     * @return Proxy
     */
    private function createProxy(string $dbClass, string|null $server = null): Proxy
    {
        $proxy = new Proxy(true);
        $dbSpec = ['db-class' => $dbClass];
        if (!is_null($server)) {
            $dbSpec['server'] = $server;
            $dbSpec['port'] = '443';
            $dbSpec['protocol'] = 'https';
            $dbSpec['user'] = 'web';
            $dbSpec['password'] = 'password';
            $dbSpec['database'] = 'TestDB';
        }
        $proxy->initialize([['name' => 'testtable']], [], $dbSpec, false, 'testtable');
        return $proxy;
    }

    /**
     * SSRF regression test (GHSA-r28f-v6v7-gm9w): with a non-FileMaker backend and no allow-list,
     * any http(s) URL in the 'media' parameter must be rejected.
     *
     * @return void
     */
    public function test_isPermittedURLRejectsArbitraryHostsOnNonFileMaker(): void
    {
        Params::setVar('mediaURLAllowedHosts', null);
        $method = new ReflectionMethod('\INTERMediator\MediaAccess', 'isPermittedURL');
        $proxy = $this->createProxy('NullDB');
        foreach ([
                     'http://127.0.0.1:9932/secret.txt',
                     'http://169.254.169.254/latest/meta-data/iam/security-credentials/',
                     'http://localhost/',
                     'http://[::1]/',
                     'https://internal.example.com/admin',
                     'http://10.0.0.1/',
                 ] as $url) {
            $this->assertFalse($method->invoke($this->mediaaccess, $url, $proxy, []), $url);
        }
    }

    /**
     * Hosts in the 'media-url-allowed-hosts' option or $mediaURLAllowedHosts are permitted, others are rejected.
     *
     * @return void
     */
    public function test_isPermittedURLWithAllowList(): void
    {
        Params::setVar('mediaURLAllowedHosts', null);
        $method = new ReflectionMethod('\INTERMediator\MediaAccess', 'isPermittedURL');
        $proxy = $this->createProxy('NullDB');
        $options = ['media-url-allowed-hosts' => ['images.example.com', 'fms.example.com:8443']];

        $this->assertTrue($method->invoke($this->mediaaccess, 'https://images.example.com/a.png', $proxy, $options));
        $this->assertTrue($method->invoke($this->mediaaccess, 'http://IMAGES.example.com:8080/a.png', $proxy, $options));
        $this->assertTrue($method->invoke($this->mediaaccess, 'https://fms.example.com:8443/a.png', $proxy, $options));
        $this->assertFalse($method->invoke($this->mediaaccess, 'https://fms.example.com/a.png', $proxy, $options));
        $this->assertFalse($method->invoke($this->mediaaccess, 'https://images.example.com.evil.com/a.png', $proxy, $options));
        $this->assertFalse($method->invoke($this->mediaaccess, 'https://images.example.com@127.0.0.1/a.png', $proxy, $options));
        $this->assertFalse($method->invoke($this->mediaaccess, 'http://127.0.0.1\\@images.example.com/a.png', $proxy, $options));
        $this->assertFalse($method->invoke($this->mediaaccess, 'http://127.0.0.1/a.png', $proxy, $options));

        Params::setVar('mediaURLAllowedHosts', ['images.example.com']);
        $this->assertTrue($method->invoke($this->mediaaccess, 'https://images.example.com/a.png', $proxy, []));
        $this->assertFalse($method->invoke($this->mediaaccess, 'https://other.example.com/a.png', $proxy, []));
        Params::setVar('mediaURLAllowedHosts', null);
    }

    /**
     * With FileMaker_DataAPI, the server of the database specification is permitted for container fields.
     *
     * @return void
     */
    public function test_isPermittedURLAllowsFileMakerServer(): void
    {
        Params::setVar('mediaURLAllowedHosts', null);
        $method = new ReflectionMethod('\INTERMediator\MediaAccess', 'isPermittedURL');
        $proxy = $this->createProxy('FileMaker_DataAPI', 'fms.example.com');

        $this->assertTrue($method->invoke($this->mediaaccess,
            'https://fms.example.com/Streaming_SSL/MainDB/ABC.png?RCType=EmbeddedRCFileProcessor', $proxy, []));
        $this->assertTrue($method->invoke($this->mediaaccess, 'https://u:p@localserver/Streaming/x.png', $proxy, []));
        $this->assertFalse($method->invoke($this->mediaaccess, 'http://169.254.169.254/latest/meta-data/', $proxy, []));
    }
}
