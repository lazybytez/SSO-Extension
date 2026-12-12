<?php

declare(strict_types=1);

namespace Sso\Data;

final readonly class ExternalIdentity
{
    /**
     * @var string
     */
    public string $provider;

    /**
     * @var string
     */
    public string $id;

    /**
     * @var string
     */
    public string $name;

    /**
     * @var string|null
     */
    public ?string $email;

    /**
     * @var bool
     */
    public bool $emailVerified;

    /**
     * @var string|null
     */
    public ?string $avatarUrl;

    /**
     * Null leaves the panel's root admin flag unchanged on sign in.
     *
     * @var bool|null
     */
    public ?bool $rootAdmin;

    /**
     * True signs the user in without the panel's two-factor checkpoint.
     *
     * @var bool
     */
    public bool $secondFactorVerified;

    /**
     * @param string
     * @param string
     * @param string
     * @param string|null
     * @param bool
     * @param string|null
     * @param bool|null
     * @param bool
     */
    public function __construct(string $provider, string $id, string $name, ?string $email, bool $emailVerified, ?string $avatarUrl, ?bool $rootAdmin = null, bool $secondFactorVerified = false)
    {
        $this->provider = $provider;
        $this->id = $id;
        $this->name = $name;
        $this->email = $email;
        $this->emailVerified = $emailVerified;
        $this->avatarUrl = $avatarUrl;
        $this->rootAdmin = $rootAdmin;
        $this->secondFactorVerified = $secondFactorVerified;
    }

    /**
     * @return array
     */
    public function details(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'avatar_url' => $this->avatarUrl,
        ];
    }
}
