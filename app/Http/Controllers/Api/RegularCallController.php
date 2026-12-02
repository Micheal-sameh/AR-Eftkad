<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Http\Resources\RegularCallLogResource;
use App\Http\Resources\RegularCallResource;
use App\Models\RegularCall;
use App\Models\User;
use App\Services\RegularCallService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegularCallController extends BaseController
{
    public function __construct(protected RegularCallService $service) {}

    public function index(Request $request)
    {
        $data = $request->validate([
            'scope' => ['nullable', Rule::in(['mine', 'all'])],
            'filter' => ['nullable', Rule::in(['active', 'unassigned', 'due', 'attention', 'closed'])],
        ]);

        $calls = $this->service->list($request->user(), $data['scope'] ?? 'mine', $data['filter'] ?? 'active');

        return $this->apiResponse(RegularCallResource::collection($calls));
    }

    public function summary(Request $request)
    {
        return $this->apiResponse($this->service->summary($request->user()));
    }

    public function logs(Request $request, $id)
    {
        return $this->apiResponse(RegularCallLogResource::collection($this->service->logs($id, $request->user())));
    }

    public function assign(Request $request, $id)
    {
        $data = $request->validate([
            'servant_membership_code' => ['required', 'string', 'max:50', function ($attribute, $value, $fail) {
                if (! User::where('membership_code', strtoupper($value))->exists()) {
                    $fail(trans('messages.user not found'));
                }
            }],
            'frequency_days' => ['required', 'integer', Rule::in(RegularCall::FREQUENCIES)],
        ]);

        $call = $this->service->assign($id, $request->user(), $data['servant_membership_code'], (int) $data['frequency_days']);

        return $this->apiResponse(new RegularCallResource($call));
    }

    public function log(Request $request, $id)
    {
        $data = $request->validate([
            'outcome' => ['required', Rule::in(RegularCall::OUTCOMES)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $call = $this->service->logCall($id, $request->user(), $data['outcome'], $data['note'] ?? null);

        return $this->apiResponse(new RegularCallResource($call));
    }

    public function clearAttention(Request $request, $id)
    {
        return $this->apiResponse(new RegularCallResource($this->service->clearAttention($id, $request->user())));
    }

    public function close(Request $request, $id)
    {
        return $this->apiResponse(new RegularCallResource($this->service->setStatus($id, $request->user(), RegularCall::CLOSED)));
    }

    public function reopen(Request $request, $id)
    {
        return $this->apiResponse(new RegularCallResource($this->service->setStatus($id, $request->user(), RegularCall::ACTIVE)));
    }
}
