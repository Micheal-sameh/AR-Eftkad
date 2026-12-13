<?php

namespace App\Http\Controllers\Api;

use App\DTOs\EftkadCreateDTO;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Http\Controllers\BaseController;
use App\Http\Requests\EftkadCreateRequest;
use App\Http\Requests\EftkadShareRequest;
use App\Http\Resources\EftkadResource;
use App\Repository\EftkadRepository;
use App\Services\EftkadService;
use Illuminate\Http\Request;

class EftkadController extends BaseController
{
    public function __construct(protected EftkadService $eftkadService) {}

    public function create(EftkadCreateRequest $request)
    {
        $data = $request->only(
            'membership_code', 'date', 'correspondence_address', 'mass_attendence', 'needs',
            'communication_means', 'attend_meetings', 'need_eftkad_from_meeting', 'father_confession',
            'mother_confession', 'children_confession', 'father_confessor', 'mother_confessor', 'children_confessor', 'need_eftkad_by_father', 'location', 'location_url', 'general_notes',
            'father_membership_code', 'servant_membership_code', 'type'
        );

        // Optional fields left empty arrive as null; drop them so the DTO treats them as not provided.
        $data = array_filter($data, fn ($value) => $value !== null);

        // A regular user must be on the visit they record (as its father or servant); only admins may
        // file visits that don't include them. If they left themselves out, they go back in their own field.
        $user = $request->user();
        if (! $user->hasAnyRole(UserRole::MANAGERS)
            && ($data['father_membership_code'] ?? null) !== $user->membership_code
            && ($data['servant_membership_code'] ?? null) !== $user->membership_code
        ) {
            $field = (int) $user->type === UserType::FATHER ? 'father_membership_code' : 'servant_membership_code';
            $data[$field] = $user->membership_code;
        }

        $input = new EftkadCreateDTO(...$data);

        $eftkad = $this->eftkadService->create($input, $user);
        $this->eftkadService->markSeen($eftkad, $user);

        return $this->apiResponse(new EftkadResource($eftkad));
    }

    public function index(Request $request)
    {
        $data = $this->eftkadService->index(
            $request->only('father', 'servant', 'type', 'date', 'date_from', 'date_to'),
            (int) $request->query('per_page', EftkadRepository::DEFAULT_PER_PAGE),
            $request->user(),
        );

        return $this->respondResource(EftkadResource::collection($data['eftkads']),
            additional_data: [
                'eftkads_count' => $data['eftkads_count'],
                'follow_up_count' => $data['follow_up_count'],
                'this_month_count' => $data['this_month_count'],
            ]);
    }

    public function home(Request $request)
    {
        $home = $this->eftkadService->home($request->user());

        return $this->apiResponse([
            'new' => EftkadResource::collection($home['new']),
            'recent' => EftkadResource::collection($home['recent']),
        ]);
    }

    public function shareInfo(Request $request, $id)
    {
        $eftkad = $this->eftkadService->shareInfo($id, $request->user());

        if (! $eftkad) {
            return $this->apiErrorResponse(message: trans('messages.eftkad not found'), status_code: 404);
        }

        return $this->apiResponse([
            'shared_with' => $eftkad->shares->pluck('membership_code')->all(),
            'assigned' => array_values(array_filter([$eftkad->father_membership_code, $eftkad->servant_membership_code])),
        ]);
    }

    public function share(EftkadShareRequest $request, $id)
    {
        $eftkad = $this->eftkadService->share($id, $request->validated('membership_codes'), $request->user());

        if (! $eftkad) {
            return $this->apiErrorResponse(message: trans('messages.eftkad not found'), status_code: 404);
        }

        return $this->apiResponse(new EftkadResource($eftkad));
    }

    public function unshare(Request $request, $id, string $code)
    {
        $eftkad = $this->eftkadService->unshare($id, $code, $request->user());

        if (! $eftkad) {
            return $this->apiErrorResponse(message: trans('messages.eftkad not found'), status_code: 404);
        }

        return $this->apiResponse(new EftkadResource($eftkad));
    }

    public function destroy(Request $request, $id)
    {
        if (! $this->eftkadService->delete($id, $request->user())) {
            return $this->apiErrorResponse(message: trans('messages.eftkad not found'), status_code: 404);
        }

        return $this->apiResponse(message: trans('messages.eftkad deleted'));
    }

    public function show(Request $request, $id)
    {
        $eftkad = $this->eftkadService->show($id, $request->user());

        if (! $eftkad) {
            return $this->apiErrorResponse(message: trans('messages.eftkad not found'), status_code: 404);
        }

        return $this->apiResponse(new EftkadResource($eftkad));
    }
}
