<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\CloudComponents\Test\Unit\Console\Command;

use Magento\CloudComponents\Console\Command\ConfigShowEntityUrlsCommand;
use Magento\CloudComponents\Model\UrlFinderFactory;
use Magento\CloudComponents\Model\UrlFinderInterface;
use Magento\Framework\App\State;
use Magento\Framework\Console\Cli;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * @inheritDoc
 */
#[AllowMockObjectsWithoutExpectations]
class ConfigShowEntityUrlsCommandTest extends TestCase
{
    /**
     * @var StoreManagerInterface|MockObject
     */
    private $storeManagerMock;

    /**
     * @var UrlFinderFactory|MockObject
     */
    private $urlFinderFactoryMock;

    /**
     * @var CommandTester
     */
    private $commandTester;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->storeManagerMock = $this->createMock(StoreManagerInterface::class);
        $this->urlFinderFactoryMock = $this->createMock(UrlFinderFactory::class);

        $this->commandTester = new CommandTester(new ConfigShowEntityUrlsCommand(
            $this->storeManagerMock,
            $this->urlFinderFactoryMock,
            $this->createMock(State::class)
        ));
    }

    /**
     * Tests that disabled stores are skipped when store ids are not provided.
     *
     * @param string $entityType
     * @dataProvider entityTypeDataProvider
     */
    #[DataProvider('entityTypeDataProvider')]
    public function testExecuteSkipsDisabledStores(string $entityType): void
    {
        $activeStore = $this->createStore(1);
        $this->storeManagerMock->expects($this->once())
            ->method('getStores')
            ->willReturn([1 => $activeStore, 2 => $this->createStore(0)]);
        $this->expectUrlFinderForStores($entityType, [$activeStore]);

        $this->assertEquals(Cli::RETURN_SUCCESS, $this->commandTester->execute(['--entity-type' => $entityType]));
        $this->assertEquals(['http://site.com/page'], json_decode($this->commandTester->getDisplay(), true));
    }

    /**
     * Tests that disabled stores are skipped when store ids are provided.
     *
     * @param string $entityType
     * @dataProvider entityTypeDataProvider
     */
    #[DataProvider('entityTypeDataProvider')]
    public function testExecuteSkipsDisabledStoresFromOption(string $entityType): void
    {
        $activeStore = $this->createStore('1');
        $this->storeManagerMock->expects($this->never())
            ->method('getStores');
        $this->storeManagerMock->expects($this->exactly(2))
            ->method('getStore')
            ->willReturnMap([
                ['active', $activeStore],
                ['disabled', $this->createStore('0')],
            ]);
        $this->expectUrlFinderForStores($entityType, [$activeStore]);

        $this->assertEquals(Cli::RETURN_SUCCESS, $this->commandTester->execute([
            '--entity-type' => $entityType,
            '--store-id' => ['disabled', 'active'],
        ]));
    }

    /**
     * Provides supported entity types.
     *
     * @return array
     */
    public static function entityTypeDataProvider(): array
    {
        return [
            'category' => ['category'],
            'cms page' => ['cms-page'],
            'product' => ['product'],
        ];
    }

    /**
     * Creates store mock with given status.
     *
     * @param int|string $isActive
     * @return Store
     */
    private function createStore($isActive): Store
    {
        $storeMock = $this->createMock(Store::class);
        $storeMock->method('getIsActive')->willReturn($isActive);

        return $storeMock;
    }

    /**
     * Expects that url finder is created only for given stores.
     *
     * @param string $entityType
     * @param array $stores
     * @return void
     */
    private function expectUrlFinderForStores(string $entityType, array $stores): void
    {
        $urlFinderMock = $this->createMock(UrlFinderInterface::class);
        $urlFinderMock->method('get')->willReturn(['http://site.com/page']);

        $this->urlFinderFactoryMock->expects($this->once())
            ->method('create')
            ->with($entityType, $this->callback(static function (array $data) use ($stores): bool {
                return array_values($data['stores']) === $stores;
            }))
            ->willReturn($urlFinderMock);
    }
}
