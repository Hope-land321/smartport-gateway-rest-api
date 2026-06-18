<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateTerminalRequest;
use App\Http\Resources\Api\V1\TerminalResource;
use App\Models\Terminal;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class TerminalController extends Controller
{
    public function index()
    {
        $terminaux = Terminal::paginate(15);
        return TerminalResource::collection($terminaux);
    }

    public function store(CreateTerminalRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        $terminal = Terminal::create($data);

        AuditService::log('terminal.creer', Terminal::class, $terminal->id, null, $terminal->toArray(), $request);

        return response()->json(['data' => new TerminalResource($terminal)], 201);
    }

    public function revoquer($id)
    {
        $terminal = Terminal::findOrFail($id);

        DB::transaction(function () use ($terminal) {
            $avant = ['statut' => $terminal->statut];
            $terminal->update([
                'statut' => 'revoque',
                'revoque_at' => now(),
            ]);

            AuditService::log(
                'terminal.revoquer',
                Terminal::class,
                $terminal->id,
                $avant,
                ['statut' => 'revoque', 'revoque_at' => $terminal->revoque_at],
                request()
            );
        });

        return response()->json(['data' => new TerminalResource($terminal->fresh())], 200);
    }
}
