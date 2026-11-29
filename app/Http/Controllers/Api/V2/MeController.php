<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V2;

use App\Http\Resources\Api\V2\ProjectResource;
use App\Models\ApiToken;
use App\Models\ProgramApplication;
use App\Services\PartnerPortal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * The authenticated part of API v2: data about the token's owner only.
 * Every route needs a personal access token with the matching ability
 * (AuthenticateApiToken). Responses are private and never cached by proxies.
 */
class MeController extends ApiController
{
    private const LIST_LIMIT = 50;

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        /** @var ApiToken $token */
        $token = $request->attributes->get('api_token');

        return $this->private($this->respond([
            'id' => (string) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'account_type' => $user->role->value,
            'organization' => $user->isPartner() ? $user->organization?->name : null,
            'token' => ['name' => $token->name, 'abilities' => $token->abilities, 'expires_at' => $token->expires_at->toIso8601String()],
        ]));
    }

    public function notifications(Request $request): JsonResponse
    {
        $items = $request->user()->notifications()->take(self::LIST_LIMIT)->get()->map(fn (DatabaseNotification $n) => [
            'id' => $n->id,
            'title' => $n->data['title'] ?? null,
            'body' => $n->data['body'] ?? null,
            'read' => $n->read_at !== null,
            'created_at' => $n->created_at?->toIso8601String(),
        ]);

        return $this->private($this->respond($items->all(), ['unread' => $request->user()->unreadNotifications()->count()]));
    }

    public function applications(Request $request): JsonResponse
    {
        abort_unless($request->user()->isMember(), 404);

        $items = ProgramApplication::query()
            ->with('program:id,title,slug')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->take(self::LIST_LIMIT)
            ->get()
            ->map(fn (ProgramApplication $a) => [
                'reference' => $a->reference,
                'programme' => ['id' => $a->program?->slug, 'title' => $a->program?->title],
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'decided_at' => $a->decided_at?->toIso8601String(),
                'decision_message' => $a->decision_message,
            ]);

        return $this->private($this->respond($items->all()));
    }

    /** Partner organisations: every linked project, including ones not on the public site. */
    public function projects(Request $request, PartnerPortal $portal): JsonResponse
    {
        abort_unless($request->user()->isPartner() && $request->user()->organization_id, 404);

        $this->validateList($request);
        $query = $portal->projects($request->user()->partnerOrganization())->with('organizations:id,name');

        return $this->private($this->paginate($request, $query, ProjectResource::class));
    }

    /** Owner-specific data must never be stored by a shared cache or CDN. */
    private function private(JsonResponse $response): JsonResponse
    {
        return $response->setPrivate()->setMaxAge(0)->header('Cache-Control', 'private, no-store');
    }
}
