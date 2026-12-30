@extends('layouts.app')

@section('title', 'Tambah Beasiswa | Beasiswa Checker')

@section('content')
<section aria-labelledby="h-create-scholarship" class="max-w-4xl space-y-6">
    <div>
        <h1 id="h-create-scholarship" class="font-display text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Tambah Beasiswa</h1>
        <p class="text-sm text-slate-600 mt-1.5">Lengkapi data master beasiswa baru untuk katalog.</p>
    </div>

    <form method="POST" action="{{ route('admin.scholarships.store') }}" class="bg-white rounded-xl border border-slate-200 p-6">
        @csrf
        @include('admin.scholarships._form')
    </form>
</section>
@endsection
