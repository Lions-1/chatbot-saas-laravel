@extends('layouts.admin')

@section('title', 'Flow Editor')

@section('content')
<div class="flow-editor" x-data="flowEditor()">
    <div class="editor-header">
        <h1>Flow Editor: {{ $flow->title ?? 'New Flow' }}</h1>
        <div class="editor-actions">
            <button @click="saveFlow()" class="btn btn-primary">Save Flow</button>
            <button @click="testFlow()" class="btn btn-secondary">Test Flow</button>
        </div>
    </div>

    <div class="editor-container">
        <!-- Toolbar -->
        <div class="toolbar">
            <div class="node-palette">
                <h3>Nodes</h3>
                <div class="node-item" draggable="true" @dragstart="startDrag($event, 'trigger')">
                    <i class="icon-trigger"></i> Trigger
                </div>
                <div class="node-item" draggable="true" @dragstart="startDrag($event, 'form')">
                    <i class="icon-form"></i> Form
                </div>
                <div class="node-item" draggable="true" @dragstart="startDrag($event, 'webhook')">
                    <i class="icon-webhook"></i> Webhook
                </div>
                <div class="node-item" draggable="true" @dragstart="startDrag($event, 'email')">
                    <i class="icon-email"></i> Email
                </div>
                <div class="node-item" draggable="true" @dragstart="startDrag($event, 'calendar')">
                    <i class="icon-calendar"></i> Calendar
                </div>
            </div>
        </div>

        <!-- Canvas -->
        <div class="canvas-container">
            <div class="canvas" 
                 @drop="dropNode($event)" 
                 @dragover.prevent
                 @click="deselectAll()">
                
                <!-- Nodes -->
                <template x-for="node in nodes" :key="node.id">
                    <div class="node" 
                         :class="{ 'selected': selectedNode === node.id, [`node-${node.type}`]: true }"
                         :style="`left: ${node.position.x}px; top: ${node.position.y}px`"
                         @click.stop="selectNode(node.id)"
                         @mousedown="startDragNode($event, node.id)">
                        
                        <div class="node-header">
                            <i :class="`icon-${node.type}`"></i>
                            <span x-text="node.data.title || node.type"></span>
                            <button @click.stop="deleteNode(node.id)" class="node-delete">×</button>
                        </div>
                        
                        <div class="node-content">
                            <template x-if="node.type === 'trigger'">
                                <div>
                                    <small>Keywords: <span x-text="(node.data.keywords || []).join(', ')"></span></small>
                                </div>
                            </template>
                            
                            <template x-if="node.type === 'form'">
                                <div>
                                    <small x-text="`${(node.data.fields || []).length} fields`"></small>
                                </div>
                            </template>
                            
                            <template x-if="node.type === 'webhook'">
                                <div>
                                    <small x-text="node.data.method || 'POST'"></small>
                                </div>
                            </template>
                        </div>
                        
                        <!-- Connection points -->
                        <div class="connection-point input" 
                             x-show="node.type !== 'trigger'"
                             @mousedown.stop="startConnection($event, node.id, 'input')"></div>
                        <div class="connection-point output"
                             @mousedown.stop="startConnection($event, node.id, 'output')"></div>
                    </div>
                </template>

                <!-- Connections -->
                <svg class="connections-svg">
                    <template x-for="edge in edges" :key="`${edge.source}-${edge.target}`">
                        <path :d="getConnectionPath(edge)" 
                              class="connection-line"
                              @click.stop="selectConnection(edge)"></path>
                    </template>
                    
                    <!-- Temporary connection while dragging -->
                    <path x-show="tempConnection" 
                          :d="tempConnection" 
                          class="connection-line temp"></path>
                </svg>
            </div>
        </div>

        <!-- Properties Panel -->
        <div class="properties-panel" x-show="selectedNode">
            <h3>Properties</h3>
            <div x-show="selectedNodeData">
                
                <!-- Trigger Properties -->
                <template x-if="selectedNodeData && selectedNodeData.type === 'trigger'">
                    <div>
                        <label>Keywords (comma separated)</label>
                        <input type="text" 
                               :value="(selectedNodeData.data.keywords || []).join(', ')"
                               @input="updateNodeData('keywords', $event.target.value.split(',').map(k => k.trim()))"
                               class="form-control">
                    </div>
                </template>

                <!-- Form Properties -->
                <template x-if="selectedNodeData && selectedNodeData.type === 'form'">
                    <div>
                        <label>Form Fields</label>
                        <div class="form-fields-editor">
                            <template x-for="(field, index) in (selectedNodeData.data.fields || [])" :key="index">
                                <div class="field-row">
                                    <input type="text" 
                                           :value="field.label" 
                                           @input="updateFieldProperty(index, 'label', $event.target.value)"
                                           placeholder="Label" class="form-control">
                                    <select :value="field.type" 
                                            @change="updateFieldProperty(index, 'type', $event.target.value)"
                                            class="form-control">
                                        <option value="text">Text</option>
                                        <option value="email">Email</option>
                                        <option value="tel">Phone</option>
                                        <option value="select">Select</option>
                                    </select>
                                    <button @click="removeField(index)" class="btn-remove">×</button>
                                </div>
                            </template>
                            <button @click="addField()" class="btn btn-sm">Add Field</button>
                        </div>
                    </div>
                </template>

                <!-- Webhook Properties -->
                <template x-if="selectedNodeData && selectedNodeData.type === 'webhook'">
                    <div>
                        <label>URL</label>
                        <input type="url" 
                               :value="selectedNodeData.data.url || ''"
                               @input="updateNodeData('url', $event.target.value)"
                               class="form-control">
                        
                        <label>Method</label>
                        <select :value="selectedNodeData.data.method || 'POST'"
                                @change="updateNodeData('method', $event.target.value)"
                                class="form-control">
                            <option value="GET">GET</option>
                            <option value="POST">POST</option>
                            <option value="PUT">PUT</option>
                        </select>
                        
                        <label>Response Template</label>
                        <textarea :value="selectedNodeData.data.response_template || ''"
                                  @input="updateNodeData('response_template', $event.target.value)"
                                  class="form-control" rows="3"></textarea>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<style>
.flow-editor { height: 100vh; display: flex; flex-direction: column; }
.editor-header { padding: 1rem; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; }
.editor-container { flex: 1; display: flex; }
.toolbar { width: 250px; background: #f9fafb; border-right: 1px solid #e5e7eb; padding: 1rem; }
.node-palette h3 { margin-bottom: 1rem; }
.node-item { padding: 0.5rem; margin-bottom: 0.5rem; background: white; border: 1px solid #d1d5db; border-radius: 4px; cursor: grab; }
.node-item:hover { background: #f3f4f6; }
.canvas-container { flex: 1; position: relative; overflow: hidden; }
.canvas { width: 100%; height: 100%; position: relative; background: #fafafa; background-image: radial-gradient(circle, #d1d5db 1px, transparent 1px); background-size: 20px 20px; }
.node { position: absolute; width: 200px; background: white; border: 2px solid #d1d5db; border-radius: 8px; cursor: move; }
.node.selected { border-color: #3b82f6; }
.node-trigger { border-color: #10b981; }
.node-form { border-color: #f59e0b; }
.node-webhook { border-color: #8b5cf6; }
.node-header { padding: 0.5rem; background: #f9fafb; border-bottom: 1px solid #e5e7eb; display: flex; align-items: center; justify-content: space-between; }
.node-content { padding: 0.5rem; }
.node-delete { background: none; border: none; color: #ef4444; cursor: pointer; }
.connection-point { width: 12px; height: 12px; background: #6b7280; border-radius: 50%; position: absolute; cursor: crosshair; }
.connection-point.input { left: -6px; top: 50%; transform: translateY(-50%); }
.connection-point.output { right: -6px; top: 50%; transform: translateY(-50%); }
.connections-svg { position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; }
.connection-line { stroke: #6b7280; stroke-width: 2; fill: none; pointer-events: stroke; }
.connection-line.temp { stroke: #3b82f6; stroke-dasharray: 5,5; }
.properties-panel { width: 300px; background: #f9fafb; border-left: 1px solid #e5e7eb; padding: 1rem; }
.form-fields-editor { margin-top: 0.5rem; }
.field-row { display: flex; gap: 0.5rem; margin-bottom: 0.5rem; align-items: center; }
.btn-remove { background: #ef4444; color: white; border: none; border-radius: 4px; width: 24px; height: 24px; }
</style>

<script>
function flowEditor() {
    return {
        nodes: @json($flow->graph_json['nodes'] ?? []),
        edges: @json($flow->graph_json['edges'] ?? []),
        selectedNode: null,
        selectedNodeData: null,
        tempConnection: null,
        draggedNodeType: null,
        isDragging: false,
        dragOffset: { x: 0, y: 0 },
        
        init() {
            this.updateSelectedNodeData();
        },
        
        startDrag(event, nodeType) {
            this.draggedNodeType = nodeType;
            event.dataTransfer.setData('text/plain', nodeType);
        },
        
        dropNode(event) {
            event.preventDefault();
            const rect = event.currentTarget.getBoundingClientRect();
            const x = event.clientX - rect.left;
            const y = event.clientY - rect.top;
            
            const nodeType = this.draggedNodeType;
            if (nodeType) {
                this.addNode(nodeType, { x, y });
            }
        },
        
        addNode(type, position) {
            const id = 'node_' + Date.now();
            const node = {
                id,
                type,
                position,
                data: this.getDefaultNodeData(type)
            };
            this.nodes.push(node);
        },
        
        getDefaultNodeData(type) {
            switch (type) {
                case 'trigger':
                    return { keywords: [], title: 'Trigger' };
                case 'form':
                    return { fields: [], title: 'Form' };
                case 'webhook':
                    return { url: '', method: 'POST', title: 'Webhook' };
                case 'email':
                    return { to: '', subject: '', template: '', title: 'Email' };
                case 'calendar':
                    return { calendar_id: '', duration: 30, title: 'Calendar' };
                default:
                    return { title: type };
            }
        },
        
        selectNode(nodeId) {
            this.selectedNode = nodeId;
            this.updateSelectedNodeData();
        },
        
        updateSelectedNodeData() {
            this.selectedNodeData = this.nodes.find(n => n.id === this.selectedNode) || null;
        },
        
        deleteNode(nodeId) {
            this.nodes = this.nodes.filter(n => n.id !== nodeId);
            this.edges = this.edges.filter(e => e.source !== nodeId && e.target !== nodeId);
            if (this.selectedNode === nodeId) {
                this.selectedNode = null;
                this.selectedNodeData = null;
            }
        },
        
        updateNodeData(key, value) {
            if (this.selectedNodeData) {
                this.selectedNodeData.data[key] = value;
            }
        },
        
        addField() {
            if (this.selectedNodeData && this.selectedNodeData.type === 'form') {
                if (!this.selectedNodeData.data.fields) {
                    this.selectedNodeData.data.fields = [];
                }
                this.selectedNodeData.data.fields.push({
                    name: 'field_' + Date.now(),
                    type: 'text',
                    label: 'New Field',
                    required: false
                });
            }
        },
        
        removeField(index) {
            if (this.selectedNodeData && this.selectedNodeData.data.fields) {
                this.selectedNodeData.data.fields.splice(index, 1);
            }
        },
        
        updateFieldProperty(index, property, value) {
            if (this.selectedNodeData && this.selectedNodeData.data.fields[index]) {
                this.selectedNodeData.data.fields[index][property] = value;
            }
        },
        
        getConnectionPath(edge) {
            const sourceNode = this.nodes.find(n => n.id === edge.source);
            const targetNode = this.nodes.find(n => n.id === edge.target);
            
            if (!sourceNode || !targetNode) return '';
            
            const x1 = sourceNode.position.x + 200;
            const y1 = sourceNode.position.y + 50;
            const x2 = targetNode.position.x;
            const y2 = targetNode.position.y + 50;
            
            const midX = (x1 + x2) / 2;
            
            return `M ${x1} ${y1} C ${midX} ${y1}, ${midX} ${y2}, ${x2} ${y2}`;
        },
        
        startConnection(event, nodeId, type) {
            // Connection logic would go here
            event.stopPropagation();
        },
        
        deselectAll() {
            this.selectedNode = null;
            this.selectedNodeData = null;
        },
        
        saveFlow() {
            const flowData = {
                nodes: this.nodes,
                edges: this.edges
            };
            
            fetch(`/admin/flows/{{ $flow->id ?? '' }}`, {
                method: '{{ $flow->id ? "PUT" : "POST" }}',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    title: '{{ $flow->title ?? "New Flow" }}',
                    graph_json: flowData
                })
            }).then(response => {
                if (response.ok) {
                    alert('Flow saved successfully!');
                } else {
                    alert('Error saving flow');
                }
            });
        },
        
        testFlow() {
            alert('Flow testing functionality would be implemented here');
        }
    }
}
</script>
@endsection
