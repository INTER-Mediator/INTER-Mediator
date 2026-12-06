<?php
/*
 * Created by JetBrains PhpStorm.
 * User: msyk
 * Date: 11/12/14
 * Time: 14:21
 * Unit Test by PHPUnit (http://phpunit.de)
 *
 */

require_once(dirname(__FILE__) . '/../DB_PDO_Test_Common.php');

use INTERMediator\DB\Proxy;

class DB_PDO_MySQL_Test extends DB_PDO_Test_Common
{
    /**
     * The dsn.
     *
     * @var string
     */
    public string $dsn;

    /**
     * Is My SQL.
     *
     * @return bool True on success, false otherwise.
     */
    public function isMySQL(): bool
    {
        return true;
    }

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

        $this->dsn = 'mysql:host=localhost;dbname=test_db;charset=utf8mb4';
        if (getenv('TRAVIS') === 'true') {
            $this->dsn = 'mysql:host=localhost;dbname=test_db;charset=utf8mb4';
        } else if (getenv('GITHUB_ACTIONS') === 'true') {
            $this->dsn = 'mysql:host=127.0.0.1;dbname=test_db;charset=utf8mb4';
        } else if (file_exists('/etc/alpine-release')) {
            $this->dsn = 'mysql:dbname=test_db;host=127.0.0.1';
        } else if (file_exists('/etc/redhat-release')) {
            $this->dsn = 'mysql:unix_socket=/var/lib/mysql/mysql.sock;dbname=test_db;charset=utf8mb4';
        }
    }

    /**
     * Set up the DB proxy for access.
     *
     * @param string $contextName The context name.
     * @param int $maxRecord The max record.
     * @param string|null $subContextName The sub context name.
     * @return void
     */
    function dbProxySetupForAccess(string $contextName, int $maxRecord, string|null $subContextName = null): void
    {
        $this->schemaName = "";
        $contexts = array(
            array(
                'records' => $maxRecord,
                'name' => $contextName,
                'view' => $contextName,
                'table' => $contextName,
                'key' => 'id',
                'repeat-control' => is_null($subContextName) ? 'copy' : "copy-{$subContextName}",
                'sort' => array(
                    array('field' => 'id', 'direction' => 'asc'),
                ),
            )
        );
        if (!is_null($subContextName)) {
            $contexts[] = array(
                'records' => $maxRecord,
                'name' => $subContextName,
                'view' => $subContextName,
                'table' => $subContextName,
                'key' => 'id',
                'relation' => array(
                    "foreign-key" => "{$contextName}_id",
                    "join-field" => "id",
                    "operator" => "=",
                ),
            );
        }
        $options = null;
        $dbSettings = array(
            'db-class' => 'PDO',
            'dsn' => $this->dsn,
            'user' => 'web',
            'password' => 'password',
        );
        $this->db_proxy = new Proxy(true);
        $resultInit = $this->db_proxy->initialize($contexts, $options, $dbSettings, 2, $contextName);
        $this->assertNotFalse($resultInit, 'Proxy::initialize must return true.');
    }

    /**
     * Set up the DB proxy for access Set Key.
     *
     * @param string $contextName The context name.
     * @param int $maxRecord The max record.
     * @param string $keyName The key name.
     * @return void
     */
    function dbProxySetupForAccessSetKey(string $contextName, int $maxRecord, string $keyName): void
    {
        $this->schemaName = "";
        $contexts = array(
            array(
                'records' => $maxRecord,
                'name' => $contextName,
                'view' => $contextName,
                'table' => $contextName,
                'key' => $keyName,
                'sort' => array(
                    array('field' => $keyName, 'direction' => 'asc'),
                ),
            )
        );
        $options = null;
        $dbSettings = array(
            'db-class' => 'PDO',
            'dsn' => $this->dsn,
            'user' => 'web',
            'password' => 'password',
        );
        $this->db_proxy = new Proxy(true);
        $resultInit = $this->db_proxy->initialize($contexts, $options, $dbSettings, 2, $contextName);
        $this->assertNotFalse($resultInit, 'Proxy::initialize must return true.');
    }

    /**
     * Set up the DB proxy for auth.
     *
     * @return void
     */
    function dbProxySetupForAuth(): void
    {
        $this->schemaName = "";
        $this->db_proxy = new Proxy(true);
        $resultInit = $this->db_proxy->initialize(
            array(
                array(
                    'records' => 1000,
                    'paging' => true,
                    'name' => 'person',
                    'key' => 'id',
                    'query' => array( /* array( 'field'=>'id', 'value'=>'5', 'operator'=>'eq' ),*/),
                    'sort' => array(array('field' => 'id', 'direction' => 'asc'),),
                    'sequence' => 'im_sample.serial',
                )
            ),
            array(
                'authentication' => array( // table only, for all operations
                    'user' => array('user1'), // Itemize permitted users
                    'group' => array('group2'), // gropu2 contain user4 and user5
                    'user-table' => 'authuser', // Default value
                    'group-table' => 'authgroup',
                    'corresponding-table' => 'authcor',
                    'challenge-table' => 'issuedhash',
                    'authexpired' => '300', // Set as seconds.
                    'storing' => 'credential', // 'cookie'(default), 'cookie-domainwide', 'none'
                    'is-required-2FA' => false,
                    'email-as-username' => true,
                ),
            ),
            array(
                'db-class' => 'PDO',
                'dsn' => $this->dsn,
                'user' => 'web',
                'password' => 'password',
            ),
            2,
            'person'
        );
        $this->assertNotFalse($resultInit, 'Proxy::initialize must return true.');
    }

    /**
     * Set up the DB proxy for aggregation.
     *
     * @return void
     */
    function dbProxySetupForAggregation(): void
    {
        $this->schemaName = "";
        $this->db_proxy = new Proxy(true);
        $resultInit = $this->db_proxy->initialize(
            array(
                array(
                    'name' => 'summary',
                    'view' => 'saleslog',
                    'query' => array(
                        array('field' => 'dt', 'operator' => '>=', 'value' => '2010-01-01',),
                        array('field' => 'dt', 'operator' => '<', 'value' => '2010-02-01',),
                    ),
                    'sort' => array(
                        array('field' => 'total', 'direction' => 'desc'),
                    ),
                    'records' => 10,
                    'aggregation-select' => "item_master.name as item_name,sum(total) as total",
                    'aggregation-from' => "saleslog inner join item_master on saleslog.item_id=item_master.id",
                    'aggregation-group-by' => "item_id",
                ),
            ),
            null,
            array(
                'db-class' => 'PDO',
                'dsn' => $this->dsn,
                'user' => 'web',
                'password' => 'password',
            ),
            2,
            "summary"
        );
        $this->assertNotFalse($resultInit, 'Proxy::initialize must return true.');
    }

    /**
     * Set up the DB proxy for condition.
     *
     * @param array<array<string, number|string|bool|null>>|null $queryArray The query array.
     * @return void
     */
    function dbProxySetupForCondition(array|null $queryArray): void
    {
        $this->schemaName = "";
        $contextName = 'testtable';
        $contexts = array(
            array(
                'records' => 10000000,
                'name' => $contextName,
                'key' => 'id',
            )
        );
        if (!is_null($queryArray)) {
            $contexts[0]['query'] = $queryArray;
        }
        $options = null;
        $dbSettings = array(
            'db-class' => 'PDO',
            'dsn' => $this->dsn,
            'user' => 'web',
            'password' => 'password',
        );
        $this->db_proxy = new Proxy(true);
        $resultInit = $this->db_proxy->initialize($contexts, $options, $dbSettings, 2, $contextName);
        $this->assertNotFalse($resultInit, 'Proxy::initialize must return true.');
    }

    /**
     * The sql set clause 1.
     *
     * @var string
     */
    protected string $sqlSETClause1 = "(`num1`,`num2`,`date1`,`date2`,`time1`,`time2`,`dt1`,`dt2`,`vc1`,`vc2`,`text1`,`text2`) "
    . "VALUES(100,200,'2022-04-01','2022-04-01','10:21:31','10:21:31','2022-04-01 10:21:31','2022-04-01 10:21:31','TEST','TEST','TEST','TEST')";
    /**
     * The sql set clause 2.
     *
     * @var string
     */
    protected string $sqlSETClause2 = "(`num1`,`num2`,`date1`,`date2`,`time1`,`time2`,`dt1`,`dt2`,`vc1`,`vc2`,`text1`,`text2`) "
    . "VALUES(0,NULL,'',NULL,'',NULL,'',NULL,'',NULL,NULL,NULL)";
    /**
     * The sql set clause 3.
     *
     * @var string
     */
    protected string $sqlSETClause3 = "(`num1`,`num2`,`date1`,`date2`,`time1`,`time2`,`dt1`,`dt2`,`vc1`,`vc2`,`text1`,`text2`) "
    . "VALUES(0,0,'','','','','','','','','','')";

    /**
     * The lc condition like.
     *
     * @var string
     */
    protected string $lcConditionLike = '((("num0" = \'100\' OR "num0" < \'300\') AND ("num1" = 100 OR "num1" < 300))'
    . ' AND (("num1" LIKE \'%999%\')))';
}