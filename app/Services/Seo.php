<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Tour;
use Illuminate\Support\HtmlString;

/** Per-request SEO metadata and Schema.org structured data (registered as a scoped singleton). */
final class Seo
{
    private array $meta = [];

    private array $schemas = [];

    private array $crumbs = [];

    public function set(array $meta): self
    {
        $this->meta = array_merge($this->meta, array_filter($meta, fn ($v) => $v !== null && $v !== ''));

        return $this;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->meta[$key] ?? $default;
    }

    public function title(): string
    {
        $company = Settings::companyName();
        $title = (string) $this->get('title', '');
        if ($title === '') {
            return $company.' – '.Settings::get('company_tagline', '');
        }

        return mb_strlen($title.' | '.$company) <= 65 && ! str_contains($title, $company) ? $title.' | '.$company : $title;
    }

    public function description(): string
    {
        return str_limit((string) $this->get('description', Settings::get('company_tagline', '')), 160);
    }

    public function canonical(): string
    {
        return (string) $this->get('canonical', url()->current());
    }

    public function image(): string
    {
        $img = (string) $this->get('image', Settings::get('default_og_image', ''));

        return $img !== '' ? media_url($img) : vasset('img/og-default.jpg');
    }

    /** @param array<string, ?string> $crumbs label => path (null = current page) */
    public function breadcrumbs(array $crumbs): self
    {
        $this->crumbs = $crumbs;
        $items = [['name' => 'Startseite', 'url' => url('/')]];
        foreach ($crumbs as $name => $u) {
            $items[] = ['name' => $name, 'url' => $u ? url($u) : $this->canonical()];
        }
        $this->schema([
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($i, $k) => ['@type' => 'ListItem', 'position' => $k + 1, 'name' => $i['name'], 'item' => $i['url']], $items, array_keys($items)),
        ]);

        return $this;
    }

    public function crumbs(): array
    {
        return $this->crumbs;
    }

    public function schema(array $data): self
    {
        $this->schemas[] = ['@context' => 'https://schema.org'] + $data;

        return $this;
    }

    public function organization(): array
    {
        $org = [
            '@context' => 'https://schema.org',
            '@type' => 'TravelAgency',
            'name' => Settings::companyName(),
            'url' => url('/').'/',
        ];
        if ($logo = Settings::get('company_logo')) {
            $org['logo'] = media_url($logo);
            $org['image'] = media_url($logo);
        }
        if ($email = Settings::get('company_email')) {
            $org['email'] = $email;
        }
        if ($phone = Settings::get('company_phone')) {
            $org['telephone'] = $phone;
        }
        if ($address = Settings::get('company_address')) {
            $org['address'] = ['@type' => 'PostalAddress', 'streetAddress' => str_replace("\n", ', ', (string) $address)];
        }
        $same = array_values(array_filter([Settings::get('social_facebook'), Settings::get('social_instagram'), Settings::get('social_tiktok'), Settings::get('social_youtube'), Settings::get('social_tripadvisor')]));
        if ($same) {
            $org['sameAs'] = $same;
        }
        $org['areaServed'] = ['Sansibar', 'Tansania'];

        return $org;
    }

    /** TouristTrip for a tour page. An Offer is added only when a real price exists — never invented. */
    public function tourSchema(Tour $tour): self
    {
        $data = [
            '@type' => 'TouristTrip',
            'name' => $tour->title,
            'description' => str_limit($tour->summary ?: $tour->description, 300),
            'url' => route('tours.show', $tour->slug),
            'touristType' => $tour->tour_type === 'safari' ? 'Safari' : 'Ausflug',
            'provider' => ['@type' => 'TravelAgency', 'name' => Settings::companyName(), 'url' => url('/').'/'],
        ];
        $imgs = $tour->images->map(fn ($i) => media_url($i->path))->all();
        if ($tour->image) {
            array_unshift($imgs, media_url($tour->image));
        }
        if ($imgs) {
            $data['image'] = array_values(array_unique($imgs));
        }
        if ($tour->itinerary->isNotEmpty()) {
            $data['itinerary'] = ['@type' => 'ItemList', 'itemListElement' => $tour->itinerary->values()->map(fn ($d, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $d->title])->all()];
        }
        if ($from = $tour->from_price) {
            $data['offers'] = ['@type' => 'Offer', 'price' => number_format($from, 2, '.', ''), 'priceCurrency' => 'EUR', 'availability' => 'https://schema.org/InStock', 'url' => route('tours.show', $tour->slug)];
        }

        return $this->schema($data);
    }

    /** FAQPage only when the FAQs are visible on the page. */
    public function faqSchema(iterable $faqs): self
    {
        $items = [];
        foreach ($faqs as $f) {
            $items[] = ['@type' => 'Question', 'name' => $f['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags((string) $f['answer'])]];
        }

        return $items ? $this->schema(['@type' => 'FAQPage', 'mainEntity' => $items]) : $this;
    }

    public function articleSchema(BlogPost $post): self
    {
        $data = [
            '@type' => 'BlogPosting',
            'headline' => mb_substr($post->title, 0, 110),
            'description' => str_limit($post->excerpt ?: $post->content, 200),
            'datePublished' => ($post->published_at ?? $post->created_at)->toIso8601String(),
            'dateModified' => ($post->updated_at ?? $post->created_at)->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => $post->author_name ?: Settings::companyName()],
            'publisher' => ['@type' => 'Organization', 'name' => Settings::companyName()],
            'mainEntityOfPage' => route('blog.show', $post->slug),
            'inLanguage' => 'de-DE',
        ];
        if ($post->image) {
            $data['image'] = media_url($post->image);
        }
        if ($logo = Settings::get('company_logo')) {
            $data['publisher']['logo'] = ['@type' => 'ImageObject', 'url' => media_url($logo)];
        }

        return $this->schema($data);
    }

    public function jsonLd(): HtmlString
    {
        $out = '';
        $website = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => Settings::companyName(), 'url' => url('/').'/', 'inLanguage' => 'de-DE'];
        foreach (array_merge([$this->organization(), $website], $this->schemas) as $schema) {
            $out .= '<script type="application/ld+json">'.json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)."</script>\n";
        }

        return new HtmlString($out);
    }
}
