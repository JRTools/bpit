<?php

use App\Mcp\Http\RequireContentAdmin;
use App\Mcp\Servers\LearningContentServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

Route::middleware('throttle:30,1')->group(function () {
    Mcp::oauthRoutes();
});

Mcp::web('/mcp/learning-content', LearningContentServer::class)
    ->middleware(['auth:api', RequireContentAdmin::class, 'throttle:60,1']);
