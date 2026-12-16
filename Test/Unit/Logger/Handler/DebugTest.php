<?php
/**
 * @package     VladFlonta\WebApiLog
 * @license     http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace VladFlonta\WebApiLog\Test\Unit\Logger\Handler;

use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;
use VladFlonta\WebApiLog\Logger\Handler\Debug;

class DebugTest extends TestCase
{
    /** @var string */
    private $logDir;

    protected function setUp(): void
    {
        $this->logDir = sys_get_temp_dir() . '/webapi_log_test_' . uniqid() . '/';
    }

    protected function tearDown(): void
    {
        (new \Magento\Framework\Filesystem\Driver\File())->deleteDirectory($this->logDir);
    }

    public function testLogFileStartsWithPhpExitGuard(): void
    {
        $config = $this->createMock(\VladFlonta\WebApiLog\Model\Config::class);
        $config->method('getSavePath')->willReturn('webapi_rest');
        $logDirectory = $this->createMock(\Magento\Framework\Filesystem\Directory\ReadInterface::class);
        $logDirectory->method('getAbsolutePath')->willReturn($this->logDir);
        $filesystem = $this->createMock(\Magento\Framework\Filesystem::class);
        $filesystem->method('getDirectoryRead')->willReturn($logDirectory);
        $handler = new Debug($config, new \Magento\Framework\Filesystem\Driver\File(), $filesystem);

        $handler->handle(new LogRecord(new \DateTimeImmutable(), 'webapi_logger', Level::Debug, '', [
            'is_api' => true,
            'request' => [
                'method' => 'POST',
                'uri' => '/rest/V1/orders',
                'version' => '1.1',
                'headers' => [],
                'body' => '<?php echo "injected"; ?>',
            ],
            'response' => ['headers' => [], 'body' => ''],
        ]));

        $logFiles = glob($this->logDir . 'webapi_rest/orders/*.log') ?: [];
        $this->assertCount(1, $logFiles);
        $this->assertStringStartsWith(Debug::PHP_EXIT_GUARD . 'POST /rest/V1/orders', (string)file_get_contents($logFiles[0]));
    }
}
