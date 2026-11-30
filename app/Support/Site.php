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

    /** @var array<string, Page> */
    private array $pages = [];

    /** Campus choisi par le visiteur sur la page affichée. */
    private ?Campus $selected = null;

    private ?string $campusParameter = null;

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

    public function page(string $key): Page
    {
        return $this->pages[$key] ??= Page::with('media')->where('key', $key)->first() ?? new Page;
    }

    public function home(): Page
    {
        return $this->page(Page::HOME);
    }

    /** @return Collection<int, Campus> */
    public function campuses(): Collection
    {
        return $this->campuses ??= Campus::query()->published()->get()->sortByDesc('is_primary')->values();
    }

    /** Campus choisi, sinon campus principal, sinon premier campus publié. */
    public function campus(): ?Campus
    {
        return $this->selected ?? $this->campuses()->first();
    }

    /**
     * Choisit le campus de la page. Ses coordonnées remplacent alors celles du
     * campus principal dans l'en-tête et le pied de page.
     *
     * @param  Collection<int, Campus>  $available
     */
    public function selectCampus(mixed $slug, Collection $available): ?Campus
    {
        if ($slug === null || $slug === '') {
            return $this->selected = $available->first();
        }

        $campus = is_string($slug) ? $available->firstWhere('slug', $slug) : null;
        abort_if($campus === null, 404);

        // Le premier campus est affiché par défaut : il n'a pas besoin de paramètre.
        $this->campusParameter = $campus->is($available->first()) ? null : $campus->slug;

        return $this->selected = $campus;
    }

    /** Campus à garder dans l'adresse de la page, s'il n'est pas celui par défaut. */
    public function campusParameter(): ?string
    {
        return $this->campusParameter;
    }

    /** Le formulaire et la carte de l'accueil concernent le premier campus. */
    public function showsHomeCampus(): bool
    {
        return $this->selected === null || $this->selected->is($this->campuses()->first());
    }

    /** @return Collection<int, Campus> Campus publiés qui ont un WhatsApp ou un e-mail */
    public function contactCampuses(): Collection
    {
        return $this->campuses()
            ->filter(fn (Campus $campus): bool => filled($campus->whatsapp) || filled($campus->email))
            ->values();
    }

    /** Le formulaire enregistre les messages : il suffit qu'un campus puisse être contacté. */
    public function canContact(): bool
    {
        return $this->contactCampuses()->isNotEmpty();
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
            $this->legalPages = array_map(__(...), array_intersect_key(Page::LEGAL, array_flip($public)));
        }

        return $this->legalPages;
    }
}
