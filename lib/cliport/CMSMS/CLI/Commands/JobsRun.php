<?php
#--------------------------------------------------
# See LICENSE for full license information.
#--------------------------------------------------
namespace CMSMS\CLI\Commands;

use \CMSMS\CLI\App;
use \CMSMS\CLI\GetOptExt\Command;
use \CMSMS\CLI\GetOptExt\Option;
use \CMSMS\CLI\GetOptExt\GetOpt;

class JobsRun extends Command
{
    public function __construct(App $app)
    {
        parent::__construct($app, 'jobs-run');
        $this->setDescription('Process pending CmsJobManager jobs');
        $this->addOption(Option::Create('f', 'force')
            ->setDescription('Ignore frequency throttle and process now'));
        $this->addOption(Option::Create('v', 'verbose')
            ->setDescription('Show details of each processed job'));
    }

    public function handle()
    {
        $db = $this->getDb();
        $force = $this->getOption('force')->getValue();
        $verbose = $this->getOption('verbose')->getValue();

        $mod = \cms_utils::get_module('CmsJobManager');
        if (!$mod) throw new \RuntimeException("CmsJobManager module not available");

        // Check frequency throttle (unless --force)
        if (!$force) {
            $now = time();
            $last_run = (int) $mod->GetPreference('last_processing');
            $freq = \CmsJobManager\utils::get_async_freq();
            $remaining = ($last_run + $freq) - $now;
            if ($remaining > 0) {
                echo "Jobs were processed " . ($now - $last_run) . "s ago (throttle: {$freq}s). Use --force to override.\n";
                return;
            }
        }

        // Clear bad jobs first
        \CmsJobManager\JobQueue::clear_bad_jobs();

        // Get pending jobs
        $jobs = \CmsJobManager\JobQueue::get_jobs();
        if (!is_array($jobs) || count($jobs) == 0) {
            echo "No pending jobs\n";
            return;
        }

        $now = time();
        $processed = 0;
        $errors = 0;

        foreach ($jobs as $job) {
            $name = $job->name;
            try {
                if ($verbose) echo "Processing: $name ... ";
                $job->execute();

                if (\CmsJobManager\utils::job_recurs($job)) {
                    $job->start = \CmsJobManager\utils::calculate_next_start_time($job);
                    if ($job->start) {
                        $job->errors = 0;
                        $mod->save_job($job);
                        if ($verbose) echo "done (next: " . date('Y-m-d H:i:s', $job->start) . ")\n";
                    } else {
                        $mod->delete_job($job);
                        if ($verbose) echo "done (expired, removed)\n";
                    }
                } else {
                    $mod->delete_job($job);
                    if ($verbose) echo "done (one-shot, removed)\n";
                }
                $processed++;
            } catch (\Exception $e) {
                $errors++;
                // Increment error count
                $db->Execute(
                    'UPDATE ' . \CmsJobManager::table_name() . ' SET errors = errors + 1 WHERE id = ?',
                    [$job->id]
                );
                if ($verbose) {
                    echo "ERROR: " . $e->getMessage() . "\n";
                } else {
                    echo "Error processing '$name': " . $e->getMessage() . "\n";
                }
            }
        }

        $mod->SetPreference('last_processing', $now);
        echo "Processed $processed job(s)";
        if ($errors) echo ", $errors error(s)";
        echo "\n";
    }
}
