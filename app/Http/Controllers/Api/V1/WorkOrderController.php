<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\WorkOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\WorkOrders\StoreWorkOrderRequest;
use App\Http\Requests\WorkOrders\TransitionWorkOrderRequest;
use App\Http\Requests\WorkOrders\UpdateWorkOrderRequest;
use App\Http\Resources\WorkOrderResource;
use App\Models\Customer;
use App\Models\WorkOrder;
use App\Services\WorkOrders\WorkOrderTransitionService;
use App\Support\ActivityLogger;
use App\Support\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class WorkOrderController extends Controller
{
    public function __construct(private WorkOrderTransitionService $transitionService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', WorkOrder::class);

        $workOrders = QueryBuilder::for(WorkOrder::class)
            ->where('organization_id', OrganizationContext::organization()->id)
            ->with(['customer', 'assignee'])
            ->allowedFilters([
                AllowedFilter::exact('status'),
                AllowedFilter::exact('assignee_id'),
                AllowedFilter::partial('code'),
            ])
            ->allowedSorts(['scheduled_for', 'created_at', 'code'])
            ->paginate($request->integer('per_page', 15));

        return $this->success([
            'items' => WorkOrderResource::collection($workOrders),
            'meta' => [
                'current_page' => $workOrders->currentPage(),
                'last_page' => $workOrders->lastPage(),
                'per_page' => $workOrders->perPage(),
                'total' => $workOrders->total(),
            ],
        ]);
    }

    public function store(StoreWorkOrderRequest $request): JsonResponse
    {
        $this->authorize('create', WorkOrder::class);

        $organizationId = OrganizationContext::organization()->id;

        $customer = Customer::query()
            ->where('organization_id', $organizationId)
            ->findOrFail($request->integer('customer_id'));

        $workOrder = WorkOrder::query()->create([
            ...$request->validated(),
            'organization_id' => $organizationId,
            'customer_id' => $customer->id,
            'status' => WorkOrderStatus::Open,
        ]);

        ActivityLogger::log('work_order.created', $request->user(), OrganizationContext::organization(), $workOrder);

        return $this->success(new WorkOrderResource($workOrder->load(['customer', 'assignee'])), 'Work order created.', 201);
    }

    public function show(WorkOrder $workOrder): JsonResponse
    {
        $this->authorize('view', $workOrder);

        return $this->success(new WorkOrderResource($workOrder->load(['customer', 'assignee', 'events'])));
    }

    public function update(UpdateWorkOrderRequest $request, WorkOrder $workOrder): JsonResponse
    {
        $this->authorize('update', $workOrder);

        $workOrder->update($request->validated());
        ActivityLogger::log('work_order.updated', $request->user(), OrganizationContext::organization(), $workOrder);

        return $this->success(new WorkOrderResource($workOrder->fresh(['customer', 'assignee'])), 'Work order updated.');
    }

    public function destroy(WorkOrder $workOrder): JsonResponse
    {
        $this->authorize('delete', $workOrder);

        $workOrder->delete();
        ActivityLogger::log('work_order.deleted', auth()->user(), OrganizationContext::organization(), $workOrder);

        return $this->success(null, 'Work order deleted.');
    }

    public function transition(TransitionWorkOrderRequest $request, WorkOrder $workOrder): JsonResponse
    {
        $this->authorize('transition', $workOrder);

        $target = WorkOrderStatus::from($request->string('status')->toString());

        $workOrder = $this->transitionService->transition(
            $workOrder,
            $target,
            $request->user(),
            $request->input('note'),
        );

        return $this->success(new WorkOrderResource($workOrder), 'Work order transitioned.');
    }
}
