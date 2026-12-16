<?php
/**
 * @package     VladFlonta\WebApiLog
 * @license     http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace VladFlonta\WebApiLog\Test\Unit\Plugin\Rest;

use Laminas\Http\Headers;
use PHPUnit\Framework\TestCase;
use VladFlonta\WebApiLog\Plugin\Rest\Api;

class ApiTest extends TestCase
{
    public function testSecretHeadersAreMaskedInLogContext(): void
    {
        $config = $this->createMock(\VladFlonta\WebApiLog\Model\Config::class);
        $config->method('getEnable')->willReturn(true);
        $apiLogger = $this->createMock(\VladFlonta\WebApiLog\Logger\Handler::class);
        $loggedContext = null;
        $apiLogger->method('debug')->willReturnCallback(function ($message, $context) use (&$loggedContext) {
            $loggedContext = $context;
        });
        $plugin = new Api(
            $this->createMock(\Psr\Log\LoggerInterface::class),
            $config,
            $apiLogger,
            $this->createMock(\Magento\Framework\App\RequestInterface::class),
            $this->createMock(\VladFlonta\WebApiLog\Model\Service\Resolver::class)
        );

        $request = $this->createMock(\Magento\Framework\Webapi\Rest\Request::class);
        $request->method('getPathInfo')->willReturn('/V1/orders');
        $request->method('getHeaders')->willReturn(Headers::fromString(
            "Authorization: Bearer token123\r\nCookie: PHPSESSID=session456\r\nAccept: application/json\r\n"
        ));
        $plugin->aroundDispatch(
            $this->createMock(\Magento\Webapi\Controller\Rest::class),
            function () {
            },
            $request
        );

        $response = $this->createMock(\Magento\Framework\Webapi\Rest\Response::class);
        $response->method('getHeaders')->willReturn(Headers::fromString(
            "Set-Cookie: PHPSESSID=session789\r\nContent-Type: application/json\r\n"
        ));
        $plugin->afterSendResponse($response, null);

        $requestHeaders = $loggedContext['request']['headers'];
        $responseHeaders = $loggedContext['response']['headers'];
        $this->assertSame('Bearer t<SHA256:' . hash('sha256', 'token123') . '>3', $requestHeaders['Authorization']);
        $this->assertSame('P<SHA256:' . hash('sha256', 'PHPSESSID=session456') . '>6', $requestHeaders['Cookie']);
        $this->assertSame(['P<SHA256:' . hash('sha256', 'PHPSESSID=session789') . '>9'], $responseHeaders['Set-Cookie']);
        $this->assertSame('application/json', $requestHeaders['Accept']);
        $this->assertSame('application/json', $responseHeaders['Content-Type']);
    }
}
