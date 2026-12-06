<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Broadcast;

class RealtimeController extends Controller
{
    public function auth(Request $request): mixed
    {
        $request->validate([
            'socket_id' => ['required', 'string', 'max:64'],
            'channel_name' => ['required', 'string', 'max:190'],
        ]);

        return Broadcast::auth($request);
    }
}
