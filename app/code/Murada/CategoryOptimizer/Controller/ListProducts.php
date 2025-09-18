<?php
namespace Murada\CategoryOptimizer\Controller;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\App\CacheInterface;
use Psr\Log\LoggerInterface;
use Magento\Framework\Cache\Tag\TagScopeResolverInterface;

class ListProducts implements HttpGetActionInterface
{
    protected $jsonFactory;
    protected $productRepository;
    protected $searchCriteriaBuilder;
    protected $filterBuilder;
    protected $cache;
    protected $logger;
    protected $cacheTagResolver;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        ProductRepositoryInterface $productRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        FilterBuilder $filterBuilder,
        CacheInterface $cache,
        LoggerInterface $logger,
        TagScopeResolverInterface $cacheTagResolver
    ) {
        $this->jsonFactory = $jsonFactory;
        $this->productRepository = $productRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->filterBuilder = $filterBuilder;
        $this->cache = $cache;
        $this->logger = $logger;
        $this->cacheTagResolver = $cacheTagResolver;
    }

    /**
     * Example usage:
     * GET /categoryoptimizer/list?category_id=12&page=1&per_page=20
     *
     * Notes:
     * - Uses SearchCriteria with filter on 'category_ids' attribute (indexed) so ES handles heavy lifting.
     * - Caches results by (category,page,per_page) key with TAG 'catalog_category_<id>'.
     */
    public function execute()
    {
        $resultJson = $this->jsonFactory->create();

        $request = $this->jsonFactory->getObjectManager()->get(\Magento\Framework\App\RequestInterface::class);
        $categoryId = (int) $request->getParam('category_id');
        $page = max(1, (int) $request->getParam('page', 1));
        $perPage = (int) $request->getParam('per_page', 20);
        if ($perPage <= 0 || $perPage > 500) {
            $perPage = 20; // enforce safe limit
        }

        if (!$categoryId) {
            return $resultJson->setData([
                'success' => false,
                'message' => 'category_id is required'
            ])->setHttpResponseCode(400);
        }

        $cacheKey = sprintf('catopt_products_c%u_p%u_ps%u', $categoryId, $page, $perPage);
        $cached = $this->cache->load($cacheKey);
        if ($cached) {
            try {
                $data = json_decode($cached, true);
                return $resultJson->setData(['success' => true, 'cached' => true, 'data' => $data]);
            } catch (\Exception $e) {
                $this->logger->warning('Cache decode failed: ' . $e->getMessage());
                // fallthrough to fresh fetch
            }
        }

        try {
            // Filter by category via 'category_ids' attribute (Elasticsearch will process this efficiently)
            $filter = $this->filterBuilder
                ->setField('category_ids')
                ->setConditionType('eq')
                ->setValue($categoryId)
                ->create();

            $this->searchCriteriaBuilder->addFilters([$filter]);
            $this->searchCriteriaBuilder->setCurrentPage($page);
            $this->searchCriteriaBuilder->setPageSize($perPage);

            // optionally add sorting or attribute filters here
            $searchCriteria = $this->searchCriteriaBuilder->create();

            $searchResults = $this->productRepository->getList($searchCriteria);
            $items = [];
            foreach ($searchResults->getItems() as $product) {
                // only expose minimal fields to reduce payload
                $items[] = [
                    'id' => (int) $product->getId(),
                    'sku' => $product->getSku(),
                    'name' => $product->getName(),
                    'price' => (float) $product->getPrice()
                ];
            }

            $payload = [
                'total_count' => (int) $searchResults->getTotalCount(),
                'page' => $page,
                'per_page' => $perPage,
                'items' => $items
            ];

            // Cache with tags so that invalidation possible when category changes.
            // TTL in seconds — tune as needed (e.g., 60s - 3600s)
            $ttl = 300;
            $this->cache->save(json_encode($payload), $cacheKey, ['catalog_category_' . $categoryId], $ttl);

            return $resultJson->setData(['success' => true, 'cached' => false, 'data' => $payload]);
        } catch (\Throwable $e) {
            $this->logger->error('CategoryOptimizer error: ' . $e->getMessage());
            return $resultJson->setData([
                'success' => false,
                'message' => 'Internal error'
            ])->setHttpResponseCode(500);
        }
    }
}