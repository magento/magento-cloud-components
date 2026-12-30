<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\CloudComponents\Model\UrlFinder;

use Magento\CloudComponents\Model\UrlFixer;
use Magento\Framework\UrlFactory;
use Magento\Store\Api\Data\StoreInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;

/**
 * Returns rewrite urls of given entities for the store
 */
class RewriteUrlProvider
{
    /**
     * @var UrlFactory
     */
    private $urlFactory;

    /**
     * @var UrlFinderInterface
     */
    private $urlFinder;

    /**
     * @var UrlFixer
     */
    private $urlFixer;

    /**
     * @param UrlFactory $urlFactory
     * @param UrlFinderInterface $urlFinder
     * @param UrlFixer $urlFixer
     */
    public function __construct(
        UrlFactory $urlFactory,
        UrlFinderInterface $urlFinder,
        UrlFixer $urlFixer
    ) {
        $this->urlFactory = $urlFactory;
        $this->urlFinder = $urlFinder;
        $this->urlFixer = $urlFixer;
    }

    /**
     * Returns rewrite urls by given store, entity type and entity ids
     *
     * @param StoreInterface $store
     * @param string $entityType
     * @param array $entityIds
     * @return array
     */
    public function getUrls(StoreInterface $store, string $entityType, array $entityIds): array
    {
        if (!$entityIds) {
            return [];
        }

        $urls = [];
        $url = $this->urlFactory->create()->setScope($store->getId());
        $urlRewrites = $this->urlFinder->findAllByData([
            UrlRewrite::STORE_ID => $store->getId(),
            UrlRewrite::ENTITY_TYPE => $entityType,
            UrlRewrite::ENTITY_ID => $entityIds
        ]);

        foreach ($urlRewrites as $urlRewrite) {
            $urls[] = $this->urlFixer->run($store, $url->getBaseUrl() . $urlRewrite->getRequestPath());
        }

        return $urls;
    }
}
