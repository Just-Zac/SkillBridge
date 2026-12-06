<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Escrow &amp; Milestone Payments — {{ $project->title }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Client: {{ $project->client?->name ?? 'N/A' }}
                    @if ($project->freelancer)
                        &middot; Freelancer: {{ $project->freelancer->name }}
                    @else
                        &middot; Freelancer: Unassigned
                    @endif
                </p>
            </div>
            <a href="{{ route('projects.show', $project) }}"
               class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Back to Project
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800 border border-green-200">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800 border border-red-200">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Assigned Freelancer Card --}}
            <div class="rounded-lg bg-white p-6 shadow-sm border border-gray-200 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Assigned Freelancer</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        Current Payee:
                        <span class="font-medium text-gray-900">
                            {{ $project->freelancer?->name ?? 'Not assigned yet' }}
                        </span>
                        <span class="text-gray-400">
                            &middot; Payer: {{ $project->client?->name ?? 'Client' }}
                        </span>
                    </p>
                </div>

                @if ($isClient)
                    <form method="POST"
                          action="{{ route('projects.escrow.assign-freelancer', $project) }}"
                          class="flex flex-wrap items-center gap-2">
                        @csrf
                        <select name="freelancer_id"
                                required
                                class="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Select a freelancer...</option>
                            @foreach ($freelancers as $freelancer)
                                <option value="{{ $freelancer->id }}"
                                    @selected((int) $project->freelancer_id === (int) $freelancer->id)>
                                    {{ $freelancer->name }} ({{ $freelancer->email }})
                                </option>
                            @endforeach
                        </select>
                        <button type="submit"
                                class="inline-flex items-center rounded-md bg-gray-800 px-3 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                            Save Freelancer
                        </button>
                    </form>
                @endif
            </div>

            {{-- Summary Cards --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Total Deposited</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">${{ number_format($totals['deposited'], 2) }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Currently Held</p>
                    <p class="mt-2 text-2xl font-semibold text-amber-600">${{ number_format($totals['held'], 2) }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Released</p>
                    <p class="mt-2 text-2xl font-semibold text-green-600">${{ number_format($totals['released'], 2) }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500">Refunded</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-700">${{ number_format($totals['refunded'], 2) }}</p>
                </div>
            </div>

            {{-- Milestone Payments --}}
            <div class="rounded-lg bg-white shadow-sm border border-gray-200 overflow-hidden">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900">Milestone Payments</h3>
                </div>

                <div class="divide-y divide-gray-200">
                    @forelse ($project->milestones as $milestone)
                        @php
                            $payment = $milestone->milestonePayments->sortByDesc('id')->first();
                            $status = $payment?->status ?? 'unfunded';
                        @endphp
                        <div class="p-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <div class="flex items-center gap-3">
                                    <h4 class="text-base font-semibold text-gray-900">{{ $milestone->title }}</h4>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                                        @if ($status === 'escrow_held') bg-amber-100 text-amber-800
                                        @elseif ($status === 'released') bg-green-100 text-green-800
                                        @elseif ($status === 'refunded') bg-gray-100 text-gray-800
                                        @else bg-slate-100 text-slate-700
                                        @endif">
                                        {{ str_replace('_', ' ', ucfirst($status)) }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-gray-600">
                                    Milestone Amount: <span class="font-medium">${{ number_format((float) $milestone->amount, 2) }}</span>
                                    @if ($payment?->funded_at)
                                        &middot; Funded: {{ $payment->funded_at->format('M d, Y H:i') }}
                                    @endif
                                    @if ($payment?->released_at)
                                        &middot; Released: {{ $payment->released_at->format('M d, Y H:i') }}
                                    @endif
                                </p>
                            </div>

                            @if ($isClient)
                                <div class="flex flex-wrap items-center gap-2">
                                    @if (in_array($status, ['unfunded', 'refunded'], true))
                                        @if ($project->freelancer_id && (int) $project->freelancer_id !== (int) $project->client_id)
                                            <form method="POST"
                                                  action="{{ route('projects.milestones.escrow.fund', [$project, $milestone]) }}"
                                                  class="flex flex-wrap items-center gap-2">
                                                @csrf
                                                <input type="number"
                                                       step="0.01"
                                                       min="0.01"
                                                       name="amount"
                                                       value="{{ $milestone->amount }}"
                                                       class="w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                <button type="submit"
                                                        class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                                                    Fund Escrow
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-md px-3 py-2">
                                                Assign a freelancer above first
                                            </span>
                                        @endif
                                    @elseif ($status === 'escrow_held')
                                        <form method="POST"
                                              action="{{ route('projects.milestones.escrow.release', [$project, $milestone]) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white hover:bg-green-500">
                                                Release Funds
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('projects.milestones.escrow.refund', [$project, $milestone]) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-500">
                                                Refund
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="p-6 text-sm text-gray-500">
                            No milestones found for this project.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Immutable Escrow Ledger --}}
            @if ($canViewLedger)
                <div class="rounded-lg bg-white shadow-sm border border-gray-200 overflow-hidden">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="text-lg font-medium text-gray-900">Immutable Escrow Ledger</h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-6 py-3">Date</th>
                                    <th class="px-6 py-3">Milestone</th>
                                    <th class="px-6 py-3">Type</th>
                                    <th class="px-6 py-3">Status</th>
                                    <th class="px-6 py-3">Payer</th>
                                    <th class="px-6 py-3">Payee</th>
                                    <th class="px-6 py-3 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($project->escrowLedgers as $entry)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-4 text-gray-600">
                                            {{ $entry->created_at?->format('M d, Y H:i') }}
                                        </td>
                                        <td class="px-6 py-4 text-gray-900">
                                            {{ $entry->milestone?->title ?? 'Project-level' }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 font-medium uppercase text-gray-800">
                                            {{ $entry->type }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-gray-600">
                                            {{ $entry->status }}
                                        </td>
                                        <td class="px-6 py-4 text-gray-600">
                                            {{ $entry->payer?->name ?? 'User #' . $entry->payer_id }}
                                        </td>
                                        <td class="px-6 py-4 text-gray-600">
                                            {{ $entry->payee?->name ?? 'User #' . $entry->payee_id }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right font-medium text-gray-900">
                                            ${{ number_format((float) $entry->amount, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-6 text-center text-gray-500">
                                            No ledger entries recorded yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>