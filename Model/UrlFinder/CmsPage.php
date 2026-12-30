<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\CloudComponents\Model\UrlFinder;

use Magento\CloudComponents\Model\UrlFinderInterface;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Model\ResourceModel\Page\CollectionFactory;
use Magento\Store\Api\Data\StoreInterface;
use Magento\UrlRewrite\Controller\Adminhtml\Url\Rewrite;

/**
 * Returns urls of enabled cms pages by given stores
 */
class CmsPage implements UrlFinderInterface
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
     * Returns urls of enabled cms pages by given stores
     *
     * @return array
     */
    public function get(): array
    {
        $urls = [];
        $activeIds = $this->collectionFactory->create()
            ->addFieldToFilter(PageInterface::IS_ACTIVE, 1)
            ->getAllIds();

        foreach ($this->stores as $store) {
            $urls[] = $this->rewriteUrlProvider->getUrls($store, Rewrite::ENTITY_TYPE_CMS_PAGE, $activeIds);
        }

        return array_merge(...$urls);
    }
}
