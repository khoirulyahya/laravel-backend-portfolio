<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attachments\StoreAttachmentRequest;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use App\Models\WorkOrder;
use App\Support\ActivityLogger;
use App\Support\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentController extends Controller
{
    public function store(StoreAttachmentRequest $request): JsonResponse
    {
        $organization = OrganizationContext::organization();
        $attachable = $this->resolveAttachable($request->string('attachable_type')->toString(), $request->integer('attachable_id'));

        $this->authorize('view', $attachable);

        $file = $request->file('file');
        $disk = $this->resolveDisk();
        $path = sprintf(
            'organizations/%d/%s/%s',
            $organization->id,
            $request->string('attachable_type'),
            Str::uuid()->toString().'_'.$file->getClientOriginalName()
        );

        Storage::disk($disk)->put($path, file_get_contents($file->getRealPath()));

        $attachment = Attachment::query()->create([
            'organization_id' => $organization->id,
            'attachable_type' => WorkOrder::class,
            'attachable_id' => $attachable->id,
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        ActivityLogger::log('attachment.uploaded', $request->user(), $organization, $attachment);

        return $this->success(new AttachmentResource($attachment), 'Attachment uploaded.', 201);
    }

    public function show(Attachment $attachment): JsonResponse
    {
        if ($attachment->organization_id !== OrganizationContext::organization()?->id) {
            abort(403);
        }

        if (! Storage::disk($attachment->disk)->exists($attachment->path)) {
            abort(404);
        }

        return $this->success([
            'attachment' => new AttachmentResource($attachment),
            'url' => Storage::disk($attachment->disk)->url($attachment->path),
        ]);
    }

    protected function resolveAttachable(string $type, int $id): WorkOrder
    {
        return match ($type) {
            'work_order' => WorkOrder::query()
                ->where('organization_id', OrganizationContext::organization()->id)
                ->findOrFail($id),
            default => abort(422, 'Unsupported attachable type.'),
        };
    }

    protected function resolveDisk(): string
    {
        $disk = config('filesystems.default');

        if ($disk === 's3') {
            try {
                Storage::disk('s3')->directories();

                return 's3';
            } catch (\Throwable) {
                return 'local';
            }
        }

        return $disk;
    }
}
