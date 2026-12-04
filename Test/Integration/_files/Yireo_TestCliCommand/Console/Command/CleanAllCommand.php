<?php
declare(strict_types=1);

namespace Yireo\TestCliCommand\Console\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CleanAllCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('yireo_test:clean_all');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $application = $this->getApplication();
        if ($application === null) {
            return Command::FAILURE;
        }

        return $application->find('cache:clean')->run(new ArrayInput([]), $output);
    }
}
