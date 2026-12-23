<?php

declare(strict_types=1);

namespace App\Presentation\Events\Console;

use App\Application\Events\Domain\Model\CarrierService;
use App\Application\Events\Port\Outbound\CarrierServiceRepositoryInterface;
use App\Application\Events\Port\Outbound\EventCatalogRepositoryInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:carrier:set-service',
    description: 'Sets carrier transfer decision (collecting, confirmed, declined), price, and delay for an event',
)]
final class SetCarrierServiceCommand extends Command
{
    public function __construct(
        private readonly EventCatalogRepositoryInterface $catalogRepository,
        private readonly CarrierServiceRepositoryInterface $carrierServiceRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('eventId', InputArgument::REQUIRED, 'Event ID (e.g. nba-all-star)')
            ->addArgument('status', InputArgument::REQUIRED, 'Status: collecting, confirmed, declined')
            ->addOption('price', null, InputOption::VALUE_OPTIONAL, 'Round-trip transfer price per person in rubles (required when confirmed)')
            ->addOption('delay', null, InputOption::VALUE_OPTIONAL, 'Event end delay in minutes (0..180)', '0');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $eventId = (string) $input->getArgument('eventId');
        $status = (string) $input->getArgument('status');
        $priceRaw = $input->getOption('price');
        $delayRaw = (string) $input->getOption('delay');

        $event = $this->catalogRepository->findEventById($eventId);
        if ($event === null) {
            $output->writeln(sprintf('<error>Event "%s" not found.</error>', $eventId));

            return Command::FAILURE;
        }

        if (!in_array($status, [CarrierService::STATUS_COLLECTING, CarrierService::STATUS_CONFIRMED, CarrierService::STATUS_DECLINED], true)) {
            $output->writeln('<error>Status must be one of: collecting, confirmed, declined.</error>');

            return Command::FAILURE;
        }

        $price = null;
        if ($status === CarrierService::STATUS_CONFIRMED) {
            if ($priceRaw === null || !ctype_digit((string) $priceRaw) || (int) $priceRaw <= 0) {
                $output->writeln('<error>--price must be a positive integer when status is confirmed.</error>');

                return Command::FAILURE;
            }
            $price = (int) $priceRaw;
        }

        if (!ctype_digit($delayRaw) || (int) $delayRaw < 0 || (int) $delayRaw > 180) {
            $output->writeln('<error>--delay must be an integer between 0 and 180.</error>');

            return Command::FAILURE;
        }

        $existing = $this->carrierServiceRepository->findForEvent($event->id, $event->date);
        $service = new CarrierService(
            eventId: $event->id,
            eventDate: $event->date,
            status: $status,
            price: $price,
            delay: (int) $delayRaw,
            minPassengers: $existing->minPassengers,
            estimatedPrice: $existing->estimatedPrice,
            decisionBy: $existing->decisionBy,
        );

        $this->carrierServiceRepository->save($service);
        $output->writeln(sprintf(
            '<info>Updated carrier service for %s (%s): status=%s, price=%s, delay=%d</info>',
            $event->id,
            $event->date,
            $status,
            $price === null ? 'null' : (string) $price,
            $service->delay,
        ));

        return Command::SUCCESS;
    }
}
