<?php

namespace App\Http\Controllers\Api\Client\Servers;

use App\Enum\JwtScope;
use App\Exceptions\Http\HttpForbiddenException;
use App\Http\Controllers\Api\Client\ClientApiController;
use App\Http\Requests\Api\Client\ClientApiRequest;
use App\Models\Permission;
use App\Models\Server;
use App\Services\Helpers\ServerResourceUsageService;
use App\Services\Http\InternalApiRequests;
use App\Services\Nodes\NodeJWTService;
use App\Services\Servers\GetUserPermissionsService;
use App\Services\Subusers\SubuserPreviewContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class WebsocketController extends ClientApiController
{
    /**
     * WebsocketController constructor.
     */
    public function __construct(
        private NodeJWTService $jwtService,
        private ServerResourceUsageService $usage,
        private GetUserPermissionsService $permissionsService,
    ) {
        parent::__construct();
    }

    /**
     * Generates authenticated websocket connection details for a server.
     *
     * @return JsonResponse The websocket token and connection URL.
     */
    public function __invoke(ClientApiRequest $request, Server $server): JsonResponse
    {
        $user = $request->user();
        if ($user->cannot(Permission::ACTION_WEBSOCKET_CONNECT, $server)) {
            throw new HttpForbiddenException('You do not have permission to connect to this server\'s websocket.');
        }

        $permissions = $this->permissionsService->handle($server, $user);
        if ($request->attributes->has(SubuserPreviewContext::class)) {
            $permissions = [Permission::ACTION_WEBSOCKET_CONNECT];
        }

        $node = $server->node;
        if (! is_null($server->transfer)) {
            // Check if the user has permissions to receive transfer logs.
            if (! in_array('admin.websocket.transfer', $permissions)) {
                throw new HttpForbiddenException('You do not have permission to view server transfer logs.');
            }

            // Redirect the websocket request to the new node if the server has been archived.
            if ($server->transfer->archived) {
                $node = $server->transfer->newNode;
            }
        }

        $token = $this->jwtService
            ->setExpiresAt(CarbonImmutable::now()->addMinutes(10))
            ->setUser($request->user())
            ->setClaims([
                'server_uuid' => $server->uuid,
                'permissions' => $permissions,
            ])
            ->setScopes(JwtScope::Websocket)
            ->handle($node, $user->id.$server->uuid);

        $socket = Str::replace(['https://', 'http://'], ['wss://', 'ws://'], $node->getConnectionAddress());

        $preview = [];
        if ($server->status === null && ! $server->transfer && ! $request->attributes->has(SubuserPreviewContext::class)) {
            $page = $request->attributes->get(InternalApiRequests::class);
            $preview = is_string($page) && preg_match('#^server/[^/]+$#', $page)
                ? $this->usage->initialConsolePreview($server)
                : $this->usage->cachedConsolePreview($server);
        }

        return new JsonResponse([
            'data' => [
                'token' => $token->toString(),
                'console_preview' => $preview,
                'socket' => $socket.sprintf('/api/servers/%s/ws', $server->uuid),
            ],
        ]);
    }
}
