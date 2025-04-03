<?php

namespace Webkul\AgentAI\Actions;

use Illuminate\Support\Facades\Log;
use Webkul\Checkout\Facades\Cart;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\AgentAI\Exceptions\ActionExecutionException;

class AddToCartAction implements ActionInterface
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected ProductRepository $productRepository
    ) {
    }

    /**
     * Execute the action.
     */
    public function execute(array $parameters, ?int $userId = null): array
    {
        if (!$userId) {
            throw new ActionExecutionException('User must be authenticated to add items to cart.');
        }

        try {
            // Get the customer
            $customer = $this->customerRepository->find($userId);
            
            if (!$customer) {
                throw new ActionExecutionException('Customer not found.');
            }

            // Create a new cart or get existing cart
            $cart = Cart::getCart();
            
            if (!$cart) {
                $cart = Cart::createCart([
                    'customer' => $customer,
                    'is_active' => true,
                ]);
            }

            // Get product ID or name from parameters
            $productId = $parameters['product_id'] ?? null;
            $productName = $parameters['product_name'] ?? '';
            $quantity = $parameters['quantity'] ?? 1;

            // If product ID is not provided, try to find by name
            if (!$productId && $productName) {
                $products = $this->productRepository->searchProducts($productName);
                
                if (count($products) > 0) {
                    $productId = $products[0]->id;
                } else {
                    throw new ActionExecutionException("Product '{$productName}' not found.");
                }
            }

            if (!$productId) {
                throw new ActionExecutionException('Product ID or name is required.');
            }

            $product = $this->productRepository->find($productId);
            
            if (!$product) {
                throw new ActionExecutionException("Product with ID {$productId} not found.");
            }

            // Add product to cart
            $cartItem = Cart::addProduct($product, [
                'product_id' => $product->id,
                'quantity' => $quantity,
            ]);

            // Collect totals
            Cart::collectTotals();

            return [
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'cart_items_count' => $cart->items_count,
                'cart_items_qty' => $cart->items_qty,
                'grand_total' => $cart->grand_total,
            ];
        } catch (\Exception $e) {
            Log::error('AddToCartAction Error: ' . $e->getMessage(), [
                'parameters' => $parameters,
                'user_id' => $userId,
                'trace' => $e->getTraceAsString(),
            ]);

            throw new ActionExecutionException('Failed to add product to cart: ' . $e->getMessage());
        }
    }
}