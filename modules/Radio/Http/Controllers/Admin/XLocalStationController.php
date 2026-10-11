<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Modules\Radio\Actions\CreateStationAction;
use Modules\Radio\Actions\DeleteStationAction;
use Modules\Radio\Actions\UpdateStationAction;
use Modules\Radio\Http\Requests\Admin\CreateStationRequest;
use Modules\Radio\Http\Requests\Admin\QuickEditStationRequest;
use Modules\Radio\Http\Requests\Admin\UpdateStationRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;

class XLocalStationController extends Controller
{
    public function __construct(
        protected StationManagementController $managementController,
        protected StationStreamController $streamController,
    ) {}

    public function index(Request $request): Response
    {
        return $this->managementController->index($request);
    }

    public function create(): Response
    {
        return $this->managementController->create();
    }

    public function edit(int $id): Response
    {
        return $this->managementController->edit($id);
    }

    public function store(CreateStationRequest $request, CreateStationAction $action): RedirectResponse
    {
        return $this->managementController->store($request, $action);
    }

    public function update(UpdateStationRequest $request, int $id, UpdateStationAction $action): RedirectResponse
    {
        return $this->managementController->update($request, $id, $action);
    }

    public function quickUpdate(QuickEditStationRequest $request, int $id, UpdateStationAction $action): RedirectResponse
    {
        return $this->managementController->quickUpdate($request, $id, $action);
    }

    public function duplicate(int $id): RedirectResponse
    {
        return $this->managementController->duplicate($id);
    }

    public function attachManager(Request $request, int $id): RedirectResponse
    {
        return $this->managementController->attachManager($request, $id);
    }

    public function detachManager(int $id, int $userId): RedirectResponse
    {
        return $this->managementController->detachManager($id, $userId);
    }

    public function destroy(int $id, DeleteStationAction $action): RedirectResponse
    {
        return $this->managementController->destroy($id, $action);
    }

    public function songHistory(int $id): \Symfony\Component\HttpFoundation\Response
    {
        return $this->streamController->songHistory($id);
    }

    public function requestableSongs(int $id): JsonResponse
    {
        return $this->streamController->requestableSongs($id);
    }

    public function stream(int $id): StreamedResponse|JsonResponse
    {
        return $this->streamController->stream($id);
    }
}
