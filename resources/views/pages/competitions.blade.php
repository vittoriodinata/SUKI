@extends('layouts.app')
@section('title','Competitions | SUKI')
@section('content')
@include('pages.hero',['eyebrow'=>'Explore opportunities','title'=>'Find a challenge worth solving.','description'=>'Browse university-level competitions designed to test your thinking, grow your skills, and connect you with ambitious peers.'])
<section class="page-content section-pad-sm"><div class="container">
    <form method="GET" action="{{ route('competitions') }}" class="competition-filters">
        <details open class="filter-drawer">
            <summary>Search and filters</summary>
            <x-form.grid class="filter-fields">
                <x-form.field name="q" label="Keyword"><input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Title, description, organization"></x-form.field>
                <x-form.field name="organization" label="Organization"><select id="organization" name="organization"><option value="">All organizations</option>@foreach($organizations as $organization)<option value="{{ $organization->id }}" @selected(($filters['organization'] ?? '')==$organization->id)>{{ $organization->name }}</option>@endforeach</select></x-form.field>
                <x-form.field name="status" label="Status"><select id="status" name="status"><option value="open" @selected(($filters['status'] ?? 'open')==='open')>Open</option><option value="upcoming" @selected(($filters['status'] ?? '')==='upcoming')>Upcoming</option><option value="closed" @selected(($filters['status'] ?? '')==='closed')>Closed</option></select></x-form.field>
                <x-form.field name="mode" label="Mode"><select id="mode" name="mode"><option value="">Any mode</option>@foreach(['online','offline','hybrid'] as $mode)<option value="{{ $mode }}" @selected(($filters['mode'] ?? '')===$mode)>{{ ucfirst($mode) }}</option>@endforeach</select></x-form.field>
                <x-form.field name="participation" label="Participation"><select id="participation" name="participation"><option value="">Any</option><option value="individual" @selected(($filters['participation'] ?? '')==='individual')>Individual</option><option value="team" @selected(($filters['participation'] ?? '')==='team')>Team</option></select></x-form.field>
                <x-form.field name="fee" label="Fee"><select id="fee" name="fee"><option value="">Any price</option><option value="free" @selected(($filters['fee'] ?? '')==='free')>Free</option><option value="paid" @selected(($filters['fee'] ?? '')==='paid')>Paid</option></select></x-form.field>
                <x-form.field name="deadline_from" label="Deadline from"><input id="deadline_from" type="date" name="deadline_from" value="{{ $filters['deadline_from'] ?? '' }}"></x-form.field>
                <x-form.field name="deadline_to" label="Deadline to"><input id="deadline_to" type="date" name="deadline_to" value="{{ $filters['deadline_to'] ?? '' }}"></x-form.field>
                <x-form.field name="sort" label="Sort"><select id="sort" name="sort"><option value="newest" @selected(($filters['sort'] ?? 'newest')==='newest')>Newest</option><option value="deadline" @selected(($filters['sort'] ?? '')==='deadline')>Deadline soonest</option><option value="participants" @selected(($filters['sort'] ?? '')==='participants')>Most participants</option></select></x-form.field>
                <div class="form-field category-chip-field full"><span class="form-label">Categories</span><x-form.chip-group name="categories" :items="$categories" :selected="$filters['categories'] ?? []" /></div>
                <div class="form-filter-actions"><button class="btn-suki" type="submit">Apply filters</button><a class="small-button" href="{{ route('competitions') }}">Clear all</a></div>
            </x-form.grid>
        </details>
    </form>
    @if($activeFilters)<div class="active-filter-chips" aria-label="Active filters">@foreach($activeFilters as $key=>$label)
        @php($query=request()->query())@if(str_starts_with($key,'category_'))@php($id=(int)substr($key,9))@php($query['categories']=array_values(array_filter($query['categories'] ?? [],fn($v)=>(int)$v!==$id)))@if(empty($query['categories']))@unset($query['categories'])@endif @else @unset($query[$key]) @endif
        <a href="{{ route('competitions',$query) }}">{{ $label }} ×</a>
    @endforeach<a href="{{ route('competitions') }}">Clear all</a></div>@endif
    <p class="result-count">{{ $competitions->total() }} competitions found</p>
    <div class="row g-4 mt-2" id="competitionGrid">@foreach($competitions as $item)<div class="col-md-6 col-lg-4">@include('competition',['item'=>$item])</div>@endforeach</div>
    @if($competitions->isEmpty())<div class="empty-panel mt-4"><h3>No competitions found</h3><p>Try changing or clearing a filter to see more opportunities.</p><a href="{{ route('competitions') }}" class="btn-suki">Clear filters</a></div>@endif
    <div class="mt-4">{{ $competitions->links() }}</div>
</div></section>
@endsection
