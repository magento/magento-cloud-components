<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\CloudComponents\Model\UrlFinder;

use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\CloudComponents\Model\UrlFinderInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\UrlRewrite\Controller\Adminhtml\Url\Rewrite;

/**
 * Returns urls of enabled categories by given stores
 */
class Category implements UrlFinderInterface
{
    /**
     * @var CollectionFactory
     */
    private $collectionFactory;

    /**
     * @var RewriteUrlProvider
     */
    private $rewriteUrlProvider;

    /**
     * @var StoreInterface[]
     */
    private $stores;

    /**
     * @param CollectionFactory $collectionFactory
     * @param RewriteUrlProvider $rewriteUrlProvider
     * @param StoreInterface[] $stores
     */
    public function __construct(
        // @phpstan-ignore-next-line
        CollectionFactory $collectionFactory,
        RewriteUrlProvider $rewriteUrlProvider,
        array $stores
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->rewriteUrlProvider = $rewriteUrlProvider;
        $this->stores = $stores;
    }

    /**
     * Returns urls of enabled categories by given stores
     *
     * @return array
     */
    public function get(): array
    {
        $urls = [];

        foreach ($this->stores as $store) {
            $activeIds = $this->collectionFactory->create()
                ->setStoreId($store->getId())
                ->addIsActiveFilter()
                ->getAllIds();
            $urls[] = $this->rewriteUrlProvider->getUrls($store, Rewrite::ENTITY_TYPE_CATEGORY, $activeIds);
        }

        return array_merge(...$urls);
    }
}
