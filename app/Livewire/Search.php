<?php
namespace App\Livewire;

use App\Models\Category;
use App\Services\CohereService;
use Livewire\Component;

class Search extends Component
{
    public $searchQuery = ''; 
    public $isSearching = false;
    public $noResults = false;
    public $results = [];

    private $cohereService;

    public function boot()
    {
        $this->cohereService = new CohereService();
    }

    public function render()
    {
         return view('livewire.search');
    }

     public function updatedSearchQuery()
    {
        $this->search();
    }

    /* Matching search query with stored embeddings and return top 5 results */
    public function search(){
         
        if (empty(trim($this->searchQuery))) {
            $this->results = [];
            $this->noResults = false;
            $this->isSearching = false;
            return;
        }

        $this->isSearching = true;
        $this->results = [];
        $this->noResults = false;

        try {
            // Generate embedding for search query
            $queryEmbedding = $this->cohereService->getSearchEmbedding($this->searchQuery);

            if (!$queryEmbedding) {
                $this->isSearching = false;
                $this->noResults = true;
                return;
            }

            // Get all categories with embeddings
            $categories = Category::whereNotNull('embedding')->get();
            
            $similarities = [];

            foreach ($categories as $category) {
                if ($category->embedding && is_array($category->embedding)) {
                    $similarity = $this->cohereService->cosineSimilarity(
                        $queryEmbedding, 
                        $category->embedding
                    );
                    
                    if ($similarity > 0.1) {
                        $similarities[] = [
                            'category' => $category,
                            'similarity' => $similarity
                        ];
                    }
                }
            }

            // Sort by similarity (highest first)
            usort($similarities, function($a, $b) {
                return $b['similarity'] <=> $a['similarity'];
            });

            // Take top 5 results
            $this->results = array_slice($similarities, 0, 5);
            $this->noResults = empty($this->results);

        } catch (\Exception $e) {
            \Log::error('Search error: ' . $e->getMessage());
            $this->noResults = true;
        }

        $this->isSearching = false;
    }
    
}
