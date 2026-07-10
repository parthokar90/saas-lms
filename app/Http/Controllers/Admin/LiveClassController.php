<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LiveClassRequest;
use App\Http\Resources\Admin\LiveClassResource;
use App\Models\Admin\LiveClass;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Log;

class LiveClassController extends Controller
{
    use ApiResponse;

    public function store(LiveClassRequest $request)
    {
        try {
            
            $data = $request->validated();

            $data['tenant_id'] = auth()->id();

            $liveClass = LiveClass::create($data);

            return $this->successResponse(
                new LiveClassResource($liveClass),
                'Live class created successfully.',
                201
            );
        } catch (\Exception $e) {
            Log::error('Class Creation Error: ' . $e->getMessage());
            return $this->errorResponse('Failed to create live class.', 500);
        }
    }
}
