<?php

namespace Brunoadul\AgentAI\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Brunoadul\AgentAI\Facades\AgentAI;

class AgentAIController extends Controller
{
    /**
     * Process a customer request.
     */
    public function process(Request $request)
    {
        $this->validate($request, [
            'prompt' => 'required|string|max:1000',
        ]);

        $userId = auth()->guard('customer')->id();

        if (!$userId && config('agent_ai.security.require_authentication')) {
            return response()->json([
                'success' => false,
                'error' => 'Authentication required',
                'response' => 'Please log in to use this feature.',
            ], 401);
        }

        $result = AgentAI::setPrompt($request->input('prompt'))
            ->setUserId($userId)
            ->process();

        return response()->json($result);
    }

    /**
     * Process an admin request.
     */
    public function processAdmin(Request $request)
    {
        $this->validate($request, [
            'prompt' => 'required|string|max:1000',
            'customer_id' => 'sometimes|integer|exists:customers,id',
        ]);

        $adminId = auth()->guard('admin')->id();

        if (!$adminId) {
            return response()->json([
                'success' => false,
                'error' => 'Authentication required',
                'response' => 'Please log in as admin to use this feature.',
            ], 401);
        }

        // If customer_id is provided, use it, otherwise use admin ID
        $userId = $request->input('customer_id', $adminId);

        $result = AgentAI::setPrompt($request->input('prompt'))
            ->setUserId($userId)
            ->process();

        return response()->json($result);
    }
}<?php

namespace Brunoadul\AgentAI\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Brunoadul\AgentAI\Facades\AgentAI;

class AgentAIController extends Controller
{
    /**
     * Process a customer request.
     */
    public function process(Request $request)
    {
        $this->validate($request, [
            'prompt' => 'required|string|max:1000',
        ]);

        $userId = auth()->guard('customer')->id();

        if (!$userId && config('agent_ai.security.require_authentication')) {
            return response()->json([
                'success' => false,
                'error' => 'Authentication required',
                'response' => 'Please log in to use this feature.',
            ], 401);
        }

        $result = AgentAI::setPrompt($request->input('prompt'))
            ->setUserId($userId)
            ->process();

        return response()->json($result);
    }

    /**
     * Process an admin request.
     */
    public function processAdmin(Request $request)
    {
        $this->validate($request, [
            'prompt' => 'required|string|max:1000',
            'customer_id' => 'sometimes|integer|exists:customers,id',
        ]);

        $adminId = auth()->guard('admin')->id();

        if (!$adminId) {
            return response()->json([
                'success' => false,
                'error' => 'Authentication required',
                'response' => 'Please log in as admin to use this feature.',
            ], 401);
        }

        // If customer_id is provided, use it, otherwise use admin ID
        $userId = $request->input('customer_id', $adminId);

        $result = AgentAI::setPrompt($request->input('prompt'))
            ->setUserId($userId)
            ->process();

        return response()->json($result);
    }
}