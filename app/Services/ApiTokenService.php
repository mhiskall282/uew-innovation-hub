<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ApiAbility;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Issues, finds and revokes personal access tokens.
 *
 * Token format: "uewh_" + 48 random characters. The prefix lets secret
 * scanners (GitHub, GitGuardian) recognise a leaked token. Only the SHA-256
 * hash is stored, so a database leak does not reveal usable tokens.
 */
final class ApiTokenService
{
    public const PREFIX = 'uewh_';

    private const RANDOM_LENGTH = 48;

    /** Most tokens an account can hold at once. */
    public const MAX_TOKENS_PER_USER = 10;

    /** Allowed lifetimes, in days, offered on the form. */
    public const LIFETIMES = [30, 90, 365];

    /** Last-used is written at most once a minute, so busy tokens do not cause a write per request. */
    private const LAST_USED_RESOLUTION_SECONDS = 60;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  list<string>  $abilities
     * @return array{token: ApiToken, plainText: string}
     */
    public function issue(User $user, string $name, array $abilities, int $lifetimeDays): array
    {
        $this->ensureCanIssue($user, $abilities, $lifetimeDays);

        $plainText = self::PREFIX.Str::random(self::RANDOM_LENGTH);
        $token = new ApiToken(['name' => $name]);
        $token->forceFill([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainText),
            'abilities' => array_values(array_unique($abilities)),
            'expires_at' => now()->addDays($lifetimeDays),
        ])->save();

        $this->audit->record('auth.api_token_created', "{$user->name} created API token \"{$name}\"", $token, [
            'abilities' => $token->abilities,
            'expires_at' => $token->expires_at->toDateString(),
        ], $user);

        return ['token' => $token, 'plainText' => $plainText];
    }

    /** The active token for a presented bearer string, or null. Constant-time lookup by hash. */
    public function find(string $plainText): ?ApiToken
    {
        if (! str_starts_with($plainText, self::PREFIX)) {
            return null;
        }

        $token = ApiToken::query()->with('user')->where('token_hash', hash('sha256', $plainText))->first();

        return $token && ! $token->isExpired() && $token->user?->is_active ? $token : null;
    }

    public function recordUse(ApiToken $token, ?string $ip): void
    {
        if ($token->last_used_at && $token->last_used_at->diffInSeconds(now(), true) < self::LAST_USED_RESOLUTION_SECONDS) {
            return;
        }

        $token->forceFill(['last_used_at' => now(), 'last_used_ip' => $ip])->saveQuietly();
    }

    public function revoke(ApiToken $token, User $actor): void
    {
        $token->delete();
        $this->audit->record('auth.api_token_revoked', "{$actor->name} revoked API token \"{$token->name}\"", null, ['token_id' => $token->id], $actor);
    }

    /** @param list<string> $abilities */
    private function ensureCanIssue(User $user, array $abilities, int $lifetimeDays): void
    {
        $allowed = array_map(fn (ApiAbility $a) => $a->value, ApiAbility::forRole($user->role));
        $errors = [];

        if ($abilities === [] || array_diff($abilities, $allowed) !== []) {
            $errors['abilities'] = 'Choose at least one of the permissions offered for your account.';
        }
        if (! in_array($lifetimeDays, self::LIFETIMES, true)) {
            $errors['lifetime'] = 'Choose one of the offered expiry periods.';
        }
        if ($user->apiTokens()->where('expires_at', '>', now())->count() >= self::MAX_TOKENS_PER_USER) {
            $errors['name'] = 'You already have '.self::MAX_TOKENS_PER_USER.' active tokens. Revoke one you no longer use first.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
