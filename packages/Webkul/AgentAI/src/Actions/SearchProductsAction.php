<?php

namespace Webkul\AgentAI\Actions;

use Illuminate\Support\Facades\Log;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\AgentAI\Exceptions\ActionExecutionException;

class SearchProductsAction implements ActionInterface
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected ProductRepository $productRepository
    ) {
    }

    /**
     * Execute the action.
     */
    public function execute(array $parameters, ?int $userId = null): array
    {
        try {
            // Get search query from parameters
            $query = $parameters['query'] ?? '';
            
            if (empty($query)) {
                throw new ActionExecutionException('Search query is required.');
            }

            // Get limit and page from parameters if provided
            $limit = $parameters['limit'] ?? 10;
            $page = $parameters['page'] ?? 1;

            // Get category from parameters if provided
            $category = $parameters['category'] ?? null;

            // Get price range from parameters if provided
            $minPrice = $parameters['min_price'] ?? null;
            $maxPrice = $parameters['max_price'] ?? null;

            // Search products
            $products = $this->productRepository->searchProducts($query, $category, $minPrice, $maxPrice, $limit, $page);

            // Format products for response
            $formattedProducts = [];
            
            foreach ($products as $product) {
                $formattedProducts[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'url_key' => $product->url_key,
                    'price' => $product->price,
                    'special_price' => $product->special_price,
                    'in_stock' => $product->haveSufficientQuantity(1),
                    'description' => $product->description,
                    'short_description' => $product->short_description,
                    'images' => $this->getProductImages($product),
                ];
            }

            return [
                'query' => $query,
                'products' => $formattedProducts,
                'count' => count($formattedProducts),
            ];
        } catch (\Exception $e) {
            Log::error('SearchProductsAction Error: ' . $e->getMessage(), [
                'parameters' => $parameters,
                'user_id' => $userId,
                'trace' => $e->getTraceAsString(),
            ]);

            throw new ActionExecutionException('Failed to search products: ' . $e->getMessage());
        }
    }

    /**
     * Get product images.
     */
    protected function getProductImages($product): array
    {
        $images = [];
        
        if ($product->images) {
            foreach ($product->images as $image) {
                $images[] = [
                    'id' => $image->id,
                    'path' => $image->path,
                    'url' => $image->url,
                ];
            }
        }
        
        return $images;
    }
}