<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\CloudComponents\Model;

use Magento\Framework\ObjectManagerInterface;
use Magento\UrlRewrite\Controller\Adminhtml\Url\Rewrite;

/**
 * Creates UrlFinder objects depends on entity type.
 */
class UrlFinderFactory
{
    /**
     * Object manager
     *
     * @var ObjectManagerInterface
     */
    private $objectManager;

    /**
     * @var array
     */
    private static $classMap = [
        Rewrite::ENTITY_TYPE_CMS_PAGE => UrlFinder\CmsPage::class,
        Rewrite::ENTITY_TYPE_CATEGORY => UrlFinder\Category::class,
        Rewrite::ENTITY_TYPE_PRODUCT => UrlFinder\Product::class,
    ];

    /**
     * @param ObjectManagerInterface $objectManager
     */
    public function __construct(ObjectManagerInterface $objectManager)
    {
        $this->objectManager = $objectManager;
    }

    /**
     * Creates UrlFinder objects depends on entity type.
     *
     * @param string $entityType
     * @param array $data
     * @return mixed
     */
    public function create(string $entityType, array $data): UrlFinderInterface
    {
        if (!isset(self::$classMap[$entityType])) {
            throw new \UnexpectedValueException('Wrong entity type.');
        }

        $arguments = ['stores' => $data['stores']];

        if ($entityType === Rewrite::ENTITY_TYPE_PRODUCT) {
            $arguments['productSku'] = $data['productSku'];
            $arguments['productLimit'] = $data['productLimit'];
        }

        return $this->objectManager->create(self::$classMap[$entityType], $arguments);
    }
}
