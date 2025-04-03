<?php

namespace Brunoadul\AgentAI\Actions;

use Illuminate\Support\Facades\Log;
use Webkul\Checkout\Facades\Cart;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Brunoadul\AgentAI\Exceptions\ActionExecutionException;

class PlaceOrderAction implements ActionInterface
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected ProductRepository $productRepository,
        protected OrderRepository $orderRepository
    ) {
    }

    /**
     * Execute the action.
     */
    public function execute(array $parameters, ?int $userId = null): array
    {
        if (!$userId) {
            throw new ActionExecutionException('User must be authenticated to place an order.');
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

            // Add items to cart
            if (isset($parameters['items']) && is_array($parameters['items'])) {
                foreach ($parameters['items'] as $item) {
                    $productId = $item['product_id'] ?? null;
                    $productName = $item['product_name'] ?? '';
                    $quantity = $item['quantity'] ?? 1;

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
                        throw new ActionExecutionException('Product ID is required.');
                    }

                    $product = $this->productRepository->find($productId);
                    
                    if (!$product) {
                        throw new ActionExecutionException("Product with ID {$productId} not found.");
                    }

                    // Add product to cart
                    Cart::addProduct($product, [
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                    ]);
                }
            }

            // Set shipping and payment methods if provided
            if (isset($parameters['shipping_method'])) {
                Cart::saveShippingMethod($parameters['shipping_method']);
            }

            if (isset($parameters['payment_method'])) {
                // Set payment method
                // This would depend on your specific implementation
            }

            // Collect totals
            Cart::collectTotals();

            // Create the order
            $order = $this->orderRepository->create(Cart::prepareDataForOrder());

            // Clear the cart
            Cart::removeCart($cart);

            return [
                'order_id' => $order->id,
                'order_number' => $order->increment_id,
                'grand_total' => $order->grand_total,
                'items_count' => $order->items->count(),
                'status' => $order->status,
            ];
        } catch (\Exception $e) {
            Log::error('PlaceOrderAction Error: ' . $e->getMessage(), [
                'parameters' => $parameters,
                'user_id' => $userId,
                'trace' => $e->getTraceAsString(),
            ]);

            throw new ActionExecutionException('Failed to place order: ' . $e->getMessage());
        }
    }
}<?php

namespace Brunoadul\AgentAI\Actions;

use Illuminate\Support\Facades\Log;
use Webkul\Checkout\Facades\Cart;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Brunoadul\AgentAI\Exceptions\ActionExecutionException;

class PlaceOrderAction implements ActionInterface
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected ProductRepository $productRepository,
        protected OrderRepository $orderRepository
    ) {
    }

    /**
     * Execute the action.
     */
    public function execute(array $parameters, ?int $userId = null): array
    {
        if (!$userId) {
            throw new ActionExecutionException('User must be authenticated to place an order.');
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

            // Add items to cart
            if (isset($parameters['items']) && is_array($parameters['items'])) {
                foreach ($parameters['items'] as $item) {
                    $productId = $item['product_id'] ?? null;
                    $productName = $item['product_name'] ?? '';
                    $quantity = $item['quantity'] ?? 1;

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
                        throw new ActionExecutionException('Product ID is required.');
                    }

                    $product = $this->productRepository->find($productId);
                    
                    if (!$product) {
                        throw new ActionExecutionException("Product with ID {$productId} not found.");
                    }

                    // Add product to cart
                    Cart::addProduct($product, [
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                    ]);
                }
            }

            // Set shipping and payment methods if provided
            if (isset($parameters['shipping_method'])) {
                Cart::saveShippingMethod($parameters['shipping_method']);
            }

            if (isset($parameters['payment_method'])) {
                // Set payment method
                // This would depend on your specific implementation
            }

            // Collect totals
            Cart::collectTotals();

            // Create the order
            $order = $this->orderRepository->create(Cart::prepareDataForOrder());

            // Clear the cart
            Cart::removeCart($cart);

            return [
                'order_id' => $order->id,
                'order_number' => $order->increment_id,
                'grand_total' => $order->grand_total,
                'items_count' => $order->items->count(),
                'status' => $order->status,
            ];
        } catch (\Exception $e) {
            Log::error('PlaceOrderAction Error: ' . $e->getMessage(), [
                'parameters' => $parameters,
                'user_id' => $userId,
                'trace' => $e->getTraceAsString(),
            ]);

            throw new ActionExecutionException('Failed to place order: ' . $e->getMessage());
        }
    }
}