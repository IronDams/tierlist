<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\CartoonCatalogSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-cartoons',
    description: 'Seeds the 25 validated 1980-2000 FR/RU cartoons and generates local SVG thumbnails.',
)]
final class SeedCartoonsCommand extends Command
{
    public function __construct(
        private readonly CartoonCatalogSeeder $seeder,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $count = $this->seeder->seed(true);
        $io->success(sprintf('Seeded %d cartoons and generated SVG thumbnails.', $count));

        return Command::SUCCESS;
    }
}
