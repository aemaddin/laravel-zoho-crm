<?php

namespace Asciisd\LaravelZohoCrm\Console\Commands;

use Illuminate\Console\Command;
use Asciisd\LaravelZohoCrm\Facades\ZohoCrm;
use com\zoho\crm\api\record\GetRecordsParam;
use com\zoho\crm\api\HeaderMap;
use com\zoho\crm\api\ParameterMap;

class ZohoCrmTestCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'zoho-crm:test 
                            {--module=Leads : The module to test (default: Leads)}
                            {--limit=5 : Number of records to fetch (default: 5)}';

    /**
     * The console command description.
     */
    protected $description = 'Test Zoho CRM connection and fetch sample data';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $module = $this->option('module');
        $limit = (int) $this->option('limit');

        $this->info("Testing Zoho CRM connection...");

        try {
            // Test organization info
            $this->testOrganization();
            
            // Test modules
            $this->testModules();
            
            // Test records
            $this->testRecords($module, $limit);
            
            $this->info('✓ All tests passed successfully!');
            return 0;
            
        } catch (\Exception $e) {
            $this->error("✗ Test failed: {$e->getMessage()}");
            $this->line("Stack trace: {$e->getTraceAsString()}");
            return 1;
        }
    }

    /**
     * Test organization information
     */
    protected function testOrganization(): void
    {
        $this->line('Testing organization info...');
        
        $response = ZohoCrm::org()->getOrganizations();
        
        if ($response->isExpected()) {
            $organizations = $response->getObject();
            if ($organizations && count($organizations) > 0) {
                $org = $organizations[0];
                $this->info("✓ Connected to organization: {$org->getCompanyName()}");
            }
        } else {
            throw new \Exception('Failed to fetch organization info');
        }
    }

    /**
     * Test modules
     */
    protected function testModules(): void
    {
        $this->line('Testing modules...');
        
        $response = ZohoCrm::modules()->getModules();
        
        if ($response->isExpected()) {
            $modules = $response->getObject();
            if ($modules && count($modules) > 0) {
                $moduleNames = array_map(fn($module) => $module->getAPIName(), $modules);
                $this->info('✓ Available modules: ' . implode(', ', array_slice($moduleNames, 0, 5)) . 
                           (count($moduleNames) > 5 ? '...' : ''));
            }
        } else {
            throw new \Exception('Failed to fetch modules');
        }
    }

    /**
     * Test records
     */
    protected function testRecords(string $module, int $limit): void
    {
        $this->line("Testing records from {$module} module...");
        
        $paramInstance = new ParameterMap();
        $paramInstance->add(GetRecordsParam::perPage(), $limit);
        
        $headerInstance = new HeaderMap();
        
        $response = ZohoCrm::records()->getRecords($module, $paramInstance, $headerInstance);
        
        if ($response->isExpected()) {
            $records = $response->getObject();
            if ($records && $records->getData() && count($records->getData()) > 0) {
                $recordsData = $records->getData();
                $this->info("✓ Fetched {$records->getInfo()->getCount()} records from {$module}");
                
                // Display first record details
                if (count($recordsData) > 0) {
                    $firstRecord = $recordsData[0];
                    $this->table(
                        ['Field', 'Value'],
                        [
                            ['ID', $firstRecord->getId()],
                            ['Created Time', $firstRecord->getCreatedTime()?->format('Y-m-d H:i:s')],
                            ['Modified Time', $firstRecord->getModifiedTime()?->format('Y-m-d H:i:s')],
                        ]
                    );
                }
            } else {
                $this->warn("No records found in {$module} module");
            }
        } else {
            throw new \Exception("Failed to fetch records from {$module} module");
        }
    }
}
