<?php
namespace Murada\CmsCategoryProducts\Block;

use Magento\Framework\View\Element\Template;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Framework\Url\Helper\Data as UrlHelper;

class CategoryProducts extends Template
{
    protected $productCollectionFactory;
    protected $categoryFactory;
    protected $urlHelper;

    public function __construct(
        Template\Context $context,
        CollectionFactory $productCollectionFactory,
        CategoryFactory $categoryFactory,
        UrlHelper $urlHelper,
        array $data = []
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->categoryFactory = $categoryFactory;
        $this->urlHelper = $urlHelper;
        parent::__construct($context, $data);
    }

    /**
     * Get product collection from category
     */
    public function getProductCollection()
    {
        $categoryId = (int) $this->getData('category_id'); // passed from CMS block
        if (!$categoryId) {
            return [];
        }

        $category = $this->categoryFactory->create()->load($categoryId);
        if (!$category || !$category->getId()) {
            return [];
        }

        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect(['name', 'price', 'small_image'])
                   ->addCategoryFilter($category)
                   ->addAttributeToFilter('status', 1)
                   ->addAttributeToFilter('visibility', ['neq' => 1]) // not invisible
                   ->setPageSize(12); // limit (optional)

        return $collection;
    }

    /**
     * Get Add to Cart URL
     */
    public function getAddToCartUrl($product)
    {
        return $this->getUrl('checkout/cart/add', [
            'product' => $product->getId(),
            $this->urlHelper->getEncodedUrlParamName() => $this->urlHelper->getEncodedUrl($this->_urlBuilder->getCurrentUrl())
        ]);
    }
}