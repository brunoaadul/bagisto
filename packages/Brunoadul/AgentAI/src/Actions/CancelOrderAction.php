<?php

namespace Brunoadul\AgentAI\Actions;

use Illuminate\Support\Facades\Log;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Brunoadul\AgentAI\Exceptions\ActionExecutionException;

class CancelOrderAction implements ActionInterface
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
            throw new ActionExecutionException('User must be authenticated to cancel an order.');
        }

        try {
            // Get the customer
            $customer = $this->customerRepository->find($userId);
            
            if (!$customer) {
                throw new ActionExecutionException('Customer not found.');
            }

            // Get order ID or increment ID from parameters
            $orderId = $parameters['order_id'] ?? null;
            $incrementId = $parameters['order_number'] ?? null;

            if (!$orderId && !$incrementId) {
                throw new ActionExecutionException('Order ID or order number is required.');
            }

            // Find the order
            $order = null;
            
            if ($orderId) {
                $order = $this->orderRepository->findOneWhere([
                    'id' => $orderId,
                    'customer_id' => $customer->id,
                ]);
            } elseif ($incrementId) {
                $order = $this->orderRepository->findOneWhere([
                    'increment_id' => $incrementId,
                    'customer_id' => $customer->id,
                ]);
            }

            if (!$order) {
                throw new ActionExecutionException('Order not found or does not belong to the customer.');
            }

            // Check if order can be canceled
            if (!$order->canCancel()) {
                throw new ActionExecutionException('Order cannot be canceled in its current state.');
            }

            // Cancel the order
            $result = $this->orderRepository->cancel($order);

            if (!$result) {
                throw new ActionExecutionException('Failed to cancel the order.');
            }

            return [
                'order_id' => $order->id,
                'order_number' => $order->increment_id,
                'status' => $order->status,
                'message' => 'Order has been successfully canceled.',
            ];
        } catch (\Exception $e) {
            Log::error('CancelOrderAction Error: ' . $e->getMessage(), [
                'parameters' => $parameters,
                'user_id' => $userId,
                'trace' => $e->getTraceAsString(),
            ]);

            throw new ActionExecutionException('Failed to cancel order: ' . $e->getMessage());
        }
    }
}<?php

namespace Brunoadul\AgentAI\Actions;

use Illuminate\Support\Facades\Log;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Brunoadul\AgentAI\Exceptions\ActionExecutionException;

class CancelOrderAction implements ActionInterface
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
            throw new ActionExecutionException('User must be authenticated to cancel an order.');
        }

        try {
            // Get the customer
            $customer = $this->customerRepository->find($userId);
            
            if (!$customer) {
                throw new ActionExecutionException('Customer not found.');
            }

            // Get order ID or increment ID from parameters
            $orderId = $parameters['order_id'] ?? null;
            $incrementId = $parameters['order_number'] ?? null;

            if (!$orderId && !$incrementId) {
                throw new ActionExecutionException('Order ID or order number is required.');
            }

            // Find the order
            $order = null;
            
            if ($orderId) {
                $order = $this->orderRepository->findOneWhere([
                    'id' => $orderId,
                    'customer_id' => $customer->id,
                ]);
            } elseif ($incrementId) {
                $order = $this->orderRepository->findOneWhere([
                    'increment_id' => $incrementId,
                    'customer_id' => $customer->id,
                ]);
            }

            if (!$order) {
                throw new ActionExecutionException('Order not found or does not belong to the customer.');
            }

            // Check if order can be canceled
            if (!$order->canCancel()) {
                throw new ActionExecutionException('Order cannot be canceled in its current state.');
            }

            // Cancel the order
            $result = $this->orderRepository->cancel($order);

            if (!$result) {
                throw new ActionExecutionException('Failed to cancel the order.');
            }

            return [
                'order_id' => $order->id,
                'order_number' => $order->increment_id,
                'status' => $order->status,
                'message' => 'Order has been successfully canceled.',
            ];
        } catch (\Exception $e) {
            Log::error('CancelOrderAction Error: ' . $e->getMessage(), [
                'parameters' => $parameters,
                'user_id' => $userId,
                'trace' => $e->getTraceAsString(),
            ]);

            throw new ActionExecutionException('Failed to cancel order: ' . $e->getMessage());
        }
    }
}