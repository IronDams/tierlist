<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\CartoonRepository;
use App\Service\YoutubeVideoResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * TECH-017: idempotent, validated data-entry command for cartoon video
 * sources (FR-10). Only IDs/URLs passing YoutubeVideoResolver and only the
 * statuses of the allowed enum are stored. Every recorded value must be
 * backed by an embed integration test documented in docs/VIDEO_SOURCES.md.
 */
#[AsCommand(
    name: 'app:cartoon:set-video',
    description: 'Set the YouTube video reference (ID or URL) and source status of a cartoon',
)]
final class SetCartoonVideoCommand extends Command
{
    public function __construct(
        private readonly CartoonRepository $cartoonRepository,
        private readonly YoutubeVideoResolver $resolver,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('slug', InputArgument::REQUIRED, 'Cartoon slug (e.g. tom-sawyer)')
            ->addArgument('status', InputArgument::REQUIRED, 'Source status: identified | not_identified | embed_blocked')
            ->addArgument('video', InputArgument::OPTIONAL, 'YouTube video ID or https:// URL (required when status = identified)')
            ->addOption('clear', null, InputOption::VALUE_NONE, 'Reset the cartoon to no video reference (both columns NULL)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $slug = (string) $input->getArgument('slug');
        $status = (string) $input->getArgument('status');
        $video = $input->getArgument('video');
        $video = is_string($video) ? trim($video) : '';

        $cartoon = $this->cartoonRepository->findOneBySlug($slug);
        if ($cartoon === null) {
            $io->error(sprintf('Unknown cartoon slug "%s".', $slug));

            return Command::FAILURE;
        }

        if ($input->getOption('clear')) {
            $cartoon->setYoutubeVideoId(null);
            $cartoon->setYoutubeVideoStatus(null);
            $this->em->flush();
            $io->success(sprintf('%s: video reference cleared (fallback active).', $slug));

            return Command::SUCCESS;
        }

        if (!$this->resolver->isValidStatus($status)) {
            $io->error(sprintf(
                'Invalid status "%s". Allowed: %s.',
                $status,
                implode(', ', YoutubeVideoResolver::ALLOWED_STATUSES),
            ));

            return Command::FAILURE;
        }

        $videoId = null;
        if ($video !== '') {
            $videoId = $this->resolver->extractVideoId($video);
            if ($videoId === null) {
                $io->error('Invalid video reference: expected a raw 11-character video ID or an https:// YouTube URL (watch?v=, youtu.be/, embed/).');

                return Command::FAILURE;
            }
        }

        if ($status === YoutubeVideoResolver::STATUS_IDENTIFIED && $videoId === null) {
            $io->error('Status "identified" requires a valid YouTube video ID or URL.');

            return Command::FAILURE;
        }

        if ($status !== YoutubeVideoResolver::STATUS_IDENTIFIED && $videoId === null) {
            // Keeping the stored ID is allowed for embed_blocked (the video
            // exists but its integration is unavailable); clearing it keeps
            // the state unambiguous for not_identified.
            $videoId = $cartoon->getYoutubeVideoId();
        }

        $cartoon->setYoutubeVideoId($videoId);
        $cartoon->setYoutubeVideoStatus($status);
        $this->em->flush();

        $io->success(sprintf(
            '%s: status=%s%s',
            $slug,
            $status,
            $videoId !== null ? ', videoId=' . $videoId : '',
        ));

        return Command::SUCCESS;
    }
}
