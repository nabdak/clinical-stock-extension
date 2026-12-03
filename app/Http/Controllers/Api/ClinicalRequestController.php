<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClinicalRequestRequest;
use App\Services\ClinicalRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalRequestController extends Controller
{
    public function __construct(
        private ClinicalRequestService $clinicalRequestService
    ) {
    }

    /**
     * Store a new clinical request as a draft.
     */
    public function store(
        StoreClinicalRequestRequest $request
    ): JsonResponse {
        $clinicalRequest = $this->clinicalRequestService->createDraft(
            $request->validated(),
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Clinical request created successfully.',
            'data' => $clinicalRequest,
        ], 201);
    }

    /**
     * List clinical requests belonging to the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $clinicalRequests = $this->clinicalRequestService->listForUser(
            (int) $request->user()->id
        );

        return response()->json([
            'message' => 'Clinical requests retrieved successfully.',
            'data' => $clinicalRequests,
        ]);
    }

    /**
     * Retrieve one clinical request with its items.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $clinicalRequest = $this->clinicalRequestService->findForUser(
            $id,
            (int) $request->user()->id
        );

        if (!$clinicalRequest) {
            return response()->json([
                'message' => 'Clinical request not found.',
            ], 404);
        }

        return response()->json([
            'message' => 'Clinical request retrieved successfully.',
            'data' => $clinicalRequest,
        ]);
    }


    /**
     * Submit an existing clinical request.
     */
    public function submit(Request $request, int $id): JsonResponse
    {
        $clinicalRequest = $this->clinicalRequestService->submitForUser(
            $id,
            (int) $request->user()->id
        );

        if (!$clinicalRequest) {
            return response()->json([
                'message' => 'Clinical request not found.',
            ], 404);
        }

        return response()->json([
            'message' => 'Clinical request submitted successfully.',
            'data' => $clinicalRequest,
        ]);
    }


    /**
     * Reserve inventory for a submitted clinical request.
     */
    public function reserve(Request $request, int $id): JsonResponse
    {
        $clinicalRequest = $this->clinicalRequestService->reserveForUser(
            $id,
            (int) $request->user()->id
        );

        if (!$clinicalRequest) {
            return response()->json([
                'message' => 'Clinical request not found.',
            ], 404);
        }

        return response()->json([
            'message' => 'Inventory successfully reserved for the clinical request.',
            'data' => $clinicalRequest,
        ]);
    }

    /**
     * Fulfil a reserved clinical request.
     */

	public function fulfill(Request $request, int $id): JsonResponse
	{
		$clinicalRequest = $this->clinicalRequestService->fulfillForUser(
			$id,
			(int) $request->user()->id
		);

		if (!$clinicalRequest) {
			return response()->json([
				'message' => 'Clinical request not found.',
			], 404);
		}

		if ($clinicalRequest->status === 'partially_fulfilled') {
			$shortages = $clinicalRequest->items
				->filter(fn ($item) => (float) $item->shortage_quantity > 0)
				->map(function ($item) {
					return number_format(
						(float) $item->shortage_quantity,
						3,
						'.',
						''
					) . ' ' . $item->unit_of_measure . ' of ' . $item->item_name;
				})
				->implode('; ');

			$message = 'Clinical request partially fulfilled. Outstanding shortage: '
				. $shortages . '.';
		} else {
			$message = 'Clinical request fully fulfilled successfully.';
		}

		return response()->json([
			'message' => $message,
			'data' => $clinicalRequest,
		]);
	}




}
