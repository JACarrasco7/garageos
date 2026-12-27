<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Community\Models\ForumPhoto;
use App\Modules\Community\Models\ForumReply;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForumPhotoController extends Controller
{
    public function show(Request $request, ForumPhoto $photo): Response
    {
        $photoable = $photo->photoable;
        $hidden = $photoable === null
            || $photo->hidden_at !== null
            || $photoable->hidden_at !== null
            || ($photoable instanceof ForumReply && $photoable->topic?->hidden_at !== null);

        abort_if($hidden && $request->user()?->can('moderate-community') !== true, 404);

        return $photo->response();
    }
}
