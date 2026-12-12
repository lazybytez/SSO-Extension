# Single Sign-On

This is an extension only compatible with Pterodactyl 2.0.

Lets users sign in to the panel with an external account. Built as a module that can be expanded to add support for other third-parties.

**Included Providers:**
- Authentik
- Discord
- GitHub
- Google
- GitLab
- Microsoft
- Steam

## Install

Download [sso.pteroext](https://github.com/pterodactyl/SSO-Extension/releases/latest/download/sso.pteroext)
from the latest release, then on the panel host, either run:

```sh
php artisan p:extension:install /path/to/sso.zip --enable
```

Or install the extension using the admin panel under Admin > Extensions.

You must then reload the panel, then you can find the configuration under Admin > Extensions > Single Sign-On.

## Adding a provider

Each provider lives in its own directory under `providers/`. The extension discovers them; there is no list to edit.

```
providers/GitHub/
  GitHubProvider.php   # class Sso\Providers\GitHub\GitHubProvider
  brand.tsx            # optional: button colours and logo
```

Most providers use OAuth 2. For those, extend `Sso\OAuth2Provider` and fill in the endpoints, scopes and mapping:

```php
namespace Sso\Providers\GitHub;

final class GitHubProvider extends OAuth2Provider
{
    public function id(): string { return 'github'; }
    public function name(): string { return 'GitHub'; }
    protected function authorizeEndpoint(): string { return 'https://github.com/login/oauth/authorize'; }
    protected function tokenEndpoint(): string { return 'https://github.com/login/oauth/access_token'; }
    protected function userEndpoint(): string { return 'https://api.github.com/user'; }
    protected function scopes(): array { return ['read:user', 'user:email']; }
    protected function mapIdentity(array $user): ExternalIdentity { /* ... */ }
}
```

The directory name, the namespace segment and the class prefix must match (`providers/GitHub` → `Sso\Providers\GitHub\GitHubProvider`). The enable, client ID and client secret settings, the routes, the login button and the Connections row all come from that class.

If the user endpoint does not return everything `mapIdentity()` needs, override `enrich()`. It runs after the profile is fetched and before `mapIdentity()`. It receives the access token and the profile array, and returns the array that gets passed to `mapIdentity()`. By default it returns the profile unchanged.

GitHub uses it to fetch a verified email, because the email on the profile is optional and not verified:

```php
protected function enrich(string $token, array $user): array
{
    try {
        $emails = Http::acceptJson()->timeout(10)->withToken($token)->get('https://api.github.com/user/emails')->throw()->json();
    } catch (Throwable) {
        return $user;
    }

    foreach (is_array($emails) ? $emails : [] as $entry) {
        if (is_array($entry) && ($entry['primary'] ?? false) === true && ($entry['verified'] ?? false) === true && is_string($entry['email'] ?? null)) {
            return [...$user, 'sso_email' => $entry['email']];
        }
    }

    return $user;
}
```

Any exception thrown in `enrich()` fails the sign-in. If the extra data is optional, catch the exception and return `$user` as it is, like GitHub does.

OAuth 2 providers use PKCE (S256) by default: the authorization request carries a `code_challenge`, and the token request carries the matching `code_verifier`. If a provider rejects these parameters, override `usesPkce()` to return `false`.

A provider that does not extend `Sso\OAuth2Provider` implements `Sso\Contracts\IdentityProvider` directly. If it uses OAuth 2 and supports PKCE, implement `Sso\Contracts\SupportsPkce` instead, and the extension will generate the verifier and pass it in.

If the callback does not carry an OAuth 2 `code` query parameter, implement `Sso\Contracts\ReadsCallback` as well. Its `callbackCode()` receives the callback request after the state has been checked, and returns the string that is passed to `identify()` as `$code`, or `null` when the user cancelled. Steam uses it to pass on its OpenID 2.0 assertion, see `providers/Steam/SteamProvider.php`.

## Authentik

Authentik is self-hosted, so besides the client ID and secret it needs the instance URL, for example `https://auth.example.com`. In Authentik, create an OAuth2/OpenID provider with the redirect URL shown in the settings, a confidential client, and the `openid`, `email` and `profile` scopes, then attach it to an application.

Authentik reports `email_verified` from its email scope mapping. "Link accounts by verified email" only applies when that claim is `true`.

The optional "Admin group" setting makes Authentik the source of truth for panel administrators: on every sign in with Authentik, a member of that group (from the `groups` claim of the `profile` scope) gets root admin, and anyone else loses it. While the setting is empty, or when the `groups` claim is missing, root admin is managed in the panel as usual. Root admin only changes when a user signs in with Authentik, so removing someone from the group takes effect at their next Authentik sign in.

Authentik's default `groups` claim only lists direct memberships, so a user who is in the admin group through a parent group is not matched. To use inherited groups, create a scope mapping in Authentik that returns all of the user's groups under its own claim, for example:

```python
return {"groups_tree": [group.name for group in request.user.all_groups()]}
```

Select it on the provider under Advanced > Scopes, then set "Additional scopes" to the mapping's scope name and "Groups claim" to `groups_tree`. When the configured claim is missing from the response, root admin is left unchanged.

"Skip panel two-factor authentication" signs Authentik users in without the panel's two-factor prompt, also for accounts that have two-factor authentication enabled in the panel. Only enable it when the authentication flow of the Authentik application always requires MFA. Other providers keep the panel's two-factor checkpoint. A provider can opt in the same way by passing `secondFactorVerified: true` to `ExternalIdentity`.

Other providers can do the same by passing `rootAdmin` to `ExternalIdentity`: `true` or `false` sets the panel's root admin flag on sign in, `null` (the default) leaves it unchanged.

## Steam

Steam only offers OpenID 2.0, so it needs no client ID or secret: enabling it is enough. The optional Web API key (from https://steamcommunity.com/dev/apikey) is used to fetch the Steam display name and avatar; without one, the Steam ID is shown instead.

Steam does not share an email address, so "Link accounts by verified email" never applies to it. Users have to connect Steam from Account > Connections before they can sign in with it.

Without a `brand.tsx`, the provider gets a neutral button. With one, it exports its colours and logo, keyed by the provider's `id` (see `providers/Discord/brand.tsx`). Rebuild the frontend (`npm run build`) after adding or changing a brand.

## Releasing

Set `version` in `extension.json`, merge it to `main`, then push a matching tag such as `v1.2.0-p1`. The Release workflow runs the tests against the Pterodactyl panel, packs `sso.pteroext` with `p:extension:pack`, and publishes the GitHub release with the archive, its SHA-256 checksum and generated notes.

Versions follow the upstream version with a patch suffix: `1.2.0-p1` is the first lazybytez release on top of upstream `1.2.0`. The panel parses versions with Composer, which treats `-pN` as a stable release ordered after `1.2.0` and before `1.2.1`. Other suffixes such as `-l1` are rejected by the panel. Tags with `alpha`, `beta`, `RC` or `dev` suffixes, such as `v1.2.1-RC1`, become pre-releases.