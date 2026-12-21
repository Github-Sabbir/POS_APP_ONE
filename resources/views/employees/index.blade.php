
@extends('layouts.erp')

@section('content')

<div
    x-data="{
        columnsOpen: false,
        columns: {
            employee_id: true,
            photo: true,
            name: true,
            email: true,
            phone: true,
            designation: true,
            role: true,
            joining_date: true,
            status: true
        },

        deleteModalOpen: false,
        deleting: false,
        deleteUrl: '',
        deleteEmployeeName: '',

        storageKey: 'employee_columns_{{ auth()->id() }}',

        init() {
            const saved = localStorage.getItem(this.storageKey);

            if (saved) {
                try {
                    this.columns = {
                        ...this.columns,
                        ...JSON.parse(saved)
                    };
                } catch (error) {
                    console.error('Could not load column settings.', error);
                }
            }
        },

        saveColumns() {
            localStorage.setItem(
                this.storageKey,
                JSON.stringify(this.columns)
            );
        },

        visibleColumnCount() {
            return Object.values(this.columns).filter(Boolean).length + 1;
        },

        openDeleteModal(url, name) {
            this.deleteUrl = url;
            this.deleteEmployeeName = name;
            this.deleteModalOpen = true;
            this.deleting = false;
        }
    }"
    class="space-y-6"
>

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-white">
                Employee Management
            </h1>

            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Manage employee profiles, accounts and information.
            </p>
        </div>

        @can('employees.create')
            <a href="{{ route('employees.create') }}"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm hover:shadow-lg transition-all duration-300">

                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 5v14m-7-7h14" />
                </svg>

                Add Employee
            </a>
        @endcan

    </div>


    {{-- Statistics Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-5 shadow-sm hover:shadow-md transition-all duration-300">

            <p class="text-sm text-slate-500 dark:text-slate-400">
                Total Employees
            </p>

            <h2 class="mt-2 text-2xl font-bold text-slate-800 dark:text-white">
                {{ $employees->total() }}
            </h2>

        </div>


        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-5 shadow-sm hover:shadow-md transition-all duration-300">

            <p class="text-sm text-slate-500 dark:text-slate-400">
                Current Page
            </p>

            <h2 class="mt-2 text-2xl font-bold text-indigo-600 dark:text-indigo-400">
                {{ $employees->count() }}
            </h2>

        </div>


        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 p-5 shadow-sm hover:shadow-md transition-all duration-300">

            <p class="text-sm text-slate-500 dark:text-slate-400">
                Employees Per Page
            </p>

            <h2 class="mt-2 text-2xl font-bold text-slate-800 dark:text-white">
                {{ $perPage === 'all' ? 'All' : $perPage }}
            </h2>

        </div>

    </div>


    {{-- Employee Table --}}
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">

        {{-- Search and Table Controls --}}
        <div class="p-5 border-b border-slate-200 dark:border-slate-700">

            <form method="GET" action="{{ route('employees.index') }}"
                class="flex flex-col lg:flex-row lg:items-center gap-3">

                {{-- Search --}}
                <div class="relative flex-1">

                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        stroke-width="2">
                        <circle cx="11" cy="11" r="8" />
                        <path d="m21 21-4.35-4.35" />
                    </svg>

                    <input type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search name, employee ID, email, phone..."
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition">

                </div>


                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="direction" value="{{ $direction }}">


                {{-- Per Page --}}
                <select name="per_page"
                    onchange="this.form.submit()"
                    class="px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 text-sm outline-none focus:ring-2 focus:ring-indigo-500">

                    <option value="10" @selected($perPage === '10')>10 Rows</option>
                    <option value="50" @selected($perPage === '50')>50 Rows</option>
                    <option value="100" @selected($perPage === '100')>100 Rows</option>
                    <option value="all" @selected($perPage === 'all')>All Rows</option>

                </select>


                {{-- Columns Dropdown --}}
                <div class="relative">

                    <button type="button"
                        @click="columnsOpen = !columnsOpen"
                        class="w-full lg:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 text-sm font-medium hover:bg-slate-50 dark:hover:bg-slate-700 transition">

                        <svg class="w-5 h-5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" stroke-width="2">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>

                        Columns
                    </button>


                    <div x-cloak x-show="columnsOpen"
                        @click.outside="columnsOpen = false"
                        x-transition
                        class="absolute right-0 top-full mt-2 w-56 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-xl p-3 z-40">

                        <p class="text-xs font-bold uppercase tracking-wide text-slate-400 mb-3">
                            Show / Hide Columns
                        </p>

                        <div class="space-y-2">

                            @foreach ([
                                'employee_id' => 'Employee ID',
                                'photo' => 'Photo',
                                'name' => 'Name',
                                'email' => 'Email',
                                'phone' => 'Phone',
                                'designation' => 'Designation',
                                'role' => 'Role',
                                'joining_date' => 'Joining Date',
                                'status' => 'Status',
                            ] as $key => $label)

                                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">

                                    <input type="checkbox"
                                        x-model="columns.{{ $key }}"
                                        @change="saveColumns()"
                                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">

                                    {{ $label }}

                                </label>

                            @endforeach

                            <div class="border-t border-slate-200 dark:border-slate-700 pt-2 mt-2">

                                <span class="text-xs text-slate-400">
                                    Actions column is always visible.
                                </span>

                            </div>

                        </div>

                    </div>

                </div>


                {{-- Search Button --}}
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition-all duration-300">

                    Search

                </button>

            </form>


            {{-- Search Information --}}
            @if ($search !== '')
                <div class="mt-3 flex flex-wrap items-center gap-2 text-sm text-slate-500 dark:text-slate-400">

                    <span>
                        Search results for:
                        <strong class="text-slate-700 dark:text-slate-200">
                            {{ $search }}
                        </strong>
                    </span>

                    <a href="{{ route('employees.index') }}"
                        class="text-indigo-600 dark:text-indigo-400 hover:underline font-medium">
                        Clear Search
                    </a>

                </div>
            @endif

        </div>


        {{-- Responsive Table --}}
        <div class="overflow-x-auto">

            <table class="w-full whitespace-nowrap">

                {{-- Table Header --}}
                <thead class="bg-slate-50 dark:bg-slate-900/60">

                    <tr class="text-left text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">

                        @php
                            $sortUrl = function ($column) use ($sort, $direction) {
                                $newDirection = $sort === $column && $direction === 'asc'
                                    ? 'desc'
                                    : 'asc';

                                return request()->fullUrlWithQuery([
                                    'sort' => $column,
                                    'direction' => $newDirection,
                                ]);
                            };
                        @endphp


                        {{-- Employee ID --}}
                        <th x-show="columns.employee_id" class="px-5 py-4">
                            <a href="{{ $sortUrl('employee_id') }}"
                                class="inline-flex items-center gap-1 hover:text-indigo-600">
                                Employee ID
                                @if ($sort === 'employee_id')
                                    {{ $direction === 'asc' ? '↑' : '↓' }}
                                @endif
                            </a>
                        </th>


                        {{-- Photo --}}
                        <th x-show="columns.photo" class="px-5 py-4">
                            Photo
                        </th>


                        {{-- Name --}}
                        <th x-show="columns.name" class="px-5 py-4">
                            <a href="{{ $sortUrl('name') }}"
                                class="inline-flex items-center gap-1 hover:text-indigo-600">
                                Name
                                @if ($sort === 'name')
                                    {{ $direction === 'asc' ? '↑' : '↓' }}
                                @endif
                            </a>
                        </th>


                        {{-- Email --}}
                        <th x-show="columns.email" class="px-5 py-4">
                            Email
                        </th>


                        {{-- Phone --}}
                        <th x-show="columns.phone" class="px-5 py-4">
                            <a href="{{ $sortUrl('phone') }}"
                                class="inline-flex items-center gap-1 hover:text-indigo-600">
                                Phone
                                @if ($sort === 'phone')
                                    {{ $direction === 'asc' ? '↑' : '↓' }}
                                @endif
                            </a>
                        </th>


                        {{-- Designation --}}
                        <th x-show="columns.designation" class="px-5 py-4">
                            <a href="{{ $sortUrl('designation') }}"
                                class="inline-flex items-center gap-1 hover:text-indigo-600">
                                Designation
                                @if ($sort === 'designation')
                                    {{ $direction === 'asc' ? '↑' : '↓' }}
                                @endif
                            </a>
                        </th>


                        {{-- Role --}}
                        <th x-show="columns.role" class="px-5 py-4">
                            Role
                        </th>


                        {{-- Joining Date --}}
                        <th x-show="columns.joining_date" class="px-5 py-4">
                            <a href="{{ $sortUrl('joining_date') }}"
                                class="inline-flex items-center gap-1 hover:text-indigo-600">
                                Joining Date
                                @if ($sort === 'joining_date')
                                    {{ $direction === 'asc' ? '↑' : '↓' }}
                                @endif
                            </a>
                        </th>


                        {{-- Status --}}
                        <th x-show="columns.status" class="px-5 py-4">
                            <a href="{{ $sortUrl('status') }}"
                                class="inline-flex items-center gap-1 hover:text-indigo-600">
                                Status
                                @if ($sort === 'status')
                                    {{ $direction === 'asc' ? '↑' : '↓' }}
                                @endif
                            </a>
                        </th>


                        {{-- Actions --}}
                        <th class="px-5 py-4 text-center">
                            Actions
                        </th>

                    </tr>

                </thead>


                {{-- Table Body --}}
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">

                    @forelse ($employees as $employee)

                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/40 transition-colors duration-200">

                            {{-- Employee ID --}}
                            <td x-show="columns.employee_id"
                                class="px-5 py-4 text-sm font-semibold text-indigo-600 dark:text-indigo-400">

                                {{ $employee->employee_id }}

                            </td>


                            {{-- Photo --}}
                            <td x-show="columns.photo" class="px-5 py-4">

                                @if ($employee->photo)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($employee->photo) }}"
                                        alt="{{ $employee->user->name }}"
                                        class="w-10 h-10 rounded-full object-cover border border-slate-200 dark:border-slate-600">
                                @else
                                    <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-500/20 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold">
                                        {{ strtoupper(substr($employee->user->name ?? 'E', 0, 1)) }}
                                    </div>
                                @endif

                            </td>


                            {{-- Name --}}
                            <td x-show="columns.name"
                                class="px-5 py-4 text-sm font-semibold text-slate-800 dark:text-white">

                                {{ $employee->user->name ?? 'N/A' }}

                            </td>


                            {{-- Email --}}
                            <td x-show="columns.email"
                                class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">

                                {{ $employee->user->email ?? 'N/A' }}

                            </td>


                            {{-- Phone --}}
                            <td x-show="columns.phone"
                                class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">

                                {{ $employee->phone ?? 'Not set' }}

                            </td>


                            {{-- Designation --}}
                            <td x-show="columns.designation"
                                class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">

                                {{ $employee->designation ?? 'Not set' }}

                            </td>


                            {{-- Role --}}
                            <td x-show="columns.role" class="px-5 py-4">

                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400">

                                    {{ $employee->user?->getRoleNames()->first() ?? 'No Role' }}

                                </span>

                            </td>


                            {{-- Joining Date --}}
                            <td x-show="columns.joining_date"
                                class="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">

                                {{ $employee->joining_date?->format('d M Y') ?? 'Not set' }}

                            </td>


                            {{-- Status --}}
                            <td x-show="columns.status" class="px-5 py-4">

                                @if ($employee->status === 'active')

                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">

                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Active

                                    </span>

                                @else

                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400">

                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                        Inactive

                                    </span>

                                @endif

                            </td>


                            {{-- Actions --}}
                            <td class="px-5 py-4 text-center">

                                <div class="inline-flex items-center justify-center gap-1.5">

                                    {{-- View --}}
                                    @can('employees.view')
                                        <a href="{{ route('employees.show', $employee->id) }}"
                                            title="View Employee"
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-slate-700 transition">

                                            <svg class="w-[18px] h-[18px]" fill="none"
                                                stroke="currentColor" viewBox="0 0 24 24"
                                                stroke-width="2">
                                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>

                                        </a>
                                    @endcan


                                    {{-- Edit --}}
                                    @can('employees.edit')
                                        <a href="{{ route('employees.edit', $employee->id) }}"
                                            title="Edit Employee"
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-slate-700 transition">

                                            <svg class="w-[18px] h-[18px]" fill="none"
                                                stroke="currentColor" viewBox="0 0 24 24"
                                                stroke-width="2">
                                                <path d="M12 20h9" />
                                                <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z" />
                                            </svg>

                                        </a>
                                    @endcan


                                    {{-- Delete --}}
                                    @can('employees.delete')
                                        <button type="button"
                                            @click="openDeleteModal(
                                                @js(route('employees.destroy', $employee->id)),
                                                @js($employee->user->name ?? 'Employee')
                                            )"
                                            title="Delete Employee"
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-slate-700 transition">

                                            <svg class="w-[18px] h-[18px]" fill="none"
                                                stroke="currentColor" viewBox="0 0 24 24"
                                                stroke-width="2">
                                                <path d="M3 6h18" />
                                                <path d="M8 6V4h8v2" />
                                                <path d="m19 6-1 14H6L5 6" />
                                                <path d="M10 11v5M14 11v5" />
                                            </svg>

                                        </button>
                                    @endcan

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td :colspan="visibleColumnCount()"
                                class="px-6 py-16 text-center">

                                <div class="flex flex-col items-center">

                                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 mb-4">

                                        <svg class="w-8 h-8 text-indigo-500"
                                            fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">

                                            <circle cx="9" cy="8" r="4" />
                                            <path d="M3 21v-2a6 6 0 0 1 12 0v2" />
                                            <path d="M16 11a4 4 0 0 0 0-8" />
                                            <path d="M21 21v-2a6 6 0 0 0-4-5.65" />

                                        </svg>

                                    </div>

                                    <h3 class="text-base font-bold text-slate-800 dark:text-white">
                                        No Employees Found
                                    </h3>

                                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                                        No employees match your search.
                                    </p>

                                    @can('employees.create')
                                        <a href="{{ route('employees.create') }}"
                                            class="mt-5 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">

                                            Add Your First Employee

                                        </a>
                                    @endcan

                                </div>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- Pagination Footer --}}
        <div class="px-5 py-4 border-t border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

            <p class="text-sm text-slate-500 dark:text-slate-400">

                Showing

                <strong class="text-slate-700 dark:text-slate-200">
                    {{ $employees->firstItem() ?? 0 }}
                </strong>

                to

                <strong class="text-slate-700 dark:text-slate-200">
                    {{ $employees->lastItem() ?? 0 }}
                </strong>

                of

                <strong class="text-slate-700 dark:text-slate-200">
                    {{ $employees->total() }}
                </strong>

                employees

            </p>


            @if ($employees->hasPages())
                <div>
                    {{ $employees->links() }}
                </div>
            @endif

        </div>

    </div>


    {{-- Delete Confirmation Modal --}}
    <div x-cloak x-show="deleteModalOpen"
        x-transition.opacity
        @keydown.escape.window="if (!deleting) deleteModalOpen = false"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">

        <div x-show="deleteModalOpen"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 scale-90"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-90"
            @click.outside="if (!deleting) deleteModalOpen = false"
            class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-800 shadow-2xl border border-slate-200 dark:border-slate-700 p-6">

            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-red-100 dark:bg-red-500/10">

                <svg class="h-7 w-7 text-red-600" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24"
                    stroke-width="2">
                    <path d="M3 6h18" />
                    <path d="M8 6V4h8v2" />
                    <path d="m19 6-1 14H6L5 6" />
                </svg>

            </div>


            <h3 class="text-lg font-bold text-center text-slate-800 dark:text-white">
                Delete Employee?
            </h3>


            <p class="mt-2 text-sm text-center text-slate-500 dark:text-slate-400">

                Are you sure you want to delete

                <strong class="text-slate-800 dark:text-white"
                    x-text="deleteEmployeeName"></strong>?

                This employee will be moved to the Recycle Bin.

            </p>


            <div class="mt-6 flex justify-center gap-3">

                <button type="button"
                    @click="deleteModalOpen = false"
                    :disabled="deleting"
                    class="px-5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 text-sm font-semibold hover:bg-slate-100 dark:hover:bg-slate-700 transition disabled:opacity-50">

                    Cancel

                </button>


                <form :action="deleteUrl" method="POST"
                    @submit="deleting = true">

                    @csrf
                    @method('DELETE')

                    <button type="submit"
                        :disabled="deleting"
                        class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold transition disabled:opacity-50">

                        <span x-show="!deleting">
                            Yes, Delete
                        </span>

                        <span x-show="deleting">
                            Deleting...
                        </span>

                    </button>

                </form>

            </div>

        </div>

    </div>

</div>

@endsection
