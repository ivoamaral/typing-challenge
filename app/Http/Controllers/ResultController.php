<?php

namespace App\Http\Controllers;

use App\DTOs\ResultData;
use App\Http\Requests\StoreResultRequest;
use App\Http\Resources\ResultResource;
use App\Services\ResultService;

/**
 * Controller responsible for handling typing test results.
 * Delegates business logic to dedicated services for better separation of concerns.
 */
class ResultController extends Controller
{
    public function __construct(
        private readonly ResultService $resultService,
    ) {}

    /**
     * Store a new typing test result.
     * 
     * Validates the request, processes the result through business logic,
     * and returns a standardized response with ranking information.
     */
    public function store(StoreResultRequest $request)
    {
        $resultData = ResultData::fromRequest(
            $request->validated(),
            $request->ip(),
            $request->userAgent()
        );

        $processedData = $this->resultService->createResult($resultData);

        $resource = new ResultResource(
            $processedData['result'],
            $processedData['ranking']
        );

        return response()->json($resource, 201);
    }
}
