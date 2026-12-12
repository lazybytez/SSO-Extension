<?php

declare(strict_types=1);

namespace Sso\Providers\Authentik;

use Pterodactyl\Services\Extensions\ExtensionSettingDefinition;
use Sso\Data\ExternalIdentity;
use Sso\OAuth2Provider;

final class AuthentikProvider extends OAuth2Provider
{
    /**
     * @inheritdoc
     */
    public function id(): string
    {
        return 'authentik';
    }

    /**
     * @inheritdoc
     */
    public function name(): string
    {
        return 'Authentik';
    }

    /**
     * @inheritdoc
     */
    public function settings(): array
    {
        return [
            ...parent::settings(),
            ExtensionSettingDefinition::make($this->key('url'), $this->key('url'), '', ['nullable', 'url:https,http', 'max:255'])
                ->label('Instance URL')
                ->tab($this->name())
                ->help('The base URL of your Authentik instance, for example https://auth.example.com. Create an OAuth2/OpenID provider there with the scopes openid, email and profile.'),
            ExtensionSettingDefinition::make($this->key('admin_group'), $this->key('admin_group'), '', ['nullable', 'string', 'max:255'])
                ->label('Admin group')
                ->tab($this->name())
                ->help('Optional. Members of this Authentik group become panel administrators when they sign in with Authentik, and lose administrator rights when they sign in while no longer in it. Leave empty to manage administrators in the panel.'),
        ];
    }

    /**
     * @inheritdoc
     */
    public function enabled(): bool
    {
        return parent::enabled() && $this->baseUrl() !== '';
    }

    /**
     * @inheritdoc
     */
    protected function authorizeEndpoint(): string
    {
        return $this->baseUrl().'/application/o/authorize/';
    }

    /**
     * @inheritdoc
     */
    protected function tokenEndpoint(): string
    {
        return $this->baseUrl().'/application/o/token/';
    }

    /**
     * @inheritdoc
     */
    protected function userEndpoint(): string
    {
        return $this->baseUrl().'/application/o/userinfo/';
    }

    /**
     * @inheritdoc
     */
    protected function scopes(): array
    {
        return ['openid', 'email', 'profile'];
    }

    /**
     * @inheritdoc
     */
    protected function mapIdentity(array $user): ExternalIdentity
    {
        $id = $this->stringId($user['sub'] ?? null);
        $name = $user['name'] ?? null;
        $username = $user['preferred_username'] ?? null;
        $email = $user['email'] ?? null;

        return new ExternalIdentity(
            $this->id(),
            $id,
            match (true) {
                is_string($name) && $name !== '' => $name,
                is_string($username) && $username !== '' => $username,
                default => $id,
            },
            is_string($email) && $email !== '' ? $email : null,
            ($user['email_verified'] ?? false) === true,
            null,
            $this->rootAdmin($user['groups'] ?? null),
        );
    }

    /**
     * @param mixed
     * @return bool|null
     */
    private function rootAdmin(mixed $groups): ?bool
    {
        $group = $this->config->string($this->key('admin_group'));
        if ($group === '' || ! is_array($groups)) {
            return null;
        }

        return in_array($group, $groups, true);
    }

    /**
     * @return string
     */
    private function baseUrl(): string
    {
        return rtrim($this->config->string($this->key('url')), '/');
    }
}
