@extends('layouts.app')

@section('title', 'Edit Beasiswa | Beasiswa Checker')

@section('content')
<section aria-labelledby="h-edit-scholarship" class="max-w-4xl space-y-6">
    <div>
        <h1 id="h-edit-scholarship" class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Edit Beasiswa</h1>
        <p class="text-sm text-slate-600 mt-1.5">{{ $scholarship->name }}</p>
    </div>

    <form method="POST" action="{{ route('admin.scholarships.update', $scholarship) }}" class="bg-white rounded-xl border border-slate-200 p-6">
        @csrf
        @method('PUT')
        @include('admin.scholarships._form', ['scholarship' => $scholarship])
    </form>
</section>
@endsection
