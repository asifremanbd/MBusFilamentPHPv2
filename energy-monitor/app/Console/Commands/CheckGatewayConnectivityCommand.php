<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckGatewayConnectivityCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gateways:check-connectivity';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check connectivity status of all gateways';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Dispatching gateway connectivity check job...');
        \App\Jobs\CheckGatewayConnectivity::dispatch();
        $this->info('Gateway connectivity check job dispatched successfully.');
        
        return 0;
    }
}
