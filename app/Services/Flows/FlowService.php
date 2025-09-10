<?php

namespace App\Services\Flows;

use App\Models\Flow;
use App\Models\Site;

class FlowService
{
    /**
     * Create a new conversational flow for a site
     */
    public function createFlow(Site $site, string $title, array $graph): Flow
    {
        return Flow::create([
            'site_id' => $site->id,
            'title' => $title,
            'graph_json' => $graph,
        ]);
    }

    /**
     * Update an existing flow
     */
    public function updateFlow(Flow $flow, array $data): Flow
    {
        $flow->update($data);
        return $flow->fresh();
    }

    /**
     * Process a conversation through a flow graph
     */
    public function processConversationFlow(Site $site, string $userMessage, ?Flow $flow = null): array
    {
        if (!$flow) {
            $flow = $this->getDefaultFlow($site);
        }
        
        if (!$flow) {
            return $this->getDefaultResponse();
        }
        
        return $this->executeFlowLogic($flow, $userMessage);
    }

    /**
     * Get the default flow for a site
     */
    public function getDefaultFlow(Site $site): ?Flow
    {
        return $site->flows()->first();
    }

    /**
     * Execute flow graph logic
     */
    private function executeFlowLogic(Flow $flow, string $userMessage): array
    {
        $graph = $flow->graph_json;
        
        // Simple flow execution logic
        $currentNode = $this->findStartNode($graph);
        
        if (!$currentNode) {
            return $this->getDefaultResponse();
        }
        
        return $this->processNode($currentNode, $userMessage, $graph);
    }

    /**
     * Find the start node in the flow graph
     */
    private function findStartNode(array $graph): ?array
    {
        $nodes = $graph['nodes'] ?? [];
        
        foreach ($nodes as $node) {
            if (($node['type'] ?? '') === 'start') {
                return $node;
            }
        }
        
        return $nodes[0] ?? null;
    }

    /**
     * Process a single node in the flow
     */
    private function processNode(array $node, string $userMessage, array $graph): array
    {
        $nodeType = $node['type'] ?? 'default';
        
        switch ($nodeType) {
            case 'condition':
                return $this->processConditionNode($node, $userMessage, $graph);
            case 'response':
                return $this->processResponseNode($node);
            case 'handoff':
                return $this->processHandoffNode($node);
            default:
                return $this->getDefaultResponse();
        }
    }

    /**
     * Process a condition node (decision point)
     */
    private function processConditionNode(array $node, string $userMessage, array $graph): array
    {
        $conditions = $node['conditions'] ?? [];
        
        foreach ($conditions as $condition) {
            if ($this->evaluateCondition($condition, $userMessage)) {
                $nextNodeId = $condition['next_node'] ?? null;
                if ($nextNodeId) {
                    $nextNode = $this->findNodeById($graph, $nextNodeId);
                    if ($nextNode) {
                        return $this->processNode($nextNode, $userMessage, $graph);
                    }
                }
            }
        }
        
        // Default path if no conditions match
        $defaultNextId = $node['default_next'] ?? null;
        if ($defaultNextId) {
            $nextNode = $this->findNodeById($graph, $defaultNextId);
            if ($nextNode) {
                return $this->processNode($nextNode, $userMessage, $graph);
            }
        }
        
        return $this->getDefaultResponse();
    }

    /**
     * Process a response node
     */
    private function processResponseNode(array $node): array
    {
        return [
            'type' => 'response',
            'message' => $node['message'] ?? 'I understand your question.',
            'confidence' => 0.9,
            'flow_used' => true,
        ];
    }

    /**
     * Process a handoff node (escalate to human)
     */
    private function processHandoffNode(array $node): array
    {
        return [
            'type' => 'handoff',
            'message' => $node['message'] ?? 'Let me connect you with a human agent.',
            'escalate' => true,
            'confidence' => 1.0,
        ];
    }

    /**
     * Evaluate a condition against user message
     */
    private function evaluateCondition(array $condition, string $userMessage): bool
    {
        $type = $condition['type'] ?? 'contains';
        $value = $condition['value'] ?? '';
        
        switch ($type) {
            case 'contains':
                return str_contains(strtolower($userMessage), strtolower($value));
            case 'starts_with':
                return str_starts_with(strtolower($userMessage), strtolower($value));
            case 'regex':
                return preg_match($value, $userMessage) > 0;
            case 'intent':
                return $this->matchIntent($userMessage, $value);
            default:
                return false;
        }
    }

    /**
     * Match intent using simple keyword matching
     */
    private function matchIntent(string $message, string $intent): bool
    {
        $intentKeywords = [
            'greeting' => ['hello', 'hi', 'hey', 'good morning', 'good afternoon'],
            'question' => ['what', 'how', 'why', 'when', 'where', '?'],
            'help' => ['help', 'assist', 'support'],
            'complaint' => ['problem', 'issue', 'error', 'broken', 'wrong'],
        ];
        
        $keywords = $intentKeywords[$intent] ?? [];
        $lowerMessage = strtolower($message);
        
        foreach ($keywords as $keyword) {
            if (str_contains($lowerMessage, $keyword)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Find a node by its ID in the graph
     */
    private function findNodeById(array $graph, string $nodeId): ?array
    {
        $nodes = $graph['nodes'] ?? [];
        
        foreach ($nodes as $node) {
            if (($node['id'] ?? '') === $nodeId) {
                return $node;
            }
        }
        
        return null;
    }

    /**
     * Get default response when no flow logic applies
     */
    private function getDefaultResponse(): array
    {
        return [
            'type' => 'default',
            'message' => 'I understand your message. How can I help you?',
            'confidence' => 0.5,
            'flow_used' => false,
        ];
    }

    /**
     * Validate flow graph structure
     */
    public function validateFlowGraph(array $graph): array
    {
        $errors = [];
        
        if (!isset($graph['nodes']) || !is_array($graph['nodes'])) {
            $errors[] = 'Flow graph must have a nodes array';
            return $errors;
        }
        
        $nodes = $graph['nodes'];
        $nodeIds = array_column($nodes, 'id');
        
        // Check for duplicate node IDs
        if (count($nodeIds) !== count(array_unique($nodeIds))) {
            $errors[] = 'Duplicate node IDs found';
        }
        
        // Validate each node
        foreach ($nodes as $index => $node) {
            if (!isset($node['id'])) {
                $errors[] = "Node at index {$index} missing ID";
            }
            
            if (!isset($node['type'])) {
                $errors[] = "Node {$node['id']} missing type";
            }
        }
        
        return $errors;
    }
}