@extends('layouts.app')

@section('title', 'Add New Assignment - EL MANASSA')

@section('content')
<h4 class="fw-bold mb-4">Add New Assignment</h4>

<div class="card border-0 shadow-sm" style="max-width: 780px;">
    <div class="card-body p-4">
        <form action="{{ route('assignments.store') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label fw-semibold">Title</label>
                <input type="text" name="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror" placeholder="Enter assignment title" required>
                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Description</label>
                <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror" placeholder="Enter assignment description" required>{{ old('description') }}</textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">Due Date</label>
                <input type="date" name="due_date" value="{{ old('due_date') }}" class="form-control @error('due_date') is-invalid @enderror" required>
                @error('due_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="btn btn-primary px-4">Add Assignment</button>
        </form>
    </div>
</div>
@endsection