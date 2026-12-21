@extends('layouts.erp')

@section('content')

<div class="max-w-5xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-white">
                Add New Employee
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Create an employee profile and login account.
            </p>
        </div>

        <a href="{{ route('employees.index') }}"
            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-600 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
            Back
        </a>
    </div>


    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 dark:bg-red-500/10 dark:border-red-500/30 p-4">
            <p class="font-semibold text-red-700 dark:text-red-400 mb-2">
                Please fix the following errors:
            </p>

            <ul class="list-disc pl-5 text-sm text-red-600 dark:text-red-400 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <form action="{{ route('employees.store') }}" method="POST"
        enctype="multipart/form-data" class="space-y-6">

        @csrf


        {{-- Personal Information --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm p-5 sm:p-7">

            <h2 class="text-lg font-bold text-slate-800 dark:text-white mb-5">
                Personal Information
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                {{-- Photo --}}
                <div class="md:col-span-2" x-data="{ photoPreview: null }">

                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                        Profile Photo
                    </label>

                    <div class="flex items-center gap-4">

                        <div class="w-20 h-20 rounded-full overflow-hidden bg-slate-100 dark:bg-slate-700 flex items-center justify-center border border-slate-200 dark:border-slate-600">

                            <template x-if="photoPreview">
                                <img :src="photoPreview" class="w-full h-full object-cover">
                            </template>

                            <template x-if="!photoPreview">
                                <svg class="w-9 h-9 text-slate-400" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <circle cx="12" cy="8" r="4"/>
                                    <path d="M4 21a8 8 0 0 1 16 0"/>
                                </svg>
                            </template>

                        </div>

                        <div>
                            <input type="file" name="photo" accept="image/*"
                                @change="
                                    const file = $event.target.files[0];
                                    photoPreview = file ? URL.createObjectURL(file) : null;
                                "
                                class="block w-full text-sm text-slate-600 dark:text-slate-300
                                file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0
                                file:bg-indigo-50 file:text-indigo-700
                                dark:file:bg-indigo-500/10 dark:file:text-indigo-400
                                hover:file:bg-indigo-100">

                            <p class="text-xs text-slate-400 mt-1">
                                JPG, PNG or WebP. Maximum 2 MB.
                            </p>
                        </div>

                    </div>
                </div>


                {{-- Full Name --}}
                <div>
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}"
                        required placeholder="Enter employee name"
                        class="form-input">
                </div>


                {{-- Email --}}
                <div>
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                        required placeholder="employee@example.com"
                        class="form-input">
                </div>


                {{-- Phone --}}
                <div>
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" value="{{ old('phone') }}"
                        placeholder="Enter phone number"
                        class="form-input">
                </div>


                {{-- Date of Birth --}}
                <div>
                    <label class="form-label">Date of Birth</label>
                    <input type="date" name="date_of_birth"
                        value="{{ old('date_of_birth') }}"
                        class="form-input">
                </div>


                {{-- Gender --}}
                <div>
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-input">
                        <option value="">Select Gender</option>
                        <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                        <option value="Female" @selected(old('gender') === 'Female')>Female</option>
                        <option value="Other" @selected(old('gender') === 'Other')>Other</option>
                    </select>
                </div>


                {{-- Designation --}}
                <div>
                    <label class="form-label">Designation</label>
                    <input type="text" name="designation"
                        value="{{ old('designation') }}"
                        placeholder="e.g. Sales Executive"
                        class="form-input">
                </div>


                {{-- Joining Date --}}
                <div>
                    <label class="form-label">Joining Date</label>
                    <input type="date" name="joining_date"
                        value="{{ old('joining_date') }}"
                        class="form-input">
                </div>


                {{-- Role --}}
                @can('employees.assign-role')
                    <div>
                        <label class="form-label">Account Role *</label>
                        <select name="role" required class="form-input">
                            <option value="">Select Role</option>

                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}"
                                    @selected(old('role') === $role->name)>
                                    {{ $role->name }}
                                </option>
                            @endforeach

                        </select>
                    </div>
                @else
                    <div>
                        <label class="form-label">Account Role</label>
                        <input type="text" value="Staff" disabled
                            class="form-input opacity-70">
                        <p class="text-xs text-slate-400 mt-1">
                            You do not have permission to assign another role.
                        </p>
                    </div>
                @endcan


                {{-- Status --}}
                <div>
                    <label class="form-label">Account Status *</label>
                    <select name="status" required class="form-input">
                        <option value="active" @selected(old('status', 'active') === 'active')>
                            Active
                        </option>
                        <option value="inactive" @selected(old('status') === 'inactive')>
                            Inactive
                        </option>
                    </select>
                </div>

            </div>
        </div>


        {{-- Address Information --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm p-5 sm:p-7">

            <h2 class="text-lg font-bold text-slate-800 dark:text-white mb-5">
                Address Information
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <div>
                    <label class="form-label">Present Address</label>
                    <textarea name="present_address" rows="3"
                        placeholder="Enter present address"
                        class="form-input">{{ old('present_address') }}</textarea>
                </div>

                <div>
                    <label class="form-label">Permanent Address</label>
                    <textarea name="permanent_address" rows="3"
                        placeholder="Enter permanent address"
                        class="form-input">{{ old('permanent_address') }}</textarea>
                </div>

            </div>
        </div>


        {{-- Login Information --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm p-5 sm:p-7">

            <h2 class="text-lg font-bold text-slate-800 dark:text-white mb-2">
                Login Information
            </h2>

            <p class="text-sm text-slate-500 dark:text-slate-400 mb-5">
                Set the password the employee will use to log in.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <div>
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" required
                        minlength="8" autocomplete="new-password"
                        placeholder="Minimum 8 characters"
                        class="form-input">
                </div>

                <div>
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="password_confirmation"
                        required minlength="8" autocomplete="new-password"
                        placeholder="Re-enter password"
                        class="form-input">
                </div>

            </div>
        </div>


        {{-- Submit Buttons --}}
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">

            <a href="{{ route('employees.index') }}"
                class="px-6 py-3 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 text-sm font-semibold text-center hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                Cancel
            </a>

            <button type="submit"
                class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm hover:shadow-lg transition-all duration-300">
                Create Employee
            </button>

        </div>

    </form>

</div>


{{-- Form Styles --}}
<style>
    .form-label {
        display: block;
        margin-bottom: 7px;
        font-size: 14px;
        font-weight: 600;
        color: #475569;
    }

    .dark .form-label {
        color: #cbd5e1;
    }

    .form-input {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 10px 12px;
        background: white;
        color: #334155;
        font-size: 14px;
        outline: none;
        transition: all 0.2s ease;
    }

    .form-input:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgb(99 102 241 / 15%);
    }

    .dark .form-input {
        background: #0f172a;
        border-color: #475569;
        color: #e2e8f0;
    }

    .dark .form-input:focus {
        border-color: #818cf8;
    }
</style>

@endsection
