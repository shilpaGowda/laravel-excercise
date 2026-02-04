<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDispatchTarget;
use App\Models\DispatchAction;
use App\Models\DispatchCommand;
use App\Models\DispatchTarget;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DispatchTargetControllerV2 extends Controller
{
    public function store(StoreDispatchTarget $request)
    {
        $data = $request->validated();

        $traceId = (string) Str::uuid();
        // $traceId = '55b916b7-4e23-4158-ac5c-00c943398c31';
        
        // TODO: Implement Global scope instead so that we don't have to check tenant_id manually every time.
        $tenantId = (string) $request->header('X-Tenant-Id');
        if (trim($tenantId) === '') {
            return response()->json([
                'message' => 'X-Tenant-Id header is required.',
            ], 400);
        }

        // DispatchCommand - Audit table for all commands received.
        
        $decision = 'applied';
        // Cases for decision: Duplicate
        $decision = DispatchAction::where([
            'trace_id'  => $traceId,
                'tenant_id' => $tenantId,
                'target_id' => $data['target_id'],
        ])->exists() ? 'duplicate' : $decision ;

        // Out of order: Check if for tenant_id + target_id, if there is any 
        // If incoming sequence is not exactly +1 of the last_applied_sequence, then it's out of order. We will update the decision to 'out_of_order' and downstream can decide what to do with it.

        // TODO: Optimize this
        $dispatchSequence = DispatchTarget::where([
            'tenant_id' => $tenantId,
            'target_id' => $data['target_id']
        ])->value('last_applied_sequence');

        $decision = $dispatchSequence + 1 === (int) $data['sequence'] ? $decision : 'out_of_order';

        DispatchCommand::create([
            'tenant_id'  => $tenantId,
            'target_id'  => $data['target_id'],
            'command_id' => $data['command_id'],
            'sequence'   => (int) $data['sequence'],
            'type'       => $data['type'],
            'issued_at'  => $data['issued_at'] ?? null,
            'payload'    => $data['payload'] ?? null,
            'decision'   => $decision,
        ]);

        if($decision === 'applied') {
            $this->updateDispatchAction(
                $tenantId,
                $data['target_id'],
                (int) $data['sequence'],
                $data['type'],
                $traceId,
                $data['command_id']
            );
            $this->updateDispatchTarget(
                $tenantId,
                $data['target_id'],
                (int) $data['sequence']
            );
        }

        return response()->json([
            'message' => 'Data updated successfully.',
            'data'    =>  $data['target_id']
        ], 201);
    }  

    // Update Dispatch Action when the decision is "applied"

    public function updateDispatchAction(string $tenantId, string $targetId, int $sequence, string $type, string $traceId, $commandId)
    {
        DispatchAction::create([
            'tenant_id' => $tenantId,
            'target_id' => $targetId,
            'command_id' => $commandId,
            'type' => $type,
            'sequence' => $sequence,
            'trace_id' => $traceId,
        ]);
    }

    // Dispatch Trigger
    public function updateDispatchTarget($tenantId, $targetId, $sequence)
    {
        $dispatchTarget = DispatchTarget::firstOrCreate([
            'tenant_id' => $tenantId,
            'target_id' => $targetId,
            'last_applied_sequence' => $sequence,
        ]);
    }
}
