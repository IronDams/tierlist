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
            ['slug' => 'tom-sawyer', 'titleFr' => 'Les Aventures de Tom Sawyer', 'titleRu' => 'Приключения Тома Сойера', 'year' => 1980, 'color' => '#2b5876', 'accent' => '#f7b733', 'query' => 'Les+Aventures+de+Tom+Sawyer+generique'],
            ['slug' => 'les-schtroumpfs', 'titleFr' => 'Les Schtroumpfs', 'titleRu' => 'Смурфики', 'year' => 1981, 'color' => '#1e6fd9', 'accent' => '#ffffff', 'query' => 'Les+Schtroumpfs+generique'],
            ['slug' => 'inspecteur-gadget', 'titleFr' => 'Inspecteur Gadget', 'titleRu' => 'Инспектор Гаджет', 'year' => 1983, 'color' => '#3f4c6b', 'accent' => '#ff6b35', 'query' => 'Inspecteur+Gadget+generique'],
            ['slug' => 'les-bisounours', 'titleFr' => 'Les Bisounours', 'titleRu' => 'Заботливые мишки', 'year' => 1985, 'color' => '#d94f90', 'accent' => '#ffd166', 'query' => 'Les+Bisounours+generique'],
            ['slug' => 'les-gummi', 'titleFr' => 'Les Gummi', 'titleRu' => 'Приключения мишек Гамми', 'year' => 1985, 'color' => '#6a3093', 'accent' => '#f9c74f', 'query' => 'Les+Gummi+generique'],
            ['slug' => 'il-etait-une-fois-la-vie', 'titleFr' => 'Il était une fois... la Vie', 'titleRu' => 'Жил-был человек / Жизнь', 'year' => 1987, 'color' => '#b22234', 'accent' => '#ffd6a5', 'query' => 'Il+etait+une+fois+la+Vie+generique'],
            ['slug' => 'la-bande-a-picsou', 'titleFr' => 'La Bande à Picsou', 'titleRu' => 'Утиные истории', 'year' => 1987, 'color' => '#0b4f6c', 'accent' => '#f4d35e', 'query' => 'La+Bande+a+Picsou+generique'],
            ['slug' => 'tortues-ninja', 'titleFr' => 'Tortues Ninja', 'titleRu' => 'Черепашки-ниндзя', 'year' => 1987, 'color' => '#2d6a4f', 'accent' => '#e63946', 'query' => 'Tortues+Ninja+1987+generique'],
            ['slug' => 'winnie-l-ourson', 'titleFr' => "Les Nouvelles Aventures de Winnie l'ourson", 'titleRu' => 'Новые приключения Винни-Пуха', 'year' => 1988, 'color' => '#c85a17', 'accent' => '#ffcf56', 'query' => 'Les+Nouvelles+Aventures+de+Winnie+l+ourson+generique'],
            ['slug' => 'tic-et-tac', 'titleFr' => 'Tic et Tac, les rangers du risque', 'titleRu' => 'Чип и Дейл спешат на помощь', 'year' => 1989, 'color' => '#7f4f24', 'accent' => '#ffb703', 'query' => 'Tic+et+Tac+rangers+du+risque+generique'],
            ['slug' => 'super-baloo', 'titleFr' => 'Super Baloo', 'titleRu' => 'Чудеса на виражах', 'year' => 1990, 'color' => '#1d3557', 'accent' => '#f77f00', 'query' => 'Super+Baloo+generique'],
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
                    ->setSortOrder($sortOrder);
            }

            if ($generateSvg) {
                file_put_contents(
                    $svgDir . '/' . $item['slug'] . '.svg',
                    $this->buildSvg($item['titleFr'], $item['year'], $item['color'], $item['accent'], $sortOrder),
                );
            }
            $count++;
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
