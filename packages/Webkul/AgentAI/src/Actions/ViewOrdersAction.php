<?php

namespace Webkul\AgentAI\Actions;

use Illuminate\Support\Facades\Log;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\AgentAI\Exceptions\ActionExecutionException;

class ViewOrdersAction implements ActionInterface
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected OrderRepository $orderRepository
    ) {
    }

    /**
     * Execute the action.
     */
    public function execute(array $parameters, ?int $userId = null): array
    {
        if (!$userId) {
            throw new ActionExecutionException('User must be authenticated to view orders.');
        }

        try {
            // Get the customer
            $customer = $this->customerRepository->find($userId);
            
            if (!$customer) {
                throw new ActionExecutionException('Customer not found.');
            }

            // Get order ID or increment ID from parameters if provided
            $orderId = $parameters['order_id'] ?? null;
            $incrementId = $parameters['order_number'] ?? null;

            // Get limit and page from parameters if provided
            $limit = $parameters['limit'] ?? 10;
            $page = $parameters['page'] ?? 1;

            // Find orders
            if ($orderId) {
                $orders = $this->orderRepository->findWhere([
                    'id' => $orderId,
                    'customer_id' => $customer->id,
                ]);
            } elseif ($incrementId) {
                $orders = $this->orderRepository->findWhere([
                    'increment_id' => $incrementId,
                    'customer_id' => $customer->id,
                ]);
            } else {
                $orders = $this->orderRepository->findWhere([
                    'customer_id' => $customer->id,
                ], $limit, $page);
            }

            // Format orders for response
            $formattedOrders = [];
            
            foreach ($orders as $order) {
                $items = [];
                
                foreach ($order->items as $item) {
                    $items[] = [
                        'id' => $item->id,
                        'name' => $item->name,
                        'sku' => $item->sku,
                        'qty' => $item->qty_ordered,
                        'price' => $item->price,
                        'total' => $item->total,
                    ];
                }

                $formattedOrders[] = [
                    'id' => $order->id,
                    'order_number' => $order->increment_id,
                    'status' => $order->status,
                    'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                    'grand_total' => $order->grand_total,
                    'items_count' => count($items),
                    'items' => $items,
                ];
            }

            return [
                'orders' => $formattedOrders,
                'count' => count($formattedOrders),
            ];
        } catch (\Exception $e) {
            Log::error('ViewOrdersAction Error: ' . $e->getMessage(), [
                'parameters' => $parameters,
                'user_id' => $userId,
                'trace' => $e->getTraceAsString(),
            ]);

            throw new ActionExecutionException('Failed to view orders: ' . $e->getMessage());
        }
    }
}