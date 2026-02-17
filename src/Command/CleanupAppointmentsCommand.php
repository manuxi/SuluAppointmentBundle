<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Command;

use Doctrine\ORM\EntityManagerInterface;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentDimensionContent;
use Manuxi\SuluAppointmentBundle\Entity\AppointmentStatusLog;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'sulu:appointment:cleanup',
    description: 'Automatically update status of expired appointments'
)]
class CleanupAppointmentsCommand extends Command
{
    private const STATUS_MAP = [
        'scheduled' => 'did_not_show',
        'confirmed' => 'did_not_show',
        'arrived' => 'completed',
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'before',
                'b',
                InputOption::VALUE_OPTIONAL,
                'Cutoff datetime (default: yesterday 23:59)',
                null,
            )
            ->addOption(
                'dry-run',
                null,
                InputOption::VALUE_NONE,
                'Show what would be changed without persisting',
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = $input->getOption('dry-run');

        $beforeParam = $input->getOption('before');
        if ($beforeParam) {
            try {
                $cutoff = new \DateTime($beforeParam);
            } catch (\Exception $e) {
                $io->error(\sprintf('Invalid date format: %s', $beforeParam));
                return Command::FAILURE;
            }
        } else {
            $cutoff = new \DateTime('yesterday 23:59:59');
        }

        $io->title('Appointment Cleanup');
        $io->text(\sprintf('Cutoff: %s', $cutoff->format('Y-m-d H:i:s')));

        if ($dryRun) {
            $io->note('DRY RUN – no changes will be persisted.');
        }

        $expiredContents = $this->findExpiredContents($cutoff);

        if (empty($expiredContents)) {
            $io->success('No expired appointments found.');
            return Command::SUCCESS;
        }

        $io->text(\sprintf('Found %d expired appointment(s) to process.', \count($expiredContents)));

        $updated = 0;
        $skipped = 0;

        foreach ($expiredContents as $content) {
            $currentStatus = $content->getStatus();

            if (null === $currentStatus || !isset(self::STATUS_MAP[$currentStatus])) {
                $skipped++;
                continue;
            }

            $newStatus = self::STATUS_MAP[$currentStatus];
            $appointment = $content->getAppointment();

            $io->text(\sprintf(
                '  [%s] "%s" (%s): %s → %s',
                $appointment->getId(),
                $content->getTitle() ?? '—',
                $content->getEnd()?->format('Y-m-d H:i') ?? '—',
                $currentStatus,
                $newStatus,
            ));

            if (!$dryRun) {
                $content->setStatus($newStatus);

                $log = new AppointmentStatusLog(
                    $appointment,
                    $currentStatus,
                    $newStatus,
                    null,
                    'system:cleanup',
                );
                $this->entityManager->persist($log);
            }

            $updated++;
        }

        if (!$dryRun) {
            $this->entityManager->flush();
        }

        $io->newLine();
        $io->success(\sprintf(
            '%s %d appointment(s), skipped %d.',
            $dryRun ? 'Would update' : 'Updated',
            $updated,
            $skipped,
        ));

        return Command::SUCCESS;
    }

    /**
     * @return AppointmentDimensionContent[]
     */
    private function findExpiredContents(\DateTimeInterface $cutoff): array
    {
        $qb = $this->entityManager->createQueryBuilder();

        $qb->select('dc')
            ->from(AppointmentDimensionContent::class, 'dc')
            ->join('dc.appointment', 'a')
            ->where('dc.end < :cutoff')
            ->andWhere('dc.stage = :stage')
            ->andWhere('dc.status IN (:statuses)')
            ->setParameter('cutoff', $cutoff)
            ->setParameter('stage', 'live')
            ->setParameter('statuses', \array_keys(self::STATUS_MAP))
            ->orderBy('dc.end', 'ASC');

        return $qb->getQuery()->getResult();
    }
}