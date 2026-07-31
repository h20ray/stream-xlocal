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

class RadioController extends Controller
{
    public function __construct(
        protected StationCrudController $crudController,
        protected StationStreamController $streamController,
    ) {}

    public function index(Request $request): Response
    {
        return $this->crudController->index($request);
    }

    public function create(): Response
    {
        return $this->crudController->create();
    }

    public function edit(int $id): Response
    {
        return $this->crudController->edit($id);
    }

    public function store(CreateStationRequest $request, CreateStationAction $action): RedirectResponse
    {
        return $this->crudController->store($request, $action);
    }

    public function update(UpdateStationRequest $request, int $id, UpdateStationAction $action): RedirectResponse
    {
        return $this->crudController->update($request, $id, $action);
    }

    public function quickUpdate(QuickEditStationRequest $request, int $id, UpdateStationAction $action): RedirectResponse
    {
        return $this->crudController->quickUpdate($request, $id, $action);
    }

    public function duplicate(int $id): RedirectResponse
    {
        return $this->crudController->duplicate($id);
    }

    public function destroy(int $id, DeleteStationAction $action): RedirectResponse
    {
        return $this->crudController->destroy($id, $action);
    }

    public function requestableSongs(int $id): JsonResponse
    {
        return $this->streamController->requestableSongs($id);
    }

    public function submitRequest(Request $request, int $id): JsonResponse
    {
        return $this->streamController->submitRequest($request, $id);
    }

    public function songHistory(int $id): JsonResponse
    {
        return $this->streamController->songHistory($id);
    }

    public function stream(int $id): StreamedResponse|JsonResponse
    {
        return $this->streamController->stream($id);
    }
}
