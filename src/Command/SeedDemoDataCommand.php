<?php

namespace App\Command;

use App\DataFixtures\DemoDataSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-demo',
    description: 'Создаёт демо-пользователей, комнаты и брони, если база пуста.',
)]
class SeedDemoDataCommand extends Command
{
    public function __construct(private readonly DemoDataSeeder $seeder)
    {
        parent::__construct();
    }

    protected function execute(\Symfony\Component\Console\Input\InputInterface $input, \Symfony\Component\Console\Output\OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->seeder->seed()) {
            $io->success('Демо-данные созданы.');
        } else {
            $io->note('База уже содержит пользователей, демо-данные не добавлялись.');
        }

        return Command::SUCCESS;
    }
}
