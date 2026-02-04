<?php

namespace App\Http\Controllers;

use App\Models\DispatchCommand;
use App\Models\DispatchTarget;
use App\Services\DownstreamActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DispatchCommandController extends Controller
{
    /**
     * Intake a dispatch command.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $traceId = (string) Str::uuid();

        $tenantId = (string) $request->header('X-Tenant-Id');
        if (trim($tenantId) === '') {
            return response()->json([
                'message' => 'X-Tenant-Id header is required.',
            ], 400);
        }
        
        $validated = $request->validate([
            'command_id' => ['required', 'uuid'],
            'target_id'  => ['required', 'string', 'max:255'],
            'sequence'   => ['required', 'integer', 'min:0'],
            'type'       => ['required', 'string', 'in:ARM,DISARM,STOP'],
            'issued_at'  => ['nullable', 'date'],
            'payload'    => ['nullable', 'array'],
        ]);

        Log::info('dispatch.intake.start', [
            'trace_id'   => $traceId,
            'tenant_id'  => $tenantId,
            'target_id'  => $validated['target_id'],
            'command_id' => $validated['command_id'],
            'sequence'   => (int) $validated['sequence'],
            'type'       => $validated['type'],
        ]);

        $target = DispatchTarget::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'target_id' => $validated['target_id'],
            ],
            [
                'last_applied_sequence' => 0,
            ]
        );

        $alreadyExists = DispatchCommand::where('tenant_id', $tenantId)
            ->where('target_id', $validated['target_id'])
            ->where('command_id', $validated['command_id'])
            ->exists();

        if ($alreadyExists) {
            Log::info('dispatch.intake.decision', [
                'trace_id'  => $traceId,
                'tenant_id' => $tenantId,
                'target_id' => $validated['target_id'],
                'decision'  => 'duplicate',
            ]);

            return response()->json([
                'status'     => 'duplicate',
                'command_id' => $validated['command_id'],
                'target_id'  => $validated['target_id'],
                'sequence'   => (int) $validated['sequence'],
                'trace_id'   => $traceId,
            ], 200);
        }

        $target->last_applied_sequence = (int) $validated['sequence'];
        $target->save();

        DispatchCommand::create([
            'tenant_id'  => $tenantId,
            'target_id'  => $validated['target_id'],
            'command_id' => $validated['command_id'],
            'sequence'   => (int) $validated['sequence'],
            'type'       => $validated['type'],
            'issued_at'  => $validated['issued_at'] ?? null,
            'payload'    => $validated['payload'] ?? null,
            'decision'   => 'applied',
        ]);

        $service = new DownstreamActionService();

        $service->execute([
            'tenant_id'  => $tenantId,
            'target_id'  => $validated['target_id'],
            'command_id' => $validated['command_id'],
            'type'       => $validated['type'],
            'sequence'   => (int) $validated['sequence'],
            'trace_id'   => $traceId,
        ]);

        Log::info('dispatch.intake.decision', [
            'trace_id'  => $traceId,
            'tenant_id' => $tenantId,
            'target_id' => $validated['target_id'],
            'decision'  => 'applied',
        ]);

        return response()->json([
            'status'     => 'applied',
            'command_id' => $validated['command_id'],
            'target_id'  => $validated['target_id'],
            'sequence'   => (int) $validated['sequence'],
            'trace_id'   => $traceId,
        ], 201);
    }
}
