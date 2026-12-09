<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Cartoon;
use App\Repository\CartoonRepository;
use Doctrine\ORM\EntityManagerInterface;

final class CartoonCatalogSeeder
{
    /** @return list<array{slug: string, titleFr: string, titleRu: string, year: int, color: string, accent: string, query: string}> */
    public static function catalogData(): array
    {
        return [
            ['slug' => 'myster-mask', 'titleFr' => 'Myster Mask', 'titleRu' => 'Чёрный Плащ', 'year' => 1991, 'color' => '#3c096c', 'accent' => '#9d4edd', 'query' => 'Myster+Mask+generique'],
            ['slug' => 'tintin', 'titleFr' => 'Les Aventures de Tintin', 'titleRu' => 'Приключения Тинтина', 'year' => 1991, 'color' => '#005f73', 'accent' => '#ee9b00', 'query' => 'Les+Aventures+de+Tintin+generique'],
            ['slug' => 'batman-tas', 'titleFr' => 'Batman (la série animée)', 'titleRu' => 'Бэтмен', 'year' => 1992, 'color' => '#141414', 'accent' => '#f5c518', 'query' => 'Batman+1992+generique'],
            ['slug' => 'sailor-moon', 'titleFr' => 'Sailor Moon', 'titleRu' => 'Сейлор Мун', 'year' => 1992, 'color' => '#7209b7', 'accent' => '#ff70a6', 'query' => 'Sailor+Moon+generique'],
            ['slug' => 'animaniacs', 'titleFr' => 'Animaniacs', 'titleRu' => 'Озорные анимашки', 'year' => 1993, 'color' => '#9b2226', 'accent' => '#ffd166', 'query' => 'Animaniacs+generique'],
            ['slug' => 'spider-man', 'titleFr' => "Spider-Man (l'homme-araignée)", 'titleRu' => 'Человек-паук', 'year' => 1994, 'color' => '#a4161a', 'accent' => '#0077b6', 'query' => 'Spider+Man+1994+generique'],
            ['slug' => 'timon-et-pumbaa', 'titleFr' => 'Timon et Pumbaa', 'titleRu' => 'Тимон и Пумба', 'year' => 1995, 'color' => '#588157', 'accent' => '#dda15e', 'query' => 'Timon+et+Pumbaa+generique'],
            ['slug' => 'minus-et-cortex', 'titleFr' => 'Minus et Cortex', 'titleRu' => 'Пинки и Брейн', 'year' => 1995, 'color' => '#2b2d42', 'accent' => '#ef233c', 'query' => 'Minus+et+Cortex+generique'],
            ['slug' => 'laboratoire-de-dexter', 'titleFr' => 'Le Laboratoire de Dexter', 'titleRu' => 'Лаборатория Декстера', 'year' => 1996, 'color' => '#4361ee', 'accent' => '#ff9f1c', 'query' => 'Le+Laboratoire+de+Dexter+generique'],
            ['slug' => 'pokemon', 'titleFr' => 'Pokémon', 'titleRu' => 'Покемон', 'year' => 1997, 'color' => '#d62828', 'accent' => '#fcbf49', 'query' => 'Pokemon+generique'],
            ['slug' => 'les-supers-nanas', 'titleFr' => 'Les Supers Nanas', 'titleRu' => 'Суперкрошки', 'year' => 1998, 'color' => '#ff4d6d', 'accent' => '#4cc9f0', 'query' => 'Les+Supers+Nanas+generique'],
            ['slug' => 'oggy-et-les-cafards', 'titleFr' => 'Oggy et les Cafards', 'titleRu' => 'Огги и тараканы', 'year' => 1998, 'color' => '#0096c7', 'accent' => '#ffbe0b', 'query' => 'Oggy+et+les+Cafards+generique'],
            ['slug' => 'bob-l-eponge', 'titleFr' => "Bob l'éponge", 'titleRu' => 'Губка Боб Квадратные Штаны', 'year' => 1999, 'color' => '#0077b6', 'accent' => '#ffd60a', 'query' => 'Bob+l+eponge+generique'],
            ['slug' => 'jackie-chan', 'titleFr' => 'Les Aventures de Jackie Chan', 'titleRu' => 'Приключения Джеки Чана', 'year' => 2000, 'color' => '#780000', 'accent' => '#fdf0d5', 'query' => 'Les+Aventures+de+Jackie+Chan+generique'],
            ['slug' => 'les-razmoket', 'titleFr' => 'Les Razmoket', 'titleRu' => 'Ох уж эти детки!', 'year' => 1991, 'color' => '#f08c00', 'accent' => '#74c0fc', 'query' => 'Les+Razmoket+generique'],
            ['slug' => 'le-bus-magique', 'titleFr' => 'Le Bus magique', 'titleRu' => 'Волшебный школьный автобус', 'year' => 1994, 'color' => '#2f9e44', 'accent' => '#ffd43b', 'query' => 'Le+Bus+magique+generique'],
            ['slug' => 'he-arnold', 'titleFr' => 'Hé Arnold!', 'titleRu' => 'Эй, Арнольд!', 'year' => 1996, 'color' => '#845ef7', 'accent' => '#ffd43b', 'query' => 'He+Arnold+generique'],
            ['slug' => 'digimon-adventure', 'titleFr' => 'Digimon Adventure', 'titleRu' => 'Приключения Дигимонов', 'year' => 1999, 'color' => '#1971c2', 'accent' => '#ff922b', 'query' => 'Digimon+Adventure+generique'],
            ['slug' => 'futurama', 'titleFr' => 'Futurama', 'titleRu' => 'Футурама', 'year' => 1999, 'color' => '#495057', 'accent' => '#fcc419', 'query' => 'Futurama+generique'],
            ['slug' => 'totally-spies', 'titleFr' => 'Totally Spies!', 'titleRu' => 'Тотally Спайс', 'year' => 2001, 'color' => '#cc5de8', 'accent' => '#51cf66', 'query' => 'Totally+Spies+generique'],
            ['slug' => 'kim-possible', 'titleFr' => 'Kim Possible', 'titleRu' => 'Ким Пять-с-Плюсом', 'year' => 2002, 'color' => '#212529', 'accent' => '#69db7c', 'query' => 'Kim+Possible+generique'],
            ['slug' => 'code-lyoko', 'titleFr' => 'Code Lyoko', 'titleRu' => 'Код Лиоко', 'year' => 2003, 'color' => '#1864ab', 'accent' => '#b197fc', 'query' => 'Code+Lyoko+generique'],
            ['slug' => 'winx-club', 'titleFr' => 'Winx Club', 'titleRu' => 'Клуб Винкс', 'year' => 2004, 'color' => '#e64980', 'accent' => '#74c0fc', 'query' => 'Winx+Club+generique'],
            ['slug' => 'avatar-le-dernier-maitre-de-l-air', 'titleFr' => "Avatar, le dernier maître de l'air", 'titleRu' => 'Аватар: Легенда об Аанге', 'year' => 2005, 'color' => '#087f5b', 'accent' => '#ffd43b', 'query' => 'Avatar+Le+Dernier+Maitre+de+l+Air+generique'],
            ['slug' => 'beyblade', 'titleFr' => 'Beyblade', 'titleRu' => 'Бейблэйд', 'year' => 2001, 'color' => '#364fc7', 'accent' => '#fa5252', 'query' => 'Beyblade+generique'],
        ];
    }

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CartoonRepository $cartoonRepository,
        private readonly string $projectDir,
    ) {
    }

    public function seed(bool $generateSvg = true): int
    {
        $svgDir = $this->projectDir . '/public/images/cartoons';
        if ($generateSvg && !is_dir($svgDir)) {
            mkdir($svgDir, 0775, true);
        }

        $count = 0;
        foreach (self::catalogData() as $index => $item) {
            $sortOrder = $index + 1;
            $imagePath = 'images/cartoons/' . $item['slug'] . '.svg';
            $genericUrl = 'https://www.youtube.com/results?search_query=' . $item['query'];

            $cartoon = $this->cartoonRepository->findOneBySlug($item['slug']);
            if ($cartoon === null) {
                $cartoon = new Cartoon(
                    $item['slug'],
                    $item['titleFr'],
                    $item['titleRu'],
                    $item['year'],
                    $imagePath,
                    $genericUrl,
                    $sortOrder,
                );
                $this->em->persist($cartoon);
            } else {
                $cartoon
                    ->setTitleFr($item['titleFr'])
                    ->setTitleRu($item['titleRu'])
                    ->setReleaseYear($item['year'])
                    ->setImagePath($imagePath)
                    ->setGenericUrl($genericUrl)
                    ->setSortOrder($sortOrder)
                    ->setIsActive(true);
            }

            if ($generateSvg) {
                file_put_contents(
                    $svgDir . '/' . $item['slug'] . '.svg',
                    $this->buildSvg($item['titleFr'], $item['year'], $item['color'], $item['accent'], $sortOrder),
                );
            }
            $count++;
        }

        $activeSlugs = array_column(self::catalogData(), 'slug');
        foreach ($this->cartoonRepository->findAll() as $cartoon) {
            if (!in_array($cartoon->getSlug(), $activeSlugs, true)) {
                $cartoon->setIsActive(false);
            }
        }

        $this->em->flush();

        return $count;
    }

    private function buildSvg(string $title, int $year, string $bg, string $accent, int $num): string
    {
        $escapedTitle = htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $initials = strtoupper(mb_substr(preg_replace('/[^[:alnum:]]+/u', '', $title) ?: 'DA', 0, 2));

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 180" role="img" aria-label="{$escapedTitle}">
  <defs>
    <linearGradient id="g{$num}" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$bg}"/>
      <stop offset="100%" stop-color="#0f172a"/>
    </linearGradient>
  </defs>
  <rect width="320" height="180" rx="16" fill="url(#g{$num})"/>
  <circle cx="272" cy="40" r="28" fill="{$accent}" opacity="0.22"/>
  <circle cx="46" cy="144" r="36" fill="{$accent}" opacity="0.14"/>
  <rect x="20" y="20" width="64" height="26" rx="13" fill="{$accent}"/>
  <text x="52" y="37" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-size="13" font-weight="800" fill="#0f172a">{$year}</text>
  <text x="160" y="102" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-size="44" font-weight="900" fill="{$accent}" letter-spacing="2">{$initials}</text>
  <text x="160" y="152" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-size="13" font-weight="700" fill="#f8fafc">{$escapedTitle}</text>
</svg>
SVG;
    }
}
