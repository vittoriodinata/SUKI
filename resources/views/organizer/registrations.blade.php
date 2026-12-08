@extends('layouts.app')

@section('title', 'Registrations | SUKI')

@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Organizer workspace</p><h1>{{ $competition->title }}</h1><p>Student registrations for this competition.</p></div></section>
<section class="section-pad-sm"><div class="container">
    <a href="{{ route('organizer.dashboard') }}" class="small-button">← Back to workspace</a>
    @if (session('status')) <div class="notice-success mt-3" role="status">{{ session('status') }}</div> @endif
    <div class="dashboard-panel mt-4"><div class="table-scroll"><table class="management-table"><thead><tr><th>Student</th><th>University</th><th>Student ID</th><th>Registered</th><th>Status</th><th>Update</th></tr></thead><tbody>
        @forelse($registrations as $registration)
            <tr>
                <td><strong>{{ $registration->user->name }}</strong><small>{{ $registration->user->email }}</small></td>
                <td>{{ $registration->user->university ?: '—' }}</td>
                <td>{{ $registration->user->student_id ?: '—' }}</td>
                <td>{{ $registration->registered_at?->format('M d, Y H:i') }}</td>
                <td>{{ ucfirst($registration->status) }}</td>
                <td>
                    <form method="POST" action="{{ route('organizer.registrations.status', $registration) }}" class="role-form">
                        @csrf
                        @method('PATCH')
                        <x-form.grid class="role-form-grid">
                            <x-form.field name="status" label="Status">
                                <select name="status" aria-label="Registration status for {{ $registration->user->name }}">
                                    <option value="pending" @selected($registration->status === 'pending')>Pending</option>
                                    <option value="confirmed" @selected($registration->status === 'confirmed')>Confirmed</option>
                                    <option value="cancelled" @selected($registration->status === 'cancelled')>Cancelled</option>
                                </select>
                            </x-form.field>
                        </x-form.grid>
                        <button class="small-button mt-1" type="submit">Save</button>
                    </form>
                </td>
            </tr>
        @empty<tr><td colspan="5" class="empty-copy">No students have registered yet.</td></tr>@endforelse
    </tbody></table></div></div>
</div></section>
@endsection
