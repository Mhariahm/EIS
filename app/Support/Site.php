<?php

namespace App\Support;

use App\Models\Campus;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * Informations communes à toutes les pages publiques.
 * Elles ne sont lues qu'une fois par requête.
 */
class Site
{
    public const SOCIALS = [
        'facebook' => ['Facebook', 'fa-facebook-f'],
        'x' => ['X', 'fa-twitter'],
        'instagram' => ['Instagram', 'fa-instagram'],
        'linkedin' => ['LinkedIn', 'fa-linkedin-in'],
        'youtube' => ['YouTube', 'fa-youtube'],
    ];

    private ?Setting $settings = null;

    private ?Page $home = null;

    /** @var ?Collection<int, Campus> */
    private ?Collection $campuses = null;

    /** @var ?array<string, string> */
    private ?array $legalPages = null;

    public function settings(): Setting
    {
        return $this->settings ??= Setting::with('media')->where('key', Setting::GENERAL)->first() ?? new Setting;
    }

    public function setting(string $key): ?string
    {
        $value = data_get($this->settings()->value, $key);

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    public function translated(string $key): ?string
    {
        return $this->setting($key.'.'.app()->getLocale());
    }

    public function name(): string
    {
        return $this->setting('name') ?? 'Excellence International Schools';
    }

    public function logo(string $default = 'images/logo-green.png'): string
    {
        return $this->settings()->imageUrl(Setting::LOGO, 'large') ?? asset($default);
    }

    public function home(): Page
    {
        return $this->home ??= Page::with('media')->where('key', Page::HOME)->first() ?? new Page;
    }

    /** @return Collection<int, Campus> */
    public function campuses(): Collection
    {
        return $this->campuses ??= Campus::query()->published()->get()->sortByDesc('is_primary')->values();
    }

    /** Campus principal, ou à défaut le premier campus publié. */
    public function campus(): ?Campus
    {
        return $this->campuses()->first();
    }

    public function canContact(): bool
    {
        return filled($this->campus()?->whatsapp) || filled($this->campus()?->email);
    }

    /** @return array<string, array{url: string, label: string, icon: string}> */
    public function socials(): array
    {
        $links = [];

        foreach (self::SOCIALS as $key => [$label, $icon]) {
            $url = $this->setting("socials.{$key}");

            if ($url !== null && str_starts_with($url, 'https://')) {
                $links[$key] = compact('url', 'label', 'icon');
            }
        }

        return $links;
    }

    /** @return array<string, string> Clé de la page => libellé du lien */
    public function legalPages(): array
    {
        if ($this->legalPages === null) {
            $public = Page::whereIn('key', array_keys(Page::LEGAL))->get()->filter->isPublic()->pluck('key')->all();
            $this->legalPages = array_intersect_key(Page::LEGAL, array_flip($public));
        }

        return $this->legalPages;
    }
}
