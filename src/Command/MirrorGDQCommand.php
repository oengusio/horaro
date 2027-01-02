<?php

namespace App\Command;

use App\Entity\Schedule;
use App\Horaro\ScheduleImporter\CsvImporter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

use function sha1;
use function rename;
use function implode;
use function in_array;
use function sha1_file;
use function file_exists;
use function json_decode;
use function file_get_contents;
use function file_put_contents;
use function mb_internal_encoding;

#[AsCommand(name: 'horaro:mirror-gdq')]
class MirrorGDQCommand
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CsvImporter            $csvImporter
    )
    {
    }

    private function writeCSV(string $csv, string $filename): void
    {
        $currentHash = sha1($csv);

        $oldFile = "$filename.old";
        $oldHash = '';

        if (file_exists($oldFile)) {
            $oldHash = sha1_file($oldFile);
        }

        if ($oldHash === $currentHash) {
            echo "No changes.\n";
            exit;
        }

        file_put_contents($filename, $csv);
    }

    private function getName(object $item): ?string {
        if (isset($item->display_name) && $item->display_name) {
            return $item->display_name;
        }

        if (isset($item->name) && $item->name) {
            return $item->name;
        }

        return null;
    }

    public function __invoke(
        #[Argument('Horaro schedule id')] int $horaroScheduleId,
        #[Argument('GDQ schedule id')] int    $gdqScheduleId,
        OutputInterface                       $output,
    ): int
    {
        mb_internal_encoding('UTF-8');

        $data = json_decode(file_get_contents("https://gamesdonequick.com/api/schedule/$gdqScheduleId"));

        if (!isset($data->schedule)) {
            $output->writeln('No schedule found in response.');
            return Command::INVALID;
        }

        $csv = "Name;Runners;Run Time;Category;Host;Setup Time\n";

        foreach ($data->schedule as $item) {
            $length = $item->run_time ?? $item->length;
            if ($length === '0') {
                $length = '';
            }

            $setup = $item->setup_time ?? '0';
            if ($setup === '0') {
                $setup = '';
            }

            $name = $this->getName($item) ?? 'Interview';
            $category = $item->category ?? $item->topic;

            $runners = [];
            foreach ($item->runners ?? [] as $runner) {
                $runners[] = $runner->name;
            }
            $runners = implode(', ', $runners);

            $hosts = [];
            foreach ($item->hosts ?? $item->interviewers ?? [] as $host) {
                $hosts[] = $host->name;
            }
            $hosts = implode(', ', $hosts);

            $checkpoint = in_array('checkpoint', $item->tags);
            if ($checkpoint) {
                $runners = '';
            } else if ($item->type !== 'interview') {
                $category = $category . ' — ' . $item->console;
            }

            $csv .= "$name;$runners;$length;$category;$hosts;$setup\n";
        }

        // this stops if the CSV is not different from the previous one
        $filename = 'gdq.csv';
        $this->writeCSV($csv, $filename);

        $schedule = $this->entityManager->getRepository(Schedule::class)->find($horaroScheduleId);

        try {
            $importer = $this->csvImporter;
            $log = $importer->import($filename, $schedule, false, false);

            foreach ($log as $logItem) {
                $output->writeln(implode(': ', $logItem));
            }
        } catch (\Exception $e) {
            print_r($e);
            $output->writeln($e->getMessage());
            return Command::FAILURE;
        }

        rename($filename, "$filename.old");

        $output->writeln('Done');

        return Command::SUCCESS;
    }
}
