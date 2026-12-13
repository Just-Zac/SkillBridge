<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Project Invoices') }} — {{ $project->title }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ __('Manage invoices, payment statuses, and outstanding balances.') }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('projects.expenses.index', $project) }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                    {{ __('View Expenses') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 rounded-md bg-green-50 border border-green-200 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-md bg-red-50 border border-red-200 text-sm text-red-700 space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <!-- Account Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Total Invoiced') }}</div>
                    <div class="mt-2 text-2xl font-bold text-gray-900">
                        {{ $account->currency }} {{ number_format((float) $account->total_invoiced, 2) }}
                    </div>
                </div>

                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Total Paid') }}</div>
                    <div class="mt-2 text-2xl font-bold text-emerald-700">
                        {{ $account->currency }} {{ number_format((float) $account->total_paid, 2) }}
                    </div>
                </div>

                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Approved Expenses') }}</div>
                    <div class="mt-2 text-2xl font-bold text-indigo-700">
                        {{ $account->currency }} {{ number_format((float) $account->approved_expenses_total, 2) }}
                    </div>
                </div>

                <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Outstanding Balance') }}</div>
                    <div class="mt-2 text-2xl font-bold text-amber-700">
                        {{ $account->currency }} {{ number_format((float) $account->outstanding_balance, 2) }}
                    </div>
                </div>
            </div>

            <!-- Generate New Invoice Form -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-900 mb-4">{{ __('Generate Project Invoice') }}</h3>

                <form method="POST" action="{{ route('projects.invoices.store', $project) }}" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                    @csrf

                    <div>
                        <label for="subtotal" class="block text-sm font-medium text-gray-700">{{ __('Subtotal') }}</label>
                        <input id="subtotal" name="subtotal" type="number" step="0.01" min="0.01" value="{{ old('subtotal') }}" required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div>
                        <label for="tax_amount" class="block text-sm font-medium text-gray-700">{{ __('Tax Amount') }}</label>
                        <input id="tax_amount" name="tax_amount" type="number" step="0.01" min="0" value="{{ old('tax_amount', '0.00') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div>
                        <label for="milestone_id" class="block text-sm font-medium text-gray-700">{{ __('Milestone (Optional)') }}</label>
                        <select id="milestone_id" name="milestone_id"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            <option value="">{{ __('— General Project Invoice —') }}</option>
                            @foreach ($milestones as $milestone)
                                <option value="{{ $milestone->id }}" @selected(old('milestone_id') == $milestone->id)>
                                    {{ $milestone->title ?? ('Milestone #' . $milestone->id) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="due_date" class="block text-sm font-medium text-gray-700">{{ __('Due Date') }}</label>
                        <input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div>
                        <button type="submit"
                                class="w-full inline-flex justify-center items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            {{ __('Create Invoice') }}
                        </button>
                    </div>

                    <div class="md:col-span-5">
                        <label for="notes" class="block text-sm font-medium text-gray-700">{{ __('Notes (Optional)') }}</label>
                        <input id="notes" name="notes" type="text" value="{{ old('notes') }}" placeholder="{{ __('Deliverable summary or billing notes') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                </form>
            </div>

            <!-- Invoices Table -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Invoices') }}</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-3">{{ __('Invoice #') }}</th>
                                <th class="px-6 py-3">{{ __('Milestone') }}</th>
                                <th class="px-6 py-3">{{ __('Total') }}</th>
                                <th class="px-6 py-3">{{ __('Paid') }}</th>
                                <th class="px-6 py-3">{{ __('Status') }}</th>
                                <th class="px-6 py-3">{{ __('Due Date') }}</th>
                                <th class="px-6 py-3">{{ __('Record Payment') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($invoices as $invoice)
                                @php
                                    $remaining = max(0, round((float) $invoice->total_amount - (float) $invoice->amount_paid, 2));
                                @endphp
                                <tr>
                                    <td class="px-6 py-4 font-medium text-gray-900">
                                        <div>{{ $invoice->invoice_number }}</div>
                                        @if ($invoice->notes)
                                            <div class="text-xs text-gray-500">{{ $invoice->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">
                                        {{ $invoice->milestone?->title ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 font-medium text-gray-900">
                                        {{ $account->currency }} {{ number_format((float) $invoice->total_amount, 2) }}
                                    </td>
                                    <td class="px-6 py-4 text-gray-700">
                                        {{ $account->currency }} {{ number_format((float) $invoice->amount_paid, 2) }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            @if($invoice->status === 'paid') bg-emerald-100 text-emerald-800
                                            @elseif($invoice->status === 'partially_paid') bg-amber-100 text-amber-800
                                            @elseif($invoice->status === 'void') bg-gray-100 text-gray-700
                                            @else bg-blue-100 text-blue-800 @endif">
                                            {{ str_replace('_', ' ', ucfirst($invoice->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">
                                        {{ $invoice->due_date ? $invoice->due_date->format('Y-m-d') : '—' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($remaining > 0 && $invoice->status !== 'void')
                                            <form method="POST" action="{{ route('invoices.pay', $invoice) }}" class="flex items-center gap-2">
                                                @csrf
                                                <input type="number" name="amount" step="0.01" min="0.01" max="{{ $remaining }}"
                                                       value="{{ number_format($remaining, 2, '.', '') }}"
                                                       class="w-28 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs">
                                                <button type="submit"
                                                        class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded-md hover:bg-indigo-500">
                                                    {{ __('Pay') }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-gray-400">{{ __('Settled') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-6 text-center text-gray-500">
                                        {{ __('No invoices generated for this project yet.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>