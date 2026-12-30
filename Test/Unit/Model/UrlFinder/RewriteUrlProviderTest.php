<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\CloudComponents\Test\Unit\Model\UrlFinder;

use Magento\CloudComponents\Model\UrlFinder\RewriteUrlProvider;
use Magento\CloudComponents\Model\UrlFixer;
use Magento\Framework\UrlFactory;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @inheritDoc
 */
#[AllowMockObjectsWithoutExpectations]
class RewriteUrlProviderTest extends TestCase
{
    /**
     * @var UrlFactory|MockObject
     */
    private $urlFactoryMock;

    /**
     * @var UrlFinderInterface|MockObject
     */
    private $urlFinderMock;

    /**
     * @var UrlFixer|MockObject
     */
    private $urlFixerMock;

    /**
     * @var Store|MockObject
     */
    private $storeMock;

    /**
     * @var RewriteUrlProvider
     */
    private $rewriteUrlProvider;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->urlFactoryMock = $this->createMock(UrlFactory::class);
        $this->urlFinderMock = $this->createMock(UrlFinderInterface::class);
        $this->urlFixerMock = $this->createMock(UrlFixer::class);
        $this->storeMock = $this->createMock(Store::class);
        $this->storeMock->method('getId')->willReturn(2);

        $this->rewriteUrlProvider = new RewriteUrlProvider(
            $this->urlFactoryMock,
            $this->urlFinderMock,
            $this->urlFixerMock
        );
    }

    public function testGetUrlsWithoutEntityIds(): void
    {
        $this->urlFactoryMock->expects($this->never())
            ->method('create');
        $this->urlFinderMock->expects($this->never())
            ->method('findAllByData');

        $this->assertEquals([], $this->rewriteUrlProvider->getUrls($this->storeMock, 'category', []));
    }

    /**
     * Tests building of urls from url rewrites of given entities.
     *
     * @param string $entityType
     * @dataProvider entityTypeDataProvider
     */
    #[DataProvider('entityTypeDataProvider')]
    public function testGetUrls(string $entityType): void
    {
        $urlMock = $this->createMock(UrlInterface::class);
        $urlMock->expects($this->once())
            ->method('setScope')
            ->with(2)
            ->willReturnSelf();
        $urlMock->method('getBaseUrl')->willReturn('http://site.com/magento/');
        $this->urlFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($urlMock);

        $this->urlFinderMock->expects($this->once())
            ->method('findAllByData')
            ->with(['store_id' => 2, 'entity_type' => $entityType, 'entity_id' => ['10', '20']])
            ->willReturn([$this->createUrlRewrite('path1'), $this->createUrlRewrite('path2')]);

        $this->urlFixerMock->expects($this->exactly(2))
            ->method('run')
            ->willReturnMap([
                [$this->storeMock, 'http://site.com/magento/path1', 'http://site.com/path1'],
                [$this->storeMock, 'http://site.com/magento/path2', 'http://site.com/path2'],
            ]);

        $this->assertEquals(
            ['http://site.com/path1', 'http://site.com/path2'],
            $this->rewriteUrlProvider->getUrls($this->storeMock, $entityType, ['10', '20'])
        );
    }

    /**
     * Provides entity types with url rewrites.
     *
     * @return array
     */
    public static function entityTypeDataProvider(): array
    {
        return [
            'category' => ['category'],
            'cms page' => ['cms-page'],
        ];
    }

    /**
     * Creates url rewrite mock with given request path.
     *
     * @param string $requestPath
     * @return UrlRewrite
     */
    private function createUrlRewrite(string $requestPath): UrlRewrite
    {
        $urlRewriteMock = $this->createMock(UrlRewrite::class);
        $urlRewriteMock->method('getRequestPath')->willReturn($requestPath);

        return $urlRewriteMock;
    }
}
