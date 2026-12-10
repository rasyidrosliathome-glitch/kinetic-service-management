<x-guest-layout>
    <div>
        <p class="kinetic-eyebrow">Join our team</p>
        <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-950">Apply to work with us</h2>
        <p class="mt-2 text-sm leading-6 text-slate-600">Tell us how to reach you, choose the role you want, and upload your resume. An administrator will review your application before any account is created.</p>
    </div>

    <form method="POST" action="{{ route('staff-applications.store') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="applicant-name" class="block text-sm font-medium text-slate-700">Full name</label>
            <input id="applicant-name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" class="mt-1 block w-full">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="applicant-email" class="block text-sm font-medium text-slate-700">Email address</label>
                <input id="applicant-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="mt-1 block w-full">
            </div>
            <div>
                <label for="applicant-phone" class="block text-sm font-medium text-slate-700">Phone number</label>
                <input id="applicant-phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" class="mt-1 block w-full">
            </div>
        </div>

        <div x-data="{ birthDate: @js(old('date_of_birth', '')), age: null, calculateAge() {
            if (!this.birthDate) { this.age = null; return; }
            const birth = new Date(this.birthDate + 'T00:00:00');
            const today = new Date();
            this.age = today.getFullYear() - birth.getFullYear() - (today < new Date(today.getFullYear(), birth.getMonth(), birth.getDate()) ? 1 : 0);
        } }" x-init="calculateAge()">
            <label for="applicant-dob" class="block text-sm font-medium text-slate-700">Date of birth</label>
            <div class="mt-1 flex flex-wrap items-center gap-3">
                <input id="applicant-dob" type="date" name="date_of_birth" x-model="birthDate" @change="calculateAge()" max="{{ today()->toDateString() }}" required class="block w-full sm:max-w-xs">
                <output x-show="age !== null" x-cloak class="text-sm font-semibold text-slate-600" x-text="age + ' years old'"></output>
            </div>
            <p class="mt-1 text-xs text-slate-500">Age is calculated automatically from your date of birth.</p>
        </div>

        <div>
            <label for="applicant-role" class="block text-sm font-medium text-slate-700">Role you are applying for</label>
            <select id="applicant-role" name="applied_role" required class="mt-1 block w-full">
                <option value="">Choose a role</option>
                <option value="mechanic" @selected(old('applied_role') === 'mechanic')>Mechanic</option>
                <option value="inventory_manager" @selected(old('applied_role') === 'inventory_manager')>Inventory Assistant</option>
            </select>
        </div>

        <div>
            <label for="applicant-resume" class="block text-sm font-medium text-slate-700">Resume</label>
            <input id="applicant-resume" type="file" name="resume" accept=".pdf,.doc,.docx" required class="mt-1 block w-full text-sm text-slate-600">
            <p class="mt-1 text-xs text-slate-500">Upload one PDF, DOC, or DOCX resume. Maximum file size: 5 MB.</p>
        </div>

        <button type="submit" class="kinetic-button w-full">Submit application</button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-orange-700 hover:text-orange-800">Sign in</a>
    </p>
</x-guest-layout>
