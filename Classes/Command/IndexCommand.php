<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Aistea\SiteChatbot\Utility\IndexServiceFactory;

final class IndexCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->setDescription('Reindex Site Chatbot')
            ->addOption('mode', 'm', InputOption::VALUE_REQUIRED, 'full or incremental', 'full');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $mode = (string)$input->getOption('mode');
        $indexService = IndexServiceFactory::create();
        if ($mode === 'incremental') {
            $indexService->incrementalReindex();
            $output->writeln('<info>Incremental reindex complete.</info>');
            return Command::SUCCESS;
        }

        $indexService->fullReindex();
        $output->writeln('<info>Full reindex complete.</info>');
        return Command::SUCCESS;
    }
}
