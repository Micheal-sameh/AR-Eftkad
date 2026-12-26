<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BaseController;
use App\Repository\SettingRepository;
use App\Support\Branding;
use App\Traits\ResponseHandler;
use Illuminate\Http\Request;

class SettingController extends BaseController
{
    use ResponseHandler;

    public function __construct(protected SettingRepository $settingRepository) {}

    public function enums()
    {
        $enums = $this->settingRepository->enums();

        return $this->apiResponse($enums);
    }

    public function filters()
    {
        $filters = $this->settingRepository->filters();

        return $this->apiResponse($filters);
    }

    /** Admins and above (route middleware). */
    public function branding()
    {
        return response()->json(['data' => ['christmas_icon' => Branding::christmas()]]);
    }

    public function updateBranding(Request $request)
    {
        $data = $request->validate(['christmas_icon' => 'required|boolean']);
        Branding::setChristmas((bool) $data['christmas_icon']);

        return $this->branding();
    }
}
