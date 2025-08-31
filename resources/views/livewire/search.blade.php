<div class="container">
    <section id="search">
        <div class="row pt-5 mt-5">
            <div class="col-6 offset-3">
                <div class="form-group">
                    <input type="text" class="form-control" placeholder="Search here..." wire:model.live.debounce.500ms='searchQuery' @if($isSearching) readonly disabled @endif >
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-6 offset-3">
                
                @if(!empty(trim($searchQuery)) && !$isSearching)
                    <p class="mt-2">
                        @if(!empty($results))
                            Found {{ count($results) }} result{{ count($results) !== 1 ? 's' : '' }} for "{{ $searchQuery }}"
                        @elseif($noResults)
                            No results found for "{{ $searchQuery }}"
                        @endif
                    </p>
                @endif

                {{-- Generating results --}}
                @if(!empty($results))
                    <ul class="list-group">
                        @foreach($results as $index => $result)
                            @if($result['category']->service)
                                <li class="list-group-item">
                                    {{ $result['category']->service }}
                                    <small>In {{ $result['category']->main_category }} @if($result['category']->sub_category) > {{ $result['category']->sub_category }} @endif </small>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>
</div>