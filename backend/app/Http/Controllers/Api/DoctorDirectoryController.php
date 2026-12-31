<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\DoctorDirectoryRequest;
use App\Http\Resources\PublicDoctorResource;
use App\Http\Resources\PublicDoctorServiceResource;
use App\Modules\Doctors\Infrastructure\DoctorDirectory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class DoctorDirectoryController
{
    public function __construct(private readonly DoctorDirectory $directory) {}

    public function departments(): JsonResponse
    {
        return $this->success('الأقسام', ['items' => $this->directory->departments()]);
    }

    public function specialties(): JsonResponse
    {
        return $this->success('التخصصات', ['items' => $this->directory->specialties()]);
    }

    public function index(DoctorDirectoryRequest $request): JsonResponse
    {
        $page = $this->directory->page($request->validated());
        $page['items'] = PublicDoctorResource::collection($page['items'])->resolve($request);

        return $this->success('الأطباء', $page);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $doctor = Str::isUuid($id) ? $this->directory->detail($id) : null;

        return $doctor === null ? $this->missing()
            : $this->success('الطبيب', ['doctor' => (new PublicDoctorResource($doctor))->resolve($request)]);
    }

    public function services(Request $request, string $id): JsonResponse
    {
        $services = Str::isUuid($id) ? $this->directory->services($id) : null;

        return $services === null ? $this->missing()
            : $this->success('الخدمات', ['items' => PublicDoctorServiceResource::collection($services)->resolve($request)]);
    }

    private function success(string $message, array $data): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $data]);
    }

    private function missing(): JsonResponse
    {
        return response()->json(['success' => false, 'message' => 'الطبيب غير متاح.', 'error_code' => 'DOCTOR_NOT_FOUND',
            'errors' => (object) []], 404);
    }
}
