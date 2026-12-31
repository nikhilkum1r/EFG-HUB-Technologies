<?php

namespace App\Services\Api\V1\Auth;

use App\Models\User;
use App\Repositories\AuditLogRepository;
use App\Repositories\SessionRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where the signed-in customer is logged in, and ending those logins (Phase 05).
 * The session id is the cookie secret, so only its hash ever leaves the server.
 */
class SessionService
{
    /**
     * @return array<int, array{id: string, device: string, ip_address: ?string, last_activity: string, current: bool}>
     */
    public function list(Request $request): array
    {
        $currentId = $this->currentId($request);

        return SessionRepository::forCustomer($request->user()->id)
            ->map(fn (object $session): array => [
                'id' => hash('sha256', $session->id),
                'device' => $this->device((string) $session->user_agent),
                'ip_address' => $session->ip_address,
                'last_activity' => Carbon::createFromTimestamp($session->last_activity)->toIso8601String(),
                'current' => $session->id === $currentId,
            ])
            ->all();
    }

    public function end(Request $request, string $key): void
    {
        /** @var User $user */
        $user = $request->user();
        $session = SessionRepository::forCustomer($user->id)->first(fn (object $row): bool => hash('sha256', $row->id) === $key)
            ?? throw new NotFoundHttpException;

        if ($session->id === $this->currentId($request)) {
            throw new HttpException(409, __('To end this session, use Log out.'));
        }

        SessionRepository::delete([$session->id]);
        AuditLogRepository::recordUser('user.session_ended', $user);
    }

    public function endOthers(Request $request): void
    {
        $currentId = $this->currentId($request);
        $ids = SessionRepository::forCustomer($request->user()->id)->pluck('id')->reject(fn (string $id): bool => $id === $currentId)->values()->all();

        SessionRepository::delete($ids);
        AuditLogRepository::recordUser('user.other_sessions_ended', $request->user(), meta: ['count' => count($ids)]);
    }

    private function currentId(Request $request): ?string
    {
        return $request->hasSession() ? $request->session()->getId() : null;
    }

    /** A readable name such as "Chrome on macOS" from the browser's user agent. */
    private function device(string $userAgent): string
    {
        $match = function (array $names) use ($userAgent): ?string {
            foreach ($names as $needle => $name) {
                if (str_contains($userAgent, $needle)) {
                    return $name;
                }
            }

            return null;
        };

        // Order matters: Edge and Opera also say "Chrome", Chrome also says "Safari".
        $browser = $match(['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'Safari' => 'Safari']);
        $system = $match(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS X' => 'macOS', 'Linux' => 'Linux']);

        return trim(($browser ?? __('Unknown browser')).($system ? ' '.__('on').' '.$system : ''));
    }
}
