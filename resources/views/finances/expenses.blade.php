<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Project Expenses') }} — {{ $project->title }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ __('Log operational expenses, review approvals, and monitor project balances.') }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('projects.invoices.index', $project) }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                    {{ __('View Invoices') }}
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
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Approved Expenses') }}</div>
                    <div class="mt-2 text-2xl font-bold text-indigo-700">
                        {{ $account->currency }} {{ number_format((float) $account->approved_expenses_total, 2) }}
                    </div>
                </div>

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
                    <div class="text-xs font-medium uppercase text-gray-500">{{ __('Outstanding Balance') }}</div>
                    <div class="mt-2 text-2xl font-bold text-amber-700">
                        {{ $account->currency }} {{ number_format((float) $account->outstanding_balance, 2) }}
                    </div>
                </div>
            </div>

            <!-- Submit Expense Form -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-900 mb-4">{{ __('Log Operational Expense') }}</h3>

                <form method="POST" action="{{ route('projects.expenses.store', $project) }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    @csrf

                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700">{{ __('Title') }}</label>
                        <input id="title" name="title" type="text" value="{{ old('title') }}" required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700">{{ __('Category') }}</label>
                        <input id="category" name="category" type="text" value="{{ old('category', 'Tools & Software') }}" required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div>
                        <label for="amount" class="block text-sm font-medium text-gray-700">{{ __('Amount') }}</label>
                        <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>

                    <div>
                        <button type="submit"
                                class="w-full inline-flex justify-center items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            {{ __('Submit Expense') }}
                        </button>
                    </div>

                    <div class="md:col-span-4">
                        <label for="receipt_note" class="block text-sm font-medium text-gray-700">{{ __('Receipt / Reference Note (Optional)') }}</label>
                        <input id="receipt_note" name="receipt_note" type="text" value="{{ old('receipt_note') }}" placeholder="{{ __('License key, invoice reference, or reason') }}"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                </form>
            </div>

            <!-- Expenses Table -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="text-base font-semibold text-gray-900">{{ __('Expense Items') }}</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-6 py-3">{{ __('Item') }}</th>
                                <th class="px-6 py-3">{{ __('Category') }}</th>
                                <th class="px-6 py-3">{{ __('Submitted By') }}</th>
                                <th class="px-6 py-3">{{ __('Amount') }}</th>
                                <th class="px-6 py-3">{{ __('Status') }}</th>
                                <th class="px-6 py-3">{{ __('Review') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($expenses as $expense)
                                <tr>
                                    <td class="px-6 py-4 font-medium text-gray-900">
                                        <div>{{ $expense->title }}</div>
                                        @if ($expense->receipt_note)
                                            <div class="text-xs text-gray-500">{{ $expense->receipt_note }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">{{ $expense->category }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $expense->submitter?->name ?? '—' }}</td>
                                    <td class="px-6 py-4 font-medium text-gray-900">
                                        {{ $account->currency }} {{ number_format((float) $expense->amount, 2) }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            @if($expense->status === 'approved') bg-emerald-100 text-emerald-800
                                            @elseif($expense->status === 'rejected') bg-red-100 text-red-800
                                            @else bg-amber-100 text-amber-800 @endif">
                                            {{ ucfirst($expense->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($expense->status === 'pending')
                                            <div class="flex items-center gap-2">
                                                <form method="POST" action="{{ route('expenses.review', $expense) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="approved">
                                                    <button type="submit"
                                                            class="px-3 py-1 bg-emerald-600 text-white text-xs font-semibold rounded-md hover:bg-emerald-500">
                                                        {{ __('Approve') }}
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('expenses.review', $expense) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="rejected">
                                                    <button type="submit"
                                                            class="px-3 py-1 bg-red-600 text-white text-xs font-semibold rounded-md hover:bg-red-500">
                                                        {{ __('Reject') }}
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400">
                                                {{ __('Reviewed') }} {{ $expense->reviewer?->name ? 'by ' . $expense->reviewer->name : '' }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-6 text-center text-gray-500">
                                        {{ __('No operational expenses recorded for this project yet.') }}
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