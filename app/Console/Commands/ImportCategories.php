<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Category;
use App\Services\CohereService;
use Maatwebsite\Excel\Facades\Excel;

class ImportCategories extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:categories';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Importing categories into the categories table from the excel sheet';

    private $cohereService;

    public function __construct(CohereService $cohereService)
    {
        parent::__construct();
        $this->cohereService = $cohereService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = public_path('import/categories.xlsx');
        
        if (!file_exists($filePath)) {
            $this->error("Invalid File or file not found: {$filePath}");
            return 1;
        }

        $this->info('Importing categories...');

        // Clear existing categories
        Category::truncate();

        // Importing from Excel
        $data = Excel::toArray([], $filePath);
        $rows = $data[0]; // First tab
        
        // Skip header row
        array_shift($rows);

        // Prepare batch data
        $categories = [];
        $texts = [];

        foreach ($rows as $index => $row) {
            if (count($row) >= 4) {
                $searchableText = trim(
                    ($row[0] ?? '') . ' ' . 
                    ($row[1] ?? '') . ' ' . 
                    ($row[2] ?? '') . ' ' . 
                    ($row[3] ?? '')
                );

                if (!empty($searchableText)) {
                    $categories[] = [
                        'main_category' => $row[0] ?? '',
                        'sub_category' => $row[1] ?? '',
                        'service' => $row[2] ?? '',
                        'keywords' => $row[3] ?? '',
                    ];
                    $texts[] = $searchableText;
                }
            }
        }

        $this->info('Processing ' . count($categories) . ' categories...');

        // Generate embeddings in batches
        $progress = $this->output->createProgressBar(count($categories));
        $progress->start();

        // Process in chunks to handle large datasets
        $chunks = array_chunk($categories, 50); // Smaller chunks for better memory management
        
        $textChunks = array_chunk($texts, 50);

        foreach (array_keys($chunks) as $chunkIndex) {
            $categoryChunk = $chunks[$chunkIndex];
            $textChunk = $textChunks[$chunkIndex];
            
            // Get embeddings for this chunk
            $embeddings = $this->cohereService->getBatchEmbeddings($textChunk);
            
            // Save categories with embeddings
            foreach ($categoryChunk as $index => $categoryData) {
                $embedding = $embeddings[$index] ?? null;
                
                Category::create([
                    'main_category' => $categoryData['main_category'],
                    'sub_category' => $categoryData['sub_category'],
                    'service' => $categoryData['service'],
                    'keywords' => $categoryData['keywords'],
                    'embedding' => $embedding
                ]);

                $progress->advance();
            }

            // Add delay between chunks to respect rate limits
            if ($chunkIndex < count($chunks) - 1) {
                sleep(1); // 1 second delay between chunks
            }
        }
        
        $progress->finish();
        $this->info("\nImport completed successfully with Cohere embeddings!");

        return 0;
    }
}
